<footer class="footer">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-4">
        <div class="footer-brand">
          <div class="brand-icon"><i class="fas fa-car-side"></i></div>
          Drive<span class="accent">Ease</span>
        </div>
        <p style="font-size:.87rem;line-height:1.7;max-width:300px;">India's trusted car rental platform. Affordable rates, clean cars, and hassle-free booking across major cities.</p>
        <div class="d-flex gap-2 mt-4">
          <a href="#" class="social-btn"><i class="fab fa-facebook-f"></i></a>
          <a href="#" class="social-btn"><i class="fab fa-instagram"></i></a>
          <a href="#" class="social-btn"><i class="fab fa-twitter"></i></a>
          <a href="https://wa.me/<?= getSetting('site_whatsapp','919876543210') ?>" class="social-btn" target="_blank"><i class="fab fa-whatsapp"></i></a>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Quick Links</h6>
        <a href="<?= SITE_URL ?>/" class="footer-link"><i class="fas fa-chevron-right"></i>Home</a>
        <a href="<?= SITE_URL ?>/cars.php" class="footer-link"><i class="fas fa-chevron-right"></i>Browse Cars</a>
        <a href="<?= SITE_URL ?>/about.php" class="footer-link"><i class="fas fa-chevron-right"></i>About Us</a>
        <a href="<?= SITE_URL ?>/contact.php" class="footer-link"><i class="fas fa-chevron-right"></i>Contact</a>
      </div>
      <div class="col-6 col-lg-3">
        <h6>Car Types</h6>
        <a href="<?= SITE_URL ?>/cars.php?category=1" class="footer-link"><i class="fas fa-chevron-right"></i>Hatchback</a>
        <a href="<?= SITE_URL ?>/cars.php?category=2" class="footer-link"><i class="fas fa-chevron-right"></i>Sedan</a>
        <a href="<?= SITE_URL ?>/cars.php?category=3" class="footer-link"><i class="fas fa-chevron-right"></i>SUV</a>
        <a href="<?= SITE_URL ?>/cars.php?category=4" class="footer-link"><i class="fas fa-chevron-right"></i>MUV / MPV</a>
        <a href="<?= SITE_URL ?>/cars.php?category=6" class="footer-link"><i class="fas fa-chevron-right"></i>Electric</a>
      </div>
      <div class="col-lg-3">
        <h6>Contact Info</h6>
        <div class="footer-link"><i class="fas fa-phone"></i><?= getSetting('site_phone','+91 98765 43210') ?></div>
        <div class="footer-link"><i class="fab fa-whatsapp"></i>WhatsApp Available</div>
        <div class="footer-link"><i class="fas fa-envelope"></i><?= getSetting('site_email','info@driveease.com') ?></div>
        <div class="footer-link"><i class="fas fa-map-marker-alt"></i><?= getSetting('site_address','Pune, Maharashtra') ?></div>
        <div class="footer-link"><i class="fas fa-clock"></i><?= getSetting('support_hours','Mon-Sun: 7AM – 10PM') ?></div>
      </div>
    </div>
    <div class="footer-bottom">
      <div>© <?= date('Y') ?> DriveEase. All rights reserved. | Made with ❤️ in India</div>
      <div style="display:flex;gap:16px;">
        <span>🔒 Secure Payments</span>
        <span>🚗 Insured Fleet</span>
        <span>📞 24/7 Support</span>
      </div>
    </div>
  </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Flatpickr -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<!-- Custom JS -->
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>

<?php if(isset($extraScripts)) echo $extraScripts; ?>
</body>
</html>
