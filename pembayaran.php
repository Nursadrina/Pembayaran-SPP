```php
<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user'])){
    header("location:login.php");
    exit;
}

$guru = $_SESSION['user']['id_guru'];

if(isset($_POST['simpan'])){

    $id_siswa = $_POST['id_siswa'];
    $id_tagihan = $_POST['id_tagihan'];

    $tagihan = mysqli_fetch_assoc(
        mysqli_query($koneksi,"
        SELECT * FROM tagihan
        WHERE id_tagihan='$id_tagihan'
        ")
    );

    $jumlah = $tagihan['jumlah_tagihan'];

    mysqli_query($koneksi,"
    INSERT INTO pembayaran(
        tanggal_pembayaran,
        jumlah,
        id_siswa,
        id_guru,
        id_tagihan
    )
    VALUES(
        CURDATE(),
        '$jumlah',
        '$id_siswa',
        '$guru',
        '$id_tagihan'
    )
    ");

    mysqli_query($koneksi,"
    UPDATE tagihan
    SET status='Lunas'
    WHERE id_tagihan='$id_tagihan'
    ");

    echo "<script>
    alert('Pembayaran berhasil');
    location='pembayaran.php';
    </script>";
}

$data = mysqli_query($koneksi,"
SELECT
tagihan.*,
siswa.nama_siswa
FROM tagihan
JOIN siswa ON siswa.id_siswa=tagihan.id_siswa
WHERE status='Belum'
");
?>

<!DOCTYPE html>
<html>
<head>
<title>Pembayaran SPP</title>
<link href="css/sb-admin-2.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">

<h3>Pembayaran SPP</h3>

<a href="index.php" class="btn btn-secondary mb-3">
Kembali
</a>

<table class="table table-bordered">

<tr>
<th>No</th>
<th>Nama</th>
<th>Bulan</th>
<th>Tagihan</th>
<th>Aksi</th>
</tr>

<?php
$no=1;

while($d=mysqli_fetch_assoc($data)){
?>

<tr>

<td><?= $no++; ?></td>

<td><?= $d['nama_siswa']; ?></td>

<td><?= $d['bulan']; ?></td>

<td>
Rp <?= number_format($d['jumlah_tagihan'],0,',','.'); ?>
</td>

<td>

<form method="POST">

<input type="hidden"
name="id_siswa"
value="<?= $d['id_siswa']; ?>">

<input type="hidden"
name="id_tagihan"
value="<?= $d['id_tagihan']; ?>">

<button
type="submit"
name="simpan"
class="btn btn-success btn-sm">

Bayar

</button>

</form>

</td>

</tr>

<?php } ?>

</table>

</div>

</body>
</html>
```
