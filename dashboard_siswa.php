<?php
session_start();
include 'koneksi.php';

// cek login
if(!isset($_SESSION['user'])){
    header("location:login.php");
    exit;
}

// cek role siswa
if($_SESSION['user']['role'] != 'siswa'){
    header("location:index.php");
    exit;
}

$id_siswa = $_SESSION['user']['id_siswa'];

// ambil data siswa
$data_siswa = mysqli_query($koneksi,"
SELECT * FROM siswa
WHERE id_siswa='$id_siswa'
");

$siswa = mysqli_fetch_array($data_siswa);

if(!$siswa){
    session_destroy();
    header("location:login.php");
    exit;
}

// ambil semua tagihan siswa
$query_tagihan = mysqli_query($koneksi,"
SELECT * FROM tagihan
WHERE id_siswa='$id_siswa'
ORDER BY tanggal_tagihan DESC
");

// total tunggakan
$query_total = mysqli_query($koneksi,"
SELECT SUM(jumlah_tagihan) as total
FROM tagihan
WHERE id_siswa='$id_siswa'
AND status='Belum'
");

$total = mysqli_fetch_array($query_total);
$total_tunggakan = $total['total'];

// total pembayaran
$query_bayar = mysqli_query($koneksi,"
SELECT SUM(jumlah) as total_bayar
FROM pembayaran
WHERE id_siswa='$id_siswa'
");

$bayar = mysqli_fetch_assoc($query_bayar);
$total_bayar = $bayar['total_bayar'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Siswa</title>

    <link href="css/sb-admin-2.min.css" rel="stylesheet">
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet">

</head>

<body class="bg-light">

<div class="container mt-5">

    <!-- HEADER -->
    <div class="card shadow mb-4">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center">

                <div>

                    <h3 class="text-primary">
                        Dashboard Siswa
                    </h3>

                    <h5>
                        <?= $siswa['nama_siswa']; ?>
                    </h5>

                    <p class="mb-1">
                        NIK : <?= $siswa['nik']; ?>
                    </p>

                    <p>
                        Kelas : <?= $siswa['kelas']; ?>
                    </p>

                </div>

                <div>

                    <a href="logout.php" class="btn btn-danger">
                        Logout
                    </a>

                </div>

            </div>

        </div>

    </div>

    <!-- CARD TOTAL TUNGGAKAN -->
    <div class="row">

        <div class="col-md-4">

            <div class="card border-left-danger shadow h-100 py-2">

                <div class="card-body">

                    <div class="row no-gutters align-items-center">

                        <div class="col mr-2">

                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Total Tunggakan
                            </div>

                            <div class="h5 mb-0 font-weight-bold text-gray-800">

                                Rp <?= number_format($total_tunggakan ?? 0,0,',','.'); ?>

                            </div>

                        </div>

                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="col-md-4">

    <div class="card border-left-success shadow h-100 py-2">

        <div class="card-body">

            <div class="row no-gutters align-items-center">

                <div class="col mr-2">

                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                        Total Pembayaran
                    </div>

                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        Rp <?= number_format($total_bayar,0,',','.'); ?>
                    </div>

                </div>

                <div class="col-auto">
                    <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                </div>

            </div>

        </div>

    </div>

</div>

    <!-- TABEL TAGIHAN -->
    <div class="card shadow mt-4">

        <div class="card-header py-3">

            <h5 class="m-0 font-weight-bold text-primary">
                Riwayat Tagihan SPP
            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered">

                    <thead class="bg-primary text-white">

                        <tr>
                            <th>No</th>
                            <th>Bulan</th>
                            <th>Tanggal Tagihan</th>
                            <th>Jumlah Tagihan</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    if(mysqli_num_rows($query_tagihan) > 0){

                        while($d = mysqli_fetch_array($query_tagihan)){
                    ?>

                        <tr>

                            <td><?= $no++; ?></td>

                            <td>
                                <?= $d['bulan']; ?>
                            </td>

                            <td>
                                <?= $d['tanggal_tagihan']; ?>
                            </td>

                            <td>
                                Rp <?= number_format($d['jumlah_tagihan'],0,',','.'); ?>
                            </td>

                            <td>

                                <?php if($d['status'] == 'Lunas'){ ?>

                                    <span class="badge badge-success">
                                        Lunas
                                    </span>

                                <?php } else { ?>

                                    <span class="badge badge-danger">
                                        Belum Lunas
                                    </span>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php
                        }

                    } else {
                    ?>

                        <tr>

                            <td colspan="5" class="text-center">

                                Tidak ada data tagihan

                            </td>

                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>