<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}
require_once '../config/database.php';

$title = "Kelola Aspirasi - E-Pengaduan";

// Ambil semua aspirasi
$conn = koneksi();

$where = [];

// Filter tanggal
if (!empty($_GET['tanggal'])) {
    $tanggal = $_GET['tanggal'];
    $where[] = "DATE(a.tanggal_input) = '$tanggal'";
}

// Filter bulan
if (!empty($_GET['bulan'])) {
    $bulan = $_GET['bulan']; // format: YYYY-MM
    $where[] = "DATE_FORMAT(a.tanggal_input, '%Y-%m') = '$bulan'";
}

// Filter NIS
if (!empty($_GET['nis'])) {
    $nis_filter = mysqli_real_escape_string($conn, $_GET['nis']);
    $where[] = "a.nis = '$nis_filter'";
}

// Filter kategori
if (!empty($_GET['id_kategori'])) {
    $where[] = "a.id_kategori = " . (int)$_GET['id_kategori'];
}

// Filter status
if (!empty($_GET['status'])) {
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    $where[] = "a.status = '$status'";
}

// Gabungkan WHERE
$whereSql = '';
if (!empty($where)) {
    $whereSql = "WHERE " . implode(" AND ", $where);
}

// Ambil daftar siswa untuk filter (not used in dropdown now)
$listSiswa = mysqli_query($conn, "SELECT nis, nama FROM siswa ORDER BY nama ASC");

// Ambil daftar kategori
$listKategori = [];
$result = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $listKategori[] = $row;
}

$sql = "SELECT a.*, s.nama, s.nis, k.nama_kategori 
        FROM aspirasi a 
        LEFT JOIN siswa s ON a.nis = s.nis 
        LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
        $whereSql
        ORDER BY a.tanggal_input DESC";

$aspirasi = mysqli_query($conn, $sql);

// Update status
if (isset($_POST['update_status'])) {
    $id_lapor = $_POST['id_lapor'];
    $status = $_POST['status'];
    $feedback = $_POST['feedback'] ?? '';

    $foto_name = null;

    // Cek apakah ada file diupload
    if (!empty($_FILES['foto_update']['name'])) {
        $allowed_ext = ['jpg', 'jpeg', 'png'];
        $file_name = $_FILES['foto_update']['name'];
        $tmp_name = $_FILES['foto_update']['tmp_name'];

        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_ext)) {
            $new_name = time() . '_' . $id_lapor . '.' . $ext;
            $upload_path = '../assets/img/' . $new_name;

            if (move_uploaded_file($tmp_name, $upload_path)) {
                $foto_name = $new_name;
            }
        }
    }

    // Tentukan kolom foto berdasarkan status
    if ($status == 'Diproses') {
        $sql = "UPDATE aspirasi SET status=?, feedback=?, foto_proses=? WHERE id_lapor=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssi", $status, $feedback, $foto_name, $id_lapor);
    } elseif ($status == 'Selesai') {
        $sql = "UPDATE aspirasi SET status=?, feedback=?, foto_selesai=? WHERE id_lapor=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssi", $status, $feedback, $foto_name, $id_lapor);
    } else {
        // Untuk Diterima tanpa foto
        $sql = "UPDATE aspirasi SET status=?, feedback=? WHERE id_lapor=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssi", $status, $feedback, $id_lapor);
    }

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Status berhasil diupdate!'); window.location.href='aspirasi.php';</script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php include '../layout/header.php'; ?>
    <style>
        .btn-status {
            width: auto;
            min-width: 80px;
            max-width: 100px;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .btn-status:hover {
            transform: scale(1.03);
        }

        .filter-row>[class*="col-"] {
            margin-bottom: 12px;
        }

        .filter-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 8px;
            min-height: calc(1.5em + 0.75rem + 2px);
        }

        .filter-actions .btn {
            margin: 0;
        }

        @media (min-width: 768px) {
            .filter-actions {
                justify-content: flex-start;
            }
        }

        #modalDetail img {
            width: 100%;
            max-height: 200px;
            object-fit: contain;
            background: #f8f9fa;
            /* biar ada padding visual */
            border-radius: 8px;
            padding: 4px;
        }

        .btn-status {
            width: 100%;
            max-width: 120px;
            font-size: 12px;
            margin-bottom: 6px;
        }
    </style>
