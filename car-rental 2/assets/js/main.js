// ============================================
// DriveEase - Main JavaScript
// ============================================

document.addEventListener('DOMContentLoaded', function () {

  // ─── Flatpickr Date Pickers ──────────────
  const today = new Date().toISOString().split('T')[0];

  function initDatePickers(startId, endId) {
    const startEl = document.getElementById(startId);
    const endEl   = document.getElementById(endId);
    if (!startEl) return;

    const startPicker = flatpickr(startEl, {
      minDate: 'today',
      dateFormat: 'Y-m-d',
      onChange: function (selectedDates) {
        if (selectedDates[0]) {
          endPicker.set('minDate', selectedDates[0]);
          if (endEl && endEl.value && new Date(endEl.value) <= selectedDates[0]) {
            endPicker.clear();
          }
        }
      }
    });
    const endPicker = flatpickr(endEl, {
      minDate: 'today',
      dateFormat: 'Y-m-d'
    });
    return { startPicker, endPicker };
  }

  initDatePickers('start_date', 'end_date');
  initDatePickers('pickup_date', 'return_date');

  // Hero search button
  const heroBtn = document.getElementById('heroSearchBtn');
  if (heroBtn) {
    heroBtn.addEventListener('click', function () {
      const s = document.getElementById('pickup_date')?.value || '';
      const e = document.getElementById('return_date')?.value || '';
      const cat = document.getElementById('hero_category')?.value || '';
      let url = window.SITE_URL + '/cars.php?';
      if (s) url += 'start_date=' + s + '&';
      if (e) url += 'end_date=' + e + '&';
      if (cat) url += 'category=' + cat;
      window.location.href = url;
    });
  }

  // ─── Scroll Animations ───────────────────
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });
  document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));

  // ─── Counter Animation ───────────────────
  document.querySelectorAll('.counter').forEach(el => {
    const target = parseInt(el.dataset.target) || 0;
    const suffix = el.dataset.suffix || '';
    let current = 0;
    const step = Math.ceil(target / 60);
    const timer = setInterval(() => {
      current += step;
      if (current >= target) { current = target; clearInterval(timer); }
      el.textContent = current.toLocaleString('en-IN') + suffix;
    }, 25);
  });

  // ─── Gallery Thumbnails ──────────────────
  document.querySelectorAll('.gallery-thumb').forEach(thumb => {
    thumb.addEventListener('click', function () {
      const main = document.getElementById('mainGalleryImg');
      if (main) main.src = this.dataset.src;
      document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('active'));
      this.classList.add('active');
    });
  });

  // ─── Booking Date Summary Update ─────────
  function updateBookingSummary() {
    const s = document.getElementById('start_date')?.value;
    const e = document.getElementById('end_date')?.value;
    const ppd = parseFloat(document.getElementById('price_per_day')?.value) || 0;
    if (!s || !e || !ppd) return;
    const days = Math.max(1, Math.ceil((new Date(e) - new Date(s)) / 86400000));
    const total = days * ppd;
    const fmtTotal = '₹' + total.toLocaleString('en-IN');
    const daysEl = document.getElementById('summary_days');
    const totalEl = document.getElementById('total_calc');
    const btnEl = document.querySelector('[data-submit-btn]');
    const hiddenTotal = document.getElementById('total_amount_hidden');
    if (daysEl) daysEl.textContent = days + ' day' + (days > 1 ? 's' : '');
    if (totalEl) totalEl.textContent = fmtTotal;
    if (hiddenTotal) hiddenTotal.value = total;
    if (btnEl) btnEl.textContent = 'Confirm Booking — ' + fmtTotal;
    const pickupEl = document.getElementById('s_pickup');
    const returnEl = document.getElementById('s_return');
    if (pickupEl) pickupEl.textContent = s;
    if (returnEl) returnEl.textContent = e;
  }
  document.getElementById('start_date')?.addEventListener('change', updateBookingSummary);
  document.getElementById('end_date')?.addEventListener('change', updateBookingSummary);

  // ─── Payment Method Highlight ────────────
  document.querySelectorAll('.pay-radio').forEach(radio => {
    radio.addEventListener('change', function () {
      document.querySelectorAll('.pay-option').forEach(opt => {
        opt.style.borderColor = '#e5e7eb';
        opt.style.background = '#f9fafb';
      });
      if (this.checked) {
        const opt = this.closest('label').querySelector('.pay-option');
        if (opt) { opt.style.borderColor = '#16a34a'; opt.style.background = '#f0fdf4'; }
      }
    });
  });
  document.querySelector('.pay-radio:checked')?.dispatchEvent(new Event('change'));

  // ─── Price Range Display ─────────────────
  const range = document.getElementById('priceRange');
  const display = document.getElementById('priceDisplay');
  if (range && display) {
    range.addEventListener('input', function () {
      display.textContent = '₹' + parseInt(this.value).toLocaleString('en-IN');
    });
  }

  // ─── Image Preview (Admin Upload) ────────
  const imgInputs = document.querySelectorAll('input[type="file"][data-preview]');
  imgInputs.forEach(input => {
    input.addEventListener('change', function () {
      const previewId = this.dataset.preview;
      const preview = document.getElementById(previewId);
      if (!preview) return;
      preview.innerHTML = '';
      Array.from(this.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = e => {
          const img = document.createElement('img');
          img.src = e.target.result;
          img.style.cssText = 'width:80px;height:60px;object-fit:cover;border-radius:8px;border:2px solid #bbf7d0;';
          preview.appendChild(img);
        };
        reader.readAsDataURL(file);
      });
    });
  });

  // ─── Camera Capture ──────────────────────
  const cameraBtn = document.getElementById('cameraBtn');
  const cameraInput = document.getElementById('cameraInput');
  if (cameraBtn && cameraInput) {
    cameraBtn.addEventListener('click', () => cameraInput.click());
  }

  // ─── Book Now Button – append dates ──────
  const bookBtn = document.getElementById('bookNowBtn');
  function updateBookUrl() {
    const s = document.getElementById('start_date')?.value;
    const e = document.getElementById('end_date')?.value;
    if (bookBtn && s && e) {
      const base = bookBtn.getAttribute('data-base-url') || bookBtn.href.split('?')[0];
      bookBtn.href = base + '?car_id=' + (bookBtn.dataset.carId || '') + '&start_date=' + s + '&end_date=' + e;
    }
  }
  document.getElementById('start_date')?.addEventListener('change', updateBookUrl);
  document.getElementById('end_date')?.addEventListener('change', updateBookUrl);

  // Set SITE_URL globally
  window.SITE_URL = document.querySelector('meta[name="site-url"]')?.content || '';

});

// ─── Print Bill ──────────────────────────
function printBill() { window.print(); }
