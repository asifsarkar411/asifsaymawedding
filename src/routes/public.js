const express = require('express');
const multer = require('multer');
const { getDB } = require('../db');
const { ensureSeeded } = require('../seed');
const {
  getSettingsMap,
  tField,
  getVenueMapLinks,
  issueCsrfToken,
  verifyCsrf,
  checkRateLimit,
  getClientIp,
} = require('../helpers');

const router = express.Router();
const parseForm = multer();

async function renderInvitation(req, res, next) {
  try {
    const db = await getDB();
    await ensureSeeded(db);

    const settings = await getSettingsMap(db);
    let lang = settings.site_lang || 'en';
    if (req.query.lang === 'en' || req.query.lang === 'bn') {
      lang = req.query.lang;
    }

    const token = String(req.params.token || req.query.token || '').trim();
    let guest = null;
    let existingRsvp = null;
    let allowedVenue = 'both';

    if (token) {
      guest = await db.collection('guests').findOne({ unique_token: token });
      if (guest) {
        allowedVenue = guest.assigned_venue || 'both';
        existingRsvp = await db.collection('rsvps').findOne({ guest_id: guest._id });
      }
    }

    const coupleRows = await db.collection('couple').find({}).toArray();
    const couple = {};
    for (const c of coupleRows) {
      couple[c.role] = c;
    }

    const timeline = await db.collection('timeline').find({}).sort({ sort_order: 1, _id: 1 }).toArray();
    const events = await db.collection('events').find({}).sort({ sort_order: 1, _id: 1 }).toArray();
    const gallery = await db.collection('gallery').find({}).sort({ sort_order: 1, _id: -1 }).toArray();

    let venues;
    if (allowedVenue === 'venue_1' || allowedVenue === 'venue_2') {
      venues = await db.collection('venues').find({ venue_key: allowedVenue }).toArray();
    } else {
      venues = await db.collection('venues').find({}).sort({ venue_key: 1 }).toArray();
    }

    let sectionOrder = ['hero', 'couple', 'invitation', 'timeline', 'events', 'venues', 'gallery', 'rsvp'];
    try {
      const parsed = JSON.parse(settings.section_order || '[]');
      if (Array.isArray(parsed) && parsed.length > 0) sectionOrder = parsed;
    } catch {}

    let sectionVisibility = {};
    try {
      sectionVisibility = JSON.parse(settings.section_visibility || '{}') || {};
    } catch {}

    const brideName = tField(settings, 'bride_name', lang);
    const groomName = tField(settings, 'groom_name', lang);
    const dateDisplay = tField(settings, 'wedding_date_display', lang);
    const heroSubtitle = tField(settings, 'hero_subtitle', lang);
    const saveDateLbl = tField(settings, 'save_the_date_label', lang);
    const invTitle = tField(settings, 'invitation_title', lang);
    const invMessage = tField(settings, 'invitation_message', lang);
    const footerThx = tField(settings, 'footer_thank_you', lang);

    const guestDisplayName = guest ? guest.name : (lang === 'bn' ? 'সম্মানিত অতিথি' : 'Honored Guest');
    const personalizedMsg = invMessage.replace(/\{guest_name\}/g, guestDisplayName);

    const cMaroon = settings.color_maroon || '#6B0F1A';
    const cGold = settings.color_gold || '#C9A227';
    const cIvory = settings.color_ivory || '#FFF8EC';
    const cBlush = settings.color_blush || '#E8B4B8';
    const cBrown = settings.color_brown || '#3B2A20';
    const fScript = settings.font_script || 'Great Vibes';
    const fBody = settings.font_body || 'Cormorant Garamond';
    const fBangla = settings.font_bangla || 'Hind Siliguri';

    const googleFontsUrl = `https://fonts.googleapis.com/css2?family=${encodeURIComponent(fScript)}&family=${encodeURIComponent(fBody)}:ital,wght@0,400;0,600;0,700;1,400&family=${encodeURIComponent(fBangla)}:wght@400;500;600;700&display=swap`;

    const seoTitle = settings.seo_title || `${groomName} & ${brideName} — Wedding Invitation`;
    const seoDesc = settings.seo_description || 'You are cordially invited to our wedding celebration.';
    const weddingDateRaw = settings.wedding_date || '2026-12-25 18:30:00';
    const firstVenueAddress = venues[0] ? `${venues[0].name}, ${venues[0].address}` : '';
    const csrfToken = issueCsrfToken(req, res);

    res.render('index', {
      lang,
      token,
      guest,
      existingRsvp,
      couple,
      timeline,
      events,
      gallery,
      venues,
      settings,
      sectionOrder,
      sectionVisibility,
      brideName,
      groomName,
      dateDisplay,
      heroSubtitle,
      saveDateLbl,
      invTitle,
      personalizedMsg,
      footerThx,
      cMaroon,
      cGold,
      cIvory,
      cBlush,
      cBrown,
      fScript,
      fBody,
      fBangla,
      googleFontsUrl,
      seoTitle,
      seoDesc,
      weddingDateRaw,
      firstVenueAddress,
      csrfToken,
      tField,
      getVenueMapLinks,
    });
  } catch (err) {
    next(err);
  }
}

