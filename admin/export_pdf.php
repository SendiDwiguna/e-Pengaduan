<?php

declare(strict_types=1);

session_start();

if (!isset($_SESSION['login'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../fpdf/fpdf.php';

$conn = koneksi();
$where = [];

if (!empty($_GET['tanggal'])) {
    $tanggal = mysqli_real_escape_string($conn, (string) $_GET['tanggal']);
    $where[] = "DATE(a.tanggal_input) = '$tanggal'";
}

if (!empty($_GET['bulan'])) {
    $bulan = mysqli_real_escape_string($conn, (string) $_GET['bulan']);
    $where[] = "DATE_FORMAT(a.tanggal_input, '%Y-%m') = '$bulan'";
}

if (!empty($_GET['nis'])) {
    $nisFilter = mysqli_real_escape_string($conn, (string) $_GET['nis']);
    $where[] = "a.nis = '$nisFilter'";
}

if (!empty($_GET['id_kategori'])) {
    $where[] = 'a.id_kategori = ' . (int) $_GET['id_kategori'];
}

if (!empty($_GET['status'])) {
    $status = mysqli_real_escape_string($conn, (string) $_GET['status']);
    $where[] = "a.status = '$status'";
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

$sql = "SELECT a.*, s.nama, s.nis, k.nama_kategori
        FROM aspirasi a
        LEFT JOIN siswa s ON a.nis = s.nis
        LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
        $whereSql
        ORDER BY a.tanggal_input DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    http_response_code(500);
    die('Query gagal: ' . mysqli_error($conn));
}

$dataAspirasi = [];
while ($row = mysqli_fetch_assoc($result)) {
    $dataAspirasi[] = $row;
}

$filterAktif = [];

if (!empty($_GET['tanggal'])) {
    $filterAktif[] = 'Tanggal: ' . (string) $_GET['tanggal'];
}

if (!empty($_GET['bulan'])) {
    $filterAktif[] = 'Bulan: ' . (string) $_GET['bulan'];
}

if (!empty($_GET['nis'])) {
    $filterAktif[] = 'NIS: ' . (string) $_GET['nis'];
}

if (!empty($_GET['id_kategori'])) {
    $filterAktif[] = 'Kategori: ' . (string) $_GET['id_kategori'];
}

if (!empty($_GET['status'])) {
    $filterAktif[] = 'Status: ' . (string) $_GET['status'];
}

function pdf_text($text): string
{
    $value = trim((string) $text);

    if ($value === '') {
        return '-';
    }

    $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', $value);

    return $converted !== false ? $converted : $value;
}

class PDF_Aspirasi extends FPDF
{
    private array $widths = [];
    private array $aligns = [];

    public function SetWidths(array $widths): void
    {
        $this->widths = $widths;
    }

    public function SetAligns(array $aligns): void
    {
        $this->aligns = $aligns;
    }

    public function Row(array $data): void
    {
        $nb = 0;
        $countData = count($data);

        for ($i = 0; $i < $countData; $i++) {
            $nb = max($nb, $this->NbLines($this->widths[$i], (string) $data[$i]));
        }

        $lineHeight = 6;
        $height = $lineHeight * $nb;
        $this->CheckPageBreak($height);

        for ($i = 0; $i < $countData; $i++) {
            $width = $this->widths[$i];
            $align = $this->aligns[$i] ?? 'L';
            $x = $this->GetX();
            $y = $this->GetY();

            $this->Rect($x, $y, $width, $height);
            $this->MultiCell($width, $lineHeight, (string) $data[$i], 0, $align);
            $this->SetXY($x + $width, $y);
        }

        $this->Ln($height);
    }

    public function CheckPageBreak(float $height): void
    {
        if ($this->GetY() + $height > $this->PageBreakTrigger) {
            $this->AddPage($this->CurOrientation);
        }
    }

    public function NbLines(float $width, string $text): int
    {
        $cw = &$this->CurrentFont['cw'];

        if ($width === 0.0) {
            $width = $this->w - $this->rMargin - $this->x;
        }

        $maxWidth = ($width - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $string = str_replace("\r", '', $text);
        $length = strlen($string);

        if ($length > 0 && $string[$length - 1] === "\n") {
            $length--;
        }

        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;

        while ($i < $length) {
            $char = $string[$i];

            if ($char === "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }

            if ($char === ' ') {
                $sep = $i;
            }

            $l += $cw[$char] ?? 0;

            if ($l > $maxWidth) {
                if ($sep === -1) {
                    if ($i === $j) {
                        $i++;
                    }
                } else {
                    $i = $sep + 1;
                }

                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else {
                $i++;
            }
        }

        return $nl;
    }
}

$pdf = new PDF_Aspirasi('L', 'mm', 'A4');
$pdf->SetTitle(pdf_text('Data Aspirasi'));
$pdf->SetAuthor(pdf_text('e-Pengaduan'));
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 10);
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, pdf_text('Data Aspirasi'), 0, 1, 'C');

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 7, pdf_text('Tanggal Cetak: ' . date('d/m/Y H:i:s')), 0, 1, 'L');

$filterText = !empty($filterAktif) ? implode(' | ', $filterAktif) : 'Semua Data';
$pdf->MultiCell(0, 7, pdf_text('Filter Aktif: ' . $filterText), 0, 'L');
$pdf->Ln(3);

$headers = ['No', 'Tanggal', 'Nama', 'Kategori', 'Lokasi', 'Status'];
$widths = [15, 40, 80, 55, 50, 30];
$aligns = ['C', 'C', 'L', 'L', 'L', 'C'];

$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(230, 230, 230);

for ($i = 0, $headerCount = count($headers); $i < $headerCount; $i++) {
    $pdf->Cell($widths[$i], 10, pdf_text($headers[$i]), 1, 0, 'C', true);
}

$pdf->Ln();
$pdf->SetFont('Arial', '', 10);
$pdf->SetWidths($widths);
$pdf->SetAligns($aligns);

if (empty($dataAspirasi)) {
    $pdf->Cell(array_sum($widths), 10, pdf_text('Data aspirasi tidak ditemukan.'), 1, 1, 'C');
} else {
    $no = 1;

    foreach ($dataAspirasi as $row) {
        $nama = !empty($row['nama']) ? $row['nama'] : ($row['nis'] ?? '-');
        $kategori = !empty($row['nama_kategori']) ? $row['nama_kategori'] : '-';
        $lokasi = !empty($row['lokasi']) ? $row['lokasi'] : '-';
        $statusRow = !empty($row['status']) ? $row['status'] : '-';
        $timestamp = !empty($row['tanggal_input']) ? strtotime((string) $row['tanggal_input']) : false;
        $tanggalInput = $timestamp ? date('d/m/Y H:i', $timestamp) : '-';

        $pdf->Row([
            pdf_text((string) $no++),
            pdf_text($tanggalInput),
            pdf_text((string) $nama),
            pdf_text((string) $kategori),
            pdf_text((string) $lokasi),
            pdf_text((string) $statusRow),
        ]);
    }
}

$pdf->Output('I', 'data-aspirasi.pdf');
exit;
