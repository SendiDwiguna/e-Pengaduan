<?php
require_once '../config/database.php';

if (isset($_POST['cek_nis'])) {
    header('Content-Type: application/json');

    $nis = trim($_POST['nis']);
    $conn = koneksi();

    $stmt = mysqli_prepare($conn, "SELECT nama, kelas FROM siswa WHERE nis = ?");
    mysqli_stmt_bind_param($stmt, "s", $nis);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($data = mysqli_fetch_assoc($result)) {
        echo json_encode([
            'status' => 'ok',
            'nama' => $data['nama'],
            'kelas' => $data['kelas']
        ]);
    } else {
        echo json_encode(['status' => 'error']);
    }

    exit;
}

$title = "Kirim Aspirasi - E-Pengaduan (Public - Masukkan NIS)";

function buildFotoLaporFilename($nis, $originalName)
{
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $cleanNis = preg_replace('/[^a-zA-Z0-9]/', '', (string) $nis);

    if ($extension === '') {
        return date('YmdHis') . '_' . $cleanNis;
    }

    return date('YmdHis') . '_' . $cleanNis . '.' . $extension;
}

// Ambil list kategori
$kategoris = [];
$result = mysqli_query(koneksi(), "SELECT * FROM kategori ORDER BY nama_kategori ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $kategoris[] = $row;
}