router.get('/', renderInvitation);
router.get('/index.php', renderInvitation);
router.get('/invite/:token', renderInvitation);

async function handleRsvpSubmit(req, res) {
  try {
    if (!verifyCsrf(req)) {
      return res.status(403).json({ ok: false, error: 'Security token expired. Please refresh the page.' });
    }

    const db = await getDB();
    await ensureSeeded(db);

    const ip = getClientIp(req);
    const allowed = await checkRateLimit(db, 'rsvp_submit', ip, 5, 300);
    if (!allowed) {
      return res.status(429).json({ ok: false, error: 'Too many RSVP attempts. Please wait a few minutes.' });
    }

    const token = String(req.body.guest_token || '').trim();
    let guestName = String(req.body.guest_name || '').trim();
    let phone = String(req.body.phone || '').trim();
    const status = String(req.body.status || '').trim();
    let numGuests = Math.max(1, Math.min(20, parseInt(req.body.num_guests || '1', 10) || 1));
    const message = String(req.body.message || '').trim();
    let venueChoice = String(req.body.venue_choice || 'both').trim();

    if (!['yes', 'no', 'maybe'].includes(status)) {
      return res.json({ ok: false, error: 'Please select whether you will be attending.' });
    }

    let guestId = null;
    if (token) {
      const guest = await db.collection('guests').findOne({ unique_token: token });
      if (!guest) {
        return res.json({ ok: false, error: 'Invalid invitation token.' });
      }
      guestId = guest._id;
      guestName = guest.name;
      venueChoice = guest.assigned_venue || 'both';
      if (!phone && guest.phone) phone = guest.phone;
      if (guest.max_guests > 0 && numGuests > guest.max_guests) {
        numGuests = guest.max_guests;
      }

      const dup = await db.collection('rsvps').findOne({ guest_id: guestId });
      if (dup) {
        return res.json({ ok: false, error: 'You have already submitted your RSVP. Thank you!' });
      }
    } else {
      if (guestName.length < 2) {
        return res.json({ ok: false, error: 'Please enter your full name.' });
      }
      if (!['venue_1', 'venue_2', 'both'].includes(venueChoice)) {
        venueChoice = 'both';
      }
    }

    if (status === 'no') numGuests = 0;

    await db.collection('rsvps').insertOne({
      guest_id: guestId,
      guest_name: guestName.slice(0, 150),
      phone: phone.slice(0, 40),
      venue_choice: venueChoice,
      status,
      num_guests: numGuests,
      message: message.slice(0, 1000),
      ip_address: ip,
      created_at: new Date(),
    });

    return res.json({ ok: true, message: 'Your RSVP has been recorded!' });
  } catch (err) {
    return res.status(500).json({ ok: false, error: 'Could not save your RSVP. Please try again.' });
  }
}

router.post('/rsvp_submit', parseForm.none(), handleRsvpSubmit);
router.post('/rsvp_submit.php', parseForm.none(), handleRsvpSubmit);

module.exports = router;
