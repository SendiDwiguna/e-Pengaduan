<?php
/**
 * Konfigurasi Database
 * Menggunakan mysqli procedural
 */

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_pengaduan";

// Fungsi untuk koneksi database
function koneksi() {
    global $host, $user, $pass, $db;
    $conn = mysqli_connect($host, $user, $pass, $db);
    
    if (!$conn) {
        die("Koneksi gagal: " . mysqli_connect_error());
    }
    
    return $conn;
}

// Fungsi untuk menjalankan query (Read)
function query($sql) {
    $conn = koneksi();
    $result = mysqli_query($conn, $sql);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}
?>
