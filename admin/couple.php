<?php
$pageTitle = 'Couple Profiles';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid CSRF token.');
        header('Location: couple.php');
        exit;
    }

    $role = $_POST['role'] === 'bride' ? 'bride' : 'groom';
    $stmt = $pdo->prepare('SELECT photo_url FROM couple WHERE role = ?');
    $stmt->execute([$role]);
    $existing = $stmt->fetch();
    $photoUrl = $existing['photo_url'] ?? '';

    try {
        if (!empty($_FILES['photo']['name'])) {
            $newPhoto = handleImageUpload($_FILES['photo'], $role);
            deleteUploadedFile($photoUrl);
            $photoUrl = $newPhoto;
        }

        $upd = $pdo->prepare(
            'UPDATE couple SET name=?, name_bn=?, bio=?, bio_bn=?, family_details=?, family_details_bn=?, photo_url=? WHERE role=?'
        );
        $upd->execute([
            trim((string)$_POST['name']),
            trim((string)$_POST['name_bn']),
            trim((string)$_POST['bio']),
            trim((string)$_POST['bio_bn']),
            trim((string)$_POST['family_details']),
            trim((string)$_POST['family_details_bn']),
            $photoUrl,
            $role
        ]);
        setFlash('success', ucfirst($role) . ' profile updated.');
    } catch (RuntimeException $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: couple.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM couple ORDER BY role DESC')->fetchAll();
?>

<div class="grid md:grid-cols-2 gap-6">
    <?php foreach ($rows as $c): ?>
    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4">
        <?= csrfField() ?>
        <input type="hidden" name="role" value="<?= e($c['role']) ?>">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-bold text-[#6B0F1A] capitalize"><?= e($c['role']) ?> Details</h3>
            <?php if (!empty($c['photo_url'])): ?>
            <img src="<?= e(assetUrl($c['photo_url'])) ?>" alt="" class="w-12 h-12 rounded-full object-cover border">
            <?php endif; ?>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Photo</label>
            <input type="file" name="photo" accept="image/*" class="w-full text-sm">
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Name (EN)</label>
                <input type="text" name="name" required value="<?= e($c['name']) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Name (BN)</label>
                <input type="text" name="name_bn" value="<?= e($c['name_bn']) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Bio (EN)</label>
            <textarea name="bio" rows="3" class="w-full px-3 py-2 border rounded-lg"><?= e($c['bio']) ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Bio (BN)</label>
            <textarea name="bio_bn" rows="3" class="w-full px-3 py-2 border rounded-lg"><?= e($c['bio_bn']) ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Family Details (EN)</label>
            <input type="text" name="family_details" value="<?= e($c['family_details']) ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Family Details (BN)</label>
            <input type="text" name="family_details_bn" value="<?= e($c['family_details_bn']) ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>

        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#6B0F1A] text-white text-sm font-semibold">
            Save <?= ucfirst(e($c['role'])) ?>
        </button>
    </form>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
