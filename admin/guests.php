<?php
$pageTitle = 'Guests & Personalized Invites';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();
$settings = getSettings();
$coupleTitle = ($settings['groom_name'] ?? 'Groom') . ' & ' . ($settings['bride_name'] ?? 'Bride');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid CSRF token.');
        header('Location: guests.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim((string)$_POST['name']);
        $phone = trim((string)$_POST['phone']);
        $relation = trim((string)$_POST['relation']);
        $venue = in_array($_POST['assigned_venue'] ?? '', ['venue_1', 'venue_2', 'both'], true) ? $_POST['assigned_venue'] : 'both';
        $maxGuests = max(1, min(20, (int)($_POST['max_guests'] ?? 2)));

        if ($id > 0) {
            $pdo->prepare('UPDATE guests SET name=?, phone=?, relation=?, assigned_venue=?, max_guests=? WHERE id=?')
                ->execute([$name, $phone, $relation, $venue, $maxGuests, $id]);
            setFlash('success', 'Guest updated.');
        } else {
            $token = generateGuestToken($name);
            $pdo->prepare('INSERT INTO guests (name, phone, relation, assigned_venue, unique_token, max_guests) VALUES (?,?,?,?,?,?)')
                ->execute([$name, $phone, $relation, $venue, $token, $maxGuests]);
            setFlash('success', 'Guest added with unique invite link.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM guests WHERE id = ?')->execute([(int)$_POST['id']]);
        setFlash('success', 'Guest removed.');
    } elseif ($action === 'bulk_assign') {
        $ids = $_POST['selected_ids'] ?? [];
        $venue = in_array($_POST['bulk_venue'] ?? '', ['venue_1', 'venue_2', 'both'], true) ? $_POST['bulk_venue'] : 'both';
        if (is_array($ids) && !empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $params = array_merge([$venue], array_map('intval', $ids));
            $pdo->prepare("UPDATE guests SET assigned_venue = ? WHERE id IN ($placeholders)")->execute($params);
            setFlash('success', count($ids) . ' guest(s) updated to ' . $venue . '.');
        }
    } elseif ($action === 'import_csv' && !empty($_FILES['csv_file']['tmp_name'])) {
        $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
        $imported = 0;
        if ($handle) {
            $rowIdx = 0;
            $ins = $pdo->prepare('INSERT INTO guests (name, phone, relation, assigned_venue, unique_token, max_guests) VALUES (?,?,?,?,?,?)');
            while (($row = fgetcsv($handle)) !== false) {
                $rowIdx++;
                if ($rowIdx === 1 && isset($row[0]) && stripos($row[0], 'name') !== false) continue;
                $gName = trim((string)($row[0] ?? ''));
                if ($gName === '') continue;
                $gPhone = trim((string)($row[1] ?? ''));
                $gRel   = trim((string)($row[2] ?? 'Guest'));
                $gVenue = in_array(trim((string)($row[3] ?? 'both')), ['venue_1', 'venue_2', 'both'], true) ? trim($row[3]) : 'both';
                $gMax   = max(1, (int)($row[4] ?? 2));
                $ins->execute([$gName, $gPhone, $gRel, $gVenue, generateGuestToken($gName), $gMax]);
                $imported++;
            }
            fclose($handle);
        }
        setFlash('success', $imported . ' guest(s) imported from CSV.');
    }

    header('Location: guests.php');
    exit;
}

$editGuest = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM guests WHERE id = ?');
    $s->execute([(int)$_GET['edit']]);
    $editGuest = $s->fetch() ?: null;
}

$filterVenue = $_GET['venue'] ?? '';
$search      = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT * FROM guests WHERE 1=1';
$params = [];
if (in_array($filterVenue, ['venue_1', 'venue_2', 'both'], true)) {
    $sql .= ' AND assigned_venue = ?';
    $params[] = $filterVenue;
}
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR phone LIKE ? OR relation LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$guests = $stmt->fetchAll();
?>

