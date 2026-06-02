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
SELECT SUM(jumlah_tagihan) as total, COUNT(*) as jumlah
FROM tagihan
WHERE id_siswa='$id_siswa'
AND status='Belum'
");

$total = mysqli_fetch_array($query_total);
$total_tunggakan = $total['total'] ?? 0;
$jumlah_tunggakan = $total['jumlah'] ?? 0;

// total pembayaran
$query_bayar = mysqli_query($koneksi,"
SELECT SUM(jumlah) as total_bayar, COUNT(*) as jumlah_bayar
FROM pembayaran
WHERE id_siswa='$id_siswa'
");

$bayar = mysqli_fetch_assoc($query_bayar);
$total_bayar = $bayar['total_bayar'] ?? 0;
$jumlah_bayar = $bayar['jumlah_bayar'] ?? 0;

// total semua tagihan
$query_semua = mysqli_query($koneksi,"
SELECT SUM(jumlah_tagihan) as total_semua, COUNT(*) as total_bulan
FROM tagihan
WHERE id_siswa='$id_siswa'
");

$semua = mysqli_fetch_array($query_semua);
$total_semua_tagihan = $semua['total_semua'] ?? 0;
$total_bulan = $semua['total_bulan'] ?? 0;

// hitung persentase pembayaran
$persentase = ($total_semua_tagihan > 0) ? round(($total_bayar / $total_semua_tagihan) * 100, 1) : 0;

// ambil riwayat pembayaran (FIX: pakai tanggal_pembayaran)
$query_riwayat = mysqli_query($koneksi,"
SELECT p.*, t.bulan 
FROM pembayaran p
LEFT JOIN tagihan t ON p.id_tagihan = t.id_tagihan
WHERE p.id_siswa='$id_siswa'
ORDER BY p.tanggal_pembayaran DESC
LIMIT 10
");

// cek tagihan paling mendesak (paling lama)
$query_mendesak = mysqli_query($koneksi,"
SELECT * FROM tagihan
WHERE id_siswa='$id_siswa' AND status='Belum'
ORDER BY tanggal_tagihan ASC
LIMIT 1
");
$tagihan_mendesak = mysqli_fetch_array($query_mendesak);

// notifikasi sukses pembayaran
$notif = $_SESSION['notif'] ?? '';
unset($_SESSION['notif']);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - <?= $siswa['nama_siswa']; ?></title>
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .border-left-info { border-left: 4px solid #36b9cc !important; }
        .border-left-warning { border-left: 4px solid #f6c23e !important; }
        .border-left-primary { border-left: 4px solid #4e73df !important; }
        .progress-sm { height: 8px; }
        .table-hover tbody tr:hover { background-color: #f8f9fc; }
        .badge-bayar { cursor: pointer; }
        .card-header { background-color: #f8f9fc; border-bottom: 1px solid #e3e6f0; }
    </style>
</head>

<body class="bg-light">

<div class="container mt-4 mb-5">

    <!-- HEADER -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex align-items-center">
                    <div class="mr-4">
                        <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center" 
                             style="width: 60px; height: 60px;">
                            <i class="fas fa-user text-white fa-2x"></i>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-primary mb-1">Dashboard Siswa</h3>
                        <h5 class="mb-1"><?= $siswa['nama_siswa']; ?></h5>
                        <p class="mb-0 text-muted">
                            <i class="fas fa-id-card mr-1"></i> NIK: <?= $siswa['nik']; ?> | 
                            <i class="fas fa-graduation-cap mr-1"></i> Kelas: <?= $siswa['kelas']; ?>
                        </p>
                    </div>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="cetak_laporan.php" class="btn btn-info mr-2" target="_blank">
                        <i class="fas fa-print mr-1"></i> Cetak Laporan
                    </a>
                    <a href="logout.php" class="btn btn-danger">
                        <i class="fas fa-sign-out-alt mr-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- NOTIFIKASI -->
    <?php if($notif): ?>
    <div class="alert alert-success alert-dismissible fade show shadow" role="alert">
        <i class="fas fa-check-circle mr-2"></i> <?= $notif; ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <?php endif; ?>

    <!-- ALERT TUNGGAKAN MENDESAK -->
    <?php if($tagihan_mendesak): ?>
    <div class="alert alert-warning shadow-sm" role="alert">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        <strong>Perhatian!</strong> Anda memiliki tagihan <strong><?= $tagihan_mendesak['bulan']; ?></strong> 
        sebesar <strong>Rp <?= number_format($tagihan_mendesak['jumlah_tagihan'],0,',','.'); ?></strong> 
        yang belum dibayar. 
        <a href="bayar.php?id=<?= $tagihan_mendesak['id_tagihan']; ?>" class="alert-link">Bayar sekarang</a>.
    </div>
    <?php endif; ?>

    <!-- RINGKASAN STATISTIK -->
    <div class="row mb-4">

        <!-- Total Semua Tagihan -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Tagihan SPP
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp <?= number_format($total_semua_tagihan,0,',','.'); ?>
                            </div>
                            <small class="text-muted"><?= $total_bulan; ?> bulan</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Tunggakan -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Total Tunggakan
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                Rp <?= number_format($total_tunggakan,0,',','.'); ?>
                            </div>
                            <small class="text-danger"><?= $jumlah_tunggakan; ?> bulan belum lunas</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Pembayaran -->
        <div class="col-xl-3 col-md-6 mb-3">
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
                            <small class="text-success"><?= $jumlah_bayar; ?> kali pembayaran</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Persentase Pembayaran -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Progress Pembayaran
                            </div>
                            <div class="row no-gutters align-items-center">
                                <div class="col-auto">
                                    <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800"><?= $persentase; ?>%</div>
                                </div>
                                <div class="col">
                                    <div class="progress progress-sm mr-2">
                                        <div class="progress-bar bg-info" role="progressbar" 
                                             style="width: <?= $persentase; ?>%" 
                                             aria-valuenow="<?= $persentase; ?>" 
                                             aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted">dari total tagihan</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-percentage fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- CHART DAN RIWAYAT -->
    <div class="row mb-4">
        
        <!-- Chart Ringkasan -->
        <div class="col-lg-5 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-chart-pie mr-2"></i>Ringkasan Keuangan
                    </h6>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <div style="width: 280px; height: 280px;">
                        <canvas id="chartRingkasan"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Pembayaran Terakhir -->
        <div class="col-lg-7 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-success">
                        <i class="fas fa-history mr-2"></i>Riwayat Pembayaran Terakhir
                    </h6>
                    <a href="riwayat_pembayaran.php" class="btn btn-sm btn-outline-success">Lihat Semua</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>No</th>
                                    <th>Bulan</th>
                                    <th>Tanggal Bayar</th>
                                    <th>Jumlah</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $no = 1;
                            if(mysqli_num_rows($query_riwayat) > 0){
                                while($r = mysqli_fetch_array($query_riwayat)){
                                    // FIX: pakai tanggal_pembayaran
                                    $tgl = $r['tanggal_pembayaran'] ?? '-';
                                    if($tgl != '-' && strtotime($tgl)){
                                        $tgl = date('d/m/Y', strtotime($tgl));
                                    }
                            ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= $r['bulan'] ?? '-'; ?></td>
                                    <td><?= $tgl; ?></td>
                                    <td>Rp <?= number_format($r['jumlah'],0,',','.'); ?></td>
                                    <td>
                                        <a href="kwitansi.php?id=<?= $r['id_pembayaran']; ?>" 
                                           class="btn btn-sm btn-primary" target="_blank">
                                            <i class="fas fa-file-invoice"></i> Kwitansi
                                        </a>
                                    </td>
                                </tr>
                            <?php
                                }
                            } else {
                            ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        Belum ada riwayat pembayaran
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- TABEL TAGIHAN LENGKAP -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap">
            <h5 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-list mr-2"></i>Riwayat Tagihan SPP
            </h5>
            <div class="mt-2 mt-md-0">
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-primary active" onclick="filterTagihan('semua')">Semua</button>
                    <button type="button" class="btn btn-outline-danger" onclick="filterTagihan('belum')">Belum Lunas</button>
                    <button type="button" class="btn btn-outline-success" onclick="filterTagihan('lunas')">Lunas</button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="tabelTagihan">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th width="5%">No</th>
                            <th>Bulan</th>
                            <th>Tanggal Tagihan</th>
                            <th>Jumlah Tagihan</th>
                            <th width="12%">Status</th>
                            <th width="15%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $no = 1;
                    mysqli_data_seek($query_tagihan, 0);
                    if(mysqli_num_rows($query_tagihan) > 0){
                        while($d = mysqli_fetch_array($query_tagihan)){
                    ?>
                        <tr data-status="<?= $d['status'] == 'Lunas' ? 'lunas' : 'belum'; ?>">
                            <td><?= $no++; ?></td>
                            <td><?= $d['bulan']; ?></td>
                            <td><?= date('d F Y', strtotime($d['tanggal_tagihan'])); ?></td>
                            <td>Rp <?= number_format($d['jumlah_tagihan'],0,',','.'); ?></td>
                            <td class="text-center">
                                <?php if($d['status'] == 'Lunas'){ ?>
                                    <span class="badge badge-success px-3 py-2">
                                        <i class="fas fa-check mr-1"></i> Lunas
                                    </span>
                                <?php } else { ?>
                                    <span class="badge badge-danger px-3 py-2">
                                        <i class="fas fa-clock mr-1"></i> Belum Lunas
                                    </span>
                                <?php } ?>
                            </td>
                            <td class="text-center">
                                <?php if($d['status'] != 'Lunas'){ ?>
                                    <a href="bayar.php?id=<?= $d['id_tagihan']; ?>" 
                                       class="btn btn-sm btn-success badge-bayar">
                                        <i class="fas fa-credit-card mr-1"></i> Bayar
                                    </a>
                                <?php } else { ?>
                                    <a href="kwitansi.php?id_tagihan=<?= $d['id_tagihan']; ?>" 
                                       class="btn btn-sm btn-primary" target="_blank">
                                        <i class="fas fa-print mr-1"></i> Kwitansi
                                    </a>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php
                        }
                    } else {
                    ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fas fa-inbox fa-3x mb-3 d-block text-gray-300"></i>
                                <h5>Tidak ada data tagihan</h5>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                    <tfoot class="bg-light font-weight-bold">
                        <tr>
                            <td colspan="3" class="text-right">Total Tunggakan:</td>
                            <td colspan="3" class="text-danger">
                                Rp <?= number_format($total_tunggakan,0,',','.'); ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <div class="text-center mt-4 mb-3 text-muted">
        <small>
            <i class="fas fa-school mr-1"></i> Sistem Pembayaran SPP | 
            <?= date('Y'); ?> 
        </small>
    </div>

</div>

<script src="vendor/jquery/jquery.min.js"></script>
<script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<script>
// Chart Ringkasan Keuangan
var ctx = document.getElementById('chartRingkasan').getContext('2d');
var chartRingkasan = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Sudah Dibayar', 'Tunggakan'],
        datasets: [{
            data: [<?= $total_bayar; ?>, <?= $total_tunggakan; ?>],
            backgroundColor: ['#1cc88a', '#e74a3b'],
            hoverBackgroundColor: ['#17a673', '#d43f3a'],
            hoverBorderColor: "rgba(234, 236, 244, 1)",
        }],
    },
    options: {
        maintainAspectRatio: false,
        tooltips: {
            backgroundColor: "rgb(255,255,255)",
            bodyFontColor: "#858796",
            borderColor: '#dddfeb',
            borderWidth: 1,
            xPadding: 15,
            yPadding: 15,
            displayColors: true,
            caretPadding: 10,
            callbacks: {
                label: function(tooltipItem, data) {
                    var value = data.datasets[0].data[tooltipItem.index];
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                }
            }
        },
        legend: {
            display: true,
            position: 'bottom'
        },
        cutoutPercentage: 70,
    },
});

// Filter Tagihan
function filterTagihan(status) {
    var rows = document.querySelectorAll('#tabelTagihan tbody tr');
    var buttons = document.querySelectorAll('.btn-group .btn');
    
    buttons.forEach(function(btn) {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    rows.forEach(function(row) {
        if (status === 'semua') {
            row.style.display = '';
        } else {
            if (row.getAttribute('data-status') === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
}

// Auto close alert
setTimeout(function() {
    $('.alert').alert('close');
}, 5000);
</script>

</body>
</html>
