const express = require('express');
const bcrypt = require('bcryptjs');
const multer = require('multer');
const { ObjectId } = require('mongodb');
const { getDB } = require('../db');
const { ensureSeeded } = require('../seed');
const {
  signPayload,
  verifyPayload,
  getBaseUrl,
  getSettingsMap,
  saveSetting,
  generateGuestToken,
  fileToDataUri,
  checkRateLimit,
  resetRateLimit,
  getClientIp,
  issueCsrfToken,
  verifyCsrf,
  setFlash,
  popFlash,
} = require('../helpers');

const router = express.Router();
const upload = multer({ storage: multer.memoryStorage(), limits: { fileSize: 3 * 1024 * 1024 } });

const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/x-icon', 'image/vnd.microsoft.icon'];
const AUDIO_MIMES = ['audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/wav', 'audio/x-wav'];

function getAdminSession(req) {
  const raw = req.cookies && req.cookies.admin_session;
  return verifyPayload(raw);
}

function requireAdmin(req, res, next) {
  const sess = getAdminSession(req);
  if (!sess || !sess.id) {
    return res.redirect('/admin');
  }
  req.adminUser = sess;
  next();
}

function adminLocals(req, res, pageTitle, currentPath) {
  return {
    pageTitle,
    currentPath,
    adminUser: req.adminUser,
    flash: popFlash(req, res),
    csrfToken: issueCsrfToken(req, res),
  };
}

// Login GET & POST
router.get(['/', '/index.php'], async (req, res, next) => {
  try {
    if (getAdminSession(req)) return res.redirect('/admin/dashboard');
    const csrfToken = issueCsrfToken(req, res);
    res.render('admin/login', { error: '', csrfToken });
  } catch (err) {
    next(err);
  }
});

router.post(['/', '/index.php'], async (req, res, next) => {
  try {
    const csrfToken = issueCsrfToken(req, res);
    if (!verifyCsrf(req)) {
      return res.render('admin/login', { error: 'Security token mismatch. Please refresh.', csrfToken });
    }
    const db = await getDB();
    await ensureSeeded(db);

    const ip = getClientIp(req);
    const allowed = await checkRateLimit(db, 'admin_login', ip, 8, 300);
    if (!allowed) {
      return res.render('admin/login', { error: 'Too many login attempts. Please wait 5 minutes.', csrfToken });
    }

    const username = String(req.body.username || '').trim();
    const password = String(req.body.password || '');
    const user = await db.collection('admin_users').findOne({ username });

    if (!user || !(await bcrypt.compare(password, user.password_hash))) {
      return res.render('admin/login', { error: 'Invalid username or password.', csrfToken });
    }

    await resetRateLimit(db, 'admin_login', ip);
    const token = signPayload({
      id: String(user._id),
      username: user.username,
      full_name: user.full_name,
      exp: Date.now() + 1000 * 60 * 60 * 24,
    });
    res.cookie('admin_session', token, { httpOnly: true, sameSite: 'lax', path: '/' });
    return res.redirect('/admin/dashboard');
  } catch (err) {
    next(err);
  }
});

router.get(['/logout', '/logout.php'], (req, res) => {
  res.clearCookie('admin_session', { path: '/' });
  res.redirect('/admin');
});

// Dashboard
router.get(['/dashboard', '/dashboard.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    await ensureSeeded(db);

    const totalGuests = await db.collection('guests').countDocuments();
    const venueAgg = await db.collection('guests').aggregate([
      { $group: { _id: '$assigned_venue', cnt: { $sum: 1 } } },
    ]).toArray();
    const venueCounts = {};
    for (const v of venueAgg) venueCounts[v._id] = v.cnt;

    const rsvpAgg = await db.collection('rsvps').aggregate([
      { $group: { _id: '$status', cnt: { $sum: 1 } } },
    ]).toArray();
    const rsvpCounts = {};
    for (const r of rsvpAgg) rsvpCounts[r._id] = r.cnt;

    const headcountAgg = await db.collection('rsvps').aggregate([
      { $match: { status: { $in: ['yes', 'maybe'] } } },
      { $group: { _id: null, total: { $sum: '$num_guests' } } },
    ]).toArray();
    const totalHeadcount = headcountAgg[0] ? headcountAgg[0].total : 0;

    const recentRsvps = await db.collection('rsvps').find({}).sort({ created_at: -1 }).limit(8).toArray();

    res.render('admin/dashboard', {
      ...adminLocals(req, res, 'Dashboard', '/admin/dashboard'),
      totalGuests,
      venueCounts,
      yesCount: rsvpCounts.yes || 0,
      maybeCount: rsvpCounts.maybe || 0,
      noCount: rsvpCounts.no || 0,
      totalHeadcount,
      recentRsvps,
    });
  } catch (err) {
    next(err);
  }
});

