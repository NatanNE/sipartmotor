# SIPARTMOTOR - Sistem Informasi Sparepart Motor (PHP + MySQL)

## Kebutuhan
PHP 7.4+ (disarankan 8.x) dengan ekstensi PDO MySQL, MySQL/MariaDB 5.7+.

## Instalasi lokal (XAMPP/Laragon)
1. Salin folder `sparepart` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Buka phpMyAdmin, buat database `sparepart_db` (collation utf8mb4_general_ci).
3. Pilih database tersebut, menu **Import**, pilih `database.sql`.
4. Sesuaikan `config.php` bila user/password MySQL berbeda.
5. Buka `http://localhost/sparepart/` lalu login.

## Akun demo
| Username | Password  | Role          |
|----------|-----------|---------------|
| admin    | admin123  | Administrator |
| kasir    | kasir123  | Kasir         |
| gudang   | gudang123 | Staf Gudang   |

## Hosting
Unggah seluruh isi folder ke `public_html` (atau folder subdomain), buat database
dan user MySQL dari panel hosting, impor `database.sql`, lalu ubah `config.php`.
