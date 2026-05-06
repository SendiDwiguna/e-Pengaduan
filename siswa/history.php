<?php
require_once '../config/database.php';

$title = "Riwayat Aspirasi - E-Pengaduan (Public - Masukkan NIS)";

$nis = trim($_POST['nis'] ?? $_GET['nis'] ?? '');
$pesan = '';
$aspirasi = [];
$kategori_list = [];

$limit = 10; // jumlah data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);
$offset = ($page - 1) * $limit;

// Ambil riwayat if NIS provided
if (!empty($nis) && strlen($nis) >= 5) {
    $conn = koneksi();
    $sql = "SELECT a.*, k.nama_kategori FROM aspirasi a LEFT JOIN kategori k ON a.id_kategori = k.id_kategori WHERE a.nis = ? ORDER BY a.tanggal_input DESC LIMIT ?, ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sii", $nis, $offset, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $aspirasi[] = $row;
    }
    mysqli_stmt_close($stmt);
} else {
    $pesan = '<div class="alert alert-warning">Masukkan NIS untuk melihat riwayat aspirasi.</div>';
}
$total_data = 0;

if (!empty($nis) && strlen($nis) >= 5) {
    $conn = koneksi();

    // Hitung total data
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM aspirasi WHERE nis = ?");
    mysqli_stmt_bind_param($stmt, "s", $nis);
    mysqli_stmt_execute($stmt);
    $result_total = mysqli_stmt_get_result($stmt);
    $total_row = mysqli_fetch_assoc($result_total);
    $total_data = $total_row['total'];
    mysqli_stmt_close($stmt);
}

$conn = koneksi();
$kategori_query = mysqli_prepare($conn, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
mysqli_stmt_execute($kategori_query);
$kategori_result = mysqli_stmt_get_result($kategori_query);

while ($kategori = mysqli_fetch_assoc($kategori_result)) {
    $kategori_list[] = $kategori;
}

mysqli_stmt_close($kategori_query);

if (isset($_POST['hapus_aspirasi'])) {
    $id = (int) $_POST['id_lapor'];
    $conn = koneksi();

    $stmt = mysqli_prepare($conn, "SELECT status, foto_lapor FROM aspirasi WHERE id_lapor = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($data && strtolower(trim($data['status'])) == 'menunggu') {
        $foto_lapor = $data['foto_lapor'];
        $upload_dir = '../assets/img/';

        $stmt = mysqli_prepare($conn, "DELETE FROM aspirasi WHERE id_lapor = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            if (!empty($foto_lapor) && file_exists($upload_dir . $foto_lapor)) {
                unlink($upload_dir . $foto_lapor);
            }

            mysqli_stmt_close($stmt);
            echo "<script>alert('Laporan berhasil dihapus'); window.location.href='?nis=" . urlencode($nis) . "';</script>";
            exit;
        }

        mysqli_stmt_close($stmt);
        echo "<script>alert('Laporan gagal dihapus'); window.location.href='?nis=" . urlencode($nis) . "';</script>";
        exit;
    }

    echo "<script>alert('Laporan tidak bisa dihapus karena sudah diproses'); window.location.href='?nis=" . urlencode($nis) . "';</script>";
    exit;
}