// Settings
router.get(['/settings', '/settings.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    await ensureSeeded(db);
    const settings = await getSettingsMap(db);
    let sectionOrder = ['hero', 'couple', 'invitation', 'timeline', 'events', 'venues', 'gallery', 'rsvp'];
    try {
      const parsed = JSON.parse(settings.section_order || '[]');
      if (Array.isArray(parsed) && parsed.length) sectionOrder = parsed;
    } catch {}
    let sectionVis = {};
    try { sectionVis = JSON.parse(settings.section_visibility || '{}') || {}; } catch {}

    res.render('admin/settings', {
      ...adminLocals(req, res, 'Site & Theme Settings', '/admin/settings'),
      settings,
      sectionOrder,
      sectionVis,
    });
  } catch (err) {
    next(err);
  }
});

router.post(
  ['/settings', '/settings.php'],
  requireAdmin,
  upload.fields([
    { name: 'bg_music', maxCount: 1 },
    { name: 'favicon', maxCount: 1 },
    { name: 'og_image', maxCount: 1 },
  ]),
  async (req, res) => {
    try {
      if (!verifyCsrf(req)) {
        setFlash(res, 'error', 'Invalid CSRF token.');
        return res.redirect('/admin/settings');
      }
      const db = await getDB();
      const textKeys = [
        'site_lang', 'bride_name', 'groom_name', 'bride_name_bn', 'groom_name_bn',
        'wedding_date', 'wedding_date_display', 'wedding_date_display_bn',
        'hero_subtitle', 'hero_subtitle_bn', 'save_the_date_label', 'save_the_date_label_bn',
        'invitation_title', 'invitation_title_bn', 'invitation_message', 'invitation_message_bn',
        'footer_thank_you', 'footer_thank_you_bn', 'contact_phone_1', 'contact_phone_2', 'whatsapp_number',
        'color_maroon', 'color_gold', 'color_ivory', 'color_blush', 'color_brown',
        'font_script', 'font_body', 'font_bangla', 'seo_title', 'seo_description', 'lottie_hero_url',
      ];
      for (const k of textKeys) {
        if (req.body[k] !== undefined) {
          await saveSetting(db, k, String(req.body[k]).trim());
        }
      }
      if (req.body.section_order_json) {
        await saveSetting(db, 'section_order', String(req.body.section_order_json));
      }
      const allSections = ['hero', 'couple', 'invitation', 'timeline', 'events', 'venues', 'gallery', 'rsvp'];
      const vis = {};
      for (const s of allSections) vis[s] = req.body[`vis_${s}`] ? 1 : 0;
      await saveSetting(db, 'section_visibility', JSON.stringify(vis));

      if (req.body.remove_music) await saveSetting(db, 'bg_music_url', '');
      if (req.files && req.files.bg_music && req.files.bg_music[0]) {
        await saveSetting(db, 'bg_music_url', fileToDataUri(req.files.bg_music[0], AUDIO_MIMES));
      }
      if (req.files && req.files.favicon && req.files.favicon[0]) {
        await saveSetting(db, 'favicon_url', fileToDataUri(req.files.favicon[0], IMAGE_MIMES));
      }
      if (req.files && req.files.og_image && req.files.og_image[0]) {
        await saveSetting(db, 'og_image_url', fileToDataUri(req.files.og_image[0], IMAGE_MIMES));
      }

      setFlash(res, 'success', 'Settings saved successfully.');
    } catch (err) {
      setFlash(res, 'error', err.message || 'Error saving settings.');
    }
    res.redirect('/admin/settings');
  }
);

// Couple
router.get(['/couple', '/couple.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    await ensureSeeded(db);
    const rows = await db.collection('couple').find({}).sort({ role: -1 }).toArray();
    res.render('admin/couple', { ...adminLocals(req, res, 'Couple Profiles', '/admin/couple'), rows });
  } catch (err) {
    next(err);
  }
});

