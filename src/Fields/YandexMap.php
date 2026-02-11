<?php

declare(strict_types=1);

namespace MoonShine\YandexMaps\Fields;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use MoonShine\UI\Fields\Field;
use MoonShine\UI\Fields\File;

/**
 * Yandex Map field for point coordinates and placemarks.
 * Supports custom balloon content, placemark options, and address copy on index.
 */
class YandexMap extends Field
{
    protected string $view = 'moonshine-yandex-maps::fields.yandex-map';

    protected string $indexView = 'moonshine-yandex-maps::fields.yandex-map-index';

    protected array $coordinates = [55.751574, 37.573856];

    protected int $zoom = 10;

    protected string $mapHeight = '400px';

    protected string $mapWidth = '100%';

    protected bool $editable = true;

    protected string $latitudeField = 'lat';

    protected string $longitudeField = 'lng';

    protected bool $showCoordinates = true;

    protected bool $showMiniMapOnIndex = false;

    protected string $miniMapHeight = '150px';

    protected string $miniMapWidth = '250px';

    protected array $balloonContentFields = [];

    protected array $placemarkProperties = [];

    protected array $placemarkOptions = [];

    protected array $customBalloonFields = [];

    protected array $indexDisplayFields = ['address'];

    protected bool $indexShowAddressCopy = true;

