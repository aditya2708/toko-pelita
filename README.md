# Toko Pelita

Toko Pelita adalah aplikasi kasir untuk mengelola produk dan stok, mencatat transaksi, serta melihat laporan penjualan. Analisis Apriori membantu melihat produk yang sering dibeli bersama dan memberi rekomendasi restock. Aplikasi ini dibuat dengan Laravel dan Livewire.

## Menjalankan di Docker Desktop

Buka Docker Desktop dalam mode Linux containers, lalu jalankan perintah berikut. Jika repo sudah di-clone, jalankan perintah `docker compose` dari direktori proyek.

```powershell
git clone https://github.com/aditya2708/toko-pelita.git
cd toko-pelita
docker compose up --build --wait
```

Buka [Toko Pelita](http://127.0.0.1:8081) dan [daftarkan akun pertama](http://127.0.0.1:8081/register). Startup pertama membuat kunci Laravel dan menyiapkan database MySQL yang kosong.

Docker menggunakan PHP 8.3, MySQL 8.4, dan Node.js 22 untuk membangun aset. Koneksi internet diperlukan saat build pertama dan untuk aset CDN di browser.

Jika port `8081` sudah dipakai, atur port lain sebelum menjalankan Compose.

```powershell
$env:PELITA_PORT = '8090'
docker compose up --build --wait
```

Jika konteks Docker di Windows mengarah ke engine lain, jalankan `docker --context desktop-linux compose up --build --wait`.

Jalankan `docker compose down` untuk menghentikan layanan. Database dan unggahan tersimpan di volume Docker. Jalankan kembali `docker compose up --build --wait` setelah mengubah kode.

## Cara menggunakan

1. Buka **Kategori** dan pilih **Tambah Kategori** untuk mengelompokkan barang dagangan.
2. Buka **Produk** dan pilih **Tambah Produk**. Isi nama, kategori, harga, dan jumlah stok awal.
3. Buka **Transaksi** dan pilih **Tambah Transaksi**. Pilih produk atau paket, isi jumlah, lalu klik **Add to Transaction**. Isi nominal di kolom **Bayar** dan klik **Complete Transaction**. Stok berkurang saat transaksi tersimpan.
4. Buka **Laporan**, pilih rentang tanggal, lalu klik **Generate Laporan** untuk melihat ringkasan penjualan.
5. Setelah ada beberapa transaksi berisi lebih dari satu produk, buka **Rekomendasi Restock**. Pilih rentang tanggal yang mencakup transaksi tersebut, lalu klik **Jalankan Analisis** untuk melihat produk yang sering dibeli bersama dan rekomendasi restock.

## Tampilan aplikasi

Screenshot berikut menggunakan data contoh.

### Dashboard

![Dashboard Toko Pelita menampilkan total penjualan, jumlah transaksi, dan stok produk](docs/screenshots/dashboard.png)

### Transaksi

![Daftar transaksi dengan filter tanggal dan total setiap penjualan](docs/screenshots/transaksi.png)

### Analisis Apriori

![Hasil analisis Apriori menampilkan aturan asosiasi produk dan rekomendasi restock](docs/screenshots/apriori.png)

## Menjalankan pengujian

Jalankan suite yang tersedia di container dengan database SQLite sementara.

```powershell
docker compose exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e SESSION_DRIVER=array app php artisan test
```

Tambahkan `--filter=CashierTransactionTest` untuk menjalankan hanya tes yang memeriksa penyimpanan transaksi dan pengurangan stok pada penjualan produk serta paket.
