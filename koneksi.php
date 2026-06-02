<?php 

$koneksi = mysqli_connect("localhost", "root", "", "spp_ns");

// check conection
if(mysqli_connect_errno()){
    echo "Failed to connect to MySQL: " . mysqli_connect_error();
}
?>