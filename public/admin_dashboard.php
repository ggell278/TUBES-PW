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


// MENGAMBIL STATISTIK DONASI

$queryDonasi = "
    SELECT
        COALESCE(SUM(
            CASE
                WHEN status = 'approved' THEN nominal
                ELSE 0
            END
        ), 0) AS total_donasi,

        SUM(
            CASE
                WHEN status = 'pending' THEN 1
                ELSE 0
            END
        ) AS donasi_menunggu

    FROM donations
";

$stmtDonasi = $pdo->query($queryDonasi);
$statistikDonasi = $stmtDonasi->fetch();


// MENGHITUNG PENERIMA MENUNGGU

$queryPenerima = "
    SELECT COUNT(*)
    FROM users
    WHERE role = 'penerima'
    AND status = 'pending'
";

$totalPenerimaMenunggu = $pdo->query($queryPenerima)->fetchColumn();


// MENGHITUNG MITRA MENUNGGU

$queryMitra = "
    SELECT COUNT(*)
    FROM users
    WHERE role = 'mitra'
    AND status = 'pending'
";

$totalMitraMenunggu = $pdo->query($queryMitra)->fetchColumn();



// MEMBUAT INISIAL ADMINISTRATOR

$kataNama = preg_split('/\s+/', trim($nama));

$inisial = "";

foreach (array_slice($kataNama, 0, 2) as $kata) {
    $inisial .= mb_strtoupper(
        mb_substr($kata, 0, 1, "UTF-8"),
        "UTF-8"
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrator | SANTAP</title>

    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/admin.css"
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

                <a href="admin_dashboard.php" class="active">
                    Dashboard
                </a>

                <a href="admin_donasi.php">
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
                    Dashboard Administrator
                </div>

                <div class="topbar-user">
                    <div class="topbar-avatar">
                        <?php echo htmlspecialchars($inisial); ?>
                    </div>
                </div>

            </header>


            <!-- KONTEN DASHBOARD -->

            <main class="main-content">

                <section class="welcome-section">

                    <div>
                        <p>Administrator / Dashboard</p>

                        <h1>
                            Selamat Datang, <?php echo htmlspecialchars($nama); ?>!
                        </h1>

                        <p>
                            Kelola aktivitas dan layanan bantuan pangan SANTAP.
                        </p>
                    </div>

                </section>


                <!-- INFORMASI DASHBOARD -->


                <section class="stats-grid">

                    <div class="stat-card">
                        <h3>Total Donasi</h3>
                        <p>
                            Rp <?php echo number_format(
                                $statistikDonasi["total_donasi"],
                                0,
                                ",",
                                "."
                            ); ?>
                        </p>
                    </div>

                    <div class="stat-card">
                        <h3>Donasi Menunggu</h3>
                        <p>
                            <?php echo $statistikDonasi["donasi_menunggu"]; ?> transaksi
                        </p>
                    </div>

                    <div class="stat-card">
                        <h3>Penerima Menunggu</h3>
                        <p>
                            <?php echo $totalPenerimaMenunggu; ?> akun
                        </p>
                    </div>

                    <div class="stat-card">
                        <h3>Mitra Menunggu</h3>
                        <p>
                            <?php echo $totalMitraMenunggu; ?> akun
                        </p>
                    </div>

                </section>


            </main>

        </div>

    </div>

</body>

</html>