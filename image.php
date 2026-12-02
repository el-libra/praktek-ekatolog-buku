<?php

$config = require __DIR__ . '/config/database.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(404); exit; }
try {
    $stmt = db()->prepare('SELECT image FROM books WHERE id = ?');
    $stmt->execute([$id]);
    $name = $stmt->fetchColumn();
    // Hanya sajikan nama gambar yang sesuai pola unggahan aplikasi.
    if (!is_string($name) || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name, $match)) { http_response_code(404); exit; }
    $path = __DIR__ . '/uploads/' . $name;
    if (!is_file($path)) { http_response_code(404); exit; }
    header('Content-Type: ' . ['jpg'=>'image/jpeg', 'png'=>'image/png', 'webp'=>'image/webp'][$match[1]]);
    header('X-Content-Type-Options: nosniff');
    readfile($path);
} catch (PDOException $ex) { http_response_code(503); }
