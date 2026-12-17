<?php
session_start();
require '../config.php';

if(!isset($_SESSION['user_id'])|| $_SESSION['role']!= 'admin'){
header("Location: ../login.php");
exit();

}

$id_pembayaran = (int)($_POST['id_pembayaran'] ?? 0);
$status = $_POST['status'] ?? '';
$catatan = mysqli_real_escape_string($koneksi, $_POST['catatan_admin'] ?? '');

if ($id_pembayaran <= 0) {
    die("ID pembayaran tidak valid.");
}

$query = "UPDATE log_pembayaran SET status= '$status', catatan_admin= '$catatan' WHERE id_pembayaran= '$id_pembayaran'";

if(mysqli_query($koneksi, $query)){
    $_SESSION['pesan'] = "Laporan Berhasil di Validasi";
    header("Location: dashboard.php");

}else{
    $_SESSION['pesan'] = "Laporan Gagal di Validasi";
    header("Location: dashboard.php");

}

?>