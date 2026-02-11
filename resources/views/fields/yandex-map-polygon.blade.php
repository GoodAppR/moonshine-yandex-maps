@php
    $coordinates ??= [55.751574, 37.573856];
    $zoom ??= 10;
    $mapHeight ??= '500px';
    $mapWidth ??= '100%';
    $editable ??= true;
    $apiKey ??= '';
    $polygons ??= [];
    $hint ??= 'Рисуйте и редактируйте полигоны на карте';
    $allowMultiplePolygons ??= true;
    $allowEditExisting ??= true;
    $allowImportExport ??= true;
    $defaultPolygonColor ??= '#3B82F6';
    $defaultPolygonOpacity ??= 0.3;
    $defaultStrokeColor ??= '#1D4ED8';
    $defaultStrokeWidth ??= 2;
    $polygonColors ??= ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];
    $polygonDataTemplates ??= [];

    $id = 'ymap-polygon-' . uniqid();
    $hasPolygons = !empty($polygons);
    $polygonCount = $hasPolygons ? count($polygons) : 0;

    $fieldName = $fieldName ?? $attributes->get('name') ?? $column ?? 'coordinates';
@endphp

<div class="space-y-6 yandex-map-polygon-field" id="{{ $id }}-container">
    <!-- Основное поле MoonShine -->
    <input type="hidden"
           name="{{ $fieldName }}"
           id="{{ $id }}-value"
           value="{{ $hasPolygons ? json_encode($polygons) : '' }}"
           data-moonshine-field="yandex-map-polygon"
           x-on:change="onChangeField($event)">

    <!-- Панель управления -->
    @if($editable)
        <div class="space-y-4">
            <!-- Индикатор состояния -->
            <div class="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
                <span id="{{ $id }}-status-text">Готов к работе</span>
                <span id="{{ $id }}-status-indicator" class="status-indicator status-idle"></span>
                <span class="ml-auto badge" id="{{ $id }}-polygon-count">
                    Полигонов: {{ $polygonCount }}
                </span>
            </div>

            <!-- Основные инструменты -->
            <div class="control-panel">
                <div class="flex flex-wrap items-center gap-3">
                    <!-- Основные действия -->
                    <div class="flex flex-wrap gap-2">
                        <button type="button"
                                onclick="startDrawing('{{ $id }}')"
                                class="map-btn map-btn-primary"
                                id="{{ $id }}-start-btn">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Начать рисование</span>
                        </button>

                        <button type="button"
                                onclick="finishDrawing('{{ $id }}')"
                                class="map-btn map-btn-success hidden"
                                id="{{ $id }}-finish-btn">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Завершить</span>
                        </button>

                        <button type="button"
                                onclick="cancelDrawing('{{ $id }}')"
                                class="map-btn map-btn-secondary hidden"
                                id="{{ $id }}-cancel-btn">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Отмена</span>
                        </button>

                        <button type="button"
                                onclick="clearAllPolygons('{{ $id }}')"
                                class="map-btn map-btn-danger">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Очистить все</span>
                        </button>

                        @if($allowEditExisting)
                            <button type="button"
                                    onclick="toggleEditMode('{{ $id }}')"
                                    class="map-btn map-btn-secondary"
                                    id="{{ $id }}-edit-btn">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                <span>Редактировать</span>
                            </button>
                        @endif
                    </div>

                    <!-- Инструменты импорта/экспорта -->
                    @if($allowImportExport)
                        <div class="flex gap-2 ml-auto">
                            <button type="button"
                                    onclick="exportPolygons('{{ $id }}')"
                                    class="map-btn map-btn-secondary tooltip"
                                    id="{{ $id }}-export-btn">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="hidden md:inline">Экспорт</span>
                                <div class="tooltip-text">Экспортировать полигоны</div>
                            </button>

                            <button type="button"
                                    onclick="document.getElementById('{{ $id }}-import-file').click()"
                                    class="map-btn map-btn-secondary tooltip"
                                    id="{{ $id }}-import-btn">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="hidden md:inline">Импорт</span>
                                <div class="tooltip-text">Импортировать полигоны</div>
                            </button>

                            <input type="file"
                                   id="{{ $id }}-import-file"
                                   accept=".json,.geojson"
                                   class="hidden"
                                   onchange="importPolygons('{{ $id }}', this)">
                        </div>
                    @endif
                </div>
            </div>

            <!-- Настройки стиля -->
            <div class="control-panel">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Цвет заливки -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Цвет заливки
                        </label>
                        <div class="flex items-center gap-2">
                            <div class="flex gap-1 flex-wrap">
                                @foreach($polygonColors as $color)
                                    <button type="button"
                                            onclick="setPolygonColor('{{ $id }}', '{{ $color }}')"
                                            class="color-swatch {{ $color === $defaultPolygonColor ? 'active' : '' }}"
                                            style="background-color: {{ $color }}"
                                            id="{{ $id }}-color-{{ $loop->index }}"
                                            title="{{ $color }}">
                                    </button>
                                @endforeach
                            </div>
                            <input type="color"
                                   value="{{ $defaultPolygonColor }}"
                                   onchange="setPolygonColor('{{ $id }}', this.value)"
                                   class="w-8 h-8 cursor-pointer rounded-full border-2 border-white dark:border-gray-800 shadow-sm"
                                   id="{{ $id }}-color-picker">
                        </div>
                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            <span id="{{ $id }}-current-color">{{ $defaultPolygonColor }}</span>
                        </div>
                    </div>

                    <!-- Цвет обводки -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Цвет обводки
                        </label>
                        <div class="flex items-center gap-2">
                            <input type="color"
                                   value="{{ $defaultStrokeColor }}"
                                   onchange="setStrokeColor('{{ $id }}', this.value)"
                                   class="w-8 h-8 cursor-pointer rounded-full border-2 border-white dark:border-gray-800 shadow-sm"
                                   id="{{ $id }}-stroke-color-picker">
                            <div class="flex-1">
                                <span class="text-xs text-gray-500 dark:text-gray-400" id="{{ $id }}-current-stroke-color">{{ $defaultStrokeColor }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Прозрачность -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Прозрачность: <span id="{{ $id }}-opacity-value" class="font-bold">{{ $defaultPolygonOpacity }}</span>
                        </label>
                        <div class="flex items-center gap-3">
                            <input type="range"
                                   min="0" max="1" step="0.1"
                                   value="{{ $defaultPolygonOpacity }}"
                                   onchange="setPolygonOpacity('{{ $id }}', this.value)"
                                   class="slider flex-1"
                                   id="{{ $id }}-opacity-slider">
                        </div>
                    </div>

                    <!-- Толщина обводки -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Толщина: <span id="{{ $id }}-stroke-width-value" class="font-bold">{{ $defaultStrokeWidth }}px</span>
                        </label>
                        <div class="flex items-center gap-3">
                            <input type="range"
                                   min="1" max="10" step="1"
                                   value="{{ $defaultStrokeWidth }}"
                                   onchange="setStrokeWidth('{{ $id }}', this.value)"
                                   class="slider flex-1"
                                   id="{{ $id }}-stroke-width-slider">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Шаблоны данных -->
            @if(!empty($polygonDataTemplates))
                <div class="control-panel">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                        Шаблоны данных
                    </label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($polygonDataTemplates as $key => $template)
                            <button type="button"
                                    onclick="applyDataTemplate('{{ $id }}', {{ json_encode($template) }})"
                                    class="px-4 py-2 bg-gradient-to-r from-gray-50 to-white dark:from-gray-800 dark:to-gray-900 text-gray-700 dark:text-gray-300 rounded-lg border border-gray-200 dark:border-gray-700 hover:border-primary-300 dark:hover:border-primary-600 hover:shadow-sm transition-all duration-200 text-sm font-medium"
                                    title="{{ $template['description'] ?? '' }}">
                                {{ $template['name'] ?? $key }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Список полигонов -->
    <div class="space-y-3" id="{{ $id }}-polygons-list">
        @if($hasPolygons)
            @foreach($polygons as $index => $polygon)
                <div class="polygon-item"
                     data-polygon-index="{{ $index }}"
                     id="{{ $id }}-polygon-item-{{ $index }}">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-4">
                            <div class="relative">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold"
                                     style="background-color: {{ $polygon['style']['fillColor'] ?? $defaultPolygonColor }}; color: white;">
                                    {{ $index + 1 }}
                                </div>
                                <div class="absolute -top-1 -right-1 w-3 h-3 rounded-full border-2 border-white dark:border-gray-800"
                                     style="background-color: {{ $polygon['style']['strokeColor'] ?? $defaultStrokeColor }}">
                                </div>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $polygon['data']['name'] ?? 'Полигон #' . ($index + 1) }}
                                    </h4>
                                    @if(isset($polygon['data']['type']))
                                        <span class="badge">{{ $polygon['data']['type'] }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                                    <span class="inline-flex items-center gap-1 mr-3">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        {{ count($polygon['coordinates'][0] ?? []) }} точек
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        {{ $polygon['data']['created_at'] ?? 'Нет данных' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-1">
                            <button type="button"
                                    onclick="focusOnPolygon('{{ $id }}', {{ $index }})"
                                    class="icon-btn tooltip"
                                    title="Сфокусировать на карте">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                            @if($allowEditExisting)
                                <button type="button"
                                        onclick="editPolygon('{{ $id }}', {{ $index }})"
                                        class="icon-btn tooltip"
                                        title="Редактировать полигон">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                            @endif
                            <button type="button"
                                    onclick="duplicatePolygon('{{ $id }}', {{ $index }})"
                                    class="icon-btn tooltip"
                                    title="Дублировать полигон">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </button>
                            <button type="button"
                                    onclick="deletePolygon('{{ $id }}', {{ $index }})"
                                    class="icon-btn tooltip text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                    title="Удалить полигон">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Дополнительные данные -->
                    @if(isset($polygon['data']) && !empty(array_diff_key($polygon['data'], array_flip(['name', 'created_at', 'type']))))
                        <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                @foreach($polygon['data'] as $key => $value)
                                    @if(!in_array($key, ['name', 'created_at', 'type']) && $value)
                                        <div class="text-xs">
                                            <div class="text-gray-500 dark:text-gray-400 font-medium mb-1">{{ $key }}</div>
                                            <div class="text-gray-700 dark:text-gray-300 truncate">{{ $value }}</div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        @else
            <div class="control-panel text-center py-8">
                <svg class="w-6 h-6 max-w-[50px] max-h-[50px] mx-auto text-gray-400 dark:text-gray-500 mb-3"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
                <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-1">Нет полигонов</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Начните рисовать на карте, чтобы добавить первый полигон</p>
            </div>
        @endif
    </div>

    <!-- Контейнер для карты -->
    <div id="{{ $id }}"
         style="height: {{ $mapHeight }}; width: {{ $mapWidth }};"
         class="rounded-xl border border-gray-300 dark:border-gray-600 overflow-hidden shadow-sm">
        <div class="flex items-center justify-center h-full bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800">
            <div class="text-center">
                <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-primary-600 mx-auto mb-3"></div>
                <p class="text-sm text-gray-600 dark:text-gray-400 font-medium">Загрузка карты...</p>
                <p class="text-xs text-gray-500 dark:text-gray-500 mt-1">Пожалуйста, подождите</p>
            </div>
        </div>
    </div>

    @if($hint)
        <p class="text-sm text-gray-500 dark:text-gray-400 text-center">{{ $hint }}</p>
    @endif

    <div id="{{ $id }}-error" class="p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl text-red-700 dark:text-red-300 hidden"></div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('{{ $id }}-container');
        const valueInput = document.getElementById('{{ $id }}-value');
        const errorDiv = document.getElementById('{{ $id }}-error');
        const mapId = '{{ $id }}';

        // Синхронизация полигонов при submit — глобальный listener в MoonShineLayout

        // Создаем объект для хранения данных этой карты
        window['{{ $id }}_data'] = {
            map: null,
            polygons: @json($polygons),
            editingPolygon: null,
            drawing: false,
            editMode: false,
            currentPoints: [],
            currentPolyline: null,
            currentColor: '{{ $defaultPolygonColor }}',
            currentOpacity: {{ $defaultPolygonOpacity }},
            currentStrokeColor: '{{ $defaultStrokeColor }}',
            currentStrokeWidth: {{ $defaultStrokeWidth }},
            polygonObjects: [],
            vertexObjects: [],
            selectedPolygon: null,
            allowEditExisting: {{ $allowEditExisting ? 'true' : 'false' }}
        };

        // ============ ОСНОВНЫЕ ФУНКЦИИ ============

        window.startDrawing = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) {
                console.error('Map data not found for:', mapId);
                return;
            }

            if (mapData.drawing || mapData.editMode) return;

            mapData.drawing = true;
            mapData.currentPoints = [];
            mapData.selectedPolygon = null;

            updateStatus(mapId, 'drawing', 'Режим рисования');

            // Показываем кнопки управления рисованием
            document.getElementById(mapId + '-finish-btn').classList.remove('hidden');
            document.getElementById(mapId + '-cancel-btn').classList.remove('hidden');
            document.getElementById(mapId + '-start-btn').classList.add('hidden');
            document.getElementById(mapId + '-edit-btn').classList.add('hidden');

            // Изменяем курсор если карта загружена
            if (mapData.map) {
                mapData.map.cursor.push('crosshair');
            }
        };

        window.finishDrawing = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (!mapData.drawing || mapData.currentPoints.length < 3) {
                showNotification(mapId, 'Для создания полигона нужно минимум 3 точки', 'warning');
                return;
            }

            // Создаем полигон
            const polygonData = {
                coordinates: [mapData.currentPoints],
                style: {
                    fillColor: mapData.currentColor,
                    fillOpacity: mapData.currentOpacity,
                    strokeColor: mapData.currentStrokeColor,
                    strokeWidth: mapData.currentStrokeWidth,
                    strokeOpacity: 0.8
                },
                data: {
                    name: `Полигон ${mapData.polygons.length + 1}`,
                    created_at: new Date().toLocaleString('ru-RU'),
                    color: mapData.currentColor,
                    opacity: mapData.currentOpacity
                }
            };

            addPolygonToMap(mapId, polygonData);

            // Очищаем временные данные
            cancelDrawing(mapId);

            // Сохраняем полигоны
            savePolygons(mapId);

            showNotification(mapId, 'Полигон успешно создан', 'success');
        };

        window.cancelDrawing = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (mapData.currentPolyline && mapData.map) {
                mapData.map.geoObjects.remove(mapData.currentPolyline);
                mapData.currentPolyline = null;
            }

            mapData.drawing = false;
            mapData.currentPoints = [];

            updateStatus(mapId, 'idle', 'Готов к работе');

            // Скрываем кнопки рисования
            document.getElementById(mapId + '-finish-btn').classList.add('hidden');
            document.getElementById(mapId + '-cancel-btn').classList.add('hidden');
            document.getElementById(mapId + '-start-btn').classList.remove('hidden');
            document.getElementById(mapId + '-edit-btn').classList.remove('hidden');

            // Возвращаем курсор
            if (mapData.map) {
                mapData.map.cursor.pop();
            }
        };

        window.toggleEditMode = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (mapData.drawing) return;

            mapData.editMode = !mapData.editMode;
            const btn = document.getElementById(mapId + '-edit-btn');

            if (mapData.editMode) {
                btn.classList.remove('map-btn-secondary');
                btn.classList.add('map-btn-success');
                btn.innerHTML = `
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Завершить редактирование</span>
                `;
                updateStatus(mapId, 'editing', 'Режим редактирования');
                showVertices(mapId);
            } else {
                btn.classList.remove('map-btn-success');
                btn.classList.add('map-btn-secondary');
                btn.innerHTML = `
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Редактировать</span>
                `;
                updateStatus(mapId, 'idle', 'Готов к работе');
                hideVertices(mapId);
                deselectAllPolygons(mapId);
            }
        };

        window.editPolygon = function(mapId, index) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (mapData.drawing) return;

            // Включаем режим редактирования если он выключен
            if (!mapData.editMode) {
                toggleEditMode(mapId);
            }

            mapData.editingPolygon = index;
            const polygon = mapData.polygons[index];

            // Выделяем полигон в списке
            selectPolygon(mapId, index);

            // Заполняем текущие настройки
            mapData.currentColor = polygon.style.fillColor;
            mapData.currentOpacity = polygon.style.fillOpacity;
            mapData.currentStrokeColor = polygon.style.strokeColor;
            mapData.currentStrokeWidth = polygon.style.strokeWidth;

            // Обновляем UI настроек
            updateSettingsUI(mapId, polygon.style);

            // Фокусируемся на полигоне
            focusOnPolygon(mapId, index);

            showNotification(mapId, `Редактирование полигона #${index + 1}`, 'info');
        };

        window.deletePolygon = function(mapId, index) {
            if (!confirm('Удалить этот полигон?')) return;

            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            // Удаляем с карты
            if (mapData.polygonObjects[index] && mapData.map) {
                mapData.map.geoObjects.remove(mapData.polygonObjects[index]);
            }

            // Удаляем из массивов
            mapData.polygons.splice(index, 1);
            mapData.polygonObjects.splice(index, 1);

            // Обновляем отображение
            updatePolygonsList(mapId);
            savePolygons(mapId);
            updateStatus(mapId, 'idle', 'Полигон удален');

            showNotification(mapId, 'Полигон удален', 'success');
        };

        window.duplicatePolygon = function(mapId, index) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            const polygon = JSON.parse(JSON.stringify(mapData.polygons[index]));

            // Смещаем координаты на небольшую величину
            polygon.coordinates[0] = polygon.coordinates[0].map(coord => [
                coord[0] + 0.001,
                coord[1] + 0.001
            ]);

            // Обновляем данные
            polygon.data.name = `${polygon.data.name} (копия)`;
            polygon.data.created_at = new Date().toLocaleString('ru-RU');

            addPolygonToMap(mapId, polygon);
            savePolygons(mapId);

            showNotification(mapId, 'Полигон скопирован', 'success');
        };

        window.clearAllPolygons = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (!mapData.polygons.length) {
                showNotification(mapId, 'Нет полигонов для удаления', 'warning');
                return;
            }

            if (!confirm('Удалить все полигоны? Это действие нельзя отменить.')) return;

            // Очищаем карту
            mapData.polygonObjects.forEach(obj => {
                if (mapData.map) {
                    mapData.map.geoObjects.remove(obj);
                }
            });

            // Очищаем массивы
            mapData.polygons = [];
            mapData.polygonObjects = [];
            mapData.vertexObjects = [];

            // Обновляем отображение
            updatePolygonsList(mapId);
            savePolygons(mapId);

            showNotification(mapId, 'Все полигоны удалены', 'success');
        };

        window.focusOnPolygon = function(mapId, index) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            const polygon = mapData.polygons[index];
            if (!polygon || !mapData.map) return;

            const bounds = getPolygonBounds(polygon.coordinates[0]);
            mapData.map.setBounds(bounds, { checkZoomRange: true });

            // Выделяем полигон в списке
            selectPolygon(mapId, index);
        };

        // ============ ИМПОРТ/ЭКСПОРТ ============

        window.exportPolygons = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (!mapData.polygons.length) {
                showNotification(mapId, 'Нет полигонов для экспорта', 'warning');
                return;
            }

            const data = {
                type: 'PolygonsExport',
                version: '1.1',
                exported: new Date().toISOString(),
                settings: {
                    defaultColor: mapData.currentColor,
                    defaultOpacity: mapData.currentOpacity,
                    defaultStrokeColor: mapData.currentStrokeColor,
                    defaultStrokeWidth: mapData.currentStrokeWidth
                },
                polygons: mapData.polygons
            };

            const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `polygons_${new Date().toISOString().split('T')[0]}.json`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);

            showNotification(mapId, `Экспортировано ${mapData.polygons.length} полигонов`, 'success');
        };

        window.importPolygons = function(mapId, fileInput) {
            const file = fileInput.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const data = JSON.parse(e.target.result);
                    const polygons = data.polygons || (data.type === 'PolygonsExport' ? [] : [data]);

                    if (!polygons.length) {
                        showNotification(mapId, 'Файл не содержит полигонов', 'warning');
                        return;
                    }

                    const mapData = window[mapId + '_data'];
                    if (!mapData) return;

                    // Восстанавливаем настройки если есть
                    if (data.settings) {
                        if (data.settings.defaultColor) {
                            setPolygonColor(mapId, data.settings.defaultColor);
                        }
                        if (data.settings.defaultOpacity) {
                            setPolygonOpacity(mapId, data.settings.defaultOpacity);
                        }
                        if (data.settings.defaultStrokeColor) {
                            setStrokeColor(mapId, data.settings.defaultStrokeColor);
                        }
                        if (data.settings.defaultStrokeWidth) {
                            setStrokeWidth(mapId, data.settings.defaultStrokeWidth);
                        }
                    }

                    // Добавляем импортированные полигоны
                    polygons.forEach(polygon => {
                        addPolygonToMap(mapId, polygon);
                    });

                    savePolygons(mapId);
                    showNotification(mapId, `Импортировано ${polygons.length} полигонов`, 'success');

                    // Очищаем input
                    fileInput.value = '';
                } catch (error) {
                    showNotification(mapId, 'Ошибка при чтении файла: ' + error.message, 'error');
                }
            };
            reader.readAsText(file);
        };

        // ============ НАСТРОЙКИ СТИЛЯ ============

        window.setPolygonColor = function(mapId, color) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            mapData.currentColor = color;

            // Обновляем UI
            document.getElementById(mapId + '-current-color').textContent = color;
            document.getElementById(mapId + '-color-picker').value = color;

            // Снимаем выделение со всех цветов
            document.querySelectorAll(`#${mapId}-container .color-swatch`).forEach(swatch => {
                swatch.classList.remove('active');
            });

            // Выделяем выбранный цвет
            const colors = @json($polygonColors);
            const colorIndex = colors.indexOf(color);
            if (colorIndex !== -1) {
                document.getElementById(`${mapId}-color-${colorIndex}`).classList.add('active');
            }

            // Если редактируем полигон, обновляем его
            if (mapData.editingPolygon !== null) {
                const index = mapData.editingPolygon;
                mapData.polygons[index].style.fillColor = color;
                mapData.polygons[index].data.color = color;
                mapData.polygonObjects[index].options.set('fillColor', color);
                updatePolygonsList(mapId);
                savePolygons(mapId);
            }
        };

        window.setPolygonOpacity = function(mapId, opacity) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            mapData.currentOpacity = parseFloat(opacity);
            document.getElementById(mapId + '-opacity-value').textContent = opacity;

            if (mapData.editingPolygon !== null) {
                const index = mapData.editingPolygon;
                mapData.polygons[index].style.fillOpacity = opacity;
                mapData.polygons[index].data.opacity = opacity;
                mapData.polygonObjects[index].options.set('fillOpacity', opacity);
                updatePolygonsList(mapId);
                savePolygons(mapId);
            }
        };

        window.setStrokeColor = function(mapId, color) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            mapData.currentStrokeColor = color;
            document.getElementById(mapId + '-current-stroke-color').textContent = color;

            if (mapData.editingPolygon !== null) {
                const index = mapData.editingPolygon;
                mapData.polygons[index].style.strokeColor = color;
                mapData.polygonObjects[index].options.set('strokeColor', color);
                updatePolygonsList(mapId);
                savePolygons(mapId);
            }
        };

        window.setStrokeWidth = function(mapId, width) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            mapData.currentStrokeWidth = parseInt(width);
            document.getElementById(mapId + '-stroke-width-value').textContent = `${width}px`;

            if (mapData.editingPolygon !== null) {
                const index = mapData.editingPolygon;
                mapData.polygons[index].style.strokeWidth = width;
                mapData.polygonObjects[index].options.set('strokeWidth', width);
                updatePolygonsList(mapId);
                savePolygons(mapId);
            }
        };

        window.applyDataTemplate = function(mapId, template) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (mapData.editingPolygon !== null) {
                const index = mapData.editingPolygon;
                mapData.polygons[index].data = {
                    ...mapData.polygons[index].data,
                    ...template
                };
                updatePolygonsList(mapId);
                savePolygons(mapId);
                showNotification(mapId, 'Шаблон применен', 'success');
            } else {
                showNotification(mapId, 'Выберите полигон для применения шаблона', 'warning');
            }
        };

        // ============ ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ============

        function addPolygonToMap(mapId, polygonData) {
            const mapData = window[mapId + '_data'];
            if (!mapData || !mapData.map) return;

            const polygon = new ymaps.Polygon(polygonData.coordinates, {
                hintContent: polygonData.data.name || 'Полигон',
                balloonContent: polygonData.data.name || 'Полигон'
            }, {
                fillColor: polygonData.style.fillColor,
                fillOpacity: polygonData.style.fillOpacity,
                strokeColor: polygonData.style.strokeColor,
                strokeWidth: polygonData.style.strokeWidth,
                strokeOpacity: 0.8
            });

            // Добавляем клик на полигон
            polygon.events.add('click', function() {
                const index = mapData.polygonObjects.indexOf(polygon);
                if (index !== -1) {
                    focusOnPolygon(mapId, index);
                }
            });

            // Добавляем на карту
            mapData.map.geoObjects.add(polygon);

            // Сохраняем в массивы
            mapData.polygons.push(polygonData);
            mapData.polygonObjects.push(polygon);

            // Обновляем список
            updatePolygonsList(mapId);
            updatePolygonCount(mapId);
        }

        function updatePolygonsList(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            const container = document.getElementById(mapId + '-polygons-list');
            if (!container) return;

            if (!mapData.polygons.length) {
                container.innerHTML = `
                    <div class="control-panel text-center py-8">
                        <svg class="w-12 h-12 mx-auto text-gray-400 dark:text-gray-500 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                        </svg>
                        <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-1">Нет полигонов</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Начните рисовать на карте, чтобы добавить первый полигон</p>
                    </div>
                `;
                return;
            }

            let html = '';
            mapData.polygons.forEach((polygon, index) => {
                const pointCount = polygon.coordinates[0] ? polygon.coordinates[0].length : 0;
                const isSelected = mapData.selectedPolygon === index;

                html += `
                    <div class="polygon-item ${isSelected ? 'selected' : ''}"
                         data-polygon-index="${index}"
                         id="${mapId}-polygon-item-${index}">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="relative">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold"
                                         style="background-color: ${polygon.style.fillColor}; color: white;">
                                        ${index + 1}
                                    </div>
                                    <div class="absolute -top-1 -right-1 w-3 h-3 rounded-full border-2 border-white dark:border-gray-800"
                                         style="background-color: ${polygon.style.strokeColor}">
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            ${polygon.data.name || 'Полигон #' + (index + 1)}
                                        </h4>
                                        ${polygon.data.type ? `<span class="badge">${polygon.data.type}</span>` : ''}
                                    </div>
                                    <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                                        <span class="inline-flex items-center gap-1 mr-3">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            ${pointCount} точек
                                        </span>
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            ${polygon.data.created_at || 'Нет данных'}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex gap-1">
                                <button type="button"
                                        onclick="focusOnPolygon('${mapId}', ${index})"
                                        class="icon-btn tooltip"
                                        title="Сфокусировать на карте">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </button>
                                ${mapData.allowEditExisting ? `
                                <button type="button"
                                        onclick="editPolygon('${mapId}', ${index})"
                                        class="icon-btn tooltip"
                                        title="Редактировать полигон">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </button>
                                ` : ''}
                                <button type="button"
                                        onclick="duplicatePolygon('${mapId}', ${index})"
                                        class="icon-btn tooltip"
                                        title="Дублировать полигон">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                    </svg>
                                </button>
                                <button type="button"
                                        onclick="deletePolygon('${mapId}', ${index})"
                                        class="icon-btn tooltip text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                        title="Удалить полигон">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Дополнительные данные -->
                        ${polygon.data && Object.keys(polygon.data).filter(k => !['name', 'created_at', 'type', 'color', 'opacity'].includes(k)).length ? `
                        <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                ${Object.entries(polygon.data)
                    .filter(([k]) => !['name', 'created_at', 'type', 'color', 'opacity'].includes(k) && polygon.data[k])
                    .map(([key, value]) => `
                                    <div class="text-xs">
                                        <div class="text-gray-500 dark:text-gray-400 font-medium mb-1">${key}</div>
                                        <div class="text-gray-700 dark:text-gray-300 truncate">${value}</div>
                                    </div>
                                    `).join('')}
                            </div>
                        </div>
                        ` : ''}
                    </div>
                `;
            });

            container.innerHTML = html;
        }

        function savePolygons(mapId) {
            try {
                const mapData = window[mapId + '_data'];
                if (!mapData) {
                    console.error('No map data found for:', mapId);
                    return;
                }

                const polygonsJson = JSON.stringify(mapData.polygons);
                const valueInput = document.getElementById(mapId + '-value');

                if (valueInput) {
                    valueInput.value = polygonsJson;
                    valueInput.setAttribute('value', polygonsJson);

                    // События для синхронизации с фреймворками (Alpine.js и т.д.)
                    ['input', 'change', 'blur'].forEach(function(eventName) {
                        try {
                            valueInput.dispatchEvent(new Event(eventName, {
                                bubbles: true,
                                cancelable: true
                            }));
                        } catch (e) {}
                    });
                }
            } catch (error) {
                console.error('Error in savePolygons:', error);
            }
        }

        function triggerChange(element) {
            console.log('Triggering change for element:', element.name);

            // Создаем и отправляем все необходимые события
            const events = ['input', 'change', 'blur'];

            events.forEach(eventName => {
                const event = new Event(eventName, {
                    bubbles: true,
                    cancelable: true
                });
                element.dispatchEvent(event);
                console.log(`Dispatched ${eventName} event`);
            });
        }

        function showVertices(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            hideVertices(mapId); // Сначала очищаем старые вершины

            mapData.polygons.forEach((polygon, polyIndex) => {
                const coordinates = polygon.coordinates[0] || [];

                coordinates.forEach((coord, vertexIndex) => {
                    const placemark = new ymaps.Placemark(coord, {
                        balloonContent: `Вершина ${vertexIndex + 1}<br>Полигон ${polyIndex + 1}`
                    }, {
                        preset: 'islands#circleIcon',
                        iconColor: '#FF0000',
                        iconShadow: true,
                        draggable: true
                    });

                    // Обработчик перемещения вершины
                    placemark.events.add('dragend', function(e) {
                        const newCoords = placemark.geometry.getCoordinates();
                        mapData.polygons[polyIndex].coordinates[0][vertexIndex] = newCoords;

                        // Обновляем полигон на карте
                        mapData.polygonObjects[polyIndex].geometry.setCoordinates(
                            mapData.polygons[polyIndex].coordinates
                        );

                        savePolygons(mapId);
                    });

                    mapData.map.geoObjects.add(placemark);
                    mapData.vertexObjects.push(placemark);
                });
            });
        }

        function hideVertices(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            mapData.vertexObjects.forEach(vertex => {
                if (mapData.map) {
                    mapData.map.geoObjects.remove(vertex);
                }
            });
            mapData.vertexObjects = [];
            mapData.editingPolygon = null;
            deselectAllPolygons(mapId);
        }

        function getPolygonBounds(coordinates) {
            const lats = coordinates.map(c => c[0]);
            const lngs = coordinates.map(c => c[1]);
            return [
                [Math.min(...lats), Math.min(...lngs)],
                [Math.max(...lats), Math.max(...lngs)]
            ];
        }

        function updateStatus(mapId, status, message) {
            const statusText = document.getElementById(mapId + '-status-text');
            const statusIndicator = document.getElementById(mapId + '-status-indicator');

            if (statusText) statusText.textContent = message;
            if (statusIndicator) {
                statusIndicator.className = 'status-indicator';
                statusIndicator.classList.add(`status-${status}`);
            }
        }

        function updatePolygonCount(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            const countElement = document.getElementById(mapId + '-polygon-count');
            if (countElement) {
                countElement.textContent = `Полигонов: ${mapData.polygons.length}`;
            }
        }

        function selectPolygon(mapId, index) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            deselectAllPolygons(mapId);
            mapData.selectedPolygon = index;

            const polygonItem = document.getElementById(`${mapId}-polygon-item-${index}`);
            if (polygonItem) {
                polygonItem.classList.add('selected');
            }
        }

        function deselectAllPolygons(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            mapData.selectedPolygon = null;
            document.querySelectorAll(`#${mapId}-polygons-list .polygon-item`).forEach(item => {
                item.classList.remove('selected');
            });
        }

        function updateSettingsUI(mapId, style) {
            // Обновляем цвет заливки
            setPolygonColor(mapId, style.fillColor);

            // Обновляем ползунки
            document.getElementById(mapId + '-opacity-slider').value = style.fillOpacity;
            document.getElementById(mapId + '-opacity-value').textContent = style.fillOpacity;

            document.getElementById(mapId + '-stroke-width-slider').value = style.strokeWidth;
            document.getElementById(mapId + '-stroke-width-value').textContent = `${style.strokeWidth}px`;

            // Обновляем цвет обводки
            document.getElementById(mapId + '-stroke-color-picker').value = style.strokeColor;
            document.getElementById(mapId + '-current-stroke-color').textContent = style.strokeColor;
        }

        function showNotification(mapId, message, type = 'info') {
            const colors = {
                success: 'bg-green-100 border-green-200 text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-300',
                error: 'bg-red-100 border-red-200 text-red-800 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300',
                warning: 'bg-yellow-100 border-yellow-200 text-yellow-800 dark:bg-yellow-900/20 dark:border-yellow-800 dark:text-yellow-300',
                info: 'bg-blue-100 border-blue-200 text-blue-800 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-300'
            };

            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 p-4 rounded-lg border shadow-lg z-50 ${colors[type]} transition-all duration-300 transform translate-x-full`;
            notification.innerHTML = `
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        ${type === 'success' ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />' : ''}
                        ${type === 'error' ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.998-.833-2.732 0L4.732 16.5c-.77.833.192 2.5 1.732 2.5z" />' : ''}
                        ${type === 'warning' ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.998-.833-2.732 0L4.732 16.5c-.77.833.192 2.5 1.732 2.5z" />' : ''}
                        ${type === 'info' ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />' : ''}
                    </svg>
                    <span class="text-sm font-medium">${message}</span>
                    <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-gray-500 hover:text-gray-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            `;

            document.body.appendChild(notification);

            // Анимация появления
            setTimeout(() => {
                notification.classList.remove('translate-x-full');
                notification.classList.add('translate-x-0');
            }, 10);

            // Автоматическое скрытие
            setTimeout(() => {
                notification.classList.add('opacity-0', 'translate-x-full');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // ============ ИНИЦИАЛИЗАЦИЯ КАРТЫ ============

        const apiKey = '{{ $apiKey }}';

        if (!apiKey) {
            if (errorDiv) {
                errorDiv.textContent = 'API ключ Яндекс.Карт не настроен. Добавьте YANDEX_MAPS_API_KEY в .env файл.';
                errorDiv.classList.remove('hidden');
            }
            return;
        }

        // Проверяем, не загружен ли уже API
        if (typeof ymaps !== 'undefined') {
            initMap();
        } else {
            const script = document.createElement('script');
            script.src = `https://api-maps.yandex.ru/2.1/?apikey=${apiKey}&lang=ru_RU&coordorder=longlat`;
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
            const defaultCoords = @json($coordinates);
            const zoom = {{ $zoom }};
            const savedPolygons = @json($polygons);

            const mapElement = document.getElementById('{{ $id }}');
            if (!mapElement) {
                console.error('Map container not found');
                return;
            }

            // Очищаем спиннер загрузки
            mapElement.innerHTML = '';

            // Создаем карту
            const map = new ymaps.Map('{{ $id }}', {
                center: defaultCoords,
                zoom: zoom,
                controls: ['zoomControl', 'typeSelector', 'fullscreenControl', 'geolocationControl'],
                behaviors: ['drag', 'scrollZoom', 'dblClickZoom', 'multiTouch']
            });

            // Добавляем поиск
            const searchControl = new ymaps.control.SearchControl({
                options: {
                    provider: 'yandex#search',
                    noPlacemark: true
                }
            });
            map.controls.add(searchControl);

            // Сохраняем ссылку в данных
            const mapData = window['{{ $id }}_data'];
            if (mapData) {
                mapData.map = map;
            }

            // Загружаем сохраненные полигоны
            if (savedPolygons && savedPolygons.length > 0) {
                savedPolygons.forEach((polygon, index) => {
                    const polygonObj = new ymaps.Polygon(polygon.coordinates, {
                        hintContent: polygon.data?.name || `Полигон ${index + 1}`,
                        balloonContent: polygon.data?.name || `Полигон ${index + 1}`
                    }, {
                        fillColor: polygon.style.fillColor,
                        fillOpacity: polygon.style.fillOpacity,
                        strokeColor: polygon.style.strokeColor,
                        strokeWidth: polygon.style.strokeWidth,
                        strokeOpacity: 0.8
                    });

                    // Добавляем клик на полигон
                    polygonObj.events.add('click', function() {
                        focusOnPolygon('{{ $id }}', index);
                    });

                    map.geoObjects.add(polygonObj);

                    // Сохраняем в данных если они есть
                    if (mapData) {
                        if (!mapData.polygonObjects) mapData.polygonObjects = [];
                        mapData.polygonObjects.push(polygonObj);
                    }
                });

                updatePolygonsList('{{ $id }}');
                updatePolygonCount('{{ $id }}');
            }

            // Обработчик клика по карте для рисования
            map.events.add('click', function(e) {
                const mapData = window['{{ $id }}_data'];
                if (!mapData || !mapData.drawing) return;

                const coords = e.get('coords');
                mapData.currentPoints.push(coords);

                // Если это первая точка, создаем полилинию
                if (mapData.currentPoints.length === 1) {
                    mapData.currentPolyline = new ymaps.Polyline([coords, coords], {}, {
                        strokeColor: mapData.currentStrokeColor,
                        strokeWidth: mapData.currentStrokeWidth,
                        strokeOpacity: 0.8,
                        strokeStyle: 'dash'
                    });
                    map.geoObjects.add(mapData.currentPolyline);
                } else {
                    // Обновляем полилинию
                    const coordinates = mapData.currentPolyline.geometry.getCoordinates();
                    coordinates.push(coords);
                    mapData.currentPolyline.geometry.setCoordinates(coordinates);
                }

                // Если точек больше 2, проверяем возможность завершения
                if (mapData.currentPoints.length >= 3) {
                    const firstPoint = mapData.currentPoints[0];
                    const lastPoint = mapData.currentPoints[mapData.currentPoints.length - 1];

                    // Создаем временную линию к первой точке
                    const tempLine = new ymaps.Polyline([lastPoint, firstPoint], {}, {
                        strokeColor: mapData.currentStrokeColor,
                        strokeWidth: mapData.currentStrokeWidth,
                        strokeOpacity: 0.5,
                        strokeStyle: 'dot'
                    });

                    // Временно добавляем на карту
                    map.geoObjects.add(tempLine);
                    setTimeout(() => map.geoObjects.remove(tempLine), 1000);

                    // Проверяем расстояние до первой точки
                    const distance = Math.sqrt(
                        Math.pow(lastPoint[0] - firstPoint[0], 2) +
                        Math.pow(lastPoint[1] - firstPoint[1], 2)
                    );

                    // Если близко к первой точке, предлагаем завершить
                    const threshold = 0.0005;
                    if (distance < threshold && mapData.currentPoints.length > 3) {
                        if (confirm('Завершить полигон? Нажмите OK или кликните еще раз.')) {
                            finishDrawing('{{ $id }}');
                        }
                    }
                }
            });

            // Подсказка при начале рисования
            map.events.add('actionend', function() {
                const mapData = window['{{ $id }}_data'];
                if (mapData && mapData.drawing && mapData.currentPoints.length === 0) {
                    showNotification('{{ $id }}', 'Кликайте на карту для добавления точек полигона', 'info');
                }
            });
        }
    });
</script>
