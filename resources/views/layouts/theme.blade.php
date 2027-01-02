{{-- Light or dark: what was chosen in the My Account menu (see resources/js/theme.js), or else what the browser asks for.
     This is here, and not in a file, so that it runs before anything is shown: a dark page would be white for a moment otherwise. --}}
<script nonce="{{ Vite::cspNonce() }}">
    window.ixpApplyTheme = function() {
        var theme = null;
        try { theme = localStorage.getItem( 'ixp-theme' ); } catch( e ) {} // (a browser can refuse to store anything)

        if( theme !== 'light' && theme !== 'dark' ) {
            theme = matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute( 'data-bs-theme', theme );
    };
    window.ixpApplyTheme();
</script>
