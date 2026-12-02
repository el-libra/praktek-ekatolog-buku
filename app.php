<?php

declare(strict_types=1);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);

session_start();

$config = require __DIR__ . '/config/database.php';

// Periksa kembali peran di database agar kalau ada perubahan akun sesinya aktif
if (!empty($_SESSION['user']['id'])) {
 try {
  $sessionUser = db()->prepare('SELECT id,name,role FROM users WHERE id = ?');
  $sessionUser->execute([$_SESSION['user']['id']]);
  $sessionUser = $sessionUser->fetch();
  if ($sessionUser) $_SESSION['user'] = $sessionUser;
  else unset($_SESSION['user']);
 } catch (PDOException $ex) { http_response_code(503); exit('Database belum siap.'); }
}

// sesuaikan URL dasar jika halaman berada di subfolder seperti admin
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));

$relativeDir = str_replace('\\', '/', dirname(substr($_SERVER['SCRIPT_FILENAME'] ?? __DIR__ . '/index.php', strlen(__DIR__) + 1)));

$depth = $relativeDir === '.' ? 0 : count(explode('/', $relativeDir));

for ($i = 0; $i < $depth; $i++) $scriptDir = dirname($scriptDir);

$baseUrl = rtrim(str_replace('\\', '/', $scriptDir), '/') . '/';


$categories = [];
$categoryIds = [];

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

function redirect(string $url): never { global $baseUrl; header('Location: ' . $baseUrl . $url); exit; }

function csrf(): void { echo '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }

function books(): array {
 
 return db()->query('SELECT b.*, c.name AS category FROM books b JOIN categories c ON c.id = b.category_id ORDER BY b.id DESC')->fetchAll();
}

try {
 $categoryRows = db()->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
 $categories = array_column($categoryRows, 'name');
 $categoryIds = array_column($categoryRows, 'id', 'name');
} catch (PDOException $ex) {  }

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$error = '';

// method Post untuk sesi pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 
 if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(403); exit('Sesi formulir tidak valid. Muat ulang halaman.'); }
 
 $action = $_POST['action'] ?? '';
 
 if (in_array($action, ['delete_book', 'delete_category'], true)) {
  if (($_SESSION['user']['role'] ?? '') !== 'admin') { http_response_code(403); exit('Akses khusus admin.'); }
  $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
  if (!$id) { http_response_code(400); exit('ID tidak valid.'); }
  $table = $action === 'delete_book' ? 'books' : 'categories';
  try {
   $image = null;
   if ($action === 'delete_book') { $find = db()->prepare('SELECT image FROM books WHERE id = ?'); $find->execute([$id]); $image = $find->fetchColumn(); }
   $stmt = db()->prepare("DELETE FROM $table WHERE id = ?");
   $stmt->execute([$id]);
   if ($stmt->rowCount() && is_string($image) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $image)) @unlink(__DIR__ . '/uploads/' . $image);
   $_SESSION['flash'] = $stmt->rowCount() ? 'Data berhasil dihapus.' : 'Data tidak ditemukan.';
  } catch (PDOException $ex) {
   $_SESSION['flash'] = $ex->getCode() === '23000' ? 'Kategori masih digunakan oleh buku dan tidak dapat dihapus.' : 'Data gagal dihapus. Periksa database.';
  }
  redirect($action === 'delete_book' ? 'admin/buku/index.php' : 'admin/kategori/index.php');
 }
 
 if ($action === 'logout') { $_SESSION = []; session_regenerate_id(true); redirect('index.php'); }
 
 if (in_array($action, ['login', 'register'], true)) {
   
   $email = trim($_POST['email'] ?? ''); $password = $_POST['password'] ?? '';
   
   try {
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Alamat email tidak valid.');
    
    if ($action === 'register') {
     
     $name = trim($_POST['name'] ?? '');
     
     if (!$name || mb_strlen($name) > 100 || strlen($password) < 8) throw new RuntimeException('Isi nama (maksimal 100 karakter) dan kata sandi minimal 8 karakter.');
     
     if ($password !== ($_POST['confirmation'] ?? '')) throw new RuntimeException('Konfirmasi kata sandi tidak sama.');
     
     $stmt = db()->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');
     
    //   simpan hash kata sandi, yang bukan kata sandi asli
     $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),'member']);
     
     $_SESSION['flash'] = 'Registrasi berhasil. Silakan masuk.'; redirect('auth/login.php');
    
    }
    
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?'); $stmt->execute([$email]); $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password'])) throw new RuntimeException('Email atau kata sandi salah.');
    
    session_regenerate_id(true); $_SESSION['user'] = ['id'=>$user['id'],'name'=>$user['name'],'role'=>$user['role']]; redirect('admin/dashboard.php');
   
   } catch (PDOException $ex) { $error = $ex->getCode() === '23000' ? 'Email sudah terdaftar.' : 'Database belum siap. Periksa konfigurasi dan impor database.'; }
   
   catch (RuntimeException $ex) { $error = $ex->getMessage(); }
 
 }

}
