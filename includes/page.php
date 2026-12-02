<?php

require dirname(__DIR__) . '/app.php';

// Tentukan halaman dari rute pemanggil atau parameter URL.
$page = $route ?? ($_GET['page'] ?? 'home');

if (!in_array($page, ['home','catalog','detail','categories','login','register','dashboard','manage','category-admin'], true)) { http_response_code(404); $page='404'; }

// Dashboard memerlukan login; pengelolaan buku dan kategori khusus admin.
$isAdminPage = in_array($page, ['dashboard','manage','category-admin'], true);

if ($isAdminPage && empty($_SESSION['user'])) redirect('auth/login.php');

if (in_array($page,['manage','category-admin'],true) && ($_SESSION['user']['role'] ?? '') !== 'admin') { http_response_code(403); $page='403'; }

// Ambil koleksi dari database dan siapkan pesan jika koneksi gagal.
try { $allBooks=books(); } catch (PDOException $ex) { $allBooks=[]; $error='Koneksi database belum siap. Periksa config/database.php dan impor database/schema.sql.'; }

if ($page === 'detail' && !array_filter($allBooks, fn($b) => (int)$b['id'] === (int)($_GET['id'] ?? 0))) http_response_code(404);

// Baca pilihan pencarian, kategori, dan pengurutan dari URL.
$q=trim($_GET['q'] ?? ''); $category=$_GET['category'] ?? ''; $sort=$_GET['sort'] ?? 'newest';

$filtered=array_values(array_filter($allBooks, fn($b)=>(!$q || stripos($b['title'].' '.$b['author'],$q)!==false) && (!$category || $b['category']===$category)));

if ($sort==='title') usort($filtered,fn($a,$b)=>strcasecmp($a['title'],$b['title']));

else usort($filtered,fn($a,$b)=>(int)$b['year']<=>(int)$a['year']);

$current=max(1,min((int)($_GET['p'] ?? 1),max(1,(int)ceil(count($filtered)/8))));

$visible=array_slice($filtered,($current-1)*8,8);

// Hitung hasil dan ambil hanya buku pada halaman katalog yang diminta.
if ($page === 'catalog' && !$error) {
 try {
  $where = []; $params = [];
  if ($q !== '') { $where[] = '(b.title LIKE ? OR b.author LIKE ?)'; $term = '%' . addcslashes($q, '%_\\') . '%'; $params[] = $term; $params[] = $term; }
  if ($category !== '') { $where[] = 'c.name = ?'; $params[] = $category; }
  $from = ' FROM books b JOIN categories c ON c.id=b.category_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
  $count = db()->prepare('SELECT COUNT(*)' . $from); $count->execute($params); $total = (int)$count->fetchColumn();
  $current = max(1, min((int)($_GET['p'] ?? 1), max(1, (int)ceil($total / 8))));
  $query = db()->prepare('SELECT b.*, c.name AS category' . $from . ($sort === 'title' ? ' ORDER BY b.title ASC, b.id DESC' : ' ORDER BY b.year DESC, b.id DESC') . ' LIMIT 8 OFFSET ' . (($current - 1) * 8));
  $query->execute($params); $visible = $query->fetchAll();
 } catch (PDOException $ex) { $error = 'Katalog tidak dapat dimuat dari database.'; $visible = []; $total = 0; }
} else { $total = count($filtered); }

// Gunakan gambar yang diunggah; jika belum ada, tampilkan sampul ilustrasi.
function cover(array $book, bool $large=false): void { if (!empty($book['image']) && !empty($book['id'])): ?><div class="book-cover <?= $large ? 'large' : '' ?> image-cover"><img src="image.php?id=<?= (int)$book['id'] ?>" alt="Sampul <?= e($book['title']) ?>"></div><?php return; endif; ?>
 <div class="book-cover <?= e($book['color'] ?? 'navy') ?> <?= $large?'large':'' ?>">
    <span class="cover-top">USH PRESS <span>✦</span>
    </span>
    <span class="cover-tag">
<?= e($book['tag'] ?? strtoupper($book['category'])) ?>
    </span>
    <strong>
<?= e($book['title']) ?>
    </strong>
    <span class="cover-art" aria-hidden="true">
    </span>
    <span class="cover-author">
<?= e($book['author']) ?>
    </span>
</div>

<?php }

