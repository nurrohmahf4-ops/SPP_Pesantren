<?php
session_start();
require '../config.php';

// Memeriksa hak akses admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$nama_admin = $_SESSION['nama_lengkap'] ?? 'Admin';

// Mengambil ID pembayaran
$id_pembayaran = (int)($_GET['id'] ?? 0);

if ($id_pembayaran <= 0) {
    die("ID pembayaran tidak valid.");
}

// Mengambil data pembayaran
$query = "SELECT * FROM log_pembayaran WHERE id_pembayaran = ?";
$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($koneksi));
}

mysqli_stmt_bind_param($stmt, "i", $id_pembayaran);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data) {
    die("Data pembayaran tidak ditemukan.");
}

// Fungsi keamanan
function aman($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Format rupiah
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Status pembayaran
$status = strtolower(trim($data['status'] ?? 'menunggu'));

$statusClass = [
    'menunggu' => 'bg-warning text-dark',
    'disetujui' => 'bg-success',
    'ditolak' => 'bg-danger'
];

$class = $statusClass[$status] ?? 'bg-secondary';

// Lokasi bukti transfer
$namaFile = trim((string)($data['bukti_transfer'] ?? ''));

$lokasiFile = dirname(__DIR__) . '/santri/' . ltrim($namaFile, '/');
$urlFile = '../santri/' . ltrim($namaFile, '/');

$buktiAda = !empty($namaFile) && is_file($lokasiFile);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Review Pembayaran - Admin</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="d-flex min-vh-100">

    <!-- SIDEBAR -->
    <aside class="bg-success text-white p-3 d-flex flex-column flex-shrink-0"
           style="width:250px;">

        <div class="text-center py-3 mb-3">

            <h5 class="text-center py-3 fw-bold">
                <i class="fa-solid fa-mosque"></i>
                SYAHRIAH PESANTREN
            </h5>

            <small class="text-white-50">
                Sistem Pembayaran Pesantren
            </small>

        </div>

        <hr>

        <small class="text-white-50 mb-3">
            MENU UTAMA
        </small>

        <a href="dashboard.php"
           class="text-white text-decoration-none rounded p-3 mb-2">

            <i class="bi bi-speedometer2 me-2"></i>
            Dashboard

        </a>

        <a href="dashboard.php"
           class="text-white text-decoration-none rounded p-3 mb-2 bg-white bg-opacity-25">

            <i class="bi bi-wallet2 me-2"></i>
            Review Pembayaran

        </a>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="flex-grow-1 p-3 p-md-4 overflow-hidden">

        <!-- HEADER -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">

            <div class="card-body p-4">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                    <div>
                        <h4 class="fw-bold mb-1">
                            Review Pembayaran
                        </h4>

                        <p class="text-muted mb-0">
                            Periksa dan validasi pembayaran syahriah santri.
                        </p>
                    </div>

                    <span class="badge bg-success rounded-pill p-2">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= aman($nama_admin); ?>
                    </span>

                </div>

            </div>

        </div>

        <!-- INFORMASI PEMBAYARAN -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">

            <div class="card-body p-4">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

                    <h5 class="fw-bold text-success mb-0">
                        <i class="bi bi-receipt me-2"></i>
                        Informasi Pembayaran
                    </h5>

                </div>

                <div class="row g-3">

                    <div class="col-md-6">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <small class="text-muted">
                                Nama Santri
                            </small>

                            <h6 class="fw-bold mt-2 mb-0">
                                <?= aman($data['nama_santri']); ?>
                            </h6>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <small class="text-muted">
                                Periode Pembayaran
                            </small>

                            <h6 class="fw-bold mt-2 mb-0">
                                <?= aman($data['periode']); ?>
                            </h6>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <small class="text-muted">
                                Tanggal Pembayaran
                            </small>

                            <h6 class="fw-bold mt-2 mb-0">
                                <?= aman($data['tanggal_bayar']); ?>
                            </h6>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <small class="text-muted">
                                Metode Pembayaran
                            </small>

                            <h6 class="fw-bold mt-2 mb-0">
                                <?= aman($data['metode_pembayaran']); ?>
                            </h6>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <small class="text-muted">
                                Jumlah Pembayaran
                            </small>

                            <h5 class="fw-bold text-success mt-2 mb-0">
                                <?= rupiah($data['jumlah_bayar']); ?>
                            </h5>     
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="bg-light rounded-3 p-3 h-100">
                            <small class="text-muted d-block mt-2 mb-2">
                                Status Pembayaran
                            </small>
                        <span class="badge <?= aman($class); ?> rounded-pill px-3 py-2">
                        <?= ucfirst(aman($status)); ?>
                    </span>

                        </div>
                    </div>


                </div>

            </div>

        </div>

        <!-- BUKTI PEMBAYARAN -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold text-success mb-4">
                    <i class="bi bi-image me-2"></i>
                    Bukti Pembayaran
                </h5>

                <div class="bg-light border rounded-3 p-3 text-center">

                    <?php if ($buktiAda): ?>

                        <a href="<?= aman($urlFile); ?>" target="_blank">

                            <img
                                src="<?= aman($urlFile); ?>"
                                alt="Bukti pembayaran"
                                class="img-fluid rounded shadow-sm"
                                style="max-height:250px;"
                            >

                        </a>

                        <p class="text-muted small mt-3 mb-0">
                            <i class="bi bi-zoom-in me-1"></i>
                            Klik gambar untuk melihat ukuran penuh.
                        </p>

                    <?php else: ?>

                        <div class="py-4">

                            <i class="bi bi-image text-secondary display-4"></i>

                            <h6 class="text-danger mt-3">
                                Bukti pembayaran belum tersedia.
                            </h6>

                            <p class="text-muted mb-0">
                                File tidak ditemukan atau bukti belum tersimpan.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- FORM VALIDASI -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold text-success mb-4">
                    <i class="bi bi-clipboard-check me-2"></i>
                    Validasi Pembayaran
                </h5>

                <form action="proses-review.php" method="POST">

                    <input
                        type="hidden"
                        name="id_pembayaran"
                        value="<?= (int)$data['id_pembayaran']; ?>"
                    >

                    <div class="mb-3">

                        <label for="status" class="form-label fw-semibold">
                            Status Pembayaran
                        </label>

                        <select
                            name="status"
                            id="status"
                            class="form-select"
                            required>

                            <option value="menunggu"
                                <?= $status === 'menunggu' ? 'selected' : ''; ?>>
                                Menunggu
                            </option>

                            <option value="disetujui"
                                <?= $status === 'disetujui' ? 'selected' : ''; ?>>
                                Disetujui
                            </option>

                            <option value="ditolak"
                                <?= $status === 'ditolak' ? 'selected' : ''; ?>>
                                Ditolak
                            </option>

                        </select>

                    </div>

                    <div class="mb-4">

                        <label for="catatan_admin" class="form-label fw-semibold">
                            Catatan Admin
                        </label>

                        <textarea
                            name="catatan_admin"
                            id="catatan_admin"
                            class="form-control"
                            rows="4"
                            placeholder="Tuliskan catatan jika diperlukan..."
                        ><?= aman($data['catatan_admin'] ?? ''); ?></textarea>

                    </div>

                    <div class="d-flex flex-wrap gap-2">

                        <button type="submit" class="btn btn-success px-4">

                            <i class="bi bi-check-circle me-1"></i>
                            Simpan Validasi

                        </button>

                        <a href="dashboard.php" class="btn btn-secondary px-4">

                            <i class="bi bi-arrow-left me-1"></i>
                            Kembali

                        </a>

                    </div>

                </form>

            </div>

        </div>

    
    </main>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>