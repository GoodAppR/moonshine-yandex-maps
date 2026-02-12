<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Services;

use Illuminate\Database\Eloquent\Model;

final class YandexMapPolygonDataService
{
    public function getPolygonsFromValue(mixed $value, string $column): array
    {
        if (! $value) {
            return [];
        }

        if ($value instanceof Model) {
            $polygons = $value->{$column} ?? null;
        } elseif (is_array($value)) {
            $polygons = isset($value[$column]) ? $value[$column] : $value;
        } elseif (is_string($value)) {
            $polygons = $value;
        } else {
            return [];
        }

        if (! $polygons) {
            return [];
        }

        if (is_string($polygons)) {
            $polygons = json_decode($polygons, true);
        }

        if (isset($polygons['coordinates'])) {
            return [$polygons];
        }

        return is_array($polygons) ? $polygons : [];
    }

    public function reassembleChunks(array $data): ?string
    {
        $chunks = [];
        foreach ($data as $key => $value) {
            if (preg_match('/^coordinates_chunk_(\d+)$/', (string) $key, $m) && is_string($value)) {
                $chunks[(int) $m[1]] = $value;
            }
        }
        if ($chunks === []) {
            return null;
        }
        ksort($chunks);

        return implode('', $chunks);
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
}
