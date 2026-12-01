<?php
$pageTitle = 'Site & Theme Settings';
require_once __DIR__ . '/includes/header.php';

$settings = getSettings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid CSRF token.');
        header('Location: settings.php');
        exit;
    }

    $textKeys = [
        'site_lang', 'bride_name', 'groom_name', 'bride_name_bn', 'groom_name_bn',
        'wedding_date', 'wedding_date_display', 'wedding_date_display_bn',
        'hero_subtitle', 'hero_subtitle_bn', 'save_the_date_label', 'save_the_date_label_bn',
        'invitation_title', 'invitation_title_bn', 'invitation_message', 'invitation_message_bn',
        'footer_thank_you', 'footer_thank_you_bn', 'contact_phone_1', 'contact_phone_2', 'whatsapp_number',
        'color_maroon', 'color_gold', 'color_ivory', 'color_blush', 'color_brown',
        'font_script', 'font_body', 'font_bangla',
        'seo_title', 'seo_description', 'lottie_hero_url'
    ];

    foreach ($textKeys as $k) {
        if (isset($_POST[$k])) {
            saveSetting($k, trim((string)$_POST[$k]));
        }
    }

    // Section order & visibility
    if (!empty($_POST['section_order_json'])) {
        $decoded = json_decode((string)$_POST['section_order_json'], true);
        if (is_array($decoded)) {
            saveSetting('section_order', json_encode(array_values($decoded)));
        }
    }

    $allSections = ['hero', 'couple', 'invitation', 'timeline', 'events', 'venues', 'gallery', 'rsvp'];
    $vis = [];
    foreach ($allSections as $sec) {
        $vis[$sec] = isset($_POST['vis_' . $sec]) ? 1 : 0;
    }
    saveSetting('section_visibility', json_encode($vis));

    // File uploads: Music, Favicon, OG Image
    try {
        if (!empty($_FILES['bg_music']['name'])) {
            $path = handleAudioUpload($_FILES['bg_music']);
            deleteUploadedFile($settings['bg_music_url'] ?? '');
            saveSetting('bg_music_url', $path);
        }
        if (!empty($_POST['remove_music'])) {
            deleteUploadedFile($settings['bg_music_url'] ?? '');
            saveSetting('bg_music_url', '');
        }
        if (!empty($_FILES['favicon']['name'])) {
            $path = handleImageUpload($_FILES['favicon'], 'favicon');
            deleteUploadedFile($settings['favicon_url'] ?? '');
            saveSetting('favicon_url', $path);
        }
        if (!empty($_FILES['og_image']['name'])) {
            $path = handleImageUpload($_FILES['og_image'], 'og');
            deleteUploadedFile($settings['og_image_url'] ?? '');
            saveSetting('og_image_url', $path);
        }
        setFlash('success', 'Settings saved successfully.');
    } catch (RuntimeException $e) {
        setFlash('error', $e->getMessage());
    }

    header('Location: settings.php');
    exit;
}

$sectionOrder = json_decode($settings['section_order'] ?? '[]', true);
if (!is_array($sectionOrder) || empty($sectionOrder)) {
    $sectionOrder = ['hero', 'couple', 'invitation', 'timeline', 'events', 'venues', 'gallery', 'rsvp'];
}
$sectionVis = json_decode($settings['section_visibility'] ?? '{}', true) ?: [];
$sectionLabels = [
    'hero'       => 'Hero & Countdown',
    'couple'     => 'Bride & Groom Profiles',
    'invitation' => 'Invitation Message',
    'timeline'   => 'Love Story Timeline',
    'events'     => 'Event Schedule',
    'venues'     => 'Venues & Maps',
    'gallery'    => 'Photo Gallery',
    'rsvp'       => 'RSVP Form',
];
?>

