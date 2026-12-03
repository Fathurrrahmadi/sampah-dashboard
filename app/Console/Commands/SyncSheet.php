<?php

namespace App\Console\Commands;

use App\Models\Reading;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncSheet extends Command
{
    protected $signature = 'sampah:sync';
    protected $description = 'Ambil baris baru dari Google Sheet (CSV publish) ke database';

    public function handle(): int
    {
        $url = config('sampah.sheet_csv_url');
        if (!$url) {
            $this->error('SHEET_CSV_URL belum diisi di .env');
            return self::FAILURE;
        }

        $res = Http::timeout(60)->get($url);
        if (!$res->ok()) {
            $this->error('Gagal mengambil CSV: HTTP ' . $res->status());
            return self::FAILURE;
        }

        $tz = config('app.timezone');
        $after = (int) (Reading::max('sheet_row') ?? 1);
        $num = fn ($v) => trim((string) $v) === '' ? null : (float) str_replace(',', '.', trim($v));
        $when = function (array $c) use ($tz) {
            foreach ([0, 5] as $i) {                      // Time, lalu Received at kalau "no clock"
                try {
                    $s = trim($c[$i] ?? '');
                    if ($s === '') continue;          // sel kosong: pakai kolom berikutnya
                    return Carbon::parse($s, $tz)->format('Y-m-d H:i:s');
                } catch (\Throwable $e) {
                }
            }
            return null;
        };

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $res->body());
        rewind($fh);

        $now = now();
        $rows = [];
        $line = 0;
        while (($c = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            $line++;
            if ($line <= 1 || $line <= $after) continue;       // baris 1 = header
            if (count($c) < 6 || trim(implode('', $c)) === '') continue;
            $t = $when($c);
            if (!$t) continue;
            $g = $num($c[2] ?? null);
            $rows[] = [
                'sheet_row'   => $line,
                'measured_at' => $t,
                'device'      => trim($c[4] ?? ''),
                'type'        => $g === null ? 'T' : 'R',     // tanpa berat = titik rute
                'grams'       => $g,
                'lat'         => $num($c[6] ?? null),
                'lng'         => $num($c[7] ?? null),
                'speed'       => null,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }
        fclose($fh);

        foreach (array_chunk($rows, 100) as $chunk) {
            Reading::upsert($chunk, ['sheet_row'], ['measured_at', 'device', 'type', 'grams', 'lat', 'lng', 'updated_at']);
        }
        $this->info('Sinkron: ' . count($rows) . ' baris baru.');
        return self::SUCCESS;
    }
}
