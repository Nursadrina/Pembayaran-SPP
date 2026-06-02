```php
<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user'])){
    header("location:login.php");
    exit;
}

$data = mysqli_query($koneksi,"
SELECT kelas, COUNT(*) as jumlah_siswa
FROM siswa
GROUP BY kelas
ORDER BY kelas ASC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Data Kelas</title>
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">

    <h3>Data Kelas</h3>

    <a href="index.php" class="btn btn-secondary mb-3">
        Kembali
    </a>

    <table class="table table-bordered">

        <tr>
            <th>No</th>
            <th>Kelas</th>
            <th>Jumlah Siswa</th>
        </tr>

        <?php
        $no=1;

        while($d=mysqli_fetch_assoc($data)){
        ?>

        <tr>
            <td><?= $no++; ?></td>
            <td><?= $d['kelas']; ?></td>
            <td><?= $d['jumlah_siswa']; ?></td>
        </tr>

        <?php } ?>

    </table>

</div>

</body>
</html>
```
