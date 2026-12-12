<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$databaseConfig = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db_config.php';

try {
    $conn = new mysqli(
        $databaseConfig['host'],
        $databaseConfig['user'],
        $databaseConfig['password'],
        $databaseConfig['name'],
        $databaseConfig['port']
    );
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah dijalankan.');
}
?>