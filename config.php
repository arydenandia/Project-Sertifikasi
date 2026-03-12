<?php
// 1. Mulai Session di paling atas (PENTING)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

 $host = "localhost";
 $user = "root";
 $pass = "";
 $db   = "db_sanggar";

 $conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) { 
    die("Koneksi database gagal: " . mysqli_connect_error()); 
}

/**
 * Fungsi untuk mendapatkan Role dan ID User
 * Return: 'admin' jika pengurus, array['role'=>'peminjam', 'id'=>...] jika peminjam
 */
function getRole($conn, $username) {
    $safe_user = mysqli_real_escape_string($conn, $username);

    // Cek di tabel pengurus (Admin)
    $q_admin = mysqli_query($conn, "SELECT id_pengurus FROM pengurus p JOIN pengguna u ON p.id_pengguna = u.id_pengguna WHERE u.username = '$safe_user'");
    if(mysqli_num_rows($q_admin) > 0) {
        return 'admin';
    }

    // Cek di tabel peminjam
    $q_peminjam = mysqli_query($conn, "SELECT id_peminjam FROM peminjam p JOIN pengguna u ON p.id_pengguna = u.id_pengguna WHERE u.username = '$safe_user'");
    if(mysqli_num_rows($q_peminjam) > 0) {
        $d = mysqli_fetch_array($q_peminjam);
        return ['role' => 'peminjam', 'id' => $d['id_peminjam']];
    }

    return null;
}

/**
 * Fungsi untuk mendapatkan nilai ENUM dari database
 */
function getEnumValues($conn, $table, $column) {
    $result = mysqli_query($conn, "SHOW COLUMNS FROM $table LIKE '$column'");
    if(mysqli_num_rows($result) > 0){
        $row = mysqli_fetch_array($result);
        // Regex mengekstrak isi dalam tanda kurung enum('...')
        preg_match("/^enum\(\'(.*)\'\)$/", $row['Type'], $matches);
        if(isset($matches[1])){
            return explode("','", $matches[1]);
        }
    }
    return [];
}
?>