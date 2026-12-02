<!DOCTYPE html>
<html lang="id">
<head>
    <base href="<?= e($baseUrl) ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123bb5">
    <title>RuangBuku — Katalog Buku USH</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
    <div class="topbar">
        <div class="container">
            <span>USH ? KATALOG BUKU DIGITAL <span class="brand-note"> / RUANG BELAJAR DIGITAL</span></span>
            <span>Katalog Buku Digital <b>↗</b></span>
        </div>
    </div>
    <header>
        <div class="container nav">
            <a href="index.php" class="brand">
                <span class="brand-icon">▥</span>
                <span>Ruang<span class="brand-blue">Buku</span><small>KATALOG DIGITAL USH</small></span>
            </a>
            <button class="menu-toggle" aria-label="Buka navigasi" aria-expanded="false">☰</button>
            <nav id="navigation">
                <a class="<?= $page === 'home' ? 'active' : '' ?>" href="index.php">Beranda</a>
                <a class="<?= in_array($page, ['catalog', 'detail']) ? 'active' : '' ?>" href="katalog.php">Katalog Buku</a>
                <a class="<?= $page === 'categories' ? 'active' : '' ?>" href="kategori.php">Kategori</a>
            </nav>
            <div class="nav-actions">
                <?php if (isset($_SESSION['user'])): ?>
                    <a href="admin/dashboard.php" class="btn small">Dashboard</a>
                    <form method="post" action="auth/logout.php">
                        <?php csrf(); ?>
                        <input type="hidden" name="action" value="logout">
                        <button class="text-button">Keluar</button>
                    </form>
                <?php else: ?>
                    <a href="auth/login.php" class="login-link">Masuk</a>
                    <a href="auth/register.php" class="btn small">Daftar <span>↗</span></a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <main>
