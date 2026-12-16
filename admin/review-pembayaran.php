
<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$id_pembayaran = (int)($_GET['id'] ?? 0);

if ($id_pembayaran <= 0) {
    die("ID pembayaran tidak valid.");
}

$query = "SELECT * FROM log_pembayaran WHERE id_pembayaran = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, "i", $id_pembayaran);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    die("Data pembayaran tidak ditemukan.");
}

function aman($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

$status = strtolower($data['status'] ?? 'menunggu');

$statusClass = [
    'menunggu' => 'pending',
    'disetujui' => 'approved',
    'ditolak' => 'rejected'
];

$class = $statusClass[$status] ?? 'pending';

$namaFile = $data['bukti_transfer'] ?? '';

$fileBukti = '../santri/' . ltrim($namaFile, '/');

$lokasiFile = dirname(__DIR__) . '/santri/' . ltrim($namaFile, '/');
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Review Pembayaran</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f4f7f6;
    color: #263b35;
}

.sidebar {
    position: fixed;
    width: 240px;
    height: 100vh;
    background: #124b3a;
    color: white;
    padding: 28px 20px;
}

.logo {
    font-size: 21px;
    font-weight: 700;
    margin-bottom: 8px;
}

.logo-sub {
    font-size: 12px;
    color: #b9d8ca;
    margin-bottom: 40px;
}

.menu-title {
    font-size: 11px;
    color: #a9cabb;
    margin-bottom: 14px;
    letter-spacing: 1px;
}

.menu a {
    display: block;
    color: #d8ebe2;
    text-decoration: none;
    padding: 13px 15px;
    border-radius: 9px;
    margin-bottom: 8px;
    font-size: 14px;
}

.menu a.active,
.menu a:hover {
    background: #24775a;
    color: white;
}

.main {
    margin-left: 240px;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h1 {
    font-size: 25px;
    color: #183d30;
}

.topbar p {
    color: #82918b;
    font-size: 13px;
    margin-top: 6px;
}

.admin {
    background: white;
    padding: 11px 17px;
    border-radius: 10px;
    font-size: 13px;
    box-shadow: 0 3px 12px #00000008;
}

.card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 22px;
    box-shadow: 0 4px 18px #183d300a;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
}

.card-header h2 {
    font-size: 17px;
}

.badge {
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.pending {
    background: #fff3d6;
    color: #a56b00;
}

.approved {
    background: #d9f5e5;
    color: #16834c;
}

.rejected {
    background: #ffe1e1;
    color: #c43838;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.info-item {
    background: #f7faf8;
    padding: 16px;
    border-radius: 10px;
    border: 1px solid #edf2ef;
}

.info-item span {
    display: block;
    color: #85938d;
    font-size: 12px;
    margin-bottom: 8px;
}

.info-item strong {
    font-size: 15px;
    color: #254638;
}

.amount {
    color: #16834c !important;
    font-size: 20px !important;
}

.proof-container {
    background: #f7faf8;
    border: 1px dashed #cbd9d1;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
}

.proof-container img {
    max-width: 100%;
    max-height: 400px;
    object-fit: contain;
    border-radius: 9px;
}

.no-proof {
    color: #89968f;
    padding: 35px 10px;
    font-size: 14px;
}

label {
    display: block;
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 9px;
    margin-top: 18px;
}

select, textarea {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #dce5df;
    border-radius: 9px;
    font-size: 14px;
    font-family: inherit;
    outline: none;
    background: white;
}

select:focus, textarea:focus {
    border-color: #198754;
    box-shadow: 0 0 0 3px #19875418;
}

textarea {
    resize: vertical;
}

.button-group {
    display: flex;
    gap: 12px;
    margin-top: 25px;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 20px;
    border-radius: 9px;
    border: none;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: .2s;
}

.btn-save {
    background: #198754;
    color: white;
    flex: 1;
}

.btn-save:hover {
    background: #126b41;
}

.btn-back {
    background: #edf2ef;
    color: #43574d;
}

.btn-back:hover {
    background: #dfe9e3;
}

@media(max-width: 800px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .logo-sub {
        margin-bottom: 18px;
    }

    .main {
        margin-left: 0;
        padding: 20px 15px;
    }

    .info-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        gap: 15px;
        flex-direction: column;
    }
}

