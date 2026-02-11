@props([
    'polygons' => [],
    'address' => '',
    'label' => 'Полигоны',
    'showMiniMap' => false,
    'miniMapHeight' => '150px',
    'miniMapWidth' => '250px',
    'itemId' => null,
    'coordinates' => [55.751574, 37.573856],
    'zoom' => 10,
    'apiKey' => '',
    'allowMultiplePolygons' => true,
    'polygonColors' => ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
])

@php
    $hasPolygons = !empty($polygons);
    $polygonCount = $hasPolygons ? count($polygons) : 0;
@endphp

<div class="yandex-map-polygon-index" x-data="{ expanded: false }">
    @if($hasPolygons)
        <div class="text-sm">
            {{-- Заголовок-триггер --}}
            <button type="button"
                    @click="expanded = !expanded"
                    class="inline-flex items-center gap-2 text-left w-full hover:bg-gray-50 dark:hover:bg-gray-800/50 rounded-lg px-2 py-1.5 -mx-2 -my-1.5 transition-colors">
                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform"
                     :class="{ 'rotate-90': expanded }"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-gray-700 dark:text-gray-300 font-medium">
                    {{ $polygonCount }} {{ $polygonCount === 1 ? 'полигон' : ($polygonCount >= 2 && $polygonCount <= 4 ? 'полигона' : 'полигонов') }}
                </span>
            </button>

            {{-- Развёрнутый список --}}
            <div x-show="expanded"
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 -translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="mt-1.5 pl-6">
                <ul class="space-y-1 text-xs">
                    @foreach($polygons as $index => $polygon)
                        @php
                            $points = count($polygon['coordinates'][0] ?? []);
                            $name = $polygon['data']['name'] ?? 'Полигон #' . ($index + 1);
                            $color = $polygon['style']['fillColor'] ?? ($polygonColors[$index % count($polygonColors)] ?? '#3B82F6');
                        @endphp
                        <li class="flex items-center gap-2 text-gray-600 dark:text-gray-400">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $color }}"></span>
                            <span class="truncate" title="{{ $name }}">{{ $name }}</span>
                            <span class="shrink-0 text-gray-400 dark:text-gray-500">{{ $points }} т.</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @else
        <span class="text-gray-400 dark:text-gray-500 text-sm">Не указано</span>
    @endif
</div>
