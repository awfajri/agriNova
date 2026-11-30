<?php

namespace App\Services;

use App\Models\AdminStatusChange;
use App\Models\Banner;
use App\Models\EduwisataPackage;
use App\Models\EduwisataReservation;
use App\Models\GalleryItem;
use App\Models\Order;
use App\Models\PreOrder;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\TrainingClass;
use App\Models\TrainingRegistration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminStatusTransitionService
{
    public function recordChange(string $type, int $id, string $from, string $to): void
    {
        AdminStatusChange::query()->create([
            'entity_type' => $type,
            'entity_id' => $id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => auth()->id(),
        ]);
    }

    public static function label(string $type, string $status): string
    {
        $labels = [
            'order' => Order::statusOptions(),
            'eduwisata_reservation' => ['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai', 'rejected' => 'Ditolak'],
            'training_registration' => ['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai', 'rejected' => 'Ditolak'],
            'product' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'],
            'preorder' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'],
            'banner' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'],
            'review' => ['approved' => 'Tampil', 'hidden' => 'Disembunyikan'],
            'gallery_item' => ['active' => 'Tampil', 'inactive' => 'Disembunyikan'],
            'eduwisata_package' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'],
            'training_class' => ['active' => 'Aktif', 'inactive' => 'Nonaktif'],
            'payment' => ['paid' => 'Terbayar', 'pending' => 'Menunggu', 'failure' => 'Gagal', 'expire' => 'Kedaluwarsa', 'cancel' => 'Dibatalkan', 'deny' => 'Ditolak'],
        ];

        return $labels[$type][$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public function current(Model $record, string $type): string
    {
        return match ($type) {
            'product' => $record->is_active ? 'active' : 'inactive',
            'preorder', 'banner', 'eduwisata_package' => $record->is_active ? 'active' : 'inactive',
            'review' => $record->is_approved ? 'approved' : 'hidden',
            'gallery_item' => $record->is_active ? 'active' : 'inactive',
            'training_class' => $record->is_available ? 'active' : 'inactive',
            'payment' => (string) $record->payment_status,
            default => (string) $record->status,
        };
    }

    public function options(string $type, Model $record): array
    {
        $status = $this->current($record, $type);

        $options = match ($type) {
            'order' => match ($status) {
                'pending' => $record->payment_status === 'paid'
                    ? ['processing' => Order::statusOptions()['processing']]
                    : ['canceled' => Order::statusOptions()['canceled']],
                'processing' => ['ready_for_pickup' => Order::statusOptions()['ready_for_pickup']],
                'ready_for_pickup' => ['picked_up' => Order::statusOptions()['picked_up']],
                default => [],
            },
            'payment' => match ($status) {
                'pending' => ['paid' => self::label('payment', 'paid'), 'failure' => self::label('payment', 'failure')],
                'failure' => ['paid' => self::label('payment', 'paid')],
                default => [],
            },
            'eduwisata_reservation', 'training_registration' => match ($status) {
                'pending' => ['confirmed' => 'Dikonfirmasi', 'rejected' => 'Ditolak'],
                'confirmed' => ['completed' => 'Selesai'],
                default => [],
            },
            'product', 'preorder', 'banner', 'gallery_item', 'eduwisata_package', 'training_class' => [
                $status === 'active' ? 'inactive' : 'active' => self::label($type, $status === 'active' ? 'inactive' : 'active'),
            ],
            'review' => [
                $status === 'approved' ? 'hidden' : 'approved' => self::label($type, $status === 'approved' ? 'hidden' : 'approved'),
            ],
            default => [],
        };

        return [$status => self::label($type, $status)] + $options;
    }

    public function change(
        string $type,
        Model $record,
        string $nextStatus,
        ?callable $afterChange = null,
        ?string $confirmedTotal = null
    ): Model
    {
        return DB::transaction(function () use ($type, $record, $nextStatus, $afterChange, $confirmedTotal): Model {
            $locked = $record::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            $currentStatus = $this->current($locked, $type);
            $options = $this->options($type, $locked);

            if ($nextStatus !== $currentStatus && ! array_key_exists($nextStatus, $options)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status tersebut tidak tersedia untuk data ini.',
                ]);
            }

            if ($type === 'payment' && $nextStatus === 'paid') {
                $expectedTotal = number_format((float) $locked->total, 2, '.', '');
                $providedTotal = $confirmedTotal === null
                    ? null
                    : number_format((float) $confirmedTotal, 2, '.', '');

                if ($providedTotal === null || ! hash_equals($expectedTotal, $providedTotal)) {
                    throw ValidationException::withMessages([
                        'confirmed_total' => 'Nominal konfirmasi harus sama dengan total pesanan.',
                    ]);
                }
            }

            if ($nextStatus !== $currentStatus) {
                switch ($type) {
                    case 'payment':
                        $locked->forceFill([
                            'payment_status' => $nextStatus,
                            'paid_at' => $nextStatus === 'paid' ? now() : null,
                        ])->save();
                        break;
                    case 'product':
                    case 'banner':
                    case 'gallery_item':
                    case 'eduwisata_package':
                        $locked->forceFill(['is_active' => $nextStatus === 'active'])->save();
                        break;
                    case 'preorder':
                        $this->setPreorder($locked, $nextStatus === 'active');
                        break;
                    case 'review':
                        $locked->forceFill(['is_approved' => $nextStatus === 'approved'])->save();
                        break;
                    case 'training_class':
                        $locked->forceFill(['is_available' => $nextStatus === 'active'])->save();
                        break;
                    default:
                        $locked->forceFill(['status' => $nextStatus])->save();
                }

                if ($type === 'order' && $nextStatus === 'canceled') {
                    app(OrderStockService::class)->releaseReservedStock($locked);
                }

                $this->recordChange($type, $locked->getKey(), $currentStatus, $nextStatus);
            }

            if ($afterChange) {
                $afterChange($locked);
            }

            return $locked;
        });
    }

    private function setPreorder(PreOrder $preorder, bool $active): void
    {
        $preorder->forceFill(['is_active' => $active])->save();
        $productHasActivePreorder = PreOrder::query()
            ->where('product_id', $preorder->product_id)
            ->where('is_active', true)
            ->exists();
        Product::query()->whereKey($preorder->product_id)->update(['is_preorder' => $productHasActivePreorder]);
    }
}
