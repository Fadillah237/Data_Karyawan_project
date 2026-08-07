<?php
session_start();

if(!isset($_SESSION['login'])){
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>

<head>

<title>Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>

<nav class="navbar navbar-dark bg-primary">

<div class="container">

<span class="navbar-brand">

Sistem Data Karyawan

</span>

<a href="../auth/logout.php" class="btn btn-light">

Logout

</a>

</div>

</nav>

<div class="container mt-5">

<div class="alert alert-success">

<h3>Selamat Datang, <?php echo $_SESSION['nama']; ?></h3>

<p>Anda berhasil login.</p>

</div>

</div>

</body>

</html>