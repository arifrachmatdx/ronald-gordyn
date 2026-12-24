<?php

namespace App\Observers;

use App\Models\Customer;
use App\Models\FinishedGoodStock;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialSubCategory;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\PanelAccess;
use Illuminate\Database\Eloquent\Model;

class MasterDataActivityObserver
{
    public function created(Model $model): void
    {
        $this->log(ActivityLogger::MASTER_CREATED, $model);
    }

    public function updated(Model $model): void
    {
        if (! $model->wasChanged()) {
            return;
        }

        $ignored = ['remember_token', 'updated_at', 'password', 'email_verified_at'];
        $meaningful = collect($model->getChanges())->keys()->diff($ignored);

        if ($meaningful->isEmpty()) {
            return;
        }

        $this->log(ActivityLogger::MASTER_UPDATED, $model);
    }

    protected function log(string $action, Model $model): void
    {
        if (! PanelAccess::isOwner()) {
            return;
        }

        [$entity, $name] = $this->describe($model);

        if ($name === '') {
            return;
        }

        ActivityLogger::logMaster($action, $model, $entity, $name);
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function describe(Model $model): array
    {
        return match (true) {
            $model instanceof Material => ['Bahan', (string) ($model->name ?? $model->code ?? '')],
            $model instanceof MaterialCategory => ['Kategori Bahan', (string) ($model->name ?? '')],
            $model instanceof MaterialSubCategory => ['Sub-kategori Bahan', (string) ($model->name ?? '')],
            $model instanceof Unit => ['Satuan', (string) ($model->name ?? $model->code ?? '')],
            $model instanceof Supplier => ['Supplier', (string) ($model->name ?? '')],
            $model instanceof FinishedGoodStock => ['Barang Jadi', (string) ($model->product_name ?? '')],
            $model instanceof Customer => ['Pelanggan', (string) ($model->name ?? '')],
            $model instanceof User => ['Pengguna', (string) ($model->name ?? $model->email ?? '')],
            default => ['Data', (string) ($model->getAttribute('name') ?? $model->getKey())],
        };
    }
}
