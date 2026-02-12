<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Services;

use Illuminate\Http\Request;
use MoonShine\UI\Fields\Field;

/**
 * Builds location data structure from request.
 * File handling for placemark icons stays in YandexMap field (getFileFromPreparedField).
 */
final class YandexMapSaveService
{
    public function __construct(
        private readonly YandexMapDataService $dataService
    ) {}

    /**
     * @param  array<string, string>  $resolvedPlacemarkOptions  Options already resolved by Field (including file uploads)
     */
    public function buildLocationFromRequest(
        Request $request,
        string $latitudeField,
        string $longitudeField,
        array $customBalloonFields,
        array $balloonContentFields,
        array $resolvedPlacemarkOptions,
        array $placemarkProperties
    ): ?array {
        $latValue = $request->input($latitudeField)
            ?? $request->input('latitude')
            ?? $this->dataService->findInRequest($request->all(), $latitudeField);
        $lngValue = $request->input($longitudeField)
            ?? $request->input('longitude')
            ?? $this->dataService->findInRequest($request->all(), $longitudeField);

        if (! $latValue || ! $lngValue) {
            return null;
        }

        $lat = (float) $latValue;
        $lng = (float) $lngValue;
        $locationData = [
            'lat' => $lat,
            'lng' => $lng,
            'coordinates' => [$lat, $lng],
        ];

        $balloonData = $this->extractBalloonData($request, $customBalloonFields, $balloonContentFields);
        if (! empty($balloonData)) {
            $locationData['balloon_data'] = $balloonData;
        }

        if (! empty($resolvedPlacemarkOptions)) {
            $locationData['placemark_options'] = $resolvedPlacemarkOptions;
        }

        $placemarkProps = $this->extractPlacemarkProperties($request, $placemarkProperties);
        if (! empty($placemarkProps)) {
            $locationData['placemark_properties'] = $placemarkProps;
        }

        return $locationData;
    }

    private function extractBalloonData(Request $request, array $customBalloonFields, array $balloonContentFields): array
    {
        $balloonData = [];
        foreach ($customBalloonFields as $field) {
            if ($field instanceof Field) {
                $val = $request->input('balloon_' . $field->getColumn());
                if ($val !== null) {
                    $balloonData[$field->getColumn()] = $val;
                }
            }
        }
        foreach ($balloonContentFields as $key => $field) {
            if ($field instanceof Field) {
                $val = $request->input($field->getColumn());
                if ($val !== null) {
                    $balloonData[$key] = $val;
                }
            }
        }

        return $balloonData;
    }

    private function extractPlacemarkProperties(Request $request, array $placemarkProperties): array
    {
        $props = [];
        foreach ($placemarkProperties as $key => $property) {
            if ($property instanceof Field) {
                $val = $request->input('property_' . $property->getColumn());
                if ($val !== null) {
                    $props[$key] = $val;
                }
            }
        }

        return $props;
    }
}
