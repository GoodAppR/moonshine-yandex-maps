@props([
    'coordinates' => [55.751574, 37.573856],
    'zoom' => 10,
    'mapHeight' => '400px',
    'mapWidth' => '100%',
    'editable' => true,
    'apiKey' => '',
    'showCoordinates' => true,
    'currentLat' => null,
    'currentLng' => null,
    'hasCoordinates' => false,
    'hint' => 'Кликните на карте для установки метки',
    'latitudeField' => 'lat',
    'longitudeField' => 'lng',
    'balloonData' => [],
    'balloonContentFields' => [],
    'customBalloonFields' => [],
    'placemarkProperties' => [],
    'placemarkOptions' => [],
    'preparedFields' => [],
])

@php
    $id = 'ymap-' . uniqid();
    $useCustomIcon = !empty($placemarkOptions['iconImageHref']);
    $placemarkPreset = $placemarkOptions['preset'] ?? 'islands#blueHomeIcon';
    $placemarkIconColor = $placemarkOptions['iconColor'] ?? '#3B82F6';
    $placemarkDraggable = $placemarkOptions['draggable'] ?? $editable;
    $iconCaption = $placemarkProperties['iconCaption'] ?? 'Объект';
    $hintContent = $placemarkProperties['hintContent'] ?? 'Кликните для просмотра деталей объекта';

    $customFields = [];
    $balloonFields = [];
    $optionFields = [];
    $propertyFields = [];

    foreach ($preparedFields as $field) {
        $column = $field->getColumn();
        if (str_starts_with($column, 'balloon_')) {
            $customFields[] = $field;
        } elseif (str_starts_with($column, 'placemark_')) {
            $optionFields[] = $field;
        } elseif (str_starts_with($column, 'property_')) {
            $propertyFields[] = $field;
        } else {
            $balloonFields[] = $field;
        }
    }

    function getTargetForField($fieldName) {
        switch ($fieldName) {
            case 'name':
            case 'title':
                return 'balloonContentHeader';
            case 'description':
            case 'map_description':
                return 'balloonContentBody';
            case 'address':
                return 'balloonContentFooter';
            case 'phone':
                return 'balloonPhone';
            default:
                return 'customData';
        }
    }

    $jsBalloonData = json_encode($balloonData);
    $jsPlacemarkProperties = json_encode(array_merge([
        'balloonContentHeader' => $balloonData['title'] ?? ($balloonData['name'] ?? 'Объект'),
        'balloonContentBody' => $balloonData['description'] ?? ($balloonData['map_description'] ?? ''),
        'balloonContentFooter' => $balloonData['address'] ?? '',
        'hintContent' => $hintContent,
        'iconCaption' => $iconCaption,
    ], $placemarkProperties));

    $baseOptions = ['draggable' => $placemarkDraggable];
    if (!$useCustomIcon) {
        $baseOptions['preset'] = $placemarkPreset;
        $baseOptions['iconColor'] = $placemarkIconColor;
    }
    $jsPlacemarkOptions = json_encode(array_merge($baseOptions, $placemarkOptions));
@endphp

