<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}
require_once '../config/database.php';

$title = "Kelola Kategori - E-Pengaduan";

// Handle CRUD
$pesan = '';
$conn = koneksi();

// Add
if (isset($_POST['tambah'])) {
    $nama_kategori = trim($_POST['nama_kategori']);

    if (!empty($nama_kategori)) {

        // Cek duplikat (FIX)
        $sql = "SELECT id_kategori FROM kategori WHERE nama_kategori = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $nama_kategori);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result->num_rows == 0) {

            // Insert
            $sql = "INSERT INTO kategori (nama_kategori) VALUES (?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "s", $nama_kategori);

            if (mysqli_stmt_execute($stmt)) {
                $pesan = '<div class="alert alert-success">Kategori ditambahkan!</div>';
            } else {
                $pesan = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
            }
        } else {
            $pesan = '<div class="alert alert-warning">Kategori sudah ada!</div>';
        }
    } else {
        $pesan = '<div class="alert alert-danger">Nama kategori tidak boleh kosong!</div>';
    }
}

// Edit
if (isset($_POST['edit'])) {
    $id = (int)$_POST['id_kategori'];
    $nama_kategori = trim($_POST['nama_kategori']);
    if (!empty($nama_kategori)) {
        $sql = "UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $nama_kategori, $id);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = '<div class="alert alert-success">Kategori diupdate!</div>';
        } else {
            $pesan = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
        }
    }
}

// Delete
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $sql = "DELETE FROM kategori WHERE id_kategori = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = '<div class="alert alert-success">Kategori dihapus!</div>';
    }
}

// Get all
$kategoris = [];
$result = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");
while ($row = mysqli_fetch_assoc($result)) {
    $kategoris[] = $row;
}

// Edit form prefill
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit_nama = '';
if ($edit_id) {
    $result = mysqli_query($conn, "SELECT * FROM kategori WHERE id_kategori = $edit_id");
    if ($row = mysqli_fetch_assoc($result)) {
        $edit_nama = $row['nama_kategori'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <?php include '../layout/header.php'; ?>
    <style>
        .table img {
            max-width: 50px;
        }
    </style>
</head>

<body id="page-top">
    <div id="wrapper">
        <?php include '../layout/sidebar.php'; ?>
        <div id="content-wrapper">
            <div id="content">
                <?php include '../layout/topbar.php'; ?>
                <div class="container-fluid">
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Kelola Kategori Aspirasi</h1>
                    </div>
                    <?= $pesan; ?>
                    <div class="row">
                        <div class="col-lg-12 mb-4">
                            <!-- Add/Edit Form -->
                            <div class="card shadow">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h6 class="m-0 font-weight-bold text-primary"><?= $edit_id ? 'Edit' : 'Tambah'; ?> Kategori</h6>
                                    <a href="kategori.php" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="form-group">
                                            <label>Nama Kategori</label>
                                            <input type="hidden" name="id_kategori" value="<?= $edit_id; ?>">
                                            <input type="text" class="form-control" name="nama_kategori" value="<?= htmlspecialchars($edit_nama); ?>" required maxlength="50">
                                        </div>
                                        <button type="submit" name="<?= $edit_id ? 'edit' : 'tambah'; ?>" class="btn btn-primary">
                                            <i class="fas fa-save"></i> <?= $edit_id ? 'Update' : 'Tambah'; ?>
                                        </button>
                                        <a href="kategori.php" class="btn btn-secondary">Batal</a>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Daftar Kategori (<?= count($kategoris); ?>)</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover table-striped" id="dataTable" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Nama Kategori</th>
                                                    <th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $no = 1; 
                                                foreach ($kategoris as $kat): ?>
                                                    <tr>
                                                        <td data-label="No"><?= $no++; ?></td>
                                                        <!--<td data-label="ID"><?= $kat['id_kategori']; ?></td>-->
                                                        <td data-label="Nama Kategori"><?= htmlspecialchars($kat['nama_kategori']); ?></td>
                                                        <td data-label="Aksi">
                                                            <a href="?edit=<?= $kat['id_kategori']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                                                            <a href="?hapus=<?= $kat['id_kategori']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori <?= htmlspecialchars($kat['nama_kategori']); ?>? Aspirasi akan SET NULL.');"><i class="fas fa-trash"></i> Hapus</a>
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
        </div>

    </div>
    

    </div>

    </div>
    <?php include '../layout/footer.php'; ?>
</body>

</html>