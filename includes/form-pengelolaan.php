<?php
require dirname(__DIR__) . '/app.php';

if (empty($_SESSION['user'])) redirect('auth/login.php');
if (($_SESSION['user']['role'] ?? '') !== 'admin') { http_response_code(403); exit('Akses khusus admin.'); }
$page = $entity === 'buku' ? 'manage' : 'category-admin';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$record = [];
try {
    if ($editing) {
        
        $table = $entity === 'buku' ? 'books' : 'categories';
        $stmt = db()->prepare("SELECT * FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if (!$record) { http_response_code(404); exit('Data tidak ditemukan.'); }
    }
} catch (PDOException $ex) { http_response_code(503); exit('Database belum siap. Periksa konfigurasi database.'); }
$values = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $record;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newImage = null;
    try {
        if ($entity === 'buku') {
            
            $title = trim($_POST['title'] ?? '');
            $author = trim($_POST['author'] ?? '');
            $publisher = trim($_POST['publisher'] ?? '');
            $isbn = trim($_POST['isbn'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $year = filter_var($_POST['year'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 2100]]);
            $categoryId = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $color = $_POST['color'] ?? 'navy';
            if (!in_array($color, ['navy','cream','orange','ocean','purple','green'], true)) throw new RuntimeException('Warna sampul tidak valid.');
            if (!$title || !$author || !$publisher || !$isbn || !$description || !$year || !$categoryId || mb_strlen($title) > 200 || mb_strlen($author) > 150 || mb_strlen($publisher) > 150 || mb_strlen($isbn) > 20) throw new RuntimeException('Periksa semua isian buku dan tahun terbit.');
            if (!in_array($categoryId, array_map('intval', array_values($categoryIds)), true)) throw new RuntimeException('Kategori tidak ditemukan.');
            $image = $record['image'] ?? null;
            if (!empty($_POST['remove_image'])) $image = null;
            // Validasi isi dan ukuran gambar, lalu beri nama acak sebelum menyimpan.
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = $_FILES['image'];
                if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024) throw new RuntimeException('Unggah gambar maksimal 2 MB.');
                $type = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
                $extensions = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
                if (!isset($extensions[$type]) || !@getimagesize($upload['tmp_name'])) throw new RuntimeException('Gambar harus berupa JPEG, PNG, atau WebP yang valid.');
                $directory = dirname(__DIR__) . '/uploads';
                if (!is_dir($directory) && !mkdir($directory, 0755, true)) throw new RuntimeException('Folder unggahan tidak dapat dibuat.');
                $newImage = bin2hex(random_bytes(16)) . '.' . $extensions[$type];
                if (!move_uploaded_file($upload['tmp_name'], $directory . '/' . $newImage)) throw new RuntimeException('Gambar gagal disimpan.');
                $image = $newImage;
            }
            $data = [$categoryId, $title, $author, $publisher, $year, $isbn, $description, $color, $image];
            if ($editing) {
                $stmt = db()->prepare('UPDATE books SET category_id=?, title=?, author=?, publisher=?, year=?, isbn=?, description=?, color=?, image=? WHERE id=?');
                $data[] = $id;
            } else {
                $stmt = db()->prepare('INSERT INTO books (category_id,title,author,publisher,year,isbn,description,color,image) VALUES (?,?,?,?,?,?,?,?,?)');
            }
            $stmt->execute($data);
            // Hapus gambar lama hanya setelah perubahan database berhasil disimpan.
            if ($editing && !empty($record['image']) && $record['image'] !== $image && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $record['image'])) @unlink(dirname(__DIR__) . '/uploads/' . $record['image']);
            $newImage = null;
        } else {
            $name = trim($_POST['name'] ?? '');
            if (!$name || mb_strlen($name) > 100) throw new RuntimeException('Nama kategori wajib diisi dan maksimal 100 karakter.');
            if ($editing) {
                $stmt = db()->prepare('UPDATE categories SET name=? WHERE id=?');
                $stmt->execute([$name, $id]);
            } else {
                $stmt = db()->prepare('INSERT INTO categories (name) VALUES (?)');
                $stmt->execute([$name]);
            }
        }
        $_SESSION['flash'] = 'Data berhasil disimpan.';
        redirect('admin/' . $entity . '/index.php');
    } catch (PDOException $ex) { $error = $ex->getCode() === '23000' ? 'ISBN atau nama kategori sudah digunakan, atau kategori tidak tersedia.' : 'Data gagal disimpan. Periksa koneksi database.'; }
    catch (RuntimeException $ex) { $error = $ex->getMessage(); }
    // Bersihkan gambar baru jika penyimpanan database gagal.
    if ($newImage) @unlink(dirname(__DIR__) . '/uploads/' . $newImage);
}
require __DIR__ . '/header.php';
?>
<section class="section container form-workspace">
 <a class="arrow-link" href="admin/<?= e($entity) ?>/index.php">← Kembali ke data <?= e($entity) ?></a>
 <div class="section-heading"><div><span class="eyebrow">PENGELOLAAN DATA</span><h1><?= $editing ? 'Edit' : 'Tambah' ?> <?= e($entity) ?></h1></div></div>
 <?php if ($error): ?><div class="alert" role="alert"><?= e($error) ?></div><?php endif; ?>
 <form method="post" enctype="multipart/form-data" action="admin/<?= e($entity) ?>/<?= $editing ? 'edit.php?id=' . $id : 'tambah.php' ?>" class="panel practice-form">
  <?php csrf(); ?>
  <?php if ($entity === 'buku'): ?>
   <div class="form-columns">
    <?php foreach (['title'=>'Judul buku','author'=>'Penulis','publisher'=>'Penerbit','isbn'=>'ISBN','year'=>'Tahun terbit'] as $key => $label): ?>
     <label><?= e($label) ?><input name="<?= e($key) ?>" value="<?= e($values[$key] ?? '') ?>" type="<?= $key === 'year' ? 'number' : 'text' ?>" <?= $key === 'year' ? 'min="1000" max="2100"' : '' ?> maxlength="<?= $key === 'title' ? 200 : ($key === 'isbn' ? 20 : 150) ?>" required></label>
    <?php endforeach; ?>
    <label>Kategori<select name="category_id" required><option value="">Pilih kategori</option><?php foreach ($categoryIds as $name => $categoryId): ?><option value="<?= (int)$categoryId ?>" <?= (int)($values['category_id'] ?? 0) === (int)$categoryId ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
   </div>
   <label>Deskripsi<textarea name="description" rows="5" required><?= e($values['description'] ?? '') ?></textarea></label>
   <label>Warna sampul<select name="color"><?php foreach (['navy'=>'Biru tua','cream'=>'Krem','orange'=>'Oranye','ocean'=>'Biru laut','purple'=>'Ungu','green'=>'Hijau'] as $value => $label): ?><option value="<?= e($value) ?>" <?= ($values['color'] ?? 'navy') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
   <label>Gambar sampul (JPEG, PNG, atau WebP; maksimal 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
   <?php if (!empty($record['image'])): ?><p><a href="image.php?id=<?= $id ?>" target="_blank" rel="noopener">Lihat sampul saat ini</a></p><label><input type="checkbox" name="remove_image" value="1"> Hapus gambar saat ini</label><?php endif; ?>
  <?php else: ?>
   <label>Nama kategori<input name="name" required maxlength="100" value="<?= e($values['name'] ?? '') ?>"></label>
  <?php endif; ?>
  <button class="btn" type="submit">Simpan →</button>
 </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
