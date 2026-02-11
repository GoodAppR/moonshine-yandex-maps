<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Fields;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;
use MoonShine\UI\Fields\Field;

/**
 * Yandex Map field for drawable polygons (delivery zones, districts, etc).
 * Supports GeoJSON, multiple polygons, import/export.
 */
class YandexMapPolygon extends Field
{
    protected string $view = 'moonshine-yandex-maps::fields.yandex-map-polygon';

    protected string $indexView = 'moonshine-yandex-maps::fields.yandex-map-polygon-index';

    protected array $coordinates = [55.751574, 37.573856];

    protected int $zoom = 10;

    protected string $mapHeight = '500px';

    protected string $mapWidth = '100%';

    protected bool $editable = true;

    protected bool $showMiniMapOnIndex = false;

    protected string $miniMapHeight = '150px';

    protected string $miniMapWidth = '250px';

    protected bool $allowMultiplePolygons = true;

    protected bool $allowEditExisting = true;

    protected bool $allowImportExport = true;

    protected string $defaultPolygonColor = '#3B82F6';

    protected float $defaultPolygonOpacity = 0.3;

    protected string $defaultStrokeColor = '#1D4ED8';

    protected float $defaultStrokeWidth = 2;

    protected array $polygonColors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'];

    protected array $polygonDataTemplates = [];

    public function __construct(string $label, ?string $column = null)
    {
        parent::__construct($label, $column);
        parent::hint('Рисуйте и редактируйте полигоны на карте. Для начала рисования нажмите "Начать рисование".');
        $this->onApply(fn (mixed $item): mixed => $this->save($item instanceof Model ? $item : $item->getOriginal()));
    }

    public function coordinates(array $coordinates): static
    {
        $this->coordinates = $coordinates;
        return $this;
    }

    public function zoom(int $zoom): static
    {
        $this->zoom = $zoom;
        return $this;
    }

    public function mapHeight(string $height): static
    {
        $this->mapHeight = $height;
        return $this;
    }

    public function mapWidth(string $width): static
    {
        $this->mapWidth = $width;
        return $this;
    }

    public function editable(bool $editable = true): static
    {
        $this->editable = $editable;
        return $this;
    }

    public function showMiniMapOnIndex(bool $show = true): static
    {
        $this->showMiniMapOnIndex = $show;
        return $this;
    }

    public function miniMapHeight(string $height): static
    {
        $this->miniMapHeight = $height;
        return $this;
    }

    public function miniMapWidth(string $width): static
    {
        $this->miniMapWidth = $width;
        return $this;
    }

    public function allowMultiplePolygons(bool $allow = true): static
    {
        $this->allowMultiplePolygons = $allow;
        return $this;
    }

    public function allowEditExisting(bool $allow = true): static
    {
        $this->allowEditExisting = $allow;
        return $this;
    }

    public function allowImportExport(bool $allow = true): static
    {
        $this->allowImportExport = $allow;
        return $this;
    }

    public function defaultPolygonColor(string $color): static
    {
        $this->defaultPolygonColor = $color;
        return $this;
    }

    public function defaultPolygonOpacity(float $opacity): static
    {
        $this->defaultPolygonOpacity = $opacity;
        return $this;
    }

    public function defaultStrokeColor(string $color): static
    {
        $this->defaultStrokeColor = $color;
        return $this;
    }

    public function defaultStrokeWidth(float $width): static
    {
        $this->defaultStrokeWidth = $width;
        return $this;
    }

    public function polygonColors(array $colors): static
    {
        $this->polygonColors = $colors;
        return $this;
    }

    public function polygonDataTemplates(array $templates): static
    {
        $this->polygonDataTemplates = $templates;
        return $this;
    }

