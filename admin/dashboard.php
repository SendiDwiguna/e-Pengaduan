<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: ../login.php");
    exit;
}
require_once '../config/database.php';



// Hitung statistik
$conn = koneksi();

$q1 = mysqli_query($conn, "SELECT COUNT(*) as jml FROM aspirasi");
$total = mysqli_fetch_assoc($q1)['jml'];

$q2 = mysqli_query($conn, "SELECT COUNT(*) as jml FROM aspirasi WHERE status='menunggu'");
$menunggu = mysqli_fetch_assoc($q2)['jml'];

$q3 = mysqli_query($conn, "SELECT COUNT(*) as jml FROM aspirasi WHERE status='diproses'");
$proses = mysqli_fetch_assoc($q3)['jml'];

$q4 = mysqli_query($conn, "SELECT COUNT(*) as jml FROM aspirasi WHERE status='selesai'");
$selesai = mysqli_fetch_assoc($q4)['jml'];

$title = "Dashboard Admin - E-Pengaduan";

// Ambil 10 aspirasi terbaru
$conn = koneksi();
$sql = "SELECT a.*, s.nama, k.nama_kategori 
        FROM aspirasi a
        LEFT JOIN siswa s ON a.nis = s.nis
        LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
        ORDER BY a.tanggal_input DESC
        LIMIT 10";

$aspirasi_terbaru = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php include '../layout/header.php'; ?>

    <style>
        .dashboard-table-container {
            padding-right: 10px;
            width: calc(100% - 10px);
        }

        .container-fluid {
            padding-left: 20px !important;
            padding-right: 20px !important;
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
                <div class="container-fluid" style="padding-left: 20px; padding-right: 20px;">

                    <!-- Page Heading -->
                    <div class="d-sm-flex align-items-center justify-content-between mb-4" style="margin-left: 10px;">
                        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
                        <!-- <a href="#" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm"><i class="fas fa-download fa-sm text-white-50"></i> Generate Report</a> -->
                    </div>

                    <!-- Content Row -->
                    <div class="row mx-0">

                        <!-- Total Pengaduan -->
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Pengaduan</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-envelope fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Menunggu -->
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Menunggu</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $menunggu; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Diproses -->
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Diproses</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $proses; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-spinner fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Selesai -->
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Selesai</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $selesai; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                     <!-- Content Row -->
                     <div class="row">

                         <div class="col-lg-12 px-0 dashboard-table-container">

                             <div class="card shadow mb-4 border-0">

                                 <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                     <h6 class="m-0 font-weight-bold text-primary">10 Pengaduan Terbaru</h6>
                                     <a href="aspirasi.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                                 </div>

                                 <div class="card-body">
                                     <div class="table-responsive">
                                         <table class="table table-bordered table-hover table-striped">

                                             <thead class="thead-light">
                                                 <tr>
                                                     <th>Tanggal</th>
                                                     <th>Nama</th>
                                                     <th>Kategori</th>
                                                     <th>Lokasi</th>
                                                     <th>Keterangan</th>
                                                 </tr>
                                             </thead>
                                             <tbody>
                                                  <?php while ($row = mysqli_fetch_assoc($aspirasi_terbaru)): ?>
                                                      <tr>
                                                          <td data-label="Tanggal"><?= date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?></td>
                                                          <td data-label="Nama"><?= htmlspecialchars($row['nama'] ?? $row['nis']); ?></td>
                                                          <td data-label="Kategori"><?= htmlspecialchars($row['nama_kategori'] ?? '-'); ?></td>

                                                          <td data-label="Lokasi">
                                                              <?= htmlspecialchars($row['lokasi'] ?? '-'); ?>
                                                          </td>

                                                          <td data-label="Keterangan" class="text-truncate" style="max-width: 200px;"><?= htmlspecialchars($row['keterangan']); ?></td>
                                                      </tr>
                                                  <?php endwhile; ?>
                                             </tbody>
                                         </table>
                                     </div>
                                 </div>

                             </div>
                         </div>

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


</body>

</html>