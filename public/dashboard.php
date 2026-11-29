<?php
// MEMULAI SESSION

session_start();


// MEMERIKSA SESSION PENGGUNA

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}


// KONEKSI DATABASE

require_once "../config/database.php";


// MENGAMBIL DATA SESSION

$user_id = $_SESSION["user_id"];
$nama = $_SESSION["nama"];
$email = $_SESSION["email"];
$role = $_SESSION["role"];

// MEMBUAT INISIAL PENGGUNA

$kataNama = preg_split('/\s+/', trim($nama));

$inisial = "";

foreach (array_slice($kataNama, 0, 2) as $kata) {
    $inisial .= mb_strtoupper(mb_substr($kata, 0, 1, "UTF-8"), "UTF-8");
}


// MENGAMBIL STATISTIK DONASI

$queryStatistik = "
    SELECT
        COALESCE(SUM(
            CASE
                WHEN status = 'approved' THEN nominal
                ELSE 0
            END
        ), 0) AS total_donasi,

        COUNT(*) AS total_transaksi,

        COALESCE(SUM(
            CASE
                WHEN status = 'pending' THEN 1
                ELSE 0
            END
        ), 0) AS menunggu_verifikasi,

        COALESCE(SUM(
            CASE
                WHEN status = 'approved' THEN 1
                ELSE 0
            END
        ), 0) AS berhasil_diverifikasi

    FROM donations
    WHERE user_id = :user_id
";

$stmtStatistik = $pdo->prepare($queryStatistik);

$stmtStatistik->execute([
    ":user_id" => $user_id
]);

$statistik = $stmtStatistik->fetch();


// MENGAMBIL RIWAYAT DONASI TERBARU

$queryRiwayat = "
    SELECT
        kode_donasi,
        nominal,
        status,
        created_at
    FROM donations
    WHERE user_id = :user_id
    ORDER BY created_at DESC
    LIMIT 5
";

$stmtRiwayat = $pdo->prepare($queryRiwayat);

$stmtRiwayat->execute([
    ":user_id" => $user_id
]);

$riwayatDonasi = $stmtRiwayat->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Donatur - SANTAP</title>

    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>