    public function save(Model $item): Model
    {
        $request = request();
        $column = $this->getColumn();
        $all = $request->all();
        $rawValue = $request->input($column) ?? $this->findInRequest($all, $column) ?? $this->reassembleChunks($all);

        if ($rawValue === null || $rawValue === '' || $rawValue === 'null') {
            $item->{$column} = null;
            return $item;
        }

        if (is_array($rawValue)) {
            $item->{$column} = $rawValue;
            return $item;
        }

        if (is_string($rawValue)) {
            $decoded = json_decode($rawValue, true);
            $item->{$column} = (json_last_error() === JSON_ERROR_NONE) ? $decoded : null;
        } else {
            $item->{$column} = null;
        }

        return $item;
    }

    protected function resolvePreview(): Renderable|string
    {
        $value = $this->getValue();
        $polygons = $this->getPolygonsFromValue($value);
        $address = '';
        $itemId = null;

        if (is_array($value)) {
            if (isset($value[$this->getColumn()])) {
                $polygons = $this->getPolygonsFromValue($value[$this->getColumn()]);
            }
            $address = $value['address'] ?? '';
            $itemId = $value['id'] ?? null;
        } elseif ($value instanceof Model) {
            $address = $value->address ?? '';
            $itemId = $value->id;
        }

        if ($this->showMiniMapOnIndex) {
            return view($this->indexView, [
                'polygons' => $polygons,
                'address' => $address,
                'label' => $this->getLabel(),
                'editable' => $this->editable,
                'showMiniMap' => $this->showMiniMapOnIndex,
                'miniMapHeight' => $this->miniMapHeight,
                'miniMapWidth' => $this->miniMapWidth,
                'itemId' => $itemId,
                'coordinates' => $this->coordinates,
                'zoom' => $this->zoom,
                'apiKey' => $this->getApiKey(),
                'allowMultiplePolygons' => $this->allowMultiplePolygons,
                'polygonColors' => $this->polygonColors,
            ])->render();
        }

        if (empty($polygons)) {
            return '<span class="text-gray-400 text-sm">Не указано</span>';
        }

        $polygonCount = count($polygons);
        $totalPoints = 0;
        foreach ($polygons as $polygon) {
            $totalPoints += count($polygon['coordinates'][0] ?? []);
        }

        return view($this->indexView, [
            'polygons' => $polygons,
            'polygonColors' => $this->polygonColors,
        ])->render();
    }

    protected function viewData(): array
    {
        $value = $this->getValue();
        $polygons = $this->getPolygonsFromValue($value);

        return [
            ...parent::viewData(),
            'column' => $this->getColumn(),
            'fieldName' => $this->getNameAttribute(),
            'coordinates' => $this->coordinates,
            'zoom' => $this->zoom,
            'mapHeight' => $this->mapHeight,
            'mapWidth' => $this->mapWidth,
            'editable' => $this->editable,
            'apiKey' => $this->getApiKey(),
            'polygons' => $polygons,
            'hint' => $this->getHint(),
            'allowMultiplePolygons' => $this->allowMultiplePolygons,
            'allowEditExisting' => $this->allowEditExisting,
            'allowImportExport' => $this->allowImportExport,
            'defaultPolygonColor' => $this->defaultPolygonColor,
            'defaultPolygonOpacity' => $this->defaultPolygonOpacity,
            'defaultStrokeColor' => $this->defaultStrokeColor,
            'defaultStrokeWidth' => $this->defaultStrokeWidth,
            'polygonColors' => $this->polygonColors,
            'polygonDataTemplates' => $this->polygonDataTemplates,
        ];
    }

    protected function getApiKey(): string
    {
        return config('moonshine_yandex_maps.api_key', config('services.yandex.maps_api_key', ''));
    }

    private function getPolygonsFromValue(mixed $value): array
    {
        if (! $value) {
            return [];
        }

        if ($value instanceof Model) {
            $polygons = $value->{$this->getColumn()} ?? null;
        } elseif (is_array($value) || is_string($value)) {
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

    private function reassembleChunks(array $data): ?string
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

    private function findInRequest(array $data, string $key): mixed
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
