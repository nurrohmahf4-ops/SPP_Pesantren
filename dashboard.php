<?php
session_start();
require 'config.php';

// Memeriksa login dan hak akses
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'santri/walisantri') {
    header("Location: ../login.php");
    exit();
}

// Pengaturan
$tagihan_bulanan = 2000000;
$id_user = (int) $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'] ?? 'Santri';

// Notifikasi
$pesan = $_GET['pesan'] ?? '';
$pesan_sukses = $_SESSION['pesan-sukses'] ?? '';
$pesan_gagal = $_SESSION['pesan-gagal'] ?? '';

unset($_SESSION['pesan-sukses'], $_SESSION['pesan-gagal']);

// Fungsi format rupiah
function rupiah($angka)
{
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

// Fungsi mengamankan output
function aman($data)
{
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// Mengubah status transaksi untuk ditampilkan di riwayat
function statusRiwayat($status)
{
    $status = strtolower(trim((string)$status));

    if ($status === 'menunggu') {
        return [
            'teks' => 'Menunggu',
            'badge' => 'bg-warning text-dark'
        ];
    }

    if ($status === 'ditolak') {
        return [
            'teks' => 'Ditolak',
            'badge' => 'bg-danger'
        ];
    }

    if (in_array($status, ['disetujui', 'lunas', 'nyicil', 'menyicil', 'valid'], true)) {
        return [
            'teks' => 'Disetujui',
            'badge' => 'bg-success'
        ];
    }

    return [
        'teks' => ucfirst($status),
        'badge' => 'bg-secondary'
    ];
}

// Mengambil seluruh pembayaran milik santri
$sql = "SELECT * FROM log_pembayaran
        WHERE id_user = $id_user
        ORDER BY id_pembayaran DESC";

$result = mysqli_query($koneksi, $sql);

$data_pembayaran = [];
$ringkasan_syahriah = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $data_pembayaran[] = $row;

        $tahun = !empty($row['tanggal_bayar'])
            ? date('Y', strtotime($row['tanggal_bayar']))
            : date('Y');

        $nama_periode = trim((string)($row['periode'] ?? ''));

        $label_periode = $nama_periode !== ''
            ? $nama_periode . ' ' . $tahun
            : $tahun;

        if (!isset($ringkasan_syahriah[$label_periode])) {
            $ringkasan_syahriah[$label_periode] = [
                'dibayar' => 0
            ];
        }

        $status = strtolower(trim((string)($row['status'] ?? '')));
        $nominal = (float)($row['jumlah_bayar'] ?? 0);

        // Pembayaran menunggu dan disetujui tetap dihitung.
        // Pembayaran ditolak tidak dihitung.
        if (in_array($status, [
            'menunggu',
            'disetujui',
            'lunas',
            'nyicil',
            'menyicil',
            'valid'
        ], true)) {
            $ringkasan_syahriah[$label_periode]['dibayar'] += $nominal;
        }
    }
}

