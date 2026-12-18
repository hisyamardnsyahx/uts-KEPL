# Rencana — Fitur Peminjaman Alat

Tiap langkah di bawah ini adalah SATU commit, berurutan. Langkah
dinyatakan selesai atau gagal dari buktinya sendiri, tanpa membuka
langkah lain.

1. **PRD dan rencana.** Tulis `PRD.md` (masalah, pengguna, out of
   scope, acceptance criteria) dan berkas `plan.md` ini.
   Selesai bila kedua berkas ada di repo dan acceptance criteria-nya
   bisa gagal (ada angka dan kode status yang jelas).
2. **Bentuk data.** Tulis `erd.md`, migrasi tabel `equipment_loans`,
   dan model `EquipmentLoan` beserta relasinya ke `Equipment`.
   Selesai bila migrasi bisa jalan dan aturan yang bisa ditegakkan
   database (foreign key, nullable) ada di migrasi.
3. **Kontrak API.** Tulis `openapi.yaml` untuk endpoint peminjaman,
   lengkap dengan kode sukses dan kode error.
   Selesai bila berkasnya valid sebagai YAML dan memuat 201, 401,
   dan 422.
4. **Tes dulu (merah).** Tulis tes fitur untuk acceptance criteria
   1–5 di `backend/tests/Feature/EquipmentLoanTest.php`, tanpa kode
   fiturnya. Selesai bila tesnya ada dan gagal karena endpoint-nya
   belum ada (merah), bukan karena salah tulis.
5. **Kode fitur (hijau).** Tulis controller, form request, dan route
   peminjaman sampai tes langkah 4 hijau tanpa mengubah tesnya.
   Selesai bila `php artisan test --filter=EquipmentLoanTest` lolos.
6. **Frontend.** Tambahkan bagian Peminjaman di `frontend/src/App.vue`
   (daftar peminjaman aktif, form pinjam, tombol kembali).
   Selesai bila fitur bisa dipakai dari frontend lewat docker compose.
