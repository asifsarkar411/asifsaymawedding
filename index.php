<?php
/**
 * Public Royal Wedding Invitation Website
 * Supports personalized /invite/{token} links with venue-specific filtering,
 * English & Bangla localization, dynamic theme CSS variables, and section ordering.
 */

require_once __DIR__ . '/includes/helpers.php';
ensureSession();

$pdo      = getDB();
$settings = getSettings();

// Language selection (?lang=en|bn or default from settings)
$lang = $settings['site_lang'] ?? 'en';
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'bn'], true)) {
    $lang = $_GET['lang'];
}

// Guest Token Lookup
$token        = trim((string)($_GET['token'] ?? ''));
$guest        = null;
$existingRsvp = null;
$allowedVenue = 'both';

if ($token !== '') {
    $stmt = $pdo->prepare('SELECT * FROM guests WHERE unique_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $guest = $stmt->fetch() ?: null;

    if ($guest) {
        $allowedVenue = $guest['assigned_venue'];
        $rsvpStmt = $pdo->prepare('SELECT * FROM rsvps WHERE guest_id = ? LIMIT 1');
        $rsvpStmt->execute([$guest['id']]);
        $existingRsvp = $rsvpStmt->fetch() ?: null;
    }
}

// Fetch Couple, Timeline, Events, Venues, Gallery
$coupleRows = $pdo->query('SELECT * FROM couple')->fetchAll();
$couple = [];
foreach ($coupleRows as $row) {
    $couple[$row['role']] = $row;
}

$timeline = $pdo->query('SELECT * FROM timeline ORDER BY sort_order ASC, id ASC')->fetchAll();
$events   = $pdo->query('SELECT * FROM events ORDER BY sort_order ASC, id ASC')->fetchAll();
$gallery  = $pdo->query('SELECT * FROM gallery ORDER BY sort_order ASC, id DESC')->fetchAll();

// Venue filtering based on guest's assigned_venue
if ($allowedVenue === 'venue_1' || $allowedVenue === 'venue_2') {
    $vStmt = $pdo->prepare('SELECT * FROM venues WHERE venue_key = ?');
    $vStmt->execute([$allowedVenue]);
    $venues = $vStmt->fetchAll();
} else {
    $venues = $pdo->query('SELECT * FROM venues ORDER BY venue_key ASC')->fetchAll();
}

// Section ordering & visibility
$defaultOrder = ['hero', 'couple', 'invitation', 'timeline', 'events', 'venues', 'gallery', 'rsvp'];
$sectionOrder = json_decode($settings['section_order'] ?? '[]', true);
if (!is_array($sectionOrder) || empty($sectionOrder)) {
    $sectionOrder = $defaultOrder;
}
$sectionVisibility = json_decode($settings['section_visibility'] ?? '{}', true);
if (!is_array($sectionVisibility)) {
    $sectionVisibility = [];
}

// Localized site strings
$brideName    = tField($settings, 'bride_name', $lang);
$groomName    = tField($settings, 'groom_name', $lang);
$dateDisplay  = tField($settings, 'wedding_date_display', $lang);
$heroSubtitle = tField($settings, 'hero_subtitle', $lang);
$saveDateLbl  = tField($settings, 'save_the_date_label', $lang);
$invTitle     = tField($settings, 'invitation_title', $lang);
$invMessage   = tField($settings, 'invitation_message', $lang);
$footerThx    = tField($settings, 'footer_thank_you', $lang);

$guestDisplayName = $guest ? $guest['name'] : ($lang === 'bn' ? 'সম্মানিত অতিথি' : 'Honored Guest');
$personalizedMsg  = str_replace('{guest_name}', $guestDisplayName, $invMessage);

// Theme CSS variables
$cMaroon = $settings['color_maroon'] ?: '#6B0F1A';
$cGold   = $settings['color_gold'] ?: '#C9A227';
$cIvory  = $settings['color_ivory'] ?: '#FFF8EC';
$cBlush  = $settings['color_blush'] ?: '#E8B4B8';
$cBrown  = $settings['color_brown'] ?: '#3B2A20';
$fScript = $settings['font_script'] ?: 'Great Vibes';
$fBody   = $settings['font_body'] ?: 'Cormorant Garamond';
$fBangla = $settings['font_bangla'] ?: 'Hind Siliguri';

$googleFontsUrl = 'https://fonts.googleapis.com/css2?family='
    . urlencode($fScript) . '&family='
    . urlencode($fBody) . ':ital,wght@0,400;0,600;0,700;1,400&family='
    . urlencode($fBangla) . ':wght@400;500;600;700&display=swap';

$ogImage = assetUrl($settings['og_image_url'] ?? '');
$favicon = assetUrl($settings['favicon_url'] ?? '');
$bgMusic = assetUrl($settings['bg_music_url'] ?? '');
$seoTitle = $settings['seo_title'] ?: ($groomName . ' & ' . $brideName . ' — Wedding Invitation');
$seoDesc  = $settings['seo_description'] ?: 'You are cordially invited to our wedding celebration.';
$weddingDateRaw = $settings['wedding_date'] ?: '2026-12-25 18:30:00';
$firstVenueAddress = !empty($venues[0]['name']) ? $venues[0]['name'] . ', ' . $venues[0]['address'] : '';
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'bn' ? 'bn' : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($seoTitle) ?></title>
    <meta name="description" content="<?= e($seoDesc) ?>">

    <!-- Open Graph / WhatsApp Share Preview -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($seoTitle) ?>">
    <meta property="og:description" content="<?= e($seoDesc) ?>">
    <?php if ($ogImage): ?>
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>

    <?php if ($favicon): ?>
    <link rel="icon" href="<?= e($favicon) ?>">
    <?php endif; ?>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="<?= e($googleFontsUrl) ?>" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">

    <!-- Custom Luxury Theme Styles -->
    <link rel="stylesheet" href="<?= e(BASE_URL . '/assets/css/style.css') ?>">

    <!-- Dynamic Admin Theme Variables -->
    <style>
        :root {
            --color-maroon: <?= e($cMaroon) ?>;
            --color-gold: <?= e($cGold) ?>;
            --color-ivory: <?= e($cIvory) ?>;
            --color-blush: <?= e($cBlush) ?>;
            --color-brown: <?= e($cBrown) ?>;
            --font-script: '<?= e($fScript) ?>', cursive;
            --font-body: '<?= e($fBody) ?>', Georgia, serif;
            --font-bangla: '<?= e($fBangla) ?>', sans-serif;
        }
    </style>
</head>
<body class="mandala-bg antialiased <?= $lang === 'bn' ? 'lang-bn' : '' ?>">

<!-- Background Music Audio -->
<?php if ($bgMusic): ?>
<audio id="bg-music" src="<?= e($bgMusic) ?>" loop preload="none"></audio>
<?php endif; ?>

<!-- ============================================================
     OPENING ANIMATION OVERLAY (Envelope + Wax Seal + 3D Gates)
     ============================================================ -->
<div id="intro-overlay" aria-label="Wedding Invitation Opening">
    <!-- Left & Right Royal 3D Gates -->
    <div class="royal-gate royal-gate-left">
        <svg class="gate-ornament" viewBox="0 0 200 400" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="10" y="10" width="180" height="380" rx="90" stroke="#C9A227" stroke-width="3"/>
            <circle cx="100" cy="200" r="55" stroke="#C9A227" stroke-width="2" stroke-dasharray="6 4"/>
            <path d="M100 60 L120 120 L100 180 L80 120 Z" stroke="#C9A227" stroke-width="2"/>
            <path d="M100 220 L120 280 L100 340 L80 280 Z" stroke="#C9A227" stroke-width="2"/>
        </svg>
    </div>
    <div class="royal-gate royal-gate-right">
        <svg class="gate-ornament" viewBox="0 0 200 400" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="10" y="10" width="180" height="380" rx="90" stroke="#C9A227" stroke-width="3"/>
            <circle cx="100" cy="200" r="55" stroke="#C9A227" stroke-width="2" stroke-dasharray="6 4"/>
            <path d="M100 60 L120 120 L100 180 L80 120 Z" stroke="#C9A227" stroke-width="2"/>
            <path d="M100 220 L120 280 L100 340 L80 280 Z" stroke="#C9A227" stroke-width="2"/>
        </svg>
    </div>

    <!-- Envelope & Wax Seal -->
    <div class="envelope-stage">
        <div class="envelope-body">
            <div class="envelope-flap"></div>
            <div class="envelope-card">
                <p class="text-xs uppercase tracking-[0.25em] text-[var(--color-maroon)] font-semibold mb-1">
                    <?= e($saveDateLbl) ?>
                </p>
                <h2 class="font-script text-3xl text-[var(--color-maroon)] leading-tight">
                    <?= e($groomName) ?> &amp; <?= e($brideName) ?>
                </h2>
                <?php if ($guest): ?>
                <p class="mt-2 text-xs font-semibold text-[var(--color-brown)]">
                    <?= $lang === 'bn' ? 'বিশেষ আমন্ত্রণ:' : 'Specially for:' ?> <?= e($guest['name']) ?>
                </p>
                <?php endif; ?>
            </div>
            <button id="tap-to-open-btn" type="button" class="wax-seal-btn wax-seal-pulse" aria-label="Tap to Open Invitation">
                <span class="text-[10px] uppercase tracking-widest leading-tight">Tap to</span>
                <span class="text-xs font-bold uppercase tracking-wider">Open</span>
            </button>
        </div>
    </div>

    <!-- Skip Intro Button -->
    <button id="skip-intro-btn" type="button"
        class="fixed bottom-6 right-6 z-30 px-4 py-2 rounded-full border border-[var(--color-gold)] text-[var(--color-ivory)] text-xs uppercase tracking-widest bg-black/40 hover:bg-black/60 transition">
        <?= $lang === 'bn' ? 'এড়িয়ে যান' : 'Skip Intro' ?> →
    </button>
</div>

<!-- Falling Petals Layer -->
<div id="petals-container" aria-hidden="true"></div>

<!-- Floating Top Controls (Language + Music Mute/Unmute) -->
<div class="fixed top-4 right-4 z-40 flex items-center gap-2">
    <a href="?<?= $token ? 'token=' . urlencode($token) . '&' : '' ?>lang=<?= $lang === 'en' ? 'bn' : 'en' ?>"
       class="px-3 py-1.5 rounded-full text-xs font-semibold shadow-md border border-[var(--color-gold)] bg-[var(--color-ivory)]/95 text-[var(--color-maroon)] hover:bg-[var(--color-gold)] hover:text-white transition">
        <?= $lang === 'en' ? 'বাংলা' : 'English' ?>
    </a>
    <?php if ($bgMusic): ?>
    <button id="music-toggle-btn" type="button" aria-label="Toggle Background Music"
        class="hidden w-9 h-9 rounded-full shadow-md border border-[var(--color-gold)] bg-[var(--color-maroon)] text-[var(--color-ivory)] flex items-center justify-center hover:scale-105 transition">
        <svg class="icon-sound-on w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072M18.364 5.636a9 9 0 010 12.728M11 5L6 9H2v6h4l5 4V5z"/>
        </svg>
        <svg class="icon-sound-off w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"/>
        </svg>
    </button>
    <?php endif; ?>
</div>

<!-- ============================================================
     MAIN WEBSITE CONTENT
     ============================================================ -->
<main id="site-wrapper" class="overflow-x-hidden">

<?php foreach ($sectionOrder as $sec): ?>
    <?php if (isset($sectionVisibility[$sec]) && (int)$sectionVisibility[$sec] === 0) continue; ?>

    <?php if ($sec === 'hero'): ?>
    <!-- 1. HERO SECTION -->
    <section id="section-hero" class="relative min-h-screen flex flex-col items-center justify-center text-center px-4 py-16 overflow-hidden"
             style="background: radial-gradient(circle at top, rgba(232,180,184,0.28), transparent 60%), linear-gradient(180deg, #FFF8EC 0%, #f9ebd2 100%);">

        <!-- Ornate Top Mandala SVG -->
        <div class="w-44 h-12 mb-4 opacity-80" data-aos="fade-down">
            <svg viewBox="0 0 240 60" class="w-full h-full" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M120 10 C135 25, 165 25, 190 15 C165 35, 135 35, 120 50 C105 35, 75 35, 50 15 C75 25, 105 25, 120 10 Z" stroke="<?= e($cGold) ?>" stroke-width="1.8" fill="<?= e($cGold) ?>" fill-opacity="0.15"/>
                <circle cx="120" cy="30" r="6" fill="<?= e($cMaroon) ?>"/>
            </svg>
        </div>

        <p class="uppercase tracking-[0.3em] text-xs sm:text-sm font-semibold text-[var(--color-maroon)] mb-3" data-aos="fade-up">
            <?= e($saveDateLbl) ?>
        </p>

        <!-- Animated Bride & Groom Avatars (Lottie if configured, else Royal Illustrated SVG) -->
        <div class="hero-parallax float-slow my-4" data-aos="zoom-in">
            <?php if (!empty($settings['lottie_hero_url'])): ?>
                <div id="hero-lottie" data-lottie-url="<?= e($settings['lottie_hero_url']) ?>" class="w-48 h-48 sm:w-56 sm:h-56 mx-auto"></div>
            <?php else: ?>
                <div class="w-52 h-44 sm:w-64 sm:h-52 mx-auto flex items-center justify-center">
                    <svg viewBox="0 0 260 200" class="w-full h-full drop-shadow-md" xmlns="http://www.w3.org/2000/svg">
                        <!-- Royal Arch -->
                        <path d="M30 190 V90 C30 35, 130 15, 130 15 C130 15, 230 35, 230 90 V190" fill="none" stroke="<?= e($cGold) ?>" stroke-width="3"/>
                        <path d="M40 190 V94 C40 46, 130 28, 130 28 C130 28, 220 46, 220 94 V190" fill="<?= e($cBlush) ?>" fill-opacity="0.18" stroke="<?= e($cGold) ?>" stroke-width="1"/>
                        <!-- Groom Silhouette -->
                        <circle cx="95" cy="82" r="18" fill="<?= e($cBrown) ?>"/>
                        <path d="M78 74 Q95 55 112 74" fill="<?= e($cMaroon) ?>" stroke="<?= e($cGold) ?>" stroke-width="2"/>
                        <path d="M68 185 L75 112 Q95 102 115 112 L122 185 Z" fill="<?= e($cMaroon) ?>" stroke="<?= e($cGold) ?>" stroke-width="1.5"/>
                        <!-- Bride Silhouette -->
                        <circle cx="165" cy="88" r="17" fill="<?= e($cBrown) ?>"/>
                        <path d="M145 86 Q165 58 185 86 L195 150 Q165 135 135 150 Z" fill="<?= e($cMaroon) ?>" fill-opacity="0.9" stroke="<?= e($cGold) ?>" stroke-width="1.5"/>
                        <path d="M135 185 L147 115 Q165 106 183 115 L195 185 Z" fill="<?= e($cGold) ?>" fill-opacity="0.85" stroke="<?= e($cMaroon) ?>" stroke-width="1.5"/>
                        <!-- Center Heart -->
                        <path d="M130 98 C124 88, 112 94, 118 104 L130 116 L142 104 C148 94, 136 88, 130 98 Z" fill="<?= e($cGold) ?>"/>
                    </svg>
                </div>
            <?php endif; ?>
        </div>

        <!-- Names with Gold Shimmer -->
        <h1 class="font-script text-5xl sm:text-7xl md:text-8xl gold-shimmer py-2 leading-tight" data-aos="fade-up" data-aos-delay="100">
            <?= e($groomName) ?> <span class="text-4xl sm:text-6xl">&amp;</span> <?= e($brideName) ?>
        </h1>

        <p class="max-w-xl mx-auto text-base sm:text-xl text-[var(--color-brown)]/90 mt-3 italic" data-aos="fade-up" data-aos-delay="200">
            <?= e($heroSubtitle) ?>
        </p>

        <div class="mt-6 inline-flex items-center gap-3 px-6 py-2.5 rounded-full border border-[var(--color-gold)] bg-white/75 shadow-sm" data-aos="fade-up" data-aos-delay="250">
            <span class="w-2 h-2 rounded-full bg-[var(--color-maroon)]"></span>
            <span class="text-base sm:text-lg font-semibold tracking-wide text-[var(--color-maroon)]"><?= e($dateDisplay) ?></span>
            <span class="w-2 h-2 rounded-full bg-[var(--color-maroon)]"></span>
        </div>

        <!-- Live Countdown Timer -->
        <div id="wedding-countdown" data-target-date="<?= e($weddingDateRaw) ?>"
             class="mt-10 grid grid-cols-4 gap-3 sm:gap-5 max-w-md w-full mx-auto" data-aos="fade-up" data-aos-delay="300">
            <?php
            $cdLabels = $lang === 'bn'
                ? ['days' => 'দিন', 'hours' => 'ঘণ্টা', 'mins' => 'মিনিট', 'secs' => 'সেকেন্ড']
                : ['days' => 'Days', 'hours' => 'Hours', 'mins' => 'Mins', 'secs' => 'Secs'];
            foreach ($cdLabels as $k => $lbl):
            ?>
            <div class="royal-card rounded-xl py-3 px-2 text-center">
                <div id="cd-<?= e($k) ?>" class="text-2xl sm:text-3xl font-bold text-[var(--color-maroon)]">00</div>
                <div class="text-[11px] uppercase tracking-widest text-[var(--color-brown)]/75 mt-0.5"><?= e($lbl) ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <a href="#section-invitation" class="mt-10 text-[var(--color-maroon)] animate-bounce" aria-label="Scroll down">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </a>
    </section>

    <?php elseif ($sec === 'couple'): ?>
    <!-- 2. COUPLE SECTION -->
    <section id="section-couple" class="py-20 px-4 max-w-6xl mx-auto">
        <div class="text-center mb-14" data-aos="fade-up">
            <p class="uppercase tracking-[0.25em] text-xs text-[var(--color-gold)] font-semibold">
                <?= $lang === 'bn' ? 'বর ও কনে' : 'The Happy Couple' ?>
            </p>
            <h2 class="font-script text-4xl sm:text-5xl text-[var(--color-maroon)] mt-1">
                <?= $lang === 'bn' ? 'আমাদের পরিচিতি' : 'Bride & Groom' ?>
            </h2>
        </div>

        <div class="grid md:grid-cols-2 gap-8 lg:gap-12">
            <?php foreach (['groom', 'bride'] as $idx => $role):
                $person = $couple[$role] ?? null;
                if (!$person) continue;
                $pName   = tField($person, 'name', $lang);
                $pBio    = tField($person, 'bio', $lang);
                $pFamily = tField($person, 'family_details', $lang);
                $pPhoto  = assetUrl($person['photo_url'] ?? '');
                $aosDir  = $idx === 0 ? 'fade-right' : 'fade-left';
            ?>
            <div class="royal-card rounded-2xl p-6 sm:p-8 text-center" data-aos="<?= $aosDir ?>">
                <div class="royal-frame w-44 h-44 sm:w-52 sm:h-52 mx-auto rounded-full overflow-hidden mb-6 bg-[var(--color-ivory)]">
                    <?php if ($pPhoto): ?>
                        <img src="<?= e($pPhoto) ?>" alt="<?= e($pName) ?>" loading="lazy" class="w-full h-full object-cover rounded-full">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center rounded-full bg-gradient-to-br from-[var(--color-maroon)] to-[#3d060d] text-[var(--color-gold)] font-script text-5xl">
                            <?= e(mb_substr($pName, 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <span class="inline-block px-3 py-1 rounded-full text-xs uppercase tracking-widest bg-[var(--color-blush)]/30 text-[var(--color-maroon)] font-semibold mb-2">
                    <?= $role === 'bride' ? ($lang === 'bn' ? 'কনে' : 'The Bride') : ($lang === 'bn' ? 'বর' : 'The Groom') ?>
                </span>
                <h3 class="font-script text-3xl sm:text-4xl text-[var(--color-maroon)]"><?= e($pName) ?></h3>
                <p class="mt-3 text-base text-[var(--color-brown)]/90 leading-relaxed"><?= e($pBio) ?></p>
                <p class="mt-4 pt-4 border-t border-[var(--color-gold)]/30 text-sm font-semibold text-[var(--color-maroon)]">
                    <?= e($pFamily) ?>
                </p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php elseif ($sec === 'invitation'): ?>
    <!-- 3. INVITATION MESSAGE -->
    <section id="section-invitation" class="py-16 px-4">
        <div class="max-w-3xl mx-auto royal-card rounded-2xl p-8 sm:p-12 text-center relative" data-aos="zoom-in">
            <div class="w-12 h-12 mx-auto mb-4 text-[var(--color-gold)]">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
            </div>
            <h2 class="font-script text-4xl sm:text-5xl text-[var(--color-maroon)] mb-6"><?= e($invTitle) ?></h2>
            <div class="text-base sm:text-lg leading-relaxed text-[var(--color-brown)] whitespace-pre-line">
                <?= e($personalizedMsg) ?>
            </div>
        </div>
    </section>

    <?php elseif ($sec === 'timeline' && !empty($timeline)): ?>
    <!-- 4. LOVE STORY TIMELINE -->
    <section id="section-timeline" class="py-20 px-4 max-w-5xl mx-auto">
        <div class="text-center mb-14" data-aos="fade-up">
            <p class="uppercase tracking-[0.25em] text-xs text-[var(--color-gold)] font-semibold">
                <?= $lang === 'bn' ? 'আমাদের যাত্রা' : 'Our Journey' ?>
            </p>
            <h2 class="font-script text-4xl sm:text-5xl text-[var(--color-maroon)] mt-1">
                <?= $lang === 'bn' ? 'ভালোবাসার গল্প' : 'Love Story Timeline' ?>
            </h2>
        </div>

        <div class="relative pl-10 md:pl-0">
            <div class="timeline-line"></div>
            <div class="space-y-10">
                <?php foreach ($timeline as $i => $item):
                    $isLeft = ($i % 2 === 0);
                ?>
                <div class="timeline-item relative md:flex items-center <?= $isLeft ? 'md:flex-row' : 'md:flex-row-reverse' ?>">
                    <div class="md:w-1/2 <?= $isLeft ? 'md:pr-10 md:text-right' : 'md:pl-10 md:text-left' ?>">
                        <div class="royal-card rounded-xl p-6">
                            <span class="inline-block px-3 py-0.5 rounded-full text-xs font-bold bg-[var(--color-maroon)] text-[var(--color-gold)] mb-2">
                                <?= e($item['year_label']) ?>
                            </span>
                            <h3 class="text-xl font-bold text-[var(--color-maroon)]"><?= e(tField($item, 'title', $lang)) ?></h3>
                            <p class="mt-2 text-sm sm:text-base text-[var(--color-brown)]/90"><?= e(tField($item, 'description', $lang)) ?></p>
                        </div>
                    </div>
                    <div class="hidden md:flex w-8 h-8 rounded-full bg-[var(--color-gold)] border-4 border-[var(--color-ivory)] shadow items-center justify-center z-10 mx-auto shrink-0">
                        <span class="w-2 h-2 rounded-full bg-[var(--color-maroon)]"></span>
                    </div>
                    <div class="md:w-1/2"></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php elseif ($sec === 'events' && !empty($events)): ?>
    <!-- 5. EVENT SCHEDULE -->
    <section id="section-events" class="py-20 px-4 max-w-6xl mx-auto">
        <div class="text-center mb-14" data-aos="fade-up">
            <p class="uppercase tracking-[0.25em] text-xs text-[var(--color-gold)] font-semibold">
                <?= $lang === 'bn' ? 'অনুষ্ঠানসূচি' : 'Celebrations' ?>
            </p>
            <h2 class="font-script text-4xl sm:text-5xl text-[var(--color-maroon)] mt-1">
                <?= $lang === 'bn' ? 'বিবাহের অনুষ্ঠানসমূহ' : 'Wedding Events' ?>
            </h2>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($events as $idx => $ev): ?>
            <div class="royal-card rounded-2xl p-6 sm:p-7 flex flex-col justify-between text-center hover:-translate-y-1 transition duration-300"
                 data-aos="fade-up" data-aos-delay="<?= $idx * 100 ?>">
                <div>
                    <div class="w-12 h-12 mx-auto mb-4 rounded-full bg-[var(--color-maroon)] text-[var(--color-gold)] flex items-center justify-center font-bold text-lg">
                        ✦
                    </div>
                    <h3 class="text-2xl font-bold text-[var(--color-maroon)]"><?= e(tField($ev, 'title', $lang)) ?></h3>
                    <p class="mt-2 text-sm font-semibold text-[var(--color-gold)] uppercase tracking-wider">
                        <?= e($ev['event_date']) ?>
                    </p>
                    <p class="text-sm text-[var(--color-brown)]/80"><?= e($ev['event_time']) ?></p>
                    <?php if (!empty($ev['description'])): ?>
                    <p class="mt-3 text-sm text-[var(--color-brown)]/90"><?= e(tField($ev, 'description', $lang)) ?></p>
                    <?php endif; ?>
                </div>
                <div class="mt-5 pt-4 border-t border-[var(--color-gold)]/30">
                    <span class="text-xs uppercase tracking-widest text-[var(--color-maroon)] font-semibold block">
                        <?= $lang === 'bn' ? 'পোশাকের রঙ' : 'Dress Code' ?>
                    </span>
                    <span class="text-sm font-medium text-[var(--color-brown)]"><?= e(tField($ev, 'dress_code', $lang)) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php elseif ($sec === 'venues' && !empty($venues)): ?>
    <!-- 6. VENUES SECTION (Filtered by Guest Assigned Venue) -->
    <section id="section-venues" class="py-20 px-4 max-w-6xl mx-auto">
        <div class="text-center mb-14" data-aos="fade-up">
            <p class="uppercase tracking-[0.25em] text-xs text-[var(--color-gold)] font-semibold">
                <?= $lang === 'bn' ? 'অনুষ্ঠানস্থল' : 'Where & When' ?>
            </p>
            <h2 class="font-script text-4xl sm:text-5xl text-[var(--color-maroon)] mt-1">
                <?= count($venues) === 1 ? ($lang === 'bn' ? 'আপনার আমন্ত্রিত ভেন্যু' : 'Your Invited Venue') : ($lang === 'bn' ? 'অনুষ্ঠানস্থলসমূহ' : 'Royal Venues') ?>
            </h2>
        </div>

        <div class="grid <?= count($venues) === 1 ? 'max-w-2xl mx-auto' : 'md:grid-cols-2' ?> gap-8">
            <?php foreach ($venues as $v):
                $maps = getVenueMapLinks($v);
                $vImg = assetUrl($v['image_url'] ?? '');
            ?>
            <div class="royal-card rounded-2xl overflow-hidden flex flex-col" data-aos="fade-up">
                <?php if ($vImg): ?>
                <img src="<?= e($vImg) ?>" alt="<?= e(tField($v, 'name', $lang)) ?>" loading="lazy" class="w-full h-56 object-cover">
                <?php endif; ?>
                <div class="p-6 sm:p-8 flex-1 flex flex-col justify-between">
                    <div>
                        <span class="text-xs uppercase tracking-widest font-semibold text-[var(--color-gold)]">
                            <?= e($v['event_datetime']) ?>
                        </span>
                        <h3 class="text-2xl font-bold text-[var(--color-maroon)] mt-1"><?= e(tField($v, 'name', $lang)) ?></h3>
                        <p class="mt-2 text-sm text-[var(--color-brown)]/85"><?= e(tField($v, 'address', $lang)) ?></p>
                        <?php if (!empty($v['description'])): ?>
                        <p class="mt-3 text-sm text-[var(--color-brown)]/90"><?= e(tField($v, 'description', $lang)) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($maps['embed'])): ?>
                    <div class="mt-5 rounded-xl overflow-hidden border border-[var(--color-gold)]/40 h-52">
                        <iframe src="<?= e($maps['embed']) ?>" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?= e($v['name']) ?> Map"></iframe>
                    </div>
                    <?php endif; ?>

                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="<?= e($maps['open']) ?>" target="_blank" rel="noopener"
                           class="flex-1 text-center px-4 py-2.5 rounded-lg border border-[var(--color-maroon)] text-[var(--color-maroon)] text-sm font-semibold hover:bg-[var(--color-maroon)] hover:text-white transition">
                            <?= $lang === 'bn' ? 'ম্যাপে দেখুন' : 'Open in Google Maps' ?>
                        </a>
                        <a href="<?= e($maps['directions']) ?>" target="_blank" rel="noopener"
                           class="flex-1 text-center px-4 py-2.5 rounded-lg bg-[var(--color-maroon)] text-[var(--color-ivory)] text-sm font-semibold hover:opacity-90 transition">
                            <?= $lang === 'bn' ? 'দিকনির্দেশনা' : 'Get Directions' ?>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php elseif ($sec === 'gallery' && !empty($gallery)): ?>
    <!-- 7. GALLERY SECTION -->
    <section id="section-gallery" class="py-20 px-4 max-w-6xl mx-auto">
        <div class="text-center mb-14" data-aos="fade-up">
            <p class="uppercase tracking-[0.25em] text-xs text-[var(--color-gold)] font-semibold">
                <?= $lang === 'bn' ? 'স্মৃতির অ্যালবাম' : 'Cherished Moments' ?>
            </p>
            <h2 class="font-script text-4xl sm:text-5xl text-[var(--color-maroon)] mt-1">
                <?= $lang === 'bn' ? 'ফটো গ্যালারি' : 'Royal Gallery' ?>
            </h2>
        </div>

        <div class="masonry-grid">
            <?php foreach ($gallery as $idx => $img):
                $imgSrc = assetUrl($img['image_url']);
            ?>
            <div class="masonry-item" data-aos="zoom-in" data-aos-delay="<?= ($idx % 4) * 80 ?>">
                <button type="button" class="gallery-trigger block w-full rounded-xl overflow-hidden royal-frame bg-white group"
                        data-src="<?= e($imgSrc) ?>" data-caption="<?= e($img['caption'] ?? '') ?>">
                    <img src="<?= e($imgSrc) ?>" alt="<?= e($img['caption'] ?: 'Wedding photo') ?>" loading="lazy"
                         class="w-full h-auto object-cover group-hover:scale-105 transition duration-500">
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php elseif ($sec === 'rsvp'): ?>
    <!-- 8. RSVP SECTION -->
    <section id="section-rsvp" class="py-20 px-4">
        <div class="max-w-xl mx-auto royal-card rounded-2xl p-8 sm:p-10" data-aos="fade-up">
            <div class="text-center mb-8">
                <p class="uppercase tracking-[0.25em] text-xs text-[var(--color-gold)] font-semibold">
                    <?= $lang === 'bn' ? 'উপস্থিতি নিশ্চিত করুন' : 'Kindly Respond' ?>
                </p>
                <h2 class="font-script text-4xl sm:text-5xl text-[var(--color-maroon)] mt-1">RSVP</h2>
            </div>

            <?php if ($existingRsvp): ?>
                <div class="text-center py-6 px-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">
                    <div class="text-3xl mb-2">✓</div>
                    <h3 class="text-xl font-bold mb-1">
                        <?= $lang === 'bn' ? 'আপনার উত্তর সংরক্ষিত হয়েছে!' : 'Thank You for Your RSVP!' ?>
                    </h3>
                    <p class="text-sm">
                        <?= $lang === 'bn' ? 'অবস্থা:' : 'Status:' ?>
                        <strong class="uppercase"><?= e($existingRsvp['status']) ?></strong>
                        <?php if ((int)$existingRsvp['num_guests'] > 0): ?>
                            • <?= (int)$existingRsvp['num_guests'] ?> <?= $lang === 'bn' ? 'জন অতিথি' : 'Guest(s)' ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <form id="rsvp-form" action="<?= e(BASE_URL . '/rsvp_submit.php') ?>" method="POST" class="space-y-5">
                    <?= csrfField() ?>
                    <?php if ($guest): ?>
                        <input type="hidden" name="guest_token" value="<?= e($guest['unique_token']) ?>">
                        <input type="hidden" name="venue_choice" value="<?= e($guest['assigned_venue']) ?>">
                    <?php endif; ?>

                    <div>
                        <label class="block text-sm font-semibold text-[var(--color-maroon)] mb-1">
                            <?= $lang === 'bn' ? 'আপনার নাম' : 'Your Name' ?>
                        </label>
                        <input type="text" name="guest_name" required
                               value="<?= e($guest['name'] ?? '') ?>"
                               <?= $guest ? 'readonly' : '' ?>
                               class="w-full px-4 py-2.5 rounded-lg border border-[var(--color-gold)]/50 bg-white/90 focus:outline-none focus:ring-2 focus:ring-[var(--color-gold)]">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-[var(--color-maroon)] mb-1">
                            <?= $lang === 'bn' ? 'ফোন নম্বর (ঐচ্ছিক)' : 'Phone Number (Optional)' ?>
                        </label>
                        <input type="text" name="phone" value="<?= e($guest['phone'] ?? '') ?>"
                               class="w-full px-4 py-2.5 rounded-lg border border-[var(--color-gold)]/50 bg-white/90 focus:outline-none focus:ring-2 focus:ring-[var(--color-gold)]">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-[var(--color-maroon)] mb-2">
                            <?= $lang === 'bn' ? 'আপনি কি উপস্থিত থাকবেন?' : 'Will you be coming?' ?>
                        </label>
                        <div class="grid grid-cols-3 gap-3">
                            <?php
                            $opts = [
                                'yes'   => $lang === 'bn' ? 'হ্যাঁ, আসব' : 'Yes, Joyfully',
                                'maybe' => $lang === 'bn' ? 'সম্ভবত' : 'Maybe',
                                'no'    => $lang === 'bn' ? 'পারছি না' : 'Regretfully No',
                            ];
                            foreach ($opts as $val => $label):
                            ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="status" value="<?= $val ?>" required class="peer sr-only">
                                <div class="text-center py-2.5 px-2 rounded-lg border border-[var(--color-gold)]/50 text-xs sm:text-sm font-semibold peer-checked:bg-[var(--color-maroon)] peer-checked:text-[var(--color-ivory)] peer-checked:border-[var(--color-maroon)] transition">
                                    <?= e($label) ?>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-[var(--color-maroon)] mb-1">
                            <?= $lang === 'bn' ? 'অতিথির সংখ্যা' : 'Number of Guests' ?>
                        </label>
                        <input type="number" name="num_guests" min="1" max="<?= $guest ? max(1, (int)$guest['max_guests']) : 15 ?>" value="<?= $guest ? min(2, (int)$guest['max_guests']) : 1 ?>"
                               class="w-full px-4 py-2.5 rounded-lg border border-[var(--color-gold)]/50 bg-white/90 focus:outline-none focus:ring-2 focus:ring-[var(--color-gold)]">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-[var(--color-maroon)] mb-1">
                            <?= $lang === 'bn' ? 'দম্পতির জন্য শুভেচ্ছা বার্তা (ঐচ্ছিক)' : 'Message to the Couple (Optional)' ?>
                        </label>
                        <textarea name="message" rows="3" placeholder="<?= $lang === 'bn' ? 'আপনার দোয়া ও শুভেচ্ছা লিখুন...' : 'Write your blessings & wishes...' ?>"
                                  class="w-full px-4 py-2.5 rounded-lg border border-[var(--color-gold)]/50 bg-white/90 focus:outline-none focus:ring-2 focus:ring-[var(--color-gold)]"></textarea>
                    </div>

                    <div id="rsvp-error" class="hidden text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg p-3"></div>

                    <button id="rsvp-submit-btn" type="submit"
                            class="w-full py-3 rounded-lg bg-[var(--color-maroon)] text-[var(--color-ivory)] font-semibold tracking-wider uppercase text-sm hover:opacity-95 shadow-lg transition">
                        <?= $lang === 'bn' ? 'নিশ্চিত করুন' : 'Confirm Attendance' ?>
                    </button>
                </form>

                <div id="rsvp-success" class="hidden text-center py-8 px-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">
                    <div class="text-4xl mb-2">✦</div>
                    <h3 class="font-script text-3xl text-[var(--color-maroon)] mb-1">
                        <?= $lang === 'bn' ? 'অসংখ্য ধন্যবাদ!' : 'Thank You!' ?>
                    </h3>
                    <p class="text-sm">
                        <?= $lang === 'bn' ? 'আপনার উপস্থিতির তথ্য সফলভাবে গৃহীত হয়েছে।' : 'Your RSVP has been joyfully recorded. We cannot wait to celebrate with you!' ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

<?php endforeach; ?>

<!-- 9. FOOTER -->
<footer class="bg-[var(--color-maroon)] text-[var(--color-ivory)] py-14 px-4 text-center border-t-4 border-[var(--color-gold)]">
    <div class="max-w-3xl mx-auto space-y-6">
        <h2 class="font-script text-4xl sm:text-5xl text-[var(--color-gold)]">
            <?= e($groomName) ?> &amp; <?= e($brideName) ?>
        </h2>
        <p class="text-sm sm:text-base text-[var(--color-ivory)]/90 max-w-xl mx-auto">
            <?= e($footerThx) ?>
        </p>

        <div class="flex flex-wrap justify-center gap-4 text-sm">
            <?php if (!empty($settings['contact_phone_1'])): ?>
            <a href="tel:<?= e(preg_replace('/\s+/', '', $settings['contact_phone_1'])) ?>" class="hover:text-[var(--color-gold)] transition">
                📞 <?= e($settings['contact_phone_1']) ?>
            </a>
            <?php endif; ?>
            <?php if (!empty($settings['contact_phone_2'])): ?>
            <a href="tel:<?= e(preg_replace('/\s+/', '', $settings['contact_phone_2'])) ?>" class="hover:text-[var(--color-gold)] transition">
                📞 <?= e($settings['contact_phone_2']) ?>
            </a>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap justify-center gap-3 pt-2">
            <?php if (!empty($settings['whatsapp_number'])): ?>
            <a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $settings['whatsapp_number'])) ?>" target="_blank" rel="noopener"
               class="px-4 py-2 rounded-full bg-emerald-600 text-white text-xs font-semibold uppercase tracking-wider hover:bg-emerald-700 transition">
                WhatsApp
            </a>
            <?php endif; ?>
            <button id="add-to-calendar-btn" type="button"
                    data-title="<?= e($groomName . ' & ' . $brideName . ' Wedding') ?>"
                    data-date="<?= e($weddingDateRaw) ?>"
                    data-location="<?= e($firstVenueAddress) ?>"
                    class="px-4 py-2 rounded-full border border-[var(--color-gold)] text-[var(--color-gold)] text-xs font-semibold uppercase tracking-wider hover:bg-[var(--color-gold)] hover:text-[var(--color-maroon)] transition">
                <?= $lang === 'bn' ? 'ক্যালেন্ডারে যুক্ত করুন' : 'Add to Calendar' ?>
            </button>
            <button id="share-invite-btn" type="button"
                    data-text="<?= e($seoTitle) ?>"
                    class="px-4 py-2 rounded-full border border-[var(--color-ivory)]/50 text-[var(--color-ivory)] text-xs font-semibold uppercase tracking-wider hover:bg-white/10 transition">
                <?= $lang === 'bn' ? 'শেয়ার করুন' : 'Share' ?>
            </button>
        </div>

        <p class="text-xs text-[var(--color-ivory)]/60 pt-4">
            &copy; <?= date('Y') ?> <?= e($groomName . ' & ' . $brideName) ?>
        </p>
    </div>
</footer>

</main>

<!-- Gallery Lightbox Modal -->
<div id="gallery-lightbox" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/90 p-4">
    <button id="lightbox-close" type="button" aria-label="Close"
            class="absolute top-5 right-5 text-white text-3xl font-bold hover:text-[var(--color-gold)]">&times;</button>
    <div class="max-w-4xl w-full text-center">
        <img id="lightbox-img" src="" alt="" class="max-h-[80vh] mx-auto rounded-lg shadow-2xl">
        <p id="lightbox-caption" class="mt-3 text-sm text-[var(--color-ivory)]"></p>
    </div>
</div>

<!-- Scripts (CDN) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>
<script src="<?= e(BASE_URL . '/assets/js/intro.js') ?>"></script>
<script src="<?= e(BASE_URL . '/assets/js/main.js') ?>"></script>

</body>
</html>