<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <!-- Add/Edit Guest -->
    <form method="POST" class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-3">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($editGuest['id'] ?? 0) ?>">
        <h3 class="text-base font-bold text-[#6B0F1A]"><?= $editGuest ? 'Edit Guest' : 'Add New Guest' ?></h3>

        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Guest Name</label>
            <input type="text" name="name" required value="<?= e($editGuest['name'] ?? '') ?>" placeholder="Rahim Uncle & Family" class="w-full px-3 py-2 border rounded-lg text-sm">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Phone</label>
                <input type="text" name="phone" value="<?= e($editGuest['phone'] ?? '') ?>" placeholder="+88017..." class="w-full px-3 py-2 border rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Max Guests</label>
                <input type="number" name="max_guests" min="1" max="20" value="<?= (int)($editGuest['max_guests'] ?? 2) ?>" class="w-full px-3 py-2 border rounded-lg text-sm">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Relation / Category</label>
                <input type="text" name="relation" value="<?= e($editGuest['relation'] ?? 'Family & Friends') ?>" class="w-full px-3 py-2 border rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Assigned Venue</label>
                <select name="assigned_venue" class="w-full px-3 py-2 border rounded-lg text-sm">
                    <option value="both" <?= ($editGuest['assigned_venue'] ?? '') === 'both' ? 'selected' : '' ?>>Both Venues</option>
                    <option value="venue_1" <?= ($editGuest['assigned_venue'] ?? '') === 'venue_1' ? 'selected' : '' ?>>Venue 1 Only</option>
                    <option value="venue_2" <?= ($editGuest['assigned_venue'] ?? '') === 'venue_2' ? 'selected' : '' ?>>Venue 2 Only</option>
                </select>
            </div>
        </div>
        <div class="flex gap-2 pt-1">
            <button type="submit" class="px-5 py-2 rounded-lg bg-[#6B0F1A] text-white text-sm font-semibold">Save Guest</button>
            <?php if ($editGuest): ?><a href="guests.php" class="px-4 py-2 rounded-lg border text-sm">Cancel</a><?php endif; ?>
        </div>
    </form>

    <!-- CSV Import -->
    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-3">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="import_csv">
        <h3 class="text-base font-bold text-[#6B0F1A]">Import Guests from CSV</h3>
        <p class="text-xs text-slate-500">Columns: <code>name, phone, relation, assigned_venue (venue_1|venue_2|both), max_guests</code></p>
        <input type="file" name="csv_file" accept=".csv" required class="w-full text-sm">
        <button type="submit" class="px-5 py-2 rounded-lg bg-amber-500 text-[#3b070e] text-sm font-bold">Import CSV</button>
    </form>

    <!-- Search & Filter -->
    <form method="GET" class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm space-y-3">
        <h3 class="text-base font-bold text-[#6B0F1A]">Search &amp; Filter</h3>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search name, phone, relation..." class="w-full px-3 py-2 border rounded-lg text-sm">
        <select name="venue" class="w-full px-3 py-2 border rounded-lg text-sm">
            <option value="">All Venues</option>
            <option value="venue_1" <?= $filterVenue === 'venue_1' ? 'selected' : '' ?>>Venue 1</option>
            <option value="venue_2" <?= $filterVenue === 'venue_2' ? 'selected' : '' ?>>Venue 2</option>
            <option value="both" <?= $filterVenue === 'both' ? 'selected' : '' ?>>Both</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="px-5 py-2 rounded-lg bg-slate-800 text-white text-sm font-semibold">Filter</button>
            <a href="guests.php" class="px-4 py-2 rounded-lg border text-sm">Reset</a>
        </div>
    </form>
</div>

<!-- Guest Table + Bulk Assign -->
<div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm overflow-x-auto">
    <form method="POST" id="bulk-form">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="bulk_assign">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h3 class="text-base font-bold text-[#6B0F1A]">Guest List (<?= count($guests) ?>)</h3>
            <div class="flex items-center gap-2">
                <select name="bulk_venue" class="px-3 py-1.5 border rounded-lg text-xs">
                    <option value="venue_1">Assign Selected → Venue 1</option>
                    <option value="venue_2">Assign Selected → Venue 2</option>
                    <option value="both">Assign Selected → Both</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 text-[#3b070e] text-xs font-bold">Apply Bulk</button>
            </div>
        </div>

        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b">
                <tr>
                    <th class="py-2 pr-2"><input type="checkbox" id="select-all-guests"></th>
                    <th class="py-2 px-2">Name</th>
                    <th class="py-2 px-2">Phone / Relation</th>
                    <th class="py-2 px-2">Venue</th>
                    <th class="py-2 px-2">Invite Link &amp; WhatsApp</th>
                    <th class="py-2 pl-2 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($guests as $g):
                    $invUrl = getGuestInviteUrl($g['unique_token']);
                    $waMsg  = "Assalamu Alaikum / Greetings {$g['name']},\nYou are cordially invited to the wedding of {$coupleTitle}! Open your personal royal invitation here:\n{$invUrl}";
                    $waPhone = preg_replace('/\D+/', '', (string)$g['phone']);
                    $waLink = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($waMsg);
                ?>
                <tr>
                    <td class="py-3 pr-2"><input type="checkbox" name="selected_ids[]" value="<?= (int)$g['id'] ?>" class="guest-chk"></td>
                    <td class="py-3 px-2 font-semibold text-slate-800"><?= e($g['name']) ?></td>
                    <td class="py-3 px-2 text-xs text-slate-600"><?= e($g['phone']) ?><br><span class="text-slate-400"><?= e($g['relation']) ?></span></td>
                    <td class="py-3 px-2">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold uppercase bg-amber-100 text-amber-900">
                            <?= e(str_replace('_', ' ', $g['assigned_venue'])) ?>
                        </span>
                    </td>
                    <td class="py-3 px-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" data-url="<?= e($invUrl) ?>" class="copy-link-btn px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-xs font-semibold">
                                Copy Link
                            </button>
                            <a href="<?= e($waLink) ?>" target="_blank" rel="noopener"
                               class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                                WhatsApp
                            </a>
                        </div>
                    </td>
                    <td class="py-3 pl-2 text-right space-x-2">
                        <a href="?edit=<?= (int)$g['id'] ?>" class="text-xs font-semibold text-blue-600 hover:underline">Edit</a>
                        <button type="submit" form="del-guest-<?= (int)$g['id'] ?>" class="text-xs font-semibold text-red-600 hover:underline">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </form>

    <?php foreach ($guests as $g): ?>
    <form id="del-guest-<?= (int)$g['id'] ?>" method="POST" onsubmit="return confirm('Delete guest?');">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
    </form>
    <?php endforeach; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const selectAll = document.getElementById('select-all-guests');
    if (selectAll) {
        selectAll.addEventListener('change', () => {
            document.querySelectorAll('.guest-chk').forEach(cb => cb.checked = selectAll.checked);
        });
    }
    document.querySelectorAll('.copy-link-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            await navigator.clipboard.writeText(btn.dataset.url);
            const orig = btn.textContent;
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = orig; }, 1500);
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
