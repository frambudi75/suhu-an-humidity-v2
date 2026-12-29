<?php
session_start();
require __DIR__ . '/../src/db.php';
$config = require __DIR__ . '/../src/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: /index.php');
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
        header('Location: /index.php');
        exit;
    }
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Telemetry Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 text-stone-900 min-h-screen flex items-center justify-center p-4 font-sans">
    <div class="w-full max-w-sm bg-white border border-stone-300 rounded-md p-6">
        <div class="mb-6 border-b border-stone-200 pb-4">
            <p class="text-xs font-mono uppercase tracking-wider text-stone-500">Telemetry System</p>
            <h1 class="text-xl font-semibold text-stone-900 mt-1">Masuk ke Dashboard</h1>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 p-3 text-sm bg-red-50 border border-red-300 text-red-800 rounded">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-medium uppercase tracking-wide text-stone-600 mb-1">Username</label>
                <input type="text" name="username" required autofocus
                    class="w-full px-3 py-2 text-sm border border-stone-300 rounded focus:outline-none focus:border-stone-800">
            </div>
            <div>
                <label class="block text-xs font-medium uppercase tracking-wide text-stone-600 mb-1">Password</label>
                <input type="password" name="password" required
                    class="w-full px-3 py-2 text-sm border border-stone-300 rounded focus:outline-none focus:border-stone-800">
            </div>
            <button type="submit"
                class="w-full py-2 px-4 bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium rounded transition-colors">
                Masuk
            </button>
        </form>
        <p class="mt-4 text-xs text-stone-500 font-mono">Default: admin / admin123</p>
    </div>
</body>
</html>
