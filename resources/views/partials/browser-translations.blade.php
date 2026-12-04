<script>
window.psLocale = @json(app()->getLocale());
window.psT = (function (messages) { return function (text) { return messages[text] || text; }; })(@json(app()->getLocale() === 'en' ? json_decode(file_get_contents(lang_path('browser-en.json')), true) : (object) []));
</script>
