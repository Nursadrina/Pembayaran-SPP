<?php 
session_start();

if(!isset($_SESSION['user'])){
    header("location:login.php");
    exit;
}

if($_SESSION['user']['role'] != 'bendahara'){
    header("location:index.php");
    exit;
}

include 'koneksi.php';

$data = mysqli_query($koneksi,"SELECT * FROM siswa");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
</head>
<body>
    <table class="table table-bordered">
    <tr>
        <th>No</th>
        <th>NIK</th>
        <th>Nama Siswa</th>
        <th>Kelas</th>
    </tr>

    <?php 
    $no = 1;
    while($d = mysqli_fetch_array($data)){
    ?>
    <tr>
        <td><?php echo $no++; ?></td>
        <td><?php echo $d['nik']; ?></td>
        <td><?php echo $d['nama_siswa']; ?></td>
        <td><?php echo $d['kelas']; ?></td>
    </tr>
    <?php } ?>
</table>

<form method="POST">

    <input type="text" name="nik" placeholder="NIK" class="form-control mb-2">

    <input type="text" name="nama" placeholder="Nama Siswa" class="form-control mb-2">

    <input type="text" name="kelas" placeholder="Kelas" class="form-control mb-2">

    <input type="password" name="password" placeholder="Password" class="form-control mb-2">
    
    <input type="number" name="id_ortu" placeholder="ID Orang Tua" class="form-control mb-2">
    
    <input type="number" name="id_biaya" placeholder="ID Biaya" class="form-control mb-2">

    <button type="submit" name="simpan" class="btn btn-primary">
        Simpan
    </button>

    <a href="index.php" class="btn btn-secondary">
        Kembali
    </a>

</form>

<?php
if(isset($_POST['simpan'])){
    $nik = htmlspecialchars($_POST['nik']);
    $nama = htmlspecialchars($_POST['nama']);
    $kelas = htmlspecialchars($_POST['kelas']);
    $password = md5($_POST['password']);
    $id_ortu = $_POST['id_ortu'];
    $id_biaya = $_POST['id_biaya'];

    if($nik == "" || $nama == "" || $kelas == ""){
        echo "<script>alert('Data tidak boleh kosong!');</script>";
    } else {
        mysqli_query($koneksi, "INSERT INTO siswa(nik, nama_siswa, kelas, password, id_ortu, id_biaya)
        VALUES('$nik', '$nama', '$kelas', '$password', '$id_ortu', '$id_biaya')");
        echo "<script>
         alert('Data berhasil disimpan!');
         window.location.href = 'datasiswa.php';
        </script>";
    }
}
?>
</body>
</html>