// Kirim aspirasi
$pesan = '';
if (isset($_POST['kirim'])) {
    $nis = trim($_POST['nis']);
    $keterangan = trim($_POST['keterangan']);
    $id_kategori = (int)$_POST['id_kategori'];
    $lokasi = trim($_POST['lokasi']);

    if (empty($nis) || strlen($nis) < 5) {
        $pesan = '<div class="alert alert-danger">NIS tidak valid (minimal 5 karakter).</div>';
    } elseif (empty($id_kategori)) {
        $pesan = '<div class="alert alert-danger">Pilih kategori!</div>';
    } elseif (empty($lokasi)) {
        $pesan = '<div class="alert alert-danger">Lokasi wajib diisi!</div>';
    } elseif (strlen($keterangan) < 10) {
        $pesan = '<div class="alert alert-danger">Isi aspirasi minimal 10 karakter.</div>';
    } else {
        // file upload dan insert database ...
        // File upload validation
        $foto_lapor = null;
        $upload_error = '';

        if (isset($_FILES['foto_lapor']) && $_FILES['foto_lapor']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $file_type = finfo_file($finfo, $_FILES['foto_lapor']['tmp_name']);
            finfo_close($finfo);
            $file_size = $_FILES['foto_lapor']['size'];

            if (!in_array($file_type, $allowed_types)) {
                $upload_error = 'Hanya file JPG, JPEG, PNG yang diizinkan.';
            } elseif ($file_size > 2 * 1024 * 1024) {
                $upload_error = 'Ukuran file maksimal 2MB.';
            } else {
                $new_filename = buildFotoLaporFilename($nis, $_FILES['foto_lapor']['name']);

                $upload_dir = '../assets/img/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $upload_path = $upload_dir . $new_filename;

                if (move_uploaded_file($_FILES['foto_lapor']['tmp_name'], $upload_path)) {
                    $foto_lapor = $new_filename;
                } else {
                    $upload_error = 'Gagal upload file. Pastikan folder ' . htmlspecialchars($upload_dir) . ' ada dan writable.';
                }
            }
        } else {
            $upload_error = 'File wajib diupload.';
        }

        if (!empty($upload_error)) {
            $pesan .= '<div class="alert alert-danger">' . htmlspecialchars($upload_error) . '</div>';
        } else {
            $conn = koneksi();

            // CEK NIS ADA ATAU TIDAK
            $cek = mysqli_prepare($conn, "SELECT nama FROM siswa WHERE nis = ?");
            mysqli_stmt_bind_param($cek, "s", $nis);
            mysqli_stmt_execute($cek);
            $result = mysqli_stmt_get_result($cek);

            if ($result->num_rows == 0) {
                $pesan .= '<div class="alert alert-danger">NIS tidak terdaftar!</div>';
            } else {

                // Ambil nama siswa (optional, buat UX)
                $dataSiswa = mysqli_fetch_assoc($result);
                $namaSiswa = $dataSiswa['nama'];

                // INSERT DATA
                $sql = "INSERT INTO aspirasi (nis, keterangan, foto_lapor, id_kategori, lokasi, status, tanggal_input) 
        VALUES (?, ?, ?, ?, ?, 'Menunggu', NOW())";

                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sssis", $nis, $keterangan, $foto_lapor, $id_kategori, $lokasi);

                if (mysqli_stmt_execute($stmt)) {
                    $pesan = '<div class="alert alert-success">
                                Aspirasi berhasil dikirim!<br>
                                Nama: ' . htmlspecialchars($namaSiswa) . '
                            </div>';
                } else {
                    $pesan = '<div class="alert alert-danger">Gagal: ' . mysqli_error($conn) . '</div>';
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php include '../layout/header.php'; ?>
</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Simple public header without sidebar/topbar -->
        <div class="container mt-3 mt-md-5">
            <div class="row justify-content-center">
                <div class="col-lg-8 col-md-10 col-12">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Formulir Aspirasi (Masukkan NIS Anda)</h6>
                        </div>
                        <div class="card-body">
                            <?= $pesan; ?>
                            <form action="" method="post" enctype="multipart/form-data">
                                <div class="form-group">
                                    <label for="nis">NIS</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="nis" id="nis" placeholder="Contoh : 2021120001" required>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-info" id="cekNis">Cek</button>
                                        </div>
                                    </div>
                                    <small class="form-text text-muted">Masukkan NIS yang sudah terdaftar di sekolah.</small>
                                </div>

                                <div id="infoSiswa" class="mb-3"></div>

                                <div class="form-group">
                                    <label for="id_kategori">Kategori</label>
                                    <select class="form-control" name="id_kategori" id="id_kategori" required>
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($kategoris as $kat): ?>
                                            <option value="<?= $kat['id_kategori']; ?>" <?= (isset($_POST['id_kategori']) && $_POST['id_kategori'] == $kat['id_kategori']) ? 'selected' : ''; ?>>
                                                <?= htmlspecialchars($kat['nama_kategori']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="lokasi">Lokasi</label>
                                    <input type="text" class="form-control" name="lokasi" id="lokasi"
                                        placeholder="Contoh: Ruang Kelas XI RPL 1 / Lapangan Sekolah"
                                        required value="<?= htmlspecialchars($_POST['lokasi'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="foto_lapor">Foto Laporan <small class="text-muted">(JPG, PNG, JPEG - Max 2MB)</small></label>
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" name="foto_lapor" id="foto_lapor"
                                            accept="image/jpeg,image/jpg,image/png" required>
                                        <label class="custom-file-label" for="foto_lapor">Pilih foto...</label>
                                    </div>
                                    <small class="form-text text-muted">Upload foto bukti laporan untuk memperkuat aspirasi Anda. Foto yang sudah diupload tidak bisa diganti.</small>
                                </div>

                                <div class="form-group">
                                    <label for="keterangan">Keterangan</label>
                                    <textarea class="form-control" name="keterangan" id="keterangan" rows="6" placeholder="Tulis aspirasi Anda secara detail..." required maxlength="255"><?= htmlspecialchars($_POST['keterangan'] ?? ''); ?></textarea>
                                    <small class="form-text text-muted">Minimal 10 karakter.</small>
                                </div>

                                <button type="submit" name="kirim" id="btnKirim" class="btn btn-primary btn-block" disabled>
                                    <i class="fas fa-paper-plane"></i> Kirim Aspirasi
                                </button>
                                <hr>
                                <p class="text-center text-muted mb-0">
                                    <small>
                                        <a href="history.php">Lihat Riwayat Aspirasi</a>
                                    </small>
                                </p>
                            </form>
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
        document.getElementById("cekNis").addEventListener("click", function() {
            const nis = document.getElementById("nis").value;
            const info = document.getElementById("infoSiswa");
            const btnKirim = document.getElementById("btnKirim");

            if (nis.length < 5) {
                info.innerHTML = '<div class="alert alert-warning">NIS minimal 5 karakter</div>';
                btnKirim.disabled = true;
                return;
            }

            fetch('', { // tetap ke file yang sama
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'cek_nis=1&nis=' + encodeURIComponent(nis)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'ok') {
                        info.innerHTML = `
            <div class="alert alert-success">
                <strong>Nama:</strong> ${data.nama}<br>
                <strong>Kelas:</strong> ${data.kelas}
            </div>`;
                        btnKirim.disabled = false;
                    } else {
                        info.innerHTML = '<div class="alert alert-danger">NIS tidak terdaftar!</div>';
                        btnKirim.disabled = true;
                    }
                })
                .catch(() => {
                    info.innerHTML = '<div class="alert alert-danger">Terjadi kesalahan!</div>';
                    btnKirim.disabled = true;
                });
        });

        document.addEventListener("DOMContentLoaded", function() {
            const fileInput = document.getElementById("foto_lapor");
            const label = document.querySelector(".custom-file-label");

            fileInput.addEventListener("change", function() {
                let fileName = this.files[0]?.name || "Pilih file...";
                label.textContent = fileName;
            });
        });
    </script>

</body>

</html>