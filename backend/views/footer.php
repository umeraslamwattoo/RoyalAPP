
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-about">
        <a class="footer-brand" href="<?= url() ?>" aria-label="Royal X Casino home"><img src="<?= url('images/logo-240.webp') ?>" srcset="<?= url('images/logo-240.webp') ?> 240w, <?= url('images/logo.webp') ?> 360w" sizes="(min-width: 567px) 170px, (min-width: 434px) 30vw, 130px" width="360" height="240" alt="Royal X Casino" loading="lazy" decoding="async"></a>
      </div>
      <div>
        <h3>Quick Links</h3>
        <ul>
          <li><a href="<?= url('download/') ?>">Download</a></li>
          <li><a href="<?= url('register/') ?>">Register</a></li>
          <li><a href="<?= url('login/') ?>">Login</a></li>
          <li><a href="<?= url('deposit/') ?>">Deposit</a></li>
          <li><a href="<?= url('withdraw/') ?>">Withdraw</a></li>
          <li><a href="<?= url('blog/') ?>">Blog</a></li>
        </ul>
      </div>
      <div>
        <h3>Legal</h3>
        <ul>
          <li><a href="<?= url('about/') ?>">About Us</a></li>
          <li><a href="<?= url('contact-us/') ?>">Contact</a></li>
          <li><a href="<?= url('privacy-policy/') ?>">Privacy Policy</a></li>
          <li><a href="<?= url('terms-conditions/') ?>">Terms &amp; Conditions</a></li>
        </ul>
      </div>
      <div>
        <h3>Contact</h3>
        <ul>
          <!-- TODO: put your real email and location -->
          <li><a href="mailto:contact@example.com">contact@example.com</a></li>
          <li>Your City, Country</li>
        </ul>
      </div>
    </div>
    <p class="footer-bottom">&copy; <?= date('Y') ?> Royal X Casino</p>
  </div>
</footer>

</body>
</html>
