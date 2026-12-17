<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Main Offline Phase 3 — master data (Products, Categories, Units,
 * Warehouses, Locations, Vehicles) ki offline create/update logic.
 *
 * Online controllers wali hi validation aur side-effects mirror hote hain:
 *   - Product: prices product_prices mein, SKU tenant-unique
 *   - Category rename → products.category strings bhi update
 *   - Warehouse create → sath Location; rename → location rename
 *   - Vehicle create → sath Location; rename → location rename
 *
 * Update par version check MainOfflineController karta hai; conflict
 * resolve par OfflineReviewController yahi applyUpdate() chalata hai.
 */
class MasterDataService
{
    public const ENTITIES = ['product', 'category', 'unit', 'warehouse', 'location', 'vehicle'];

    private const MODELS = [
        'product'   => Product::class,
        'category'  => Category::class,
        'unit'      => Unit::class,
        'warehouse' => Warehouse::class,
        'location'  => Location::class,
        'vehicle'   => Vehicle::class,
    ];

    private const ENTITY_LABELS = [
        'product'   => 'Product',
        'category'  => 'Category',
        'unit'      => 'Unit',
        'warehouse' => 'Warehouse',
        'location'  => 'Location',
        'vehicle'   => 'Vehicle',
    ];

    /** Entity → [permission, module] (routes wale gates mirror). */
    private const GATES = [
        'product'   => ['view products', 'inventory'],
        'category'  => ['view products', 'inventory'],
        'unit'      => ['view products', 'inventory'],
        'warehouse' => ['view warehouses', 'inventory'],
        'location'  => ['view warehouses', 'inventory'],
        'vehicle'   => ['view vehicles', 'fleet'],
    ];

    /** Field labels (Admin Review side-by-side ke liye). */
    private const FIELD_LABELS = [
        'name'            => 'Naam',
        'sku'             => 'SKU',
        'unit'            => 'Retail Unit',
        'wholesale_unit'  => 'Wholesale Unit',
        'unit_size'       => 'Unit Size',
        'category'        => 'Category',
        'cost_price'      => 'Cost Price',
        'retail_price'    => 'Retail Price',
        'wholesale_price' => 'Wholesale Price',
        'slug'            => 'Slug',
        'description'     => 'Description',
        'code'            => 'Code',
        'applies_to'      => 'Applies To',
        'address'         => 'Address',
        'phone'           => 'Phone',
        'type'            => 'Type',
        'warehouse_id'    => 'Warehouse',
        'plate_number'    => 'Plate Number',
        'driver_id'       => 'Driver',
        'driver_name'     => 'Driver Name',
        'driver_phone'    => 'Driver Phone',
        'is_active'       => 'Active',
    ];

    public function modelClass(string $entity): ?string
    {
        return self::MODELS[$entity] ?? null;
    }

    public function entityLabel(string $entity): string
    {
        return self::ENTITY_LABELS[$entity] ?? $entity;
    }

    /** @return array{0:string,1:string} [permission, module] */
    public function gate(string $entity): array
    {
        return self::GATES[$entity] ?? ['view products', 'inventory'];
    }

    public function fieldLabel(string $field): string
    {
        return self::FIELD_LABELS[$field] ?? $field;
    }

    /** Record ka display label, masalan "Product: Coca-Cola 1.5L". */
    public function recordLabel(string $entity, Model $model): string
    {
        $name = $model->name ?? ('#' . $model->id);
        $extra = match ($entity) {
            'product' => $model->sku ? ' (' . $model->sku . ')' : '',
            'vehicle' => $model->plate_number ? ' (' . $model->plate_number . ')' : '',
            default   => '',
        };

        return $this->entityLabel($entity) . ': ' . $name . $extra;
    }

    /**
     * Payload ko validated fields mein badlein (online rules mirror).
     * FK temp ids (tmp_...) $tempIdMap se resolve hote hain.
     *
     * @return array{0:?array,1:?string} [fields, errorMessage]
     */
    public function normalizeFields(string $entity, array $payload, User $user, array $tempIdMap, bool $isUpdate): array
    {
        return match ($entity) {
            'product'   => $this->normalizeProduct($payload, $user, $isUpdate),
            'category'  => $this->normalizeCategory($payload, $isUpdate),
            'unit'      => $this->normalizeUnit($payload, $isUpdate),
            'warehouse' => $this->normalizeWarehouse($payload, $isUpdate),
            'location'  => $this->normalizeLocation($payload, $tempIdMap, $isUpdate),
            'vehicle'   => $this->normalizeVehicle($payload, $user, $tempIdMap, $isUpdate),
            default     => [null, 'Unknown master entity.'],
        };
    }

