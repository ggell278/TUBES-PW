<?php

// <-- MEMANGGIL KONEKSI DATABASE

require_once "../config/database.php";

// --> MEMANGGIL KONEKSI DATABASE


// <-- FUNGSI MENAMPILKAN HASIL REGISTRASI

function tampilkanHasil($judul, $pesan, $berhasil = false) {

    $warna = $berhasil ? "#16a34a" : "#dc2626";

    echo "
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Hasil Registrasi SANTAP</title>
    </head>

    <body style='font-family: Arial; padding: 40px; text-align: center;'>

        <h2 style='color: $warna;'>$judul</h2>

        <p>" . htmlspecialchars($pesan) . "</p>

        <a href='register.html'>Kembali ke halaman registrasi</a>

    </body>
    </html>
    ";

    exit();
}

// --> FUNGSI MENAMPILKAN HASIL REGISTRASI


// <-- MEMERIKSA METODE PENGIRIMAN FORMULIR

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    tampilkanHasil(
        "Akses Ditolak",
        "Halaman ini hanya dapat diakses melalui formulir registrasi."
    );

}

// --> MEMERIKSA METODE PENGIRIMAN FORMULIR


// <-- MENGAMBIL DATA DARI FORMULIR

$nama = trim($_POST["nama"] ?? "");
$email = trim($_POST["email"] ?? "");
$nomorTelepon = trim($_POST["nomor_telepon"] ?? "");
$password = $_POST["password"] ?? "";
$role = $_POST["role"] ?? "";

$jenisPenerima = $_POST["jenis_penerima"] ?? null;
$namaUsaha = trim($_POST["nama_usaha"] ?? "");

// --> MENGAMBIL DATA DARI FORMULIR


// <-- VALIDASI DATA UMUM

$errors = [];

// Memeriksa nama
if ($nama === "" || strlen($nama) > 100) {
    $errors[] = "Nama wajib diisi dan maksimal 100 karakter.";
}

// Memeriksa email
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    $errors[] = "Format email tidak valid.";
}

// Memeriksa nomor telepon
if (
    $nomorTelepon === "" ||
    strlen($nomorTelepon) > 20 ||
    !preg_match('/^[0-9+ -]+$/', $nomorTelepon)
) {
    $errors[] = "Nomor telepon tidak valid.";
}

// Memeriksa password
if (strlen($password) < 8) {
    $errors[] = "Password minimal harus 8 karakter.";
}

// Memeriksa jenis akun
$daftarRole = ["donatur", "penerima", "mitra"];

if (!in_array($role, $daftarRole, true)) {
    $errors[] = "Jenis akun tidak valid.";
}

// --> VALIDASI DATA UMUM


// <-- VALIDASI DATA KHUSUS BERDASARKAN JENIS AKUN

if ($role === "penerima") {

    // Memeriksa jenis penerima
    $daftarJenisPenerima = [
        "mahasiswa",
        "masyarakat_umum"
    ];

    if (!in_array($jenisPenerima, $daftarJenisPenerima, true)) {
        $errors[] = "Silakan pilih jenis penerima.";
    }

    $namaUsaha = null;

}

elseif ($role === "mitra") {

    // Memeriksa nama usaha
    if ($namaUsaha === "" || strlen($namaUsaha) > 150) {
        $errors[] = "Nama usaha wajib diisi dan maksimal 150 karakter.";
    }

    $jenisPenerima = null;

}

else {

    // Donatur tidak memerlukan data khusus
    $jenisPenerima = null;
    $namaUsaha = null;

}

// --> VALIDASI DATA KHUSUS BERDASARKAN JENIS AKUN


// <-- VALIDASI DOKUMEN IDENTITAS PENERIMA

$dokumen = null;

if ($role === "penerima") {

    if (!isset($_FILES["dokumen_identitas"])) {

        $errors[] = "Dokumen identitas wajib diunggah.";

    }

    else {

        $dokumen = $_FILES["dokumen_identitas"];

        if ($dokumen["error"] !== UPLOAD_ERR_OK) {

            $errors[] = "Dokumen gagal diunggah.";

        }

        elseif ($dokumen["size"] > 5 * 1024 * 1024) {

            $errors[] = "Ukuran dokumen maksimal 5 MB.";

        }

        else {

            // Memeriksa tipe file berdasarkan isi file
            $finfo = new finfo(FILEINFO_MIME_TYPE);

            $mimeType = $finfo->file($dokumen["tmp_name"]);

            $daftarMime = [
                "image/jpeg" => "jpg",
                "image/png" => "png"
            ];

            if (!isset($daftarMime[$mimeType])) {

                $errors[] = "Dokumen harus berupa gambar JPG atau PNG.";

            }

            // Memastikan file benar-benar merupakan gambar
            elseif (getimagesize($dokumen["tmp_name"]) === false) {

                $errors[] = "File yang diunggah bukan gambar yang valid.";

            }

        }

    }

}

