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
    <input type="hidden"
           name="{{ $fieldName }}"
           id="{{ $id }}-value"
           value="{{ $hasPolygons ? json_encode($polygons) : '' }}"
           data-moonshine-field="yandex-map-polygon"
           x-on:change="onChangeField($event)">

    @include('moonshine-yandex-maps::fields.yandex-map-polygon.control-panel', [
        'id' => $id,
        'editable' => $editable,
        'polygonCount' => $polygonCount,
        'allowEditExisting' => $allowEditExisting,
        'allowImportExport' => $allowImportExport,
        'polygonColors' => $polygonColors,
        'defaultPolygonColor' => $defaultPolygonColor,
        'defaultStrokeColor' => $defaultStrokeColor,
        'defaultPolygonOpacity' => $defaultPolygonOpacity,
        'defaultStrokeWidth' => $defaultStrokeWidth,
        'polygonDataTemplates' => $polygonDataTemplates,
    ])

    @include('moonshine-yandex-maps::fields.yandex-map-polygon.polygons-list', [
        'id' => $id,
        'polygons' => $polygons,
        'defaultPolygonColor' => $defaultPolygonColor,
        'defaultStrokeColor' => $defaultStrokeColor,
        'allowEditExisting' => $allowEditExisting,
    ])

    @include('moonshine-yandex-maps::fields.yandex-map-polygon.map-canvas', [
        'id' => $id,
        'mapHeight' => $mapHeight,
        'mapWidth' => $mapWidth,
        'hint' => $hint,
    ])

    <div id="{{ $id }}-error" class="p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl text-red-700 dark:text-red-300 hidden"></div>
</div>

@include('moonshine-yandex-maps::fields.yandex-map-polygon.script', [
    'id' => $id,
    'polygons' => $polygons,
    'defaultPolygonColor' => $defaultPolygonColor,
    'defaultPolygonOpacity' => $defaultPolygonOpacity,
    'defaultStrokeColor' => $defaultStrokeColor,
    'defaultStrokeWidth' => $defaultStrokeWidth,
    'allowEditExisting' => $allowEditExisting,
    'apiKey' => $apiKey,
    'coordinates' => $coordinates,
    'zoom' => $zoom,
    'polygonColors' => $polygonColors,
])
