<?php

namespace App\Support;

use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Unit;

class MaterialCategoryFields
{
    public const FABRIC_SLUG = 'kain';

    public const ACCESSORY_SLUG = 'perlengkapan';

    public const ROD_SLUG = 'batang';

    public const ACCESSORIES_SLUG = 'aksesoris';

    public const HOOK_RING_SLUG = 'hook-ring';

    /**
     * Kategori yang boleh dipilih saat ajukan produksi barang jadi.
     *
     * @var list<string>
     */
    public const PRODUCTION_CATEGORY_SLUGS = [
        self::FABRIC_SLUG,
        self::ACCESSORY_SLUG,
    ];

    /**
     * Bahan tambahan yang boleh dijual bersama pesanan barang jadi.
     *
     * @var list<string>
     */
    public const READY_MADE_ADDON_CATEGORY_SLUGS = [
        self::HOOK_RING_SLUG,
        self::ROD_SLUG,
        self::ACCESSORIES_SLUG,
    ];

    /**
     * Fallback field spesifikasi per slug (data lama / seeder).
     * Preferensi utama: kolom enabled_fields di material_categories.
     *
     * @var array<string, list<string>>
     */
    public const MAP = [
        'kain' => ['brand', 'color', 'pattern', 'width_cm'],
        'perlengkapan' => ['brand', 'color', 'pattern', 'width_cm'],
        'batang' => ['brand'],
        'hook-ring' => ['brand', 'color'],
        'benang' => ['brand', 'color'],
        'aksesoris' => ['color', 'pattern'],
        // Alias legacy (sebelum rename)
        'rel-gorden' => ['brand'],
        'tali-aksesoris' => ['color', 'pattern'],
    ];

    /**
     * Spesifikasi yang tersedia untuk dipilih di kategori bahan.
     *
     * @var array<string, string>
     */
    public const LABELS = [
        'brand' => 'Merek',
        'color' => 'Warna',
        'pattern' => 'Motif',
        'width_cm' => 'Lebar',
    ];

    public const FABRIC_WIDTH_LABEL = 'Lebar (m)';

    public const FABRIC_UNIT_SUFFIX = 'm';

    public const OTHER_WIDTH_LABEL = 'Lebar (cm)';

    public const OTHER_UNIT_SUFFIX = 'cm';

    public const METER_UNIT_CODE = 'm';

    /**
     * Daftar field yang diizinkan (urutan tetap).
     *
     * @return list<string>
     */
    public static function availableFields(): array
    {
        return array_keys(self::LABELS);
    }

    /**
     * Field spesifikasi aktif untuk kategori (dari DB, fallback MAP slug).
     *
     * @return list<string>
     */
    public static function fieldsForCategory(?MaterialCategory $category): array
    {
        if (! $category) {
            return [];
        }

        if (is_array($category->enabled_fields)) {
            return array_values(array_intersect(
                self::availableFields(),
                $category->enabled_fields,
            ));
        }

        return self::fieldsForSlug($category->slug);
    }

    /** Memeriksa apakah field spesifikasi material tampil untuk slug kategori tertentu. */
    public static function isVisible(?string $slug, string $field): bool
    {
        if (blank($slug)) {
            return false;
        }

        return in_array($field, self::fieldsForSlug($slug), true);
    }

    /** Memeriksa apakah field spesifikasi material tampil berdasarkan ID kategori. */
    public static function isVisibleForCategoryId(?int $categoryId, string $field): bool
    {
        if (blank($categoryId)) {
            return false;
        }

        static $cache = [];

        if (! array_key_exists($categoryId, $cache)) {
            $cache[$categoryId] = MaterialCategory::query()->find($categoryId);
        }

        return self::isVisibleForRecord($cache[$categoryId], $field);
    }

    /** Memeriksa apakah field spesifikasi material tampil untuk record kategori. */
    public static function isVisibleForRecord(?MaterialCategory $category, string $field): bool
    {
        return in_array($field, self::fieldsForCategory($category), true);
    }

    /** Memeriksa apakah kategori material termasuk kain (kategori gorden). */
    public static function isFabric(?string $slug): bool
    {
        return $slug === self::FABRIC_SLUG;
    }

