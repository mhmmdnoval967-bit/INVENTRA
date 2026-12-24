# INVENTRA - Inventory Management System

## Deskripsi Proyek

INVENTRA merupakan aplikasi berbasis web yang digunakan untuk mengelola data inventaris barang. Aplikasi ini membantu pengguna dalam mencatat barang, mengelola kategori, memantau jumlah stok, serta mencatat transaksi barang masuk dan keluar.

Proyek ini dibuat untuk memenuhi tugas akhir mata kuliah Pemrograman Web.

## Teknologi yang Digunakan

- HTML5
- CSS3 Native
- PHP Native
- MySQL
- PDO
- JavaScript

## Fitur Aplikasi

1. Register akun pengguna.
2. Login dan Logout.
3. Dashboard ringkasan inventaris.
4. Pengelolaan kategori barang (Tambah, Tampil, Edit, Hapus).
5. Pengelolaan data barang (Tambah, Tampil, Edit, Hapus).
6. Pencarian barang berdasarkan kode dan nama.
7. Filter barang berdasarkan kategori.
8. Upload foto barang.
9. Transaksi stok masuk dan keluar.
10. Riwayat transaksi barang.

## Struktur Folder

INVENTRA/
├── assets/
│   ├── css/
│   │   └── style.css
│   └── uploads/
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   └── koneksi.php
├── pages/
│   ├── dashboard.php
│   ├── kategori.php
│   ├── barang.php
│   ├── tambah.php
│   ├── edit.php
│   ├── hapus.php
│   └── transaksi.php
├── database.sql
├── index.php
└── README.md

## Cara Instalasi

1. Instal dan jalankan XAMPP.
2. Aktifkan Apache dan MySQL.
3. Salin folder INVENTRA ke dalam direktori htdocs.
4. Buka phpMyAdmin melalui browser.
5. Buat database dengan nama db_inventra.
6. Impor file database.sql ke database tersebut.
7. Periksa konfigurasi database pada file config/koneksi.php.
8. Pastikan port MySQL sesuai dengan konfigurasi XAMPP.
9. Buka aplikasi melalui alamat berikut:

   http://localhost/INVENTRA/

## Konfigurasi Database

Database yang digunakan:

- Nama database: db_inventra
- Host: localhost
- Port: 3307
- Username: root
- Password: (kosong, jika menggunakan konfigurasi default)

## Akun Demo

Username: [dondon]
Password: [misterdon999]

## Pengembang

Nama: [Muhammad Nauval]
NIM: [2511102441189]
Program Studi: Teknik Informatika
Universitas Muhammadiyah Kalimantan Timur
