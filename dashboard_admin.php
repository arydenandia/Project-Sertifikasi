<?php
include 'config.php';

// Otentikasi
if(!isset($_SESSION['login'])) { header("location: index.php"); exit; }
 $role_info = getRole($conn, $_SESSION['username']);
if($role_info !== 'admin') { 
    header("location: dashboard_peminjam.php"); 
    exit; 
}

 $page = isset($_GET['page']) ? $_GET['page'] : 'barang';
 $nama_barang_options = getEnumValues($conn, 'barang', 'nama_barang');
 $jenis_barang_options = getEnumValues($conn, 'barang', 'jenis_barang');
 $msg = "";

// =========================================================
// LOGIKA AKSI ADMIN
// =========================================================

// 1. TAMBAH BARANG
if(isset($_POST['tambah_barang'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis_barang']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi_barang']);
    $jumlah = (int)$_POST['jumlah'];
    
    $gambar_name = 'default.jpg';
    if(isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0){
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $gambar_name = 'brg_'.time().'.'.$ext;
            move_uploaded_file($_FILES['gambar']['tmp_name'], 'img/'.$gambar_name);
        }
    }
    
    mysqli_query($conn, "INSERT INTO barang (nama_barang, jumlah, jenis_barang, lokasi_barang, gambar) VALUES ('$nama', '$jumlah', '$jenis', '$lokasi', '$gambar_name')");
    header("location: dashboard_admin.php?page=barang&msg=success"); exit;
}

// 2. EDIT BARANG
if(isset($_POST['edit_barang'])) {
    $id = (int)$_POST['id_barang'];
    $nama = mysqli_real_escape_string($conn, $_POST['nama_barang']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis_barang']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi_barang']);
    $jumlah = (int)$_POST['jumlah'];
    
    if(isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0){
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if(in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $gambar_name = 'brg_'.time().'.'.$ext;
            move_uploaded_file($_FILES['gambar']['tmp_name'], 'img/'.$gambar_name);
            mysqli_query($conn, "UPDATE barang SET gambar='$gambar_name' WHERE id_barang='$id'");
        }
    }

    mysqli_query($conn, "UPDATE barang SET nama_barang='$nama', jumlah='$jumlah', jenis_barang='$jenis', lokasi_barang='$lokasi' WHERE id_barang='$id'");
    header("location: dashboard_admin.php?page=barang&msg=updated"); exit;
}

// 3. HAPUS BARANG
if(isset($_GET['hapus_barang'])) {
    mysqli_query($conn, "DELETE FROM barang WHERE id_barang='".(int)$_GET['hapus_barang']."'");
    header("location: dashboard_admin.php?page=barang&msg=deleted"); exit;
}