    public function __construct(string $label, ?string $column = null)
    {
        parent::__construct($label, $column);
        parent::hint('Кликните на карте для установки метки местоположения');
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

    public function latitudeField(string $field): static
    {
        $this->latitudeField = $field;
        return $this;
    }

    public function longitudeField(string $field): static
    {
        $this->longitudeField = $field;
        return $this;
    }

    public function showCoordinates(bool $show = true): static
    {
        $this->showCoordinates = $show;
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

    public function balloonContent(array $contentFields): static
    {
        $this->balloonContentFields = $contentFields;
        return $this;
    }

    public function placemarkProperties(array $properties): static
    {
        $this->placemarkProperties = $properties;
        return $this;
    }

    public function placemarkOptions(array $options): static
    {
        $this->placemarkOptions = $options;
        return $this;
    }

    public function customBalloonFields(array $fields): static
    {
        $this->customBalloonFields = $fields;
        return $this;
    }

    public function indexDisplayFields(array $fields): static
    {
        $this->indexDisplayFields = $fields;
        return $this;
    }

    public function indexShowAddressCopy(bool $show = true): static
    {
        $this->indexShowAddressCopy = $show;
        return $this;
    }

    public function getFormData(): array
    {
        $data = [];
        $value = $this->getValue();
        $item = $value instanceof Model ? $value : ($this->getData()?->getOriginal());
        $locationData = $this->getLocationData($value);
        $balloonData = $this->getBalloonDataFromStorage($locationData, $item);
        $coordinates = $this->getCoordinatesFromData($locationData);

        $data['lat'] = $coordinates[0] ?? null;
        $data['lng'] = $coordinates[1] ?? null;

        foreach ($this->customBalloonFields as $field) {
            if ($field instanceof Field) {
                $data[$field->getColumn()] = $balloonData[$field->getColumn()] ?? null;
            }
        }
        foreach ($this->balloonContentFields as $key => $field) {
            if ($field instanceof Field) {
                $data[$field->getColumn()] = $balloonData[$key] ?? null;
            }
        }
        if (isset($locationData['placemark_options'])) {
            foreach ($locationData['placemark_options'] as $key => $val) {
                $data[$key] = $val;
            }
        }

        return $data;
    }

    public function getPreviewData(): array
    {
        $value = $this->getValue();
        $item = $value instanceof Model ? $value : ($this->getData()?->getOriginal());
        $locationData = $this->getLocationData($value);
        $balloonData = $this->getBalloonDataFromStorage($locationData, $item);
        $coordinates = $this->getCoordinatesFromData($locationData);

        $placemarkOpts = $locationData['placemark_options'] ?? [];
        foreach ($this->placemarkOptions as $key => $val) {
            if (is_string($val) && ! isset($placemarkOpts[$key])) {
                $placemarkOpts[$key] = $val;
            }
        }
        $placemarkProps = $locationData['placemark_properties'] ?? [];
        foreach ($this->placemarkProperties as $key => $val) {
            if (is_string($val) && ! isset($placemarkProps[$key])) {
                $placemarkProps[$key] = $val;
            }
        }

        return [
            'lat' => $coordinates[0] ?? null,
            'lng' => $coordinates[1] ?? null,
            'hasCoordinates' => ! is_null($coordinates[0] ?? null) && ! is_null($coordinates[1] ?? null),
            'balloonData' => $balloonData,
            'placemarkOptions' => $placemarkOpts,
            'placemarkProperties' => $placemarkProps,
        ];
    }

    public function getPreparedFields(): array
    {
        $fields = [];
        $formData = $this->getFormData();

        foreach ($this->customBalloonFields as $field) {
            if ($field instanceof Field) {
                $clonedField = clone $field;
                if (isset($formData[$field->getColumn()])) {
                    $clonedField->setValue($formData[$field->getColumn()]);
                }
                $clonedField->setColumn('balloon_' . $field->getColumn());
                $fields[] = $clonedField;
            }
        }
        foreach ($this->balloonContentFields as $key => $field) {
            if ($field instanceof Field) {
                $clonedField = clone $field;
                if (isset($formData[$field->getColumn()])) {
                    $clonedField->setValue($formData[$field->getColumn()]);
                }
                $fields[] = $clonedField;
            }
        }
        foreach ($this->placemarkOptions as $key => $option) {
            if ($option instanceof Field) {
                $clonedField = clone $option;
                if (isset($formData[$key])) {
                    $clonedField->setValue($formData[$key]);
                }
                $clonedField->setColumn('placemark_' . $option->getColumn());
                if ($this->getData()) {
                    $clonedField->setData($this->getData());
                }
                if ($this->getRequestKeyPrefix()) {
                    $clonedField->setRequestKeyPrefix($this->getRequestKeyPrefix());
                }
                $fields[] = $clonedField;
            }
        }
        foreach ($this->placemarkProperties as $key => $property) {
            if ($property instanceof Field) {
                $clonedField = clone $property;
                if (isset($formData[$key])) {
                    $clonedField->setValue($formData[$key]);
                }
                $clonedField->setColumn('property_' . $property->getColumn());
                $fields[] = $clonedField;
            }
        }

        return $fields;
    }

    public function save(Model $item): Model
    {
        $request = request();
        $column = $this->getColumn();
        $latValue = $request->input($this->latitudeField) ?? $request->input('latitude') ?? $this->findInRequest($request->all(), $this->latitudeField);
        $lngValue = $request->input($this->longitudeField) ?? $request->input('longitude') ?? $this->findInRequest($request->all(), $this->longitudeField);
        $existingLocation = $this->getLocationData($item);

        if (! $latValue || ! $lngValue) {
            $item->{$column} = null;
            if ($item->getConnection()->getSchemaBuilder()->hasColumn($item->getTable(), 'latitude')) {
                $item->latitude = null;
            }
            if ($item->getConnection()->getSchemaBuilder()->hasColumn($item->getTable(), 'longitude')) {
                $item->longitude = null;
            }
            return $item;
        }

        $lat = (float) $latValue;
        $lng = (float) $lngValue;
        $locationData = [
            'lat' => $lat,
            'lng' => $lng,
            'coordinates' => [$lat, $lng],
        ];

        if ($item->getConnection()->getSchemaBuilder()->hasColumn($item->getTable(), 'latitude')) {
            $item->latitude = $lat;
        }
        if ($item->getConnection()->getSchemaBuilder()->hasColumn($item->getTable(), 'longitude')) {
            $item->longitude = $lng;
        }

        $balloonData = [];
        foreach ($this->customBalloonFields as $field) {
            if ($field instanceof Field) {
                $val = $request->input('balloon_' . $field->getColumn());
                if ($val !== null) {
                    $balloonData[$field->getColumn()] = $val;
                }
            }
        }
        foreach ($this->balloonContentFields as $key => $field) {
            if ($field instanceof Field) {
                $val = $request->input($field->getColumn());
                if ($val !== null) {
                    $balloonData[$key] = $val;
                }
            }
        }
        if (! empty($balloonData)) {
            $locationData['balloon_data'] = $balloonData;
        }

        $placemarkOptions = [];
        $allRequest = $request->all();
        foreach ($this->placemarkOptions as $key => $option) {
            if ($option instanceof Field) {
                $inputName = 'placemark_' . $option->getColumn();
                $value = null;
                if ($option instanceof File) {
                    $file = $this->getFileFromPreparedField($option, $inputName, $option->getColumn())
                        ?? $this->findFileInRequest($request, $inputName, $option->getColumn());
                    if ($file instanceof UploadedFile) {
                        try {
                            $value = $this->storePlacemarkFile($option, $file);
                        } catch (\Throwable) {
                            $value = null;
                        }
                    }
                    if (empty($value)) {
                        $value = $request->input($inputName) ?? $this->findInRequest($allRequest, $inputName);
                        if (empty($value) && isset($existingLocation['placemark_options'][$key])) {
                            $value = $existingLocation['placemark_options'][$key];
                        }
                    }
                } else {
                    $value = $request->input($inputName) ?? $this->findInRequest($allRequest, $inputName);
                }
                if ($value !== null) {
                    $placemarkOptions[$key] = is_array($value) ? ($value[0] ?? $value['0'] ?? reset($value)) : $value;
                }
            } elseif (! is_object($option)) {
                $placemarkOptions[$key] = $option;
            }
        }
        if (! empty($placemarkOptions)) {
            $locationData['placemark_options'] = $placemarkOptions;
        }

        $placemarkProperties = [];
        foreach ($this->placemarkProperties as $key => $property) {
            if ($property instanceof Field) {
                $val = $request->input('property_' . $property->getColumn());
                if ($val !== null) {
                    $placemarkProperties[$key] = $val;
                }
            }
        }
        if (! empty($placemarkProperties)) {
            $locationData['placemark_properties'] = $placemarkProperties;
        }

        $item->{$column} = $locationData;

        return $item;
    }

    protected function resolvePreview(): Renderable|string
    {
        $previewData = $this->getPreviewData();
        $value = $this->getValue();
        $itemId = $value instanceof Model ? $value->id : ($value['id'] ?? null);

        if ($this->showMiniMapOnIndex && $previewData['hasCoordinates']) {
            return view($this->indexView, [
                'lat' => $previewData['lat'],
                'lng' => $previewData['lng'],
                'balloonData' => $previewData['balloonData'],
                'label' => $this->getLabel(),
                'editable' => false,
                'showMiniMap' => true,
                'miniMapHeight' => $this->miniMapHeight,
                'miniMapWidth' => $this->miniMapWidth,
                'itemId' => $itemId,
                'coordinates' => $this->coordinates,
                'zoom' => $this->zoom,
                'apiKey' => $this->getApiKey(),
                'placemarkOptions' => $this->resolvePlacemarkOptionsForMap($previewData['placemarkOptions']),
                'placemarkProperties' => $previewData['placemarkProperties'],
                'indexDisplayFields' => $this->indexDisplayFields,
                'indexShowAddressCopy' => $this->indexShowAddressCopy,
                'showCoordinates' => $this->showCoordinates,
            ])->render();
        }

        if (! $previewData['hasCoordinates']) {
            if (! empty($this->indexDisplayFields) && $this->hasAnyDisplayData($previewData['balloonData'])) {
                return view($this->indexView, [
                    'lat' => null,
                    'lng' => null,
                    'balloonData' => $previewData['balloonData'],
                    'indexDisplayFields' => $this->indexDisplayFields,
                    'indexShowAddressCopy' => $this->indexShowAddressCopy,
                    'showMiniMap' => false,
                    'itemId' => $itemId,
                ])->render();
            }
            return '<span class="text-gray-400 text-sm">Не указано</span>';
        }

        return view($this->indexView, [
            'lat' => $previewData['lat'],
            'lng' => $previewData['lng'],
            'balloonData' => $previewData['balloonData'],
            'indexDisplayFields' => $this->indexDisplayFields,
            'indexShowAddressCopy' => $this->indexShowAddressCopy,
            'showMiniMap' => false,
            'itemId' => $itemId,
            'showCoordinates' => $this->showCoordinates,
        ])->render();
    }

    protected function viewData(): array
    {
        $previewData = $this->getPreviewData();
        return [
            ...parent::viewData(),
            'coordinates' => $this->coordinates,
            'zoom' => $this->zoom,
            'mapHeight' => $this->mapHeight,
            'mapWidth' => $this->mapWidth,
            'editable' => $this->editable,
            'apiKey' => $this->getApiKey(),
            'showCoordinates' => $this->showCoordinates,
            'currentLat' => $previewData['lat'],
            'currentLng' => $previewData['lng'],
            'hasCoordinates' => $previewData['hasCoordinates'],
            'hint' => $this->getHint(),
            'latitudeField' => $this->latitudeField,
            'longitudeField' => $this->longitudeField,
            'balloonData' => $previewData['balloonData'],
            'balloonContentFields' => $this->balloonContentFields,
            'customBalloonFields' => $this->customBalloonFields,
            'placemarkProperties' => $previewData['placemarkProperties'],
            'placemarkOptions' => $this->resolvePlacemarkOptionsForMap($previewData['placemarkOptions']),
            'preparedFields' => $this->getPreparedFields(),
        ];
    }

    protected function getApiKey(): string
    {
        return config('moonshine_yandex_maps.api_key', config('services.yandex.maps_api_key', ''));
    }

    private function getLocationData(mixed $value): ?array
    {
        if (! $value) {
            return null;
        }
        if ($value instanceof Model) {
            $data = $value->{$this->getColumn()};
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

    private function getCoordinatesFromData(?array $data): ?array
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

    private function getBalloonDataFromStorage(?array $data, ?Model $item = null): array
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
            foreach ($this->balloonContentFields as $key => $ref) {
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

    private function hasAnyDisplayData(array $balloonData): bool
    {
        foreach ($this->indexDisplayFields as $key) {
            $val = $balloonData[$key] ?? null;
            if (! empty($val)) {
                return true;
            }
        }
        return ! empty($balloonData['title']) || ! empty($balloonData['name']) || ! empty($balloonData['address']);
    }

    private function resolvePlacemarkOptionsForMap(array $options): array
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

    private function getFileFromPreparedField(File $option, string $inputName, string $fieldName): ?UploadedFile
    {
        foreach ($this->getPreparedFields() as $field) {
            if ($field instanceof File && $field->getColumn() === $inputName) {
                $fv = $field->getRequestValue();
                return $fv instanceof UploadedFile ? $fv : null;
            }
        }
        return null;
    }

    private function findFileInRequest($request, string $inputName, string $fieldName): ?UploadedFile
    {
        foreach ([$inputName, 'placemark_' . $fieldName, $fieldName] as $key) {
            $file = $request->file($key);
            if ($file instanceof UploadedFile) {
                return $file;
            }
        }
        foreach ($request->allFiles() as $key => $value) {
            if ($value instanceof UploadedFile && (str_contains((string) $key, 'iconImageHref') || str_contains((string) $key, $fieldName))) {
                return $value;
            }
            if (is_array($value)) {
                $found = $this->findFileRecursive($value);
                if ($found) {
                    return $found;
                }
            }
        }
        return null;
    }

    private function findFileRecursive(mixed $data): ?UploadedFile
    {
        if ($data instanceof UploadedFile) {
            return $data;
        }
        if (is_array($data)) {
            foreach ($data as $v) {
                $found = $this->findFileRecursive($v);
                if ($found) {
                    return $found;
                }
            }
        }
        return null;
    }

    private function storePlacemarkFile(File $field, UploadedFile $file): string
    {
        $extension = $file->extension();
        if (! empty($field->getAllowedExtensions()) && ! $field->isAllowedExtension($extension)) {
            throw new \InvalidArgumentException("Extension {$extension} not allowed");
        }
        $result = $file->store($field->getDir(), $field->getOptions());
        if (! $result) {
            throw new \RuntimeException('Failed to store file');
        }
        return $result;
    }
}
