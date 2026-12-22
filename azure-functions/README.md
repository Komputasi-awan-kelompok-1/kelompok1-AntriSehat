# Azure Functions — Reset Antrean Harian (Tantangan K05)

Fungsi **Timer Trigger** yang memanggil endpoint reset antrean AntriSehat setiap pukul **00.00 WIB**.

| Hal | Nilai |
| --- | --- |
| Function App | `func-k05-antrisehat` (Consumption, Windows, Node.js 24, Malaysia West) |
| Fungsi | `ResetAntreanHarian` |
| Jadwal (NCRONTAB, UTC) | `0 0 17 * * *` = 17.00 UTC = 00.00 WIB |
| Endpoint yang dipanggil | `POST /api/queues/reset-daily` pada Web App `web-k05-antrisehat` |
| Otentikasi | Header `X-Staff-Token` |

## App settings

Nilai tidak disimpan di repo; diisi di **Function App → Environment variables**.

| Nama | Isi |
| --- | --- |
| `RESET_URL` | URL lengkap endpoint reset di Web App |
| `STAFF_API_TOKEN` | Token staf, harus sama dengan `STAFF_API_TOKEN` di Web App |

## Cara kerja

1. Timer memicu fungsi pada 17.00 UTC (runtime Azure Functions memakai UTC).
2. Fungsi mengirim `POST` ke `RESET_URL` dengan header `X-Staff-Token`.
3. Web App menutup antrean hari-hari sebelumnya (aman dijalankan berulang) dan membalas JSON.
4. Status HTTP dan isi respons ditulis ke log; selain 2xx dianggap gagal.

## Catatan

- Function App berada di Malaysia West karena kuota paket Consumption di Japan East bernilai 0 pada subscription Azure for Students.
- Kode di folder ini sama dengan yang terpasang lewat editor portal; folder ini adalah salinan sumbernya dan tidak di-deploy oleh workflow GitHub Actions Web App.
- Database harus dalam keadaan menyala saat fungsi berjalan.
