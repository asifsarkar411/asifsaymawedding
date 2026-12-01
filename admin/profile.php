<?php
$pageTitle = 'Change Password';
require_once __DIR__ . '/includes/header.php';

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        setFlash('error', 'Invalid CSRF token.');
        header('Location: profile.php');
        exit;
    }

    $current = (string)($_POST['current_password'] ?? '');
    $newPass = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($current, $user['password_hash'])) {
        setFlash('error', 'Current password is incorrect.');
    } elseif (strlen($newPass) < 8) {
        setFlash('error', 'New password must be at least 8 characters.');
    } elseif ($newPass !== $confirm) {
        setFlash('error', 'New passwords do not match.');
    } else {
        $newHash = password_hash($newPass, PASSWORD_BCRYPT);
        $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([$newHash, $_SESSION['admin_id']]);
        setFlash('success', 'Password updated successfully.');
    }

    header('Location: profile.php');
    exit;
}
?>

<div class="max-w-md bg-white rounded-xl p-6 border border-slate-200 shadow-sm">
    <h3 class="text-lg font-bold text-[#6B0F1A] mb-4">Change Admin Password</h3>
    <form method="POST" class="space-y-4">
        <?= csrfField() ?>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Current Password</label>
            <input type="password" name="current_password" required class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">New Password (min 8 chars)</label>
            <input type="password" name="new_password" required minlength="8" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Confirm New Password</label>
            <input type="password" name="confirm_password" required minlength="8" class="w-full px-3 py-2 border rounded-lg">
        </div>
        <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#6B0F1A] text-white text-sm font-semibold">
            Update Password
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