    private function strField(array $payload, string $key, int $max, bool $required, string $label): array
    {
        $val = isset($payload[$key]) ? trim((string) $payload[$key]) : '';
        if ($required && $val === '') {
            return [null, $label . ' zaroori hai.'];
        }
        if (mb_strlen($val) > $max) {
            return [null, $label . ' bohat lamba hai (max ' . $max . ').'];
        }
        return [$val === '' ? null : $val, null];
    }

    private function numField(array $payload, string $key, bool $required, string $label): array
    {
        $raw = $payload[$key] ?? null;
        if ($raw === null || $raw === '') {
            return $required ? [null, $label . ' zaroori hai.'] : [null, null];
        }
        if (!is_numeric($raw) || (float) $raw < 0) {
            return [null, $label . ' ghalat hai.'];
        }
        return [round((float) $raw, 2), null];
    }

    private function boolField(array $payload, string $key): bool
    {
        $v = $payload[$key] ?? false;
        return $v === true || $v === 1 || $v === '1' || $v === 'true' || $v === 'on';
    }

    private function normalizeProduct(array $payload, User $user, bool $isUpdate): array
    {
        [$name, $err] = $this->strField($payload, 'name', 255, true, 'Product ka naam');
        if ($err) return [null, $err];
        [$sku, $err] = $this->strField($payload, 'sku', 255, false, 'SKU');
        if ($err) return [null, $err];
        [$unit, $err] = $this->strField($payload, 'unit', 50, true, 'Retail unit');
        if ($err) return [null, $err];
        [$wholesaleUnit, $err] = $this->strField($payload, 'wholesale_unit', 50, true, 'Wholesale unit');
        if ($err) return [null, $err];
        [$category, $err] = $this->strField($payload, 'category', 255, false, 'Category');
        if ($err) return [null, $err];
        [$unitSize, $err] = $this->numField($payload, 'unit_size', false, 'Unit size');
        if ($err) return [null, $err];
        [$costPrice, $err] = $this->numField($payload, 'cost_price', false, 'Cost price');
        if ($err) return [null, $err];
        [$retail, $err] = $this->numField($payload, 'retail_price', true, 'Retail price');
        if ($err) return [null, $err];
        [$wholesale, $err] = $this->numField($payload, 'wholesale_price', true, 'Wholesale price');
        if ($err) return [null, $err];

        $fields = [
            'name'            => $name,
            'sku'             => $sku,
            'unit'            => $unit,
            'wholesale_unit'  => $wholesaleUnit,
            'unit_size'       => $unitSize,
            'category'        => $category,
            'cost_price'      => $costPrice,
            'retail_price'    => $retail,
            'wholesale_price' => $wholesale,
        ];
        if ($isUpdate) {
            $fields['is_active'] = $this->boolField($payload, 'is_active');
        }

        return [$fields, null];
    }

    private function normalizeCategory(array $payload, bool $isUpdate): array
    {
        [$name, $err] = $this->strField($payload, 'name', 100, true, 'Category ka naam');
        if ($err) return [null, $err];
        [$description, $err] = $this->strField($payload, 'description', 255, false, 'Description');
        if ($err) return [null, $err];

        $slugRaw = isset($payload['slug']) ? trim((string) $payload['slug']) : '';
        $slug = Str::slug($slugRaw !== '' ? $slugRaw : $name) ?: ('cat-' . uniqid());
        if (mb_strlen($slug) > 120) {
            return [null, 'Slug bohat lamba hai (max 120).'];
        }

        $fields = [
            'name'        => $name,
            'slug'        => $slug,
            'description' => $description,
        ];
        if ($isUpdate) {
            $fields['is_active'] = $this->boolField($payload, 'is_active');
        }

        return [$fields, null];
    }

