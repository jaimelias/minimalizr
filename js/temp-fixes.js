if (typeof jQuery === 'function') {
    // Keep WordPress's no-conflict behavior with the standalone Slim build.
    jQuery.noConflict();

    // Pickadate and Algolia Autocomplete need these before they initialize.
    if (typeof jQuery.isArray !== 'function') {
        jQuery.isArray = Array.isArray;
    }
    if (typeof jQuery.isFunction !== 'function') {
        jQuery.isFunction = value => typeof value === 'function';
    }

    // Algolia passes boolean false to .attr(), which removes spellcheck in jQuery 4.
    jQuery(() => {
        document.querySelectorAll('#aircraft_search_form input.aircraft_list').forEach(input => {
            const restoreSpellcheck = () => {
                if (!input.hasAttribute('spellcheck')) input.setAttribute('spellcheck', 'false');
            };
            restoreSpellcheck();
            new MutationObserver(restoreSpellcheck).observe(input, { attributeFilter: ['spellcheck'] });
        });
    });

    if (typeof jQuery.fn.animate === 'undefined') {
        jQuery.fn.extend({
            animate: function(o) {
                if(!o)
                {
                    return false;
                }

                const {scrollTop} = o;

                if(typeof scrollTop === 'number')
                {
                    window.scrollTo(0, scrollTop);
                }
            },
        });
    }
}
