```php
<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user'])){
    header("location:login.php");
    exit;
}

$data = mysqli_query($koneksi,"
SELECT
pembayaran.*,
siswa.nama_siswa,
guru.nama_guru
FROM pembayaran
JOIN siswa ON siswa.id_siswa=pembayaran.id_siswa
JOIN guru ON guru.id_guru=pembayaran.id_guru
ORDER BY pembayaran.tanggal_pembayaran DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Laporan Pembayaran</title>
<link href="css/sb-admin-2.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">

<h3>Laporan Pembayaran SPP</h3>

<a href="index.php" class="btn btn-secondary mb-3">
Kembali
</a>

<button onclick="window.print()"
class="btn btn-primary mb-3">
Cetak
</button>

<table class="table table-bordered">

<tr>
<th>No</th>
<th>Tanggal</th>
<th>Nama Siswa</th>
<th>Petugas</th>
<th>Jumlah</th>
</tr>

<?php
$no=1;

while($d=mysqli_fetch_assoc($data)){
?>

<tr>

<td><?= $no++; ?></td>

<td><?= $d['tanggal_pembayaran']; ?></td>

<td><?= $d['nama_siswa']; ?></td>

<td><?= $d['nama_guru']; ?></td>

<td>
Rp <?= number_format($d['jumlah'],0,',','.'); ?>
</td>

</tr>

<?php } ?>

</table>

</div>

</body>
</html>
```
