<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'status' => $request->string('status', 'all')->toString(),
            'rating' => $request->string('rating', 'all')->toString(),
            'date_from' => $request->string('date_from', '')->toString(),
            'date_to' => $request->string('date_to', '')->toString(),
        ];

        $query = ObReview::query()->orderByDesc('reviewed_at')->orderByDesc('id');

        if (in_array($filters['status'], [ObReview::STATUS_PENDING, ObReview::STATUS_APPROVED, ObReview::STATUS_HIDDEN], true)) {
            $query->where('status', $filters['status']);
        }

        if (in_array($filters['rating'], ['1', '2', '3', '4', '5'], true)) {
            $query->where('rating', (int) $filters['rating']);
        }

        if ($this->isValidIsoDate($filters['date_from'])) {
            $query->whereDate('reviewed_at', '>=', $filters['date_from']);
        }

        if ($this->isValidIsoDate($filters['date_to'])) {
            $query->whereDate('reviewed_at', '<=', $filters['date_to']);
        }

        $reviews = $query->get();

        $allReviews = ObReview::all();
        $summary = [
            'total' => $allReviews->count(),
            'pending' => $allReviews->where('status', ObReview::STATUS_PENDING)->count(),
            'approved' => $allReviews->where('status', ObReview::STATUS_APPROVED)->count(),
            'hidden' => $allReviews->where('status', ObReview::STATUS_HIDDEN)->count(),
        ];

        return view('admin.reviews.index', compact('reviews', 'summary', 'filters'));
    }

    public function updateStatus(Request $request, ObReview $review): RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    ObReview::STATUS_PENDING,
                    ObReview::STATUS_APPROVED,
                    ObReview::STATUS_HIDDEN,
                ]),
            ],
        ]);

        $review->update([
            'status' => $validated['status'],
        ]);

        return back()->with('status', "Status review dari \"{$review->name}\" diubah menjadi {$review->status_label}.");
    }

    public function destroy(ObReview $review): RedirectResponse
    {
        $name = $review->name;
        $review->delete();

        return back()->with('status', "Review dari \"{$name}\" berhasil dihapus.");
    }

    private function isValidIsoDate(string $value): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        [$y, $m, $d] = array_map('intval', explode('-', $value));

        return checkdate($m, $d, $y);
    }
}
