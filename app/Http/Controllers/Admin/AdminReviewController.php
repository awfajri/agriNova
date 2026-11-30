<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\AdminStatusTransitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(Request $request): View
    {
        $reviews = ProductReview::query()
            ->with(['product', 'user', 'order'])
            ->when($request->input('status') === 'pending', fn ($query) => $query->where('is_approved', false))
            ->when($request->input('status') === 'approved', fn ($query) => $query->where('is_approved', true))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function update(Request $request, ProductReview $review, AdminStatusTransitionService $transitions): RedirectResponse
    {
        $validated = $request->validate(['is_approved' => ['required', 'boolean']]);
        $transitions->change('review', $review, $validated['is_approved'] ? 'approved' : 'hidden');

        return back()->with('success', 'Status ulasan berhasil diperbarui.');
    }

    public function reply(Request $request, ProductReview $review): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:2000'],
        ], [
            'admin_reply.required' => 'Balasan tidak boleh kosong.',
            'admin_reply.max' => 'Balasan maksimal 2000 karakter.',
        ]);

        $review->update([
            'admin_reply' => $validated['admin_reply'],
            'admin_reply_at' => now(),
        ]);

        return back()->with('success', 'Balasan untuk ulasan berhasil disimpan.');
    }

    public function deleteReply(ProductReview $review): RedirectResponse
    {
        $review->update([
            'admin_reply' => null,
            'admin_reply_at' => null,
        ]);

        return back()->with('success', 'Balasan ulasan berhasil dihapus.');
    }

    public function destroy(ProductReview $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