if (isset($_POST['update_aspirasi'])) {
    $id = (int) ($_POST['id_lapor'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $lokasi = trim($_POST['lokasi'] ?? '');

    $conn = koneksi();

    // cek status dulu
    $stmt = mysqli_prepare($conn, "SELECT status, foto_lapor FROM aspirasi WHERE id_lapor = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($data && strtolower(trim($data['status'])) == 'menunggu') {

        // Handle file upload
        $foto_lapor = $data['foto_lapor']; // default: keep old photo
        $upload_dir = '../assets/img/';

        if (isset($_FILES['foto_lapor']) && $_FILES['foto_lapor']['error'] == UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['foto_lapor']['tmp_name'];
            $file_size = $_FILES['foto_lapor']['size'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $file_type = finfo_file($finfo, $file_tmp);
            finfo_close($finfo);
            $file_ext = strtolower(pathinfo($_FILES['foto_lapor']['name'], PATHINFO_EXTENSION));

            $allowed_types = ['image/jpeg', 'image/png'];

            if (!in_array($file_type, $allowed_types)) {
                echo "<script>alert('Hanya file JPG, PNG yang diizinkan berdasarkan MIME type'); window.location.href='?nis=" . htmlspecialchars($nis) . "';</script>";
                exit;
            }

            if (!in_array($file_ext, ['jpg', 'jpeg', 'png'])) {
                echo "<script>alert('Ekstensi file harus JPG, JPEG, atau PNG'); window.location.href='?nis=" . htmlspecialchars($nis) . "';</script>";
                exit;
            }

            if ($file_size > 2 * 1024 * 1024) {
                echo "<script>alert('Ukuran file maksimal 2MB'); window.location.href='?nis=" . htmlspecialchars($nis) . "';</script>";
                exit;
            }

            // FORMAT NAMA SAMA SEPERTI INDEX
            $clean_nis = preg_replace('/[^a-zA-Z0-9]/', '', $nis);
            $new_file_name = date('YmdHis') . '_' . $clean_nis . '.' . $file_ext;

            $target_path = $upload_dir . $new_file_name;

            // Hapus foto lama
            if (!empty($data['foto_lapor']) && file_exists($upload_dir . $data['foto_lapor'])) {
                unlink($upload_dir . $data['foto_lapor']);
            }

            // Upload file baru
            if (move_uploaded_file($file_tmp, $target_path)) {
                $foto_lapor = $new_file_name;
            } else {
                echo "<script>alert('Gagal upload file'); window.location.href='?nis=" . htmlspecialchars($nis) . "';</script>";
                exit;
            }
        }

        // Update data
        $stmt = mysqli_prepare($conn, "UPDATE aspirasi SET keterangan = ?, id_kategori = ?, lokasi = ?, foto_lapor = ? WHERE id_lapor = ?");
        mysqli_stmt_bind_param($stmt, "sissi", $keterangan, $id_kategori, $lokasi, $foto_lapor, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        echo "<script>alert('Data berhasil diupdate'); window.location.href='?nis=" . urlencode($nis) . "';</script>";
        exit;
    } else {
        echo "<script>alert('Data tidak bisa diedit karena sudah diproses'); window.location.href='?nis=" . urlencode($nis) . "';</script>";
        exit;
    }
}


?>
<!DOCTYPE html>
<html lang="id">

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <?php include '../layout/header.php'; ?>
    <style>
        #d_keterangan,
        #d_feedback {
            min-height: 60px;
        }

        .modal {
            overflow-y: auto !important;
        }
    </style>
</head>

<body id="page-top">

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Riwayat Aspirasi (Masukkan NIS)</h6>
                    </div>
                    <div class="card-body">
                        <?= $pesan; ?>
                        <form method="GET" class="mb-4">
                            <div class="input-group">
                                <input type="text" class="form-control" name="nis" placeholder="Masukkan NIS Anda" value="<?= htmlspecialchars($nis); ?>" required>
                                <div class="input-group-append">
                                    <button class="btn btn-primary" type="submit">Cari Riwayat</button>
                                </div>
                            </div>
                        </form>

                        <?php if (!empty($aspirasi)) : ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-striped">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Tanggal</th>
                                            <th>Kategori</th>
                                            <th>Status</th>
                                            <th>Lokasi</th>
                                            <th>Detail & Feedback</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no = $offset + 1;
                                        foreach ($aspirasi as $row) :
                                        ?>
                                            <?php
                                            $foto_path = '';

                                            if (!empty($row['foto_lapor'])) {
                                                $test_path = '../assets/img/' . $row['foto_lapor'];

                                                if (file_exists($test_path)) {
                                                    $foto_path = $test_path;
                                                }
                                            }
                                            ?>
                                            <tr>
                                                <td data-label="No"><?= $no++; ?></td>
                                                <td data-label="Tanggal"><?= date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?></td>
                                                <td data-label="Kategori"><?= htmlspecialchars($row['nama_kategori'] ?? 'Tidak diketahui'); ?></td>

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
                                                        <span class="badge badge-secondary">Diterima</span>
                                                    <?php endif; ?>
                                                </td>

                                                <td data-label="Lokasi" class="text-truncate" style="max-width: 150px;"><?= htmlspecialchars($row['lokasi'] ?? '-'); ?></td>

                                                <td data-label="Aksi" class="text-center">
                                                    <button class="btn btn-primary btn-sm btn-detail"
                                                        data-id="<?= $row['id_lapor']; ?>"
                                                        data-id_kategori="<?= $row['id_kategori']; ?>"
                                                        data-tanggal="<?= date('d/m/Y H:i', strtotime($row['tanggal_input'])); ?>"
                                                        data-nis="<?= htmlspecialchars($row['nis']); ?>"
                                                        data-kategori="<?= htmlspecialchars($row['nama_kategori'] ?? '-'); ?>"
                                                        data-status="<?= htmlspecialchars($row['status']); ?>"
                                                        data-lokasi="<?= htmlspecialchars($row['lokasi'] ?? '-'); ?>"
                                                        data-keterangan="<?= htmlspecialchars($row['keterangan']); ?>"
                                                        data-feedback="<?= htmlspecialchars($row['feedback'] ?? '-'); ?>"
                                                        data-foto_lapor="<?= htmlspecialchars($row['foto_lapor']); ?>"
                                                        data-foto_proses="<?= htmlspecialchars($row['foto_proses']); ?>"
                                                        data-foto_selesai="<?= htmlspecialchars($row['foto_selesai']); ?>"
                                                        data-toggle="modal"
                                                        data-target="#modalDetail">
                                                        Detail Feedback
                                                    </button>
                                                </td>

                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                                <?php
                                $total_page = ceil($total_data / $limit);

                                if ($total_page > 1) :
                                ?>
                                    <nav>
                                        <ul class="pagination justify-content-center">

                                            <!-- Previous -->
                                            <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="?nis=<?= $nis; ?>&page=<?= $page - 1; ?>">Previous</a>
                                            </li>

                                            <!-- Nomor halaman -->
                                            <?php for ($i = 1; $i <= $total_page; $i++) : ?>
                                                <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?nis=<?= $nis; ?>&page=<?= $i; ?>">
                                                        <?= $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>

                                            <!-- Next -->
                                            <li class="page-item <?= ($page >= $total_page) ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="?nis=<?= $nis; ?>&page=<?= $page + 1; ?>">Next</a>
                                            </li>

                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            </div>
                    </div>

                    <div class="modal fade" id="modalDetail" tabindex="-1" aria-labelledby="modalDetailLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">

                                <div class="modal-header">
                                    <h5 class="modal-title" id="modalDetailLabel">Detail Aspirasi</h5>
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                </div>

                                <div class="modal-body">

                                    <!-- INFORMASI -->
                                    <div class="mb-3">
                                        <p><strong>Tanggal:</strong> <span id="d_tanggal"></span></p>
                                        <p><strong>NIS:</strong> <span id="d_nis"></span></p>
                                        <p><strong>Kategori:</strong> <span id="d_kategori"></span></p>
                                        <p><strong>Lokasi:</strong> <span id="d_lokasi"></span></p>
                                        <p><strong>Status:</strong> <span id="d_status"></span></p>
                                    </div>

                                    <!-- KETERANGAN -->
                                    <div class="mb-3">
                                        <label><strong>Keterangan:</strong></label>
                                        <div id="d_keterangan" class="border rounded p-2 bg-light"></div>
                                    </div>

                                    <!-- FEEDBACK -->
                                    <div class="mb-3">
                                        <label><strong>Feedback Admin:</strong></label>
                                        <div id="d_feedback" class="border rounded p-2 bg-light"></div>
                                    </div>

                                    <hr>

                                    <!-- FOTO -->
                                    <div class="row text-center">

                                        <div class="col-md-4 mb-3">
                                            <label><strong>Foto Lapor</strong></label><br>
                                            <img id="d_foto_lapor" class="img-fluid img-thumbnail" style="max-height:200px;">
                                        </div>

                                        <div class="col-md-4 mb-3">
                                            <label><strong>Foto Proses</strong></label><br>
                                            <img id="d_foto_proses" class="img-fluid img-thumbnail" style="max-height:200px;">
                                        </div>

                                        <div class="col-md-4 mb-3">
                                            <label><strong>Foto Selesai</strong></label><br>
                                            <img id="d_foto_selesai" class="img-fluid img-thumbnail" style="max-height:200px;">
                                        </div>

                                    </div>

                                </div>

                                <div class="modal-footer justify-content-between">
                                    <div>
                                        <button type="button" id="btnOpenEdit" class="btn btn-warning" style="display:none;">Edit Laporan</button>
                                    </div>
                                    <form method="post" id="formHapusDetail" class="mb-0" style="display:none;" onsubmit="return confirm('Yakin ingin menghapus laporan ini?');">
                                        <input type="hidden" name="id_lapor" id="hapus_id_lapor">
                                        <input type="hidden" name="nis" value="<?= htmlspecialchars($nis); ?>">
                                        <button type="submit" name="hapus_aspirasi" id="btnHapusDetail" class="btn btn-danger">Hapus Laporan</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true" data-backdrop="false">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <form method="post" enctype="multipart/form-data" id="formModalEdit">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="modalEditLabel">Edit Aspirasi</h5>
                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                    </div>

                                    <div class="modal-body">
                                        <input type="hidden" name="id_lapor" id="edit_id">
                                        <input type="hidden" name="nis" value="<?= htmlspecialchars($nis); ?>">

                                        <!-- KATEGORI -->
                                        <div class="form-group">
                                            <label>Kategori</label>
                                            <select name="id_kategori" id="edit_kategori" class="form-control" required>
                                                <?php foreach ($kategori_list as $k) : ?>
                                                    <option value="<?= $k['id_kategori']; ?>"><?= htmlspecialchars($k['nama_kategori']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label>Lokasi</label>
                                            <input type="text" name="lokasi" id="edit_lokasi" class="form-control" required>
                                        </div>

                                        <!-- KETERANGAN -->
                                        <div class="form-group">
                                            <label>Keterangan</label>
                                            <textarea name="keterangan" id="edit_keterangan" class="form-control" rows="4" required></textarea>
                                        </div>

                                        <div class="form-group">
                                            <label>Foto Lapor (Opsional)</label>
                                            <input type="file" name="foto_lapor" id="edit_foto_lapor" class="form-control-file" accept=".jpg,.jpeg,.png">
                                            <small class="form-text text-muted">Format: JPG, JPEG, PNG. Maksimal 2MB. Kosongkan jika tidak ingin mengganti foto.</small>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label><strong>Foto Lama</strong></label>
                                                <div id="edit_preview_lama" class="border rounded p-2 bg-light text-center text-muted">Belum ada foto</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label><strong>Preview Foto Baru</strong></label>
                                                <div id="edit_preview_baru" class="border rounded p-2 bg-light text-center text-muted">Belum ada file dipilih</div>
                                            </div>
                                        </div>

                                    </div>

                                    <div class="modal-footer">
                                        <button type="submit" name="update_aspirasi" class="btn btn-primary">
                                            Simpan Perubahan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <p class="text-muted mt-3"><small>Total: <?= count($aspirasi); ?> aspirasi untuk NIS <?= htmlspecialchars($nis); ?></small></p>

        <hr>
        <div class="text-center">
            <a href="index.php" class="btn btn-outline-primary">← Kirim Aspirasi Baru</a>
            <!-- <a href="../index.php" class="btn btn-outline-secondary">Admin Login</a> -->
        </div>
        </div>
    </div>
    </div>


    <!-- Footer -->
    <footer class="sticky-footer bg-white">
        <div class="container my-auto">
            <div class="copyright text-center my-auto">
                <span>Copyright &copy; E-Pengaduan <?= date('Y'); ?></span>
            </div>
    </footer>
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
        // Store current data for transfer between modals
        let currentData = null;

        // Event listener untuk tombol Detail
        document.querySelectorAll('.btn-detail').forEach(btn => {
            btn.addEventListener('click', function() {
                const data = this.dataset;
                currentData = data;

                // Isi data ke modal detail
                document.getElementById('d_tanggal').innerText = data.tanggal;
                document.getElementById('d_nis').innerText = data.nis;
                document.getElementById('d_kategori').innerText = data.kategori;
                document.getElementById('d_lokasi').innerText = data.lokasi;
                document.getElementById('d_status').innerText = data.status;
                document.getElementById('d_keterangan').innerText = data.keterangan;

                // Feedback (tampilkan 'Belum ada feedback' jika status menunggu)
                if (data.status.toLowerCase() === 'menunggu') {
                    document.getElementById('d_feedback').innerText = 'Belum ada feedback';
                } else {
                    document.getElementById('d_feedback').innerText = data.feedback;
                }

                // Tampilkan/sembunyikan tombol Edit & Hapus berdasarkan status
                const btnEdit = document.getElementById('btnOpenEdit');
                const formHapus = document.getElementById('formHapusDetail');

                if (data.status.toLowerCase() === 'menunggu') {
                    btnEdit.style.display = 'block';
                    formHapus.style.display = 'block';
                } else {
                    btnEdit.style.display = 'none';
                    formHapus.style.display = 'none';
                }

                // Set ID untuk form hapus
                document.getElementById('hapus_id_lapor').value = data.id;

                // Tampilkan foto lapor
                const fotoLapor = document.getElementById('d_foto_lapor');
                if (data.foto_lapor) {
                    fotoLapor.src = '../assets/img/' + data.foto_lapor;
                    fotoLapor.style.display = 'inline-block';
                } else {
                    fotoLapor.style.display = 'none';
                }

                // Tampilkan foto proses
                const fotoProses = document.getElementById('d_foto_proses');
                if (data.foto_proses) {
                    fotoProses.src = '../assets/img/' + data.foto_proses;
                    fotoProses.style.display = 'inline-block';
                } else {
                    fotoProses.style.display = 'none';
                }

                // Tampilkan foto selesai
                const fotoSelesai = document.getElementById('d_foto_selesai');
                if (data.foto_selesai) {
                    fotoSelesai.src = '../assets/img/' + data.foto_selesai;
                    fotoSelesai.style.display = 'inline-block';
                } else {
                    fotoSelesai.style.display = 'none';
                }
            });
        });

        // Event listener untuk tombol Edit Laporan di modal detail
        document.getElementById('btnOpenEdit').addEventListener('click', function() {
            if (!currentData) return;

            // Isi form edit dengan data dari modal detail
            document.getElementById('edit_id').value = currentData.id;
            document.getElementById('edit_keterangan').value = currentData.keterangan;
            document.getElementById('edit_lokasi').value = currentData.lokasi;
            document.getElementById('edit_kategori').value = currentData.id_kategori;

            // Reset file input
            document.getElementById('edit_foto_lapor').value = '';

            // Tampilkan preview foto lama
            const previewLama = document.getElementById('edit_preview_lama');
            if (currentData.foto_lapor) {
                previewLama.innerHTML = '<p class="mb-1"><small>Foto saat ini:</small></p>' +
                    '<img src="../assets/img/' + currentData.foto_lapor + '" class="img-fluid img-thumbnail" style="max-height:150px;margin-top:10px;">';
            } else {
                previewLama.innerHTML = '<p class="text-muted mb-1"><small>Tidak ada foto</small></p>';
            }

            // Reset preview baru
            const previewBaru = document.getElementById('edit_preview_baru');
            previewBaru.innerHTML = '<p class="text-muted mb-1"><small>Belum ada file dipilih</small></p>';

            // Buka modal edit tanpa menutup modal detail
            $('#modalEdit').modal('show');
        });

        // Preview foto baru saat file dipilih
        document.getElementById('edit_foto_lapor').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const previewBaru = document.getElementById('edit_preview_baru');

            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewBaru.innerHTML = '<p class="mb-1"><small>Preview foto baru:</small></p>' +
                        '<img src="' + e.target.result + '" class="img-fluid img-thumbnail" style="max-height:150px;margin-top:10px;">';
                };
                reader.readAsDataURL(file);
            } else {
                previewBaru.innerHTML = '<p class="text-muted mb-1"><small>Belum ada file dipilih</small></p>';
            }
        });

        // Validasi ukuran file sebelum submit
        document.getElementById('formModalEdit').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('edit_foto_lapor');
            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];
                const maxSize = 2 * 1024 * 1024; // 2MB
                const allowedTypes = ['image/jpeg', 'image/png'];
                const allowedExts = ['jpg', 'jpeg', 'png'];

                if (!allowedTypes.includes(file.type)) {
                    alert('Hanya file JPG, PNG yang diizinkan');
                    e.preventDefault();
                    return;
                }

                const ext = file.name.split('.').pop().toLowerCase();
                if (!allowedExts.includes(ext)) {
                    alert('Ekstensi file harus JPG, JPEG, atau PNG');
                    e.preventDefault();
                    return;
                }

                if (file.size > maxSize) {
                    alert('Ukuran file maksimal 2MB');
                    e.preventDefault();
                    return;
                }
            }
        });

        $('#modalEdit').on('hidden.bs.modal', function() {
            if ($('#modalDetail').hasClass('show')) {
                // paksa body tetap dalam kondisi modal
                $('body').addClass('modal-open');

                // hapus backdrop yang tersisa (ini yang sering bikin scroll mati)
                $('.modal-backdrop').last().remove();

                // aktifkan scroll ulang
                $('#modalDetail').css('overflow-y', 'auto');
            }
        });
    </script>

</body>

</html>