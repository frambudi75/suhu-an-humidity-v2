<?php
session_start();
require __DIR__ . '/../src/db.php';
$config = require __DIR__ . '/../src/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: /overview.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $pdo = getDbConnection($config);
    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: /overview.php');
        exit;
    }
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — ESP32.TELEMETRY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4 font-sans antialiased">
    <div class="w-full max-w-sm bg-slate-900 border border-slate-800 rounded-lg p-6 shadow-xl">
        <div class="mb-6 border-b border-slate-800 pb-4 flex items-center gap-2.5">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <div>
                <p class="text-[11px] font-mono uppercase tracking-wider text-slate-400">ESP32.TELEMETRY</p>
                <h1 class="text-lg font-semibold text-white">Masuk ke Dashboard</h1>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 p-3 text-sm bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded-md">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-mono uppercase tracking-wide text-slate-400 mb-1">Username</label>
                <input type="text" name="username" required autofocus
                    class="w-full px-3 py-2 text-sm bg-slate-950 border border-slate-700 rounded-md text-white focus:outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-mono uppercase tracking-wide text-slate-400 mb-1">Password</label>
                <input type="password" name="password" required
                    class="w-full px-3 py-2 text-sm bg-slate-950 border border-slate-700 rounded-md text-white focus:outline-none focus:border-emerald-500">
            </div>
            <button type="submit"
                class="w-full py-2 px-4 bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-medium rounded-md transition-colors">
                Masuk
            </button>
        </form>
    </div>
</body>
</html>
