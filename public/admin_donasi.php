
<?php

// MEMULAI SESSION

session_start();


// MEMERIKSA SESSION PENGGUNA

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}


// MEMERIKSA PERAN ADMINISTRATOR

if ($_SESSION["role"] !== "administrator") {
    header("Location: dashboard.php");
    exit;
}


// KONEKSI DATABASE

require_once "../config/database.php";


// MENGAMBIL DATA ADMINISTRATOR

$nama = $_SESSION["nama"];


// MEMBUAT INISIAL ADMINISTRATOR

$kataNama = preg_split('/\s+/', trim($nama));

$inisial = "";

foreach (array_slice($kataNama, 0, 2) as $kata) {
    $inisial .= mb_strtoupper(
        mb_substr($kata, 0, 1, "UTF-8"),
        "UTF-8"
    );
}


// MENGAMBIL SELURUH DATA DONASI

$queryDonasi = "
    SELECT
        donations.id,
        donations.kode_donasi,
        donations.nominal,
        donations.bukti_transfer,
        donations.status,
        donations.created_at,
        users.nama,
        users.email
    FROM donations
    INNER JOIN users
        ON donations.user_id = users.id
    ORDER BY donations.created_at DESC
";

$stmtDonasi = $pdo->query($queryDonasi);

$daftarDonasi = $stmtDonasi->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Donasi | SANTAP</title>

    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/donasi.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>

<body>

    <div class="dashboard-container">

        <!-- SIDEBAR -->

        <aside class="sidebar">

            <div class="sidebar-brand">
                <div class="brand-icon">🍴</div>
                <span>SANTAP</span>
            </div>

            <div class="sidebar-profile">
                <div class="profile-avatar">
                    <?php echo htmlspecialchars($inisial); ?>
                </div>

                <div>
                    <strong><?php echo htmlspecialchars($nama); ?></strong>
                    <small>Administrator</small>
                </div>
            </div>

            <nav class="sidebar-menu">

                <a href="admin_dashboard.php">
                    Dashboard
                </a>

                <a href="admin_donasi.php" class="active">
                    Verifikasi Donasi
                </a>

                <a href="admin_penerima.php">
                    Verifikasi Penerima
                </a>

                <a href="admin_mitra.php">
                    Verifikasi Mitra
                </a>

                <a href="admin_pengguna.php">
                    Data Pengguna
                </a>

                <a href="admin_laporan.php">
                    Laporan
                </a>

                <a href="pengaturan.php">
                    Pengaturan Akun
                </a>

            </nav>

            <div class="sidebar-footer">
                <a href="logout.php">Keluar</a>
            </div>

        </aside>


        <!-- KONTEN UTAMA -->

        <div class="main-wrapper">

            <!-- TOPBAR -->

            <header class="topbar">

                <div class="topbar-search">
                    Verifikasi Donasi
                </div>

                <div class="topbar-user">
                    <div class="topbar-avatar">
                        <?php echo htmlspecialchars($inisial); ?>
                    </div>
                </div>

            </header>


            <!-- KONTEN HALAMAN -->

            <main class="main-content">

                <section class="welcome-section">

                    <div>
                        <p>Administrator / Verifikasi Donasi</p>

                        <h1>Verifikasi Donasi</h1>

                        <p>
                            Periksa dan kelola seluruh transaksi donasi SANTAP.
                        </p>
                    </div>

                </section>


                <!-- TABEL DONASI -->

                <section class="activity-section">

                    <div class="section-header">
                        <h2>Daftar Transaksi Donasi</h2>
                    </div>

                    <div class="table-container">

                        <table>

                            <thead>
                                <tr>
                                    <th>KODE DONASI</th>
                                    <th>DONATUR</th>
                                    <th>TANGGAL</th>
                                    <th>NOMINAL</th>
                                    <th>BUKTI TRANSFER</th>
                                    <th>STATUS</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($daftarDonasi) > 0): ?>

                                    <?php foreach ($daftarDonasi as $donasi): ?>

                                        <tr>

                                            <td>
                                                <?php echo htmlspecialchars($donasi["kode_donasi"]); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($donasi["nama"]); ?>
                                            </td>

                                            <td>
                                                <?php echo date("d-m-Y", strtotime($donasi["created_at"])); ?>
                                            </td>

                                            <td>
                                                Rp <?php echo number_format(
                                                    $donasi["nominal"],
                                                    0,
                                                    ",",
                                                    "."
                                                ); ?>
                                            </td>

                                            <td>
                                                <a
                                                    href="admin_lihat_bukti.php?id=<?php echo (int) $donasi['id']; ?>"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    Lihat Bukti
                                                </a>
                                            </td>

                                            <td>

                                                <?php if ($donasi["status"] === "pending"): ?>

                                                    <span class="donation-status status-pending">
                                                        Menunggu Verifikasi
                                                    </span>

                                                <?php elseif ($donasi["status"] === "approved"): ?>

                                                    <span class="donation-status status-approved">
                                                        Disetujui
                                                    </span>

                                                <?php else: ?>

                                                    <span class="donation-status status-rejected">
                                                        Ditolak
                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="empty-message">
                                            Belum ada transaksi donasi.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            </main>

        </div>

    </div>

</body>

</html>
