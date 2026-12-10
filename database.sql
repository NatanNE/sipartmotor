-- ============================================================
--  Database : sparepart_db
--  Aplikasi : SIPARTMOTOR - Sistem Informasi Sparepart Motor
--  Impor melalui phpMyAdmin (pilih database terlebih dahulu)
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS transaksi_detail, transaksi, stok_masuk, sparepart, supplier, kategori,
                     role_permissions, permissions, users, roles;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------- RBAC ----------------
CREATE TABLE roles (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama_role  VARCHAR(50)  NOT NULL UNIQUE,
  deskripsi  VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE permissions (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  kode       VARCHAR(50)  NOT NULL UNIQUE,
  modul      VARCHAR(50)  NOT NULL,
  deskripsi  VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE role_permissions (
  role_id       INT NOT NULL,
  permission_id INT NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id)       REFERENCES roles(id)       ON DELETE CASCADE,
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nama        VARCHAR(100) NOT NULL,
  username    VARCHAR(50)  NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  role_id     INT NOT NULL,
  aktif       TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------- Master data ----------------
CREATE TABLE kategori (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori  VARCHAR(100) NOT NULL UNIQUE,
  keterangan     VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE supplier (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nama_supplier  VARCHAR(100) NOT NULL,
  telepon        VARCHAR(20)  NULL,
  alamat         VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sparepart (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  kode          VARCHAR(30)  NOT NULL UNIQUE,
  nama          VARCHAR(150) NOT NULL,
  kategori_id   INT NOT NULL,
  supplier_id   INT NULL,
  merek         VARCHAR(50)  NULL,
  harga_beli    DECIMAL(12,0) NOT NULL DEFAULT 0,
  harga_jual    DECIMAL(12,0) NOT NULL DEFAULT 0,
  stok          INT NOT NULL DEFAULT 0,
  stok_minimum  INT NOT NULL DEFAULT 5,
  lokasi_rak    VARCHAR(30)  NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sp_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sp_supplier FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------- Transaksi ----------------
CREATE TABLE stok_masuk (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  tanggal       DATE NOT NULL,
  sparepart_id  INT NOT NULL,
  supplier_id   INT NULL,
  user_id       INT NOT NULL,
  jumlah        INT NOT NULL,
  harga_beli    DECIMAL(12,0) NOT NULL DEFAULT 0,
  catatan       VARCHAR(255) NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sm_sparepart FOREIGN KEY (sparepart_id) REFERENCES sparepart(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sm_supplier  FOREIGN KEY (supplier_id)  REFERENCES supplier(id)  ON DELETE SET NULL,
  CONSTRAINT fk_sm_user      FOREIGN KEY (user_id)      REFERENCES users(id)     ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE transaksi (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  no_nota         VARCHAR(30) NOT NULL UNIQUE,
  tanggal         DATETIME NOT NULL,
  nama_pelanggan  VARCHAR(100) NOT NULL DEFAULT 'Umum',
  total           DECIMAL(14,0) NOT NULL DEFAULT 0,
  user_id         INT NOT NULL,
  CONSTRAINT fk_trx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE transaksi_detail (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id  INT NOT NULL,
  sparepart_id  INT NOT NULL,
  qty           INT NOT NULL,
  harga         DECIMAL(12,0) NOT NULL,
  subtotal      DECIMAL(14,0) NOT NULL,
  CONSTRAINT fk_td_trx FOREIGN KEY (transaksi_id) REFERENCES transaksi(id)  ON DELETE CASCADE,
  CONSTRAINT fk_td_sp  FOREIGN KEY (sparepart_id) REFERENCES sparepart(id)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  DATA AWAL
-- ============================================================
INSERT INTO roles (id, nama_role, deskripsi) VALUES
 (1, 'Administrator', 'Akses penuh ke seluruh fitur, pengguna, dan pengaturan RBAC'),
 (2, 'Kasir',         'Melayani penjualan dan melihat data sparepart'),
 (3, 'Staf Gudang',   'Mengelola data sparepart, kategori, supplier, dan barang masuk');

INSERT INTO permissions (kode, modul, deskripsi) VALUES
 ('dashboard.view',   'Dashboard',    'Melihat dashboard'),
 ('sparepart.view',   'Sparepart',    'Melihat data sparepart'),
 ('sparepart.create', 'Sparepart',    'Menambah sparepart'),
 ('sparepart.update', 'Sparepart',    'Mengubah sparepart'),
 ('sparepart.delete', 'Sparepart',    'Menghapus sparepart'),
 ('kategori.view',    'Kategori',     'Melihat kategori'),
 ('kategori.create',  'Kategori',     'Menambah kategori'),
 ('kategori.update',  'Kategori',     'Mengubah kategori'),
 ('kategori.delete',  'Kategori',     'Menghapus kategori'),
 ('supplier.view',    'Supplier',     'Melihat supplier'),
 ('supplier.create',  'Supplier',     'Menambah supplier'),
 ('supplier.update',  'Supplier',     'Mengubah supplier'),
 ('supplier.delete',  'Supplier',     'Menghapus supplier'),
 ('transaksi.view',   'Penjualan',    'Melihat transaksi penjualan'),
 ('transaksi.create', 'Penjualan',    'Membuat transaksi penjualan'),
 ('transaksi.delete', 'Penjualan',    'Membatalkan transaksi penjualan'),
 ('stokmasuk.view',   'Barang Masuk', 'Melihat barang masuk'),
 ('stokmasuk.create', 'Barang Masuk', 'Mencatat barang masuk'),
 ('stokmasuk.delete', 'Barang Masuk', 'Menghapus barang masuk'),
 ('user.view',        'Pengguna',     'Melihat pengguna'),
 ('user.create',      'Pengguna',     'Menambah pengguna'),
 ('user.update',      'Pengguna',     'Mengubah pengguna'),
 ('user.delete',      'Pengguna',     'Menghapus pengguna'),
 ('role.manage',      'RBAC',         'Mengelola role dan hak akses');

-- Administrator: seluruh izin
INSERT INTO role_permissions (role_id, permission_id) SELECT 1, id FROM permissions;
-- Kasir
INSERT INTO role_permissions (role_id, permission_id)
 SELECT 2, id FROM permissions WHERE kode IN
 ('dashboard.view','sparepart.view','kategori.view','transaksi.view','transaksi.create');
-- Staf Gudang
INSERT INTO role_permissions (role_id, permission_id)
 SELECT 3, id FROM permissions WHERE kode IN
 ('dashboard.view','sparepart.view','sparepart.create','sparepart.update',
  'kategori.view','kategori.create','kategori.update',
  'supplier.view','supplier.create','supplier.update',
  'stokmasuk.view','stokmasuk.create');

-- Akun demo (password disimpan sebagai hash, bukan teks asli)
-- admin / admin123   kasir / kasir123   gudang / gudang123
INSERT INTO users (id, nama, username, password, role_id, aktif) VALUES
 (1, 'Budi Administrator', 'admin',  '$6$sipartadmsalt$DvwDYcDiVH6kQd7J5PA3nso/ms8xHZDAXWS/Czk9A8wLYGp9Sz8ZTzsFSdctFb/5BI9sWRmO4B6Z7QKF5K1Lh1', 1, 1),
 (2, 'Siti Kasir',         'kasir',  '$6$sipartkassalt$0GYyeo6k6r.pAITEtWwz8Gky1mW8eJd9lRvc/6rjBYodBZhyZ8uGxMgPFn6VpH5nSiRySz.xZ8YrWKxS4AvVP1', 2, 1),
 (3, 'Andi Gudang',        'gudang', '$6$sipartgudsalt$OfFOFzJgpEhaJ9i2ESKlfiXKk79nuOkCtZAhFJrERObKzYZKXYY5rM4ruQy4E9ZnS2PhSO6rkITN5pgLoANVE.', 3, 1);

INSERT INTO kategori (id, nama_kategori, keterangan) VALUES
 (1, 'Mesin',          'Komponen mesin dan sistem pembakaran'),
 (2, 'Kelistrikan',    'Aki, lampu, kabel, dan komponen listrik'),
 (3, 'Kaki-kaki',      'Ban, shockbreaker, dan rangka'),
 (4, 'Pengereman',     'Kampas rem, cakram, dan minyak rem'),
 (5, 'Transmisi',      'V-belt, roller, kopling, dan gear'),
 (6, 'Oli & Pelumas',  'Oli mesin, oli gardan, dan pelumas');

INSERT INTO supplier (id, nama_supplier, telepon, alamat) VALUES
 (1, 'CV Sumber Motor Jaya',      '0812-3456-7801', 'Jl. Raya Serpong No. 21, Tangerang Selatan'),
 (2, 'UD Maju Sparepart',         '0813-2200-4412', 'Jl. Ciputat Raya No. 8, Tangerang Selatan'),
 (3, 'PT Mitra Otomotif Nusantara','021-5551-2345',  'Kawasan Industri Pulogadung, Jakarta Timur');

INSERT INTO sparepart (id, kode, nama, kategori_id, supplier_id, merek, harga_beli, harga_jual, stok, stok_minimum, lokasi_rak) VALUES
 (1,  'BRK-001', 'Kampas Rem Depan Beat/Scoopy',  4, 1, 'Aspira',   22000,  35000, 39, 10, 'A-01'),
 (2,  'BRK-002', 'Kampas Rem Belakang Vario 125', 4, 1, 'Aspira',   20000,  32000,  8, 10, 'A-02'),
 (3,  'ENG-001', 'Busi CPR9EA-9',                 1, 2, 'NGK',      18000,  28000, 58, 15, 'B-01'),
 (4,  'ENG-002', 'Piston Kit Supra X 125',        1, 2, 'SSS',      95000, 145000, 12,  5, 'B-02'),
 (5,  'ENG-003', 'Filter Udara Vario 125',        1, 1, 'Aspira',   25000,  40000, 22,  8, 'B-03'),
 (6,  'ELC-001', 'Aki Motor GTZ5S',               2, 3, 'GS',      165000, 210000, 15,  5, 'C-01'),
 (7,  'ELC-002', 'Lampu Depan LED H6',            2, 3, 'Osram',    45000,  75000,  4,  5, 'C-02'),
 (8,  'OIL-001', 'Oli Mesin Yamalube 0.8L',       6, 1, 'Yamalube', 38000,  52000, 84, 20, 'D-01'),
 (9,  'OIL-002', 'Oli Gardan 120 ml',             6, 1, 'Shell',     9000,  15000, 30, 10, 'D-02'),
 (10, 'TRN-001', 'V-Belt Mio J',                  5, 2, 'Aspira',   55000,  85000, 13,  5, 'E-01'),
 (11, 'TRN-002', 'Roller CVT Set 10 gram',        5, 2, 'TDR',      28000,  45000,  3,  5, 'E-02'),
 (12, 'CHS-001', 'Ban Luar IRC 80/90-14',         3, 3, 'IRC',     175000, 225000, 10,  4, 'F-01'),
 (13, 'CHS-002', 'Shockbreaker Belakang Beat',    3, 3, 'KYB',     110000, 165000,  7,  3, 'F-02');

INSERT INTO stok_masuk (tanggal, sparepart_id, supplier_id, user_id, jumlah, harga_beli, catatan) VALUES
 (CURDATE() - INTERVAL 3 DAY, 8, 1, 3, 30, 38000, 'Restok rutin oli mesin'),
 (CURDATE() - INTERVAL 3 DAY, 3, 2, 3, 40, 18000, 'Restok busi');

INSERT INTO transaksi (id, no_nota, tanggal, nama_pelanggan, total, user_id) VALUES
 (1, 'TRX-S001', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '17:54:00'), 'Umum', 255000, 2),
 (2, 'TRX-S002', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '11:05:00'), 'Pak Rudi', 233000, 2),
 (3, 'TRX-S003', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '14:28:00'), 'Umum', 360000, 2),
 (4, 'TRX-S004', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '12:32:00'), 'Umum', 139000, 1),
 (5, 'TRX-S005', TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '09:13:00'), 'Bengkel Jaya', 84000, 2),
 (6, 'TRX-S006', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:12:00'), 'Umum', 231000, 2),
 (7, 'TRX-S007', TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '16:32:00'), 'Bengkel Jaya', 85000, 2),
 (8, 'TRX-S008', TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '09:17:00'), 'Mas Dimas', 139000, 2),
 (9, 'TRX-S009', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '10:04:00'), 'Mas Dimas', 40000, 2),
 (10, 'TRX-S010', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '11:37:00'), 'Pak Rudi', 215000, 2),
 (11, 'TRX-S011', TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '19:35:00'), 'Umum', 80000, 2),
 (12, 'TRX-S012', TIMESTAMP(CURDATE() - INTERVAL 12 DAY, '17:16:00'), 'Pak Hasan', 80000, 2),
 (13, 'TRX-S013', TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '10:08:00'), 'Pak Rudi', 52000, 1),
 (14, 'TRX-S014', TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '09:04:00'), 'Umum', 285000, 2),
 (15, 'TRX-S015', TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '16:21:00'), 'Umum', 306000, 2),
 (16, 'TRX-S016', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '11:04:00'), 'Umum', 225000, 1),
 (17, 'TRX-S017', TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '14:22:00'), 'Pak Hasan', 52000, 2),
 (18, 'TRX-S018', TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '19:24:00'), 'Mas Dimas', 115000, 2),
 (19, 'TRX-S019', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '16:28:00'), 'Pak Hasan', 222000, 2),
 (20, 'TRX-S020', TIMESTAMP(CURDATE() - INTERVAL 10 DAY, '16:49:00'), 'Pak Hasan', 284000, 2),
 (21, 'TRX-S021', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '14:25:00'), 'Umum', 770000, 1),
 (22, 'TRX-S022', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '11:07:00'), 'Pak Hasan', 191000, 2),
 (23, 'TRX-S023', TIMESTAMP(CURDATE() - INTERVAL 12 DAY, '13:55:00'), 'Bu Sari', 136000, 2),
 (24, 'TRX-S024', TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '09:40:00'), 'Mas Dimas', 225000, 1),
 (25, 'TRX-S025', TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '12:12:00'), 'Mas Dimas', 67000, 2),
 (26, 'TRX-S026', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '17:39:00'), 'Bengkel Jaya', 80000, 2),
 (27, 'TRX-S027', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:40:00'), 'Mas Dimas', 120000, 2),
 (28, 'TRX-S028', TIMESTAMP(CURDATE() - INTERVAL 0 DAY, '12:06:00'), 'Pak Hasan', 460000, 2);

INSERT INTO transaksi_detail (transaksi_id, sparepart_id, qty, harga, subtotal) VALUES
 (1, 7, 3, 75000, 225000),
 (1, 9, 2, 15000, 30000),
 (2, 13, 1, 165000, 165000),
 (2, 3, 1, 28000, 28000),
 (2, 5, 1, 40000, 40000),
 (3, 5, 3, 40000, 120000),
 (3, 9, 1, 15000, 15000),
 (3, 12, 1, 225000, 225000),
 (4, 1, 1, 35000, 35000),
 (4, 8, 2, 52000, 104000),
 (5, 3, 3, 28000, 84000),
 (6, 1, 1, 35000, 35000),
 (6, 3, 1, 28000, 28000),
 (6, 8, 2, 52000, 104000),
 (6, 2, 2, 32000, 64000),
 (7, 10, 1, 85000, 85000),
 (8, 2, 2, 32000, 64000),
 (8, 1, 1, 35000, 35000),
 (8, 5, 1, 40000, 40000),
 (9, 5, 1, 40000, 40000),
 (10, 11, 1, 45000, 45000),
 (10, 10, 2, 85000, 170000),
 (11, 5, 2, 40000, 80000),
 (12, 5, 2, 40000, 80000),
 (13, 8, 1, 52000, 52000),
 (14, 6, 1, 210000, 210000),
 (14, 7, 1, 75000, 75000),
 (15, 9, 2, 15000, 30000),
 (15, 11, 3, 45000, 135000),
 (15, 10, 1, 85000, 85000),
 (15, 3, 2, 28000, 56000),
 (16, 7, 3, 75000, 225000),
 (17, 8, 1, 52000, 52000),
 (18, 11, 1, 45000, 45000),
 (18, 1, 2, 35000, 70000),
 (19, 10, 2, 85000, 170000),
 (19, 8, 1, 52000, 52000),
 (20, 8, 2, 52000, 104000),
 (20, 1, 1, 35000, 35000),
 (20, 4, 1, 145000, 145000),
 (21, 1, 2, 35000, 70000),
 (21, 5, 1, 40000, 40000),
 (21, 6, 1, 210000, 210000),
 (21, 12, 2, 225000, 450000),
 (22, 8, 3, 52000, 156000),
 (22, 1, 1, 35000, 35000),
 (23, 3, 2, 28000, 56000),
 (23, 1, 1, 35000, 35000),
 (23, 11, 1, 45000, 45000),
 (24, 7, 3, 75000, 225000),
 (25, 1, 1, 35000, 35000),
 (25, 2, 1, 32000, 32000),
 (26, 5, 2, 40000, 80000),
 (27, 5, 3, 40000, 120000),
 (28, 13, 1, 165000, 165000),
 (28, 9, 2, 15000, 30000),
 (28, 5, 1, 40000, 40000),
 (28, 12, 1, 225000, 225000);
