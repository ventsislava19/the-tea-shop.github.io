<footer class="primary-footer">
    <ul class="primary-footer-navigation">
        <li class="fs-500 ff-serif">Useful Links</li>
        <li><a class="fs-300 ff-serif" href="index.php">Home</a></li>
        <li><a class="fs-300 ff-serif" href="account.php">Account</a></li>
        <li><a class="fs-300 ff-serif" href="cart.php">Cart</a></li>

        <li><p class="ff-serif copyright-text">@2026 The Tea Shop. All rights not reserved.</p></li>
    </ul>
</footer>

</body>
</html>

<script>
    const nav = document.querySelector('.primary-navigation');
    const btn = document.querySelector('.mobile-nav-toggle');

    if (btn && nav) {
        btn.addEventListener('click', () => {
            const visible = nav.getAttribute('data-visible') === 'true';
            nav.setAttribute('data-visible', String(!visible));
            btn.setAttribute('aria-expanded', String(!visible));
        });
    }
</script>

