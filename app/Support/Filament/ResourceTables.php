<?php

namespace App\Support\Filament;

use Closure;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ResourceTables
{
    /** @var array<string, bool> */
    protected static array $presenceCache = [];

    /** Menerapkan konfigurasi tabel Filament standar (paginasi, tanpa record URL). */
    public static function modern(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->extremePaginationLinks()
            ->poll('5s');
    }

    /**
     * Memeriksa apakah model memiliki relasi yang memenuhi constraint, dengan cache hasil.
     *
     * @param  class-string<Model>  $model
     */
    public static function hasRelation(string $model, string $relation, ?Closure $constraint = null, ?string $cacheKey = null): bool
    {
        $key = $cacheKey ?? "{$model}:{$relation}";

        if (array_key_exists($key, static::$presenceCache)) {
            return static::$presenceCache[$key];
        }

        return static::$presenceCache[$key] = $model::query()
            ->whereHas($relation, $constraint)
            ->exists();
    }

    /**
     * Memeriksa apakah model memiliki record dengan kolom terisi, dengan cache hasil.
     *
     * @param  class-string<Model>  $model
     */
    public static function hasFilled(string $model, string $column, ?string $cacheKey = null): bool
    {
        $key = $cacheKey ?? "{$model}:filled:{$column}";

        if (array_key_exists($key, static::$presenceCache)) {
            return static::$presenceCache[$key];
        }

        return static::$presenceCache[$key] = $model::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->exists();
    }

    /**
     * Memeriksa apakah model memiliki record yang memenuhi kondisi query, dengan cache hasil.
     *
     * @param  class-string<Model>  $model
     */
    public static function existsWhere(string $model, Closure $constraint, string $cacheKey): bool
    {
        if (array_key_exists($cacheKey, static::$presenceCache)) {
            return static::$presenceCache[$cacheKey];
        }

        return static::$presenceCache[$cacheKey] = $model::query()
            ->where($constraint)
            ->exists();
    }
}
