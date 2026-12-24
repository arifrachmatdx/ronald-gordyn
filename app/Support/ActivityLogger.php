<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\CustomerOrder;
use App\Models\FinishedGoodRestock;
use App\Models\FinishedGoodRestockReport;
use App\Models\Production;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public const CATEGORY_ORDERS = 'orders';

    public const CATEGORY_PRODUCTION = 'production';

    public const CATEGORY_RESTOCK = 'restock';

    public const CATEGORY_MASTER = 'master';

    public const ORDER_CREATED = 'order.created';

    public const ORDER_UPDATED = 'order.updated';

    public const ORDER_PAYMENT = 'order.payment';

    public const ORDER_COMPLETED = 'order.completed';

    public const ORDER_CANCELLED = 'order.cancelled';

    public const CUSTOM_REPORT_SUBMITTED = 'custom_report.submitted';

    public const CUSTOM_REPORT_CONFIRMED = 'custom_report.confirmed';

    public const CUSTOM_REPORT_REJECTED = 'custom_report.rejected';

    public const CUSTOM_REPORT_STARTED = 'custom_report.started';

    public const CUSTOM_REPORT_WORK_UPDATED = 'custom_report.work_updated';

    public const CUSTOM_REPORT_COMPLETED = 'custom_report.completed';

    public const PRODUCTION_CREATED = 'production.created';

    public const PRODUCTION_APPROVED = 'production.approved';

    public const PRODUCTION_REJECTED = 'production.rejected';

    public const PRODUCTION_COMPLETED = 'production.completed';

    public const RESTOCK_SUBMITTED = 'restock.submitted';

    public const RESTOCK_APPROVED = 'restock.approved';

    public const RESTOCK_REJECTED = 'restock.rejected';

    public const RESTOCK_COMPLETED = 'restock.completed';

    public const MASTER_CREATED = 'master.created';

    public const MASTER_UPDATED = 'master.updated';

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_ORDERS => 'Pemesanan',
            self::CATEGORY_PRODUCTION => 'Ajukan Produksi',
            self::CATEGORY_RESTOCK => 'Pengajuan Restock',
            self::CATEGORY_MASTER => 'Data Owner',
        ];
    }

    public static function categoryLabel(string $category): string
    {
        return self::categoryOptions()[$category] ?? $category;
    }

    public static function categoryForAction(string $action): string
    {
        return match (true) {
            str_starts_with($action, 'order.'),
            str_starts_with($action, 'custom_report.') => self::CATEGORY_ORDERS,
            str_starts_with($action, 'production.') => self::CATEGORY_PRODUCTION,
            str_starts_with($action, 'restock.') => self::CATEGORY_RESTOCK,
            str_starts_with($action, 'master.') => self::CATEGORY_MASTER,
            default => self::CATEGORY_ORDERS,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function actionOptions(?string $category = null): array
    {
        $all = [
            self::ORDER_CREATED => 'Pesanan dibuat',
            self::ORDER_UPDATED => 'Pesanan diubah',
            self::ORDER_PAYMENT => 'Pembayaran dicatat',
            self::ORDER_COMPLETED => 'Pesanan selesai',
            self::ORDER_CANCELLED => 'Pesanan dibatalkan',
            self::CUSTOM_REPORT_SUBMITTED => 'Laporan custom diajukan',
            self::CUSTOM_REPORT_CONFIRMED => 'Laporan custom dikonfirmasi',
            self::CUSTOM_REPORT_REJECTED => 'Laporan custom ditolak',
            self::CUSTOM_REPORT_STARTED => 'Pengerjaan custom dimulai',
            self::CUSTOM_REPORT_WORK_UPDATED => 'Status pengerjaan custom diubah',
            self::CUSTOM_REPORT_COMPLETED => 'Pesanan custom diterima/selesai',
            self::PRODUCTION_CREATED => 'Produksi diajukan',
            self::PRODUCTION_APPROVED => 'Produksi disetujui',
            self::PRODUCTION_REJECTED => 'Produksi ditolak',
            self::PRODUCTION_COMPLETED => 'Hasil produksi diterima',
            self::RESTOCK_SUBMITTED => 'Pengajuan restock dikirim',
            self::RESTOCK_APPROVED => 'Pengajuan restock disetujui',
            self::RESTOCK_REJECTED => 'Pengajuan restock ditolak',
            self::RESTOCK_COMPLETED => 'Hasil restock diterima',
            self::MASTER_CREATED => 'Data ditambahkan',
            self::MASTER_UPDATED => 'Data diubah',
        ];

        if ($category === null) {
            return $all;
        }

        return array_filter(
            $all,
            fn (string $action): bool => self::categoryForAction($action) === $category,
            ARRAY_FILTER_USE_KEY,
        );
    }

    public static function actionLabel(string $action): string
    {
        return self::actionOptions()[$action] ?? $action;
    }

    public static function actionColor(string $action): string
    {
        return match ($action) {
            self::ORDER_CREATED,
            self::ORDER_COMPLETED,
            self::CUSTOM_REPORT_COMPLETED,
            self::PRODUCTION_CREATED,
            self::PRODUCTION_COMPLETED,
            self::RESTOCK_COMPLETED,
            self::MASTER_CREATED => 'success',
            self::ORDER_CANCELLED,
            self::CUSTOM_REPORT_REJECTED,
            self::PRODUCTION_REJECTED,
            self::RESTOCK_REJECTED => 'danger',
            self::ORDER_PAYMENT,
            self::RESTOCK_SUBMITTED,
            self::PRODUCTION_APPROVED,
            self::RESTOCK_APPROVED => 'warning',
            self::MASTER_UPDATED => 'gray',
            default => 'info',
        };
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function log(
        string $action,
        string $description,
        ?CustomerOrder $order = null,
        ?Model $subject = null,
        array $properties = [],
        User|int|null $user = null,
        ?string $category = null,
    ): ActivityLog {
        $actor = self::resolveUser($user);

        return ActivityLog::query()->create([
            'customer_order_id' => $order?->id,
            'user_id' => $actor?->id,
            'role_name' => self::primaryRoleName($actor),
            'category' => $category ?? self::categoryForAction($action),
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function logProduction(
        string $action,
        Production $production,
        string $description,
        array $properties = [],
        User|int|null $user = null,
    ): ActivityLog {
        $production->loadMissing('finishedGoodStock');

        return self::log(
            $action,
            $description,
            null,
            $production,
            array_merge([
                'reference' => $production->code,
                'product_name' => $production->product_name,
                'quantity' => (int) $production->quantity,
            ], $properties),
            $user,
        );
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function logRestock(
        string $action,
        FinishedGoodRestock|FinishedGoodRestockReport $subject,
        string $description,
        array $properties = [],
        User|int|null $user = null,
    ): ActivityLog {
        if ($subject instanceof FinishedGoodRestockReport) {
            $subject->loadMissing('finishedGoodRestock.finishedGoodStock');
            $restock = $subject->finishedGoodRestock;
            $reference = $subject->code;
            $product = $restock?->finishedGoodStock?->product_name
                ?? $restock?->product_name
                ?? 'Restock';
            $quantity = (int) ($subject->quantity ?? $restock?->quantity_needed ?? 0);
        } else {
            $subject->loadMissing('finishedGoodStock');
            $reference = $subject->code ?? ('RST-' . $subject->id);
            $product = $subject->finishedGoodStock?->product_name ?? 'Restock';
            $quantity = (int) ($subject->quantity_needed ?? 0);
        }

        return self::log(
            $action,
            $description,
            null,
            $subject,
            array_merge([
                'reference' => $reference,
                'product_name' => $product,
                'quantity' => $quantity,
            ], $properties),
            $user,
        );
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function logMaster(
        string $action,
        Model $subject,
        string $entityLabel,
        string $name,
        array $properties = [],
        User|int|null $user = null,
    ): ActivityLog {
        return self::log(
            $action,
            trim("{$entityLabel}: {$name}"),
            null,
            $subject,
            array_merge([
                'reference' => $name,
                'entity' => $entityLabel,
            ], $properties),
            $user,
            self::CATEGORY_MASTER,
        );
    }

    protected static function resolveUser(User|int|null $user): ?User
    {
        if ($user instanceof User) {
            return $user;
        }

        if (is_int($user) && $user > 0) {
            return User::query()->find($user);
        }

        $auth = Auth::user();

        return $auth instanceof User ? $auth : null;
    }

    protected static function primaryRoleName(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        $role = $user->roles->first()?->name;

        return filled($role) ? (string) $role : null;
    }
}
