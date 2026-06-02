<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user'])){
    header("location:login.php");
    exit;
}

$nama_guru = $_SESSION['user']['nama_guru'];
$role = isset($_SESSION['user']['status']) ? $_SESSION['user']['status'] : 'petugas';

// Filter tanggal
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : date('Y-m-01');
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : date('Y-m-d');

// Data laporan pembayaran
$laporan = mysqli_query($koneksi,"
    SELECT p.*, s.nama_siswa, s.kelas, s.nik, t.bulan, t.jumlah_tagihan, g.nama_guru 
    FROM pembayaran p
    JOIN siswa s ON s.id_siswa = p.id_siswa
    JOIN tagihan t ON t.id_tagihan = p.id_tagihan
    JOIN guru g ON g.id_guru = p.id_guru
    WHERE p.tanggal_pembayaran BETWEEN '$tgl_awal' AND '$tgl_akhir'
    ORDER BY p.tanggal_pembayaran DESC
");

// Total per bulan
$perbulan = mysqli_query($koneksi,"
    SELECT bulan, COUNT(*) as jumlah, SUM(jumlah) as total 
    FROM pembayaran p
    JOIN tagihan t ON t.id_tagihan = p.id_tagihan
    WHERE p.tanggal_pembayaran BETWEEN '$tgl_awal' AND '$tgl_akhir'
    GROUP BY bulan
    ORDER BY FIELD(bulan, 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember')
");

// Total keseluruhan
$total_keseluruhan = mysqli_fetch_assoc(mysqli_query($koneksi,"
    SELECT COUNT(*) as jumlah_transaksi, SUM(jumlah) as total_masuk 
    FROM pembayaran 
    WHERE tanggal_pembayaran BETWEEN '$tgl_awal' AND '$tgl_akhir'
"));

// Belum bayar
$belum_bayar = mysqli_query($koneksi,"
    SELECT t.*, s.nama_siswa, s.kelas 
    FROM tagihan t
    JOIN siswa s ON s.id_siswa = t.id_siswa
    WHERE t.status = 'Belum'
    ORDER BY s.nama_siswa ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pembayaran SPP - SPPNS</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
    <link href="vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
</head>
<body id="page-top">
    <div id="wrapper">
        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php">
                <div class="sidebar-brand-icon rotate-n-15"><i class="fas fa-school"></i></div>
                <div class="sidebar-brand-text mx-3">SPPNS</div>
            </a>
            <hr class="sidebar-divider my-0">
            <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-fw fa-tachometer-alt"></i><span>Dashboard</span></a></li>
            <hr class="sidebar-divider">
            <div class="sidebar-heading">Menu</div>
            <li class="nav-item"><a class="nav-link" href="datasiswa.php"><i class="fas fa-fw fa-users"></i><span>Data Siswa</span></a></li>
            <li class="nav-item"><a class="nav-link" href="kelas.php"><i class="fas fa-fw fa-chalkboard"></i><span>Data Kelas</span></a></li>
            <li class="nav-item"><a class="nav-link" href="pembayaran.php"><i class="fas fa-fw fa-money-bill-wave"></i><span>Pembayaran</span></a></li>
            <li class="nav-item active"><a class="nav-link" href="laporan.php"><i class="fas fa-fw fa-file-alt"></i><span>Laporan</span></a></li>
            <hr class="sidebar-divider d-none d-md-block">
            <div class="text-center d-none d-md-inline"><button class="rounded-circle border-0" id="sidebarToggle"></button></div>
        </ul>

        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3"><i class="fa fa-bars"></i></button>
                    <ul class="navbar-nav ml-auto">
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?php echo $nama_guru; ?> (<?php echo ucfirst($role); ?>)</span>
                                <img class="img-profile rounded-circle" src="img/undraw_profile.svg">
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in">
                                <a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>Logout</a>
                            </div>
                        </li>
                    </ul>
                </nav>

                <div class="container-fluid">
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Laporan Pembayaran SPP</h1>
                        <button onclick="window.print()" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
                            <i class="fas fa-print fa-sm text-white-50"></i> Cetak Laporan
                        </button>
                    </div>

                    <!-- Filter Tanggal -->
                    <div class="card shadow mb-4">
                        <div class="card-body">
                            <form method="GET" class="form-inline">
                                <label class="mr-2">Dari:</label>
                                <input type="date" name="tgl_awal" class="form-control mr-3" value="<?php echo $tgl_awal; ?>">
                                <label class="mr-2">Sampai:</label>
                                <input type="date" name="tgl_akhir" class="form-control mr-3" value="<?php echo $tgl_akhir; ?>">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                                <a href="laporan.php" class="btn btn-secondary ml-2"><i class="fas fa-sync"></i> Reset</a>
                            </form>
                        </div>
                    </div>

                    <!-- Ringkasan -->
                    <div class="row">
                        <div class="col-xl-4 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Transaksi</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_keseluruhan['jumlah_transaksi'] ?? 0; ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-exchange-alt fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Pemasukan</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?php echo number_format($total_keseluruhan['total_masuk'] ?? 0,0,',','.'); ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-wallet fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-6 mb-4">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Belum Bayar</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo mysqli_num_rows($belum_bayar); ?> Siswa</div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-clock fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Laporan Per Bulan -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-bar mr-2"></i>Rekap Per Bulan</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Bulan</th>
                                            <th>Jumlah Transaksi</th>
                                            <th>Total (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $total_semua = 0;
                                        while($b = mysqli_fetch_assoc($perbulan)){ 
                                            $total_semua += $b['total'];
                                        ?>
                                        <tr>
                                            <td><?php echo $b['bulan']; ?></td>
                                            <td><?php echo $b['jumlah']; ?> transaksi</td>
                                            <td class="text-right font-weight-bold">Rp <?php echo number_format($b['total'],0,',','.'); ?></td>
                                        </tr>
                                        <?php } ?>
                                        <tr class="bg-light">
                                            <td colspan="2" class="font-weight-bold text-right">TOTAL KESELURUHAN:</td>
                                            <td class="text-right font-weight-bold text-success">Rp <?php echo number_format($total_semua,0,',','.'); ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Laporan -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success"><i class="fas fa-list mr-2"></i>Detail Pembayaran</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Tanggal</th>
                                            <th>No. Kwitansi</th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>Bulan</th>
                                            <th>Tagihan</th>
                                            <th>Diterima</th>
                                            <th>Petugas</th>