<form method="POST" enctype="multipart/form-data" class="space-y-8">
    <?= csrfField() ?>

    <!-- Couple & Date -->
    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
        <h3 class="text-lg font-bold text-[#6B0F1A] mb-4">General &amp; Hero Details</h3>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Default Language</label>
                <select name="site_lang" class="w-full px-3 py-2 border rounded-lg">
                    <option value="en" <?= ($settings['site_lang'] ?? 'en') === 'en' ? 'selected' : '' ?>>English</option>
                    <option value="bn" <?= ($settings['site_lang'] ?? 'en') === 'bn' ? 'selected' : '' ?>>Bangla (বাংলা)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Countdown Target (YYYY-MM-DD HH:MM:SS)</label>
                <input type="text" name="wedding_date" value="<?= e($settings['wedding_date'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Groom Name (EN)</label>
                <input type="text" name="groom_name" value="<?= e($settings['groom_name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Bride Name (EN)</label>
                <input type="text" name="bride_name" value="<?= e($settings['bride_name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Groom Name (BN)</label>
                <input type="text" name="groom_name_bn" value="<?= e($settings['groom_name_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Bride Name (BN)</label>
                <input type="text" name="bride_name_bn" value="<?= e($settings['bride_name_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Date Display (EN)</label>
                <input type="text" name="wedding_date_display" value="<?= e($settings['wedding_date_display'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Date Display (BN)</label>
                <input type="text" name="wedding_date_display_bn" value="<?= e($settings['wedding_date_display_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Hero Subtitle (EN)</label>
                <input type="text" name="hero_subtitle" value="<?= e($settings['hero_subtitle'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Hero Subtitle (BN)</label>
                <input type="text" name="hero_subtitle_bn" value="<?= e($settings['hero_subtitle_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Save The Date Label (EN)</label>
                <input type="text" name="save_the_date_label" value="<?= e($settings['save_the_date_label'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Save The Date Label (BN)</label>
                <input type="text" name="save_the_date_label_bn" value="<?= e($settings['save_the_date_label_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
    </div>

    <!-- Invitation Message -->
    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
        <h3 class="text-lg font-bold text-[#6B0F1A] mb-1">Invitation Message</h3>
        <p class="text-xs text-slate-500 mb-4">Use <code class="bg-slate-100 px-1.5 py-0.5 rounded">{guest_name}</code> to personalize each guest's invitation.</p>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Title (EN)</label>
                <input type="text" name="invitation_title" value="<?= e($settings['invitation_title'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg mb-3">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Message (EN)</label>
                <textarea name="invitation_message" rows="5" class="w-full px-3 py-2 border rounded-lg"><?= e($settings['invitation_message'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Title (BN)</label>
                <input type="text" name="invitation_title_bn" value="<?= e($settings['invitation_title_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg mb-3">
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Message (BN)</label>
                <textarea name="invitation_message_bn" rows="5" class="w-full px-3 py-2 border rounded-lg"><?= e($settings['invitation_message_bn'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <!-- Theme Colors & Fonts -->
    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
        <h3 class="text-lg font-bold text-[#6B0F1A] mb-4">Theme Colors &amp; Fonts (CSS Variables)</h3>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-5">
            <?php foreach (['color_maroon' => 'Maroon', 'color_gold' => 'Gold', 'color_ivory' => 'Ivory', 'color_blush' => 'Blush', 'color_brown' => 'Dark Brown'] as $ck => $clbl): ?>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1"><?= e($clbl) ?></label>
                <input type="color" name="<?= $ck ?>" value="<?= e($settings[$ck] ?? '#000000') ?>" class="w-full h-10 rounded cursor-pointer border">
            </div>
            <?php endforeach; ?>
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Script Font (Google Font)</label>
                <input type="text" name="font_script" value="<?= e($settings['font_script'] ?? 'Great Vibes') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Body Font (Google Font)</label>
                <input type="text" name="font_body" value="<?= e($settings['font_body'] ?? 'Cormorant Garamond') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Bangla Font (Google Font)</label>
                <input type="text" name="font_bangla" value="<?= e($settings['font_bangla'] ?? 'Hind Siliguri') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
    </div>

    <!-- Media, Music, Lottie, SEO & Contacts -->
    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
        <h3 class="text-lg font-bold text-[#6B0F1A] mb-4">Media, Music, Contacts &amp; SEO</h3>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Background Music (MP3/OGG)</label>
                <input type="file" name="bg_music" accept="audio/*" class="w-full text-sm">
                <?php if (!empty($settings['bg_music_url'])): ?>
                <div class="mt-2 flex items-center gap-3 text-xs">
                    <span class="text-emerald-700 font-semibold">Current: <?= e(basename($settings['bg_music_url'])) ?></span>
                    <label class="text-red-600 cursor-pointer"><input type="checkbox" name="remove_music" value="1"> Remove</label>
                </div>
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Hero Lottie JSON URL (Optional)</label>
                <input type="url" name="lottie_hero_url" value="<?= e($settings['lottie_hero_url'] ?? '') ?>" placeholder="https://assets.../animation.json" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Favicon Image</label>
                <input type="file" name="favicon" accept="image/*" class="w-full text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Open Graph Share Image (WhatsApp Preview)</label>
                <input type="file" name="og_image" accept="image/*" class="w-full text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">SEO Title</label>
                <input type="text" name="seo_title" value="<?= e($settings['seo_title'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">SEO Description</label>
                <input type="text" name="seo_description" value="<?= e($settings['seo_description'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Contact Phone 1</label>
                <input type="text" name="contact_phone_1" value="<?= e($settings['contact_phone_1'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Contact Phone 2</label>
                <input type="text" name="contact_phone_2" value="<?= e($settings['contact_phone_2'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">WhatsApp Number (digits with country code)</label>
                <input type="text" name="whatsapp_number" value="<?= e($settings['whatsapp_number'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Footer Thank-You (EN)</label>
                <input type="text" name="footer_thank_you" value="<?= e($settings['footer_thank_you'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Footer Thank-You (BN)</label>
                <input type="text" name="footer_thank_you_bn" value="<?= e($settings['footer_thank_you_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
    </div>

    <!-- Section Visibility & Drag-and-Drop Order -->
    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
        <h3 class="text-lg font-bold text-[#6B0F1A] mb-1">Sections Visibility &amp; Order</h3>
        <p class="text-xs text-slate-500 mb-4">Drag items to reorder homepage sections, and check/uncheck to toggle visibility.</p>
        <input type="hidden" name="section_order_json" id="section_order_json" value="<?= e(json_encode($sectionOrder)) ?>">
        <ul id="section-sortable" class="space-y-2 max-w-md">
            <?php foreach ($sectionOrder as $sec):
                $checked = !isset($sectionVis[$sec]) || (int)$sectionVis[$sec] === 1;
            ?>
            <li draggable="true" data-sec="<?= e($sec) ?>"
                class="flex items-center justify-between px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg cursor-move hover:bg-amber-50">
                <div class="flex items-center gap-3">
                    <span class="text-slate-400">⋮⋮</span>
                    <span class="text-sm font-semibold text-slate-700"><?= e($sectionLabels[$sec] ?? $sec) ?></span>
                </div>
                <label class="flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                    <input type="checkbox" name="vis_<?= e($sec) ?>" value="1" <?= $checked ? 'checked' : '' ?>>
                    Show
                </label>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div>
        <button type="submit" class="px-8 py-3 rounded-lg bg-[#6B0F1A] text-white font-semibold uppercase tracking-wider text-sm hover:opacity-95 shadow">
            Save All Settings
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const list = document.getElementById('section-sortable');
    const hiddenInput = document.getElementById('section_order_json');
    if (!list || !hiddenInput) return;

    let dragged = null;
    function syncOrder() {
        const order = Array.from(list.querySelectorAll('li')).map(li => li.dataset.sec);
        hiddenInput.value = JSON.stringify(order);
    }

    list.querySelectorAll('li').forEach(item => {
        item.addEventListener('dragstart', () => { dragged = item; item.classList.add('opacity-50'); });
        item.addEventListener('dragend', () => { item.classList.remove('opacity-50'); dragged = null; syncOrder(); });
        item.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (!dragged || dragged === item) return;
            const rect = item.getBoundingClientRect();
            const after = (e.clientY - rect.top) > (rect.height / 2);
            list.insertBefore(dragged, after ? item.nextSibling : item);
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
