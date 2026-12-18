# PRD — Peminjaman Alat Laboratorium

## Masalah

Inventaris Lab mencatat alat apa saja yang ada dan berapa jumlahnya,
tetapi tidak mencatat siapa yang sedang meminjamnya. Akibatnya petugas
lab tidak bisa menjawab pertanyaan paling dasar saat alat dicari:
alat ini sedang di tangan siapa, sejak kapan, dan kapan harus kembali.
Jumlah `quantity` di tabel `equipment` juga jadi menyesatkan, karena
alat yang sedang dipinjam tetap terhitung seolah tersedia.

## Penggunanya siapa

Petugas laboratorium yang sudah login ke Inventaris Lab. Petugas
mencatat peminjaman atas nama peminjam (mahasiswa/dosen) dan mencatat
pengembaliannya. Peminjam sendiri tidak punya akun dan tidak membuka
aplikasi ini.

## Out of scope

- Akun dan login untuk peminjam.
- Denda keterlambatan dan pembayaran apa pun.
- Notifikasi/pengingat jatuh tempo.
- Persetujuan berjenjang (approval) sebelum peminjaman.
- Riwayat perawatan alat.

## Acceptance criteria

1. Peminjaman yang jumlahnya melebihi stok tersedia ditolak `422`.
   Stok tersedia adalah `quantity` dikurangi jumlah yang sedang
   dipinjam dan belum kembali. Contoh: alat dengan `quantity` 2 yang
   sedang dipinjam 2 tidak bisa dipinjam lagi, walau `quantity`-nya
   bukan nol.
2. Alat dengan `condition` = `rusak` tidak bisa dipinjam; permintaan
   ditolak `422` walaupun stoknya masih ada. Ini aturan bisnis lab:
   alat rusak tidak boleh keluar ruangan sebelum diperbaiki, dan
   aturan ini tidak bisa ditebak dari nama tabel mana pun.
3. Satu peminjam (`borrower_name` yang sama) maksimal punya 3
   peminjaman aktif. Permintaan ke-4 ditolak `422` sampai salah satu
   peminjaman sebelumnya dikembalikan.
4. Pengembalian mencatat `returned_at`. Mengembalikan peminjaman yang
   sudah kembali ditolak `422`, bukan diam-diam berhasil.
5. Tanpa token, semua endpoint peminjaman membalas `401` JSON.
6. Peminjaman yang berhasil membalas `201` dan muncul di daftar
   peminjaman aktif.
