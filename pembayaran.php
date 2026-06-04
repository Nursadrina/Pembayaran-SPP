<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user'])){
    header("location:login.php");
    exit;
}

$guru = $_SESSION['user']['id_guru'];
$nama_guru = $_SESSION['user']['nama_guru'];
$role = isset($_SESSION['user']['status']) ? $_SESSION['user']['status'] : 'petugas';

// ============================================
// PROSES PEMBAYARAN DENGAN CICILAN
// ============================================
if(isset($_POST['simpan'])){
    $id_siswa = $_POST['id_siswa'];
    $id_tagihan = $_POST['id_tagihan'];
    $jumlah_dibayar = $_POST['jumlah_dibayar'];

    // Ambil data tagihan
    $tagihan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tagihan WHERE id_tagihan='$id_tagihan'"));
    
    if(!$tagihan){
        echo "<script>alert('Tagihan tidak ditemukan!'); location='pembayaran.php';</script>";
        exit;
    }

    if($tagihan['status'] == 'Lunas'){
        echo "<script>alert('Tagihan sudah lunas!'); location='pembayaran.php';</script>";
        exit;
    }

    $jumlah_tagihan = $tagihan['jumlah_tagihan'];
    
    // Hitung total sudah dibayar sebelumnya
    $sudah_dibayar = mysqli_fetch_assoc(mysqli_query($koneksi, "
        SELECT SUM(jumlah) as total FROM pembayaran WHERE id_tagihan='$id_tagihan'
    "));
    $total_sudah_dibayar = $sudah_dibayar['total'] ?? 0;
    
    // Hitung sisa yang harus dibayar
    $sisa_sekarang = $jumlah_tagihan - $total_sudah_dibayar;
    
    // Validasi
    if($jumlah_dibayar > $sisa_sekarang){
        echo "<script>alert('Jumlah bayar melebihi sisa tagihan! Sisa: Rp ".number_format($sisa_sekarang,0,',','.')."'); location='pembayaran.php';</script>";
        exit;
    }

    // Insert pembayaran
    mysqli_query($koneksi, "
        INSERT INTO pembayaran(tanggal_pembayaran, jumlah, id_siswa, id_guru, id_tagihan)
        VALUES(CURDATE(), '$jumlah_dibayar', '$id_siswa', '$guru', '$id_tagihan')
    ");
    
    // Hitung total bayar setelah pembayaran ini
    $total_dibayar_baru = $total_sudah_dibayar + $jumlah_dibayar;
    $sisa_baru = $jumlah_tagihan - $total_dibayar_baru;
    
    // Update status - HANYA 'Belum' atau 'Lunas' (sesuai database)
    if($sisa_baru <= 0){
        mysqli_query($koneksi, "UPDATE tagihan SET status='Lunas' WHERE id_tagihan='$id_tagihan'");
        $pesan = "Pembayaran LUNAS! Rp ".number_format($jumlah_dibayar,0,',','.')." diterima.";
    } else {
        // Status tetap 'Belum' tapi sudah ada pembayaran (cicilan)
        // Tidak perlu UPDATE status karena tetap 'Belum'
        $pesan = "Pembayaran tercatat! Rp ".number_format($jumlah_dibayar,0,',','.')." diterima. Sisa tunggakan: Rp ".number_format($sisa_baru,0,',','.').".";
    }
    
    echo "<script>alert('$pesan'); location='pembayaran.php';</script>";
}

// ============================================
// PROSES TAMBAH TAGIHAN BARU
// ============================================
if(isset($_POST['tambah_tagihan'])){
    $id_siswa = $_POST['id_siswa'];
    $bulan = $_POST['bulan'];
    $jumlah_tagihan = $_POST['jumlah_tagihan'];
    $tanggal_tagihan = $_POST['tanggal_tagihan'];
    
    $cek = mysqli_query($koneksi, "SELECT id_tagihan FROM tagihan WHERE id_siswa='$id_siswa' AND bulan='$bulan'");
    
    if(mysqli_num_rows($cek) > 0){
        echo "<script>alert('Tagihan untuk siswa ini di bulan $bulan sudah ada!'); location='pembayaran.php';</script>";
    } else {
        mysqli_query($koneksi, "
            INSERT INTO tagihan(tanggal_tagihan, bulan, jumlah_tagihan, status, id_siswa)
            VALUES('$tanggal_tagihan', '$bulan', '$jumlah_tagihan', 'Belum', '$id_siswa')
        ");
        echo "<script>alert('Tagihan berhasil ditambahkan!'); location='pembayaran.php';</script>";
    }
}

// ============================================
// PROSES HAPUS TAGIHAN
// ============================================
if(isset($_GET['hapus_tagihan'])){
    $id = $_GET['hapus_tagihan'];
    $cek = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT status FROM tagihan WHERE id_tagihan='$id'"));
    
    if($cek['status'] == 'Lunas'){
        echo "<script>alert('Tagihan sudah lunas, tidak bisa dihapus!'); location='pembayaran.php';</script>";
    } else {
        mysqli_query($koneksi, "DELETE FROM pembayaran WHERE id_tagihan='$id'");
        mysqli_query($koneksi, "DELETE FROM tagihan WHERE id_tagihan='$id'");
        echo "<script>alert('Tagihan berhasil dihapus!'); location='pembayaran.php';</script>";
    }
}

// ============================================
// AMBIL DATA
// ============================================

$data_siswa = mysqli_query($koneksi, "SELECT id_siswa, nama_siswa, kelas FROM siswa ORDER BY nama_siswa ASC");

// Tagihan yang belum lunas (status 'Belum' tapi bisa sudah ada cicilan)
$data = mysqli_query($koneksi,"
    SELECT t.*, s.nama_siswa, s.kelas,
        COALESCE((SELECT SUM(jumlah) FROM pembayaran WHERE id_tagihan=t.id_tagihan), 0) as total_dibayar
    FROM tagihan t
    JOIN siswa s ON s.id_siswa = t.id_siswa
    WHERE t.status = 'Belum'
    ORDER BY s.nama_siswa ASC, FIELD(t.bulan, 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember')
");

// Semua tagihan
$semua_tagihan = mysqli_query($koneksi,"
    SELECT t.*, s.nama_siswa, s.kelas,
        COALESCE((SELECT SUM(jumlah) FROM pembayaran WHERE id_tagihan=t.id_tagihan), 0) as total_dibayar
    FROM tagihan t
    JOIN siswa s ON s.id_siswa = t.id_siswa
    ORDER BY t.id_tagihan DESC
    LIMIT 100
");

// Riwayat pembayaran
$riwayat = mysqli_query($koneksi,"
    SELECT p.*, s.nama_siswa, s.kelas, t.bulan, t.jumlah_tagihan, g.nama_guru 
    FROM pembayaran p
    JOIN siswa s ON s.id_siswa = p.id_siswa
    JOIN tagihan t ON t.id_tagihan = p.id_tagihan
    JOIN guru g ON g.id_guru = p.id_guru
    ORDER BY p.id_pembayaran DESC
    LIMIT 50
");

// Statistik
$total_tagihan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tagihan WHERE status='Belum'"));
$total_lunas = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tagihan WHERE status='Lunas'"));
$total_belum = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah_tagihan) as total FROM tagihan WHERE status='Belum'"));
$total_sudah = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(jumlah) as total FROM pembayaran"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran SPP - SPPNS</title>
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
            <li class="nav-item active"><a class="nav-link" href="pembayaran.php"><i class="fas fa-fw fa-money-bill-wave"></i><span>Pembayaran</span></a></li>
            <li class="nav-item"><a class="nav-link" href="laporan.php"><i class="fas fa-fw fa-file-alt"></i><span>Laporan</span></a></li>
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
                        <h1 class="h3 mb-0 text-gray-800">Pembayaran SPP</h1>
                        <button class="btn btn-primary btn-sm shadow-sm" data-toggle="modal" data-target="#modalTambahTagihan">
                            <i class="fas fa-plus fa-sm text-white-50"></i> Tambah Tagihan
                        </button>
                    </div>

                    <!-- Statistik -->
                    <div class="row">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Belum Lunas</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_tagihan['total'] ?? 0; ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-clock fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Tagihan Lunas</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_lunas['total'] ?? 0; ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-check-circle fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-danger shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Total Tunggakan</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?php echo number_format($total_belum['total'] ?? 0,0,',','.'); ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-money-bill-wave fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Diterima</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">Rp <?php echo number_format($total_sudah['total'] ?? 0,0,',','.'); ?></div>
                                        </div>
                                        <div class="col-auto"><i class="fas fa-wallet fa-2x text-gray-300"></i></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- INPUT PEMBAYARAN -->
                    <div class="card shadow mb-4 border-left-primary">
                        <div class="card-header py-3 bg-primary text-white">
                            <h6 class="m-0 font-weight-bold"><i class="fas fa-hand-holding-usd mr-2"></i>Input Pembayaran - Bendahara Menerima Uang</h6>
                        </div>
                        <div class="card-body">
                            <?php if(mysqli_num_rows($data) == 0): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <p class="text-gray-500">Tidak ada tagihan yang menunggu pembayaran.</p>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>Bulan</th>
                                            <th>Tagihan (Rp)</th>
                                            <th>Sudah Dibayar</th>
                                            <th>Sisa</th>
                                            <th>Input Jumlah Diterima</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no=1; while($d=mysqli_fetch_assoc($data)){ 
                                            $sisa = $d['jumlah_tagihan'] - $d['total_dibayar'];
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td class="font-weight-bold text-primary"><?php echo $d['nama_siswa']; ?></td>
                                            <td><span class="badge badge-secondary"><?php echo $d['kelas']; ?></span></td>
                                            <td><span class="badge badge-info"><?php echo $d['bulan']; ?></span></td>
                                            <td class="text-right font-weight-bold">Rp <?php echo number_format($d['jumlah_tagihan'],0,',','.'); ?></td>
                                            <td class="text-right text-success">Rp <?php echo number_format($d['total_dibayar'],0,',','.'); ?></td>
                                            <td class="text-right font-weight-bold text-danger">Rp <?php echo number_format($sisa,0,',','.'); ?></td>
                                            <td>
                                                <form method="POST" id="formBayar<?php echo $d['id_tagihan']; ?>">
                                                    <input type="hidden" name="id_siswa" value="<?php echo $d['id_siswa']; ?>">
                                                    <input type="hidden" name="id_tagihan" value="<?php echo $d['id_tagihan']; ?>">
                                                    <div class="input-group input-group-sm">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">Rp</span>
                                                        </div>
                                                        <input type="number" 
                                                               name="jumlah_dibayar" 
                                                               class="form-control" 
                                                               placeholder="<?php echo $sisa; ?>"
                                                               max="<?php echo $sisa; ?>"
                                                               required>
                                                    </div>
                                                </form>
                                            </td>
                                            <td>
                                                <button type="submit" 
                                                        form="formBayar<?php echo $d['id_tagihan']; ?>"
                                                        name="simpan" 
                                                        class="btn btn-success btn-sm btn-block"
                                                        onclick="return confirm('Terima pembayaran dari <?php echo $d['nama_siswa']; ?> untuk bulan <?php echo $d['bulan']; ?>?')">
                                                    <i class="fas fa-check mr-1"></i> Terima
                                                </button>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Kelola Semua Tagihan -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-list mr-2"></i>Kelola Tagihan</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable3" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>Bulan</th>
                                            <th>Tagihan</th>
                                            <th>Dibayar</th>
                                            <th>Sisa</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no3=1; while($t=mysqli_fetch_assoc($semua_tagihan)){ 
                                            $sisa_t = $t['jumlah_tagihan'] - $t['total_dibayar'];
                                        ?>
                                        <tr>
                                            <td><?php echo $no3++; ?></td>
                                            <td><?php echo $t['nama_siswa']; ?></td>
                                            <td><span class="badge badge-secondary"><?php echo $t['kelas']; ?></span></td>
                                            <td><?php echo $t['bulan']; ?></td>
                                            <td class="text-right">Rp <?php echo number_format($t['jumlah_tagihan'],0,',','.'); ?></td>
                                            <td class="text-right text-success">Rp <?php echo number_format($t['total_dibayar'],0,',','.'); ?></td>
                                            <td class="text-right font-weight-bold text-danger">Rp <?php echo number_format($sisa_t,0,',','.'); ?></td>
                                            <td>
                                                <?php if($t['status'] == 'Lunas'): ?>
                                                    <span class="badge badge-success">Lunas</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Belum Lunas</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if($t['status'] != 'Lunas'): ?>
                                                <a href="pembayaran.php?hapus_tagihan=<?php echo $t['id_tagihan']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus tagihan <?php echo $t['bulan']; ?> untuk <?php echo $t['nama_siswa']; ?>?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php else: ?>
                                                <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Riwayat Pembayaran -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success"><i class="fas fa-history mr-2"></i>Riwayat Pembayaran</h6>
                        </div>
                        <div class="card-body">
                            <?php if(mysqli_num_rows($riwayat) == 0): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-gray-300 mb-3"></i>
                                <p class="text-gray-500">Belum ada riwayat pembayaran.</p>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable2" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Tanggal Bayar</th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>Bulan</th>
                                            <th>Jumlah Diterima</th>
                                            <th>Petugas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no2=1; while($r=mysqli_fetch_assoc($riwayat)){ ?>
                                        <tr>
                                            <td><?php echo $no2++; ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($r['tanggal_pembayaran'])); ?></td>
                                            <td class="font-weight-bold"><?php echo $r['nama_siswa']; ?></td>
                                            <td><span class="badge badge-secondary"><?php echo $r['kelas']; ?></span></td>
                                            <td><?php echo $r['bulan']; ?></td>
                                            <td class="text-right font-weight-bold text-success">Rp <?php echo number_format($r['jumlah'],0,',','.'); ?></td>
                                            <td><?php echo $r['nama_guru']; ?></td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>

            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto"><span>Copyright &copy; SPPNS 2024</span></div>
                </div>
            </footer>
        </div>
    </div>

    <!-- MODAL TAMBAH TAGIHAN -->
    <div class="modal fade" id="modalTambahTagihan" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus mr-2"></i>Tambah Tagihan Siswa</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Pilih Siswa <span class="text-danger">*</span></label>
                            <select name="id_siswa" class="form-control" required>
                                <option value="">-- Pilih Siswa --</option>
                                <?php 
                                mysqli_data_seek($data_siswa, 0);
                                while($s = mysqli_fetch_assoc($data_siswa)){ 
                                ?>
                                <option value="<?php echo $s['id_siswa']; ?>">
                                    <?php echo $s['nama_siswa']; ?> (<?php echo $s['kelas']; ?>)
                                </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Bulan <span class="text-danger">*</span></label>
                            <select name="bulan" class="form-control" required>
                                <option value="">-- Pilih Bulan --</option>
                                <option value="Januari">Januari</option>
                                <option value="Februari">Februari</option>
                                <option value="Maret">Maret</option>
                                <option value="April">April</option>
                                <option value="Mei">Mei</option>
                                <option value="Juni">Juni</option>
                                <option value="Juli">Juli</option>
                                <option value="Agustus">Agustus</option>
                                <option value="September">September</option>
                                <option value="Oktober">Oktober</option>
                                <option value="November">November</option>
                                <option value="Desember">Desember</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Jumlah Tagihan (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="jumlah_tagihan" class="form-control" placeholder="Contoh: 150000" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Tagihan <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_tagihan" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_tagihan" class="btn btn-primary">Simpan Tagihan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/sb-admin-2.min.js"></script>
    <script src="vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#dataTable').DataTable();
            $('#dataTable2').DataTable({ "pageLength": 10 });
            $('#dataTable3').DataTable({ "pageLength": 10 });
        });
    </script>
</body>
</html>
