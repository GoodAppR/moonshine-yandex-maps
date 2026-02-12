@props(['id', 'mapHeight', 'editable', 'hasCoordinates', 'hint'])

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
                <p class="text-sm text-gray-500 dark:text-gray-400">Загрузка карты...</p>
            </div>
        </div>
    </div>
    @if($hint)
        <div class="px-4 py-2 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-200 dark:border-gray-700">
            <p class="text-xs text-gray-500 dark:text-gray-400 text-center">{{ $hint }}</p>
        </div>
    @endif
</div>
