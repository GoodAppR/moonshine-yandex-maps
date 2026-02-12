@props(['id', 'mapHeight', 'mapWidth', 'hint'])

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
