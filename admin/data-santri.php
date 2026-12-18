
<?php
session_start();
require '../config.php';

// ==========================================
// 1. CEK HAK AKSES ADMIN
// ==========================================
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$nama_admin = $_SESSION['nama_lengkap'] ?? 'Admin';

// ==========================================
// 2. FUNGSI BANTU
// ==========================================
function amanSantri($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiahSantri($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// ==========================================
// 3. PROSES PEMBAYARAN TUNAI
//    Diproses langsung di file ini
// ==========================================
$pesanError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'pembayaran_tunai') {

    $id_user = (int)($_POST['id_user'] ?? 0);
    $periode = trim($_POST['periode'] ?? '');
    $jumlah_bayar = (int)str_replace('.', '', $_POST['jumlah_bayar'] ?? '0');
    $tanggal_bayar = trim($_POST['tanggal_bayar'] ?? '');

    $daftarPeriode = [
        'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'
    ];

    // Validasi input
    if ($id_user <= 0) {
        $pesanError = "Data santri tidak valid.";
    } elseif (!in_array($periode, $daftarPeriode, true)) {
        $pesanError = "Periode pembayaran tidak valid.";
    } elseif ($jumlah_bayar <= 0) {
        $pesanError = "Jumlah pembayaran harus lebih dari 0.";
    } elseif (
        !$tanggal_bayar ||
        !DateTime::createFromFormat('Y-m-d', $tanggal_bayar) ||
        DateTime::createFromFormat('Y-m-d', $tanggal_bayar)->format('Y-m-d') !== $tanggal_bayar
    ) {
        $pesanError = "Tanggal pembayaran tidak valid.";
    } else {

        // Mengambil nama santri berdasarkan ID
        $stmtSantri = mysqli_prepare(
            $koneksi,
            "SELECT nama_lengkap
             FROM user
             WHERE id = ? AND role = 'santri/walisantri'"
        );

        if (!$stmtSantri) {
            $pesanError = "Gagal menyiapkan data santri.";
        } else {

            mysqli_stmt_bind_param($stmtSantri, "i", $id_user);
            mysqli_stmt_execute($stmtSantri);

            $hasilSantri = mysqli_stmt_get_result($stmtSantri);
            $dataSantriTerpilih = mysqli_fetch_assoc($hasilSantri);

            mysqli_stmt_close($stmtSantri);

            if (!$dataSantriTerpilih) {
                $pesanError = "Data santri tidak ditemukan.";
            } else {

                $nama_santri = $dataSantriTerpilih['nama_lengkap'];

                // Menyimpan pembayaran tunai
                // Metode otomatis Tunai
                // Status otomatis disetujui
                // Bukti transfer bernilai NULL
                $stmtBayar = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO log_pembayaran
                    (
                        id_user,
                        nama_santri,
                        periode,
                        jumlah_bayar,
                        tanggal_bayar,
                        metode_pembayaran,
                        bukti_transfer,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, 'Tunai', NULL, 'disetujui')"
                );

                if (!$stmtBayar) {
                    $pesanError = "Gagal menyiapkan penyimpanan pembayaran.";
                } else {

                    mysqli_stmt_bind_param(
                        $stmtBayar,
                        "issds",
                        $id_user,
                        $nama_santri,
                        $periode,
                        $jumlah_bayar,
                        $tanggal_bayar
                    );

                    if (mysqli_stmt_execute($stmtBayar)) {
                        mysqli_stmt_close($stmtBayar);

                        $_SESSION['pesan_tunai_admin'] =
                            "Pembayaran tunai berhasil disimpan dan otomatis disetujui.";

                        header("Location: dashboard.php");
                        exit();

                    } else {
                        $pesanError = "Pembayaran gagal disimpan: " . mysqli_stmt_error($stmtBayar);
                        mysqli_stmt_close($stmtBayar);
                    }
                }
            }
        }
    }
}

