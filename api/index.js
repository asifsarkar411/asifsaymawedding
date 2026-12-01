const path = require('path');
const express = require('express');
const cookieParser = require('cookie-parser');

const publicRoutes = require('../src/routes/public');
const adminRoutes = require('../src/routes/admin');

const app = express();
const rootDir = path.resolve(__dirname, '..');

app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(rootDir, 'views'));

app.use(cookieParser());
app.use(express.urlencoded({ extended: true, limit: '6mb' }));
app.use(express.json({ limit: '6mb' }));

// Static assets
app.use('/assets', express.static(path.join(rootDir, 'assets')));

// Block direct access to sensitive legacy/config paths
app.use(['/config', '/includes', '/src', '/views', '/database.sql'], (req, res) => {
  res.status(403).send('Forbidden');
});

app.use('/admin', adminRoutes);
app.use('/', publicRoutes);

// Error handler
app.use((err, req, res, next) => {
  console.error(err);
  res.status(500).send(
    `<div style="font-family:sans-serif;padding:2rem;max-width:600px;margin:2rem auto;border:1px solid #fca5a5;background:#fef2f2;border-radius:8px;">
      <h2 style="color:#991b1b;margin-top:0;">Database or Server Error</h2>
      <p style="color:#7f1d1d;">${String(err.message || 'Internal Server Error').replace(/</g, '&lt;')}</p>
      <p style="font-size:13px;color:#555;">Ensure <code>MONGODB_URI</code> is set in your Vercel Environment Variables and your MongoDB Atlas Network Access allows <code>0.0.0.0/0</code>.</p>
    </div>`
  );
});

if (require.main === module) {
  const port = process.env.PORT || 3000;
  app.listen(port, () => {
    console.log(`Royal Wedding server running at http://localhost:${port}`);
  });
}

module.exports = app;
