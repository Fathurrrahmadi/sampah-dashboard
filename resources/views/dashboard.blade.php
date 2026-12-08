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
html,body{height:100%}
body{margin:0;height:100dvh;display:flex;flex-direction:column;overflow:hidden;font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:var(--bg);color:var(--tx)}
header{background:var(--acc);color:#fff;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;flex-shrink:0}
header h1{margin:0;font-size:1.05rem}
header small{opacity:.85;font-size:.8rem}
.hdr-btn{color:#fff;text-decoration:none;font-size:.82rem;border:1px solid rgba(255,255,255,.45);padding:5px 10px;border-radius:6px;white-space:nowrap}
.hdr-btn:hover{background:rgba(255,255,255,.12)}
main{flex:1;min-height:0;width:100%;max-width:1600px;margin:0 auto;padding:10px 14px;display:grid;grid-template-rows:auto auto 1fr;gap:10px}
.grid{display:grid;gap:10px;grid-template-columns:repeat(4,minmax(0,1fr))}
.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:12px 14px;min-width:0}
.card h2{margin:0 0 6px;font-size:.85rem;color:var(--mut);font-weight:600}
.big{font-size:1.45rem;font-weight:700;line-height:1.15}
.cap-card{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:10px 14px}
.cap-card h2{margin:0;white-space:nowrap}
.bar{flex:1;min-width:160px;height:10px;background:var(--line);border-radius:6px;overflow:hidden}
.bar>div{height:100%}
.ok{color:var(--ok)}.warn{color:var(--warn)}.bad{color:var(--bad)}
.bar .ok{background:var(--ok)}.bar .warn{background:var(--warn)}.bar .bad{background:var(--bad)}
.split{display:grid;grid-template-columns:1.15fr 1fr;gap:12px;min-height:0}
.panel{display:flex;flex-direction:column;min-height:0}
.carousel-head{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;flex-shrink:0}
.tabs{display:flex;gap:5px;flex-wrap:wrap}
.tab{background:transparent;color:var(--mut);border:1px solid var(--line);font-size:.78rem;padding:4px 9px;border-radius:999px}
.tab.active{background:var(--acc);color:#fff;border-color:var(--acc)}
.nav-arrows{display:flex;gap:5px}
.nav-btn{background:transparent;color:var(--tx);border:1px solid var(--line);width:26px;height:26px;padding:0;display:grid;place-items:center;border-radius:50%;font-size:.95rem;line-height:1}
.slides{flex:1;min-height:0;display:flex;width:100%;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none;-webkit-overflow-scrolling:touch}
.slides::-webkit-scrollbar{display:none}
.slide{flex:0 0 100%;width:100%;min-width:0;height:100%;display:flex;flex-direction:column;scroll-snap-align:start;overflow:hidden}
.chart-box{flex:1;min-height:0;position:relative;width:100%}
.dots{display:flex;justify-content:center;gap:6px;margin-top:8px;flex-shrink:0}
.dot{width:7px;height:7px;border-radius:50%;background:var(--line);border:0;padding:0;cursor:pointer}
.dot.active{background:var(--acc)}
.map-head{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px;flex-shrink:0}
.map-head h2{margin:0}
.map-form{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
#map{flex:1;min-height:0;border-radius:8px}
.scroll{flex:1;min-height:0;overflow:auto}
table{width:100%;border-collapse:collapse;font-size:.84rem}
th,td{text-align:left;padding:6px 8px;border-bottom:1px solid var(--line);white-space:nowrap}
th{position:sticky;top:0;background:var(--card)}
a{color:var(--acc)}
input,button{font:inherit;font-size:.84rem;padding:5px 9px;border-radius:6px;border:1px solid var(--line);background:var(--card);color:var(--tx)}
button{background:var(--acc);color:#fff;border:0;cursor:pointer}
footer{color:var(--mut);font-size:.75rem;text-align:center;padding:4px 16px 8px;flex-shrink:0}
@media (max-width:900px){
  body{height:auto;overflow:auto}
  main{grid-template-rows:auto}
  .grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .split{grid-template-columns:1fr}
  .chart-box{height:260px}
  #map{height:340px}
}
</style>
</head>
<body>
<header>
  <div>
    <h1>Dashboard Pengelolaan Sampah</h1>
    <small>Telkom University · Direktorat Aset dan Sustainability</small>
  </div>
  <a class="hdr-btn" href="{{ route('ekspor') }}">Unduh rekap (CSV)</a>
</header>
<main>
  <div class="grid">
    <div class="card"><h2>Hari ini</h2><div class="big">{{ number_format($todayKg, 1, ',', '.') }} kg</div></div>
    <div class="card"><h2>Bulan ini</h2><div class="big">{{ number_format($monthKg, 1, ',', '.') }} kg</div></div>
    <div class="card"><h2>Penimbangan bulan ini</h2><div class="big">{{ $monthN }}</div></div>
    <div class="card"><h2>Data terakhir masuk</h2><div class="big" style="font-size:1.1rem">{{ $latest ?? 'Belum ada data' }}</div></div>
  </div>

  <div class="card cap-card">
    <h2>Kapasitas ({{ number_format($telMin, 0, ',', '.') }}–{{ number_format($telMax, 0, ',', '.') }} kg/hari)</h2>
    <div class="bar"><div class="{{ $status[1] }}" style="width:{{ $pct }}%"></div></div>
    <div style="font-size:.85rem;white-space:nowrap">
      <strong class="{{ $status[1] }}">{{ $status[0] }}</strong>
      <span style="color:var(--mut)"> · {{ number_format($todayKg, 0, ',', '.') }} kg ({{ $pct }}%)</span>
    </div>
  </div>

  <div class="split">
    <div class="card panel">
      <div class="carousel-head">
        <div class="tabs" role="tablist" aria-label="Visualisasi data">
          <button type="button" class="tab active" data-slide="0">Berat Harian</button>
          <button type="button" class="tab" data-slide="1">Frekuensi &amp; Rata-rata</button>
          <button type="button" class="tab" data-slide="2">Pola Mingguan</button>
          <button type="button" class="tab" data-slide="3">Data Terbaru</button>
        </div>
        <div class="nav-arrows">
          <button type="button" class="nav-btn" id="prevSlide" aria-label="Sebelumnya">&lsaquo;</button>
          <button type="button" class="nav-btn" id="nextSlide" aria-label="Berikutnya">&rsaquo;</button>
        </div>
      </div>
      <div class="slides" id="slides">
        <section class="slide">
          <h2>Berat sampah per hari (30 hari terakhir)</h2>
          <div class="chart-box"><canvas id="chart"></canvas></div>
        </section>
        <section class="slide">
          <h2>Frekuensi penimbangan &amp; rata-rata berat per hari (30 hari terakhir)</h2>
          <div class="chart-box"><canvas id="freqChart"></canvas></div>
        </section>
        <section class="slide">
          <h2>Total berat sampah per hari dalam seminggu</h2>
          <div class="chart-box"><canvas id="weeklyChart"></canvas></div>
        </section>
        <section class="slide">
          <h2>Penimbangan terbaru</h2>
          <div class="scroll"><table>
            <tr><th>Waktu</th><th>Perangkat</th><th>Berat (kg)</th><th>Lokasi</th></tr>
            @forelse ($recent as $x)
              <tr>
                <td>{{ $x->measured_at?->format('H:i') === '00:00' ? $x->measured_at->format('d M Y') : $x->measured_at?->format('d M Y H:i') }}</td>
                <td>{{ $x->device }}</td>
                <td>{{ number_format($x->grams / 1000, 2, ',', '.') }}</td>
                <td>@if ($x->lat)<a target="_blank" rel="noopener" href="https://www.google.com/maps?q={{ $x->lat }},{{ $x->lng }}">Peta</a>@else - @endif</td>
              </tr>
            @empty
              <tr><td colspan="4">Belum ada data. Jalankan <code>php artisan sampah:sync</code>.</td></tr>
            @endforelse
          </table></div>
        </section>
      </div>
      <div class="dots" id="dots">
        <button type="button" class="dot active" data-slide="0" aria-label="Slide 1"></button>
        <button type="button" class="dot" data-slide="1" aria-label="Slide 2"></button>
        <button type="button" class="dot" data-slide="2" aria-label="Slide 3"></button>
        <button type="button" class="dot" data-slide="3" aria-label="Slide 4"></button>
      </div>
    </div>

    <div class="card panel">
      <div class="map-head">
        <h2>Rute &amp; titik penimbangan</h2>
        <form method="get" class="map-form">
          <input type="date" name="date" value="{{ $date }}">
          <button>Tampilkan</button>
          <span style="color:var(--mut);font-size:.8rem">{{ count($points) }} titik</span>
        </form>
      </div>
      <div id="map"></div>
    </div>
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
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});

new Chart(document.getElementById('freqChart'), {
  type: 'bar',
  data: {
    labels: daily.labels,
    datasets: [
      { type: 'bar', label: 'Jumlah penimbangan', data: daily.count, backgroundColor: '#c8102e', yAxisID: 'yCount', order: 2 },
      { type: 'line', label: 'Rata-rata berat (kg)', data: daily.avg, borderColor: '#1a8a4a', backgroundColor: '#1a8a4a', tension: 0.25, borderWidth: 2, pointRadius: 3, yAxisID: 'yAvg', order: 1 }
    ]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    scales: {
      yCount: { type: 'linear', position: 'left', beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Jumlah' } },
      yAvg: { type: 'linear', position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, title: { display: true, text: 'Rata-rata (kg)' } }
    }
  }
});

const weekly = @json($weekly);
new Chart(document.getElementById('weeklyChart'), {
  type: 'bar',
  data: { labels: weekly.labels, datasets: [{ label: 'Total berat (kg)', data: weekly.data, backgroundColor: '#c8102e' }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

const pts = @json($points);
const map = L.map('map').setView([-6.9733, 107.6302], 15);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
if (pts.length) {
  const line = L.polyline(pts.map(p => [p[0], p[1]]), { color: '#c8102e', weight: 3 }).addTo(map);
  pts.filter(p => p[2] === 'R' && p[3] > 0).forEach(p =>
    L.circleMarker([p[0], p[1]], { radius: 7, color: '#1a1a1a', fillColor: '#ffc107', fillOpacity: 1 })
      .bindPopup((p[4] === '00:00:00' ? '' : p[4] + '<br>') + '<b>' + p[3].toFixed(2) + ' kg</b>').addTo(map));
  map.fitBounds(line.getBounds(), { padding: [20, 20] });
}
window.addEventListener('resize', () => map.invalidateSize());

const slidesEl = document.getElementById('slides');
const tabs = [...document.querySelectorAll('.tab')];
const dots = [...document.querySelectorAll('.dot')];
const lastIdx = tabs.length - 1;
let activeIdx = 0;

function syncUI(idx) {
  activeIdx = Math.max(0, Math.min(lastIdx, idx));
  tabs.forEach((t, i) => t.classList.toggle('active', i === activeIdx));
  dots.forEach((d, i) => d.classList.toggle('active', i === activeIdx));
}

function goToSlide(idx) {
  const target = Math.max(0, Math.min(lastIdx, idx));
  slidesEl.scrollTo({ left: target * slidesEl.clientWidth, behavior: 'smooth' });
  syncUI(target);
}

tabs.forEach(t => t.addEventListener('click', () => goToSlide(+t.dataset.slide)));
dots.forEach(d => d.addEventListener('click', () => goToSlide(+d.dataset.slide)));
document.getElementById('prevSlide').addEventListener('click', () => goToSlide(activeIdx - 1));
document.getElementById('nextSlide').addEventListener('click', () => goToSlide(activeIdx + 1));

let scrollTimer;
slidesEl.addEventListener('scroll', () => {
  clearTimeout(scrollTimer);
  scrollTimer = setTimeout(() => {
    const idx = Math.round(slidesEl.scrollLeft / (slidesEl.clientWidth || 1));
    if (idx !== activeIdx) syncUI(idx);
  }, 60);
});
</script>
</body>
</html>
