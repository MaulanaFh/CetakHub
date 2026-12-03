<?php

namespace Tests\Concurrency;

use App\Enums\DesignApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Models\Customer;
use App\Models\DesignRevision;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderMaterial;
use App\Models\ProductionHistory;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CustomerOrderLifecycle;
use App\Services\DesignManagement;
use App\Services\MaterialManagement;
use App\Services\OrderManagement;
use App\Services\OrderMaterialManagement;
use App\Services\ProductionManagement;
use App\Services\StockLedger;
use App\Services\UserManagement;
use Illuminate\Foundation\Application;
use Illuminate\Http\UploadedFile;
use RuntimeException;

final class ServiceActions
{
    public static function execute(Application $app, array $data, string $directory, int $side, callable $attempts): mixed
    {
        $actor = isset($data['actor']) ? User::findOrFail($data['actor']) : null;
        $order = isset($data['order']) ? Order::findOrFail($data['order']) : null;
        $material = isset($data['material']) ? Material::findOrFail($data['material']) : null;
        $name = $data['action'];

        if (isset($data['deadlock_material'])) {
            ProductionHistory::created(static function () use ($data, $directory, $side, $attempts): void {
                if ($attempts() === 1) {
                    StockWorker::signal($directory, 'deadlock-ready-'.$side);
                    StockWorker::waitFor($directory, 'deadlock-ready-'.(1 - $side));
                    Material::query()->lockForUpdate()->findOrFail($data['deadlock_material']);
                }
            });
        }

        if ($name === 'upload-rollback') {
            Order::saving(static function (Order $updated): void {
                if ($updated->status === OrderStatus::WaitingApproval) {
                    throw new RuntimeException('Kegagalan sintetis sesudah file desain ditulis.');
                }
            });
        }

        if (isset($data['upload_lock_material'])) {
            Order::saving(static function (Order $updated) use ($data): void {
                if ($updated->status === OrderStatus::WaitingApproval) {
                    Material::query()->lockForUpdate()->findOrFail($data['upload_lock_material']);
                }
            });
        }

        return match ($name) {
            'user-update' => $app->make(UserManagement::class)->update($actor, User::findOrFail($data['target']), $data['fields'])->id,
            'customer-archive' => $app->make(CustomerOrderLifecycle::class)->archive(Customer::findOrFail($data['customer'])),
            'order-create' => $app->make(CustomerOrderLifecycle::class)->createOrder($data['customer'], $actor, $data['fields'])->id,
            'order-update' => $app->make(OrderManagement::class)->update($order, $data['fields']),
            'order-cancel' => $app->make(OrderManagement::class)->cancel($order, $actor, 'Pembatalan sintetis'),
            'order-archive' => $app->make(OrderManagement::class)->archive($order),
            'upload', 'upload-rollback' => $app->make(DesignManagement::class)->upload($order, $actor, self::file('Dokumen '.$side), null),
            'review' => $app->make(DesignManagement::class)->review($order, DesignRevision::findOrFail($data['revision']), $actor, DesignApprovalStatus::from($data['decision']), 'Keputusan sintetis'),
            'material-archive' => $app->make(MaterialManagement::class)->archive($material),
            'material-update' => $app->make(MaterialManagement::class)->update($material, $data['fields']),
            'stock-record' => $app->make(StockLedger::class)->record($actor, $material->id, $data['fields']),
            'stock-reverse' => $app->make(StockLedger::class)->reverse($actor, StockMovement::findOrFail($data['movement']), $data['fields']),
            'requirement-add' => $app->make(OrderMaterialManagement::class)->add($order, $actor, $material->id, $data['quantity']),
            'requirement-update' => $app->make(OrderMaterialManagement::class)->update($order, $actor, OrderMaterial::findOrFail($data['requirement']), $data['quantity']),
            'requirement-remove' => $app->make(OrderMaterialManagement::class)->remove($order, $actor, OrderMaterial::findOrFail($data['requirement'])),
            'confirm' => $app->make(OrderMaterialManagement::class)->confirm($order, $actor, $data['snapshot']),
            'production-advance' => $app->make(ProductionManagement::class)->advance($order, $actor, ProductionStatus::from($data['stage']), $data['history'], null),
        };
    }

    public static function file(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('desain-uji.pdf', "%PDF-1.4\n{$content}\n%%EOF\n");
    }
}