// Tampilkan kartu buku yang terhubung ke halaman detail.
function card(array $book): void { ?>
<a class="book-card" href="detail.php?id=<?= (int)$book['id'] ?>">
<?php cover($book); ?>
    <div class="book-info">
        <span class="eyebrow">
<?= e($book['category']) ?>
        </span>
        <h3>
<?= e($book['title']) ?>
        </h3>
        <p>
<?= e($book['author']) ?>
        </p>
        <div class="book-bottom">
            <span>
<?= e($book['year']) ?>
            </span>
            <span>Lihat detail ↗</span>
        </div>
    </div>
</a>
<?php }

?>
<?php require __DIR__ . '/header.php'; ?>

<?php /* Tampilan beranda: pencarian, kategori, dan buku pilihan. */ ?>
<?php if($page==='home'): ?>

<section class="hero">
    <div class="hero-grid container">
        <div class="hero-copy">
            <span class="hero-label">
                <i>
                </i> PERPUSTAKAAN DALAM GENGGAMAN</span>
            <h1>Setiap buku,<br>awal dari <span>cerita<br>yang baru.</span>
            </h1>
            <p>Temukan ide, perluas wawasan, dan mulai petualangan<br class="desktop"> belajarmu. Semua ada di satu ruang.</p>
            <form class="hero-search" method="get" action="katalog.php">
                <input type="hidden" name="page" value="catalog">
                <span aria-hidden="true">⌕</span>
                <input name="q" aria-label="Cari buku atau penulis" placeholder="Cari judul buku atau nama penulis...">
                <button class="btn">Cari Buku <span>→</span>
                </button>
            </form>
            <div class="hero-tags">
                <span>Jelajahi:</span>
<?php foreach (array_slice($categories, 0, 3) as $cat): ?>
                <a href="katalog.php?category=<?= urlencode($cat) ?>">
<?= e($cat) ?>
                </a>
<?php endforeach; ?>
            </div>
            <div class="hero-stats">
                <div>
                    <strong>
<?= count($allBooks) ?>
                        <span>+</span>
                    </strong>
                    <small>Koleksi buku</small>
                </div>
                <div>
                    <strong>
<?= count($categories) ?>
                    </strong>
                    <small>Kategori pilihan</small>
                </div>
                <div>
                    <strong>∞</strong>
                    <small>Kesempatan belajar</small>
                </div>
            </div>
        </div>
        <div class="hero-visual" aria-label="Ilustrasi koleksi buku">
            <div class="orbit orbit-one">
            </div>
            <div class="orbit orbit-two">
            </div>
            <div class="visual-star">✦</div>
            <span class="float-label label-top">✧ &nbsp; Buka buku, buka dunia.</span>
            <div class="hero-book back">
<?php if (isset($allBooks[1])) cover($allBooks[1]); ?>
            </div>
            <div class="hero-book front">
<?php if (isset($allBooks[0])) cover($allBooks[0]); ?>
            </div>
            <span class="float-label label-bottom">
                <span class="label-icon">✓</span>
                <span>Teman belajar terbaik<small>Satu halaman setiap hari.</small>
                </span>
            </span>
            <div class="visual-dots">···<br>···<br>···</div>
        </div>
    </div>
</section>
<div class="value-strip container"><span><b>▤</b> Koleksi terkurasi</span><span><b>⌕</b> Pencarian yang mudah</span><span><b>◎</b> Akses kapan saja</span><span><b>♡</b> Dibuat untuk pembelajar</span></div>

<section class="section container">
    <div class="section-heading">
        <div>
            <span class="eyebrow">TEMUKAN MINATMU</span>
            <h2>Mulai dari rasa ingin tahu.</h2>
        </div>
        <a class="arrow-link" href="kategori.php">Semua kategori ↗</a>
    </div>
    <div class="category-grid">
<?php foreach($categories as $i=>$cat): ?>
        <a class="category-card" href="katalog.php?category=<?= urlencode($cat) ?>">
            <span class="category-icon">
<?= ['⌘','▥','✎','☀','⚛'][$i % 5] ?>
            </span>
            <h3>
<?= e($cat) ?>
            </h3>
            <span>
<?= count(array_filter($allBooks,fn($b)=>$b['category']===$cat)) ?> buku <b>↗</b>
            </span>
        </a>
<?php endforeach; ?>
    </div>
</section>

