<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/layout.php';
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

renderLayoutStart('Kelola Perangkat', 'devices');
?>
    <?php if ($message): ?>
        <div class="p-3 text-sm bg-emerald-500/10 border border-emerald-500/30 text-emerald-500 rounded-md">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="p-3 text-sm bg-red-500/10 border border-red-500/30 text-red-500 rounded-md">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Add Device Form -->
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5">
        <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-4">Tambah Perangkat Baru</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block text-xs font-mono uppercase text-slate-500 dark:text-slate-400 mb-1">Device UID (MQTT)</label>
                <input type="text" name="device_uid" placeholder="esp32-thing-02" required
                    class="w-full px-3 py-2 text-sm font-mono border border-slate-300 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-mono uppercase text-slate-500 dark:text-slate-400 mb-1">Nama Perangkat</label>
                <input type="text" name="name" placeholder="Sensor Ruang NOC" required
                    class="w-full px-3 py-2 text-sm border border-slate-300 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-mono uppercase text-slate-500 dark:text-slate-400 mb-1">Lokasi</label>
                <input type="text" name="location" placeholder="Lantai 2"
                    class="w-full px-3 py-2 text-sm border border-slate-300 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 focus:outline-none">
            </div>
            <button type="submit"
                class="py-2 px-4 bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-medium rounded-md transition-colors">
                + Tambah
            </button>
        </form>
    </section>

    <!-- Devices Table -->
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg p-5">
        <h2 class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-4">Daftar Perangkat</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-slate-200 dark:border-slate-800 text-xs font-mono uppercase text-slate-500 dark:text-slate-400">
                        <th class="py-2 pr-4">Device UID</th>
                        <th class="py-2 pr-4">Nama &amp; Lokasi</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 pr-4">Terakhir Dilihat</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <?php foreach ($devices as $d): ?>
                        <tr>
                            <td class="py-2.5 pr-4 font-mono font-medium"><?= htmlspecialchars($d['device_uid']) ?></td>
                            <td class="py-2.5 pr-4">
                                <form id="edit-<?= (int) $d['id'] ?>" method="POST" class="flex flex-wrap gap-2">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                    <input type="text" name="name" value="<?= htmlspecialchars($d['name']) ?>" required
                                        class="px-2 py-1 text-xs border border-slate-300 dark:border-slate-700 rounded bg-white dark:bg-slate-800 w-44 focus:outline-none">
                                    <input type="text" name="location" value="<?= htmlspecialchars($d['location'] ?? '') ?>" placeholder="Lokasi"
                                        class="px-2 py-1 text-xs border border-slate-300 dark:border-slate-700 rounded bg-white dark:bg-slate-800 w-36 focus:outline-none">
                                </form>
                            </td>
                            <td class="py-2.5 pr-4 font-mono">
                                <?php if ($d['status'] === 'online'): ?>
                                    <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-500 border border-emerald-500/20">ONLINE</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded bg-red-500/10 text-red-500 border border-red-500/20">OFFLINE</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 pr-4 font-mono text-slate-500 dark:text-slate-400"><?= htmlspecialchars($d['last_seen'] ?? '-') ?></td>
                            <td class="py-2.5 text-right space-x-3 whitespace-nowrap">
                                <button type="submit" form="edit-<?= (int) $d['id'] ?>" class="text-sky-500 hover:text-sky-400 font-medium underline">Simpan</button>
                                <form method="POST" onsubmit="return confirm('Hapus perangkat ini?');" class="inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                    <button type="submit" class="text-red-500 hover:text-red-400 underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php renderLayoutEnd(); ?>
