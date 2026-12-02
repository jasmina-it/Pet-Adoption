<footer>
    <div class="footer-inner">
        <a href="index.php" class="footer-logo">🐾 PawHome</a>
        <nav class="footer-links" aria-label="Төменгі мәзір">
            <a href="animals.php">Жануарлар</a>
            <a href="contact.php">Байланыс</a>
            <a href="<?= is_logged_in() ? 'dashboard.php' : 'login.php' ?>"><?= is_logged_in() ? 'Жеке кабинет' : 'Кіру' ?></a>
        </nav>
        <p>© <?= date('Y') ?> PawHome. Жануарларға деген қамқорлықпен жасалған.</p>
    </div>
</footer>
<script src="js/script.js"></script>
</body>
</html>
