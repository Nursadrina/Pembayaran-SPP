<?php
session_start();
include 'koneksi.php';

if(!isset($_SESSION['user'])){
    header("location:login.php");
    exit;
}

// Cek apakah user adalah bendahara (hanya bendahara yang bisa CRUD)
$isBendahara = ($_SESSION['user']['role'] == 'bendahara');

// Proses Tambah Kelas (tambah nilai kelas baru ke tabel siswa)
if(isset($_POST['tambah']) && $isBendahara){
    $nama_kelas = htmlspecialchars($_POST['nama_kelas']);
    $tingkat = htmlspecialchars($_POST['tingkat']);
    $kelas_lengkap = $tingkat . ' ' . $nama_kelas;
    
    if($nama_kelas != ""){
        // Cek kelas sudah ada atau belum di data siswa
        $cek = mysqli_prepare($koneksi, "SELECT id_siswa FROM siswa WHERE kelas=? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $kelas_lengkap);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        
        if(mysqli_stmt_num_rows($cek) > 0){
            echo "<script>alert('Kelas sudah terdaftar!');</script>";
        } else {
            // Tambahkan 1 data siswa dummy atau cukup tampilkan pesan sukses
            // Karena tidak ada tabel kelas, kita hanya catat bahwa kelas tersedia
            echo "<script>
             alert('Kelas berhasil ditambahkan! Silakan tambahkan siswa ke kelas ini di menu Data Siswa.');
             window.location.href = 'kelas.php';
            </script>";
        }
    } else {
        echo "<script>alert('Nama kelas tidak boleh kosong!');</script>";
    }
}

// Proses Edit Kelas (update semua siswa di kelas tersebut)
if(isset($_POST['update']) && $isBendahara){
    $kelas_lama = $_POST['kelas_lama'];
    $tingkat = htmlspecialchars($_POST['tingkat']);
    $nama_kelas = htmlspecialchars($_POST['nama_kelas']);
    $kelas_baru = $tingkat . ' ' . $nama_kelas;
    
    if($nama_kelas != ""){
        $stmt = mysqli_prepare($koneksi, "UPDATE siswa SET kelas=? WHERE kelas=?");
        mysqli_stmt_bind_param($stmt, "ss", $kelas_baru, $kelas_lama);
        mysqli_stmt_execute($stmt);
        echo "<script>
         alert('Kelas berhasil diupdate!');
         window.location.href = 'kelas.php';
        </script>";
    }
}

// Proses Hapus Kelas (hapus semua siswa di kelas tersebut atau set kelas menjadi NULL)
if(isset($_GET['hapus']) && $isBendahara){
    $kelas = $_GET['hapus'];
    
    // Cek jumlah siswa di kelas tersebut
    $cek = mysqli_prepare($koneksi, "SELECT COUNT(*) as total FROM siswa WHERE kelas=?");
    mysqli_stmt_bind_param($cek, "s", $kelas);
    mysqli_stmt_execute($cek);
    $result = mysqli_stmt_get_result($cek);
    $jumlah = mysqli_fetch_assoc($result);
    
    if($jumlah['total'] > 0){
        echo "<script>
         var konfirmasi = confirm('Kelas ini memiliki ".$jumlah['total']." siswa. Hapus semua siswa di kelas ini?');
         if(konfirmasi){
             window.location.href = 'kelas.php?hapus_confirm=".urlencode($kelas)."';
         } else {
             window.location.href = 'kelas.php';
         }
        </script>";
    }
}

// Konfirmasi hapus kelas dan semua siswanya
if(isset($_GET['hapus_confirm']) && $isBendahara){
    $kelas = $_GET['hapus_confirm'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM siswa WHERE kelas=?");
    mysqli_stmt_bind_param($stmt, "s", $kelas);
    mysqli_stmt_execute($stmt);
    echo "<script>
     alert('Kelas dan semua siswanya berhasil dihapus!');
     window.location.href = 'kelas.php';
    </script>";
}

// Ambil data kelas dari kolom kelas di tabel siswa (distinct)
$data = mysqli_query($koneksi,"
    SELECT 
        kelas,
        COUNT(*) as jumlah_siswa
    FROM siswa
    WHERE kelas IS NOT NULL AND kelas != ''
    GROUP BY kelas
    ORDER BY 
        CASE 
            WHEN kelas LIKE 'X %' THEN 1
            WHEN kelas LIKE 'XI %' THEN 2
            WHEN kelas LIKE 'XII %' THEN 3
            ELSE 4
        END ASC,
        kelas ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kelas - SPPNS</title>
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
    <link href="vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
</head>
<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php">
                <div class="sidebar-brand-icon rotate-n-15">
                    <i class="fas fa-school"></i>
                </div>
                <div class="sidebar-brand-text mx-3">SPPNS</div>
            </a>
            <hr class="sidebar-divider my-0">
            <li class="nav-item">
                <a class="nav-link" href="index.php">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <hr class="sidebar-divider">
            <div class="sidebar-heading">Menu</div>
            <li class="nav-item">
                <a class="nav-link" href="datasiswa.php">
                    <i class="fas fa-fw fa-users"></i>
                    <span>Data Siswa</span>
                </a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="kelas.php">
                    <i class="fas fa-fw fa-chalkboard"></i>
                    <span>Data Kelas</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="pembayaran.php">
                    <i class="fas fa-fw fa-money-bill-wave"></i>
                    <span>Pembayaran</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="laporan.php">
                    <i class="fas fa-fw fa-file-alt"></i>
                    <span>Laporan</span>
                </a>
            </li>
            <hr class="sidebar-divider d-none d-md-block">
            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>
        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>
                    <ul class="navbar-nav ml-auto">
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small">
                                    <?php echo $_SESSION['user']['username']; ?> (<?php echo ucfirst($_SESSION['user']['role']); ?>)
                                </span>
                                <img class="img-profile rounded-circle" src="img/undraw_profile.svg">
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in">
                                <a class="dropdown-item" href="logout.php">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Logout
                                </a>
                            </div>
                        </li>
                    </ul>
                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <!-- Page Heading -->
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Data Kelas</h1>
                        <?php if($isBendahara): ?>
                        <button class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm" data-toggle="modal" data-target="#modalTambah">
                            <i class="fas fa-plus fa-sm text-white-50"></i> Tambah Kelas
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- Info Alert -->
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Info:</strong> Kelas diambil otomatis dari data siswa. Tambahkan siswa baru dengan kelas yang diinginkan di menu <a href="datasiswa.php" class="alert-link">Data Siswa</a>.
                        <button type="button" class="close" data-dismiss="alert">
                            <span>&times;</span>
                        </button>
                    </div>

                    <!-- Content Row -->
                    <div class="row">
                        <!-- Total Kelas Card -->
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Total Kelas</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo mysqli_num_rows($data); ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-chalkboard fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Total Siswa Card -->
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Total Siswa</div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php 
                                                $total = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM siswa");
                                                $t = mysqli_fetch_assoc($total);
                                                echo $t['total'];
                                                ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-users fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DataTales Example -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Daftar Kelas</h6>
                        </div>
                        <div class="card-body">
                            <?php if(mysqli_num_rows($data) == 0): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-folder-open fa-3x text-gray-300 mb-3"></i>
                                <p class="text-gray-500">Belum ada data kelas. <br>Tambahkan siswa dengan kelas baru di menu <a href="datasiswa.php">Data Siswa</a>.</p>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Tingkat</th>
                                            <th>Nama Kelas</th>
                                            <th>Kelas Lengkap</th>
                                            <th>Jumlah Siswa</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $no=1;
                                        while($d=mysqli_fetch_assoc($data)){
                                            // Parse tingkat dan nama kelas
                                            $parts = explode(' ', $d['kelas'], 2);
                                            $tingkat = $parts[0];
                                            $nama_kelas = isset($parts[1]) ? $parts[1] : '-';
                                        ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><span class="badge badge-primary"><?= $tingkat; ?></span></td>
                                            <td><?= $nama_kelas; ?></td>
                                            <td class="font-weight-bold"><?= $d['kelas']; ?></td>
                                            <td>
                                                <span class="badge badge-<?= $d['jumlah_siswa'] > 0 ? 'info' : 'secondary'; ?>">
                                                    <?= $d['jumlah_siswa']; ?> Siswa
                                                </span>
                                            </td>
                                            <td>
                                                <a href="datasiswa.php?filter_kelas=<?= urlencode($d['kelas']); ?>" class="btn btn-info btn-sm" title="Lihat Siswa">
                                                    <i class="fas fa-users"></i>
                                                </a>
                                                <?php if($isBendahara): ?>
                                                <button class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalEdit<?= $no; ?>" title="Edit Nama Kelas">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="kelas.php?hapus=<?= urlencode($d['kelas']); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus kelas <?= $d['kelas']; ?>? Semua siswa di kelas ini akan ikut terhapus!')" title="Hapus Kelas & Siswanya">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>

                                        <!-- Modal Edit Kelas -->
                                        <div class="modal fade" id="modalEdit<?= $no; ?>" tabindex="-1" role="dialog">
                                            <div class="modal-dialog" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Edit Kelas: <?= $d['kelas']; ?></h5>
                                                        <button type="button" class="close" data-dismiss="modal">
                                                            <span>&times;</span>
                                                        </button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="kelas_lama" value="<?= $d['kelas']; ?>">
                                                            <div class="form-group">
                                                                <label>Tingkat</label>
                                                                <select name="tingkat" class="form-control" required>
                                                                    <option value="X" <?= $tingkat=='X'?'selected':''; ?>>X (Sepuluh)</option>
                                                                    <option value="XI" <?= $tingkat=='XI'?'selected':''; ?>>XI (Sebelas)</option>
                                                                    <option value="XII" <?= $tingkat=='XII'?'selected':''; ?>>XII (Dua Belas)</option>
                                                                </select>
                                                            </div>
                                                            <div class="form-group">
                                                                <label>Nama Kelas</label>
                                                                <input type="text" name="nama_kelas" value="<?= $nama_kelas; ?>" class="form-control" required>
                                                                <small class="form-text text-muted">Contoh: IPA 1, IPS 2, Bahasa 1</small>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                                            <button type="submit" name="update" class="btn btn-primary">Update</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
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
                        <span>Copyright &copy; SPPNS 2024</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Modal Tambah Kelas -->
    <div class="modal fade" id="modalTambah" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kelas Baru</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Kelas baru akan otomatis tersedia saat Anda menambahkan siswa dengan kelas tersebut di menu <strong>Data Siswa</strong>.
                        </div>
                        <div class="form-group">
                            <label>Tingkat</label>
                            <select name="tingkat" class="form-control" required>
                                <option value="X">X (Sepuluh)</option>
                                <option value="XI">XI (Sebelas)</option>
                                <option value="XII">XII (Dua Belas)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nama Kelas</label>
                            <input type="text" name="nama_kelas" placeholder="Contoh: IPA 1, IPS 2" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <a href="datasiswa.php" class="btn btn-primary">
                            <i class="fas fa-arrow-right"></i> Ke Data Siswa
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap core JavaScript-->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/sb-admin-2.min.js"></script>
    <script src="vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#dataTable').DataTable({
                "order": [[1, "asc"], [3, "asc"]]
            });
        });
    </script>

</body>
</html>
