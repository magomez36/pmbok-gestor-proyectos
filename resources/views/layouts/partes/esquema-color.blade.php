{{--
    Modo claro u oscuro sin parpadeo (docs/sistema-de-diseno.md → "Modo oscuro"; Modern Web Guidance, "dark-mode-toggle").
    Va en el <head>, antes del CSS. "light dark" sigue al sistema operativo; el selector de tema guarda "light" o "dark"
    en localStorage y este script lo aplica antes de pintar. data-js indica que el selector puede funcionar.
    Este script solo evita el parpadeo: el resto vive en resources/js/tema.js.
--}}
<meta name="color-scheme" content="light dark">
<script>
    document.documentElement.dataset.js = '';
    try {
        const esquema = localStorage.getItem('esquema-color');
        if (esquema === 'light' || esquema === 'dark') {
            document.querySelector('meta[name="color-scheme"]').content = esquema;
        }
    } catch {}
</script>