// ==========================================
// 4. PESAN BERHASIL
// ==========================================
$pesanBerhasil = $_SESSION['pesan_santri'] ?? '';
unset($_SESSION['pesan_santri']);

// ==========================================
// 5. MENGAMBIL DATA SELURUH SANTRI
// ==========================================
$querySantri = mysqli_query(
    $koneksi,
    "SELECT id, nama_lengkap, alamat, no_hp
     FROM user
     WHERE role = 'santri/walisantri'
     ORDER BY nama_lengkap ASC"
);

if (!$querySantri) {
    die("Gagal mengambil data santri: " . mysqli_error($koneksi));
}

$totalSantri = mysqli_num_rows($querySantri);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Santri - Syahriah Pesantren</title>

    <!-- Bootstrap 5 -->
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

        /* HEADER */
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

        .btn-bayar {
            background-color: #198754;
            color: white;
            border: none;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-bayar:hover {
            background-color: #146c43;
            color: white;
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

            .table-container {
                padding: 15px;
            }
        }

    </style>
</head>

<body>

    <!-- SIDEBAR -->
    <div class="col-md-2 sidebar p-3">

        <h5 class="text-center py-3">

            <i class="fa-solid fa-mosque"></i>

            SYAHRIAH PESANTREN
        </h5>

        

        <hr>

        <p class="small text-white-50">
            MENU UTAMA
        </p>

        <a href="dashboard.php">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>

        <a href="data-santri.php" class="active">
            <i class="bi bi-people-fill"></i>
            Data Santri
        </a>

        <hr>

        <a href="../logout.php"
           onclick="return confirm('Yakin ingin keluar?');">

            <i class="bi bi-box-arrow-right"></i>
            Logout

        </a>

    </div>


    <!-- KONTEN UTAMA -->
    <div class="content">

        <!-- HEADER -->
        <div class="header">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                <h4>Data Santri</h4>

                <span class="badge bg-success p-2">
                    <i class="bi bi-person-circle me-1"></i>
                    <?= amanSantri($nama_admin); ?>
                </span>

            </div>

            <p>
                Menampilkan seluruh data santri yang terdaftar di Syahriah Pesantren.
            </p>

        </div>


        <!-- PESAN BERHASIL -->
        <?php if ($pesanBerhasil): ?>

            <div class="alert alert-success alert-dismissible fade show" role="alert">

                <i class="bi bi-check-circle-fill me-2"></i>
                <?= amanSantri($pesanBerhasil); ?>

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

            </div>

        <?php endif; ?>


        <!-- PESAN ERROR -->
        <?php if ($pesanError): ?>

            <div class="alert alert-danger alert-dismissible fade show" role="alert">

                <i class="bi bi-exclamation-circle-fill me-2"></i>
                <?= amanSantri($pesanError); ?>

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

            </div>

        <?php endif; ?>


        <!-- TABEL DATA SANTRI -->
        <div class="table-container">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                <h5 class="mb-0">
                    <i class="bi bi-people-fill text-success me-2"></i>
                    Daftar Data Santri
                </h5>

                <span class="badge p-2">
                    Total Santri: <?= (int)$totalSantri; ?>
                </span>

            </div>


            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Lengkap</th>
                            <th>Alamat</th>
                            <th>Nomor HP</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php
                        $no = 1;

                        if ($totalSantri > 0):
                            while ($santri = mysqli_fetch_assoc($querySantri)):
                        ?>

                            <tr>

                                <td><?= $no++; ?></td>

                                <td>
                                    <strong>
                                        <?= amanSantri($santri['nama_lengkap']); ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= amanSantri($santri['alamat']); ?>
                                </td>

                                <td>
                                    <?= amanSantri($santri['no_hp']); ?>
                                </td>

                                <td>

                                    <button
                                        type="button"
                                        class="btn-bayar"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPembayaran"
                                        data-id="<?= (int)$santri['id']; ?>"
                                        data-nama="<?= amanSantri($santri['nama_lengkap']); ?>"
                                    >

                                        
                                        Lakukan Pembayaran

                                    </button>

                                </td>

                            </tr>

                        <?php
                            endwhile;
                        else:
                        ?>

                            <tr>

                                <td colspan="5" class="text-center text-muted py-4">

                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>

                                    Belum ada data santri.

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <!-- MODAL PEMBAYARAN TUNAI -->
    <div class="modal fade" id="modalPembayaran" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content border-0 shadow rounded-4">

                <div class="modal-header bg-success text-white">

                    <h5 class="modal-title fw-bold">

                        <i class="bi me-2"></i>
                        Input Pembayaran Tunai

                    </h5>

                    <button
                        type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                    </button>

                </div>


                <form action="data-santri.php" method="POST">

                    <div class="modal-body p-4">

                        <input type="hidden" name="aksi" value="pembayaran_tunai">

                        <input type="hidden" name="id_user" id="id_user">


                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Nama Santri
                            </label>

                            <input
                                type="text"
                                id="nama_santri"
                                class="form-control"
                                readonly
                            >

                        </div>


                        <div class="mb-3">

                            <label for="periode" class="form-label fw-semibold">
                                Periode Pembayaran
                            </label>

                            <select
                                name="periode"
                                id="periode"
                                class="form-select"
                                required
                            >

                                <option value="">-- Pilih Periode --</option>

                                <option value="Januari">Januari</option>
                                <option value="Februari">Februari</option>
                                <option value="Maret">Maret</option>
                                <option value="April">April</option>
                                <option value="Mei">Mei</option>
                                <option value="Juni">Juni</option>
                                <option value="Juli">Juli</option>
                                <option value="Agustus">Agustus</option>
                                <option value="September">September</option>
                                <option value="Oktober">Oktober</option>
                                <option value="November">November</option>
                                <option value="Desember">Desember</option>

                            </select>

                        </div>


                        <!-- Jumlah Pembayaran -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Jumlah Pembayaran (Rp)
                            </label>

                            <input type="text"
                                   name="jumlah_bayar"
                                   class="form-control"
                                   inputmode="decimal"
                                   placeholder="Contoh: 125.000"
                                   required>
                        </div>


                        <div class="mb-3">

                            <label for="tanggal_bayar" class="form-label fw-semibold">
                                Tanggal Pembayaran
                            </label>

                            <input
                                type="date"
                                name="tanggal_bayar"
                                id="tanggal_bayar"
                                class="form-control"
                                value="<?= date('Y-m-d'); ?>"
                                required
                            >

                        </div>


                        <div class="mb-2">

                            <label class="form-label fw-semibold">
                                Metode Pembayaran
                            </label>

                            <input
                                type="text"
                                class="form-control bg-light"
                                value="Tunai"
                                readonly
                            >

                        </div>

                        <div class="alert alert-info small mb-0 mt-3">

                            <i class="bi bi-info-circle me-1"></i>

                            Pembayaran tunai yang disimpan akan otomatis memiliki status
                            <strong>Disetujui</strong>.

                        </div>

                    </div>


                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Batal

                        </button>

                        <button type="submit" class="btn btn-success">

                            <i class="bi bi-check-circle me-1"></i>
                            Simpan Pembayaran

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    <!-- BOOTSTRAP JAVASCRIPT -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    <!-- MENGISI DATA SANTRI KE MODAL -->
    <script>

        const modalPembayaran = document.getElementById('modalPembayaran');

        modalPembayaran.addEventListener('show.bs.modal', function (event) {

            const tombol = event.relatedTarget;

            const idSantri = tombol.getAttribute('data-id');
            const namaSantri = tombol.getAttribute('data-nama');

            document.getElementById('id_user').value = idSantri;
            document.getElementById('nama_santri').value = namaSantri;

        });

    </script>

</body>
</html>