// Menghitung kekurangan dan status pembayaran setiap periode
foreach ($ringkasan_syahriah as $label_periode => $info) {

    $dibayar = $info['dibayar'];
    $kekurangan = max(0, $tagihan_bulanan - $dibayar);

    if ($dibayar >= $tagihan_bulanan) {
        $status_teks = 'Lunas';
        $status_kode = 'lunas';
    } elseif ($dibayar > 0) {
        $status_teks = 'Nyicil';
        $status_kode = 'nyicil';
    } else {
        $status_teks = 'Belum Bayar';
        $status_kode = 'belum_bayar';
    }

    $ringkasan_syahriah[$label_periode]['kekurangan'] = $kekurangan;
    $ringkasan_syahriah[$label_periode]['status_teks'] = $status_teks;
    $ringkasan_syahriah[$label_periode]['status_kode'] = $status_kode;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Syahriah Pesantren</title>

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
        }

        .sidebar {
            min-height: 100vh;
            background-color: #198754;
            color: white;
        }

        .sidebar h5 {
            font-weight: bold;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: white;
            padding: 12px 15px;
            margin-bottom: 7px;
            border-radius: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.2);
        }

        .content {
            padding: 25px;
        }

        .card-box {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.05);
        }

        .table th,
        .table td {
            vertical-align: middle;
        }

        .bukti-gambar {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        @media (max-width: 767px) {
            .sidebar {
                min-height: auto;
            }

            .content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="container-fluid">
    <div class="row">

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

            <a href="pembayaran.php" class="nav-link d-flex align-items-center gap-3">
                <i class="bi bi-wallet2 me-2"></i>
                Lakukan Pembayaran
            </a>

            <hr>

            <a href="logout.php"
               class="nav-link d-flex align-items-center gap-3"
               onclick="return confirm('Yakin ingin keluar?');">

                <i class="bi bi-box-arrow-right me-2"></i>
                Logout
            </a>

        </div>

        <!-- KONTEN UTAMA -->
        <div class="col-md-10 content">

            <!-- HEADER -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

                <div>
                    <h3 class="fw-bold mb-1">Dashboard</h3>

                    <p class="text-muted mb-0">
                        Selamat datang di Aplikasi Pembayaran Pesantren
                    </p>
                </div>

                <span class="badge bg-success p-2 mt-2">
                    <i class="bi bi-person-circle me-1"></i>
                    <?= aman($nama); ?>
                </span>

            </div>

            <!-- NOTIFIKASI -->
            <?php if (!empty($pesan)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <strong><?= aman($pesan); ?></strong>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($pesan_sukses)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= aman($pesan_sukses); ?>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($pesan_gagal)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    <?= aman($pesan_gagal); ?>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- PESAN SAMBUTAN -->
            <div class="alert alert-success">
                <i class="bi bi-info-circle me-2"></i>
                Selamat datang, <strong><?= aman($nama); ?></strong>.
                Silakan periksa informasi pembayaran syahriah kamu.
            </div>

            <!-- NOMINAL SYAHRIAH -->
            <div class="card card-box mb-4">
                <div class="card-body d-flex align-items-center">

                    <div class="me-3 text-success fs-1">
                        <i class="bi bi-wallet2"></i>
                    </div>

                    <div>
                        <h6 class="text-muted mb-1">
                            Nominal Syahriah per Bulan
                        </h6>

                        <h4 class="fw-bold mb-0">
                            <?= rupiah($tagihan_bulanan); ?>
                        </h4>
                    </div>

                </div>
            </div>

            <!-- INFORMASI PEMBAYARAN -->
            <div class="card card-box mb-4">

                <div class="card-header bg-white p-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-calendar3 text-success me-2"></i>
                        Informasi Pembayaran Syahriah
                    </h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-success">
                                <tr>
                                    <th>No</th>
                                    <th>Periode</th>
                                    <th>Tagihan</th>
                                    <th>Sudah Dibayar</th>
                                    <th>Kekurangan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if (!empty($ringkasan_syahriah)): ?>

                                <?php $no_info = 1; ?>

                                <?php foreach ($ringkasan_syahriah as $label_periode => $info): ?>

                                    <?php
                                    if ($info['status_kode'] === 'lunas') {
                                        $badge_info = 'bg-success';
                                    } elseif ($info['status_kode'] === 'nyicil') {
                                        $badge_info = 'bg-info text-dark';
                                    } else {
                                        $badge_info = 'bg-secondary';
                                    }
                                    ?>

                                    <tr>
                                        <td><?= $no_info++; ?></td>

                                        <td class="fw-semibold">
                                            <?= aman($label_periode); ?>
                                        </td>

                                        <td>
                                            <?= rupiah($tagihan_bulanan); ?>
                                        </td>

                                        <td class="fw-semi">
                                            <?= rupiah($info['dibayar']); ?>
                                        </td>

                                        <td class="<?= $info['kekurangan'] > 0 ?> fw-semi">
                                            <?= rupiah($info['kekurangan']); ?>
                                        </td>

                                        <td>
                                            <span class="badge <?= $badge_info; ?>">
                                                <?= aman($info['status_teks']); ?>
                                            </span>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Belum ada data pembayaran syahriah.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>
            </div>

            <!-- RIWAYAT PEMBAYARAN TERBARU -->
            <div class="card card-box">

                <div class="card-header bg-white p-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-receipt text-success me-2"></i>
                        Riwayat Pembayaran Terbaru
                    </h5>
                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-success">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Santri</th>
                                    <th>Periode</th>
                                    <th>Jumlah Bayar</th>
                                    <th>Tanggal Bayar</th>
                                    <th>Metode</th>
                                    <th>Bukti Pembayaran</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if (count($data_pembayaran) > 0): ?>

                                <?php $no = 1; ?>

                                <?php foreach (array_slice($data_pembayaran, 0, 5) as $data): ?>

                                    <?php
                                    $tahun_data = !empty($data['tanggal_bayar'])
                                        ? date('Y', strtotime($data['tanggal_bayar']))
                                        : date('Y');

                                    $periode_data = trim((string)($data['periode'] ?? ''));

                                    $label_data = $periode_data !== ''
                                        ? $periode_data . ' ' . $tahun_data
                                        : $tahun_data;

                                    $kekurangan_riwayat = $ringkasan_syahriah[$label_data]['kekurangan']
                                        ?? $tagihan_bulanan;

                                    $status_tampil = statusRiwayat($data['status'] ?? '');

                                    $bukti = trim((string)($data['bukti_transfer'] ?? ''));
                                    $lokasi_bukti = __DIR__ . '/' . ltrim($bukti, '/\\');

                                    $metode = strtolower(trim((string)($data['metode_pembayaran'] ?? '')));
                                    ?>

                                    <tr>

                                        <td><?= $no++; ?></td>

                                        <td>
                                            <?= aman($data['nama_santri'] ?? '-'); ?>
                                        </td>

                                        <td>
                                            <?= aman($data['periode'] ?? '-'); ?>
                                        </td>

                                        <td>
                                            <?= rupiah($data['jumlah_bayar'] ?? 0); ?>
                                        </td>

                                        

                                        <td>
                                            <?= !empty($data['tanggal_bayar'])
                                                ? date('d-m-Y', strtotime($data['tanggal_bayar']))
                                                : '-'; ?>
                                        </td>

                                        <td>
                                            <?= ucfirst(aman($metode)); ?>
                                        </td>

                                        <td>
                                            <?php if (
                                                $metode === 'transfer' &&
                                                $bukti !== '' &&
                                                strpos($bukti, 'uploads/') === 0 &&
                                                is_file($lokasi_bukti)
                                            ): ?>

                                                <a href="<?= aman($bukti); ?>" target="_blank"
                                                   title="Lihat bukti pembayaran">

                                                    <img src="<?= aman($bukti); ?>"
                                                         alt="Bukti pembayaran"
                                                         class="bukti-gambar">
                                                </a>

                                            <?php else: ?>

                                                <span class="text-muted">-</span>

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <span class="badge <?= $status_tampil['badge']; ?>">
                                                <?= aman($status_tampil['teks']); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <form action="proses-hapus.php"
                                                  method="POST"
                                                  onsubmit="return confirm('Yakin ingin menghapus pembayaran ini?');">

                                                <input type="hidden"
                                                       name="id_pembayaran"
                                                       value="<?= (int)$data['id_pembayaran']; ?>">

                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    
                                                    Hapus
                                                </button>

                                            </form>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="10" class="text-center text-muted py-4">
                                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                        Belum ada data pembayaran.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                    <a href="riwayat-pembayaran.php" class="btn btn-success btn-sm">
                        Lihat Semua Riwayat
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>

                </div>
            </div>

        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>