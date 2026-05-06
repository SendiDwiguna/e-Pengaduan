<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}

require_once '../config/database.php';

$title = "Tambah Siswa - E-Pengaduan";
$pesan = '';
$conn = koneksi();
$is_edit = false;

$nis = '';
$nama = '';
$kelas = '';

if (isset($_GET['edit'])) {
    $nis_edit = trim($_GET['edit']);

    if ($nis_edit !== '' && ctype_digit($nis_edit)) {
        $sql = "SELECT nis, nama, kelas FROM siswa WHERE nis = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $nis_edit);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $is_edit = true;
            $nis = $row['nis'];
            $nama = $row['nama'];
            $kelas = $row['kelas'];
        } else {
            $pesan = '<div class="alert alert-danger">Data siswa tidak ditemukan!</div>';
        }
    } else {
        $pesan = '<div class="alert alert-danger">NIS tidak valid!</div>';
    }
}

if (isset($_POST['tambah'])) {
    $nis = trim($_POST['nis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');

    if ($nis === '' || $nama === '' || $kelas === '') {
        $pesan = '<div class="alert alert-danger">Semua field wajib diisi!</div>';
    } elseif (!ctype_digit($nis)) {
        $pesan = '<div class="alert alert-danger">NIS harus berupa angka!</div>';
    } else {
        $sql = "SELECT nis FROM siswa WHERE nis = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $nis);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result->num_rows > 0) {
            $pesan = '<div class="alert alert-warning">NIS sudah terdaftar!</div>';
        } else {
            $sql = "INSERT INTO siswa (nis, nama, kelas) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sss", $nis, $nama, $kelas);

            if (mysqli_stmt_execute($stmt)) {
                $pesan = '<div class="alert alert-success">Data siswa berhasil ditambahkan!</div>';
                $nis = '';
                $nama = '';
                $kelas = '';
            } else {
                $pesan = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
            }
        }
    }
}

if (isset($_POST['update'])) {
    $nis = trim($_POST['nis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $is_edit = true;

    if ($nis === '' || $nama === '' || $kelas === '') {
        $pesan = '<div class="alert alert-danger">Semua field wajib diisi!</div>';
    } elseif (!ctype_digit($nis)) {
        $pesan = '<div class="alert alert-danger">NIS harus berupa angka!</div>';
    } else {
        $sql = "UPDATE siswa SET nama = ?, kelas = ? WHERE nis = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sss", $nama, $kelas, $nis);

        if (mysqli_stmt_execute($stmt)) {
            $pesan = '<div class="alert alert-success">Data siswa berhasil diperbarui!</div>';
            $is_edit = false;
            $nis = '';
            $nama = '';
            $kelas = '';
        } else {
            $pesan = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
        }
    }
}

if (isset($_GET['hapus'])) {
    $nis_hapus = trim($_GET['hapus']);

    if ($nis_hapus !== '' && ctype_digit($nis_hapus)) {
        $sql = "DELETE FROM siswa WHERE nis = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $nis_hapus);

        if (mysqli_stmt_execute($stmt)) {
            $pesan = '<div class="alert alert-success">Data siswa berhasil dihapus!</div>';
        } else {
            $pesan = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
        }
    } else {
        $pesan = '<div class="alert alert-danger">NIS tidak valid!</div>';
    }
}

$siswas = [];
$sql = "SELECT nis, nama, kelas FROM siswa ORDER BY nis ASC";
$result = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($result)) {
    $siswas[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <?php include '../layout/header.php'; ?>
</head>
<body id="page-top">
    <div id="wrapper">
        <?php include '../layout/sidebar.php'; ?>

        <div id="content-wrapper">
            <div id="content">
                <?php include '../layout/topbar.php'; ?>

                <div class="container-fluid">
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Tambah Data Siswa</h1>
                    </div>

                    <?= $pesan; ?>

                    <div class="row">
                        <div class="col-lg-12 mb-4">
                            <div class="card shadow">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Form Tambah Siswa</h6>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="form-row">
                                            <div class="form-group col-md-4">
                                                <label for="nis">NIS</label>
                                                <input type="number" class="form-control" id="nis" name="nis" value="<?= htmlspecialchars($nis); ?>" <?= $is_edit ? 'readonly' : ''; ?> required>
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label for="nama">Nama</label>
                                                <input type="text" class="form-control" id="nama" name="nama" value="<?= htmlspecialchars($nama); ?>" maxlength="50" required>
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label for="kelas">Kelas</label>
                                                <input type="text" class="form-control" id="kelas" name="kelas" value="<?= htmlspecialchars($kelas); ?>" maxlength="100" required>
                                            </div>
                                        </div>

                                        <button type="submit" name="<?= $is_edit ? 'update' : 'tambah'; ?>" class="btn btn-primary">
                                            <i class="fas fa-save"></i> <?= $is_edit ? 'Update' : 'Tambah'; ?>
                                        </button>
                                        <?php if ($is_edit): ?>
                                        <a href="tambah_siswa.php" class="btn btn-warning">Batal Edit</a>
                                        <?php endif; ?>
                                        <button type="reset" class="btn btn-secondary">Reset</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-12">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Daftar Siswa (<?= count($siswas); ?>)</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover table-striped" id="dataTable" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>NIS</th>
                                                    <th>Nama</th>
                                                    <th>Kelas</th>
                                                    <th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                 <?php foreach ($siswas as $siswa): ?>
                                                 <tr>
                                                     <td data-label="NIS"><?= htmlspecialchars($siswa['nis']); ?></td>
                                                     <td data-label="Nama"><?= htmlspecialchars($siswa['nama']); ?></td>
                                                     <td data-label="Kelas"><?= htmlspecialchars($siswa['kelas']); ?></td>
                                                     <td data-label="Aksi">
                                                         <a href="?edit=<?= urlencode($siswa['nis']); ?>" class="btn btn-sm btn-warning">
                                                             <i class="fas fa-edit"></i> Edit
                                                         </a>
                                                         <a href="?hapus=<?= urlencode($siswa['nis']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus data siswa <?= htmlspecialchars($siswa['nama'], ENT_QUOTES); ?>?');">
                                                             <i class="fas fa-trash"></i> Hapus
                                                         </a>
                                                     </td>
                                                 </tr>
                                                 <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <footer class="sticky-footer">
                <div class="container">
                    <span>Copyright © E-Pengaduan <?= date('Y'); ?></span>
                </div>
            </footer>
        </div>
    </div>

    <?php include '../layout/footer.php'; ?>
</body>
</html>