router.post(['/couple', '/couple.php'], requireAdmin, upload.single('photo'), async (req, res) => {
  try {
    if (!verifyCsrf(req)) {
      setFlash(res, 'error', 'Invalid CSRF token.');
      return res.redirect('/admin/couple');
    }
    const db = await getDB();
    const role = req.body.role === 'bride' ? 'bride' : 'groom';
    const update = {
      name: String(req.body.name || '').trim(),
      name_bn: String(req.body.name_bn || '').trim(),
      bio: String(req.body.bio || '').trim(),
      bio_bn: String(req.body.bio_bn || '').trim(),
      family_details: String(req.body.family_details || '').trim(),
      family_details_bn: String(req.body.family_details_bn || '').trim(),
      updated_at: new Date(),
    };
    if (req.file) {
      update.photo_url = fileToDataUri(req.file, IMAGE_MIMES);
    }
    await db.collection('couple').updateOne({ role }, { $set: update });
    setFlash(res, 'success', `${role.charAt(0).toUpperCase() + role.slice(1)} profile updated.`);
  } catch (err) {
    setFlash(res, 'error', err.message || 'Failed to update profile.');
  }
  res.redirect('/admin/couple');
});

// Timeline
router.get(['/timeline', '/timeline.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    await ensureSeeded(db);
    const items = await db.collection('timeline').find({}).sort({ sort_order: 1, _id: 1 }).toArray();
    let editItem = null;
    if (req.query.edit && ObjectId.isValid(req.query.edit)) {
      editItem = await db.collection('timeline').findOne({ _id: new ObjectId(req.query.edit) });
    }
    res.render('admin/timeline', { ...adminLocals(req, res, 'Love Story Timeline', '/admin/timeline'), items, editItem });
  } catch (err) {
    next(err);
  }
});

router.post(['/timeline', '/timeline.php'], requireAdmin, async (req, res) => {
  try {
    if (!verifyCsrf(req)) {
      setFlash(res, 'error', 'Invalid CSRF token.');
      return res.redirect('/admin/timeline');
    }
    const db = await getDB();
    const action = req.body.action;
    if (action === 'delete' && ObjectId.isValid(req.body.id)) {
      await db.collection('timeline').deleteOne({ _id: new ObjectId(req.body.id) });
      setFlash(res, 'success', 'Timeline item deleted.');
    } else if (action === 'save') {
      const doc = {
        year_label: String(req.body.year_label || '').trim(),
        title: String(req.body.title || '').trim(),
        title_bn: String(req.body.title_bn || '').trim(),
        description: String(req.body.description || '').trim(),
        description_bn: String(req.body.description_bn || '').trim(),
        sort_order: parseInt(req.body.sort_order || '0', 10) || 0,
      };
      if (req.body.id && ObjectId.isValid(req.body.id)) {
        await db.collection('timeline').updateOne({ _id: new ObjectId(req.body.id) }, { $set: doc });
        setFlash(res, 'success', 'Timeline item updated.');
      } else {
        await db.collection('timeline').insertOne(doc);
        setFlash(res, 'success', 'Timeline item added.');
      }
    }
  } catch (err) {
    setFlash(res, 'error', err.message);
  }
  res.redirect('/admin/timeline');
});

// Events
router.get(['/events', '/events.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    await ensureSeeded(db);
    const items = await db.collection('events').find({}).sort({ sort_order: 1, _id: 1 }).toArray();
    let editItem = null;
    if (req.query.edit && ObjectId.isValid(req.query.edit)) {
      editItem = await db.collection('events').findOne({ _id: new ObjectId(req.query.edit) });
    }
    res.render('admin/events', { ...adminLocals(req, res, 'Event Schedule', '/admin/events'), items, editItem });
  } catch (err) {
    next(err);
  }
});

