// DriveEase Admin JavaScript

function toggleSidebar() {
  const sidebar  = document.getElementById('adminSidebar');
  const overlay  = document.getElementById('sidebarOverlay');
  sidebar.classList.toggle('open');
  overlay.classList.toggle('show');
}

document.addEventListener('DOMContentLoaded', function() {
  // Auto-dismiss flash toast
  const flash = document.getElementById('flashMsg');
  if (flash) {
    setTimeout(() => { flash.style.opacity = '0'; flash.style.transition = 'opacity 0.5s'; setTimeout(() => flash.remove(), 500); }, 3000);
  }

  // Image upload preview
  const fileInputs = document.querySelectorAll('.img-upload-input');
  fileInputs.forEach(input => {
    input.addEventListener('change', function() {
      const preview = document.getElementById(this.dataset.preview || 'previewImages');
      if (!preview) return;
      Array.from(this.files).forEach((file, i) => {
        const reader = new FileReader();
        reader.onload = e => {
          const wrap = document.createElement('div');
          wrap.className = 'preview-img-wrap';
          wrap.innerHTML = `<img src="${e.target.result}" alt="preview"><button type="button" class="preview-remove" onclick="this.parentElement.remove()">×</button>`;
          preview.appendChild(wrap);
        };
        reader.readAsDataURL(file);
      });
    });
  });

  // Confirm delete
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function(e) {
      if (!confirm(this.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });

  // Table search
  const tableSearch = document.getElementById('tableSearch');
  if (tableSearch) {
    tableSearch.addEventListener('input', function() {
      const q = this.value.toLowerCase();
      document.querySelectorAll('.searchable-row').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }

  // Drag drop upload
  const uploadArea = document.querySelector('.upload-area');
  if (uploadArea) {
    uploadArea.addEventListener('dragover', e => { e.preventDefault(); uploadArea.classList.add('dragging'); });
    uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('dragging'));
    uploadArea.addEventListener('drop', e => {
      e.preventDefault(); uploadArea.classList.remove('dragging');
      const input = uploadArea.querySelector('input[type=file]');
      if (input) {
        const dt = new DataTransfer();
        Array.from(e.dataTransfer.files).forEach(f => dt.items.add(f));
        input.files = dt.files;
        input.dispatchEvent(new Event('change'));
      }
    });
  }
});
