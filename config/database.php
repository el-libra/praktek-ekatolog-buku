<?php
function db(): PDO{
    global $config;
    static $pdo;
    return $pdo ??= new PDO(
        "mysql:host={$config['host']};
        port={$config['port']};
        dbname={$config['database']};
        charset=utf8mb4",
        $config['username'],
        $config['password'],
        [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => 
        PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
}
return[
    'driver' => 'mysql',
    'host' => 'localhost',
    'port' => '3306',
    'database' => 'praktek_katalog_buku',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4'
];