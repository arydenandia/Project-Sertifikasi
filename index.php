<?php
include 'config.php';

// LOGIKA REDIRECT JIKA SUDAH LOGIN
if(isset($_SESSION['login'])) {
    $role_info = getRole($conn, $_SESSION['username']);
    
    if($role_info == 'admin') {
        header("location: dashboard_admin.php");
        exit; // Penting: Hentikan eksekusi script setelah redirect
    } else {
        header("location: dashboard_peminjam.php");
        exit; // Penting: Hentikan eksekusi script setelah redirect
    }
}

// LOGIKA PROSES LOGIN
if(isset($_POST['login'])) {
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = md5($_POST['password']);
    
    $query = mysqli_query($conn, "SELECT * FROM pengguna WHERE username='$user' AND password='$pass'");
    if(mysqli_num_rows($query) > 0) {
        $_SESSION['login'] = true;
        $_SESSION['username'] = $user;
        
        $role_info = getRole($conn, $user);
        if($role_info == 'admin') {
            header("location: dashboard_admin.php");
            exit;
        } else {
            header("location: dashboard_peminjam.php");
            exit;
        }
    } else {
        $error = "Username atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Sanggar</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <!-- Sisi Kiri: Branding (Background Foto) -->
        <div class="login-brand">
            <h1>- SANGGAR MANIKASANTI -</h1>
            <p>Sistem Informasi Manajemen Inventaris dan Peminjaman Barang.</p>
        </div>

        <!-- Sisi Kanan: Form -->
        <div class="login-form-side">
            <div class="login-box">
                <h2>Selamat Datang</h2>
                <p>Silakan masuk ke akun Anda</p>
                
                <?php if(isset($error)) echo "<div class='alert error'>$error</div>"; ?>
                
                <form method="POST">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Masukkan username" required>
                    
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                    
                    <button type="submit" name="login">MASUK</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>