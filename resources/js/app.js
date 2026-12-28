import './bootstrap';
import Alpine from '@alpinejs/csp';
import collapse from '@alpinejs/collapse';

// Self-host (anti-slop tahap 4): Alpine + Chart.js dibundel Vite,
// tidak lagi dimuat dari CDN. window.Chart dipakai script inline dashboard.
Alpine.plugin(collapse);
window.Alpine = Alpine;
window.spMuatChart = () => window.Chart ? Promise.resolve(window.Chart) : import('chart.js/auto').then(m => (window.Chart = m.default));
Alpine.start();
import './alpine-components';
import './layout-app';
import './ujian-kerjakan';
import './guru-nilai';
import './animasi-siswa';
import './login';
import './siswa-profil';
import './admin-dashboard';
import './halaman';
import './nav-ajax';
import './latihan-sheet';