router.post(['/events', '/events.php'], requireAdmin, async (req, res) => {
  try {
    if (!verifyCsrf(req)) {
      setFlash(res, 'error', 'Invalid CSRF token.');
      return res.redirect('/admin/events');
    }
    const db = await getDB();
    const action = req.body.action;
    if (action === 'delete' && ObjectId.isValid(req.body.id)) {
      await db.collection('events').deleteOne({ _id: new ObjectId(req.body.id) });
      setFlash(res, 'success', 'Event deleted.');
    } else if (action === 'save') {
      const doc = {
        title: String(req.body.title || '').trim(),
        title_bn: String(req.body.title_bn || '').trim(),
        event_date: String(req.body.event_date || '').trim(),
        event_time: String(req.body.event_time || '').trim(),
        dress_code: String(req.body.dress_code || '').trim(),
        dress_code_bn: String(req.body.dress_code_bn || '').trim(),
        description: String(req.body.description || '').trim(),
        description_bn: String(req.body.description_bn || '').trim(),
        sort_order: parseInt(req.body.sort_order || '0', 10) || 0,
      };
      if (req.body.id && ObjectId.isValid(req.body.id)) {
        await db.collection('events').updateOne({ _id: new ObjectId(req.body.id) }, { $set: doc });
        setFlash(res, 'success', 'Event updated.');
      } else {
        await db.collection('events').insertOne(doc);
        setFlash(res, 'success', 'Event added.');
      }
    }
  } catch (err) {
    setFlash(res, 'error', err.message);
  }
  res.redirect('/admin/events');
});

// Venues
router.get(['/venues', '/venues.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    await ensureSeeded(db);
    const venues = await db.collection('venues').find({}).sort({ venue_key: 1 }).toArray();
    res.render('admin/venues', { ...adminLocals(req, res, 'Venues & Google Maps', '/admin/venues'), venues });
  } catch (err) {
    next(err);
  }
});

router.post(['/venues', '/venues.php'], requireAdmin, upload.single('image'), async (req, res) => {
  try {
    if (!verifyCsrf(req)) {
      setFlash(res, 'error', 'Invalid CSRF token.');
      return res.redirect('/admin/venues');
    }
    const db = await getDB();
    const vKey = req.body.venue_key === 'venue_2' ? 'venue_2' : 'venue_1';
    const update = {
      name: String(req.body.name || '').trim(),
      name_bn: String(req.body.name_bn || '').trim(),
      address: String(req.body.address || '').trim(),
      address_bn: String(req.body.address_bn || '').trim(),
      event_datetime: String(req.body.event_datetime || '').trim(),
      description: String(req.body.description || '').trim(),
      description_bn: String(req.body.description_bn || '').trim(),
      map_embed_url: String(req.body.map_embed_url || '').trim(),
      latitude: String(req.body.latitude || '').trim(),
      longitude: String(req.body.longitude || '').trim(),
      updated_at: new Date(),
    };
    if (req.file) {
      update.image_url = fileToDataUri(req.file, IMAGE_MIMES);
    }
    await db.collection('venues').updateOne({ venue_key: vKey }, { $set: update });
    setFlash(res, 'success', `${vKey.replace('_', ' ')} updated successfully.`);
  } catch (err) {
    setFlash(res, 'error', err.message);
  }
  res.redirect('/admin/venues');
});

// Gallery
router.get(['/gallery', '/gallery.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    const images = await db.collection('gallery').find({}).sort({ sort_order: 1, _id: -1 }).toArray();
    res.render('admin/gallery', { ...adminLocals(req, res, 'Photo Gallery', '/admin/gallery'), images });
  } catch (err) {
    next(err);
  }
});

router.post(['/gallery', '/gallery.php'], requireAdmin, upload.array('photos', 10), async (req, res) => {
  try {
    if (!verifyCsrf(req)) {
      setFlash(res, 'error', 'Invalid CSRF token.');
      return res.redirect('/admin/gallery');
    }
    const db = await getDB();
    const action = req.body.action;
    if (action === 'upload' && req.files && req.files.length) {
      let uploaded = 0;
      for (let i = 0; i < req.files.length; i++) {
        const uri = fileToDataUri(req.files[i], IMAGE_MIMES);
        await db.collection('gallery').insertOne({
          image_url: uri,
          caption: String(req.body.caption || '').trim(),
          sort_order: i,
          created_at: new Date(),
        });
        uploaded++;
      }
      setFlash(res, 'success', `${uploaded} photo(s) uploaded.`);
    } else if (action === 'update_order') {
      const orders = req.body.orders || {};
      const captions = req.body.captions || {};
      for (const [id, ord] of Object.entries(orders)) {
        if (ObjectId.isValid(id)) {
          await db.collection('gallery').updateOne(
            { _id: new ObjectId(id) },
            { $set: { sort_order: parseInt(ord, 10) || 0, caption: String(captions[id] || '').trim() } }
          );
        }
      }
      setFlash(res, 'success', 'Gallery order & captions updated.');
    } else if (action === 'delete' && ObjectId.isValid(req.body.id)) {
      await db.collection('gallery').deleteOne({ _id: new ObjectId(req.body.id) });
      setFlash(res, 'success', 'Photo deleted.');
    }
  } catch (err) {
    setFlash(res, 'error', err.message);
  }
  res.redirect('/admin/gallery');
});