@media(max-width: 450px) {
    .button-group {
        flex-direction: column;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">SYAHRIAH</div>
    <div class="logo-sub">Sistem Pembayaran Pesantren</div>

    <div class="menu-title">MENU ADMIN</div>

    <nav class="menu">
        <a href="dashboard.php">Dashboard</a>
        <a href="dashboard.php" class="active">Review Pembayaran</a>
    </nav>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Review Pembayaran</h1>
            <p>Periksa dan validasi pembayaran santri.</p>
        </div>

        <div class="admin">Admin</div>
    </div>

    <section class="card">

        <div class="card-header">
            <h2>Informasi Pembayaran</h2>

            <span class="badge <?= aman($class); ?>">
                <?= ucfirst(aman($status)); ?>
            </span>
        </div>

        <div class="info-grid">

            <div class="info-item">
                <span>Nama Santri</span>
                <strong><?= aman($data['nama_santri']); ?></strong>
            </div>

            <div class="info-item">
                <span>Periode Pembayaran</span>
                <strong><?= aman($data['periode']); ?></strong>
            </div>

            <div class="info-item">
                <span>Tanggal Pembayaran</span>
                <strong><?= aman($data['tanggal_bayar']); ?></strong>
            </div>

            <div class="info-item">
                <span>Metode Pembayaran</span>
                <strong><?= aman($data['metode_pembayaran']); ?></strong>
            </div>

            <div class="info-item">
                <span>Jumlah Pembayaran</span>
                <strong class="amount">
                    <?= rupiah($data['jumlah_bayar']); ?>
                </strong>
            </div>

            <div class="info-item">
                <span>ID Pembayaran</span>
                <strong>#<?= (int)$data['id_pembayaran']; ?></strong>
            </div>

        </div>

    </section>

    <section class="card">

        <div class="card-header">
            <h2>Bukti Pembayaran</h2>
        </div>

        <div class="proof-container">

            <?php if (!empty($namaFile) && is_file($lokasiFile)): ?>

                <img
                    src="<?= aman($fileBukti); ?>"
                    alt="Bukti pembayaran"
                >

            <?php else: ?>

                <div class="no-proof">
                    Bukti pembayaran belum tersedia.
                </div>

            <?php endif; ?>

        </div>

    </section>

    <section class="card">

        <div class="card-header">
            <h2>Validasi Pembayaran</h2>
        </div>

        <form action="proses-review.php" method="POST">

            <input
                type="hidden"
                name="id_pembayaran"
                value="<?= (int)$data['id_pembayaran']; ?>"
            >

            <label for="status">Status Pembayaran</label>

            <select name="status" id="status" required>
                <option value="menunggu"
                    <?= $status == 'menunggu' ? 'selected' : ''; ?>>
                    Menunggu
                </option>

                <option value="disetujui"
                    <?= $status == 'disetujui' ? 'selected' : ''; ?>>
                    Disetujui
                </option>

                <option value="ditolak"
                    <?= $status == 'ditolak' ? 'selected' : ''; ?>>
                    Ditolak
                </option>
            </select>

            <label for="catatan_admin">Catatan Admin</label>

            <textarea
                name="catatan_admin"
                id="catatan_admin"
                rows="4"
                placeholder="Tambahkan catatan jika diperlukan..."
            ><?= aman($data['catatan_admin'] ?? ''); ?></textarea>

            <div class="button-group">

                <button type="submit" class="btn btn-save">
                    Simpan Validasi
                </button>

                <a href="dashboard.php" class="btn btn-back">
                    Kembali
                </a>

            </div>

        </form>

    </section>

</main>

</body>
</html>