<body>

    <div class="dashboard-container">

        <!-- SIDEBAR -->

        <aside class="sidebar">

            <div class="sidebar-brand">
                <div class="brand-icon">🍴</div>
                <h2>SANTAP</h2>
            </div>

            <div class="sidebar-profile">
                <div class="profile-avatar">
                    <?php echo htmlspecialchars($inisial); ?>
                </div>

                <div>
                    <h3><?php echo htmlspecialchars($nama); ?></h3>
                    <p>Donatur</p>
                </div>
            </div>

            <nav class="sidebar-menu">

                <a href="dashboard.php" class="menu-item active">
                    <span class="menu-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24px" width="24px" fill="#ffff"><path d="M13,9V3h8V9H13ZM3,13V3h8V13H3Zm10,8V11h8V21H13ZM3,21V15h8v6H3ZM5,11H9V5H5v6Zm10,8h4V13H15v6ZM15,7h4V5H15V7ZM5,19H9V17H5v2Zm4-8Zm6-4Zm0,6ZM9,17Z"/></svg></span>
                    Dashboard
                </a>

                <a href="donasi.php" class="menu-item">
                    <span class="menu-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24px" width="24px" fill="#ffff"><path d="M11.1,19h1.75V17.75Q14.1,17.52 15,16.77t0.9-2.22q0-1.05-0.6-1.92T12.9,11.1q-1.5-0.5-2.07-0.88T10.25,9.2t0.46-1.03T12.05,7.8q0.8,0 1.25,0.39t0.65,0.96l1.6-0.65q-0.28-0.88-1.01-1.53T12.9,6.25V5H11.15V6.25Q9.9,6.52 9.2,7.35T8.5,9.2q0,1.18 0.69,1.9t2.16,1.25q1.57,0.57 2.19,1.03t0.61,1.17q0,0.83-0.59,1.21t-1.41,0.39t-1.46-0.51T9.75,14.1L8.1,14.75q0.35,1.2 1.09,1.94q0.74,0.74 1.91,1.01V19ZM12,22q-2.07,0-3.9-0.79q-1.82-0.79-3.17-2.14Q3.58,17.73 2.79,15.9T2,12Q2,9.92 2.79,8.1Q3.58,6.27 4.93,4.93Q6.28,3.57 8.1,2.79Q9.93,2 12,2t3.9,0.79t3.17,2.14q1.35,1.35 2.14,3.17Q22,9.92 22,12t-0.79,3.9t-2.14,3.17q-1.35,1.35-3.17,2.14T12,22Zm0-2q3.35,0 5.68-2.32T20,12T17.68,6.32T12,4T6.33,6.32T4,12t2.33,5.68T12,20Zm0-8Z"/></svg></span>
                    Donasi Saya
                </a>

                <a href="notifikasi.php" class="menu-item">
                    <span class="menu-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24px" width="24px" fill="#ffff"><path d="M4,19V17H6V10Q6,7.93 7.25,6.31T10.5,4.2V3.5q0-0.63 0.44-1.06T12,2t1.06,0.44T13.5,3.5V4.2q2,0.5 3.25,2.11T18,10v7h2v2H4Zm8-7.5ZM12,22q-0.82,0-1.41-0.59T10,20h4q0,0.82-0.59,1.41T12,22ZM8,17h8V10q0-1.65-1.17-2.82T12,6T9.18,7.18T8,10v7Z"/></svg></span>
                    Notifikasi
                </a>

                <a href="profile.php" class="menu-item">
                    <span class="menu-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24px" width="24px" fill="#ffff"><path d="M9.18,10.83Q8,9.65 8,8T9.18,5.18T12,4t2.83,1.18T16,8t-1.17,2.82T12,12T9.18,10.83ZM4,20V17.2q0-0.85 0.44-1.56q0.44-0.71 1.16-1.09q1.55-0.78 3.15-1.16T12,13t3.25,0.39t3.15,1.16q0.72,0.38 1.16,1.09T20,17.2V20H4Zm2-2H18V17.2q0-0.27-0.14-0.5q-0.14-0.22-0.36-0.35q-1.35-0.68-2.72-1.01T12,15T9.23,15.34T6.5,16.35Q6.28,16.48 6.14,16.7Q6,16.93 6,17.2V18Zm7.41-8.59Q14,8.82 14,8T13.41,6.59T12,6T10.59,6.59Q10,7.18 10,8t0.59,1.41T12,10t1.41-0.59ZM12,8Zm0,10Z"/></svg></span>
                    Profil
                </a>

                <a href="pengaturan.php" class="menu-item">
                    <span class="menu-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" height="24px" width="24px" fill="#ffff"><path d="M7.18,10.83Q6,9.65 6,8T7.18,5.18T10,4t2.83,1.18T14,8t-1.17,2.82T10,12T7.18,10.83ZM2,20V17.2q0-0.82 0.43-1.55t1.17-1.1q1.27-0.65 2.88-1.1T10,13q0.2,0 0.35,0t0.3,0.05q-0.2,0.45-0.34,0.94Q10.18,14.48 10.1,15H10q-1.78,0-3.19,0.45T4.5,16.35Q4.28,16.48 4.14,16.7Q4,16.93 4,17.2V18h6.3q0.15,0.52 0.4,1.04T11.25,20H2Zm14,1l-0.3-1.5q-0.3-0.13-0.56-0.26T14.6,18.9l-1.45,0.45l-1-1.7l1.15-1Q13.25,16.3 13.25,16t0.05-0.65l-1.15-1l1-1.7L14.6,13.1q0.27-0.2 0.54-0.34T15.7,12.5L16,11h2l0.3,1.5q0.3,0.13 0.56,0.27q0.26,0.15 0.54,0.38l1.45-0.5l1,1.75l-1.15,1q0.05,0.3 0.05,0.62T20.7,16.65l1.15,1l-1,1.7L19.4,18.9q-0.28,0.2-0.54,0.34T18.3,19.5L18,21H16Zm2.41-3.59Q19,16.83 19,16t-0.59-1.41T17,14t-1.41,0.59T15,16t0.59,1.41T17,18t1.41-0.59Zm-7-8Q12,8.82 12,8T11.41,6.59T10,6Q9.18,6 8.59,6.59Q8,7.18 8,8T8.59,9.41T10,10t1.41-0.59ZM10,8Zm0.3,10Z"/></svg></span>
                    Pengaturan Akun
                </a>

            </nav>

            <div class="sidebar-bottom">
                <a href="logout.php" class="menu-item logout">
                    <span class="menu-icon">⇥</span>
                    Keluar dari akun
                </a>
            </div>

        </aside>


        <!-- AREA KONTEN -->

        <div class="content-area">

            <!-- HEADER ATAS -->

            <header class="topbar">

                <div class="search-box">
                    <span>⌕</span>
                    <input type="text" placeholder="Cari data atau aktivitas...">
                </div>

                <div class="topbar-actions">
                    <a href="notifikasi.php" class="notification-button">
                        ♧
                    </a>

                    <div class="topbar-avatar">
                        <?php echo htmlspecialchars($inisial); ?>
                    </div>

                    <span class="dropdown-icon">⌄</span>
                </div>

            </header>


            <!-- BANNER MODE PRATINJAU -->

            <div class="preview-banner">
                Mode pratinjau · Seluruh data pada tampilan ini adalah data ilustratif
            </div>


            <!-- KONTEN DASHBOARD -->

            <main class="main-content">

                <div class="breadcrumb">
                    Beranda / Donor
                </div>


                <!-- JUDUL DAN TOMBOL DONASI -->

                <section class="welcome-section">

                    <div>
                        <h1>Selamat datang, <?php echo htmlspecialchars($nama); ?>.</h1>

                        <p>
                            Lihat ringkasan dan perkembangan donasimu di SANTAP.
                        </p>
                    </div>

                    <a href="donasi.php" class="donation-button">
                        <span>＋</span>
                        Donasi baru
                    </a>

                </section>


                <!-- KARTU STATISTIK -->

                <section class="statistics-section">

                    <div class="stat-card">

                        <div class="stat-heading">
                            <p>Total donasi seumur hidup</p>
                            <span class="stat-icon">♧</span>
                        </div>

                        <h2>
                            Rp<?php echo number_format($statistik["total_donasi"], 0, ",", "."); ?>
                        </h2>

                        <small>Total donasi yang disetujui</small>

                    </div>


                    <div class="stat-card">

                        <div class="stat-heading">
                            <p>Total transaksi</p>
                            <span class="stat-icon">◷</span>
                        </div>

                        <h2>
                            <?php echo $statistik["total_transaksi"]; ?>
                        </h2>

                        <small>Seluruh transaksi donasimu</small>

                    </div>


                    <div class="stat-card">

                        <div class="stat-heading">
                            <p>Menunggu verifikasi</p>
                            <span class="stat-icon">◷</span>
                        </div>

                        <h2>
                            <?php echo $statistik["menunggu_verifikasi"]; ?>
                        </h2>

                        <small>Menunggu pemeriksaan administrator</small>

                    </div>


                    <div class="stat-card">

                        <div class="stat-heading">
                            <p>Berhasil diverifikasi</p>
                            <span class="stat-icon">✓</span>
                        </div>

                        <h2>
                            <?php echo $statistik["berhasil_diverifikasi"]; ?>
                        </h2>

                        <small>Donasi telah disetujui</small>

                    </div>

                </section>


                <!-- AKTIVITAS DAN NOTIFIKASI -->

                <section class="dashboard-bottom">


                    <!-- TABEL AKTIVITAS DONASI -->

                    <div class="activity-section">

                        <div class="section-heading">

                            <div>
                                <h2>Aktivitas donasi terbaru</h2>
                                <p>Transaksi yang baru kamu lakukan</p>
                            </div>

                            <a href="donasi.php">
                                Lihat semua →
                            </a>

                        </div>


                        <div class="table-container">

                            <table>

                                <thead>
                                    <tr>
                                        <th>ID DONASI</th>
                                        <th>TANGGAL</th>
                                        <th>NOMINAL</th>
                                        <th>STATUS</th>
                                        <th></th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php if (count($riwayatDonasi) > 0): ?>

                                        <?php foreach ($riwayatDonasi as $donasi): ?>

                                            <tr>

                                                <td>
                                                    <strong>
                                                        <?php echo htmlspecialchars($donasi["kode_donasi"]); ?>
                                                    </strong>
                                                </td>

                                                <td>
                                                    <?php echo date("d M Y", strtotime($donasi["created_at"])); ?>
                                                </td>

                                                <td>
                                                    Rp<?php echo number_format($donasi["nominal"], 0, ",", "."); ?>
                                                </td>

                                                <td>
                                                    <span class="status-badge status-<?php echo htmlspecialchars($donasi["status"]); ?>">
                                                        <?php
                                                        if ($donasi["status"] === "pending") {
                                                            echo "Menunggu verifikasi";
                                                        } elseif ($donasi["status"] === "approved") {
                                                            echo "Disetujui";
                                                        } else {
                                                            echo "Ditolak";
                                                        }
                                                        ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <a href="donasi.php" class="detail-link">→</a>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php else: ?>

                                        <tr>
                                            <td colspan="5" class="empty-message">
                                                Kamu belum memiliki riwayat donasi.
                                            </td>
                                        </tr>

                                    <?php endif; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>


                    <!-- NOTIFIKASI TERBARU -->

                    <div class="notification-section">

                        <div class="section-heading">

                            <div>
                                <h2>Notifikasi terbaru</h2>
                                <p>Pembaruan penting untukmu</p>
                            </div>

                            <span class="notification-heading-icon">♧</span>

                        </div>

                        <div class="notification-empty">
                            Belum ada notifikasi baru.
                        </div>

                    </div>

                </section>

            </main>

        </div>

    </div>

</body>
</html>