# Arsitektur PrintHub

PrintHub dibangun dengan arsitektur **6 Microservices + 1 Web Frontend**, masing-masing sebagai proyek Laravel terpisah dengan database MySQL sendiri.

## Diagram Arsitektur

```mermaid
flowchart LR
    Browser["Browser (Pelanggan & Admin)"] --> FE["web-frontend :8000<br/>(Blade + Tailwind + Alpine.js)"]

    FE -->|REST JSON + JWT| AUTH["auth-service :8001<br/>DB: print_auth"]
    FE -->|REST JSON + JWT| CAT["catalog-service :8002<br/>DB: print_catalog"]
    FE -->|REST JSON + JWT| ORD["order-service :8003<br/>DB: print_order"]
    FE -->|REST JSON + JWT| FILE["file-service :8004<br/>DB: print_file"]
    FE -->|REST JSON + JWT| PAY["payment-service :8005<br/>DB: print_payment"]
    FE -->|REST JSON + JWT| STK["stock-service :8006<br/>DB: print_stock"]

    ORD -->|"POST /internal/price/calculate (X-Service-Key)"| CAT
    ORD -->|"POST /internal/stock/consume (X-Service-Key)"| STK
    ORD -->|"GET /internal/orders/{id}/payment-status (X-Service-Key)"| PAY
    FILE -->|"GET /internal/orders/{id} (X-Service-Key)"| ORD
    PAY -->|"GET /internal/orders/{id} (X-Service-Key)"| ORD
```

## Ringkasan Layanan & Port

| Layanan | Folder | Port | Database | Fungsi Utama |
|---|---|---|---|---|
| Web Frontend | `web-frontend` | 8000 | *(session file)* | Antarmuka pelanggan & admin |
| Auth Service | `auth-service` | 8001 | `print_auth` | Registrasi, login, penerbitan JWT (HS256) |
| Catalog Service | `catalog-service` | 8002 | `print_catalog` | Produk, opsi harga, kalkulator harga |
| Order Service | `order-service` | 8003 | `print_order` | Pembuatan pesanan, snapshot harga, transisi status |
| File Service | `file-service` | 8004 | `print_file` | Unggah/unduh dokumen cetak privat & hitung halaman PDF |
| Payment Service | `payment-service` | 8005 | `print_payment` | Bukti transfer, verifikasi admin, tunai, laporan pendapatan |
| Stock Service | `stock-service` | 8006 | `print_stock` | Stok bahan, restock, riwayat, consume atomik & idempoten |

## Mekanisme Keamanan & Toleransi Kegagalan

- **Autentikasi Pengguna:** JWT (HS256) diterbitkan oleh `auth-service` dan divalidasi secara lokal di setiap layanan menggunakan `JWT_SECRET` yang sama.
- **Komunikasi Internal:** Endpoint `/internal/*` diproteksi header `X-Service-Key` (`INTERNAL_KEY`) dan tidak terekspos ke browser.
- **Timeout & Fallback:** Seluruh panggilan HTTP antar layanan memiliki timeout **5 detik**; jika layanan tujuan mati atau gagal, layanan pemanggil mengembalikan **HTTP 503** dengan pesan jelas tanpa crash.
