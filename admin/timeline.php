<?php
$pageTitle = 'Love Story Timeline';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid CSRF token.');
        header('Location: timeline.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM timeline WHERE id = ?');
        $stmt->execute([(int)$_POST['id']]);
        setFlash('success', 'Timeline item deleted.');
    } elseif ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            trim((string)$_POST['year_label']),
            trim((string)$_POST['title']),
            trim((string)$_POST['title_bn']),
            trim((string)$_POST['description']),
            trim((string)$_POST['description_bn']),
            (int)($_POST['sort_order'] ?? 0),
        ];
        if ($id > 0) {
            $data[] = $id;
            $pdo->prepare('UPDATE timeline SET year_label=?, title=?, title_bn=?, description=?, description_bn=?, sort_order=? WHERE id=?')->execute($data);
            setFlash('success', 'Timeline item updated.');
        } else {
            $pdo->prepare('INSERT INTO timeline (year_label, title, title_bn, description, description_bn, sort_order) VALUES (?,?,?,?,?,?)')->execute($data);
            setFlash('success', 'Timeline item added.');
        }
    }
    header('Location: timeline.php');
    exit;
}

$editItem = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM timeline WHERE id = ?');
    $s->execute([(int)$_GET['edit']]);
    $editItem = $s->fetch() ?: null;
}
$items = $pdo->query('SELECT * FROM timeline ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<div class="grid lg:grid-cols-3 gap-6">
    <form method="POST" class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4 h-fit">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">
        <h3 class="text-lg font-bold text-[#6B0F1A]"><?= $editItem ? 'Edit Milestone' : 'Add Milestone' ?></h3>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Year / Label</label>
                <input type="text" name="year_label" required value="<?= e($editItem['year_label'] ?? '') ?>" placeholder="2024" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Sort Order</label>
                <input type="number" name="sort_order" value="<?= (int)($editItem['sort_order'] ?? 0) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Title (EN)</label>
            <input type="text" name="title" required value="<?= e($editItem['title'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Title (BN)</label>
            <input type="text" name="title_bn" value="<?= e($editItem['title_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Description (EN)</label>
            <textarea name="description" rows="3" required class="w-full px-3 py-2 border rounded-lg"><?= e($editItem['description'] ?? '') ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Description (BN)</label>
            <textarea name="description_bn" rows="3" class="w-full px-3 py-2 border rounded-lg"><?= e($editItem['description_bn'] ?? '') ?></textarea>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#6B0F1A] text-white text-sm font-semibold">Save</button>
            <?php if ($editItem): ?>
            <a href="timeline.php" class="px-4 py-2.5 rounded-lg border text-sm">Cancel</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="lg:col-span-2 bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4">
        <h3 class="text-lg font-bold text-[#6B0F1A]">Timeline Items</h3>
        <?php foreach ($items as $it): ?>
        <div class="p-4 rounded-lg border border-slate-200 flex items-start justify-between gap-4">
            <div>
                <span class="inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-900 text-xs font-bold"><?= e($it['year_label']) ?></span>
                <h4 class="font-bold text-slate-800 mt-1"><?= e($it['title']) ?></h4>
                <p class="text-sm text-slate-600 mt-1"><?= e($it['description']) ?></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="?edit=<?= (int)$it['id'] ?>" class="text-xs font-semibold text-blue-600 hover:underline">Edit</a>
                <form method="POST" onsubmit="return confirm('Delete this item?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
