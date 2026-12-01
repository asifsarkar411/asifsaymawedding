<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

$totalGuests = (int)$pdo->query('SELECT COUNT(*) FROM guests')->fetchColumn();
$venueCounts = $pdo->query('SELECT assigned_venue, COUNT(*) as cnt FROM guests GROUP BY assigned_venue')->fetchAll(PDO::FETCH_KEY_PAIR);

$rsvpCounts = $pdo->query('SELECT status, COUNT(*) as cnt FROM rsvps GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$yesCount   = (int)($rsvpCounts['yes'] ?? 0);
$noCount    = (int)($rsvpCounts['no'] ?? 0);
$maybeCount = (int)($rsvpCounts['maybe'] ?? 0);

$totalHeadcount = (int)$pdo->query("SELECT COALESCE(SUM(num_guests), 0) FROM rsvps WHERE status IN ('yes', 'maybe')")->fetchColumn();
$recentRsvps    = $pdo->query('SELECT * FROM rsvps ORDER BY created_at DESC LIMIT 8')->fetchAll();
?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Total Invited Guests</p>
        <p class="text-3xl font-bold text-[#6B0F1A] mt-2"><?= $totalGuests ?></p>
        <p class="text-xs text-slate-500 mt-1">
            V1: <?= (int)($venueCounts['venue_1'] ?? 0) ?> • V2: <?= (int)($venueCounts['venue_2'] ?? 0) ?> • Both: <?= (int)($venueCounts['both'] ?? 0) ?>
        </p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs uppercase tracking-wider text-slate-500 font-semibold">RSVP Yes / Maybe / No</p>
        <p class="text-3xl font-bold text-emerald-700 mt-2"><?= $yesCount ?> <span class="text-base font-normal text-amber-600">/ <?= $maybeCount ?></span> <span class="text-base font-normal text-red-600">/ <?= $noCount ?></span></p>
        <p class="text-xs text-slate-500 mt-1">Total responses: <?= $yesCount + $maybeCount + $noCount ?></p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Confirmed Headcount</p>
        <p class="text-3xl font-bold text-[#C9A227] mt-2"><?= $totalHeadcount ?></p>
        <p class="text-xs text-slate-500 mt-1">Attending guests (Yes + Maybe)</p>
    </div>
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
        <p class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Quick Actions</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="guests.php" class="px-3 py-1.5 rounded-lg bg-[#6B0F1A] text-white text-xs font-semibold">+ Add Guest</a>
            <a href="settings.php" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold">Theme</a>
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <!-- Chart -->
    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
        <h3 class="text-base font-bold text-slate-800 mb-4">RSVP Breakdown</h3>
        <div class="h-64 flex items-center justify-center">
            <canvas id="rsvpChart"></canvas>
        </div>
    </div>

    <!-- Recent RSVPs -->
    <div class="lg:col-span-2 bg-white rounded-xl p-6 border border-slate-200 shadow-sm overflow-x-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-800">Recent RSVPs</h3>
            <a href="rsvps.php" class="text-xs font-semibold text-[#6B0F1A] hover:underline">View All →</a>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b">
                <tr>
                    <th class="py-2 pr-3">Guest</th>
                    <th class="py-2 px-3">Status</th>
                    <th class="py-2 px-3">Guests</th>
                    <th class="py-2 px-3">Venue</th>
                    <th class="py-2 pl-3">Message</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php if (empty($recentRsvps)): ?>
                <tr><td colspan="5" class="py-6 text-center text-slate-400">No RSVPs yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentRsvps as $r): ?>
                <tr>
                    <td class="py-2.5 pr-3 font-medium"><?= e($r['guest_name']) ?></td>
                    <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold uppercase
                            <?= $r['status'] === 'yes' ? 'bg-emerald-100 text-emerald-800' : ($r['status'] === 'maybe' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') ?>">
                            <?= e($r['status']) ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3"><?= (int)$r['num_guests'] ?></td>
                    <td class="py-2.5 px-3 text-xs uppercase"><?= e($r['venue_choice']) ?></td>
                    <td class="py-2.5 pl-3 text-slate-600 truncate max-w-[200px]"><?= e($r['message']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('rsvpChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Yes', 'Maybe', 'No'],
                datasets: [{
                    data: [<?= $yesCount ?>, <?= $maybeCount ?>, <?= $noCount ?>],
                    backgroundColor: ['#059669', '#d97706', '#dc2626'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