    private function normalizeUnit(array $payload, bool $isUpdate): array
    {
        [$name, $err] = $this->strField($payload, 'name', 100, true, 'Unit ka naam');
        if ($err) return [null, $err];

        $codeRaw = isset($payload['code']) ? trim((string) $payload['code']) : '';
        $code = Str::slug($codeRaw !== '' ? $codeRaw : $name, '_');
        if ($code === '' || mb_strlen($code) > 50) {
            return [null, 'Unit code zaroori hai (max 50).'];
        }

        $appliesTo = trim((string) ($payload['applies_to'] ?? ''));
        if (!in_array($appliesTo, ['retail', 'wholesale', 'both'], true)) {
            return [null, 'Applies to ghalat hai (retail, wholesale ya both).'];
        }

        $fields = [
            'name'       => $name,
            'code'       => $code,
            'applies_to' => $appliesTo,
        ];
        if ($isUpdate) {
            $fields['is_active'] = $this->boolField($payload, 'is_active');
        }

        return [$fields, null];
    }

    private function normalizeWarehouse(array $payload, bool $isUpdate): array
    {
        [$name, $err] = $this->strField($payload, 'name', 255, true, 'Warehouse ka naam');
        if ($err) return [null, $err];
        [$address, $err] = $this->strField($payload, 'address', 255, false, 'Address');
        if ($err) return [null, $err];
        [$phone, $err] = $this->strField($payload, 'phone', 20, false, 'Phone');
        if ($err) return [null, $err];

        $fields = [
            'name'    => $name,
            'address' => $address,
            'phone'   => $phone,
        ];
        if ($isUpdate) {
            $fields['is_active'] = $this->boolField($payload, 'is_active');
        }

        return [$fields, null];
    }

    private function normalizeLocation(array $payload, array $tempIdMap, bool $isUpdate): array
    {
        [$name, $err] = $this->strField($payload, 'name', 255, true, 'Location ka naam');
        if ($err) return [null, $err];

        $type = trim((string) ($payload['type'] ?? ''));
        if (!in_array($type, ['warehouse', 'vehicle', 'shop'], true)) {
            return [null, 'Location type ghalat hai (warehouse, vehicle ya shop).'];
        }

        [$warehouseId, $err] = $this->resolveFk($payload['warehouse_id'] ?? null, Warehouse::class, $tempIdMap, 'Warehouse');
        if ($err) return [null, $err];

        $fields = [
            'name'         => $name,
            'type'         => $type,
            'warehouse_id' => $warehouseId,
        ];
        if ($isUpdate) {
            $fields['is_active'] = $this->boolField($payload, 'is_active');
        }

        return [$fields, null];
    }

    private function normalizeVehicle(array $payload, User $user, array $tempIdMap, bool $isUpdate): array
    {
        [$name, $err] = $this->strField($payload, 'name', 255, true, 'Vehicle ka naam');
        if ($err) return [null, $err];
        [$plate, $err] = $this->strField($payload, 'plate_number', 50, true, 'Plate number');
        if ($err) return [null, $err];
        [$driverName, $err] = $this->strField($payload, 'driver_name', 255, false, 'Driver name');
        if ($err) return [null, $err];
        [$driverPhone, $err] = $this->strField($payload, 'driver_phone', 20, false, 'Driver phone');
        if ($err) return [null, $err];

        [$driverId, $err] = $this->resolveFk($payload['driver_id'] ?? null, User::class, $tempIdMap, 'Driver');
        if ($err) return [null, $err];
        if ($driverId !== null) {
            $driver = User::find($driverId);
            if (!$driver || (int) $driver->tenant_id !== (int) $user->tenant_id) {
                return [null, 'Driver nahi mila — dusre account ka driver sync nahi ho sakta.'];
            }
        }

        $fields = [
            'name'         => $name,
            'plate_number' => $plate,
            'driver_id'    => $driverId,
            'driver_name'  => $driverName,
            'driver_phone' => $driverPhone,
        ];
        if ($isUpdate) {
            $fields['is_active'] = $this->boolField($payload, 'is_active');
        }

        return [$fields, null];
    }

    /**
     * FK resolve: numeric id (tenant scope se verify) ya temp id (map se).
     * @return array{0:?int,1:?string}
     */
    public function resolveFk($raw, string $modelClass, array $tempIdMap, string $label): array
    {
        if ($raw === null || $raw === '') {
            return [null, null];
        }

        if (is_numeric($raw) && (int) $raw > 0) {
            $found = $modelClass::find((int) $raw);
            if (!$found) {
                return [null, $label . ' nahi mila — dusre account ka record sync nahi ho sakta.'];
            }
            return [$found->id, null];
        }

        $tempId = trim((string) $raw);
        if ($tempId !== '' && isset($tempIdMap[$tempId])) {
            return [(int) $tempIdMap[$tempId], null];
        }

        return [null, 'Temp ' . $label . ' nahi mila — pehle uski create wali op bhejein.'];
    }

