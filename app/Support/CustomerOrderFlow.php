<?php

namespace App\Support;

use App\Models\CustomerOrder;
use App\Models\CustomerOrderItem;
use App\Models\CustomerOrderMaterialItem;
use App\Models\FinishedGoodStock;
use App\Models\MaterialStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerOrderFlow
{
    /**
     * Menyimpan item barang jadi pada pesanan dan menghitung total harga.
     *
     * @param  array<int, array{finished_good_stock_id: int|string, quantity: int|string, unit_selling_price?: float|string}>  $items
     * @param  array<int, array{material_stock_id: int|string, quantity: int|string|float, unit_selling_price?: float|string}>  $addons
     */
    public static function attachReadyMadeItems(CustomerOrder $order, array $items, array $addons = []): void
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'ready_made_items' => 'Minimal satu barang jadi harus dipilih.',
            ]);
        }

        DB::transaction(function () use ($order, $items, $addons): void {
            $order->items()->delete();
            $order->materialItems()->delete();

            $stockIds = collect($items)->pluck('finished_good_stock_id')->map(fn ($id) => (int) $id);

            if ($stockIds->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'ready_made_items' => 'Barang jadi yang sama tidak boleh dipilih lebih dari sekali.',
                ]);
            }

            $stocks = FinishedGoodStock::query()
                ->whereIn('id', $stockIds)
                ->get()
                ->keyBy('id');

            $total = 0;

            foreach ($items as $index => $item) {
                $stockId = (int) $item['finished_good_stock_id'];
                $quantity = (int) $item['quantity'];
                $unitPrice = NumericFormInput::normalizeMoney($item['unit_selling_price'] ?? null) ?? 0;

                if ($quantity < 1) {
                    throw ValidationException::withMessages([
                        "ready_made_items.{$index}.quantity" => 'Jumlah minimal 1.',
                    ]);
                }

                $stock = $stocks->get($stockId);

                if (! $stock) {
                    throw ValidationException::withMessages([
                        "ready_made_items.{$index}.finished_good_stock_id" => 'Barang jadi tidak ditemukan.',
                    ]);
                }

                if ($stock->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'ready_made_items' => "Stok {$stock->product_name} tidak mencukupi. Tersedia: {$stock->stock} unit.",
                    ]);
                }

                $subtotal = $quantity * $unitPrice;
                $total += $subtotal;

                CustomerOrderItem::query()->create([
                    'customer_order_id' => $order->id,
                    'finished_good_stock_id' => $stockId,
                    'quantity' => $quantity,
                    'unit_selling_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            }

            $addonStockIds = collect($addons)->pluck('material_stock_id')->map(fn ($id) => (int) $id)->filter();

            if ($addonStockIds->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'ready_made_addons' => 'Bahan tambahan yang sama tidak boleh dipilih lebih dari sekali.',
                ]);
            }

            $materialStocks = MaterialStock::query()
                ->with(['material.unit', 'material.category'])
                ->whereIn('id', $addonStockIds)
                ->get()
                ->keyBy('id');

            foreach ($addons as $index => $addon) {
                $stockId = (int) ($addon['material_stock_id'] ?? 0);
                $quantity = NumericFormInput::normalizeDecimal($addon['quantity'] ?? null) ?? 0;
                $unitPrice = NumericFormInput::normalizeMoney($addon['unit_selling_price'] ?? null) ?? 0;

                if ($stockId < 1 || $quantity <= 0) {
                    throw ValidationException::withMessages([
                        "ready_made_addons.{$index}.quantity" => 'Jumlah bahan tambahan harus lebih dari 0.',
                    ]);
                }

                $stock = $materialStocks->get($stockId);

                if (! $stock) {
                    throw ValidationException::withMessages([
                        "ready_made_addons.{$index}.material_stock_id" => 'Bahan tambahan tidak ditemukan.',
                    ]);
                }

                $slug = $stock->material?->category?->slug;
                if (! MaterialCategoryFields::isReadyMadeAddonCategory($slug)) {
                    throw ValidationException::withMessages([
                        "ready_made_addons.{$index}.material_stock_id" => 'Bahan tambahan harus dari Hook & Ring, Batang, atau Aksesoris.',
                    ]);
                }

                if ((float) $stock->stock < $quantity) {
                    $name = $stock->material?->name ?? 'Bahan';
                    $unit = $stock->material?->unit?->code ?? '';

                    throw ValidationException::withMessages([
                        'ready_made_addons' => "Stok {$name} tidak mencukupi. Tersedia: {$stock->stock} {$unit}.",
                    ]);
                }

                $total += round($quantity * $unitPrice, 2);

                CustomerOrderMaterialItem::query()->create([
                    'customer_order_id' => $order->id,
                    'window_index' => null,
                    'material_stock_id' => $stockId,
                    'quantity_per_unit' => $quantity,
                    'quantity_total' => $quantity,
                    'unit_selling_price' => $unitPrice,
                ]);
            }

            $order->update(['total_amount' => round($total, 2)]);
        });
    }

    /**
     * Menyimpan daftar bahan untuk pesanan custom per jendela.
     *
     * @param  array<int, array{window_index?: int, material_stock_id: int|string, quantity_per_unit: int|string|float}>  $items
     */
    public static function attachCustomMaterialItems(CustomerOrder $order, array $items): void
    {
        if ($items === []) {
            throw ValidationException::withMessages([
                'window_dimensions' => 'Minimal satu bahan harus dipilih pada salah satu jendela.',
            ]);
        }

        DB::transaction(function () use ($order, $items): void {
            $order->materialItems()->delete();

            foreach ($items as $index => $item) {
                $stockId = (int) $item['material_stock_id'];
                $quantityTotal = NumericFormInput::normalizeDecimal($item['quantity_per_unit'] ?? null) ?? 0;
                $windowIndex = isset($item['window_index']) ? (int) $item['window_index'] : null;

                if ($quantityTotal <= 0) {
                    throw ValidationException::withMessages([
                        'window_dimensions' => "Penghabisan bahan pada jendela harus lebih dari 0 (baris {$index}).",
                    ]);
                }

                if (! MaterialStock::query()->whereKey($stockId)->exists()) {
                    throw ValidationException::withMessages([
                        'window_dimensions' => 'Bahan stok tidak ditemukan.',
                    ]);
                }

                CustomerOrderMaterialItem::query()->create([
                    'customer_order_id' => $order->id,
                    'window_index' => $windowIndex,
                    'material_stock_id' => $stockId,
                    'quantity_per_unit' => $quantityTotal,
                    'quantity_total' => $quantityTotal,
                ]);
            }
        });
    }

    /**
     * Menyelesaikan pesanan dengan mengurangi stok dan menandai status selesai.
     */
    public static function complete(CustomerOrder $order): void
    {
        if ($order->status === CustomerOrder::STATUS_COMPLETED) {
            return;
        }

        DB::transaction(function () use ($order): void {
            if ($order->isReadyMade()) {
                self::fulfillReadyMadeStock($order);
            }

            if ($order->isCustom()) {
                self::fulfillCustomMaterialStock($order);
            }

            $order->update([
                'status' => CustomerOrder::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            ActivityLogger::log(
                ActivityLogger::ORDER_COMPLETED,
                "Menyelesaikan pesanan {$order->code}.",
                $order,
                $order,
            );
        });
    }

    /**
     * Mengurangi stok barang jadi saat pesanan siap dibuat selesai.
     */
    protected static function fulfillReadyMadeStock(CustomerOrder $order): void
    {
        $items = $order->items()->with('finishedGoodStock')->get();

        foreach ($items as $item) {
            $stock = $item->finishedGoodStock;

            if (! $stock) {
                continue;
            }

            if ($stock->stock < $item->quantity) {
                throw ValidationException::withMessages([
                    'order' => "Stok {$stock->product_name} tidak mencukupi untuk diselesaikan.",
                ]);
            }

            $stock->decrement('stock', $item->quantity);
        }

        $addons = $order->materialItems()->with(['materialStock.material.unit'])->get();

        if ($addons->isEmpty()) {
            return;
        }

        $stocks = MaterialStock::query()
            ->with(['material.unit'])
            ->whereIn('id', $addons->pluck('material_stock_id'))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($addons as $item) {
            $stock = $stocks->get($item->material_stock_id);

            if (! $stock) {
                throw ValidationException::withMessages([
                    'order' => 'Bahan tambahan pesanan tidak ditemukan.',
                ]);
            }

            if ((float) $stock->stock < (float) $item->quantity_total) {
                $materialName = $stock->material?->name ?? 'Bahan';
                $unit = $stock->material?->unit?->code ?? '';

                throw ValidationException::withMessages([
                    'order' => "Stok {$materialName} tidak mencukupi. Dibutuhkan {$item->quantity_total} {$unit}, tersedia: {$stock->stock} {$unit}.",
                ]);
            }
        }

        foreach ($addons as $item) {
            $stock = $stocks->get($item->material_stock_id);

            if (! $stock) {
                continue;
            }

            $stock->decrement('stock', $item->quantity_total);
        }
    }

    /**
     * Mengurangi stok bahan sesuai kebutuhan pesanan custom saat diselesaikan.
     */
    protected static function fulfillCustomMaterialStock(CustomerOrder $order): void
    {
        $items = $order->materialItems()->with(['materialStock.material.unit'])->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'order' => 'Bahan pesanan custom tidak ditemukan.',
            ]);
        }

        $stockIds = $items->pluck('material_stock_id');

        $stocks = MaterialStock::query()
            ->with(['material.unit'])
            ->whereIn('id', $stockIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $index => $item) {
            $stock = $stocks->get($item->material_stock_id);

            if (! $stock) {
                throw ValidationException::withMessages([
                    "custom_items.{$index}.material_stock_id" => 'Bahan stok tidak ditemukan.',
                ]);
            }

            if ($stock->stock < $item->quantity_total) {
                $materialName = $stock->material?->name ?? 'Bahan';
                $unit = $stock->material?->unit?->code ?? '';

                throw ValidationException::withMessages([
                    'order' => "Stok {$materialName} tidak mencukupi. Dibutuhkan {$item->quantity_total} {$unit}, tersedia: {$stock->stock} {$unit}.",
                ]);
            }
        }

        foreach ($items as $item) {
            $stock = $stocks->get($item->material_stock_id);

            if (! $stock) {
                continue;
            }

            $stock->decrement('stock', $item->quantity_total);
        }
    }
}
