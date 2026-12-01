<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "kawal_db";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>