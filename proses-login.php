<?php
session_start();
require 'config.php';

$username = $_POST['username'];
$password = $_POST['password'];

<<<<<<< HEAD
<<<<<<< HEAD
$query = "SELECT * FROM user WHERE username = ?";
$stmt = mysqli_prepare($koneksi, $query);

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) === 1){

    // User found, verify password
    $user = mysqli_fetch_assoc($result);

    if(password_verify($password, $user['password'])){

        // Password is correct, start session
=======
=======
>>>>>>> 42e3463 (menambahkan kode baru agar data baru itu bisa diatas)
$query = "SELECT * FROM user WHERE username = '$username'";
$result = mysqli_query($koneksi, $query);

if (mysqli_num_rows($result) === 1) {

    // User ditemukan, memeriksa password
    $user = mysqli_fetch_assoc($result);

    if (password_verify($password, $user['password'])) {

        // Password benar, menyimpan session
<<<<<<< HEAD
>>>>>>> efea262210d52bdba5193072c9637685123d3e15
=======
>>>>>>> 42e3463 (menambahkan kode baru agar data baru itu bisa diatas)
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];

        $_SESSION['pesan-sukses'] = "Login berhasil. Selamat datang, " . $user['nama_lengkap'] . "!";

<<<<<<< HEAD
<<<<<<< HEAD
        // Check user role
        $role = trim($user['role']);

        if($role === 'santri/walisantri'){
=======
=======
>>>>>>> 42e3463 (menambahkan kode baru agar data baru itu bisa diatas)
        // Memeriksa role pengguna
        if ($user['role'] === 'admin') {

            header("Location: admin/dashboard.php");

        } else if ($user['role'] === 'santri/walisantri') {
<<<<<<< HEAD
>>>>>>> efea262210d52bdba5193072c9637685123d3e15
=======
>>>>>>> 42e3463 (menambahkan kode baru agar data baru itu bisa diatas)

            header("Location: dashboard.php");

        } else {

<<<<<<< HEAD
<<<<<<< HEAD
            // Unknown role
            $_SESSION['pesan-gagal'] = "Error: Unknown user role: " . $role;
=======
            // Role tidak dikenal
            $_SESSION['pesan-gagal'] = "Role pengguna tidak dikenal.";
>>>>>>> efea262210d52bdba5193072c9637685123d3e15
=======
            // Role tidak dikenal
            $_SESSION['pesan-gagal'] = "Role pengguna tidak dikenal.";
>>>>>>> 42e3463 (menambahkan kode baru agar data baru itu bisa diatas)
            header("Location: login.php");
        }

        exit();

    } else {

<<<<<<< HEAD
<<<<<<< HEAD
        // Password incorrect
        $_SESSION['pesan-gagal'] = "Error: Invalid username or password.";
=======
        // Password salah
        $_SESSION['pesan-gagal'] = "Username atau password salah.";
>>>>>>> efea262210d52bdba5193072c9637685123d3e15
=======
        // Password salah
        $_SESSION['pesan-gagal'] = "Username atau password salah.";
>>>>>>> 42e3463 (menambahkan kode baru agar data baru itu bisa diatas)
        header("Location: login.php");
        exit();
    }

} else {

<<<<<<< HEAD
<<<<<<< HEAD
    // User not found
    $_SESSION['pesan-gagal'] = "Error: Invalid username or password.";
    header("Location: login.php");
    exit();
}

mysqli_stmt_close($stmt);
mysqli_close($koneksi);
=======
=======
>>>>>>> 42e3463 (menambahkan kode baru agar data baru itu bisa diatas)
    // Username tidak ditemukan
    $_SESSION['pesan-gagal'] = "Username atau password salah.";
    header("Location: login.php");
    exit();
}
<<<<<<< HEAD
>>>>>>> efea262210d52bdba5193072c9637685123d3e15
=======
>>>>>>> 42e3463 (menambahkan kode baru agar data baru itu bisa diatas)
?>