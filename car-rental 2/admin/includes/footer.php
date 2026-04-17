  </div><!-- /admin-body -->
</div><!-- /admin-main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
<script>
// Close sidebar on outside click (mobile)
document.addEventListener('click', function(e) {
  const sb = document.getElementById('adminSidebar');
  if (sb && sb.classList.contains('open') && !sb.contains(e.target) && !e.target.closest('[onclick]')) {
    sb.classList.remove('open');
  }
});
// Image preview
document.querySelectorAll('input[type="file"][data-preview]').forEach(function(input) {
  input.addEventListener('change', function() {
    var pid = this.dataset.preview;
    var prev = document.getElementById(pid);
    if (!prev) return;
    prev.innerHTML = '';
    Array.from(this.files).forEach(function(file) {
      var reader = new FileReader();
      reader.onload = function(e) {
        var img = document.createElement('img');
        img.src = e.target.result;
        prev.appendChild(img);
      };
      reader.readAsDataURL(file);
    });
  });
});
// Camera capture
var camBtn = document.getElementById('cameraCapBtn');
var camInput = document.getElementById('cameraInput');
if (camBtn && camInput) camBtn.addEventListener('click', function() { camInput.click(); });
if (camInput) {
  camInput.addEventListener('change', function() {
    var pid = this.dataset.preview;
    var prev = document.getElementById(pid);
    if (!prev) return;
    Array.from(this.files).forEach(function(file) {
      var reader = new FileReader();
      reader.onload = function(e) {
        var img = document.createElement('img');
        img.src = e.target.result;
        prev.appendChild(img);
      };
      reader.readAsDataURL(file);
    });
  });
}
</script>
<?php if (isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
