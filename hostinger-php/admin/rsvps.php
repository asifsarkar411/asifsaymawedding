<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requireAdmin();

$pdo = getDB();

$statusFilter = $_GET['status'] ?? '';
$venueFilter  = $_GET['venue'] ?? '';

$sql = 'SELECT * FROM rsvps WHERE 1=1';
$params = [];
if (in_array($statusFilter, ['yes', 'no', 'maybe'], true)) {
    $sql .= ' AND status = ?';
    $params[] = $statusFilter;
}
if (in_array($venueFilter, ['venue_1', 'venue_2', 'both'], true)) {
    $sql .= ' AND venue_choice = ?';
    $params[] = $venueFilter;
}
$sql .= ' ORDER BY created_at DESC';

// Handle CSV Export before outputting HTML
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="wedding_rsvps_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Guest Name', 'Phone', 'Venue', 'Status', 'Num Guests', 'Message', 'Submitted At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['guest_name'], $r['phone'], $r['venue_choice'],
            $r['status'], $r['num_guests'], $r['message'], $r['created_at']
        ]);
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (verifyCsrf()) {
        $pdo->prepare('DELETE FROM rsvps WHERE id = ?')->execute([(int)$_POST['id']]);
        setFlash('success', 'RSVP deleted.');
    }
    header('Location: rsvps.php');
    exit;
}

$pageTitle = 'RSVP Responses';
require_once __DIR__ . '/includes/header.php';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rsvps = $stmt->fetchAll();
?>

<div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm mb-6 flex flex-wrap items-center justify-between gap-4">
    <form method="GET" class="flex flex-wrap items-center gap-3">
        <select name="status" class="px-3 py-2 border rounded-lg text-sm">
            <option value="">All Statuses</option>
            <option value="yes" <?= $statusFilter === 'yes' ? 'selected' : '' ?>>Yes</option>
            <option value="maybe" <?= $statusFilter === 'maybe' ? 'selected' : '' ?>>Maybe</option>
            <option value="no" <?= $statusFilter === 'no' ? 'selected' : '' ?>>No</option>
        </select>
        <select name="venue" class="px-3 py-2 border rounded-lg text-sm">
            <option value="">All Venues</option>
            <option value="venue_1" <?= $venueFilter === 'venue_1' ? 'selected' : '' ?>>Venue 1</option>
            <option value="venue_2" <?= $venueFilter === 'venue_2' ? 'selected' : '' ?>>Venue 2</option>
            <option value="both" <?= $venueFilter === 'both' ? 'selected' : '' ?>>Both</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold">Filter</button>
        <a href="rsvps.php" class="px-3 py-2 rounded-lg border text-sm">Reset</a>
    </form>

    <a href="?status=<?= urlencode($statusFilter) ?>&venue=<?= urlencode($venueFilter) ?>&export=csv"
       class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
        Export CSV / Excel ↓
    </a>
</div>

<div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase text-slate-500 border-b">
            <tr>
                <th class="py-2 pr-3">Guest Name</th>
                <th class="py-2 px-3">Phone</th>
                <th class="py-2 px-3">Status</th>
                <th class="py-2 px-3">Guests</th>
                <th class="py-2 px-3">Venue</th>
                <th class="py-2 px-3">Message</th>
                <th class="py-2 px-3">Date</th>
                <th class="py-2 pl-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            <?php if (empty($rsvps)): ?>
            <tr><td colspan="8" class="py-6 text-center text-slate-400">No RSVPs found.</td></tr>
            <?php endif; ?>
            <?php foreach ($rsvps as $r): ?>
            <tr>
                <td class="py-3 pr-3 font-semibold"><?= e($r['guest_name']) ?></td>
                <td class="py-3 px-3 text-slate-600"><?= e($r['phone']) ?></td>
                <td class="py-3 px-3">
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold uppercase
                        <?= $r['status'] === 'yes' ? 'bg-emerald-100 text-emerald-800' : ($r['status'] === 'maybe' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') ?>">
                        <?= e($r['status']) ?>
                    </span>
                </td>
                <td class="py-3 px-3"><?= (int)$r['num_guests'] ?></td>
                <td class="py-3 px-3 text-xs uppercase"><?= e($r['venue_choice']) ?></td>
                <td class="py-3 px-3 text-slate-600 max-w-xs"><?= e($r['message']) ?></td>
                <td class="py-3 px-3 text-xs text-slate-400"><?= e($r['created_at']) ?></td>
                <td class="py-3 pl-3 text-right">
                    <form method="POST" onsubmit="return confirm('Delete this RSVP?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