// Guests
router.get(['/guests', '/guests.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    await ensureSeeded(db);
    const settings = await getSettingsMap(db);
    const coupleTitle = `${settings.groom_name || 'Groom'} & ${settings.bride_name || 'Bride'}`;

    const filterVenue = String(req.query.venue || '');
    const search = String(req.query.q || '').trim();
    const query = {};
    if (['venue_1', 'venue_2', 'both'].includes(filterVenue)) {
      query.assigned_venue = filterVenue;
    }
    if (search) {
      const rx = new RegExp(search.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'i');
      query.$or = [{ name: rx }, { phone: rx }, { relation: rx }];
    }

    const guests = await db.collection('guests').find(query).sort({ _id: -1 }).toArray();
    let editGuest = null;
    if (req.query.edit && ObjectId.isValid(req.query.edit)) {
      editGuest = await db.collection('guests').findOne({ _id: new ObjectId(req.query.edit) });
    }

    res.render('admin/guests', {
      ...adminLocals(req, res, 'Guests & Personalized Invites', '/admin/guests'),
      guests,
      editGuest,
      filterVenue,
      search,
      coupleTitle,
      baseUrl: getBaseUrl(req),
    });
  } catch (err) {
    next(err);
  }
});

router.post(['/guests', '/guests.php'], requireAdmin, upload.single('csv_file'), async (req, res) => {
  try {
    if (!verifyCsrf(req)) {
      setFlash(res, 'error', 'Invalid CSRF token.');
      return res.redirect('/admin/guests');
    }
    const db = await getDB();
    const action = req.body.action;

    if (action === 'save') {
      const name = String(req.body.name || '').trim();
      const phone = String(req.body.phone || '').trim();
      const relation = String(req.body.relation || '').trim();
      const venue = ['venue_1', 'venue_2', 'both'].includes(req.body.assigned_venue) ? req.body.assigned_venue : 'both';
      const maxGuests = Math.max(1, Math.min(20, parseInt(req.body.max_guests || '2', 10) || 2));

      if (req.body.id && ObjectId.isValid(req.body.id)) {
        await db.collection('guests').updateOne(
          { _id: new ObjectId(req.body.id) },
          { $set: { name, phone, relation, assigned_venue: venue, max_guests: maxGuests } }
        );
        setFlash(res, 'success', 'Guest updated.');
      } else {
        await db.collection('guests').insertOne({
          name,
          phone,
          relation,
          assigned_venue: venue,
          unique_token: generateGuestToken(name),
          max_guests: maxGuests,
          created_at: new Date(),
        });
        setFlash(res, 'success', 'Guest added with unique invite link.');
      }
    } else if (action === 'delete' && ObjectId.isValid(req.body.id)) {
      await db.collection('guests').deleteOne({ _id: new ObjectId(req.body.id) });
      setFlash(res, 'success', 'Guest removed.');
    } else if (action === 'bulk_assign') {
      let ids = req.body.selected_ids || [];
      if (!Array.isArray(ids)) ids = [ids];
      const validIds = ids.filter((id) => ObjectId.isValid(id)).map((id) => new ObjectId(id));
      const venue = ['venue_1', 'venue_2', 'both'].includes(req.body.bulk_venue) ? req.body.bulk_venue : 'both';
      if (validIds.length > 0) {
        await db.collection('guests').updateMany({ _id: { $in: validIds } }, { $set: { assigned_venue: venue } });
        setFlash(res, 'success', `${validIds.length} guest(s) updated to ${venue}.`);
      }
    } else if (action === 'import_csv' && req.file) {
      const lines = req.file.buffer.toString('utf8').split(/\r?\n/);
      let imported = 0;
      for (let i = 0; i < lines.length; i++) {
        const line = lines[i].trim();
        if (!line) continue;
        const cols = line.split(',').map((c) => c.trim().replace(/^"|"$/g, ''));
        if (i === 0 && cols[0].toLowerCase().includes('name')) continue;
        if (!cols[0]) continue;
        const gVenue = ['venue_1', 'venue_2', 'both'].includes(cols[3]) ? cols[3] : 'both';
        await db.collection('guests').insertOne({
          name: cols[0],
          phone: cols[1] || '',
          relation: cols[2] || 'Guest',
          assigned_venue: gVenue,
          unique_token: generateGuestToken(cols[0]),
          max_guests: Math.max(1, parseInt(cols[4] || '2', 10) || 2),
          created_at: new Date(),
        });
        imported++;
      }
      setFlash(res, 'success', `${imported} guest(s) imported from CSV.`);
    }
  } catch (err) {
    setFlash(res, 'error', err.message);
  }
  res.redirect('/admin/guests');
});

