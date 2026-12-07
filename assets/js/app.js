// assets/js/app.js
document.addEventListener('DOMContentLoaded', function () {

  // 1. Tombol menu (mobile)
  var toggle = document.getElementById('menuToggle');
  var sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function (ev) { sidebar.classList.toggle('open'); ev.stopPropagation(); });
    document.addEventListener('click', function (ev) {
      if (sidebar.classList.contains('open') && !sidebar.contains(ev.target)) sidebar.classList.remove('open');
    });
  }

  // 2. Konfirmasi sebelum hapus
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // 3. Tombol loading saat uji INDEX berjalan
  document.querySelectorAll('button[data-loading]').forEach(function (b) {
    b.form && b.form.addEventListener('submit', function () {
      b.textContent = b.getAttribute('data-loading');
      setTimeout(function () { b.disabled = true; }, 0);
    });
  });

  // 4. Halaman uji: isi nilai contoh & tampilkan operator hanya untuk rating
  var jenis = document.getElementById('jenis');
  var opBox = document.getElementById('opBox');
  function aturOperator() { if (jenis && opBox) opBox.style.display = (jenis.value === 'rating') ? '' : 'none'; }
  if (jenis) { jenis.addEventListener('change', aturOperator); aturOperator(); }
  document.querySelectorAll('[data-fill]').forEach(function (c) {
    c.addEventListener('click', function () {
      if (jenis) { jenis.value = c.getAttribute('data-fill'); aturOperator(); }
      var n = document.getElementById('nilai');
      if (n) { n.value = c.getAttribute('data-nilai'); n.focus(); }
    });
  });

  // 5. Perubahan jumlah baris langsung memperbarui hasil produk
  var perProduk = document.querySelector('select[name="per"]');
  if (perProduk) {
    perProduk.addEventListener('change', function () {
      perProduk.form.submit();
    });
  }

  // 6. Grafik: setiap <canvas data-chart='{...}'> digambar dengan Chart.js
  if (window.Chart) {
    document.querySelectorAll('canvas[data-chart]').forEach(function (cv) {
      var cfg = JSON.parse(cv.getAttribute('data-chart'));
      new Chart(cv, {
        type: cfg.type,
        data: { labels: cfg.labels, datasets: cfg.datasets },
        options: {
          responsive: true, maintainAspectRatio: false,
          plugins: { legend: { display: cfg.datasets.length > 1 || cfg.type === 'line' } },
          scales: { y: { beginAtZero: true } }
        }
      });
    });
  }
});