// 4. TAMBAH PEMINJAM
if(isset($_POST['tambah_peminjam'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $telepon = mysqli_real_escape_string($conn, $_POST['no_telepon']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);
    
    $cek = mysqli_query($conn, "SELECT id_pengguna FROM pengguna WHERE username='$username'");
    if(mysqli_num_rows($cek) > 0) {
        $msg = "Error: Username sudah digunakan!";
    } else {
        mysqli_query($conn, "INSERT INTO pengguna (username, password) VALUES ('$username', '$password')");
        $id_pengguna_baru = mysqli_insert_id($conn);
        mysqli_query($conn, "INSERT INTO peminjam (id_pengguna, nama, no_telepon, alamat) VALUES ('$id_pengguna_baru', '$nama', '$telepon', '$alamat')");
        header("location: dashboard_admin.php?page=peminjam&msg=created"); exit;
    }
}

// 5. EDIT AKUN PEMINJAM (FIXED)
if(isset($_POST['edit_peminjam'])) {
    $id_peminjam = (int)$_POST['id_peminjam'];
    $id_pengguna = (int)$_POST['id_pengguna'];
    
    // Data Profil
    $nama = mysqli_real_escape_string($conn, $_POST['nama_edit']);
    $telepon = mysqli_real_escape_string($conn, $_POST['telepon_edit']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat_edit']);
    
    // Data Login
    $username = mysqli_real_escape_string($conn, $_POST['username_edit']);
    $password_baru = $_POST['password_edit'];
    
    // 1. Cek duplikat username (kecuali user itu sendiri)
    $cek_username = mysqli_query($conn, "SELECT id_pengguna FROM pengguna WHERE username='$username' AND id_pengguna != '$id_pengguna'");
    if(mysqli_num_rows($cek_username) > 0) {
        $msg = "Gagal: Username '$username' sudah digunakan akun lain!";
    } else {
        // 2. Update Data Profil
        mysqli_query($conn, "UPDATE peminjam SET nama='$nama', no_telepon='$telepon', alamat='$alamat' WHERE id_peminjam='$id_peminjam'");
        
        // 3. Update Data Login
        $sql_user = "UPDATE pengguna SET username='$username'";
        if(!empty($password_baru)) {
            // Hanya update password jika diisi
            $pass_hash = md5($password_baru);
            $sql_user .= ", password='$pass_hash'";
        }
        $sql_user .= " WHERE id_pengguna='$id_pengguna'";
        mysqli_query($conn, $sql_user);
        
        header("location: dashboard_admin.php?page=peminjam&msg=updated"); exit;
    }
}

// 6. HAPUS PEMINJAM
if(isset($_GET['hapus_peminjam'])) {
    $id_hapus = (int)$_GET['hapus_peminjam'];
    // Ambil id_pengguna sebelum hapus
    $d = mysqli_fetch_array(mysqli_query($conn, "SELECT id_pengguna FROM peminjam WHERE id_peminjam='$id_hapus'"));
    if($d) {
        // Hapus data peminjam
        mysqli_query($conn, "DELETE FROM peminjam WHERE id_peminjam='$id_hapus'");
        // Hapus akun login
        mysqli_query($conn, "DELETE FROM pengguna WHERE id_pengguna='{$d['id_pengguna']}'");
        header("location: dashboard_admin.php?page=peminjam&msg=deleted"); exit;
    }
}

// 7. SETUJUI PINJAM
if(isset($_GET['setujui'])) {
    $id = (int)$_GET['setujui'];
    $d = mysqli_fetch_array(mysqli_query($conn, "SELECT id_barang, jumlah_pinjam FROM peminjaman WHERE id_peminjaman='$id' AND status='Menunggu'"));
    if($d) {
        mysqli_query($conn, "UPDATE barang SET jumlah = jumlah - {$d['jumlah_pinjam']} WHERE id_barang='{$d['id_barang']}'");
        mysqli_query($conn, "UPDATE peminjaman SET status='Disetujui' WHERE id_peminjaman='$id'");
    }
    header("location: dashboard_admin.php?page=peminjaman"); exit;
}

// 8. TOLAK PINJAM
if(isset($_GET['tolak'])) {
    mysqli_query($conn, "UPDATE peminjaman SET status='Ditolak' WHERE id_peminjaman='".(int)$_GET['tolak']."' AND status='Menunggu'");
    header("location: dashboard_admin.php?page=peminjaman"); exit;
}

// 9. SELESAI
if(isset($_GET['selesai'])) {
    $id = (int)$_GET['selesai'];
    $d = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_peminjaman='$id' AND status='Proses Kembali'"));
    if($d) {
        mysqli_query($conn, "UPDATE barang SET jumlah = jumlah + {$d['jumlah_pinjam']} WHERE id_barang='{$d['id_barang']}'");
        mysqli_query($conn, "UPDATE peminjaman SET status='Dikembalikan' WHERE id_peminjaman='$id'");
        mysqli_query($conn, "INSERT INTO pengembalian (id_peminjaman, id_pengurus, id_peminjam, id_barang, tanggal_pengembalian, keterangan) 
                             VALUES ('$id', '1', '{$d['id_peminjam']}', '{$d['id_barang']}', NOW(), 'Dikembalikan')");
    }
    header("location: dashboard_admin.php?page=peminjaman"); exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <nav class="sidebar">
        <div class="sidebar-header"><h2>👨‍💼 Admin</h2></div>
        <ul>
            <li><a href="?page=barang" class="<?= $page=='barang'?'active':'' ?>">📦 Data Barang</a></li>
            <li><a href="?page=peminjam" class="<?= $page=='peminjam'?'active':'' ?>">👥 Peminjam</a></li>
            <li><a href="?page=peminjaman" class="<?= $page=='peminjaman'?'active':'' ?>">📝 Transaksi</a></li>
            <li><a href="logout.php" style="margin-top: auto; color: #d63031;">🚪 Logout</a></li>
        </ul>
    </nav>

    <main class="content">
        <header>
            <h1>Manajemen Sanggar</h1>
            <div class="user-info">👤 <?= htmlspecialchars($_SESSION['username']); ?></div>
        </header>

        <!-- Notifikasi -->
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert success">Operasi berhasil dilakukan.</div>
        <?php endif; ?>
        <?php if($msg != ""): ?>
            <div class="alert error"><?= $msg; ?></div>
        <?php endif; ?>

        <div class="card-area">
            <!-- HALAMAN BARANG -->
            <?php if($page=='barang'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Inventaris Barang</h2>
                    <button onclick="openModal('modalBarang')">+ Tambah Barang</button>
                </div>
                <div class="barang-grid">
                    <?php 
                    $q = mysqli_query($conn, "SELECT * FROM barang");
                    while($d = mysqli_fetch_array($q)):
                        $js_id = $d['id_barang'];
                        $js_nama = htmlspecialchars($d['nama_barang'], ENT_QUOTES);
                        $js_jenis = htmlspecialchars($d['jenis_barang'], ENT_QUOTES);
                        $js_lokasi = htmlspecialchars($d['lokasi_barang'], ENT_QUOTES);
                        $js_jumlah = $d['jumlah'];
                    ?>
                    <div class="barang-card">
                        <img src="img/<?= htmlspecialchars($d['gambar']) ?>" alt="<?= $js_nama ?>">
                        <div class="info">
                            <h3><?= $js_nama ?></h3>
                            <p><?= $js_jenis ?> • Stok: <?= $js_jumlah ?></p>
                            <div class="aksi">
                                <button class="btn-edit" onclick="editBarang('<?= $js_id ?>', '<?= $js_nama ?>', '<?= $js_jenis ?>', '<?= $js_lokasi ?>', '<?= $js_jumlah ?>')">Edit</button>
                                <a href="?page=barang&hapus_barang=<?= $js_id ?>" class="btn-hapus" onclick="return confirm('Hapus?')">Hapus</a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- HALAMAN PEMINJAM -->
            <?php elseif($page=='peminjam'): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Data Peminjam</h2>
                    <button onclick="openModal('modalPeminjam')">+ Tambah Akun</button>
                </div>
                <table>
                    <thead><tr><th>Nama</th><th>Telepon</th><th>Alamat</th><th>Username</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php 
                        $q = mysqli_query($conn, "SELECT p.*, u.username FROM peminjam p JOIN pengguna u ON p.id_pengguna=u.id_pengguna");
                        while($d = mysqli_fetch_array($q)):
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($d['nama']) ?></td>
                            <td><?= htmlspecialchars($d['no_telepon']) ?></td>
                            <td><?= htmlspecialchars($d['alamat']) ?></td>
                            <td><?= htmlspecialchars($d['username']) ?></td>
                            <td class="aksi">
                                <!-- PERBAIKAN: ID & Data dikirim ke JS dengan aman -->
                                <button class="btn-edit" onclick="editPeminjam('<?= $d['id_peminjam'] ?>', '<?= $d['id_pengguna'] ?>', '<?= htmlspecialchars($d['nama'], ENT_QUOTES) ?>', '<?= htmlspecialchars($d['no_telepon'], ENT_QUOTES) ?>', '<?= htmlspecialchars($d['alamat'], ENT_QUOTES) ?>', '<?= htmlspecialchars($d['username'], ENT_QUOTES) ?>')">Edit</button>
                                <a href="?page=peminjam&hapus_peminjam=<?= $d['id_peminjam'] ?>" class="btn-hapus" onclick="return confirm('Hapus akun ini? Data login juga akan terhapus.')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- HALAMAN TRANSAKSI -->
            <?php elseif($page=='peminjaman'): ?>
            <div class="card">
                <div class="card-header"><h2>Permintaan Transaksi</h2></div>
                <table>
                    <thead><tr><th>Peminjam</th><th>Barang</th><th>Jml</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php 
                        $q = mysqli_query($conn, "SELECT p.*, pm.nama as nama_pm, b.nama_barang FROM peminjaman p JOIN peminjam pm ON p.id_peminjam=pm.id_peminjam JOIN barang b ON p.id_barang=b.id_barang ORDER BY p.id_peminjaman DESC");
                        while($d = mysqli_fetch_array($q)):
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($d['nama_pm']) ?></td>
                            <td><?= htmlspecialchars($d['nama_barang']) ?></td>
                            <td><?= $d['jumlah_pinjam'] ?></td>
                            <td><span class="status <?= $d['status'] ?>"><?= $d['status'] ?></span></td>
                            <td>
                                <?php if($d['status']=='Menunggu'): ?>
                                    <a href="?page=peminjaman&setujui=<?= $d['id_peminjaman'] ?>" class="btn-edit" onclick="return confirm('Setujui?')">✔</a>
                                    <a href="?page=peminjaman&tolak=<?= $d['id_peminjaman'] ?>" class="btn-hapus" onclick="return confirm('Tolak?')">✘</a>
                                <?php elseif($d['status']=='Proses Kembali'): ?>
                                    <a href="?page=peminjaman&selesai=<?= $d['id_peminjaman'] ?>" class="btn-kembali" onclick="return confirm('Selesai?')">✔</a>
                                <?php else: ?>
                                    <em>-</em>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- MODAL BARANG -->
<div id="modalBarang" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('modalBarang')">&times;</span>
        <h2>Tambah Barang</h2>
        <form method="POST" enctype="multipart/form-data">
            <label>Nama Barang</label>
            <select name="nama_barang" required><?php foreach($nama_barang_options as $opt) echo "<option value='$opt'>$opt</option>"; ?></select>
            <label>Kategori</label>
            <select name="jenis_barang" required><?php foreach($jenis_barang_options as $opt) echo "<option value='$opt'>$opt</option>"; ?></select>
            <label>Lokasi</label><input type="text" name="lokasi_barang" required>
            <label>Jumlah</label><input type="number" name="jumlah" required>
            <label>Gambar</label><input type="file" name="gambar" accept="image/*">
            <button type="submit" name="tambah_barang">Simpan</button>
        </form>
    </div>
</div>

<!-- MODAL EDIT BARANG -->
<div id="modalEditBarang" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('modalEditBarang')">&times;</span>
        <h2>Edit Barang</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id_barang" id="edit_id_barang">
            <label>Nama Barang</label>
            <select name="nama_barang" id="edit_nama_barang" required><?php foreach($nama_barang_options as $opt) echo "<option value='$opt'>$opt</option>"; ?></select>
            <label>Kategori</label>
            <select name="jenis_barang" id="edit_jenis_barang" required><?php foreach($jenis_barang_options as $opt) echo "<option value='$opt'>$opt</option>"; ?></select>
            <label>Lokasi</label><input type="text" name="lokasi_barang" id="edit_lokasi_barang" required>
            <label>Jumlah</label><input type="number" name="jumlah" id="edit_jumlah" required>
            <label>Ganti Gambar (Opsional)</label><input type="file" name="gambar" accept="image/*">
            <button type="submit" name="edit_barang">Update</button>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH PEMINJAM -->
<div id="modalPeminjam" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('modalPeminjam')">&times;</span>
        <h2>Buat Akun Peminjam</h2>
        <form method="POST">
            <label>Nama Lengkap</label><input type="text" name="nama" required>
            <label>Telepon</label><input type="text" name="no_telepon" required>
            <label>Alamat</label><textarea name="alamat" required></textarea>
            <hr>
            <label>Username Login</label><input type="text" name="username" required>
            <label>Password Login</label><input type="text" name="password" required>
            <button type="submit" name="tambah_peminjam">Buat Akun</button>
        </form>
    </div>
</div>

<!-- MODAL EDIT PEMINJAM (FIXED) -->
<div id="modalEditPeminjam" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('modalEditPeminjam')">&times;</span>
        <h2>Edit Akun Peminjam</h2>
        <form method="POST">
            <!-- Hidden IDs -->
            <input type="hidden" name="id_peminjam" id="edit_id_peminjam">
            <input type="hidden" name="id_pengguna" id="edit_id_pengguna">
            
            <label>Nama Lengkap</label>
            <input type="text" name="nama_edit" id="edit_nama_peminjam" required>
            
            <label>Telepon</label>
            <input type="text" name="telepon_edit" id="edit_telepon_peminjam" required>
            
            <label>Alamat</label>
            <textarea name="alamat_edit" id="edit_alamat_peminjam" required></textarea>
            
            <hr style="margin: 15px 0; border-color: #eee;">
            <h4 style="margin-bottom:10px">Data Login</h4>
            
            <label>Username</label>
            <input type="text" name="username_edit" id="edit_username_peminjam" required>
            
            <label>Password Baru (Kosongkan jika tidak diubah)</label>
<input type="text" name="password_edit" placeholder="Biarkan kosong...">

<button type="submit" name="edit_peminjam">Update Data</button>
</form>
</div></div>

<script src="script.js"></script>
</body>
</html>