<?php
require_once dirname(__DIR__) . '/includes/auth.php';
ensureSession();

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Security token mismatch. Please refresh and try again.';
    } else {
        $username = (string)($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $res = attemptAdminLogin($username, $password);
        if ($res['ok']) {
            header('Location: dashboard.php');
            exit;
        }
        $error = $res['error'] ?? 'Login failed.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Royal Wedding</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#3f070e] flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-[#FFF8EC] rounded-2xl shadow-2xl border-2 border-[#C9A227] p-8">
        <div class="text-center mb-6">
            <p class="text-xs uppercase tracking-[0.25em] text-[#C9A227] font-bold">Royal Wedding</p>
            <h1 class="text-2xl font-bold text-[#6B0F1A] mt-1">Admin Panel Login</h1>
        </div>

        <?php if ($error): ?>
        <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            <?= e($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <?= csrfField() ?>
            <div>
                <label class="block text-sm font-semibold text-[#3B2A20] mb-1">Username</label>
                <input type="text" name="username" required autofocus
                       class="w-full px-4 py-2.5 rounded-lg border border-[#C9A227]/60 bg-white focus:outline-none focus:ring-2 focus:ring-[#C9A227]">
            </div>
            <div>
                <label class="block text-sm font-semibold text-[#3B2A20] mb-1">Password</label>
                <input type="password" name="password" required
                       class="w-full px-4 py-2.5 rounded-lg border border-[#C9A227]/60 bg-white focus:outline-none focus:ring-2 focus:ring-[#C9A227]">
            </div>
            <button type="submit"
                    class="w-full py-3 rounded-lg bg-[#6B0F1A] text-[#FFF8EC] font-semibold uppercase tracking-wider text-sm hover:opacity-95 transition">
                Sign In
            </button>
        </form>
        <p class="mt-5 text-center text-xs text-slate-500">
            <a href="<?= e(BASE_URL . '/index.php') ?>" class="hover:underline">← Back to Invitation</a>
        </p>
    </div>
</body>
</html>
