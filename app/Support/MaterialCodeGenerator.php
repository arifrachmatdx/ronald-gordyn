<?php

namespace App\Support;

use App\Models\Material;
use App\Models\MaterialCategory;
use Illuminate\Support\Str;

class MaterialCodeGenerator
{
    /**
     * @var array<string, string>
     */
    public const PREFIX_MAP = [
        'kain' => 'KAIN',
        'perlengkapan' => 'PERL',
        'batang' => 'BATANG',
        'rel-gorden' => 'BATANG',
        'hook-ring' => 'HOOK',
        'benang' => 'BENANG',
        'aksesoris' => 'AKS',
        'tali-aksesoris' => 'AKS',
    ];

    /** Mengambil prefix kode material berdasarkan ID kategori. */
    public static function prefixForCategoryId(?int $categoryId): ?string
    {
        if (blank($categoryId)) {
            return null;
        }

        $slug = MaterialCategory::query()->whereKey($categoryId)->value('slug');

        return self::prefixForSlug($slug);
    }

    /** Mengambil prefix kode material berdasarkan slug kategori. */
    public static function prefixForSlug(?string $slug): ?string
    {
        if (blank($slug)) {
            return null;
        }

        if (isset(self::PREFIX_MAP[$slug])) {
            return self::PREFIX_MAP[$slug];
        }

        return strtoupper(str_replace('-', '_', $slug));
    }

    /** Menormalkan bagian tengah kode material menjadi slug huruf besar. */
    public static function normalizeMiddle(string $middle): string
    {
        $normalized = strtoupper(Str::slug(trim($middle), '-'));

        return preg_replace('/-+/', '-', $normalized) ?? '';
    }

    /**
     * Saran bagian tengah kode dari nama kategori (bisa diubah user).
     * Contoh: "Kain Gorden" → KAIN, "Batang" → BATANG, "Hook & Ring" → HOOK.
     */
    public static function suggestedMiddleForCategoryId(?int $categoryId): ?string
    {
        if (blank($categoryId)) {
            return null;
        }

        $category = MaterialCategory::query()->whereKey($categoryId)->first(['name', 'slug']);

        if (! $category) {
            return null;
        }

        $fromName = Str::before(trim((string) $category->name), ' ');

        if (filled($fromName)) {
            $suggested = self::normalizeMiddle($fromName);

            if ($suggested !== '') {
                return $suggested;
            }
        }

        return self::prefixForSlug($category->slug);
    }

    /** Menyusun kode material lengkap dari kategori, bagian tengah, dan nomor urut. */
    public static function build(
        int $categoryId,
        string $middle,
        ?int $sequence = null,
        ?int $ignoreMaterialId = null,
    ): string {
        $prefix = self::prefixForCategoryId($categoryId)
            ?? throw new \InvalidArgumentException('Kategori tidak valid untuk membuat kode material.');

        $middlePart = self::normalizeMiddle($middle);

        if ($middlePart === '') {
            throw new \InvalidArgumentException('Bagian tengah kode material wajib diisi.');
        }

        $sequencePart = $sequence ?? self::nextSequence($categoryId, $ignoreMaterialId);

        return "{$prefix}-{$middlePart}-" . str_pad((string) $sequencePart, 3, '0', STR_PAD_LEFT);
    }

    /** Menentukan nomor urut berikutnya untuk kode material dalam satu kategori. */
    public static function nextSequence(int $categoryId, ?int $ignoreMaterialId = null): int
    {
        $prefix = self::prefixForCategoryId($categoryId);

        if ($prefix === null) {
            return 1;
        }

        $pattern = '/^' . preg_quote($prefix, '/') . '-.+?-(\d{3})$/';

        $maxSequence = Material::query()
            ->where('material_category_id', $categoryId)
            ->when($ignoreMaterialId, fn ($query) => $query->whereKeyNot($ignoreMaterialId))
            ->pluck('code')
            ->map(function (string $code) use ($pattern): int {
                if (preg_match($pattern, $code, $matches)) {
                    return (int) $matches[1];
                }

                return 0;
            })
            ->max() ?? 0;

        return $maxSequence + 1;
    }

    /** Menampilkan pratinjau kode material yang akan dibuat tanpa menyimpan. */
    public static function preview(int $categoryId, string $middle, ?int $ignoreMaterialId = null): ?string
    {
        $middlePart = self::normalizeMiddle($middle);

        if ($middlePart === '' || blank(self::prefixForCategoryId($categoryId))) {
            return null;
        }

        $sequence = self::nextSequence($categoryId, $ignoreMaterialId);

        return self::build($categoryId, $middlePart, $sequence, $ignoreMaterialId);
    }

    /**
     * Mengekstrak bagian tengah dan nomor urut dari kode material.
     *
     * @return array{middle: string, sequence: int}|null
     */
    public static function parse(string $code, ?int $categoryId = null): ?array
    {
        $prefix = $categoryId
            ? self::prefixForCategoryId($categoryId)
            : null;

        if ($prefix !== null) {
            $pattern = '/^' . preg_quote($prefix, '/') . '-(.+)-(\d{3})$/';

            if (preg_match($pattern, $code, $matches)) {
                return [
                    'middle' => $matches[1],
                    'sequence' => (int) $matches[2],
                ];
            }
        }

        foreach (self::PREFIX_MAP as $mappedPrefix) {
            $pattern = '/^' . preg_quote($mappedPrefix, '/') . '-(.+)-(\d{3})$/';

            if (preg_match($pattern, $code, $matches)) {
                return [
                    'middle' => $matches[1],
                    'sequence' => (int) $matches[2],
                ];
            }
        }

        return null;
    }
}
