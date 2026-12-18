# ERD — Peminjaman Alat

## Tabel yang sudah ada: `equipment`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint, PK | |
| name | string | Nama alat |
| code | string(50), unique | Kode inventaris |
| category | string | Kategori alat |
| quantity | unsigned int, default 0 | Jumlah total yang dimiliki lab |
| condition | string, default `baik` | `baik` / `rusak` |
| location | string | Lokasi simpan |
| description | text, nullable | |
| created_at, updated_at | timestamp | |

## Tabel baru: `equipment_loans`

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint, PK | |
| equipment_id | bigint, FK → `equipment.id` | Alat yang dipinjam |
| borrower_name | string | Nama peminjam (tanpa akun) |
| quantity | unsigned int | Jumlah yang dipinjam, minimal 1 |
| borrowed_at | timestamp | Kapan dipinjam |
| due_at | timestamp | Kapan harus kembali |
| returned_at | timestamp, nullable | Null = masih dipinjam |
| created_at, updated_at | timestamp | |

## Relasi

- Satu `equipment` punya banyak `equipment_loans`
  (`Equipment hasMany EquipmentLoan`).
- Satu `equipment_loans` milik satu `equipment`
  (`EquipmentLoan belongsTo Equipment`).
- Foreign key `equipment_id` memakai `restrictOnDelete`: alat yang
  pernah dipinjam tidak bisa dihapus begitu saja, supaya riwayat
  peminjaman tidak yatim.

## Aturan yang ditegakkan di mana

Di database (migrasi): foreign key `equipment_id`, `returned_at`
nullable, `quantity` unsigned. Di aplikasi (controller), karena
database tidak bisa menegakkannya sendiri: stok tersedia tidak
boleh negatif, alat `rusak` tidak boleh dipinjam, dan satu peminjam
maksimal 3 peminjaman aktif. Stok tersedia dihitung, bukan disimpan:
`equipment.quantity - SUM(equipment_loans.quantity WHERE returned_at IS NULL)`.
Menyimpannya sebagai kolom akan membuat dua sumber kebenaran yang
bisa berbeda.
