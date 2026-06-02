<?php 
session_start(); 
include 'koneksi.php';

// Jika sudah login, langsung lempar ke index
if (isset($_SESSION['user'])) {
    header("location:index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>SPP Online - Login</title>
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-primary">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-6 col-lg-12 col-md-9">
                <div class="card o-hidden border-0 shadow-lg my-5">
                    <div class="card-body p-0">
                        <div class="p-5">

                            <div class="text-center">
                                <h1 class="h4 text-gray-900 mb-4">Welcome Back!</h1>
                            </div>

                            <?php 
                            if (isset($_POST['login'])) {
                                
                                $username = mysqli_real_escape_string($koneksi, $_POST['username']);
                                $password = md5($_POST['password']);

                                // LOGIN GURU / BENDAHARA
                                $query = "SELECT * FROM guru 
                                          WHERE username='$username' 
                                          AND password='$password'";

                                $data = mysqli_query($koneksi, $query);

                                if (mysqli_num_rows($data) > 0) {

                                    $row = mysqli_fetch_assoc($data);

                                    $_SESSION['user'] = [
                                         'id_guru'   => $row['id_guru'],
                                         'nama_guru' => $row['nama_guru'],
                                         'username'  => $row['username'],
                                         'role'      => $row['status']
                                    ];

                                    echo "<script>
                                            alert('Login berhasil!');
                                            window.location.href='index.php';
                                          </script>";

                                } else {

                                    // LOGIN SISWA
                                    $query_siswa = "SELECT * FROM siswa 
                                                    WHERE nik='$username' 
                                                    AND password='$password'";

                                    $data_siswa = mysqli_query($koneksi, $query_siswa);

                                    if (mysqli_num_rows($data_siswa) > 0) {

                                        $row = mysqli_fetch_assoc($data_siswa);

                                        $_SESSION['user'] = [
                                            'id_siswa'   => $row['id_siswa'],
                                            'nama_siswa' => $row['nama_siswa'],
                                            'nik'        => $row['nik'],
                                            'role'       => 'siswa'
                                        ];

                                        echo "<script>
                                                alert('Login berhasil sebagai siswa');
                                                window.location.href='dashboard_siswa.php';
                                              </script>";

                                    } else {

                                        echo '
                                        <div class="alert alert-danger text-center">
                                            Username / NIK atau Password salah!
                                        </div>';
                                    }
                                }
                            }
                            ?>

                            <form method="POST" class="user">

                                <div class="form-group">
                                    <input type="text" 
                                           name="username" 
                                           class="form-control form-control-user" 
                                           placeholder="Username / NIK" 
                                           required>
                                </div>

                                <div class="form-group">
                                    <input type="password" 
                                           name="password" 
                                           class="form-control form-control-user" 
                                           placeholder="Password" 
                                           required>
                                </div>

                                <button type="submit" 
                                        name="login" 
                                        class="btn btn-primary btn-user btn-block">
                                    Login
                                </button>

                            </form>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>