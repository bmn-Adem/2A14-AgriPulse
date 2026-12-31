<div class="gtranslate_wrapper"></div>
<style>
    .gtranslate_wrapper { position: fixed; left: 16px; bottom: 16px; z-index: 1080; }
    .gtranslate_wrapper select { border: 1px solid #16a34a; border-radius: 10px; padding: 6px 10px; background: #fff; color: #14532d; font-weight: 600; box-shadow: 0 6px 18px rgba(0, 0, 0, .15); cursor: pointer; }
    html.translated-rtl body { direction: rtl; text-align: right; }
</style>
<script>
    document.querySelectorAll('.brand-word').forEach(function (el) {
        el.classList.add('notranslate');
        el.setAttribute('translate', 'no');
    });
    window.gtranslateSettings = {
        default_language: 'fr',
        languages: ['fr', 'ar', 'en'],
        native_language_names: true,
        wrapper_selector: '.gtranslate_wrapper'
    };
</script>
<script src="https://cdn.gtranslate.net/widgets/latest/dropdown.js" defer></script>