// --> VALIDASI DOKUMEN IDENTITAS PENERIMA


// <-- MEMERIKSA HASIL VALIDASI

if (!empty($errors)) {

    tampilkanHasil(
        "Registrasi Gagal",
        implode(" ", $errors)
    );

}

// --> MEMERIKSA HASIL VALIDASI


// <-- MENYIAPKAN PENYIMPANAN DOKUMEN

$lokasiDokumen = null;
$namaFile = null;

// --> MENYIAPKAN PENYIMPANAN DOKUMEN


// <-- MEMPROSES PENYIMPANAN DATA

try {

    // Mengamankan password sebelum disimpan
    $passwordHash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Menentukan status awal akun
    // Donatur langsung aktif, penerima dan mitra menunggu verifikasi
    $status = ($role === "donatur") ? "active" : "pending";


    // Menyimpan dokumen identitas jika akun adalah penerima
    if ($role === "penerima") {

        // Menentukan lokasi folder privat di luar htdocs
$folderDokumen = dirname(__DIR__, 3) . "/santap_private/identity_documents/";

        // Memastikan folder tersedia dan dapat ditulisi
        if (!is_dir($folderDokumen) || !is_writable($folderDokumen)) {

            throw new Exception("Folder penyimpanan dokumen tidak tersedia.");

        }

        // Membuat nama file acak agar tidak bentrok
        $ekstensi = $daftarMime[$mimeType];

        $namaFile = bin2hex(random_bytes(16)) . "." . $ekstensi;

        $lokasiDokumen = $folderDokumen . $namaFile;

        // Memindahkan file dari folder sementara ke penyimpanan
        if (!move_uploaded_file($dokumen["tmp_name"], $lokasiDokumen)) {

            throw new Exception("Dokumen gagal disimpan.");

        }

    }


    // Menyiapkan query penyimpanan data pengguna
    $query = "INSERT INTO users (
        nama,
        email,
        nomor_telepon,
        password,
        role,
        jenis_penerima,
        nama_usaha,
        dokumen_identitas,
        status
    ) VALUES (
        :nama,
        :email,
        :nomor_telepon,
        :password,
        :role,
        :jenis_penerima,
        :nama_usaha,
        :dokumen_identitas,
        :status
    )";


    // Menyiapkan dan menjalankan query menggunakan PDO
    $stmt = $pdo->prepare($query);

    $stmt->execute([
        ":nama" => $nama,
        ":email" => $email,
        ":nomor_telepon" => $nomorTelepon,
        ":password" => $passwordHash,
        ":role" => $role,
        ":jenis_penerima" => $jenisPenerima,
        ":nama_usaha" => $namaUsaha,
        ":dokumen_identitas" => $namaFile,
        ":status" => $status
    ]);


    // Menampilkan pesan jika penyimpanan berhasil
    tampilkanHasil(
        "Registrasi Berhasil!",
        "Akun SANTAP berhasil dibuat. Status akun: " . $status,
        true
    );

}

// --> MEMPROSES PENYIMPANAN DATA


// <-- MENANGANI KESALAHAN

catch (PDOException $e) {

    // Menghapus dokumen jika penyimpanan database gagal
    if ($lokasiDokumen !== null && file_exists($lokasiDokumen)) {
        unlink($lokasiDokumen);
    }

    // Memeriksa apakah email sudah terdaftar
    if ($e->getCode() === "23000") {

        tampilkanHasil(
            "Registrasi Gagal",
            "Email tersebut sudah terdaftar. Silakan gunakan email lain."
        );

    }

    tampilkanHasil(
        "Registrasi Gagal",
        "Terjadi kesalahan saat menyimpan data. Silakan coba kembali."
    );

}

catch (Throwable $e) {

    // Membersihkan dokumen jika proses gagal
    if ($lokasiDokumen !== null && file_exists($lokasiDokumen)) {
        unlink($lokasiDokumen);
    }

    tampilkanHasil(
        "Registrasi Gagal",
        "Terjadi kesalahan dalam proses registrasi. Silakan coba kembali."
    );

}

// --> MENANGANI KESALAHAN

?>