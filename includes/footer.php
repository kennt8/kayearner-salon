<?php if (($layout ?? 'public') === 'app'): ?>
    </main>
    </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/site.js" defer></script>
<?php else: ?>
</main>
<footer class="pub-footer">
    <div class="footer-grid">
        <div class="footer-brand">
            <img class="footer-logo" src="<?= BASE_URL ?>/assets/images/logo-sm.png" alt="Kayearner">
            <p>A considered salon for hair, colour, and quiet luxury. Appointments are reserved online; you pay in cash when you visit.</p>
        </div>
        <div>
            <h3>Visit</h3>
            <ul>
                <li><a href="<?= BASE_URL ?>/index.php#atelier">The atelier</a></li>
                <li><a href="<?= BASE_URL ?>/services.php">Service menu</a></li>
                <li><a href="<?= BASE_URL ?>/index.php#stylists">Stylists</a></li>
                <li><a href="<?= BASE_URL ?>/index.php#visit">How booking works</a></li>
            </ul>
        </div>
        <div>
            <h3>Account</h3>
            <ul>
                <li><a href="<?= BASE_URL ?>/register.php">Create an account</a></li>
                <li><a href="<?= BASE_URL ?>/login.php">Log in</a></li>
                <li><a href="<?= BASE_URL ?>/client/book.php">Book a visit</a></li>
            </ul>
        </div>
        <div>
            <h3>The house</h3>
            <p class="footer-note">Kayearner Salon<br>Appointment management<br>Cash payment at the salon</p>
        </div>
    </div>
    <div class="footer-base">
        <span>Kayearner Salon</span>
        <span class="footer-rule"></span>
        <span>Appointment management system · IM101</span>
    </div>
</footer>
<script src="<?= BASE_URL ?>/assets/js/site.js" defer></script>
<?php endif; ?>
</body>
</html>
