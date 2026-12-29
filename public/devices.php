<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

require __DIR__ . '/../src/db.php';
$config = require __DIR__ . '/../src/config.php';
$pdo = getDbConnection($config);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $uid      = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($_POST['device_uid'] ?? ''));
        $name     = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');

        if ($uid === '' || $name === '') {
            $error = 'Device UID dan Nama Perangkat wajib diisi.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO devices (device_uid, name, location, status) VALUES (?, ?, ?, "offline")');
                $stmt->execute([$uid, $name, $location ?: null]);
                $message = "Perangkat {$uid} berhasil ditambahkan.";
            } catch (PDOException $e) {
                $error = 'Device UID sudah terdaftar.';
            }
        }
    } elseif ($action === 'edit') {
        $id       = (int) ($_POST['id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');

        if ($id > 0 && $name !== '') {
            $stmt = $pdo->prepare('UPDATE devices SET name = ?, location = ? WHERE id = ?');
            $stmt->execute([$name, $location ?: null, $id]);
            $message = 'Perangkat berhasil diperbarui.';
        } else {
            $error = 'Nama perangkat wajib diisi.';
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM devices WHERE id = ?');
            $stmt->execute([$id]);
            $message = 'Perangkat berhasil dihapus.';
        }
    }
}

$devices = $pdo->query('SELECT id, device_uid, name, location, status, last_seen FROM devices ORDER BY id ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Perangkat — Telemetry Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 text-stone-900 min-h-screen font-sans antialiased">
    <header class="bg-stone-900 text-white border-b border-stone-800">
        <div class="max-w-5xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="font-mono text-xs uppercase tracking-widest px-2 py-1 bg-amber-500 text-stone-950 font-semibold rounded">ESP32</span>
                <h1 class="text-base font-semibold tracking-tight">Kelola Perangkat</h1>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="/index.php" class="text-stone-300 hover:text-white underline text-xs font-medium">← Kembali ke Dashboard</a>
                <a href="/logout.php" class="text-stone-400 hover:text-white underline text-xs font-medium">Keluar</a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-6 space-y-6">
        <?php if ($message): ?>
            <div class="p-3 text-sm bg-emerald-50 border border-emerald-300 text-emerald-800 rounded">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="p-3 text-sm bg-red-50 border border-red-300 text-red-800 rounded">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Add Device Form -->
        <section class="bg-white border border-stone-300 rounded-md p-5 shadow-sm">
            <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-stone-700 mb-4">Tambah Perangkat Baru</h2>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="action" value="add">
                <div>
                    <label class="block text-xs font-medium uppercase tracking-wide text-stone-500 mb-1">Device UID (MQTT)</label>
                    <input type="text" name="device_uid" placeholder="esp32-thing-02" required
                        class="w-full px-3 py-2 text-sm font-mono border border-stone-300 rounded focus:outline-none focus:border-stone-800">
                </div>
                <div>
                    <label class="block text-xs font-medium uppercase tracking-wide text-stone-500 mb-1">Nama Perangkat</label>
                    <input type="text" name="name" placeholder="Sensor Ruang NOC" required
                        class="w-full px-3 py-2 text-sm border border-stone-300 rounded focus:outline-none focus:border-stone-800">
                </div>
                <div>
                    <label class="block text-xs font-medium uppercase tracking-wide text-stone-500 mb-1">Lokasi</label>
                    <input type="text" name="location" placeholder="Lantai 2"
                        class="w-full px-3 py-2 text-sm border border-stone-300 rounded focus:outline-none focus:border-stone-800">
                </div>
                <button type="submit"
                    class="py-2 px-4 bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium rounded transition-colors">
                    + Tambah
                </button>
            </form>
        </section>

        <!-- Devices Table -->
        <section class="bg-white border border-stone-300 rounded-md p-5 shadow-sm">
            <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-stone-700 mb-4">Daftar Perangkat</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-stone-200 text-xs font-mono uppercase text-stone-500">
                            <th class="py-2 pr-4">Device UID</th>
                            <th class="py-2 pr-4">Nama</th>
                            <th class="py-2 pr-4">Lokasi</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 pr-4">Terakhir Dilihat</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 text-xs">
                        <?php foreach ($devices as $d): ?>
                            <tr>
                                <td class="py-2.5 pr-4 font-mono font-medium"><?= htmlspecialchars($d['device_uid']) ?></td>
                                <td class="py-2.5 pr-4" colspan="2">
                                    <form id="edit-<?= (int) $d['id'] ?>" method="POST" class="flex flex-wrap gap-2">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                        <input type="text" name="name" value="<?= htmlspecialchars($d['name']) ?>" required
                                            class="px-2 py-1 text-xs border border-stone-300 rounded w-44 focus:outline-none focus:border-stone-800">
                                        <input type="text" name="location" value="<?= htmlspecialchars($d['location'] ?? '') ?>" placeholder="Lokasi"
                                            class="px-2 py-1 text-xs border border-stone-300 rounded w-36 focus:outline-none focus:border-stone-800">
                                    </form>
                                </td>
                                <td class="py-2.5 pr-4 font-mono">
                                    <?php if ($d['status'] === 'online'): ?>
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">ONLINE</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded bg-red-100 text-red-800">OFFLINE</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 pr-4 font-mono text-stone-500"><?= htmlspecialchars($d['last_seen'] ?? '-') ?></td>
                                <td class="py-2.5 text-right space-x-3 whitespace-nowrap">
                                    <button type="submit" form="edit-<?= (int) $d['id'] ?>" class="text-stone-800 hover:text-stone-950 font-medium underline">Simpan</button>
                                    <form method="POST" onsubmit="return confirm('Hapus perangkat ini?');" class="inline">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-800 underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
