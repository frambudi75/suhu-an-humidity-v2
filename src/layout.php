<?php

function renderLayoutStart(string $title, string $activePage, string $headerExtra = ''): void
{
    $username = htmlspecialchars($_SESSION['username'] ?? 'admin');
    $navItems = [
        'overview' => ['href' => '/overview.php', 'label' => 'Overview'],
        'detail'   => ['href' => '/index.php',    'label' => 'Detail Grafik'],
        'reports'  => ['href' => '/reports.php',  'label' => 'Laporan'],
        'devices'  => ['href' => '/devices.php',  'label' => 'Kelola Perangkat'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> — ESP32.TELEMETRY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <style>
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(100, 116, 139, 0.4); border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(100, 116, 139, 0.7); }
    </style>
</head>
<body class="bg-slate-100 dark:bg-slate-950 text-slate-900 dark:text-slate-100 min-h-screen font-sans antialiased">
    <div class="flex min-h-screen">
        <aside class="w-60 shrink-0 bg-slate-900 text-slate-200 border-r border-slate-800 hidden md:flex flex-col justify-between">
            <div>
                <div class="px-5 py-4 border-b border-slate-800 flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span class="font-mono font-bold tracking-wider text-sm text-white">ESP32.TELEMETRY</span>
                </div>
                <nav class="p-3 space-y-1 text-sm">
                    <?php foreach ($navItems as $key => $item):
                        $isActive = $key === $activePage;
                        $cls = $isActive
                            ? 'bg-slate-800 text-white font-medium'
                            : 'text-slate-400 hover:bg-slate-800/60 hover:text-white';
                    ?>
                        <a href="<?= $item['href'] ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-md transition-colors <?= $cls ?>">
                            <span><?= $item['label'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <div class="p-4 border-t border-slate-800 text-xs flex items-center justify-between">
                <span class="font-mono text-slate-400"><?= $username ?></span>
                <a href="/logout.php" class="text-rose-400 hover:text-rose-300 font-medium">Keluar</a>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-6 py-3 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <h1 class="text-base font-semibold tracking-tight"><?= htmlspecialchars($title) ?></h1>
                    <?= $headerExtra ?>
                </div>
                <div class="flex items-center gap-3">
                    <div class="flex md:hidden items-center gap-2 text-xs">
                        <a href="/overview.php" class="underline">Overview</a>
                        <a href="/index.php" class="underline">Detail</a>
                        <a href="/reports.php" class="underline">Laporan</a>
                        <a href="/devices.php" class="underline">Perangkat</a>
                    </div>
                    <button id="themeToggle" type="button" class="px-3 py-1.5 text-xs font-mono border border-slate-300 dark:border-slate-700 rounded-md hover:bg-slate-100 dark:hover:bg-slate-800">
                        Light Mode
                    </button>
                </div>
            </header>
            <main class="p-6 space-y-6 max-w-7xl w-full mx-auto">
    <?php
}

function renderLayoutEnd(): void
{
    ?>
            </main>
        </div>
    </div>
    <script>
        (function () {
            const htmlEl = document.documentElement;
            const btn = document.getElementById('themeToggle');
            function applyTheme(dark) {
                htmlEl.classList.toggle('dark', dark);
                if (btn) btn.textContent = dark ? 'Light Mode' : 'Dark Mode';
                localStorage.setItem('theme', dark ? 'dark' : 'light');
                window.dispatchEvent(new CustomEvent('themechange', { detail: { dark } }));
            }
            applyTheme(localStorage.getItem('theme') !== 'light');
            if (btn) btn.addEventListener('click', () => applyTheme(!htmlEl.classList.contains('dark')));
        })();
    </script>
</body>
</html>
    <?php
}
