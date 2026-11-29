<?php

// <-- KONFIGURASI DATABASE

$host = "localhost";
$dbname = "santap_db";
$username = "root";
$password = "";

// <-- MEMBUAT KONEKSI DATABASE MENGGUNAKAN PDO

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // Mengatur PDO agar menampilkan error sebagai exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Mengatur hasil query agar berbentuk associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    // Menampilkan pesan jika koneksi gagal
    die("Koneksi database gagal: " . $e->getMessage());

}

// --> KONFIGURASI DATABASE