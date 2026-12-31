<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="public/assets/js/validation.js"></script>
<script>
    // Masquer le spinner une fois la page chargée
    window.addEventListener('load', function () {
        var spinner = document.getElementById('spinner');
        if (spinner) { spinner.classList.add('hide'); }
    });

    // Navbar : fond plein après défilement
    (function () {
        var nav = document.getElementById('mainNavbar');
        if (!nav) { return; }
        var onScroll = function () { nav.classList.toggle('scrolled', window.scrollY > 40); };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    })();

    // Apparition progressive des sections
    (function () {
        var items = document.querySelectorAll('.reveal');
        if (!('IntersectionObserver' in window)) {
            items.forEach(function (el) { el.classList.add('visible'); });
            return;
        }
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });
        items.forEach(function (el) { observer.observe(el); });
    })();
</script>
<?php require __DIR__ . '/traduction.php'; ?>
</body>
</html>
