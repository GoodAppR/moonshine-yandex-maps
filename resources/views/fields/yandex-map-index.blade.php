@props([
    'lat' => null,
    'lng' => null,
    'balloonData' => [],
    'label' => 'Местоположение',
    'editable' => false,
    'showMiniMap' => true,
    'miniMapHeight' => '140px',
    'miniMapWidth' => '280px',
    'itemId' => null,
    'coordinates' => [55.751574, 37.573856],
    'zoom' => 13,
    'apiKey' => '',
    'showCoordinates' => true,
    'indexDisplayFields' => ['address'],
    'indexShowAddressCopy' => true,
    'placemarkOptions' => [],
    'placemarkProperties' => [],
])

@php
    $hasCoordinates = !empty($lat) && !empty($lng) && is_numeric($lat) && is_numeric($lng);

    if ($hasCoordinates) {
        $lat = floatval($lat);
        $lng = floatval($lng);
        $hasCoordinates = $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }

    $formattedLat = $hasCoordinates ? number_format($lat, 6, '.', '') : null;
    $formattedLng = $hasCoordinates ? number_format($lng, 6, '.', '') : null;
    $mapId = 'mini-ymap-' . ($itemId ?? uniqid());
    $apiKey = $apiKey ?: config('moonshine_yandex_maps.api_key', config('services.yandex.maps_api_key', ''));
    $containerId = 'ymap-index-' . ($itemId ?? uniqid());

    $labelMap = [
        'address' => 'Адрес',
        'phone' => 'Телефон',
        'name' => 'Название',
        'title' => 'Заголовок',
        'description' => 'Описание',
        'email' => 'Email',
        'website' => 'Сайт',
        'city' => 'Город',
        'region' => 'Регион',
    ];

    $hasBalloonData = false;
    foreach ($indexDisplayFields as $k) {
        $v = $balloonData[$k] ?? ($k === 'name' ? ($balloonData['title'] ?? null) : null);
        if (!empty($v)) { $hasBalloonData = true; break; }
    }
    $hasTitle = !empty($balloonData['title']) || !empty($balloonData['name']);
    $showBalloonCard = $hasBalloonData || $hasTitle;
@endphp

<div class="yandex-map-index text-sm" id="{{ $containerId }}" data-map-id="{{ $mapId }}" style="max-width: {{ $miniMapWidth }};">
    {{-- Кастомный балун (карточка) --}}
    @if($showBalloonCard)
        <div class="yandex-map-index-card rounded-lg border p-2.5 shadow-sm mb-2" style="background-color: var(--color-base); border-color: var(--color-base-stroke); color: var(--color-base-text);">
            @php $title = $balloonData['title'] ?? $balloonData['name'] ?? null; @endphp
            @if($title)
                <div class="font-semibold text-xs mb-1.5 truncate" style="color: var(--color-base-text);" title="{{ e($title) }}">{{ e($title) }}</div>
            @endif

            <div class="space-y-1 text-[11px]">
                @foreach($indexDisplayFields as $fieldKey)
                    @php
                        $value = $balloonData[$fieldKey] ?? ($fieldKey === 'name' ? ($balloonData['title'] ?? null) : null);
                        $label = $labelMap[$fieldKey] ?? ucfirst($fieldKey);
                        $isAddress = $fieldKey === 'address';
                    @endphp
                    @if(!empty($value))
                        <div class="flex gap-2 items-start leading-tight">
                            <span class="shrink-0" style="color: var(--color-base-text); opacity: 0.8;">{{ $label }}:</span>
                            @if($isAddress && $indexShowAddressCopy)
                                <button type="button"
                                        class="copy-address-btn text-left transition-colors flex-1 min-w-0 group inline-flex items-start gap-1"
                                        style="color: var(--color-base-text);"
                                        data-copy-text="{{ e($value) }}"
                                        title="Кликните для копирования">
                                    <span class="break-words line-clamp-2">{{ e($value) }}</span>
                                    <svg class="w-3 h-3 opacity-50 group-hover:opacity-100 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                </button>
                            @else
                                <span class="break-words line-clamp-2" style="color: var(--color-base-text);">{{ e($value) }}</span>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>

            @if($showCoordinates && $hasCoordinates)
                <div class="mt-1.5 pt-1.5 border-t text-[10px] font-mono" style="border-color: var(--color-base-stroke); color: var(--color-base-text); opacity: 0.7;">
                    {{ $formattedLat }}, {{ $formattedLng }}
                </div>
            @endif
        </div>
    @endif

    {{-- Мини-карта --}}
    @if($hasCoordinates && $showMiniMap)
        <div class="relative rounded-lg overflow-hidden border border-gray-200 dark:border-gray-600">
            <div id="{{ $mapId }}"
                 style="height: {{ $miniMapHeight }}; width: 100%; min-width: {{ $miniMapWidth }};"
                 class="yandex-map-container bg-gray-100 dark:bg-gray-800">
                <div class="yandex-map-fallback flex items-center justify-center h-full text-gray-500 dark:text-gray-400 text-xs">
                    Загрузка карты...
                </div>
            </div>
            <a href="https://yandex.ru/maps/?pt={{ $lng }},{{ $lat }}&z=17&l=map"
               target="_blank"
               rel="noopener noreferrer"
               class="absolute top-1 right-1 p-1.5 bg-white/95 dark:bg-gray-800/95 rounded shadow-sm hover:bg-white dark:hover:bg-gray-800 transition-colors z-10"
               title="Открыть в Яндекс.Картах">
                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>
        </div>
    @elseif($showMiniMap && !$hasCoordinates)
        <div class="rounded-lg border border-gray-200 dark:border-gray-600 overflow-hidden bg-gray-50 dark:bg-gray-800/50 flex items-center justify-center"
             style="height: {{ $miniMapHeight }}; min-width: {{ $miniMapWidth }};">
            <span class="text-[11px] text-gray-400 dark:text-gray-500">Координаты не указаны</span>
        </div>
    @endif

    {{-- Только координаты (без карты и балуна) --}}
    @if(!$showMiniMap && $hasCoordinates && !$showBalloonCard)
        <div class="text-[11px] text-gray-600 dark:text-gray-400 font-mono">{{ $formattedLat }}, {{ $formattedLng }}</div>
    @endif

    {{-- Пусто --}}
    @if(!$hasCoordinates && !$showBalloonCard)
        <span class="text-gray-400 dark:text-gray-500 text-xs">Не указано</span>
    @endif