<section class="section container collection">
    <div class="section-heading">
        <div>
            <span class="eyebrow">RAK PILIHAN UNTUKMU</span>
            <h2>Bacaan baru, perspektif baru.</h2>
            <p>Temukan buku yang akan menemani langkah belajarmu berikutnya.</p>
        </div>
        <a href="katalog.php" class="btn outline">Lihat Semua Buku ↗</a>
    </div>
    <div class="book-grid">
<?php foreach(array_slice($allBooks,0,4) as $book) card($book); ?>
    </div>
</section>
<?php /* Tampilan katalog dan daftar kategori. */ ?>
<?php elseif($page==='catalog' || $page==='categories'): ?>

<section class="page-intro">
    <div class="container">
        <span class="eyebrow">RUANG UNTUK MENJELAJAH</span>
        <h1>
<?= $page==='categories'?'Temukan bidang favoritmu.':'Satu rak. Banyak kemungkinan.' ?>
        </h1>
        <p>Telusuri koleksi dan temukan bacaan yang tepat untukmu.</p>
    </div>
</section>
<section class="section container">

<?php if($page==='categories'): ?>
    <div class="category-grid">
<?php foreach($categories as $i=>$cat): ?>
        <a class="category-card" href="katalog.php?category=<?= urlencode($cat) ?>">
            <span class="category-icon">
<?= ['⌘','▥','✎','☀','⚛'][$i % 5] ?>
            </span>
            <h3>
<?= e($cat) ?>
            </h3>
            <span>Jelajahi koleksi ↗</span>
        </a>
<?php endforeach; ?>
    </div>
<?php else: ?>

    <form class="filter-bar" method="get" action="katalog.php">
        <input type="hidden" name="page" value="catalog">
        <label>Cari buku<input name="q" value="<?= e($q) ?>" placeholder="Judul atau penulis...">
        </label>
        <label>Kategori<select name="category">
                <option value="">Semua kategori</option>
<?php foreach($categories as $cat): ?>
                <option <?= $category===$cat?'selected':'' ?>>
<?= e($cat) ?>
                </option>
<?php endforeach; ?>
            </select>
        </label>
        <label>Urutkan<select name="sort">
                <option value="newest">Tahun terbaru</option>
                <option value="title" <?= $sort==='title'?'selected':'' ?>>Judul A–Z</option>
            </select>
        </label>
        <button class="btn">Terapkan →</button>
        <a href="katalog.php" class="arrow-link">Reset</a>
    </form>
    <p class="result-count">
<?= $total ?> buku ditemukan <?= $q?'untuk “'.e($q).'”':'' ?>
    </p>
    <div class="book-grid">
<?php foreach($visible as $book) card($book); ?>
    </div>
<?php if(!$visible): ?>
    <div class="empty-state">
        <h2>Belum ada buku yang cocok.</h2>
        <p>Coba kata kunci lain atau pilih semua kategori.</p>
    </div>
<?php endif; ?>
    <div class="pagination">
<?php for($i=1;$i<=ceil($total/8);$i++): ?>
        <a class="<?= $current===$i?'selected':'' ?>" href="katalog.php?<?= e(http_build_query(['page'=>'catalog','q'=>$q,'category'=>$category,'sort'=>$sort,'p'=>$i])) ?>">
<?= $i ?>
        </a>
<?php endfor; ?>
    </div>
<?php endif; ?>
</section>
<?php /* Cari buku berdasarkan ID untuk halaman detail. */ ?>
<?php elseif($page==='detail'): $book=null; foreach($allBooks as $item) if((int)$item['id']===(int)($_GET['id']??0)) $book=$item; ?>

<section class="section container">
    <a href="katalog.php" class="arrow-link">← Kembali ke katalog</a>
<?php if($book): ?>
    <div class="detail-grid">
        <div class="detail-cover">
<?php cover($book,true); ?>
        </div>
        <div>
            <span class="eyebrow">
<?= e($book['category']) ?>
            </span>
            <h1>
<?= e($book['title']) ?>
            </h1>
            <p class="detail-author">oleh <?= e($book['author']) ?>
            </p>
            <span class="status-pill">● Koleksi katalog</span>
            <h3>Tentang buku ini</h3>
            <p class="description">
<?= e($book['description']) ?>
            </p>
            <dl>
                <div>
                    <dt>Penerbit</dt>
                    <dd>
<?= e($book['publisher']) ?>
                    </dd>
                </div>
                <div>
                    <dt>Tahun terbit</dt>
                    <dd>
