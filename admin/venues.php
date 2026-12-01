<?php
$pageTitle = 'Venues & Google Maps';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid CSRF token.');
        header('Location: venues.php');
        exit;
    }

    $vKey = $_POST['venue_key'] === 'venue_2' ? 'venue_2' : 'venue_1';
    $s = $pdo->prepare('SELECT image_url FROM venues WHERE venue_key = ?');
    $s->execute([$vKey]);
    $existing = $s->fetch();
    $imgUrl = $existing['image_url'] ?? '';

    try {
        if (!empty($_FILES['image']['name'])) {
            $newImg = handleImageUpload($_FILES['image'], $vKey);
            deleteUploadedFile($imgUrl);
            $imgUrl = $newImg;
        }

        $pdo->prepare(
            'UPDATE venues SET name=?, name_bn=?, address=?, address_bn=?, event_datetime=?, description=?, description_bn=?, image_url=?, map_embed_url=?, latitude=?, longitude=? WHERE venue_key=?'
        )->execute([
            trim((string)$_POST['name']),
            trim((string)$_POST['name_bn']),
            trim((string)$_POST['address']),
            trim((string)$_POST['address_bn']),
            trim((string)$_POST['event_datetime']),
            trim((string)$_POST['description']),
            trim((string)$_POST['description_bn']),
            $imgUrl,
            trim((string)$_POST['map_embed_url']),
            trim((string)$_POST['latitude']),
            trim((string)$_POST['longitude']),
            $vKey
        ]);
        setFlash('success', ucfirst(str_replace('_', ' ', $vKey)) . ' updated successfully.');
    } catch (RuntimeException $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: venues.php');
    exit;
}

$venues = $pdo->query('SELECT * FROM venues ORDER BY venue_key ASC')->fetchAll();
?>

<div class="grid md:grid-cols-2 gap-6">
    <?php foreach ($venues as $v): ?>
    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="venue_key" value="<?= e($v['venue_key']) ?>">

        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#6B0F1A] uppercase"><?= e(str_replace('_', ' ', $v['venue_key'])) ?></h3>
            <?php if (!empty($v['image_url'])): ?>
            <img src="<?= e(assetUrl($v['image_url'])) ?>" alt="" class="w-16 h-12 rounded object-cover border">
            <?php endif; ?>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Venue Photo</label>
            <input type="file" name="image" accept="image/*" class="w-full text-sm">
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Name (EN)</label>
                <input type="text" name="name" required value="<?= e($v['name']) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Name (BN)</label>
                <input type="text" name="name_bn" value="<?= e($v['name_bn']) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Date &amp; Time</label>
            <input type="text" name="event_datetime" required value="<?= e($v['event_datetime']) ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Address (EN)</label>
            <textarea name="address" rows="2" required class="w-full px-3 py-2 border rounded-lg"><?= e($v['address']) ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Address (BN)</label>
            <textarea name="address_bn" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($v['address_bn']) ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Description (EN)</label>
            <textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($v['description']) ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Description (BN)</label>
            <textarea name="description_bn" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($v['description_bn']) ?></textarea>
        </div>

        <div class="p-4 rounded-lg bg-slate-50 border space-y-3">
            <p class="text-xs font-bold text-slate-700">Google Maps (Paste Embed URL/iframe OR Latitude &amp; Longitude)</p>
            <div>
                <label class="block text-xs text-slate-600 mb-1">Embed URL or &lt;iframe&gt;</label>
                <input type="text" name="map_embed_url" value="<?= e($v['map_embed_url']) ?>" placeholder="https://www.google.com/maps/embed?..." class="w-full px-3 py-2 border rounded-lg text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Latitude</label>
                    <input type="text" name="latitude" value="<?= e($v['latitude']) ?>" placeholder="23.7925" class="w-full px-3 py-2 border rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Longitude</label>
                    <input type="text" name="longitude" value="<?= e($v['longitude']) ?>" placeholder="90.4078" class="w-full px-3 py-2 border rounded-lg text-sm">
                </div>
            </div>
        </div>

        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#6B0F1A] text-white text-sm font-semibold">
            Save <?= e(str_replace('_', ' ', $v['venue_key'])) ?>
        </button>
    </form>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
