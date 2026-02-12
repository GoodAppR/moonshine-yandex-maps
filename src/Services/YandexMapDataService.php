<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Services;

use Illuminate\Database\Eloquent\Model;

final class YandexMapDataService
{
    public function getLocationData(mixed $value, string $column): ?array
    {
        if (! $value) {
            return null;
        }
        if ($value instanceof Model) {
            $data = $value->{$column};
            $data = is_string($data) ? json_decode($data, true) : $data;
            if ((! $data || ! isset($data['lat'])) && isset($value->latitude, $value->longitude)) {
                $data = $data ?? [];
                $data['lat'] = (float) $value->latitude;
                $data['lng'] = (float) $value->longitude;
                $data['coordinates'] = [(float) $value->latitude, (float) $value->longitude];
            }
            return $data ?: null;
        }
        if (is_array($value)) {
            if (isset($value['location'])) {
                $data = $value['location'];
                return is_string($data) ? json_decode($data, true) : (is_array($data) ? $data : null);
            }
            return $value;
        }
        if (is_string($value)) {
            return json_decode($value, true);
        }

        return null;
    }

    public function getCoordinatesFromData(?array $data): ?array
    {
        if (! $data) {
            return null;
        }
        if (isset($data['lat'], $data['lng'])) {
            return [(float) $data['lat'], (float) $data['lng']];
        }
        if (isset($data['coordinates']) && is_array($data['coordinates']) && count($data['coordinates']) >= 2) {
            return [(float) $data['coordinates'][0], (float) $data['coordinates'][1]];
        }

        return null;
    }

    public function getBalloonDataFromStorage(?array $data, ?Model $item, array $balloonContentFields): array
    {
        $balloonData = [];
        if ($data) {
            if (isset($data['balloon_data']) && is_array($data['balloon_data'])) {
                $balloonData = array_merge($balloonData, $data['balloon_data']);
            }
            foreach ($data as $key => $value) {
                if (! in_array($key, ['lat', 'lng', 'coordinates', 'balloon_data', 'placemark_options', 'placemark_properties'], true)) {
                    $balloonData[$key] = $value;
                }
            }
        }
        if ($item instanceof Model) {
            foreach ($balloonContentFields as $key => $ref) {
                if (is_string($ref) && str_starts_with($ref, 'model.')) {
                    $field = substr($ref, 6);
                    if (! isset($balloonData[$key]) || $balloonData[$key] === '' || $balloonData[$key] === null) {
                        $balloonData[$key] = $item->{$field} ?? null;
                    }
                }
            }
        }

        return $balloonData;
    }

    public function resolvePlacemarkOptionsForMap(array $options): array
    {
        $href = $options['iconImageHref'] ?? null;
        if (! empty($href)) {
            $href = is_array($href) ? ($href[0] ?? $href['0'] ?? reset($href)) : $href;
        }
        if (! empty($href)) {
            if (! str_starts_with($href, 'http') && ! str_starts_with($href, '//') && ! str_starts_with($href, '/')) {
                $href = \Illuminate\Support\Facades\Storage::url(ltrim($href, '/'));
            }
            $options['iconImageHref'] = $href;
            $options['iconLayout'] = $options['iconLayout'] ?? 'default#image';
            $options['iconImageSize'] = $options['iconImageSize'] ?? [40, 40];
            $options['iconImageOffset'] = $options['iconImageOffset'] ?? [-20, -40];
            unset($options['preset'], $options['iconColor']);
        }

        return $options;
    }

    public function findInRequest(array $data, string $key): mixed
    {
        if (array_key_exists($key, $data)) {
            return $data[$key];
        }
        foreach ($data as $value) {
            if (is_array($value)) {
                $found = $this->findInRequest($value, $key);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    public function hasAnyDisplayData(array $balloonData, array $indexDisplayFields): bool
    {
        foreach ($indexDisplayFields as $key) {
            $val = $balloonData[$key] ?? null;
            if (! empty($val)) {
                return true;
            }
        }

        return ! empty($balloonData['title']) || ! empty($balloonData['name']) || ! empty($balloonData['address']);
    }
}
