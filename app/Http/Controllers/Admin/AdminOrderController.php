<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AdminStatusTransitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = '%'.trim((string) $request->input('q')).'%';
                $query->where(function ($orderQuery) use ($search): void {
                    $orderQuery->where('order_number', 'like', $search)
                        ->orWhere('customer_name', 'like', $search);
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load('items', 'user');

        return view('admin.orders.show', compact('order'));
    }

    public function update(Request $request, Order $order, AdminStatusTransitionService $transitions): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::statusOptions()))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $transitions->change('order', $order, $validated['status'], function (Order $lockedOrder) use ($validated): void {
            $lockedOrder->forceFill(['notes' => $validated['notes'] ?? null])->save();
        });

        return back()->with('success', "Order {$order->order_number} berhasil diperbarui.");
    }
}
