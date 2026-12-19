import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

// Self-host (anti-slop tahap 4): Alpine + Chart.js dibundel Vite,
// tidak lagi dimuat dari CDN. window.Chart dipakai script inline dashboard.
window.Alpine = Alpine;
window.Chart = Chart;
Alpine.start();
import './layout-app';
import './ujian-kerjakan';
import './latihan-sheet-soal';
import './guru-nilai';
import './animasi-siswa';
import './login';
import './siswa-profil';
import './guru-latihan-sheet';
import './admin-dashboard';
import './halaman';
