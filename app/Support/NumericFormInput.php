<?php

namespace App\Support;

use Closure;
use Filament\Forms\Components\TextInput;

class NumericFormInput
{
    /** Mendaftarkan macro TextInput untuk input numerik non-negatif dan bilangan bulat positif. */
    public static function registerMacros(): void
    {
        TextInput::macro('nonNegative', function () {
            /** @var TextInput $this */
            return $this
                ->minValue(0)
                ->extraInputAttributes([
                    'min' => '0',
                    'onfocus' => 'this.select()',
                    'onkeydown' => "if (['-','e','E','+'].includes(event.key)) event.preventDefault();",
                    'oninput' => "this.value = this.value.replace(/-/g, '');",
                ]);
        });

        TextInput::macro('positiveInteger', function () {
            /** @var TextInput $this */
            return $this
                ->numeric()
                ->integer()
                ->minValue(1)
                ->extraInputAttributes([
                    'min' => '1',
                    'step' => '1',
                    'onfocus' => 'this.select()',
                    'onkeydown' => "if (['-','e','E','+','.'].includes(event.key)) event.preventDefault();",
                    'oninput' => "this.value = this.value.replace(/[^0-9]/g, '');",
                ]);
        });

        TextInput::macro('nonNegativeNumber', function () {
            /** @var TextInput $this */
            return $this
                ->numeric()
                ->nonNegative();
        });

        /**
         * Angka desimal ≥ 0; menerima titik atau koma (contoh: 1.5 / 1,5).
         * Tidak memakai type=number agar koma bisa diketik.
         */
        TextInput::macro('nonNegativeDecimal', function (int $decimals = 2) {
            /** @var TextInput $this */
            return $this
                ->rule(static function (): Closure {
                    return static function (string $attribute, mixed $value, Closure $fail): void {
                        if ($value === null || $value === '') {
                            return;
                        }

                        $normalized = NumericFormInput::normalizeDecimal($value);

                        if ($normalized === null) {
                            $fail('Masukkan angka desimal yang valid (contoh: 1,5 atau 2.5).');

                            return;
                        }

                        if ($normalized < 0) {
                            $fail('Nilai tidak boleh negatif.');
                        }
                    };
                })
                ->dehydrateStateUsing(static function (mixed $state) use ($decimals): ?string {
                    $normalized = NumericFormInput::normalizeDecimal($state);

                    if ($normalized === null) {
                        return null;
                    }

                    return number_format($normalized, $decimals, '.', '');
                })
                ->formatStateUsing(static function (mixed $state) use ($decimals): ?string {
                    $normalized = NumericFormInput::normalizeDecimal($state);

                    if ($normalized === null) {
                        return null;
                    }

                    return MaterialCategoryFields::formatMeasure(
                        number_format($normalized, $decimals, '.', ''),
                    );
                })
                ->extraInputAttributes([
                    'inputmode' => 'decimal',
                    'onfocus' => 'this.select()',
                    'onkeydown' => "if (['-','e','E','+'].includes(event.key)) event.preventDefault();",
                ]);
        });

        /**
         * Harga/uang ≥ 0; format ribuan otomatis (150000 → 150.000).
         * Hanya angka (opsional koma desimal). Tidak memakai type=number.
         */
        TextInput::macro('nonNegativeMoney', function (int $decimals = 2) {
            /** @var TextInput $this */
            // Pakai kutip tunggal di JS agar aman di atribut HTML oninput="..."
            $formatScript = <<<'JS'
(() => {
    const el = this;
    const fromEnd = el.value.length - el.selectionStart;
    let cleaned = el.value.replace(/[^\d,]/g, '');
    const commaPos = cleaned.indexOf(',');
    let intPart;
    let decPart = null;

    if (commaPos !== -1) {
        intPart = cleaned.slice(0, commaPos).replace(/\D/g, '');
        decPart = cleaned.slice(commaPos + 1).replace(/\D/g, '').slice(0, 2);
    } else {
        intPart = cleaned.replace(/\D/g, '');
    }

    intPart = intPart.replace(/^0+(?=\d)/, '');

    if (intPart === '' && decPart === null) {
        el.value = '';
        return;
    }

    if (intPart === '') {
        intPart = '0';
    }

    let formatted = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    if (decPart !== null) {
        formatted += ',' + decPart;
    }

    el.value = formatted;
    const pos = Math.max(0, el.value.length - fromEnd);
    el.setSelectionRange(pos, pos);
})();
JS;
            $formatScript = preg_replace('/\s+/', ' ', trim($formatScript)) ?? $formatScript;

            $keydownScript = <<<'JS'
(() => {
    const k = event.key;
    const allow = [
        'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
        'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown',
        'Home', 'End',
    ];

    if (allow.includes(k) || event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }

    if (/^\d$/.test(k)) {
        return;
    }

    if (k === ',' && ! this.value.includes(',')) {
        return;
    }

    event.preventDefault();
})();
JS;
            $keydownScript = preg_replace('/\s+/', ' ', trim($keydownScript)) ?? $keydownScript;

            return $this
                ->rule(static function (): Closure {
                    return static function (string $attribute, mixed $value, Closure $fail): void {
                        if ($value === null || $value === '') {
                            return;
                        }

                        $normalized = NumericFormInput::normalizeMoney($value);

                        if ($normalized === null) {
                            $fail('Masukkan harga yang valid (contoh: 150000 atau 150.000).');

                            return;
                        }

                        if ($normalized < 0) {
                            $fail('Nilai tidak boleh negatif.');
                        }
                    };
                })
                ->dehydrateStateUsing(static function (mixed $state) use ($decimals): ?string {
                    $normalized = NumericFormInput::normalizeMoney($state);

                    if ($normalized === null) {
                        return null;
                    }

                    return number_format($normalized, $decimals, '.', '');
                })
                ->formatStateUsing(static function (mixed $state) use ($decimals): ?string {
                    $normalized = NumericFormInput::normalizeMoney($state);

                    if ($normalized === null) {
                        return null;
                    }

                    $formatted = number_format($normalized, $decimals, ',', '.');
                    $zeroSuffix = ',' . str_repeat('0', $decimals);

                    return str_ends_with($formatted, $zeroSuffix)
                        ? substr($formatted, 0, -strlen($zeroSuffix))
                        : rtrim(rtrim($formatted, '0'), ',');
                })
                ->extraInputAttributes([
                    'inputmode' => 'numeric',
                    'pattern' => '[0-9.,]*',
                    'autocomplete' => 'off',
                    'onfocus' => 'this.select()',
                    'onkeydown' => $keydownScript,
                    'oninput' => $formatScript,
                ]);
        });
    }