</div>

@if($hasCoordinates && $showMiniMap)
<script>
(function() {
    const mapData = {
        mapId: '{{ $mapId }}',
        lat: {{ $lat }},
        lng: {{ $lng }},
        zoom: {{ $zoom }},
        placemarkOptions: @json($placemarkOptions),
        placemarkProperties: @json($placemarkProperties),
        balloonData: @json($balloonData)
    };

    if (!window._yandexMapsIndexData) window._yandexMapsIndexData = [];
    window._yandexMapsIndexData.push(mapData);

    if (window._yandexMapsIndexData.length === 1 && !window.ymaps && !window._yandexMapsLoading) {
        const apiKey = '{{ $apiKey }}';
        if (apiKey) {
            window._yandexMapsLoading = true;
            const script = document.createElement('script');
            script.src = 'https://api-maps.yandex.ru/2.1/?apikey=' + apiKey + '&lang=ru_RU';
            script.async = true;
            script.onload = function() {
                ymaps.ready(function() {
                    window._yandexMapsIndexData.forEach(initIndexMap);
                });
            };
            document.head.appendChild(script);
        }
    } else if (window.ymaps && typeof ymaps.ready === 'function') {
        ymaps.ready(function() { initIndexMap(mapData); });
    }

    function initIndexMap(data) {
        const el = document.getElementById(data.mapId);
        if (!el) return;
        try {
            const map = new ymaps.Map(data.mapId, { center: [data.lat, data.lng], zoom: data.zoom, controls: [] });
            const opts = data.placemarkOptions || {};
            const props = data.placemarkProperties || {};
            const hasCustomIcon = opts.iconImageHref;

            let placemarkOpts = hasCustomIcon ? {
                iconLayout: 'default#image',
                iconImageHref: opts.iconImageHref,
                iconImageSize: opts.iconImageSize || [36, 36],
                iconImageOffset: opts.iconImageOffset || [-18, -36]
            } : {
                preset: opts.preset || 'islands#redDotIcon',
                iconColor: opts.iconColor || '#3B82F6'
            };

            const bd = data.balloonData || {};
            const balloonHeader = props.balloonContentHeader || bd.title || bd.name || '';
            let balloonBody = '<div class="yandex-balloon balloon-theme" style="min-width: 200px;">';
            if (bd.address) balloonBody += '<div class="balloon-address" style="margin-bottom: 6px;">Адрес: ' + bd.address + '</div>';
            if (bd.phone) balloonBody += '<div class="balloon-phone" style="margin-bottom: 6px;">Тел: ' + bd.phone + '</div>';
            if (bd.email) balloonBody += '<div class="balloon-email" style="margin-bottom: 6px;">Email: ' + bd.email + '</div>';
            if (bd.website) balloonBody += '<div class="balloon-website" style="margin-bottom: 6px;">Сайт: <a href="' + bd.website + '" class="balloon-link" target="_blank" rel="noopener">' + bd.website + '</a></div>';
            if (bd.description) balloonBody += '<div class="balloon-body" style="margin-top: 8px; padding-top: 8px;">' + bd.description + '</div>';
            balloonBody += '</div>';
            if (balloonBody === '<div class="yandex-balloon balloon-theme text-sm"></div>') balloonBody = '';

            const placemark = new ymaps.Placemark([data.lat, data.lng], {
                balloonContentHeader: balloonHeader,
                balloonContentBody: balloonBody || undefined,
                balloonContentFooter: props.balloonContentFooter || '',
                hintContent: props.hintContent || 'Кликните для деталей',
                iconCaption: props.iconCaption || ''
            }, placemarkOpts);

            map.geoObjects.add(placemark);
            const fallback = el.querySelector('.yandex-map-fallback');
            if (fallback) fallback.style.display = 'none';
        } catch (err) {
            console.error('Yandex map error:', data.mapId, err);
            el.innerHTML = '<div class="flex items-center justify-center h-full text-red-500 text-[10px]">Ошибка карты</div>';
        }
    }
})();
</script>
@endif
