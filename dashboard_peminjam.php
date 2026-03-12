<?php
include 'config.php';
if(!isset($_SESSION['login'])) { header("location: index.php"); exit; }

 $role_info = getRole($conn, $_SESSION['username']);

// Validasi Role Peminjam
if($role_info == 'admin') { 
    header("location: dashboard_admin.php"); 
    exit; 
} elseif (!is_array($role_info)) {
    // Jika bukan admin dan bukan peminjam valid
    session_destroy();
    header("location: index.php"); 
    exit;
}

 $id_peminjam = (int)$role_info['id'];
 $page = isset($_GET['page']) ? $_GET['page'] : 'home';
 $jenis_barang_options = getEnumValues($conn, 'barang', 'jenis_barang');
 $success = "";
 $error = "";

// LOGIKA PEMINJAMAN
if(isset($_POST['ajukan_pinjam'])) {
    $id_barang = (int)$_POST['id_barang'];
    $jumlah = (int)$_POST['jumlah_pinjam'];
    $ket = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $tgl = date('Y-m-d');
    
    // Validasi Stok Real-time
    $stok_q = mysqli_query($conn, "SELECT jumlah FROM barang WHERE id_barang='$id_barang'");
    $stok_d = mysqli_fetch_array($stok_q);
    
    if($stok_d && $stok_d['jumlah'] >= $jumlah) {
        mysqli_query($conn, "INSERT INTO peminjaman (id_peminjam, id_barang, tanggal_peminjaman, jumlah_pinjam, keterangan, status) 
                             VALUES ('$id_peminjam', '$id_barang', '$tgl', '$jumlah', '$ket', 'Menunggu')");
        $success = "Permintaan berhasil diajukan!";
    } else {
        $error = "Stok tidak mencukupi.";
    }
}

// LOGIKA PENGEMBALIAN
if(isset($_GET['kembalikan'])) {
    $id_k = (int)$_GET['kembalikan'];
    // Pastikan data milik user ini
    $cek = mysqli_query($conn, "SELECT id_peminjaman FROM peminjaman WHERE id_peminjaman='$id_k' AND id_peminjam='$id_peminjam' AND status='Disetujui'");
    if(mysqli_num_rows($cek) > 0) {
        mysqli_query($conn, "UPDATE peminjaman SET status='Proses Kembali' WHERE id_peminjaman='$id_k'");
        header("location: dashboard_peminjam.php?page=status"); exit;
    }
}

// FUNGSI SAPAAN
function getGreeting() {
    $h = date('H');
    if ($h >= 5 && $h < 12) return "Pagi";
    if ($h >= 12 && $h < 17) return "Siang";
    if ($h >= 17 && $h < 19) return "Sore";
    return "Malam";
}

// STATISTIK
 $q_dipinjam = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE id_peminjam='$id_peminjam' AND status='Disetujui'");
 $jml_dipinjam = mysqli_fetch_array($q_dipinjam)['total'] ?? 0;

 $q_menunggu = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE id_peminjam='$id_peminjam' AND status='Menunggu'");
 $jml_menunggu = mysqli_fetch_array($q_menunggu)['total'] ?? 0;

 $q_nama = mysqli_query($conn, "SELECT nama FROM peminjam WHERE id_peminjam='$id_peminjam'");
 $r_nama = mysqli_fetch_array($q_nama);
 $nama_user = $r_nama['nama'] ?? $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><title>Dashboard Peminjam</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* CSS KHUSUS PEMINJAM */
        .hero-section { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px; border-radius: 20px; margin-bottom: 30px; position: relative; overflow: hidden; box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3); }
        .hero-content { position: relative; z-index: 2; }
        .hero-section h2 { font-size: 2rem; margin-bottom: 10px; font-weight: 700; }
        .hero-section p { opacity: 0.9; font-size: 1.1rem; }
        .circle-decoration { position: absolute; border-radius: 50%; background: rgba(255, 255, 255, 0.1); }
        .c1 { width: 200px; height: 200px; top: -50px; right: -50px; }
        .c2 { width: 100px; height: 100px; bottom: 20px; right: 100px; }
        
        .home-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-box { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; transition: transform 0.3s; }
        .stat-box:hover { transform: translateY(-5px); }
        .stat-icon { width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; }
        .stat-icon.blue { background: linear-gradient(45deg, #4361ee, #4cc9f0); }
        .stat-icon.orange { background: linear-gradient(45deg, #f093fb, #f5576c); }
        .stat-info h3 { font-size: 0.9rem; color: #888; margin-bottom: 5px; }
        .stat-info p { font-size: 1.8rem; font-weight: 700; color: #333; }
        
        .preview-container { background: #f8f9fa; padding: 20px; border-radius: 10px; text-align: center; border: 2px dashed #ddd; display: none; }
        .preview-container img { max-width: 100%; max-height: 200px; border-radius: 8px; margin-bottom: 10px; object-fit: cover; }
    </style>
</head>
<body>
<div class="container">
    <nav class="sidebar">
        <div class="sidebar-header"><h2>🏛️ Sanggar</h2></div>
        <ul>
            <li><a href="?page=home" class="<?= $page=='home'?'active':'' ?>">🏠 Beranda</a></li>
            <li><a href="?page=pinjam" class="<?= $page=='pinjam'?'active':'' ?>">📝 Form Peminjaman</a></li>
            <li><a href="?page=status" class="<?= $page=='status'?'active':'' ?>">📋 Status Saya</a></li>
            <li><a href="logout.php" style="margin-top:auto; color:#e74c3c;">🚪 Keluar</a></li>
        </ul>
    </nav>

    <main class="content">
        <header>
            <h1>Area Peminjam</h1>
            <div class="user-info">👤 <?= htmlspecialchars($_SESSION['username']); ?></div>
        </header>
        
        <div class="card-area">
            <!-- HOME -->
            <?php if($page=='home'): ?>
                <div class="hero-section">
                    <div class="hero-content">
                        <h2>Selamat <?= getGreeting(); ?>, <?= htmlspecialchars($nama_user); ?>! 👋</h2>
                        <p>Selamat datang di Sistem Peminjaman Barang Sanggar.</p>
                    </div>
                    <div class="circle-decoration c1"></div>
                    <div class="circle-decoration c2"></div>
                </div>

                <div class="home-stats">
                    <div class="stat-box">
                        <div class="stat-icon blue"><i class="fas fa-box-open"></i></div>
                        <div class="stat-info"><h3>Barang Dipinjam</h3><p><?= $jml_dipinjam; ?></p></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                        <div class="stat-info"><h3>Menunggu Konfirmasi</h3><p><?= $jml_menunggu; ?></p></div>
                    </div>
                </div>
                
                <div class="card" style="border-left: 5px solid var(--primary);">
                    <h4>📢 Panduan</h4>
                    <p style="color:#555; margin-top:10px;">Buka menu <strong>Form Peminjaman</strong> untuk mengajukan pinjaman baru. Pantau status di menu <strong>Status Saya</strong>.</p>
                </div>

            <!-- FORM PINJAM -->
            <?php elseif($page=='pinjam'): ?>
            <div class="card" style="max-width: 900px; margin: 0 auto;">
                <div class="card-header"><h2>Form Pengajuan Peminjaman</h2></div>
                
                <?php if($success) echo "<div class='alert success'>$success</div>"; ?>
                <?php if($error) echo "<div class='alert error'>$error</div>"; ?>

                <form method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div>
                            <label>Kategori Barang</label>
                            <select name="kategori" id="selectKategori" required onchange="filterBarang()">
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach($jenis_barang_options as $opt) echo "<option value='$opt'>$opt</option>"; ?>
                            </select>
                        </div>
                        <div>
                            <label>Nama Barang</label>
                            <select name="id_barang" id="selectBarang" required onchange="tampilkanPreview()">
                                <option value="">-- Pilih Kategori Dulu --</option>
                            </select>
                        </div>
                    </div>

                    <div id="previewArea" class="preview-container">
                        <img id="gambarPreview" src="" alt="Gambar Barang">
                        <h4 id="namaPreview" style="margin:0"></h4>
                        <p id="stokPreview" style="margin:5px 0 0 0; color:#666; font-size:0.9rem;"></p>
                    </div>

                    <div style="margin-top: 20px;">
                        <label>Jumlah Pinjam</label>
                        <input type="number" name="jumlah_pinjam" id="jumlahPinjam" min="1" value="1" required>
                    </div>

                    <label>Keterangan</label>
                    <textarea name="keterangan" placeholder="Contoh: Untuk latihan pentas seni"></textarea>

                    <button type="submit" name="ajukan_pinjam">🚀 Ajukan Peminjaman</button>
                </form>
            </div>

            <!-- STATUS -->
            <?php elseif($page=='status'): ?>
            <div class="card">
                <div class="card-header"><h2>Riwayat Peminjaman Saya</h2></div>
                <table>
                    <thead><tr><th>Barang</th><th>Jml</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php 
                        $q = mysqli_query($conn, "SELECT p.*, b.nama_barang FROM peminjaman p JOIN barang b ON p.id_barang=b.id_barang WHERE p.id_peminjam='$id_peminjam' ORDER BY p.id_peminjaman DESC");
                        if(mysqli_num_rows($q) > 0):
                            while($d = mysqli_fetch_array($q)):
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($d['nama_barang']) ?></td>
                            <td><?= $d['jumlah_pinjam'] ?></td>
                            <td><?= $d['tanggal_peminjaman'] ?></td>
                            <td><span class="status <?= $d['status'] ?>"><?= $d['status'] ?></span></td>
                            <td>
                                <?php if($d['status']=='Disetujui'): ?>
                                    <a href="?page=status&kembalikan=<?= $d['id_peminjaman'] ?>" class="btn-kembali" onclick="return confirm('Yakin kembalikan?')">Kembalikan</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="5" style="text-align:center">Belum ada riwayat.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- JSON Data Barang -->
<script>
    const dataBarang = <?php 
        $q_data = mysqli_query($conn, "SELECT id_barang, nama_barang, jenis_barang, jumlah, gambar FROM barang WHERE jumlah > 0");
        $items = [];
        while($d = mysqli_fetch_array($q_data)) {
            $items[] = [
                'id' => (int)$d['id_barang'],
                'nama' => $d['nama_barang'],
                'kategori' => $d['jenis_barang'],
                'stok' => (int)$d['jumlah'],
                'gambar' => $d['gambar']
            ];
        }
        echo json_encode($items);
    ?>;

    function filterBarang() {
        const kategori = document.getElementById('selectKategori').value;
        const selectBarang = document.getElementById('selectBarang');
        const preview = document.getElementById('previewArea');
        
        selectBarang.innerHTML = '<option value="">-- Pilih Barang --</option>';
        preview.style.display = 'none';
        
        if(!kategori) return;
        
        dataBarang.filter(item => item.kategori === kategori).forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.id;
            opt.text = `${item.nama} (Stok: ${item.stok})`;
            selectBarang.appendChild(opt);
        });
    }

    function tampilkanPreview() {
        const id = document.getElementById('selectBarang').value;
        const preview = document.getElementById('previewArea');
        const item = dataBarang.find(i => i.id == id);
        
        if(item) {
            document.getElementById('gambarPreview').src = 'img/' + item.gambar;
            document.getElementById('namaPreview').innerText = item.nama;
            document.getElementById('stokPreview').innerText = 'Stok: ' + item.stok;
            document.getElementById('jumlahPinjam').max = item.stok;
            preview.style.display = 'block';
        } else {
            preview.style.display = 'none';
        }
    }
</script>
<script src="script.js"></script>
</body>
</html>