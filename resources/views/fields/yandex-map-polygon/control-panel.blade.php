@props([
    'id',
    'editable',
    'polygonCount',
    'allowEditExisting',
    'allowImportExport',
    'polygonColors',
    'defaultPolygonColor',
    'defaultStrokeColor',
    'defaultPolygonOpacity',
    'defaultStrokeWidth',
    'polygonDataTemplates',
])

@if($editable)
    <div class="space-y-4">
        <div class="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-400">
            <span id="{{ $id }}-status-text">Готов к работе</span>
            <span id="{{ $id }}-status-indicator" class="status-indicator status-idle"></span>
            <span class="ml-auto badge" id="{{ $id }}-polygon-count">
                Полигонов: {{ $polygonCount }}
            </span>
        </div>

        <div class="control-panel">
            <div class="flex flex-wrap items-center gap-3">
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

        <div class="control-panel">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Цвет заливки</label>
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

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Цвет обводки</label>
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

        @if(!empty($polygonDataTemplates))
            <div class="control-panel">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Шаблоны данных</label>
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
