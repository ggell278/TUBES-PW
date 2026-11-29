
<?php

// MEMULAI SESSION

session_start();


// MEMERIKSA HAK AKSES ADMINISTRATOR

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "administrator"
) {
    http_response_code(403);
    exit("Akses ditolak.");
}


// KONEKSI DATABASE

require_once "../config/database.php";


// MEMERIKSA ID DONASI

$idDonasi = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idDonasi || $idDonasi < 1) {
    http_response_code(400);
    exit("ID donasi tidak valid.");
}


// MENGAMBIL NAMA FILE BUKTI TRANSFER

$query = "
    SELECT bukti_transfer
    FROM donations
    WHERE id = :id
";

$stmt = $pdo->prepare($query);

$stmt->execute([
    ":id" => $idDonasi
]);

$donasi = $stmt->fetch();

if (!$donasi) {
    http_response_code(404);
    exit("Data donasi tidak ditemukan.");
}


// MENENTUKAN LOKASI FILE

$namaFile = $donasi["bukti_transfer"];

if (
    $namaFile !== basename($namaFile) ||
    $namaFile === ""
) {
    http_response_code(400);
    exit("Nama file tidak valid.");
}

$folderBukti = dirname(__DIR__, 3)
    . "/santap_private/donation_receipts/";

$lokasiFile = $folderBukti . $namaFile;


// MEMERIKSA KEBERADAAN FILE

if (!is_file($lokasiFile)) {
    http_response_code(404);
    exit("File bukti transfer tidak ditemukan.");
}


// MEMERIKSA JENIS FILE

$finfo = new finfo(FILEINFO_MIME_TYPE);
$tipeFile = $finfo->file($lokasiFile);

$tipeDiizinkan = [
    "image/jpeg",
    "image/png",
    "application/pdf"
];

if (!in_array($tipeFile, $tipeDiizinkan, true)) {
    http_response_code(415);
    exit("Format file tidak diizinkan.");
}


// MENAMPILKAN FILE

header("Content-Type: " . $tipeFile);
header("Content-Disposition: inline; filename=\"bukti-donasi\"");
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-store");

readfile($lokasiFile);
exit;

?>