    /** Menormalisasi string angka ber-koma/titik menjadi float, atau null jika kosong/tidak valid. */
    public static function normalizeDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $raw = trim((string) $value);
        $raw = str_replace(' ', '', $raw);

        if ($raw === '') {
            return null;
        }

        // "1,5" / "2.5"; jika keduanya ada, titik = ribuan (1.234,5)
        if (str_contains($raw, ',') && str_contains($raw, '.')) {
            $raw = str_replace('.', '', $raw);
            $raw = str_replace(',', '.', $raw);
        } elseif (str_contains($raw, ',')) {
            $raw = str_replace(',', '.', $raw);
        }

        if (! is_numeric($raw)) {
            return null;
        }

        return (float) $raw;
    }

    /**
     * Menormalisasi input harga (IDR) dengan pemisah ribuan/desimal.
     * Contoh: 150.000 → 150000; 1.500,50 → 1500.5; 1,500.50 → 1500.5.
     */
    public static function normalizeMoney(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $raw = trim((string) $value);
        $raw = str_replace(["\u{00A0}", ' '], '', $raw);
        $raw = preg_replace('/[^\d,.\-]/u', '', $raw) ?? '';

        if ($raw === '' || $raw === '-' || $raw === '.' || $raw === ',') {
            return null;
        }

        $hasComma = str_contains($raw, ',');
        $hasDot = str_contains($raw, '.');

        if ($hasComma && $hasDot) {
            $lastComma = strrpos($raw, ',');
            $lastDot = strrpos($raw, '.');

            if ($lastComma > $lastDot) {
                // Format ID: 1.234.567,89
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } else {
                // Format EN: 1,234,567.89
                $raw = str_replace(',', '', $raw);
            }
        } elseif ($hasComma) {
            // Hanya koma: ribuan (1,234,567) atau desimal (1500,5)
            if (preg_match('/^-?\d{1,3}(,\d{3})+$/', $raw) === 1) {
                $raw = str_replace(',', '', $raw);
            } else {
                $raw = str_replace(',', '.', $raw);
            }
        } elseif ($hasDot) {
            // Hanya titik: ribuan (1.234.567) atau desimal (1500.5)
            if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $raw) === 1) {
                $raw = str_replace('.', '', $raw);
            }
        }

        if (! is_numeric($raw)) {
            return null;
        }

        return (float) $raw;
    }
}
