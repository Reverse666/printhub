# Entity Relationship Diagram (ERD) per Layanan

Setiap microservice memiliki database MySQL sendiri tanpa foreign key lintas database. Relasi antar layanan hanya berupa kolom ID integer biasa.

## 1. auth-service (`print_auth`)

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        string no_hp
        string password
        enum role "admin | pelanggan"
        timestamp created_at
        timestamp updated_at
    }
```

## 2. catalog-service (`print_catalog`)

```mermaid
erDiagram
    products ||--o{ price_options : memiliki
    products {
        bigint id PK
        string nama
        enum jenis "dokumen | fotokopi | banner | stiker | kartu_nama | undangan"
        enum satuan "lembar | pcs | meter"
        text deskripsi
        boolean aktif
        timestamp created_at
        timestamp updated_at
    }
    price_options {
        bigint id PK
        bigint product_id FK
        string ukuran
        enum warna "bw | warna | -"
        int harga_per_satuan
        string bahan
        decimal pemakaian_per_satuan
        timestamp created_at
        timestamp updated_at
    }
```

## 3. order-service (`print_order`)

```mermaid
erDiagram
    orders ||--o{ order_items : berisi
    orders {
        bigint id PK
        string kode UK
        bigint user_id "ID dari auth-service"
        string nama_pelanggan "snapshot"
        int total
        enum status "diterima | dicetak | selesai | diambil | dibatalkan"
        datetime estimasi_selesai
        text catatan
        timestamp created_at
        timestamp updated_at
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id "ID dari catalog-service"
        string nama_produk "snapshot"
        json spesifikasi
        int kuantitas
        int harga_per_satuan "snapshot"
        int subtotal
        string bahan
        decimal kebutuhan_bahan
    }
```

## 4. file-service (`print_file`)

```mermaid
erDiagram
    order_files {
        bigint id PK
        bigint order_id "ID dari order-service"
        bigint user_id "ID dari auth-service"
        string nama_asli
        string file_path
        string mime
        bigint ukuran
        int jumlah_halaman
        timestamp created_at
        timestamp updated_at
    }
```

## 5. payment-service (`print_payment`)

```mermaid
erDiagram
    payments {
        bigint id PK
        bigint order_id "ID dari order-service"
        bigint user_id "ID dari auth-service"
        int jumlah
        enum metode "transfer | tunai"
        string bukti
        enum status "menunggu | diterima | ditolak"
        text catatan_admin
        bigint diverifikasi_oleh "ID admin"
        timestamp created_at
        timestamp updated_at
    }
```

## 6. stock-service (`print_stock`)

```mermaid
erDiagram
    stocks ||--o{ stock_movements : mencatat
    stocks {
        bigint id PK
        string bahan UK
        string nama
        enum satuan "lembar | meter | pcs"
        decimal jumlah
        decimal batas_minimum
        timestamp created_at
        timestamp updated_at
    }
    stock_movements {
        bigint id PK
        bigint stock_id FK
        enum tipe "masuk | keluar"
        decimal jumlah
        bigint order_id "ID dari order-service"
        string keterangan
        timestamp created_at
        timestamp updated_at
    }
```