<div class="space-y-4 yandex-map-field" id="{{ $id }}-container" data-map-id="{{ $id }}">
    <input type="hidden" name="{{ $latitudeField }}" id="{{ $id }}-lat" value="{{ $currentLat ?? '' }}">
    <input type="hidden" name="{{ $longitudeField }}" id="{{ $id }}-lng" value="{{ $currentLng ?? '' }}">

    {{-- 1. Карта --}}
    <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm">
        @if($editable && $hasCoordinates)
            <div id="{{ $id }}-control" class="flex items-center justify-between px-4 py-2 bg-blue-50 dark:bg-blue-900/20 border-b border-gray-200 dark:border-gray-700">
                <span class="text-sm text-gray-700 dark:text-gray-300">Кликните на карте для изменения позиции</span>
                <button type="button"
                        onclick="YandexMapManager.clearCoordinates('{{ $id }}')"
                        class="text-xs text-red-600 hover:text-red-700 dark:text-red-400 px-2 py-1 rounded hover:bg-red-50 dark:hover:bg-red-900/20">
                    Очистить метку
                </button>
            </div>
        @endif
        <div id="{{ $id }}" style="height: {{ $mapHeight }};" class="w-full bg-gray-100 dark:bg-gray-800">
            <div class="flex items-center justify-center h-full">
                <div class="text-center">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto mb-2"></div>
                    <p class="text-sm text-gray-500">Загрузка карты...</p>
                </div>
            </div>
        </div>
        @if($hint)
            <div class="px-4 py-2 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-200 dark:border-gray-700">
                <p class="text-xs text-gray-500 dark:text-gray-400 text-center">{{ $hint }}</p>
            </div>
        @endif
    </div>

    {{-- 2. Настройки — одна карточка (сворачиваемая) --}}
    @if(count($customFields) + count($balloonFields) + count($optionFields) + count($propertyFields) > 0)
        <details class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm group">
            <summary class="flex items-center justify-between cursor-pointer list-none p-4 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors rounded-xl select-none">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    </svg>
                    Настройки метки и балуна
                </h3>
                <svg class="w-5 h-5 text-gray-400 transition-transform group-open:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <div class="px-4 pb-4 pt-0 border-t border-gray-200 dark:border-gray-700">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4">
                @foreach($customFields as $field)
                    @php $fn = $field->getColumn(); $on = str_replace('balloon_', '', $fn); $target = getTargetForField($on); @endphp
                    <div class="field-container" data-field="{{ $fn }}" data-original-name="{{ $on }}" data-target="{{ $target }}">
                        {!! $field->render() !!}
                    </div>
                @endforeach
                @foreach($balloonFields as $field)
                    @php $fn = $field->getColumn(); $target = getTargetForField($fn); @endphp
                    <div class="field-container" data-field="{{ $fn }}" data-target="{{ $target }}">
                        {!! $field->render() !!}
                    </div>
                @endforeach
                @foreach($optionFields as $field)
                    @php $fn = $field->getColumn(); $on = str_replace('placemark_', '', $fn); @endphp
                    <div class="field-container" data-field="{{ $fn }}" data-original-name="{{ $on }}" data-type="placemarkOption">
                        {!! $field->render() !!}
                    </div>
                @endforeach
                @foreach($propertyFields as $field)
                    @php $fn = $field->getColumn(); $on = str_replace('property_', '', $fn); @endphp
                    <div class="field-container" data-field="{{ $fn }}" data-original-name="{{ $on }}">
                        {!! $field->render() !!}
                    </div>
                @endforeach
            </div>
            @if($hasCoordinates)
                <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700 flex gap-4">
                    <div><span class="text-xs text-gray-500">Широта:</span> <span id="{{ $id }}-lat-display" class="font-mono text-sm">{{ $currentLat ? number_format($currentLat, 6) : '—' }}</span></div>
                    <div><span class="text-xs text-gray-500">Долгота:</span> <span id="{{ $id }}-lng-display" class="font-mono text-sm">{{ $currentLng ? number_format($currentLng, 6) : '—' }}</span></div>
                </div>
            @endif
            </div>
        </details>
    @endif

    <div id="{{ $id }}-error" class="mt-4 p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg text-red-700 dark:text-red-300 text-sm hidden"></div>
</div>

