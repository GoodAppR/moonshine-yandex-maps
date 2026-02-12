<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Traits;

use MoonShine\AssetManager\InlineCss;
use MoonShine\AssetManager\InlineJs;

/**
 * Add this trait to your MoonShine Layout to enable:
 * - Address copy on index (copy-address-btn)
 * - Polygon data chunking on form submit (for long GeoJSON)
 * - YandexMap balloon dark theme (form + index)
 */
trait WithYandexMapsAssets
{
    protected function getYandexMapsAssets(): array
    {
        return [
            InlineCss::make($this->getYandexBalloonStyles()),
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

    protected function getYandexBalloonStyles(): string
    {
        return <<<'CSS'
.yandex-balloon{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;line-height:1.5}
.balloon-header{color:var(--color-base-text);font-size:16px;font-weight:600}
.balloon-address,.balloon-phone,.balloon-email,.balloon-website{color:var(--color-base-text);font-size:14px;opacity:0.95}
.balloon-body{color:var(--color-base-text);font-size:14px;line-height:1.4;border-top:1px solid var(--color-base-stroke);opacity:0.9}
.balloon-coords{color:var(--color-base-text);font-size:12px;border-top:1px solid var(--color-base-stroke);opacity:0.8}
.balloon-link{color:var(--color-primary);text-decoration:underline}
.balloon-link:hover{opacity:0.9}
[class*="balloon__content"]{background-color:var(--color-base)!important;border-color:var(--color-base-stroke)!important}
[class*="balloon__tail"]{background-color:var(--color-base)!important}
.yandex-map-index .yandex-map-index-card{background-color:var(--color-base);border-color:var(--color-base-stroke);color:var(--color-base-text)}
.yandex-map-field .form-input,.yandex-map-field .form-textarea,.yandex-map-field .form-select,.yandex-map-field .form-file-upload{background-color:var(--ms-form-default-bg-color,var(--color-base));color:var(--ms-form-default-color,var(--color-base-text));border-color:var(--ms-form-default-border-color,var(--color-base-stroke))}
.yandex-map-field .dropzone{background-color:var(--color-base-50);border-color:var(--ms-dropzone-border-color,var(--color-base-stroke))}
.yandex-map-field .dropzone-item,.yandex-map-field .dropzone-item.dropzone-item-file{background-color:var(--ms-dropzone-file-bg-color,var(--color-base-100));border-color:var(--color-base-stroke)}
CSS;
    }
}
