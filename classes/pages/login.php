<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    verifyCsrf();
    session_destroy();
    header('Location: login.php');
    exit;
}

if (currentUser() !== null) {
    header('Location: ../index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $db = new Database();
            $user = Pengguna::authenticate($db->getConnection(), $username, $password);

            if ($user !== null) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => $user->getId(),
                    'nama' => $user->getNama(),
                    'username' => $user->getUsername(),
                    'role' => $user->getRole(),
                ];
                header('Location: ../index.php');
                exit;
            }

            $error = 'Username atau password salah.';
        } catch (Throwable $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="id" class="fi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#f59e0b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Login — KlikMart</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        var theme = localStorage.getItem('klikmart_theme') || localStorage.getItem('sundara_theme');
        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        gray: {
                            50: '#fafafa',
                            100: '#f4f4f5',
                            200: '#e4e4e7',
                            300: '#d4d4d8',
                            400: '#a1a1aa',
                            500: '#71717a',
                            600: '#52525b',
                            700: '#3f3f46',
                            800: '#27272a',
                            900: '#18181b',
                            950: '#09090b'
                        },
                        primary: {
                            50: '#fffbeb',
                            100: '#fef3c7',
                            200: '#fde68a',
                            300: '#fcd34d',
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                            800: '#92400e',
                            900: '#78350f',
                            950: '#451a03'
                        }
                    },
                    fontFamily: {
                        sans: ['"Inter"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace']
                    }
                }
            }
        }
    </script>
    <style>
        html { color-scheme: light; }
        html.dark { color-scheme: dark; }
        button, input { touch-action: manipulation; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(113, 113, 122, 0.3); border-radius: 9999px; }
        html.dark ::-webkit-scrollbar-thumb { background: rgba(161, 161, 170, 0.22); }
        ::-webkit-scrollbar-button { display: none; }
    </style>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-gray-50 text-gray-950 dark:bg-gray-950 dark:text-white font-sans antialiased min-h-[100dvh] flex items-center justify-center p-4 transition-colors duration-150">

    <button type="button" onclick="toggleDarkMode()" aria-label="Ganti Tema" class="fixed top-4 right-4 p-2.5 rounded-xl bg-white dark:bg-gray-900 text-gray-600 dark:text-amber-400 ring-1 ring-gray-950/10 dark:ring-white/15 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-800 transition" title="Ganti Tema">
        <i data-lucide="moon" class="w-4 h-4 dark:hidden"></i>
        <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
    </button>

    <div class="w-full max-w-md bg-white dark:bg-gray-900 rounded-2xl ring-1 ring-gray-950/5 dark:ring-white/10 shadow-xl p-5 sm:p-8 space-y-5 sm:space-y-6">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-primary-500 text-white flex items-center justify-center shadow-sm">
                <i data-lucide="store" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-bold text-xl tracking-tight text-gray-950 dark:text-white">KlikMart</span>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Sistem POS &amp; Monitoring Inventori</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-400/10 text-rose-700 dark:text-rose-400 ring-1 ring-rose-600/20 text-xs font-medium flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5" for="username">Username</label>
                <div class="relative">
                    <i data-lucide="user" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="username" name="username" placeholder="Masukkan username" required autofocus
                        class="w-full pl-9 pr-3 py-2.5 text-base sm:text-sm bg-white dark:bg-gray-950 text-gray-950 dark:text-white rounded-xl ring-1 ring-gray-950/10 dark:ring-white/15 focus:ring-2 focus:ring-primary-500 outline-none transition">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5" for="password">Password</label>
                <div class="relative">
                    <i data-lucide="lock" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required
                        class="w-full pl-9 pr-3 py-2.5 text-base sm:text-sm bg-white dark:bg-gray-950 text-gray-950 dark:text-white rounded-xl ring-1 ring-gray-950/10 dark:ring-white/15 focus:ring-2 focus:ring-primary-500 outline-none transition">
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-primary-600 hover:bg-primary-500 text-white font-semibold text-sm shadow-sm flex items-center justify-center gap-2 transition">
                <i data-lucide="log-in" class="w-4 h-4"></i>
                <span>Sign In</span>
            </button>
        </form>

        <div class="pt-4 border-t border-gray-100 dark:border-white/10 text-xs text-gray-500 dark:text-gray-400 flex flex-wrap items-center justify-between gap-2">
            <span>Akun Demo Admin:</span>
            <span class="font-mono font-semibold text-gray-700 dark:text-gray-300">admin / admin123</span>
        </div>
    </div>

    <script>
        function toggleDarkMode() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('klikmart_theme', isDark ? 'dark' : 'light');
            localStorage.removeItem('sundara_theme');
        }
        lucide.createIcons();
    </script>
</body>

</html>