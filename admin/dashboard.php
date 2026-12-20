<?php
session_start();
require '../config.php';

// Memeriksa hak akses admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$nama_admin = $_SESSION['nama_lengkap'] ?? 'Admin';

// Fungsi untuk mengamankan tampilan
function amanDashboard($data) {
    return htmlspecialchars((string) $data, ENT_QUOTES, 'UTF-8');
}

// Fungsi format rupiah
function rupiahDashboard($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}


// 1. MENGHITUNG TOTAL SANTRI

$querySantri = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM user
     WHERE role = 'santri/walisantri'"
);

if (!$querySantri) {
    die("Gagal mengambil data santri: " . mysqli_error($koneksi));
}

$dataSantri = mysqli_fetch_assoc($querySantri);
$totalSantri = $dataSantri['total'] ?? 0;



// 2. PEMBAYARAN YANG DISETUJUI

$queryDisetujui = mysqli_query(
    $koneksi,
    "SELECT
        COUNT(*) AS jumlah,
        COALESCE(SUM(jumlah_bayar), 0) AS nominal
     FROM log_pembayaran
     WHERE status = 'disetujui'"
);

if (!$queryDisetujui) {
    die("Gagal mengambil pembayaran disetujui: " . mysqli_error($koneksi));
}

$dataDisetujui = mysqli_fetch_assoc($queryDisetujui);
$totalDisetujui = $dataDisetujui['jumlah'] ?? 0;
$nominalDisetujui = $dataDisetujui['nominal'] ?? 0;



// 3. PEMBAYARAN MENUNGGU VERIFIKASI

$queryMenunggu = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM log_pembayaran
     WHERE status = 'menunggu'"
);

if (!$queryMenunggu) {
    die("Gagal mengambil pembayaran menunggu: " . mysqli_error($koneksi));
}

$dataMenunggu = mysqli_fetch_assoc($queryMenunggu);
$totalMenunggu = $dataMenunggu['total'] ?? 0;



// 4. PEMBAYARAN DITOLAK

$queryDitolak = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM log_pembayaran
     WHERE status = 'ditolak'"
);

if (!$queryDitolak) {
    die("Gagal mengambil pembayaran ditolak: " . mysqli_error($koneksi));
}

$dataDitolak = mysqli_fetch_assoc($queryDitolak);
$totalDitolak = $dataDitolak['total'] ?? 0;


// 5. RIWAYAT PEMBAYARAN TERBARU
$queryRiwayat = mysqli_query(
    $koneksi,
    "SELECT *
     FROM log_pembayaran
     ORDER BY id_pembayaran DESC
     LIMIT 10"
);