    /** Memeriksa apakah material termasuk kategori kain. */
    public static function isFabricMaterial(?Material $material): bool
    {
        return self::isFabric($material?->category?->slug);
    }

    /** Kategori yang dipakai di form ajukan produksi (kain + perlengkapan). */
    public static function isProductionCategory(?string $slug): bool
    {
        return in_array($slug, self::PRODUCTION_CATEGORY_SLUGS, true);
    }

    public static function isProductionMaterial(?Material $material): bool
    {
        return self::isProductionCategory($material?->category?->slug);
    }

    public static function isReadyMadeAddonCategory(?string $slug): bool
    {
        return in_array($slug, self::READY_MADE_ADDON_CATEGORY_SLUGS, true);
    }

    /** Apakah satuan material memakai meter. */
    public static function isMeterUnit(?int $unitId): bool
    {
        if (blank($unitId)) {
            return false;
        }

        static $cache = [];

        if (! array_key_exists($unitId, $cache)) {
            $cache[$unitId] = strtolower((string) Unit::query()->whereKey($unitId)->value('code'));
        }

        return $cache[$unitId] === self::METER_UNIT_CODE;
    }

    /** Apakah dimensi ditampilkan dalam meter. Default selalu meter (m). */
    public static function usesMeterDimensions(?int $unitId = null, ?string $categorySlug = null): bool
    {
        return true;
    }

    /**
     * Mengambil daftar field spesifikasi yang relevan untuk slug kategori.
     *
     * @return list<string>
     */
    public static function fieldsForSlug(?string $slug): array
    {
        if (blank($slug)) {
            return [];
        }

        return self::MAP[$slug] ?? [];
    }

    /** Label lebar — selalu meter. */
    public static function widthLabel(?string $slug = null, ?int $unitId = null): string
    {
        return self::FABRIC_WIDTH_LABEL;
    }

    /** Suffix satuan dimensi — selalu meter. */
    public static function dimensionSuffix(?string $slug = null, ?int $unitId = null): string
    {
        return self::FABRIC_UNIT_SUFFIX;
    }

    /** Teks bantuan untuk input lebar. */
    public static function widthHelperText(?string $slug = null, ?int $unitId = null): string
    {
        return 'Isi lebar dalam meter.';
    }

    /** Placeholder contoh nilai tinggi. */
    public static function lengthPlaceholder(?string $slug = null, ?int $unitId = null): ?string
    {
        return null;
    }

    /** Memformat dimensi kain (lebar) menjadi teks tampilan. */
    public static function formatFabricDimensions(?Material $material): ?string
    {
        if (! $material || blank($material->width_cm)) {
            return null;
        }

        // Tampilkan lebar jika field aktif di kategori (kain / perlengkapan), atau legacy kain.
        if (
            ! self::isFabricMaterial($material)
            && ! self::isVisibleForRecord($material->category, 'width_cm')
        ) {
            return null;
        }

        return 'Lebar ' . self::formatMeasure($material->width_cm) . ' m';
    }

    /** Menyusun label material dengan dimensi kain dan suffix opsional. */
    public static function materialLabelWithFabricDimensions(?Material $material, ?string $suffix = null): string
    {
        $name = $material?->name ?? 'Bahan';
        $dimensions = self::formatFabricDimensions($material);

        $label = $dimensions ? "{$name} ({$dimensions})" : $name;

        return filled($suffix) ? "{$label} — {$suffix}" : $label;
    }

    /** Memformat nilai panjang/lebar untuk tampilan. */
    public static function formatMeasure(float|int|string|null $value): string
    {
        if (blank($value)) {
            return '0';
        }

        $formatted = number_format((float) $value, 2, ',', '.');

        return str_ends_with($formatted, ',00')
            ? substr($formatted, 0, -3)
            : rtrim(rtrim($formatted, '0'), ',');
    }

    /** @deprecated Gunakan formatMeasure(). */
    public static function formatCm(float|int|string|null $value): string
    {
        return self::formatMeasure($value);
    }
}