<script>
    // Глобальный менеджер для управления картами
    window.YandexMapManager = {
        maps: {},

        init: function(mapId, config) {
            this.maps[mapId] = {
                map: null,
                placemark: null,
                balloonData: config.balloonData || {},
                placemarkProperties: config.placemarkProperties || {},
                placemarkOptions: config.placemarkOptions || {}
            };
        },

        getMap: function(mapId) {
            return this.maps[mapId];
        },

        updateField: function(mapId, fieldName, value) {
            const mapData = this.maps[mapId];
            if (!mapData) return;

            const container = document.getElementById(mapId + '-container');
            const fieldContainer = container.querySelector('[data-field="' + fieldName + '"]');

            if (!fieldContainer) return;

            const target = fieldContainer.dataset.target;
            const originalName = fieldContainer.dataset.originalName || fieldName;
            const type = fieldContainer.dataset.type || 'balloon';

            if (type === 'placemarkOption') {
                // Обновление опций метки
                const optionKey = originalName;
                mapData.placemarkOptions[optionKey] = value;
                if (mapData.placemark) {
                    mapData.placemark.options.set(optionKey, value);
                }
                return;
            }

            switch (target) {
                case 'balloonContentHeader':
                    mapData.placemarkProperties.balloonContentHeader = value;
                    if (mapData.placemark) {
                        mapData.placemark.properties.set('balloonContentHeader', value);
                    }
                    this.updatePreview(mapId, 'title', value);
                    break;

                case 'balloonContentBody':
                    mapData.placemarkProperties.balloonContentBody = value;
                    this.refreshBalloonContent(mapId);
                    this.updatePreview(mapId, 'description', value);
                    break;

                case 'balloonContentFooter':
                    mapData.placemarkProperties.balloonContentFooter = value;
                    if (mapData.placemark) {
                        mapData.placemark.properties.set('balloonContentFooter', value);
                    }
                    this.updatePreview(mapId, 'address', value);
                    break;

                case 'balloonPhone':
                    mapData.balloonData['phone'] = value;
                    this.refreshBalloonContent(mapId);
                    this.updatePreview(mapId, 'phone', value);
                    break;

                default:
                    // Для других полей
                    if (fieldName.startsWith('balloon_')) {
                        const dataKey = originalName;
                        mapData.balloonData[dataKey] = value;
                        this.refreshBalloonContent(mapId);

                        // Обновляем предпросмотр для известных полей
                        if (dataKey === 'name' && !mapData.balloonData['title']) {
                            this.updatePreview(mapId, 'title', value);
                        }
                    } else if (fieldName === 'title') {
                        mapData.balloonData['title'] = value;
                        mapData.placemarkProperties.balloonContentHeader = value;
                        if (mapData.placemark) {
                            mapData.placemark.properties.set('balloonContentHeader', value);
                        }
                        this.updatePreview(mapId, 'title', value);
                    } else if (fieldName === 'map_description') {
                        mapData.balloonData['map_description'] = value;
                        mapData.placemarkProperties.balloonContentBody = value;
                        this.refreshBalloonContent(mapId);
                        this.updatePreview(mapId, 'description', value);
                    } else if (fieldName === 'hint') {
                        mapData.placemarkProperties.hintContent = value;
                        if (mapData.placemark) {
                            mapData.placemark.properties.set('hintContent', value);
                        }
                    } else if (fieldName === 'icon_label') {
                        mapData.placemarkProperties.iconCaption = value;
                        if (mapData.placemark) {
                            mapData.placemark.properties.set('iconCaption', value);
                        }
                    }
                    break;
            }

            // Сохраняем обновленные данные
            this.maps[mapId] = mapData;
        },

        refreshBalloonContent: function(mapId) {
            const mapData = this.maps[mapId];
            if (!mapData || !mapData.placemark) return;

            const coords = mapData.placemark.geometry.getCoordinates();
            const balloonContent = this.generateBalloonContent(mapId, coords);

            mapData.placemark.properties.set('balloonContentBody', balloonContent);
        },

        generateBalloonContent: function(mapId, coords) {
            const mapData = this.maps[mapId];
            const data = mapData.balloonData;
            const props = mapData.placemarkProperties;

            let balloonContent = '<div class="yandex-balloon" style="min-width: 250px; max-width: 350px; padding: 12px;">';

            // Заголовок
            if (props.balloonContentHeader) {
                balloonContent += '<div class="balloon-header" style="font-weight: bold; margin-bottom: 8px; font-size: 16px; color: #1f2937;">' +
                    props.balloonContentHeader + '</div>';
            }

            // Адрес
            if (data.address) {
                balloonContent += '<div class="balloon-address" style="margin-bottom: 8px; font-size: 14px; color: #374151;">' +
                    '<strong>Адрес:</strong> ' + data.address + '</div>';
            }

            // Телефон
            if (data.phone) {
                balloonContent += '<div class="balloon-phone" style="margin-bottom: 8px; font-size: 14px; color: #374151;">' +
                    '<strong>Телефон:</strong> ' + data.phone + '</div>';
            }

            // Email и сайт
            if (data.email) {
                balloonContent += '<div class="balloon-email" style="margin-bottom: 8px; font-size: 14px; color: #374151;">' +
                    '<strong>Email:</strong> ' + data.email + '</div>';
            }
            if (data.website) {
                balloonContent += '<div class="balloon-website" style="margin-bottom: 8px; font-size: 14px; color: #374151;">' +
                    '<strong>Сайт:</strong> <a href="' + data.website + '" target="_blank" rel="noopener">' + data.website + '</a></div>';
            }

            // Описание (из customBalloonFields или balloonContentBody)
            const description = data.description || props.balloonContentBody;
            if (description) {
                balloonContent += '<div class="balloon-body" style="margin-bottom: 12px; font-size: 14px; color: #4b5563; border-top: 1px solid #e5e7eb; padding-top: 8px;">' +
                    description + '</div>';
            }

            // Координаты
            balloonContent += '<div class="balloon-coords" style="font-size: 12px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 8px; margin-top: 8px;">' +
                '<strong>Координаты:</strong> ' + coords[0].toFixed(6) + ', ' + coords[1].toFixed(6) +
                '</div></div>';

            return balloonContent;
        },

        updatePreview: function(mapId, element, value) {
            const previewElement = document.getElementById(mapId + '-preview-' + element);
            if (previewElement) {
                previewElement.textContent = value || '';
            }
        },

        clearCoordinates: function(mapId) {
            const latInput = document.getElementById(mapId + '-lat');
            const lngInput = document.getElementById(mapId + '-lng');
            const mapData = this.maps[mapId];

            if (latInput) latInput.value = '';
            if (lngInput) lngInput.value = '';

            // Обновляем отображение координат
            const latDisplay = document.getElementById(mapId + '-lat-display');
            const lngDisplay = document.getElementById(mapId + '-lng-display');
            if (latDisplay) latDisplay.textContent = '—';
            if (lngDisplay) lngDisplay.textContent = '—';

            // Удаляем метку с карты
            if (mapData && mapData.map && mapData.placemark) {
                mapData.map.geoObjects.remove(mapData.placemark);
                mapData.placemark = null;
            }

            // Скрываем панель управления
            const container = document.getElementById(mapId + '-container');
            const controlPanel = document.getElementById(mapId + '-control');
            if (controlPanel) controlPanel.classList.add('hidden');
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('{{ $id }}-container');
        const mapId = '{{ $id }}';
        const latInput = document.getElementById(mapId + '-lat');
        const lngInput = document.getElementById(mapId + '-lng');
        const errorDiv = document.getElementById(mapId + '-error');

        // Инициализируем менеджер карты
        window.YandexMapManager.init(mapId, {
            balloonData: {!! $jsBalloonData !!},
            placemarkProperties: {!! $jsPlacemarkProperties !!},
            placemarkOptions: {!! $jsPlacemarkOptions !!}
        });

        // Навешиваем обработчики на все поля формы
        const fieldContainers = container.querySelectorAll('.field-container');
        fieldContainers.forEach(container => {
            const inputs = container.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                // Обработчик изменения
                input.addEventListener('input', function() {
                    handleFieldChange(this.name, this.value);
                });

                // Обработчик потери фокуса
                input.addEventListener('change', function() {
                    handleFieldChange(this.name, this.value);
                });

                // Для MoonShine полей (они могут менять значения через JavaScript)
                input.addEventListener('blur', function() {
                    setTimeout(() => {
                        handleFieldChange(this.name, this.value);
                    }, 100);
                });
            });
        });

        function handleFieldChange(fieldName, value) {
            window.YandexMapManager.updateField(mapId, fieldName, value);
        }

        // Загрузка API Яндекс.Карт
        const apiKey = '{{ $apiKey }}';

        if (!apiKey) {
            if (errorDiv) {
                errorDiv.textContent = 'API ключ Яндекс.Карт не настроен. Добавьте YANDEX_MAPS_API_KEY в .env файл.';
                errorDiv.classList.remove('hidden');
            }
            return;
        }

        if (typeof ymaps !== 'undefined') {
            initMap();
        } else {
            const script = document.createElement('script');
            script.src = 'https://api-maps.yandex.ru/2.1/?apikey=' + apiKey + '&lang=ru_RU&coordorder=longlat';
            script.async = true;

            script.onload = function() {
                if (typeof ymaps !== 'undefined') {
                    ymaps.ready(initMap);
                }
            };

            script.onerror = function() {
                if (errorDiv) {
                    errorDiv.textContent = 'Не удалось загрузить Яндекс.Карты. Проверьте подключение к интернету.';
                    errorDiv.classList.remove('hidden');
                }
            };

            document.head.appendChild(script);
        }

        function initMap() {
            const defaultCoords = {!! json_encode($coordinates) !!};
            const zoom = {{ $zoom }};

            // Определяем начальные координаты
            let initialCoords = defaultCoords;
            if (latInput && lngInput && latInput.value && lngInput.value) {
                initialCoords = [parseFloat(latInput.value), parseFloat(lngInput.value)];
            }

            const mapElement = document.getElementById(mapId);
            if (!mapElement) {
                console.error('Map container not found');
                return;
            }

            // Очищаем спиннер загрузки
            mapElement.innerHTML = '';

            // Создаем карту
            const map = new ymaps.Map(mapId, {
                center: initialCoords,
                zoom: zoom,
                controls: ['zoomControl', 'typeSelector', 'fullscreenControl', 'geolocationControl'],
                behaviors: ['drag', 'scrollZoom', 'dblClickZoom', 'multiTouch']
            });

            // Добавляем поиск
            const searchControl = new ymaps.control.SearchControl({
                options: {
                    provider: 'yandex#search',
                    noPlacemark: true,
                    boundedBy: map.getBounds()
                }
            });
            map.controls.add(searchControl);

            let placemark = null;
            const mapData = window.YandexMapManager.getMap(mapId);
            mapData.map = map;
            mapData.placemark = placemark;

            // Если есть сохраненные координаты, добавляем метку
            if (latInput && lngInput && latInput.value && lngInput.value) {
                placemark = createPlacemark([parseFloat(latInput.value), parseFloat(lngInput.value)]);
                map.geoObjects.add(placemark);
                map.setCenter([parseFloat(latInput.value), parseFloat(lngInput.value)], zoom, {
                    duration: 300
                });
                mapData.placemark = placemark;

                // Открываем балун если есть данные
                setTimeout(function() {
                    if (placemark && Object.keys(mapData.balloonData).length > 0) {
                        placemark.balloon.open();
                    }
                }, 1000);
            }

            // Обработчик клика по карте
                <?php if($editable): ?>
            map.events.add('click', function(e) {
                const coords = e.get('coords');

                // Удаляем старую метку
                if (placemark) {
                    map.geoObjects.remove(placemark);
                }

                // Создаем новую метку
                placemark = createPlacemark(coords);
                map.geoObjects.add(placemark);
                mapData.placemark = placemark;

                // Плавно перемещаем карту к метке
                map.panTo(coords, {
                    duration: 300
                });

                // Сохраняем координаты
                if (latInput) latInput.value = coords[0].toFixed(6);
                if (lngInput) lngInput.value = coords[1].toFixed(6);

                // Обновляем отображение
                updateCoordinatesDisplay(coords[0], coords[1]);

                // Показываем панель управления
                const controlPanel = document.getElementById(mapId + '-control');
                if (controlPanel) controlPanel.classList.remove('hidden');

                // Открываем балун
                setTimeout(function() {
                    if (placemark) placemark.balloon.open();
                }, 500);
            });
            <?php endif; ?>

            function createPlacemark(coords) {
                const mapData = window.YandexMapManager.getMap(mapId);
                const properties = mapData.placemarkProperties;
                const options = mapData.placemarkOptions;

                const balloonContent = window.YandexMapManager.generateBalloonContent(mapId, coords);

                const placemark = new ymaps.Placemark(coords, {
                    balloonContentHeader: properties.balloonContentHeader,
                    balloonContentBody: balloonContent,
                    balloonContentFooter: properties.balloonContentFooter,
                    hintContent: properties.hintContent,
                    iconCaption: properties.iconCaption
                }, options);

                // Обработчик перетаскивания
                    <?php if($editable && $placemarkDraggable): ?>
                placemark.events.add('dragend', function() {
                    const newCoords = placemark.geometry.getCoordinates();
                    if (latInput) latInput.value = newCoords[0].toFixed(6);
                    if (lngInput) lngInput.value = newCoords[1].toFixed(6);
                    updateCoordinatesDisplay(newCoords[0], newCoords[1]);

                    // Обновляем координаты в балуне
                    window.YandexMapManager.refreshBalloonContent(mapId);
                });
                <?php endif; ?>

                    return placemark;
            }

            function updateCoordinatesDisplay(lat, lng) {
                const latDisplay = document.getElementById(mapId + '-lat-display');
                const lngDisplay = document.getElementById(mapId + '-lng-display');

                if (latDisplay) latDisplay.textContent = lat.toFixed(6);
                if (lngDisplay) lngDisplay.textContent = lng.toFixed(6);
            }

            // Обработчик поиска
            searchControl.events.add('resultselect', function(e) {
                const results = searchControl.getResultsArray();
                const selected = e.get('index');
                const point = results[selected].geometry.getCoordinates();

                if (placemark) {
                    map.geoObjects.remove(placemark);
                }

                placemark = createPlacemark(point);
                map.geoObjects.add(placemark);
                mapData.placemark = placemark;

                map.setCenter(point, 15, {
                    duration: 300
                });

                if (latInput) latInput.value = point[0].toFixed(6);
                if (lngInput) lngInput.value = point[1].toFixed(6);
                updateCoordinatesDisplay(point[0], point[1]);

                setTimeout(function() {
                    if (placemark) placemark.balloon.open();
                }, 500);
            });
        }
    });
