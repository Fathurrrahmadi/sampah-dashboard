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

    // Nama kolom di sheet (huruf kecil, tanpa spasi/simbol) untuk tiap field.
    // Kolom dicari lewat nama di baris header, jadi urutan kolom bebas.
    private const ALIASES = [
        'time'     => ['time', 'waktu'],
        'received' => ['receivedat', 'received'],
        'device'   => ['device', 'perangkat'],
        'grams'    => ['weightg', 'grams', 'berat'],
        'lat'      => ['lat', 'latitude'],
        'lng'      => ['lng', 'lon', 'long', 'longitude'],
        'speed'    => ['speedkmh', 'speed'],
        'type'     => ['type', 'tipe'],
    ];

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
        $num = fn (string $v) => $v === '' ? null : (float) str_replace(',', '.', $v);

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $res->body());
        rewind($fh);

        $now = now();
        $idx = [];
        $rows = [];
        $line = 0;
        while (($c = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            $line++;
            if ($line === 1) {                                   // baris 1 = header
                $idx = $this->mapHeader($c);
                if (!isset($idx['grams'])) {
                    $this->error('Kolom berat (Weight_g) tidak ditemukan di baris header.');
                    return self::FAILURE;
                }
                continue;
            }
            if ($line <= $after || trim(implode('', $c)) === '') continue;

            $get = fn (string $k) => isset($idx[$k]) ? trim($c[$idx[$k]] ?? '') : '';
            $t = $this->when([$get('time'), $get('received')], $tz);
            if (!$t) continue;

            $g = $num($get('grams'));
            $type = strtoupper($get('type'));
            if (!in_array($type, ['R', 'T'], true)) {
                $type = $g === null ? 'T' : 'R';                 // tanpa berat = titik rute
            }

            $rows[] = [
                'sheet_row'   => $line,
                'measured_at' => $t,
                'device'      => $get('device'),
                'type'        => $type,
                'grams'       => $g,
                'lat'         => $num($get('lat')),
                'lng'         => $num($get('lng')),
                'speed'       => $num($get('speed')),
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }
        fclose($fh);

        foreach (array_chunk($rows, 100) as $chunk) {
            Reading::upsert($chunk, ['sheet_row'], ['measured_at', 'device', 'type', 'grams', 'lat', 'lng', 'speed', 'updated_at']);
        }
        $this->info('Sinkron: ' . count($rows) . ' baris baru.');
        return self::SUCCESS;
    }

    private function mapHeader(array $header): array
    {
        $norm = array_map(
            fn ($x) => preg_replace('/[^a-z0-9]/', '', strtolower(ltrim((string) $x, "\xEF\xBB\xBF"))),
            $header
        );
        $idx = [];
        foreach (self::ALIASES as $key => $names) {
            foreach ($names as $n) {
                $i = array_search($n, $norm, true);
                if ($i !== false) {
                    $idx[$key] = $i;
                    break;
                }
            }
        }
        return $idx;
    }

    // Kolom Time dicoba dulu, kalau kosong atau "no clock" pakai Received at
    private function when(array $candidates, string $tz): ?string
    {
        foreach ($candidates as $s) {
            if ($s === '') continue;
            try {
                return Carbon::parse($s, $tz)->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
            }
        }
        return null;
    }
}
