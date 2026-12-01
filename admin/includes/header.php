<?php
require_once dirname(__DIR__, 2) . '/includes/auth.php';
requireAdmin();

$currentPage = basename($_SERVER['PHP_SELF']);
$flash = getFlash();

$navItems = [
    ['file' => 'dashboard.php', 'label' => 'Dashboard'],
    ['file' => 'settings.php',  'label' => 'Site & Theme Settings'],
    ['file' => 'couple.php',    'label' => 'Couple Profiles'],
    ['file' => 'timeline.php',  'label' => 'Love Story Timeline'],
    ['file' => 'events.php',    'label' => 'Event Schedule'],
    ['file' => 'venues.php',    'label' => 'Venues & Maps'],
    ['file' => 'gallery.php',   'label' => 'Photo Gallery'],
    ['file' => 'guests.php',    'label' => 'Guests & Invites'],
    ['file' => 'rsvps.php',     'label' => 'RSVP Responses'],
    ['file' => 'profile.php',   'label' => 'Change Password'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin Panel') ?> — Royal Wedding Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">

<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-[#4a0a12] text-amber-50 transform -translate-x-full md:translate-x-0 md:static transition-transform duration-200 flex flex-col">
        <div class="p-5 border-b border-amber-500/30 flex items-center justify-between">
            <div>
                <h1 class="text-lg font-bold text-amber-300 tracking-wide">Royal Wedding</h1>
                <p class="text-xs text-amber-100/70">Admin Control Panel</p>
            </div>
            <button id="close-sidebar-btn" type="button" class="md:hidden text-amber-200 text-xl">&times;</button>
        </div>

        <nav class="flex-1 p-3 space-y-1 overflow-y-auto">
            <?php foreach ($navItems as $item):
                $active = ($currentPage === $item['file']);
            ?>
            <a href="<?= e($item['file']) ?>"
               class="block px-4 py-2.5 rounded-lg text-sm font-medium transition <?= $active ? 'bg-amber-500 text-[#3b070e] font-semibold' : 'text-amber-100/90 hover:bg-white/10' ?>">
                <?= e($item['label']) ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <div class="p-4 border-t border-amber-500/30 space-y-2">
            <a href="<?= e(BASE_URL . '/index.php') ?>" target="_blank"
               class="block w-full text-center py-2 px-3 rounded-lg border border-amber-400 text-amber-300 text-xs font-semibold uppercase tracking-wider hover:bg-amber-400 hover:text-[#3b070e] transition">
                Live Preview ↗
            </a>
            <a href="logout.php"
               class="block w-full text-center py-2 px-3 rounded-lg bg-black/30 text-amber-100 text-xs font-semibold hover:bg-black/50 transition">
                Logout (<?= e($_SESSION['admin_username'] ?? 'admin') ?>)
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Mobile Header -->
        <header class="bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between md:px-8">
            <div class="flex items-center gap-3">
                <button id="open-sidebar-btn" type="button" class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-700">
                    ☰
                </button>
                <h2 class="text-lg sm:text-xl font-bold text-slate-800"><?= e($pageTitle ?? 'Dashboard') ?></h2>
            </div>
            <a href="<?= e(BASE_URL . '/index.php') ?>" target="_blank" class="text-xs font-semibold text-[#6B0F1A] hover:underline">
                View Invitation ↗
            </a>
        </header>

        <main class="flex-1 p-4 md:p-8 max-w-7xl w-full mx-auto">
            <?php if ($flash): ?>
            <div class="mb-6 px-4 py-3 rounded-lg border text-sm font-medium <?= $flash['type'] === 'error' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
                <?= e($flash['message']) ?>
            </div>
            <?php endif; ?>
