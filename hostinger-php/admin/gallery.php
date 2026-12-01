<?php
$pageTitle = 'Photo Gallery';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid CSRF token.');
        header('Location: gallery.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'upload' && !empty($_FILES['photos']['name'][0])) {
        $count = count($_FILES['photos']['name']);
        $uploaded = 0;
        for ($i = 0; $i < $count; $i++) {
            $file = [
                'name'     => $_FILES['photos']['name'][$i],
                'type'     => $_FILES['photos']['type'][$i],
                'tmp_name' => $_FILES['photos']['tmp_name'][$i],
                'error'    => $_FILES['photos']['error'][$i],
                'size'     => $_FILES['photos']['size'][$i],
            ];
            if ($file['error'] === UPLOAD_ERR_NO_FILE) continue;
            try {
                $path = handleImageUpload($file, 'gal');
                $pdo->prepare('INSERT INTO gallery (image_url, caption, sort_order) VALUES (?, ?, ?)')->execute([
                    $path,
                    trim((string)($_POST['caption'] ?? '')),
                    $i
                ]);
                $uploaded++;
            } catch (RuntimeException $e) {
                setFlash('error', $e->getMessage());
            }
        }
        if ($uploaded > 0) {
            setFlash('success', $uploaded . ' photo(s) uploaded.');
        }
    } elseif ($action === 'update_order') {
        if (!empty($_POST['orders']) && is_array($_POST['orders'])) {
            $upd = $pdo->prepare('UPDATE gallery SET sort_order = ?, caption = ? WHERE id = ?');
            foreach ($_POST['orders'] as $id => $orderVal) {
                $cap = trim((string)($_POST['captions'][$id] ?? ''));
                $upd->execute([(int)$orderVal, $cap, (int)$id]);
            }
            setFlash('success', 'Gallery order & captions updated.');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $s = $pdo->prepare('SELECT image_url FROM gallery WHERE id = ?');
        $s->execute([$id]);
        $row = $s->fetch();
        if ($row) {
            deleteUploadedFile($row['image_url']);
            $pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([$id]);
            setFlash('success', 'Photo deleted.');
        }
    }
    header('Location: gallery.php');
    exit;
}

$images = $pdo->query('SELECT * FROM gallery ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm mb-6">
    <h3 class="text-lg font-bold text-[#6B0F1A] mb-3">Upload Gallery Photos (Multi-select)</h3>
    <form method="POST" enctype="multipart/form-data" class="flex flex-wrap items-end gap-4">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="upload">
        <div class="flex-1 min-w-[220px]">
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Select Images</label>
            <input type="file" name="photos[]" multiple accept="image/*" required class="w-full text-sm">
        </div>
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Default Caption (Optional)</label>
            <input type="text" name="caption" class="w-full px-3 py-2 border rounded-lg text-sm">
        </div>
        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#6B0F1A] text-white text-sm font-semibold">
            Upload Photos
        </button>
    </form>
</div>

<div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
    <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_order">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-[#6B0F1A]">Gallery Items (<?= count($images) ?>)</h3>
            <?php if (!empty($images)): ?>
            <button type="submit" class="px-4 py-2 rounded-lg bg-amber-500 text-[#3b070e] text-xs font-bold uppercase">
                Save Order &amp; Captions
            </button>
            <?php endif; ?>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($images as $img): ?>
            <div class="border rounded-xl overflow-hidden bg-slate-50 flex flex-col">
                <img src="<?= e(assetUrl($img['image_url'])) ?>" alt="" class="w-full h-44 object-cover">
                <div class="p-3 space-y-2 flex-1">
                    <input type="text" name="captions[<?= (int)$img['id'] ?>]" value="<?= e($img['caption']) ?>" placeholder="Caption" class="w-full px-2 py-1 text-xs border rounded">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs text-slate-600 flex items-center gap-1">
                            Order:
                            <input type="number" name="orders[<?= (int)$img['id'] ?>]" value="<?= (int)$img['sort_order'] ?>" class="w-14 px-1.5 py-0.5 border rounded text-xs">
                        </label>
                        <button type="submit" form="del-gal-<?= (int)$img['id'] ?>" class="text-xs font-semibold text-red-600 hover:underline">
                            Delete
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </form>

    <?php foreach ($images as $img): ?>
    <form id="del-gal-<?= (int)$img['id'] ?>" method="POST" onsubmit="return confirm('Delete photo?');">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$img['id'] ?>">
    </form>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
