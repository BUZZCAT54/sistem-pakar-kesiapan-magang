(() => {
    'use strict';

    // Authentic finktheartist/sakuga-vfx canvas VFX palette
    const PALETTE = {
        fill: '#ffffff',
        shade: '#b8b3ff',
        line: '#5a4fd8',
        accent: '#ff5fa8',
        ink: '#1d1a4a',
        sfx: ['#1d1a4a', '#ffffff'],
    };

    function applySakugaTheme() {
        if (window.SakugaFX && window.SakugaFX.P) {
            Object.assign(window.SakugaFX.P, PALETTE);
            return true;
        }
        return false;
    }

    if (!applySakugaTheme()) {
        document.addEventListener('DOMContentLoaded', applySakugaTheme, { once: true });
    }
})();