</script>

<style>
    .yandex-balloon {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        line-height: 1.5;
    }

    .balloon-header {
        color: #1f2937;
        font-size: 16px;
        font-weight: 600;
    }

    .balloon-address, .balloon-phone {
        color: #374151;
        font-size: 14px;
    }

    .balloon-body {
        color: #4b5563;
        font-size: 14px;
        line-height: 1.4;
    }

    .balloon-coords {
        color: #6b7280;
        font-size: 12px;
    }

    @media (prefers-color-scheme: dark) {
        .yandex-balloon .balloon-header {
            color: #f3f4f6;
        }

        .yandex-balloon .balloon-address,
        .yandex-balloon .balloon-phone {
            color: #d1d5db;
        }

        .yandex-balloon .balloon-body {
            color: #9ca3af;
        }

        .yandex-balloon .balloon-coords {
            color: #6b7280;
        }
    }

    /* Улучшения для компактного отображения */
    .yandex-map-field .form-group {
        margin-bottom: 0.75rem;
    }

    .yandex-map-field .form-input,
    .yandex-map-field .form-textarea,
    .yandex-map-field .form-select {
        padding: 0.375rem 0.75rem;
        font-size: 0.875rem;
    }

    .yandex-map-field .form-label {
        font-size: 0.75rem;
        margin-bottom: 0.25rem;
    }

    /* Исправление перекрытия Color: квадрат не наезжает на текст */
    .yandex-map-field .form-color {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .yandex-map-field .form-color .form-color-thumb {
        position: static;
        transform: none;
        flex-shrink: 0;
        width: 2rem;
        height: 2rem;
    }
    .yandex-map-field .form-color .form-color-thumb input[type="color"] {
        position: static;
        width: 2rem;
        height: 2rem;
        padding: 2px;
        border: 1px solid rgb(203 213 225);
        border-radius: 0.25rem;
        cursor: pointer;
    }
    .yandex-map-field .form-color input[type="text"] {
        flex: 1;
        min-width: 0;
        padding-left: 0.75rem !important;
    }
</style>