    /**
     * Natural dedupe (online uniqueness mirror):
     * product → SKU, category → name, unit → code, vehicle → plate.
     */
    public function findNaturalDuplicate(string $entity, array $fields): ?Model
    {
        return match ($entity) {
            'product' => !empty($fields['sku'])
                ? Product::where('sku', $fields['sku'])->first()
                : null,
            'category' => Category::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($fields['name']))])->first()
                ?? Category::where('slug', $fields['slug'])->first(),
            'unit' => Unit::where('code', $fields['code'])->first(),
            'vehicle' => Vehicle::whereRaw('UPPER(TRIM(plate_number)) = ?', [mb_strtoupper(trim($fields['plate_number']))])->first(),
            default => null,
        };
    }

    /**
     * Unique rules check (create/update dono). Violation par Roman Urdu error.
     */
    public function uniqueError(string $entity, array $fields, ?int $ignoreId = null): ?string
    {
        if ($entity === 'product' && !empty($fields['sku'])) {
            $q = Product::where('sku', $fields['sku']);
            if ($ignoreId) $q->where('id', '!=', $ignoreId);
            if ($q->exists()) {
                return 'Yeh SKU pehle se kisi product ke paas hai.';
            }
        }
        if ($entity === 'category') {
            $q = Category::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($fields['name']))]);
            if ($ignoreId) $q->where('id', '!=', $ignoreId);
            if ($q->exists()) {
                return 'Yeh category naam pehle se mojood hai.';
            }
            $q = Category::where('slug', $fields['slug']);
            if ($ignoreId) $q->where('id', '!=', $ignoreId);
            if ($q->exists()) {
                return 'Yeh category slug pehle se mojood hai.';
            }
        }
        if ($entity === 'unit') {
            $q = Unit::where('code', $fields['code']);
            if ($ignoreId) $q->where('id', '!=', $ignoreId);
            if ($q->exists()) {
                return 'Yeh unit code pehle se mojood hai.';
            }
        }
        if ($entity === 'vehicle') {
            $q = Vehicle::whereRaw('UPPER(TRIM(plate_number)) = ?', [mb_strtoupper(trim($fields['plate_number']))]);
            if ($ignoreId) $q->where('id', '!=', $ignoreId);
            if ($q->exists()) {
                return 'Yeh plate number pehle se kisi vehicle ke paas hai.';
            }
        }

        return null;
    }

    /** Record create karein (online side-effects ke sath). */
    public function create(string $entity, array $fields, ?string $clientRef): Model
    {
        if ($err = $this->uniqueError($entity, $fields)) {
            throw ValidationException::withMessages(['master' => $err]);
        }

        $attrs = $fields;
        unset($attrs['retail_price'], $attrs['wholesale_price']);
        $attrs['client_ref'] = $clientRef;
        $attrs['is_active'] = true;

        $modelClass = $this->modelClass($entity);
        $model = $modelClass::create($attrs);

        if ($entity === 'product') {
            $model->prices()->create(['type' => 'retail', 'price' => $fields['retail_price']]);
            $model->prices()->create(['type' => 'wholesale', 'price' => $fields['wholesale_price']]);
        }

        if ($entity === 'warehouse') {
            Location::create([
                'name'         => $model->name,
                'type'         => 'warehouse',
                'warehouse_id' => $model->id,
                'is_active'    => true,
            ]);
        }

        if ($entity === 'vehicle') {
            $location = Location::create([
                'name'      => $model->name . ' (' . $model->plate_number . ')',
                'type'      => 'vehicle',
                'is_active' => true,
            ]);
            $model->update(['location_id' => $location->id]);
        }

        return $model->fresh();
    }

    /** Update apply karein (version match ya admin resolve par). */
    public function applyUpdate(string $entity, Model $model, array $fields): void
    {
        if ($err = $this->uniqueError($entity, $fields, $model->id)) {
            throw ValidationException::withMessages(['master' => $err]);
        }

        $attrs = $fields;
        unset($attrs['retail_price'], $attrs['wholesale_price']);

        if ($entity === 'category') {
            $oldName = $model->name;
            $model->update($attrs);
            if ($oldName !== $model->name) {
                Product::where('category', $oldName)->update(['category' => $model->name]);
            }
            return;
        }

        $model->update($attrs);

        if ($entity === 'product') {
            $model->prices()->updateOrCreate(['type' => 'retail'], ['price' => $fields['retail_price']]);
            $model->prices()->updateOrCreate(['type' => 'wholesale'], ['price' => $fields['wholesale_price']]);
        }

        if ($entity === 'warehouse' && $model->location) {
            $model->location->update(['name' => $model->name]);
        }

        if ($entity === 'vehicle' && $model->location) {
            $model->location->update(['name' => $model->name . ' (' . $model->plate_number . ')']);
        }
    }

    /** Record ki current values (conflict compare ke liye), normalized types. */
    public function currentValues(string $entity, Model $model): array
    {
        $values = match ($entity) {
            'product' => [
                'name'            => $model->name,
                'sku'             => $model->sku,
                'unit'            => $model->unit,
                'wholesale_unit'  => $model->wholesale_unit,
                'unit_size'       => $model->unit_size !== null ? round((float) $model->unit_size, 2) : null,
                'category'        => $model->category,
                'cost_price'      => $model->cost_price !== null ? round((float) $model->cost_price, 2) : null,
                'retail_price'    => round((float) $model->retailPrice(), 2),
                'wholesale_price' => round((float) $model->wholesalePrice(), 2),
                'is_active'       => (bool) $model->is_active,
            ],
            'category' => [
                'name'        => $model->name,
                'slug'        => $model->slug,
                'description' => $model->description,
                'is_active'   => (bool) $model->is_active,
            ],
            'unit' => [
                'name'       => $model->name,
                'code'       => $model->code,
                'applies_to' => $model->applies_to,
                'is_active'  => (bool) $model->is_active,
            ],
            'warehouse' => [
                'name'      => $model->name,
                'address'   => $model->address,
                'phone'     => $model->phone,
                'is_active' => (bool) $model->is_active,
            ],
            'location' => [
                'name'         => $model->name,
                'type'         => $model->type,
                'warehouse_id' => $model->warehouse_id !== null ? (int) $model->warehouse_id : null,
                'is_active'    => (bool) $model->is_active,
            ],
            'vehicle' => [
                'name'         => $model->name,
                'plate_number' => $model->plate_number,
                'driver_id'    => $model->driver_id !== null ? (int) $model->driver_id : null,
                'driver_name'  => $model->driver_name,
                'driver_phone' => $model->driver_phone,
                'is_active'    => (bool) $model->is_active,
            ],
            default => [],
        };

        return $values;
    }

    /**
     * Server current vs client proposed ka farq.
     * @return array field => ['label','server','client','server_display','client_display']
     */
    public function diffFields(string $entity, Model $model, array $fields): array
    {
        $current = $this->currentValues($entity, $model);
        $diff = [];

        foreach ($fields as $key => $clientVal) {
            $serverVal = $current[$key] ?? null;
            if ($this->valuesEqual($serverVal, $clientVal)) {
                continue;
            }
            $diff[$key] = [
                'label'          => $this->fieldLabel($key),
                'server'         => $serverVal,
                'client'         => $clientVal,
                'server_display' => $this->displayValue($entity, $key, $serverVal),
                'client_display' => $this->displayValue($entity, $key, $clientVal),
            ];
        }

        return $diff;
    }

    private function valuesEqual($a, $b): bool
    {
        if (is_bool($a) || is_bool($b)) {
            return (bool) $a === (bool) $b;
        }
        if ($a === null || $b === null) {
            return ($a === null || $a === '') && ($b === null || $b === '');
        }
        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 0.005;
        }
        return trim((string) $a) === trim((string) $b);
    }

    public function displayValue(string $entity, string $field, $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if ($field === 'is_active') {
            return $value ? 'Active' : 'Inactive';
        }
        if ($field === 'warehouse_id') {
            return Warehouse::find((int) $value)?->name ?? ('#' . $value);
        }
        if ($field === 'driver_id') {
            return User::find((int) $value)?->name ?? ('#' . $value);
        }
        if (is_numeric($value) && in_array($field, ['retail_price', 'wholesale_price', 'cost_price'], true)) {
            return 'Rs. ' . number_format((float) $value, 2);
        }
        return (string) $value;
    }
}
