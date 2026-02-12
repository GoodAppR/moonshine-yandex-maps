@props([
    'id',
    'customFields',
    'balloonFields',
    'optionFields',
    'propertyFields',
    'hasCoordinates',
    'currentLat',
    'currentLng',
])

@php
    $getTargetForField = function ($fieldName) {
        return match ($fieldName) {
            'name', 'title' => 'balloonContentHeader',
            'description', 'map_description' => 'balloonContentBody',
            'address' => 'balloonContentFooter',
            'phone' => 'balloonPhone',
            default => 'customData',
        };
    };
@endphp

@if(count($customFields) + count($balloonFields) + count($optionFields) + count($propertyFields) > 0)
    <details class="yandex-map-settings rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm group" style="background-color: var(--color-base); border-color: var(--color-base-stroke);">
        <summary class="flex items-center justify-between cursor-pointer list-none p-4 transition-colors rounded-xl select-none hover:opacity-90" style="color: var(--color-base-text);">
            <h3 class="text-sm font-semibold flex items-center gap-2" style="color: var(--color-base-text);">
                <svg class="w-4 h-4 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                </svg>
                Настройки метки и балуна
            </h3>
            <svg class="w-5 h-5 text-gray-400 transition-transform group-open:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </summary>
        <div class="px-4 pb-4 pt-0 border-t" style="border-color: var(--color-base-stroke);">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4">
                @foreach($customFields as $field)
                    @php $fn = $field->getColumn(); $on = str_replace('balloon_', '', $fn); $target = $getTargetForField($on); @endphp
                    <div class="field-container" data-field="{{ $fn }}" data-original-name="{{ $on }}" data-target="{{ $target }}">
                        {!! $field->render() !!}
                    </div>
                @endforeach
                @foreach($balloonFields as $field)
                    @php $fn = $field->getColumn(); $target = $getTargetForField($fn); @endphp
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
                <div class="mt-4 pt-4 border-t flex gap-4" style="border-color: var(--color-base-stroke);">
                    <div><span class="text-xs text-gray-500 dark:text-gray-400">Широта:</span> <span id="{{ $id }}-lat-display" class="font-mono text-sm text-gray-800 dark:text-gray-200">{{ $currentLat ? number_format($currentLat, 6) : '—' }}</span></div>
                    <div><span class="text-xs text-gray-500 dark:text-gray-400">Долгота:</span> <span id="{{ $id }}-lng-display" class="font-mono text-sm text-gray-800 dark:text-gray-200">{{ $currentLng ? number_format($currentLng, 6) : '—' }}</span></div>
                </div>
            @endif
        </div>
    </details>
@endif
