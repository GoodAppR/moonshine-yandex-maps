@php
    $id = $id ?? ('ymap-polygon-' . uniqid());
    $polygons = $polygons ?? [];
    $defaultPolygonColor = $defaultPolygonColor ?? '#3B82F6';
    $defaultPolygonOpacity = $defaultPolygonOpacity ?? 0.3;
    $defaultStrokeColor = $defaultStrokeColor ?? '#1D4ED8';
    $defaultStrokeWidth = $defaultStrokeWidth ?? 2;
    $allowEditExisting = $allowEditExisting ?? true;
    $apiKey = $apiKey ?? '';
    $coordinates = $coordinates ?? [55.751574, 37.573856];
    $zoom = $zoom ?? 10;
    $polygonColors = $polygonColors ?? ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];
@endphp
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('{{ $id }}-container');
        const valueInput = document.getElementById('{{ $id }}-value');
        const errorDiv = document.getElementById('{{ $id }}-error');
        const mapId = '{{ $id }}';

        window[mapId + '_data'] = {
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

        function getEl(id) { return document.getElementById(id); }
        function toggleBtn(id, addHidden, removeHidden) {
            const el = getEl(id);
            if (el) {
                if (addHidden) el.classList.add('hidden');
                if (removeHidden) el.classList.remove('hidden');
            }
        }

        window.startDrawing = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;
            if (mapData.drawing || mapData.editMode) return;

            mapData.drawing = true;
            mapData.currentPoints = [];
            mapData.selectedPolygon = null;

            updateStatus(mapId, 'drawing', 'Режим рисования');
            toggleBtn(mapId + '-finish-btn', false, true);
            toggleBtn(mapId + '-cancel-btn', false, true);
            toggleBtn(mapId + '-start-btn', true, false);
            toggleBtn(mapId + '-edit-btn', true, false);

            if (mapData.map) mapData.map.cursor.push('crosshair');
        };

        window.finishDrawing = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (!mapData.drawing || mapData.currentPoints.length < 3) {
                showNotification(mapId, 'Для создания полигона нужно минимум 3 точки', 'warning');
                return;
            }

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
            cancelDrawing(mapId);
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
            toggleBtn(mapId + '-finish-btn', true, false);
            toggleBtn(mapId + '-cancel-btn', true, false);
            toggleBtn(mapId + '-start-btn', false, true);
            toggleBtn(mapId + '-edit-btn', false, true);

            if (mapData.map) mapData.map.cursor.pop();
        };

        window.toggleEditMode = function(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;
            if (mapData.drawing) return;

            mapData.editMode = !mapData.editMode;
            const btn = getEl(mapId + '-edit-btn');
            if (!btn) return;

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

            if (!mapData.editMode) toggleEditMode(mapId);

            mapData.editingPolygon = index;
            const polygon = mapData.polygons[index];

            selectPolygon(mapId, index);
            mapData.currentColor = polygon.style.fillColor;
            mapData.currentOpacity = polygon.style.fillOpacity;
            mapData.currentStrokeColor = polygon.style.strokeColor;
            mapData.currentStrokeWidth = polygon.style.strokeWidth;

            updateSettingsUI(mapId, polygon.style);
            focusOnPolygon(mapId, index);
            showNotification(mapId, `Редактирование полигона #${index + 1}`, 'info');
        };

        window.deletePolygon = function(mapId, index) {
            if (!confirm('Удалить этот полигон?')) return;

            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            if (mapData.polygonObjects[index] && mapData.map) {
                mapData.map.geoObjects.remove(mapData.polygonObjects[index]);
            }

            mapData.polygons.splice(index, 1);
            mapData.polygonObjects.splice(index, 1);

            updatePolygonsList(mapId);
            savePolygons(mapId);
            updateStatus(mapId, 'idle', 'Полигон удален');
            showNotification(mapId, 'Полигон удален', 'success');
        };

        window.duplicatePolygon = function(mapId, index) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            const polygon = JSON.parse(JSON.stringify(mapData.polygons[index]));
            polygon.coordinates[0] = polygon.coordinates[0].map(coord => [
                coord[0] + 0.001,
                coord[1] + 0.001
            ]);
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

            mapData.polygonObjects.forEach(obj => {
                if (mapData.map) mapData.map.geoObjects.remove(obj);
            });

            mapData.polygons = [];
            mapData.polygonObjects = [];
            mapData.vertexObjects = [];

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
            selectPolygon(mapId, index);
        };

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

                    if (data.settings) {
                        if (data.settings.defaultColor) setPolygonColor(mapId, data.settings.defaultColor);
                        if (data.settings.defaultOpacity) setPolygonOpacity(mapId, data.settings.defaultOpacity);
                        if (data.settings.defaultStrokeColor) setStrokeColor(mapId, data.settings.defaultStrokeColor);
                        if (data.settings.defaultStrokeWidth) setStrokeWidth(mapId, data.settings.defaultStrokeWidth);
                    }

                    polygons.forEach(polygon => addPolygonToMap(mapId, polygon));
                    savePolygons(mapId);
                    showNotification(mapId, `Импортировано ${polygons.length} полигонов`, 'success');
                    fileInput.value = '';
                } catch (error) {
                    showNotification(mapId, 'Ошибка при чтении файла: ' + error.message, 'error');
                }
            };
            reader.readAsText(file);
        };

        window.setPolygonColor = function(mapId, color) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            mapData.currentColor = color;

            const colorEl = getEl(mapId + '-current-color');
            const pickerEl = getEl(mapId + '-color-picker');
            if (colorEl) colorEl.textContent = color;
            if (pickerEl) pickerEl.value = color;

            document.querySelectorAll(`#${mapId}-container .color-swatch`).forEach(swatch => {
                swatch.classList.remove('active');
            });

            const colors = @json($polygonColors);
            const colorIndex = colors.indexOf(color);
            if (colorIndex !== -1) {
                const swatch = getEl(`${mapId}-color-${colorIndex}`);
                if (swatch) swatch.classList.add('active');
            }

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
            const el = getEl(mapId + '-opacity-value');
            if (el) el.textContent = opacity;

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
            const el = getEl(mapId + '-current-stroke-color');
            if (el) el.textContent = color;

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
            const el = getEl(mapId + '-stroke-width-value');
            if (el) el.textContent = `${width}px`;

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

            polygon.events.add('click', function() {
                const index = mapData.polygonObjects.indexOf(polygon);
                if (index !== -1) focusOnPolygon(mapId, index);
            });

            mapData.map.geoObjects.add(polygon);
            mapData.polygons.push(polygonData);
            mapData.polygonObjects.push(polygon);

            updatePolygonsList(mapId);
            updatePolygonCount(mapId);
        }

        function updatePolygonsList(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            const container = getEl(mapId + '-polygons-list');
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
                if (!mapData) return;

                const polygonsJson = JSON.stringify(mapData.polygons);
                const valueInput = getEl(mapId + '-value');

                if (valueInput) {
                    valueInput.value = polygonsJson;
                    valueInput.setAttribute('value', polygonsJson);
                    ['input', 'change', 'blur'].forEach(function(eventName) {
                        try {
                            valueInput.dispatchEvent(new Event(eventName, { bubbles: true, cancelable: true }));
                        } catch (e) {}
                    });
                }
            } catch (error) {
                console.error('Error in savePolygons:', error);
            }
        }

        function showVertices(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            hideVertices(mapId);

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

                    placemark.events.add('dragend', function(e) {
                        const newCoords = placemark.geometry.getCoordinates();
                        mapData.polygons[polyIndex].coordinates[0][vertexIndex] = newCoords;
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
                if (mapData.map) mapData.map.geoObjects.remove(vertex);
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
            const statusText = getEl(mapId + '-status-text');
            const statusIndicator = getEl(mapId + '-status-indicator');
            if (statusText) statusText.textContent = message;
            if (statusIndicator) {
                statusIndicator.className = 'status-indicator';
                statusIndicator.classList.add(`status-${status}`);
            }
        }

        function updatePolygonCount(mapId) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            const countElement = getEl(mapId + '-polygon-count');
            if (countElement) countElement.textContent = `Полигонов: ${mapData.polygons.length}`;
        }

        function selectPolygon(mapId, index) {
            const mapData = window[mapId + '_data'];
            if (!mapData) return;

            deselectAllPolygons(mapId);
            mapData.selectedPolygon = index;

            const polygonItem = getEl(`${mapId}-polygon-item-${index}`);
            if (polygonItem) polygonItem.classList.add('selected');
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
            setPolygonColor(mapId, style.fillColor);

            const opacitySlider = getEl(mapId + '-opacity-slider');
            const opacityValue = getEl(mapId + '-opacity-value');
            const strokeSlider = getEl(mapId + '-stroke-width-slider');
            const strokeValue = getEl(mapId + '-stroke-width-value');
            const strokePicker = getEl(mapId + '-stroke-color-picker');
            const strokeColorText = getEl(mapId + '-current-stroke-color');

            if (opacitySlider) opacitySlider.value = style.fillOpacity;
            if (opacityValue) opacityValue.textContent = style.fillOpacity;
            if (strokeSlider) strokeSlider.value = style.strokeWidth;
            if (strokeValue) strokeValue.textContent = `${style.strokeWidth}px`;
            if (strokePicker) strokePicker.value = style.strokeColor;
            if (strokeColorText) strokeColorText.textContent = style.strokeColor;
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
            setTimeout(() => {
                notification.classList.remove('translate-x-full');
                notification.classList.add('translate-x-0');
            }, 10);
            setTimeout(() => {
                notification.classList.add('opacity-0', 'translate-x-full');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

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
            script.src = `https://api-maps.yandex.ru/2.1/?apikey=${apiKey}&lang=ru_RU&coordorder=longlat`;
            script.async = true;

            script.onload = function() {
                if (typeof ymaps !== 'undefined') ymaps.ready(initMap);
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

            const mapElement = getEl('{{ $id }}');
            if (!mapElement) return;

            mapElement.innerHTML = '';

            const map = new ymaps.Map('{{ $id }}', {
                center: defaultCoords,
                zoom: zoom,
                controls: ['zoomControl', 'typeSelector', 'fullscreenControl', 'geolocationControl'],
                behaviors: ['drag', 'scrollZoom', 'dblClickZoom', 'multiTouch']
            });

            const searchControl = new ymaps.control.SearchControl({
                options: {
                    provider: 'yandex#search',
                    noPlacemark: true
                }
            });
            map.controls.add(searchControl);

            const mapData = window['{{ $id }}_data'];
            if (mapData) mapData.map = map;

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

                    polygonObj.events.add('click', function() {
                        focusOnPolygon('{{ $id }}', index);
                    });

                    map.geoObjects.add(polygonObj);

                    if (mapData) {
                        if (!mapData.polygonObjects) mapData.polygonObjects = [];
                        mapData.polygonObjects.push(polygonObj);
                    }
                });

                updatePolygonsList('{{ $id }}');
                updatePolygonCount('{{ $id }}');
            }

            map.events.add('click', function(e) {
                const mapData = window['{{ $id }}_data'];
                if (!mapData || !mapData.drawing) return;

                const coords = e.get('coords');
                mapData.currentPoints.push(coords);

                if (mapData.currentPoints.length === 1) {
                    mapData.currentPolyline = new ymaps.Polyline([coords, coords], {}, {
                        strokeColor: mapData.currentStrokeColor,
                        strokeWidth: mapData.currentStrokeWidth,
                        strokeOpacity: 0.8,
                        strokeStyle: 'dash'
                    });
                    map.geoObjects.add(mapData.currentPolyline);
                } else {
                    const coordinates = mapData.currentPolyline.geometry.getCoordinates();
                    coordinates.push(coords);
                    mapData.currentPolyline.geometry.setCoordinates(coordinates);
                }

                if (mapData.currentPoints.length >= 3) {
                    const firstPoint = mapData.currentPoints[0];
                    const lastPoint = mapData.currentPoints[mapData.currentPoints.length - 1];

                    const tempLine = new ymaps.Polyline([lastPoint, firstPoint], {}, {
                        strokeColor: mapData.currentStrokeColor,
                        strokeWidth: mapData.currentStrokeWidth,
                        strokeOpacity: 0.5,
                        strokeStyle: 'dot'
                    });

                    map.geoObjects.add(tempLine);
                    setTimeout(() => map.geoObjects.remove(tempLine), 1000);

                    const distance = Math.sqrt(
                        Math.pow(lastPoint[0] - firstPoint[0], 2) +
                        Math.pow(lastPoint[1] - firstPoint[1], 2)
                    );

                    const threshold = 0.0005;
                    if (distance < threshold && mapData.currentPoints.length > 3) {
                        if (confirm('Завершить полигон? Нажмите OK или кликните еще раз.')) {
                            finishDrawing('{{ $id }}');
                        }
                    }
                }
            });

            map.events.add('actionend', function() {
                const mapData = window['{{ $id }}_data'];
                if (mapData && mapData.drawing && mapData.currentPoints.length === 0) {
                    showNotification('{{ $id }}', 'Кликайте на карту для добавления точек полигона', 'info');
                }
            });
        }
    });
</script>
