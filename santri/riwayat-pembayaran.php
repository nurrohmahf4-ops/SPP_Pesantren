
<?php
session_start();
require '../config.php';

// Memeriksa login dan hak akses
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'santri/walisantri') {
    header("Location: ../login.php");
    exit();
}

$id_user = (int) $_SESSION['user_id'];
$nama = $_SESSION['nama_lengkap'] ?? 'Santri';

// Fungsi keamanan
function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// Format rupiah
function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

// Status pembayaran
function statusRiwayat($status) {
    $status = strtolower(trim((string)$status));

    if ($status === 'menunggu') {
        return ['teks' => 'Menunggu', 'badge' => 'bg-warning text-dark'];
    }

    if ($status === 'ditolak') {
        return ['teks' => 'Ditolak', 'badge' => 'bg-danger'];
    }

    if (in_array($status, ['disetujui', 'lunas', 'nyicil', 'menyicil', 'valid'], true)) {
        return ['teks' => 'Disetujui', 'badge' => 'bg-success'];
    }

    return ['teks' => ucfirst($status), 'badge' => 'bg-secondary'];
}

// Mengambil seluruh riwayat pembayaran
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM log_pembayaran
     WHERE id_user = ?
     ORDER BY id_pembayaran DESC"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data_pembayaran = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data_pembayaran[] = $row;
}

mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Semua Riwayat Pembayaran</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background-color: #f5f7f6;
            font-family: Arial, sans-serif;
        }

        .card-box {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .bukti-gambar {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .table th,
        .table td {
            vertical-align: middle;
            white-space: nowrap;
        }
    </style>
</head>

<body>

<div class="container py-4">

    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-1">
                <i class="bi bi-receipt text-success me-2"></i>
                Semua Riwayat Pembayaran
            </h3>

            <p class="text-muted mb-0">
                Riwayat seluruh pembayaran syahriah <?= aman($nama); ?>
            </p>
        </div>

        <a href="dashboard.php" class="btn btn-success mt-2">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali ke Dashboard
        </a>

    </div>

    <!-- TABEL RIWAYAT -->
    <div class="card card-box">

        <div class="card-header bg-white p-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-clock-history text-success me-2"></i>
                Daftar Riwayat Pembayaran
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
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!empty($data_pembayaran)): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($data_pembayaran as $data): ?>

                            <?php
                            $status = statusRiwayat($data['status'] ?? '');

                            $bukti = trim((string)($data['bukti_transfer'] ?? ''));

                            $lokasi_bukti = __DIR__ . '/' . $bukti;

                            $metode = strtolower(trim(
                                (string)($data['metode_pembayaran'] ?? '')
                            ));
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
                                        !empty($bukti) &&
                                        is_file($lokasi_bukti)
                                    ): ?>

                                        <a href="<?= aman($bukti); ?>" target="_blank">
                                            <img
                                                src="<?= aman($bukti); ?>"
                                                alt="Bukti Pembayaran"
                                                class="bukti-gambar">
                                        </a>

                                    <?php else: ?>

                                        <span class="text-danger">
                                            Bukti tidak tersedia
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="badge <?= $status['badge']; ?>">
                                        <?= aman($status['teks']); ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Belum ada riwayat pembayaran.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <div class="text-muted mt-3">
                Total riwayat pembayaran:
                <strong><?= count($data_pembayaran); ?> transaksi</strong>
            </div>

        </div>
    </div>

</div>

</body>
</html>
