<?php
session_start();
require 'config.php';

$username = $_POST['username'];
$password = $_POST['password'];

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
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];

        $_SESSION['pesan-sukses'] = "Login berhasil. Selamat datang, " . $user['nama_lengkap'] . "!";

        // Check user role
        $role = trim($user['role']);

        if($role === 'santri/walisantri'){

            header("Location: dashboard.php");

        } else {

            // Unknown role
            $_SESSION['pesan-gagal'] = "Error: Unknown user role: " . $role;
            header("Location: login.php");
        }

        exit();

    } else {

        // Password incorrect
        $_SESSION['pesan-gagal'] = "Error: Invalid username or password.";
        header("Location: login.php");
        exit();
    }

} else {

    // User not found
    $_SESSION['pesan-gagal'] = "Error: Invalid username or password.";
    header("Location: login.php");
    exit();
}

mysqli_stmt_close($stmt);
mysqli_close($koneksi);
?>