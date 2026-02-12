@props([
    'id',
    'polygons',
    'defaultPolygonColor',
    'defaultStrokeColor',
    'allowEditExisting',
])

<div class="space-y-3" id="{{ $id }}-polygons-list">
    @if(!empty($polygons))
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
