<?php
$pageTitle = 'Event Schedule';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid CSRF token.');
        header('Location: events.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM events WHERE id = ?')->execute([(int)$_POST['id']]);
        setFlash('success', 'Event deleted.');
    } elseif ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            trim((string)$_POST['title']),
            trim((string)$_POST['title_bn']),
            trim((string)$_POST['event_date']),
            trim((string)$_POST['event_time']),
            trim((string)$_POST['dress_code']),
            trim((string)$_POST['dress_code_bn']),
            trim((string)$_POST['description']),
            trim((string)$_POST['description_bn']),
            (int)($_POST['sort_order'] ?? 0),
        ];
        if ($id > 0) {
            $data[] = $id;
            $pdo->prepare('UPDATE events SET title=?, title_bn=?, event_date=?, event_time=?, dress_code=?, dress_code_bn=?, description=?, description_bn=?, sort_order=? WHERE id=?')->execute($data);
            setFlash('success', 'Event updated.');
        } else {
            $pdo->prepare('INSERT INTO events (title, title_bn, event_date, event_time, dress_code, dress_code_bn, description, description_bn, sort_order) VALUES (?,?,?,?,?,?,?,?,?)')->execute($data);
            setFlash('success', 'Event added.');
        }
    }
    header('Location: events.php');
    exit;
}

$editItem = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM events WHERE id = ?');
    $s->execute([(int)$_GET['edit']]);
    $editItem = $s->fetch() ?: null;
}
$items = $pdo->query('SELECT * FROM events ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<div class="grid lg:grid-cols-3 gap-6">
    <form method="POST" class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-3 h-fit">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">
        <h3 class="text-lg font-bold text-[#6B0F1A]"><?= $editItem ? 'Edit Event' : 'Add Event' ?></h3>

        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Event Title (EN)</label>
            <input type="text" name="title" required value="<?= e($editItem['title'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Event Title (BN)</label>
            <input type="text" name="title_bn" value="<?= e($editItem['title_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Date</label>
                <input type="text" name="event_date" required value="<?= e($editItem['event_date'] ?? '') ?>" placeholder="December 25, 2026" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Time</label>
                <input type="text" name="event_time" required value="<?= e($editItem['event_time'] ?? '') ?>" placeholder="6:30 PM" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Dress Code (EN)</label>
            <input type="text" name="dress_code" required value="<?= e($editItem['dress_code'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Dress Code (BN)</label>
            <input type="text" name="dress_code_bn" value="<?= e($editItem['dress_code_bn'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Description (EN)</label>
            <textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($editItem['description'] ?? '') ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Description (BN)</label>
            <textarea name="description_bn" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e($editItem['description_bn'] ?? '') ?></textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Sort Order</label>
            <input type="number" name="sort_order" value="<?= (int)($editItem['sort_order'] ?? 0) ?>" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div class="flex gap-2 pt-2">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#6B0F1A] text-white text-sm font-semibold">Save Event</button>
            <?php if ($editItem): ?>
            <a href="events.php" class="px-4 py-2.5 rounded-lg border text-sm">Cancel</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="lg:col-span-2 bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-4">
        <h3 class="text-lg font-bold text-[#6B0F1A]">Scheduled Events</h3>
        <?php foreach ($items as $ev): ?>
        <div class="p-4 rounded-lg border border-slate-200 flex items-start justify-between gap-4">
            <div>
                <h4 class="font-bold text-slate-800"><?= e($ev['title']) ?></h4>
                <p class="text-xs font-semibold text-amber-700 mt-0.5"><?= e($ev['event_date']) ?> • <?= e($ev['event_time']) ?></p>
                <p class="text-xs text-slate-500 mt-1">Dress Code: <?= e($ev['dress_code']) ?></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="?edit=<?= (int)$ev['id'] ?>" class="text-xs font-semibold text-blue-600 hover:underline">Edit</a>
                <form method="POST" onsubmit="return confirm('Delete this event?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$ev['id'] ?>">
                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