if (!$queryRiwayat) {
    die("Gagal mengambil riwayat pembayaran: " . mysqli_error($koneksi));
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - Syahriah Pesantren</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body {
            background-color: #f5f7f6;
            font-family: Arial, sans-serif;
            margin: 0;
        }

        .sidebar h5 {
            font-weight: bold;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background-color: #198754;
            color: white;
            padding: 25px 15px;
            z-index: 1000;
        }

        .sidebar .logo {
            text-align: center;
            margin-bottom: 35px;
        }

        .sidebar .logo i {
            font-size: 45px;
            display: block;
            margin-bottom: 8px;
        }

        .sidebar .logo h5 {
            font-size: 17px;
            font-weight: bold;
            margin: 0;
        }

        .sidebar .logo small {
            font-size: 12px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px 15px;
            margin-bottom: 8px;
            border-radius: 8px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.2);
        }

        .sidebar a i {
            margin-right: 10px;
            font-size: 18px;
        }

        /* KONTEN UTAMA */
        .content {
            margin-left: 250px;
            padding: 25px;
        }

        .header {
            background-color: white;
            padding: 18px 22px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .header h4 {
            margin: 0;
            font-weight: bold;
            color: #000;
        }

        .header p {
            margin: 5px 0 0;
            color: #777;
            font-size: 14px;
        }

        /* KARTU RINGKASAN */
        .card-box {
            background-color: white;
            border: none;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .card-box .icon-box {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 23px;
            margin-bottom: 15px;
        }

        .card-box h6 {
            color: #777;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .card-box h3 {
            font-weight: bold;
            margin: 0;
            color: #333;
        }

        .card-box small {
            color: #777;
        }

        /* TABEL */
        .table-container {
            background-color: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .table-container h5 {
            font-weight: bold;
            margin-bottom: 20px;
        }

        .table thead th {
            background-color: #198754;
            color: white;
            font-weight: 500;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
            font-size: 14px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        /* TAMPILAN HP DAN TABLET */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 15px;
            }

            .sidebar .logo {
                margin-bottom: 15px;
            }

            .sidebar .logo i {
                font-size: 32px;
            }

            .sidebar a {
                display: inline-block;
                padding: 9px 10px;
                font-size: 13px;
                margin-bottom: 3px;
            }

            .sidebar a i {
                margin-right: 5px;
            }

            .content {
                margin-left: 0;
                padding: 15px;
            }

            .header {
                padding: 15px;
            }

            .card-box {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

 <!-- SIDEBAR KIRI -->
        <div class="col-md-2 sidebar p-3">

            <h5 class="text-center py-3">
                <i class="fa-solid fa-mosque"></i>
                SYAHRIAH PESANTREN
            </h5>

            <hr>

            <p class="small text-white-50">MENU UTAMA</p>

            <a href="dashboard.php" class="nav-link d-flex align-items-center gap-3 active">
                <i class="bi bi-speedometer2 me-2"></i>
                Dashboard
            </a>

            <a href="data-santri.php" class="nav-link d-flex align-items-center gap-3">
            <i class="bi bi-wallet2 me-2"></i>
             Data Santri
            </a>
            <hr>

            <a href="../logout.php"
               class="nav-link d-flex align-items-center gap-3"
               onclick="return confirm('Yakin ingin keluar?');">

                <i class="bi bi-box-arrow-right me-2"></i>
                Logout
            </a>

        </div>
<!-- KONTEN DASHBOARD -->
<div class="content">

    <!-- HEADER -->
   <div class="header">

    <div class="d-flex justify-content-between align-items-center">

        <h4>Dashboard Admin</h4>

        <span class="badge bg-success p-2 ms-auto">
            <i class="bi bi-person-circle me-1"></i>
            <?= amanDashboard($nama_admin); ?>
        </span>

    </div>

    <p>Selamat datang di halaman administrator Syahriah Pesantren.</p>

</div>



<!-- PEMBERITAHUAN PEMBAYARAN TUNAI -->
<?php if (isset($_SESSION['pesan_tunai_admin'])): ?>

    <div class="alert alert-success alert-dismissible fade show" role="alert">

        <i class="bi bi-check-circle-fill me-2"></i>

        <?= amanDashboard($_SESSION['pesan_tunai_admin']); ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

    <?php unset($_SESSION['pesan_tunai_admin']); ?>

<?php endif; ?>


   


    <!--KARTU RINGKASAN -->
    <div class="row g-3 mb-4">

        <!-- TOTAL SANTRI -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-box">
                <div class="icon-box bg-primary-subtle text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>

                <h6>Total Santri</h6>
                <h3><?= amanDashboard($totalSantri); ?></h3>
                <small>Seluruh santri terdaftar</small>
            </div>
        </div>


        <!-- PEMBAYARAN DISETUJUI -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-box">
                <div class="icon-box bg-success-subtle text-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>

                <h6>Pembayaran Disetujui</h6>
                <h3><?= amanDashboard($totalDisetujui); ?></h3>
                <small><?= rupiahDashboard($nominalDisetujui); ?></small>
            </div>
        </div>


        <!-- MENUNGGU VERIFIKASI -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-box">
                <div class="icon-box bg-warning-subtle text-warning">
                    <i class="bi bi-clock-history"></i>
                </div>

                <h6>Menunggu Verifikasi</h6>
                <h3><?= amanDashboard($totalMenunggu); ?></h3>
                <small>Pembayaran belum diperiksa</small>
            </div>
        </div>


        <!-- PEMBAYARAN DITOLAK -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-box">
                <div class="icon-box bg-danger-subtle text-danger">
                    <i class="bi bi-x-circle-fill"></i>
                </div>

                <h6>Pembayaran Ditolak</h6>
                <h3><?= amanDashboard($totalDitolak); ?></h3>
                <small>Pembayaran tidak disetujui</small>
            </div>
        </div>

    </div>


    <!--RIWAYAT PEMBAYARAN-->
    <div class="table-container">

        <h5>
            <i class="bi bi-receipt me-2 text-success"></i>
            Riwayat Pembayaran Terbaru
        </h5>

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Santri</th>
                        <th>Periode</th>
                        <th>Jumlah Bayar</th>
                        <th>Tanggal Bayar</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $no = 1;

                    if (mysqli_num_rows($queryRiwayat) > 0):
                        while ($data = mysqli_fetch_assoc($queryRiwayat)):
                    ?>

                    <tr>
                        <td><?= $no++; ?></td>

                        <td>
                            <?= amanDashboard($data['nama_santri']); ?>
                        </td>

                        <td>
                            <?= amanDashboard($data['periode']); ?>
                        </td>

                        <td>
                            <?= rupiahDashboard($data['jumlah_bayar']); ?>
                        </td>

                        <td>
                            <?= date('d-m-Y', strtotime($data['tanggal_bayar'])); ?>
                        </td>

                        <td>
                            <?= amanDashboard($data['metode_pembayaran']); ?>
                        </td>

                        <td>
                            <?php if ($data['status'] === 'disetujui'): ?>

                                <span class="badge bg-success">
                                    Disetujui
                                </span>

                            <?php elseif ($data['status'] === 'menunggu'): ?>

                                <span class="badge bg-warning text-dark">
                                    Menunggu
                                </span>

                            <?php elseif ($data['status'] === 'ditolak'): ?>

                                <span class="badge bg-danger">
                                    Ditolak
                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary">
                                    <?= amanDashboard($data['status']); ?>
                                </span>

                            <?php endif; ?>
                        </td>

                        <td>
    <?php if (strtolower(trim($data['metode_pembayaran'] ?? '')) === 'tunai'): ?>
        -
    <?php else: ?>
        <a href="review-pembayaran.php?id=<?= (int)$data['id_pembayaran']; ?>"
        
           class="btn btn-info text-white">
            Review
        </a>
    <?php endif; ?>
</td>
                    </tr>

                    <?php
                        endwhile;
                    else:
                    ?>

                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            Belum ada riwayat pembayaran.
                        </td>
                    </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