<?= e($book['year']) ?>
                    </dd>
                </div>
                <div>
                    <dt>ISBN</dt>
                    <dd>
<?= e($book['isbn']) ?>
                    </dd>
                </div>
                <div>
                    <dt>Kategori</dt>
                    <dd>
<?= e($book['category']) ?>
                    </dd>
                </div>
            </dl>
            <p class="muted">Katalog ini menyediakan informasi buku. Layanan peminjaman tidak tersedia.</p>
        </div>
    </div>
<?php else: http_response_code(404); ?>
    <div class="empty-state">
        <h1>Buku tidak ditemukan.</h1>
    </div>
<?php endif; ?>
</section>
<?php /* Gunakan satu tampilan untuk formulir login dan registrasi. */ ?>
<?php elseif(in_array($page,['login','register'])): $register=$page==='register'; ?>

<section class="auth-layout container">
    <div class="auth-story">
        <span class="hero-label">SELAMAT DATANG DI RUANGBUKU</span>
        <h1>Pengetahuan baru.<br>Kemungkinan<br>
            <span>tanpa batas.</span>
        </h1>
        <p>Satu akun untuk mulai menjelajahi<br>ruang belajarmu.</p>
        <div class="auth-art">▤ <span>✦</span>
        </div>
        <small>“Perjalanan besar dimulai dari satu halaman.”</small>
    </div>
    <div class="auth-form">
        <a class="arrow-link" href="index.php">← Kembali ke beranda</a>
        <h2>
<?= $register?'Mulai perjalananmu.':'Senang bertemu lagi.' ?>
        </h2>
        <p>
<?= $register?'Buat akun untuk bergabung di RuangBuku.':'Masuk untuk mengakses ruang belajarmu.' ?>
        </p>
<?php if($error): ?>
        <div class="alert" role="alert">
<?= e($error) ?>
        </div>
<?php endif; ?>
<?php if(isset($_SESSION['flash'])): ?>
        <div class="notice">
<?= e($_SESSION['flash']) ?>
        </div>
<?php unset($_SESSION['flash']); endif; ?>
        <form method="post" action="<?= $register ? 'auth/register.php' : 'auth/login.php' ?>">
<?php csrf(); ?>
            <input type="hidden" name="action" value="<?= $page ?>">
<?php if($register): ?>
            <label>Nama lengkap<input name="name" autocomplete="name" required maxlength="100" value="<?= e($_POST['name']??'') ?>" placeholder="Nama lengkap kamu">
            </label>
<?php endif; ?>
            <label>Alamat email<input type="email" name="email" autocomplete="email" required maxlength="190" value="<?= e($_POST['email']??'') ?>" placeholder="nama@email.com">
            </label>
            <label>Kata sandi<div class="password-field">
                    <input type="password" name="password" autocomplete="<?= $register?'new-password':'current-password' ?>" minlength="<?= $register?'8':'1' ?>" required placeholder="<?= $register?'Minimal 8 karakter':'Masukkan kata sandi' ?>">
                    <button type="button" class="show-password" aria-label="Tampilkan kata sandi">Lihat</button>
                </div>
            </label>
<?php if($register): ?>
            <label>Konfirmasi kata sandi<input type="password" name="confirmation" autocomplete="new-password" minlength="8" required placeholder="Ulangi kata sandi">
            </label>
<?php endif; ?>
            <button class="btn full">
<?= $register?'Buat Akun':'Masuk ke RuangBuku' ?> →</button>
        </form>
        <p class="auth-switch">
<?= $register?'Sudah punya akun?':'Belum punya akun?' ?> <a href="auth/<?= $register?'login':'register' ?>.php">
<?= $register?'Masuk':'Daftar sekarang' ?>
            </a>
        </p>
    </div>
</section>
<?php /* Tampilkan dashboard dan tabel pengelolaan sesuai hak akses. */ ?>
<?php elseif($isAdminPage && !in_array($page,['403'])): ?>

