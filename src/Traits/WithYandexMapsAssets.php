<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Traits;

use MoonShine\AssetManager\InlineJs;

/**
 * Add this trait to your MoonShine Layout to enable:
 * - Address copy on index (copy-address-btn)
 * - Polygon data chunking on form submit (for long GeoJSON)
 */
trait WithYandexMapsAssets
{
    protected function getYandexMapsAssets(): array
    {
        return [
            InlineJs::make(<<<'JS'
document.addEventListener('submit', function(e) {
    if (e.target.tagName !== 'FORM') return;
    var CHUNK_SIZE = 45;
    e.target.querySelectorAll('[data-moonshine-field="yandex-map-polygon"]').forEach(function(inp) {
        var mid = inp.id && inp.id.endsWith('-value') ? inp.id.slice(0, -6) : null;
        if (!mid || !window[mid + '_data']) return;
        var json = JSON.stringify(window[mid + '_data'].polygons || []);
        var form = inp.closest('form');
        if (!form) return;
        form.querySelectorAll('input[name^="coordinates_chunk_"]').forEach(function(el) { el.remove(); });
        if (json.length > CHUNK_SIZE) {
            for (var i = 0; i < json.length; i += CHUNK_SIZE) {
                var h = document.createElement('input');
                h.type = 'hidden';
                h.name = 'coordinates_chunk_' + (i / CHUNK_SIZE | 0);
                h.value = json.substring(i, i + CHUNK_SIZE);
                form.appendChild(h);
            }
            inp.removeAttribute('name');
        } else {
            inp.value = json;
        }
    });
}, true);

document.addEventListener('click', function(e) {
    var btn = e.target.closest('.copy-address-btn');
    if (!btn) return;
    e.preventDefault();
    var text = btn.dataset.copyText;
    if (!text) return;
    var orig = btn.innerHTML;
    function copyText(t) {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(t);
        var ta = document.createElement('textarea');
        ta.value = t;
        ta.style.cssText = 'position:fixed;opacity:0;';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); return Promise.resolve(); } finally { document.body.removeChild(ta); }
    }
    copyText(text).then(function() {
        btn.innerHTML = '<span class="text-green-600 dark:text-green-400 text-[10px]">Скопировано!</span>';
        setTimeout(function() { btn.innerHTML = orig; }, 1200);
    }).catch(function() {
        btn.innerHTML = '<span class="text-amber-600 text-[10px]">Не удалось</span>';
        setTimeout(function() { btn.innerHTML = orig; }, 1200);
    });
});
JS
            ),
        ];
    }
}
