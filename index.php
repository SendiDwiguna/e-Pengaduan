<?php
// Redirect berdasarkan login status (admin only login, siswa public)
session_start();
if (isset($_SESSION['login'])) {
    header("Location: admin/dashboard.php");
    exit;
} else {
    header("Location: siswa/index.php");
    exit;
}
