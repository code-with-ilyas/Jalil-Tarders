<script>
    (function () {
        document.addEventListener('contextmenu', function (e) {
            if (!['INPUT', 'TEXTAREA'].includes(e.target.tagName)) {
                e.preventDefault();
            }
        });

        document.addEventListener('keydown', function (e) {
            const key = (e.key || '').toUpperCase();
            const ctrlOrMeta = e.ctrlKey || e.metaKey;

            // Block F12, Ctrl+U (View Source), Ctrl+S (Save Page), Ctrl+Shift+I/J/C (DevTools)
            if (
                e.key === 'F12' ||
                (ctrlOrMeta && (key === 'U' || key === 'S')) ||
                (ctrlOrMeta && e.shiftKey && ['I', 'J', 'C', 'K'].includes(key))
            ) {
                e.preventDefault();
                return false;
            }
        });
    })();
</script>
