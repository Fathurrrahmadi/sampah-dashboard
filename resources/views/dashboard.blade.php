<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Sampah Telkom University</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
<style>
:root{--bg:#f4f5f7;--card:#fff;--tx:#1c2430;--mut:#6b7684;--ok:#1a8a4a;--warn:#c77d00;--bad:#c62828;--acc:#c8102e;--line:#e3e6ea}
@media (prefers-color-scheme: dark){:root{--bg:#12161c;--card:#1b222b;--tx:#e8ecf1;--mut:#97a3b2;--line:#2a333f}}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:var(--bg);color:var(--tx)}
header{background:var(--acc);color:#fff;padding:14px 20px}
header h1{margin:0;font-size:1.15rem}
header small{opacity:.85}
main{max-width:1100px;margin:0 auto;padding:16px;display:grid;gap:16px}
.grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:16px}
.card h2{margin:0 0 10px;font-size:.95rem;color:var(--mut);font-weight:600}
.big{font-size:1.8rem;font-weight:700}
.bar{height:12px;background:var(--line);border-radius:6px;overflow:hidden;margin:10px 0}
.bar>div{height:100%}
.ok{color:var(--ok)}.warn{color:var(--warn)}.bad{color:var(--bad)}
.bar .ok{background:var(--ok)}.bar .warn{background:var(--warn)}.bar .bad{background:var(--bad)}
#map{height:380px;border-radius:8px}
.scroll{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:.9rem}
th,td{text-align:left;padding:8px;border-bottom:1px solid var(--line);white-space:nowrap}
a{color:var(--acc)}
input,button{font:inherit;padding:6px 10px;border-radius:6px;border:1px solid var(--line);background:var(--card);color:var(--tx)}
button{background:var(--acc);color:#fff;border:0;cursor:pointer}
footer{color:var(--mut);font-size:.8rem;text-align:center;padding:8px 16px 24px}
</style>
</head>
<body>
<header>
  <h1>Dashboard Pengelolaan Sampah</h1>
  <small>Telkom University · Direktorat Aset dan Sustainability</small>
</header>
<main>
  <div class="grid">
    <div class="card"><h2>Hari ini</h2><div class="big">{{ number_format($todayKg, 1, ',', '.') }} kg</div></div>
    <div class="card"><h2>Bulan ini</h2><div class="big">{{ number_format($monthKg, 1, ',', '.') }} kg</div></div>
    <div class="card"><h2>Penimbangan bulan ini</h2><div class="big">{{ $monthN }}</div></div>
    <div class="card"><h2>Data terakhir masuk</h2><div class="big" style="font-size:1.2rem">{{ $latest ?? 'Belum ada data' }}</div></div>
  </div>

  <div class="card">
    <h2>Indikator kapasitas ({{ number_format($telMin, 0, ',', '.') }}–{{ number_format($telMax, 0, ',', '.') }} kg/hari)</h2>
    <div class="bar"><div class="{{ $status[1] }}" style="width:{{ $pct }}%"></div></div>
    <strong class="{{ $status[1] }}">{{ $status[0] }}</strong>
    <span style="color:var(--mut)"> · total berat tercatat hari ini {{ number_format($todayKg, 0, ',', '.') }} kg ({{ $pct }}% dari batas atas)</span>
  </div>

  <div class="card"><h2>Berat sampah per hari (30 hari terakhir)</h2><canvas id="chart" height="110"></canvas></div>

  <div class="card">
    <h2>Rute dan titik penimbangan</h2>
    <form method="get" style="margin-bottom:10px;display:flex;gap:8px;flex-wrap:wrap">
      <input type="date" name="date" value="{{ $date }}"><button>Tampilkan</button>
      <span style="color:var(--mut);align-self:center">{{ count($points) }} titik pada {{ $date }}</span>
    </form>
    <div id="map"></div>
  </div>

  <div class="card">
    <h2>Penimbangan terbaru</h2>
    <div class="scroll"><table>
      <tr><th>Waktu</th><th>Perangkat</th><th>Berat (kg)</th><th>Lokasi</th></tr>
      @forelse ($recent as $x)
        <tr>
          <td>{{ $x->measured_at?->format('d M Y H:i') }}</td>
          <td>{{ $x->device }}</td>
          <td>{{ number_format($x->grams / 1000, 2, ',', '.') }}</td>
          <td>@if ($x->lat)<a target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $x->lat }},{{ $x->lng }}">Peta</a>@else - @endif</td>
        </tr>
      @empty
        <tr><td colspan="4">Belum ada data. Jalankan <code>php artisan sampah:sync</code>.</td></tr>
      @endforelse
    </table></div>
    <p><a href="{{ route('ekspor') }}">Unduh rekap (CSV)</a></p>
  </div>
</main>
<footer>Purwarupa alat bantu pencatatan internal, belum ditera dan bukan alat ukur untuk transaksi.</footer>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const daily = @json($daily);
new Chart(document.getElementById('chart'), {
  type: 'bar',
  data: { labels: daily.labels, datasets: [{ label: 'Berat (kg)', data: daily.data, backgroundColor: '#c8102e' }] },
  options: { responsive: true, plugins: { legend: { display: false } } }
});

const pts = @json($points);
const map = L.map('map').setView([-6.9733, 107.6302], 15);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
if (pts.length) {
  const line = L.polyline(pts.map(p => [p[0], p[1]]), { color: '#c8102e', weight: 3 }).addTo(map);
  pts.filter(p => p[2] === 'R' && p[3] > 0).forEach(p =>
    L.circleMarker([p[0], p[1]], { radius: 7, color: '#1a1a1a', fillColor: '#ffc107', fillOpacity: 1 })
      .bindPopup(p[4] + '<br><b>' + p[3].toFixed(2) + ' kg</b>').addTo(map));
  map.fitBounds(line.getBounds(), { padding: [20, 20] });
}
</script>
</body>
</html>
