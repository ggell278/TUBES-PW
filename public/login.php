<?php
// SESSION DAN KONEKSI DATABASE

session_start();

require_once "../config/database.php";


// MEMERIKSA REQUEST FORM

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit;
}


// MENGAMBIL DATA FORM

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$role = $_POST["role"] ?? "";


// MEMERIKSA KELENGKAPAN DATA

if ($email === "" || $password === "" || $role === "") {
    die("Semua kolom login wajib diisi.");
}


// MENCARI AKUN DI DATABASE

$query = "SELECT * FROM users WHERE email = :email AND role = :role";

$stmt = $pdo->prepare($query);

$stmt->execute([
    ":email" => $email,
    ":role" => $role
]);

$user = $stmt->fetch();


// MEMERIKSA APAKAH AKUN DITEMUKAN

if (!$user) {
    die("Email atau peran akun tidak sesuai.");
}


// MEMERIKSA KATA SANDI

if (!password_verify($password, $user["password"])) {
    die("Email atau kata sandi salah.");
}


// MEMERIKSA STATUS AKUN

if ($user["status"] === "pending") {
    die("Akun kamu masih menunggu verifikasi administrator.");
}

if ($user["status"] === "rejected") {
    die("Pendaftaran akun kamu ditolak. Silakan hubungi administrator.");
}

if ($user["status"] !== "active") {
    die("Status akun tidak valid.");
}


// MEMBUAT SESSION PENGGUNA

session_regenerate_id(true);

$_SESSION["user_id"] = $user["id"];
$_SESSION["nama"] = $user["nama"];
$_SESSION["email"] = $user["email"];
$_SESSION["role"] = $user["role"];


// MENGARAHKAN PENGGUNA SESUAI PERAN

if ($user["role"] === "administrator") {
    header("Location: admin/admin_dashboard.php");
} else {
    header("Location: dashboard.php");
}

exit;