const crypto = require('crypto');

const SESSION_SECRET = process.env.SESSION_SECRET || process.env.MONGODB_URI || 'royal-wedding-fallback-secret-key';

function signPayload(payloadObj) {
  const json = JSON.stringify(payloadObj);
  const b64 = Buffer.from(json, 'utf8').toString('base64url');
  const sig = crypto.createHmac('sha256', SESSION_SECRET).update(b64).digest('base64url');
  return `${b64}.${sig}`;
}

function verifyPayload(token) {
  if (!token || typeof token !== 'string' || !token.includes('.')) return null;
  const [b64, sig] = token.split('.');
  const expected = crypto.createHmac('sha256', SESSION_SECRET).update(b64).digest('base64url');
  if (!crypto.timingSafeEqual(Buffer.from(sig), Buffer.from(expected))) return null;
  try {
    const data = JSON.parse(Buffer.from(b64, 'base64url').toString('utf8'));
    if (data.exp && Date.now() > data.exp) return null;
    return data;
  } catch {
    return null;
  }
}

function getBaseUrl(req) {
  const proto = req.headers['x-forwarded-proto'] || req.protocol || 'http';
  const host = req.headers['x-forwarded-host'] || req.headers.host || 'localhost:3000';
  return `${proto}://${host}`;
}

async function getSettingsMap(db) {
  const rows = await db.collection('settings').find({}).toArray();
  const map = {};
  for (const r of rows) {
    map[r.setting_key] = r.setting_value;
  }
  return map;
}

async function saveSetting(db, key, value) {
  await db.collection('settings').updateOne(
    { setting_key: key },
    { $set: { setting_value: value, updated_at: new Date() } },
    { upsert: true }
  );
}

function tField(row, field, lang = 'en') {
  if (!row) return '';
  if (lang === 'bn' && row[`${field}_bn`]) {
    return String(row[`${field}_bn`]);
  }
  return String(row[field] || '');
}

function getVenueMapLinks(venue) {
  let embedUrl = String(venue.map_embed_url || '').trim();
  const lat = String(venue.latitude || '').trim();
  const lng = String(venue.longitude || '').trim();
  const address = String(venue.address || '').trim();

  const iframeMatch = embedUrl.match(/src=["']([^"']+)["']/i);
  if (iframeMatch) {
    embedUrl = iframeMatch[1];
  }

  if (!embedUrl && lat && lng) {
    embedUrl = `https://maps.google.com/maps?q=${encodeURIComponent(`${lat},${lng}`)}&z=15&output=embed`;
  } else if (!embedUrl && address) {
    embedUrl = `https://maps.google.com/maps?q=${encodeURIComponent(address)}&z=15&output=embed`;
  }

  let openUrl;
  let directionsUrl;
  if (lat && lng) {
    const q = encodeURIComponent(`${lat},${lng}`);
    openUrl = `https://www.google.com/maps/search/?api=1&query=${q}`;
    directionsUrl = `https://www.google.com/maps/dir/?api=1&destination=${q}`;
  } else {
    const q = encodeURIComponent(address || venue.name || '');
    openUrl = `https://www.google.com/maps/search/?api=1&query=${q}`;
    directionsUrl = `https://www.google.com/maps/dir/?api=1&destination=${q}`;
  }

  return { embed: embedUrl, open: openUrl, directions: directionsUrl };
}

function generateGuestToken(name) {
  const slug = String(name || 'guest')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 18) || 'guest';
  return `${slug}-${crypto.randomBytes(4).toString('hex')}`;
}

function fileToDataUri(file, allowedMimes) {
  if (!file) return null;
  if (!allowedMimes.includes(file.mimetype)) {
    throw new Error(`Unsupported file type: ${file.mimetype}`);
  }
  return `data:${file.mimetype};base64,${file.buffer.toString('base64')}`;
}

async function checkRateLimit(db, actionKey, ip, maxAttempts = 10, windowSeconds = 300) {
  const now = Math.floor(Date.now() / 1000);
  const col = db.collection('rate_limits');
  const existing = await col.findOne({ action_key: actionKey, ip_address: ip });

  if (!existing) {
    await col.insertOne({ action_key: actionKey, ip_address: ip, attempts: 1, window_start: now });
    return true;
  }
  if (now - existing.window_start > windowSeconds) {
    await col.updateOne({ _id: existing._id }, { $set: { attempts: 1, window_start: now } });
    return true;
  }
  if (existing.attempts >= maxAttempts) {
    return false;
  }
  await col.updateOne({ _id: existing._id }, { $inc: { attempts: 1 } });
  return true;
}

async function resetRateLimit(db, actionKey, ip) {
  await db.collection('rate_limits').deleteOne({ action_key: actionKey, ip_address: ip });
}

function getClientIp(req) {
  const xff = req.headers['x-forwarded-for'];
  if (xff) return String(xff).split(',')[0].trim();
  return req.ip || '0.0.0.0';
}

function issueCsrfToken(req, res) {
  let token = req.cookies && req.cookies.csrf_token;
  if (!token) {
    token = crypto.randomBytes(24).toString('hex');
    res.cookie('csrf_token', token, { httpOnly: false, sameSite: 'lax', path: '/' });
  }
  return token;
}

function verifyCsrf(req) {
  const cookieToken = req.cookies && req.cookies.csrf_token;
  const submitted = (req.body && req.body.csrf_token) || req.headers['x-csrf-token'];
  return Boolean(cookieToken && submitted && cookieToken === submitted);
}

function setFlash(res, type, message) {
  res.cookie('admin_flash', signPayload({ type, message, exp: Date.now() + 60000 }), {
    httpOnly: true,
    sameSite: 'lax',
    path: '/',
  });
}

function popFlash(req, res) {
  const raw = req.cookies && req.cookies.admin_flash;
  if (!raw) return null;
  res.clearCookie('admin_flash', { path: '/' });
  return verifyPayload(raw);
}

module.exports = {
  signPayload,
  verifyPayload,
  getBaseUrl,
  getSettingsMap,
  saveSetting,
  tField,
  getVenueMapLinks,
  generateGuestToken,
  fileToDataUri,
  checkRateLimit,
  resetRateLimit,
  getClientIp,
  issueCsrfToken,
  verifyCsrf,
  setFlash,
  popFlash,
};
