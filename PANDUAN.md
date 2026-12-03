# Dashboard Sampah (Laravel)

## Pasang sekali
    bash setup.sh

## Hubungkan ke Google Sheet (Code.gs tidak diubah)
1. Buka spreadsheet > File > Share > Publish to web.
2. Pilih sheet "Log" dan format "Comma-separated values (.csv)", klik Publish.
3. Salin link-nya ke `SHEET_CSV_URL=` di file `.env`.

## Jalankan
    php artisan sampah:sync     # tarik data dari sheet
    php artisan serve           # buka http://127.0.0.1:8000
    php artisan schedule:work   # (opsional) sinkron otomatis tiap menit

Catatan: baris tanpa berat dianggap titik rute (T), baris dengan berat dianggap penimbangan (R).
Waktu di sheet dibaca sebagai WIB.

Berat 0 atau negatif (drift sensor saat kosong) disimpan tetapi tidak dihitung di total, grafik, dan ekspor.
