<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
use App\Services\AdminStatusTransitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminStatusController extends Controller
{
    private const MODELS = [
        'order' => Order::class,
        'payment' => Order::class,
        'eduwisata_reservation' => EduwisataReservation::class,
        'training_registration' => TrainingRegistration::class,
        'product' => Product::class,
        'preorder' => PreOrder::class,
        'banner' => Banner::class,
        'review' => ProductReview::class,
        'gallery_item' => GalleryItem::class,
        'eduwisata_package' => EduwisataPackage::class,
        'training_class' => TrainingClass::class,
    ];

    public function update(
        Request $request,
        string $type,
        int $record,
        AdminStatusTransitionService $transitions
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:40'],
            'confirmed_total' => [
                'nullable',
                'numeric',
                'decimal:0,2',
                'min:0',
                Rule::requiredIf(
                    $type === 'payment' && $request->input('status') === 'paid'
                ),
            ],
        ]);
        $model = self::MODELS[$type] ?? null;

        if (! $model) {
            throw ValidationException::withMessages(['status' => 'Jenis status tidak didukung.']);
        }

        $entity = $model::query()->findOrFail($record);
        $updated = $transitions->change(
            $type,
            $entity,
            $validated['status'],
            confirmedTotal: $validated['confirmed_total'] ?? null
        );
        $status = $transitions->current($updated, $type);
        $label = $transitions::label($type, $status);
        $message = "Status berhasil diperbarui menjadi {$label}.";

        if (! $request->expectsJson()) {
            return back()->with('success', $message);
        }

        session()->flash('success', $message);

        return response()->json([
            'status' => $status,
            'label' => $label,
            'message' => $message,
        ]);
    }
}
