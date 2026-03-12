function openModal(id) {
    document.getElementById(id).style.display = 'block';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = "none";
    }
}

function editBarang(id, nama, jenis, lokasi, jumlah) {
    document.getElementById('edit_id_barang').value = id;
    document.getElementById('edit_nama_barang').value = nama;
    document.getElementById('edit_jenis_barang').value = jenis;
    document.getElementById('edit_lokasi_barang').value = lokasi;
    document.getElementById('edit_jumlah').value = jumlah;
    openModal('modalEditBarang');
}

// ... fungsi sebelumnya (openModal, closeModal, editBarang) ...

// Fungsi baru untuk Filter Barang di Dashboard Peminjam
function filterBarang() {
    const kategoriDipilih = document.getElementById('selectKategori').value;
    const selectBarang = document.getElementById('selectBarang');
    const inputJumlah = document.getElementById('jumlahPinjam');

    // Reset dropdown barang
    selectBarang.innerHTML = '<option value="">-- Pilih Barang --</option>';
    inputJumlah.max = 0; // Reset max stok

    if (kategoriDipilih === "") {
        selectBarang.innerHTML = '<option value="">-- Pilih Kategori Dulu --</option>';
        return;
    }

    // Filter data berdasarkan kategori
    const filteredItems = dataBarang.filter(item => item.kategori === kategoriDipilih);

    // Isi dropdown barang
    filteredItems.forEach(item => {
        const option = document.createElement("option");
        option.value = item.id;
        option.text = `${item.nama} (Stok: ${item.stok})`;
        selectBarang.appendChild(option);
    });
}

// Optional: Update max stok saat barang dipilih
document.addEventListener('DOMContentLoaded', function() {
    const selectBarang = document.getElementById('selectBarang');
    if(selectBarang) {
        selectBarang.addEventListener('change', function() {
            const idDipilih = this.value;
            const barangTerpilih = dataBarang.find(item => item.id == idDipilih);
            const inputJumlah = document.getElementById('jumlahPinjam');
            
            if(barangTerpilih) {
                inputJumlah.max = barangTerpilih.stok;
                inputJumlah.placeholder = `Maks: ${barangTerpilih.stok}`;
            }
        });
    }
});

// ... Fungsi sebelumnya (openModal, closeModal, editBarang, filterBarang) ...

// Fungsi baru untuk menampilkan gambar saat barang dipilih
function tampilkanPreview() {
    const idDipilih = document.getElementById('selectBarang').value;
    const previewArea = document.getElementById('previewArea');
    const imgPreview = document.getElementById('gambarPreview');
    const namaPreview = document.getElementById('namaPreview');
    const stokPreview = document.getElementById('stokPreview');
    const inputJumlah = document.getElementById('jumlahPinjam');

    if (idDipilih === "") {
        previewArea.style.display = 'none'; // Sembunyikan jika tidak ada barang dipilih
        return;
    }

    // Cari data barang yang dipilih di array Javascript
    const barangTerpilih = dataBarang.find(item => item.id == idDipilih);

    if (barangTerpilih) {
        // Tampilkan gambar
        imgPreview.src = 'img/' + barangTerpilih.gambar; // Path folder img/
        namaPreview.textContent = barangTerpilih.nama;
        stokPreview.textContent = 'Stok Tersedia: ' + barangTerpilih.stok + ' Unit';
        
        previewArea.style.display = 'block'; // Tampilkan area preview
        
        // Set maksimal jumlah pinjam sesuai stok
        inputJumlah.max = barangTerpilih.stok;
        if(parseInt(inputJumlah.value) > barangTerpilih.stok) {
            inputJumlah.value = barangTerpilih.stok;
        }
    } else {
        previewArea.style.display = 'none';
    }
}

// Pastikan fungsi filterBarang juga memanggil tampilkanPreview saat reset
function filterBarang() {
    const kategoriDipilih = document.getElementById('selectKategori').value;
    const selectBarang = document.getElementById('selectBarang');
    const previewArea = document.getElementById('previewArea');

    // Reset preview
    previewArea.style.display = 'none';

    // Reset dropdown barang
    selectBarang.innerHTML = '<option value="">-- Pilih Barang --</option>';

    if (kategoriDipilih === "") {
        selectBarang.innerHTML = '<option value="">-- Pilih Kategori Dulu --</option>';
        return;
    }

    const filteredItems = dataBarang.filter(item => item.kategori === kategoriDipilih);

    filteredItems.forEach(item => {
        const option = document.createElement("option");
        option.value = item.id;
        option.text = `${item.nama} (Stok: ${item.stok})`;
        selectBarang.appendChild(option);
    });
}

function openModal(id) {
    document.getElementById(id).style.display = 'block';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = "none";
    }
}

// Fungsi untuk mengisi form edit di Dashboard Admin
// Menggunakan fallback string kosong jika parameter tidak ada
function editBarang(id, nama, jenis, lokasi, jumlah) {
    document.getElementById('edit_id_barang').value = id;
    document.getElementById('edit_nama_barang').value = nama;
    document.getElementById('edit_jenis_barang').value = jenis;
    document.getElementById('edit_lokasi_barang').value = lokasi;
    document.getElementById('edit_jumlah').value = jumlah;
    openModal('modalEditBarang');
}
// ... fungsi sebelumnya (openModal, closeModal, editBarang) ...

// Fungsi baru untuk Edit Peminjam
function editPeminjam(id_peminjam, id_pengguna, nama, telepon, alamat, username) {
    document.getElementById('edit_id_peminjam').value = id_peminjam;
    document.getElementById('edit_id_pengguna').value = id_pengguna;
    document.getElementById('edit_nama_peminjam').value = nama;
    document.getElementById('edit_telepon_peminjam').value = telepon;
    document.getElementById('edit_alamat_peminjam').value = alamat;
    document.getElementById('edit_username_peminjam').value = username;
    // Kosongkan field password agar tidak terisi hash MD5
    document.querySelector('[name="password_edit"]').value = ""; 
    
    openModal('modalEditPeminjam');
}

function openModal(id) {
    document.getElementById(id).style.display = 'block';
}

function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = "none";
    }
}

// Fungsi Edit Barang
function editBarang(id, nama, jenis, lokasi, jumlah) {
    document.getElementById('edit_id_barang').value = id;
    document.getElementById('edit_nama_barang').value = nama;
    document.getElementById('edit_jenis_barang').value = jenis;
    document.getElementById('edit_lokasi_barang').value = lokasi;
    document.getElementById('edit_jumlah').value = jumlah;
    openModal('modalEditBarang');
}

// Fungsi Edit Peminjam (FIXED)
function editPeminjam(id_peminjam, id_pengguna, nama, telepon, alamat, username) {
    document.getElementById('edit_id_peminjam').value = id_peminjam;
    document.getElementById('edit_id_pengguna').value = id_pengguna;
    document.getElementById('edit_nama_peminjam').value = nama;
    document.getElementById('edit_telepon_peminjam').value = telepon;
    document.getElementById('edit_alamat_peminjam').value = alamat;
    document.getElementById('edit_username_peminjam').value = username;
    
    // Kosongkan field password agar tidak mengirim data lama/hash
    // Kita tidak punya ID spesifik untuk input password edit di HTML atas, jadi pakai cara ini:
    var passInput = document.querySelector('input[name="password_edit"]');
    if(passInput) passInput.value = "";
    
    openModal('modalEditPeminjam');
}