<div class="dashboard-layout container">
    <aside class="sidebar">
        <span class="eyebrow">RUANG PENGELOLAAN</span>
        <a class="<?= $page === 'dashboard' ? 'selected' : '' ?>" href="admin/dashboard.php">▦ &nbsp; Ringkasan</a>
        <a class="<?= $page === 'manage' ? 'selected' : '' ?>" href="admin/buku/index.php">▤ &nbsp; Data Buku</a>
        <a class="<?= $page === 'category-admin' ? 'selected' : '' ?>" href="admin/kategori/index.php">▧ &nbsp; Kategori</a>
        <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
        <a href="admin/users.php">♙ &nbsp; Pengguna</a>
        <?php endif; ?>
        <a href="katalog.php">↗ &nbsp; Lihat Katalog</a>
    </aside>

    <section class="dashboard-main">
        <span class="eyebrow">DASHBOARD</span>
        <h1>Halo, <?= e($_SESSION['user']['name'] ?? 'Praktikan') ?> 👋</h1>
        <p>Semua koleksi dan perjalanan belajarmu, dalam satu ruang.</p>

        <?php if ($page === 'dashboard'): ?>
        <div class="stat-grid">
            <article><span>Total buku</span><strong><?= count($allBooks) ?></strong><small>Koleksi dalam katalog</small></article>
            <article><span>Kategori</span><strong><?= count($categories) ?></strong><small>Bidang pengetahuan</small></article>
        </div>
        <div class="panel">
            <div class="section-heading">
                <h2>Koleksi buku</h2>
                <a href="admin/buku/index.php" class="arrow-link">Kelola buku ↗</a>
            </div>
                <?php foreach (array_slice($allBooks, 0, 4) as $book): ?>
            <a class="recent-row" href="detail.php?id=<?= (int)$book['id'] ?>">
                <span class="mini-cover <?= e($book['color'] ?? 'navy') ?>">▤</span>
                <span><b><?= e($book['title']) ?></b><small><?= e($book['author']) ?></small></span>
                <span><?= e($book['category']) ?></span><span>↗</span>
            </a>
                <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="panel">
            <h2><?= $page === 'manage' ? 'Data buku' : 'Data kategori' ?></h2>
            <p><a class="btn small" href="admin/<?= $page === 'manage' ? 'buku' : 'kategori' ?>/tambah.php">+ Tambah <?= $page === 'manage' ? 'Buku' : 'Kategori' ?></a></p>
                <?php if (isset($_SESSION['flash'])): ?>
            <div class="notice" role="status"><?= e($_SESSION['flash']) ?></div>
                    <?php unset($_SESSION['flash']); ?>
                <?php endif; ?>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th><?= $page === 'manage' ? 'Judul buku' : 'Kategori' ?></th>
                            <th><?= $page === 'manage' ? 'Penulis' : 'Jumlah buku' ?></th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                            <?php if ($page === 'manage'): ?>
                                <?php foreach ($allBooks as $book): ?>
                        <tr>
                            <td><?= (int)$book['id'] ?></td>
                            <td><?= e($book['title']) ?></td>
                            <td><?= e($book['author']) ?></td>
                            <td>
                                <a class="arrow-link" href="admin/buku/edit.php?id=<?= (int)$book['id'] ?>">Edit</a>
                                <form method="post" action="admin/buku/index.php" onsubmit="return confirm('Hapus buku ini?')">
                                                <?php csrf(); ?>
                                    <input type="hidden" name="action" value="delete_book">
                                    <input type="hidden" name="id" value="<?= (int)$book['id'] ?>">
                                    <button type="submit" class="text-button">Hapus</button>
                                </form>
                            </td>
                        </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?= (int)$categoryIds[$cat] ?></td>
                            <td><?= e($cat) ?></td>
                            <td><?= count(array_filter($allBooks, fn($book) => $book['category'] === $cat)) ?></td>
                            <td>
                                <a class="arrow-link" href="admin/kategori/edit.php?id=<?= (int)$categoryIds[$cat] ?>">Edit</a>
                                <form method="post" action="admin/kategori/index.php" onsubmit="return confirm('Hapus kategori ini?')">
                                                <?php csrf(); ?>
                                    <input type="hidden" name="action" value="delete_category">
                                    <input type="hidden" name="id" value="<?= (int)$categoryIds[$cat] ?>">
                                    <button type="submit" class="text-button">Hapus</button>
                                </form>
                            </td>
                        </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </section>
</div>
<?php else: ?><section class="section container empty-state"><h1><?= $page==='403'?'Akses khusus admin.':'Halaman tidak ditemukan.' ?></h1><a href="index.php" class="btn">Kembali ke beranda</a></section><?php endif; ?>
<?php if($error && !in_array($page,['login','register'])): ?><div class="alert container" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