</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <?php include '../layout/sidebar.php'; ?>

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <?php include '../layout/topbar.php'; ?>

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <!-- Page Heading -->
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Kelola Aspirasi</h1>
                    </div>

                    <form method="GET" class="mb-3">
                        <div class="row align-items-end filter-row">
                            <div class="col-12 col-md-2">
                                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= $_GET['tanggal'] ?? '' ?>">
                            </div>

                            <div class="col-12 col-md-2">
                                <input type="month" name="bulan" class="form-control form-control-sm" value="<?= $_GET['bulan'] ?? '' ?>">
                            </div>

                            <div class="col-12 col-md-2">
                                <input type="text" name="nis" class="form-control form-control-sm" placeholder="Filter NIS" value="<?= htmlspecialchars($_GET['nis'] ?? ''); ?>">
                            </div>

                            <div class="col-12 col-md-2">
                                <select name="status" class="form-control form-control-sm">
                                    <option value="">Semua Status</option>
                                    <option value="Menunggu" <?= ($_GET['status'] ?? '') == 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                    <option value="Diterima" <?= ($_GET['status'] ?? '') == 'Diterima' ? 'selected' : '' ?>>Diterima</option>
                                    <option value="Diproses" <?= ($_GET['status'] ?? '') == 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                                    <option value="Selesai" <?= ($_GET['status'] ?? '') == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-2">
                                <select name="id_kategori" class="form-control form-control-sm">
                                    <option value="">Semua Kategori</option>
                                    <?php foreach ($listKategori as $k) : ?>
                                        <option value="<?= $k['id_kategori']; ?>"
                                            <?= (isset($_GET['id_kategori']) && $_GET['id_kategori'] == $k['id_kategori']) ? 'selected' : ''; ?>>
                                            <?= htmlspecialchars($k['nama_kategori']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12 col-md-4">
                                <div class="filter-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                                    <a href="aspirasi.php" class="btn btn-secondary btn-sm">Reset</a>
                                    <a href="export_pdf.php?<?= htmlspecialchars(http_build_query($_GET), ENT_QUOTES, 'UTF-8'); ?>"
                                        class="btn btn-danger btn-sm" target="_blank">
                                        Export PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Content Row -->
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Data Aspirasi</h6>
                                </div>

                                <div class="card-body">

                                    <div class="table-responsive">

                                        <table class="table table-bordered table-hover table-striped" id="dataTable" width="100%" cellspacing="0">
                                            <thead>

                                                <tr>
                                                    <th>No</th>
                                                    <th>Tanggal</th>
                                                    <th>Nama</th>
                                                    <th>Kategori</th>
                                                    <!-- <th>Lokasi</th> -->
                                                    <th>Status</th>
                                                    <th>Update</th>
                                                    <th>Detail Laporan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $no = 1;
                                                foreach ($aspirasi as $row) :
                                                    $foto_url = '';
                                                    if (!empty($row['foto_lapor'])) {
                                                        $server_path = __DIR__ . '/../assets/img/' . $row['foto_lapor'];

                                                        if (file_exists($server_path)) {
                                                            $foto_url = '../assets/img/' . $row['foto_lapor'];
                                                        }
                                                    }
                                                ?>
                                                    <tr>
                                                        <td data-label="No"><?= $no++; ?></td>
                                                        <td data-label="Tanggal"><?= date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?></td>
                                                        <td data-label="Nama"><?= htmlspecialchars($row['nama'] ?? $row['nis']); ?></td>
                                                        <td data-label="Kategori"><?= htmlspecialchars($row['nama_kategori'] ?? '-'); ?></td>
                                                        <td data-label="Status">
                                                            <?php
                                                            $status = strtolower(trim($row['status']));

                                                            if ($status == 'menunggu') : ?>
                                                                <span class="badge badge-warning">Menunggu</span>

                                                            <?php elseif ($status == 'diterima') : ?>
                                                                <span class="badge badge-primary">Diterima</span>

                                                            <?php elseif ($status == 'diproses') : ?>
                                                                <span class="badge badge-info">Diproses</span>

                                                            <?php elseif ($status == 'selesai') : ?>
                                                                <span class="badge badge-success">Selesai</span>

                                                            <?php else : ?>
                                                                <span class="badge badge-secondary">Tidak Diketahui</span>
                                                            <?php endif; ?>
                                                        </td>

                                                        <td data-label="Update">
                                                            <?php
                                                            $currentStatus = strtolower(trim($row['status']));
                                                            ?>

                                                            <div class="d-flex flex-column align-items-center">
                                                                <?php if ($currentStatus == 'menunggu'): ?>
                                                                    <!-- DITERIMA -->
                                                                    <button class="btn btn-primary btn-sm btn-status"
                                                                        data-id="<?= $row['id_lapor']; ?>"
                                                                        data-status="Diterima"
                                                                        data-tanggal="<?= date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?>"
                                                                        data-nama="<?= htmlspecialchars($row['nama'] ?? $row['nis']); ?>"
                                                                        data-kategori="<?= htmlspecialchars($row['nama_kategori'] ?? '-'); ?>"
                                                                        data-lokasi="<?= htmlspecialchars($row['lokasi'] ?? '-'); ?>"
                                                                        data-keterangan="<?= htmlspecialchars($row['keterangan']); ?>"
                                                                        data-foto="<?= htmlspecialchars($foto_url ?? ''); ?>"
                                                                        data-feedback="<?= htmlspecialchars($row['feedback'] ?? ''); ?>"
                                                                        data-toggle="modal"
                                                                        data-target="#modalUpdate">
                                                                        <b>Diterima</b>
                                                                    </button>
                                                                <?php endif; ?>

                                                                <?php if (in_array($currentStatus, ['menunggu', 'diterima'])): ?>
                                                                    <!-- DIPROSES -->
                                                                    <button class="btn btn-info btn-sm btn-status"
                                                                        data-id="<?= $row['id_lapor']; ?>"
                                                                        data-status="Diproses"
                                                                        data-tanggal="<?= date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?>"
                                                                        data-nama="<?= htmlspecialchars($row['nama'] ?? $row['nis']); ?>"
                                                                        data-kategori="<?= htmlspecialchars($row['nama_kategori'] ?? '-'); ?>"
                                                                        data-lokasi="<?= htmlspecialchars($row['lokasi'] ?? '-'); ?>"
                                                                        data-keterangan="<?= htmlspecialchars($row['keterangan']); ?>"
                                                                        data-foto="<?= htmlspecialchars($foto_url ?? ''); ?>"
                                                                        data-feedback="<?= htmlspecialchars($row['feedback'] ?? ''); ?>"
                                                                        data-toggle="modal"
                                                                        data-target="#modalUpdate">
                                                                        <b>Diproses</b>
                                                                    </button>
                                                                <?php endif; ?>

                                                                <?php if (in_array($currentStatus, ['menunggu', 'diterima', 'diproses'])): ?>
                                                                    <!-- SELESAI -->
                                                                    <button class="btn btn-success btn-sm btn-status"
                                                                        data-id="<?= $row['id_lapor']; ?>"
                                                                        data-status="Selesai"
                                                                        data-tanggal="<?= date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?>"
                                                                        data-nama="<?= htmlspecialchars($row['nama'] ?? $row['nis']); ?>"
                                                                        data-kategori="<?= htmlspecialchars($row['nama_kategori'] ?? '-'); ?>"
                                                                        data-lokasi="<?= htmlspecialchars($row['lokasi'] ?? '-'); ?>"
                                                                        data-keterangan="<?= htmlspecialchars($row['keterangan']); ?>"
                                                                        data-foto="<?= htmlspecialchars($foto_url ?? ''); ?>"
                                                                        data-feedback="<?= htmlspecialchars($row['feedback'] ?? ''); ?>"
                                                                        data-toggle="modal"
                                                                        data-target="#modalUpdate">
                                                                        <b>Selesai</b>
                                                                    </button>
                                                                <?php endif; ?>

                                                                <?php if ($currentStatus == 'selesai'): ?>
                                                                    <p class="text-success mb-0">Laporan Selesai</p>
                                                                <?php endif; ?>

                                                            </div>
                                                        </td>
                                                        <td data-label="Detail Laporan" class="text-center">
                                                            <button class="btn btn-secondary btn-sm btn-detail"
                                                                data-tanggal="<?= date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?>"
                                                                data-nama="<?= htmlspecialchars($row['nama'] ?? $row['nis']); ?>"
                                                                data-kategori="<?= htmlspecialchars($row['nama_kategori'] ?? '-'); ?>"
                                                                data-lokasi="<?= htmlspecialchars($row['lokasi'] ?? '-'); ?>"
                                                                data-keterangan="<?= htmlspecialchars($row['keterangan']); ?>"
                                                                data-foto_lapor="<?= htmlspecialchars($foto_url ?? ''); ?>"
                                                                data-foto_proses="<?= htmlspecialchars($row['foto_proses'] ?? ''); ?>"
                                                                data-foto_selesai="<?= htmlspecialchars($row['foto_selesai'] ?? ''); ?>"
                                                                data-feedback="<?= htmlspecialchars($row['feedback'] ?? ''); ?>"
                                                                data-toggle="modal"
                                                                data-target="#modalDetail">
                                                                Detail
                                                            </button>
                                                        </td>


                                                    </tr>
                                                <?php endforeach; ?>
                                                <!-- Modal Update Status -->
                                                <div class="modal fade" id="modalUpdate" tabindex="-1">
                                                    <div class="modal-dialog modal-sm">
                                                        <div class="modal-content">
                                                            <form method="post" enctype="multipart/form-data">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title"><b>Update Status</b></h5>
                                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                </div>

                                                                <div class="modal-body">
                                                                    <input type="hidden" name="id_lapor" id="modal_id">
                                                                    <input type="hidden" name="status" id="modal_status">

                                                                    <div class="form-group">
                                                                        <label><b>Tanggal</b></label>
                                                                        <p id="modal_tanggal"></p>
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <label><b>Nama</b></label>
                                                                        <p id="modal_nama"></p>
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <label><b>Kategori</b></label>
                                                                        <p id="modal_kategori"></p>
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <label><b>Lokasi</b></label>
                                                                        <p id="modal_lokasi"></p>
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <label><b>Foto</b></label><br>
                                                                        <img id="modal_foto" class="img-thumbnail" style="max-width:100%; max-height:200px;">
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <label><b>Keterangan</b></label>
                                                                        <p id="modal_keterangan"></p>
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <label><b>Status</b></label>
                                                                        <input type="text" id="status_text" class="form-control" readonly>
                                                                    </div>

                                                                    <!-- ✅ PINDAHKAN KE SINI -->
                                                                    <div class="form-group" id="upload_foto_group">
                                                                        <label><b>Upload Foto</b></label>
                                                                        <div class="custom-file">
                                                                            <input type="file" name="foto_update" class="custom-file-input" id="foto_update">
                                                                            <label class="custom-file-label" for="foto_update">Pilih foto...</label>
                                                                        </div>
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <label><b>Feedback</b></label>
                                                                        <textarea name="feedback" id="modal_feedback" class="form-control" rows="3"></textarea>
                                                                    </div>
                                                                </div>

                                                                <div class="modal-footer">
                                                                    <button type="submit" name="update_status" class="btn btn-primary">
                                                                        Simpan
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </tbody>
                                            <!-- Modal Detail -->
                                            <div class="modal fade" id="modalDetail" tabindex="-1">
                                                <div class="modal-dialog modal-sm">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"><b>Detail Laporan</b></h5>
                                                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                        </div>

                                                        <div class="modal-body">

                                                            <p><b>Tanggal:</b> <span id="d_tanggal"></span></p>
                                                            <p><b>Nama:</b> <span id="d_nama"></span></p>
                                                            <p><b>Kategori:</b> <span id="d_kategori"></span></p>
                                                            <p><b>Lokasi:</b> <span id="d_lokasi"></span></p>

                                                            <hr>

                                                            <p><b>Keterangan:</b></p>
                                                            <p id="d_keterangan"></p>

                                                            <hr>

                                                            <hr>

                                                            <!-- FOTO -->
                                                            <div class="row text-center">

                                                                <!-- FOTO LAPOR -->
                                                                <div class="col-md-12 mb-3">
                                                                    <label><strong>Foto Laporan</strong></label><br>
                                                                    <img id="d_foto_lapor" class="img-fluid img-thumbnail" style="max-height:200px;">
                                                                </div>

                                                                <!-- FOTO PROSES & SELESAI SEJAJAR -->
                                                                <div class="col-md-6 mb-3">
                                                                    <label><strong>Foto Proses</strong></label><br>
                                                                    <img id="d_foto_proses" class="img-fluid img-thumbnail" style="max-height:200px;">
                                                                </div>

                                                                <div class="col-md-6 mb-3">
                                                                    <label><strong>Foto Selesai</strong></label><br>
                                                                    <img id="d_foto_selesai" class="img-fluid img-thumbnail" style="max-height:200px;">
                                                                </div>

                                                            </div>

                                                            <p><b>Feedback:</b></p>
                                                            <p id="d_feedback"></p>

                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <!-- /.container-fluid -->

                        </div>
                        <!-- End of Main Content -->

                        <!-- Footer -->
                        
                        <!-- End of Footer -->

                    </div>
                    <!-- End of Content Wrapper -->

                </div>
                <!-- End of Page Wrapper -->

                <!-- Scroll to Top Button-->
                <a class="scroll-to-top rounded" href="#page-top">
                    <i class="fas fa-angle-up"></i>
                </a>

                <?php include '../layout/footer.php'; ?>

                <script>
                    document.getElementById('upload_foto_group').style.display = 'none';

                    document.querySelectorAll('.btn-status').forEach(button => {
                        button.addEventListener('click', function() {
                            const data = this.dataset;

                            document.getElementById('modal_id').value = data.id;
                            document.getElementById('modal_status').value = data.status;
                            document.getElementById('status_text').value = data.status;

                            document.getElementById('modal_tanggal').innerText = data.tanggal;
                            document.getElementById('modal_nama').innerText = data.nama;
                            document.getElementById('modal_kategori').innerText = data.kategori;
                            document.getElementById('modal_lokasi').innerText = data.lokasi;
                            document.getElementById('modal_keterangan').innerText = data.keterangan;
                            document.getElementById('modal_feedback').value = data.feedback || '';

                            const img = document.getElementById('modal_foto');
                            const uploadGroup = document.getElementById('upload_foto_group');

                            // reset file input
                            document.querySelector('input[name="foto_update"]').value = '';

                            if (data.foto && data.foto !== '') {
                                img.src = data.foto;
                                img.style.display = 'block';
                            } else {
                                img.style.display = 'none';
                            }

                            // LOGIC UTAMA
                            if (data.status === 'Diproses' || data.status === 'Selesai') {
                                uploadGroup.style.display = 'block';
                            } else {
                                uploadGroup.style.display = 'none';
                            }
                        });
                    });

                    document.querySelectorAll('.btn-detail').forEach(btn => {
                        btn.addEventListener('click', function() {
                            const data = this.dataset;

                            document.getElementById('d_tanggal').innerText = data.tanggal;
                            document.getElementById('d_nama').innerText = data.nama;
                            document.getElementById('d_kategori').innerText = data.kategori;
                            document.getElementById('d_lokasi').innerText = data.lokasi;
                            document.getElementById('d_keterangan').innerText = data.keterangan;
                            document.getElementById('d_feedback').innerText = data.feedback || '-';

                            // FOTO LAPOR
                            const fotoLapor = document.getElementById('d_foto_lapor');
                            if (data.foto_lapor) {
                                fotoLapor.src = data.foto_lapor;
                                fotoLapor.style.display = 'block';
                            } else {
                                fotoLapor.style.display = 'none';
                            }

                            // FOTO PROSES
                            const fotoProses = document.getElementById('d_foto_proses');
                            if (data.foto_proses) {
                                fotoProses.src = '../assets/img/' + data.foto_proses;
                                fotoProses.style.display = 'block';
                            } else {
                                fotoProses.style.display = 'none';
                            }

                            // FOTO SELESAI
                            const fotoSelesai = document.getElementById('d_foto_selesai');
                            if (data.foto_selesai) {
                                fotoSelesai.src = '../assets/img/' + data.foto_selesai;
                                fotoSelesai.style.display = 'block';
                            } else {
                                fotoSelesai.style.display = 'none';
                            }
                        });
                    });

                    $(document).ready(function() {
                        var table = $('#dataTable').DataTable();
                    });
                    document.querySelector('input[name="foto_update"]').addEventListener('change', function(e) {
                        let fileName = e.target.files[0]?.name || "Pilih file...";
                        e.target.nextElementSibling.innerText = fileName;
                    });
                    document.getElementById('upload_foto_group').style.display = 'none';
                    document.querySelector('#modalUpdate form').addEventListener('submit', function(e) {
                        const status = document.getElementById('modal_status').value;
                        const fileInput = document.querySelector('input[name="foto_update"]');

                        if ((status === 'Diproses' || status === 'Selesai') && fileInput.files.length === 0) {
                            alert('Foto wajib diupload untuk status ini!');
                            e.preventDefault();
                        }
                    });
                </script>
</body>

</html>