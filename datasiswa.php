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

// Ambil semua data siswa
$data = mysqli_query($koneksi,"SELECT * FROM siswa ORDER BY id_siswa DESC");

// Proses Edit
if(isset($_POST['update'])){
    $id = $_POST['id_siswa'];
    $nik = htmlspecialchars($_POST['nik']);
    $nama = htmlspecialchars($_POST['nama']);
    $kelas = htmlspecialchars($_POST['kelas']);
    $id_ortu = $_POST['id_ortu'];
    $id_biaya = $_POST['id_biaya'];
    
    if($nik == "" || $nama == "" || $kelas == ""){
        echo "<script>alert('Data tidak boleh kosong!');</script>";
    } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE siswa SET nik=?, nama_siswa=?, kelas=?, id_ortu=?, id_biaya=? WHERE id_siswa=?");
        mysqli_stmt_bind_param($stmt, "sssiii", $nik, $nama, $kelas, $id_ortu, $id_biaya, $id);
        mysqli_stmt_execute($stmt);
        echo "<script>
         alert('Data berhasil diupdate!');
         window.location.href = 'datasiswa.php';
        </script>";
    }
}

// Proses Hapus
if(isset($_GET['hapus'])){
    $id = $_GET['hapus'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM siswa WHERE id_siswa=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    echo "<script>
     alert('Data berhasil dihapus!');
     window.location.href = 'datasiswa.php';
    </script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - SPPNS</title>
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
            <li class="nav-item active">
                <a class="nav-link" href="datasiswa.php">
                    <i class="fas fa-fw fa-users"></i>
                    <span>Data Siswa</span>
                </a>
            </li>
            <li class="nav-item">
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
                                    <?php echo $_SESSION['user']['username']; ?> (Bendahara)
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
                        <h1 class="h3 mb-0 text-gray-800">Data Siswa</h1>
                        <button class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm" data-toggle="modal" data-target="#modalTambah">
                            <i class="fas fa-plus fa-sm text-white-50"></i> Tambah Siswa
                        </button>
                    </div>

                    <!-- DataTales Example -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Daftar Siswa</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>NIK</th>
                                            <th>Nama Siswa</th>
                                            <th>Kelas</th>
                                            <th>ID Ortu</th>
                                            <th>ID Biaya</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        while($d = mysqli_fetch_array($data)){
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo $d['nik']; ?></td>
                                            <td><?php echo $d['nama_siswa']; ?></td>
                                            <td><?php echo $d['kelas']; ?></td>
                                            <td><?php echo $d['id_ortu']; ?></td>
                                            <td><?php echo $d['id_biaya']; ?></td>
                                            <td>
                                                <button class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalEdit<?php echo $d['id_siswa']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="datasiswa.php?hapus=<?php echo $d['id_siswa']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>

                                        <!-- Modal Edit -->
                                        <div class="modal fade" id="modalEdit<?php echo $d['id_siswa']; ?>" tabindex="-1" role="dialog">
                                            <div class="modal-dialog" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Edit Data Siswa</h5>
                                                        <button type="button" class="close" data-dismiss="modal">
                                                            <span>&times;</span>
                                                        </button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id_siswa" value="<?php echo $d['id_siswa']; ?>">
                                                            <input type="text" name="nik" value="<?php echo $d['nik']; ?>" class="form-control mb-2" required>
                                                            <input type="text" name="nama" value="<?php echo $d['nama_siswa']; ?>" class="form-control mb-2" required>
                                                            <input type="text" name="kelas" value="<?php echo $d['kelas']; ?>" class="form-control mb-2" required>
                                                            <input type="number" name="id_ortu" value="<?php echo $d['id_ortu']; ?>" class="form-control mb-2">
                                                            <input type="number" name="id_biaya" value="<?php echo $d['id_biaya']; ?>" class="form-control mb-2">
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

    <!-- Modal Tambah -->
    <div class="modal fade" id="modalTambah" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Data Siswa</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="text" name="nik" placeholder="NIK" class="form-control mb-2" required>
                        <input type="text" name="nama" placeholder="Nama Siswa" class="form-control mb-2" required>
                        <input type="text" name="kelas" placeholder="Kelas" class="form-control mb-2" required>
                        <input type="password" name="password" placeholder="Password" class="form-control mb-2" required>
                        <input type="number" name="id_ortu" placeholder="ID Orang Tua" class="form-control mb-2">
                        <input type="number" name="id_biaya" placeholder="ID Biaya" class="form-control mb-2">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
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
            $('#dataTable').DataTable();
        });
    </script>

<?php
// Proses Simpan (Tambah Data)
if(isset($_POST['simpan'])){
    $nik = htmlspecialchars($_POST['nik']);
    $nama = htmlspecialchars($_POST['nama']);
    $kelas = htmlspecialchars($_POST['kelas']);
    $password = md5($_POST['password']);
    $id_ortu = $_POST['id_ortu'] ? $_POST['id_ortu'] : 0;
    $id_biaya = $_POST['id_biaya'] ? $_POST['id_biaya'] : 0;

    if($nik == "" || $nama == "" || $kelas == "" || $_POST['password'] == ""){
        echo "<script>alert('Data tidak boleh kosong!');</script>";
    } else {
        // Cek NIK sudah ada atau belum
        $cek = mysqli_prepare($koneksi, "SELECT id_siswa FROM siswa WHERE nik=?");
        mysqli_stmt_bind_param($cek, "s", $nik);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        
        if(mysqli_stmt_num_rows($cek) > 0){
            echo "<script>alert('NIK sudah terdaftar!');</script>";
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO siswa(nik, nama_siswa, kelas, password, id_ortu, id_biaya) VALUES(?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssssii", $nik, $nama, $kelas, $password, $id_ortu, $id_biaya);
            mysqli_stmt_execute($stmt);
            echo "<script>
             alert('Data berhasil disimpan!');
             window.location.href = 'datasiswa.php';
            </script>";
        }
    }
}
?>

</body>
</html>