// RSVPs
router.get(['/rsvps', '/rsvps.php'], requireAdmin, async (req, res, next) => {
  try {
    const db = await getDB();
    const statusFilter = String(req.query.status || '');
    const venueFilter = String(req.query.venue || '');
    const query = {};
    if (['yes', 'no', 'maybe'].includes(statusFilter)) query.status = statusFilter;
    if (['venue_1', 'venue_2', 'both'].includes(venueFilter)) query.venue_choice = venueFilter;

    const rsvps = await db.collection('rsvps').find(query).sort({ created_at: -1 }).toArray();

    if (req.query.export === 'csv') {
      res.setHeader('Content-Type', 'text/csv; charset=utf-8');
      res.setHeader('Content-Disposition', `attachment; filename="wedding_rsvps_${new Date().toISOString().slice(0, 10)}.csv"`);
      const esc = (v) => `"${String(v || '').replace(/"/g, '""')}"`;
      const lines = [['Guest Name', 'Phone', 'Venue', 'Status', 'Num Guests', 'Message', 'Submitted At'].map(esc).join(',')];
      for (const r of rsvps) {
        lines.push([r.guest_name, r.phone, r.venue_choice, r.status, r.num_guests, r.message, r.created_at].map(esc).join(','));
      }
      return res.send(lines.join('\r\n'));
    }

    res.render('admin/rsvps', {
      ...adminLocals(req, res, 'RSVP Responses', '/admin/rsvps'),
      rsvps,
      statusFilter,
      venueFilter,
    });
  } catch (err) {
    next(err);
  }
});

router.post(['/rsvps', '/rsvps.php'], requireAdmin, async (req, res) => {
  if (verifyCsrf(req) && req.body.action === 'delete' && ObjectId.isValid(req.body.id)) {
    const db = await getDB();
    await db.collection('rsvps').deleteOne({ _id: new ObjectId(req.body.id) });
    setFlash(res, 'success', 'RSVP deleted.');
  }
  res.redirect('/admin/rsvps');
});

// Profile / Change Password
router.get(['/profile', '/profile.php'], requireAdmin, (req, res) => {
  res.render('admin/profile', adminLocals(req, res, 'Change Password', '/admin/profile'));
});

router.post(['/profile', '/profile.php'], requireAdmin, async (req, res) => {
  try {
    if (!verifyCsrf(req)) {
      setFlash(res, 'error', 'Invalid CSRF token.');
      return res.redirect('/admin/profile');
    }
    const db = await getDB();
    const current = String(req.body.current_password || '');
    const newPass = String(req.body.new_password || '');
    const confirm = String(req.body.confirm_password || '');

    const user = await db.collection('admin_users').findOne({ _id: new ObjectId(req.adminUser.id) });
    if (!user || !(await bcrypt.compare(current, user.password_hash))) {
      setFlash(res, 'error', 'Current password is incorrect.');
    } else if (newPass.length < 8) {
      setFlash(res, 'error', 'New password must be at least 8 characters.');
    } else if (newPass !== confirm) {
      setFlash(res, 'error', 'New passwords do not match.');
    } else {
      const newHash = await bcrypt.hash(newPass, 10);
      await db.collection('admin_users').updateOne({ _id: user._id }, { $set: { password_hash: newHash } });
      setFlash(res, 'success', 'Password updated successfully.');
    }
  } catch (err) {
    setFlash(res, 'error', err.message);
  }
  res.redirect('/admin/profile');
});

module.exports = router;
