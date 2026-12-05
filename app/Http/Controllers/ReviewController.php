<?php

namespace App\Http\Controllers;

use App\Models\ObReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Honeypot check: bots filling the hidden trap field receive a silent fake success.
        if ($request->filled('website_url')) {
            return redirect()
                ->to(route('home').'#review')
                ->with('review_status', 'Terima kasih! Ulasan Anda berhasil dikirim dan menunggu persetujuan admin.');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.min' => 'Nama minimal 2 karakter.',
            'rating.required' => 'Pilih jumlah bintang (1-5).',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'comment.required' => 'Komentar ulasan wajib diisi.',
            'comment.min' => 'Komentar minimal 5 karakter.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->to(route('home').'#review')
                ->withErrors($validator, 'review')
                ->withInput();
        }

        $validated = $validator->validated();

        ObReview::create([
            'name' => trim($validated['name']),
            'rating' => (int) $validated['rating'],
            'comment' => trim($validated['comment']),
            'source' => 'website',
            'status' => ObReview::STATUS_PENDING,
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->to(route('home').'#review')
            ->with('review_status', 'Terima kasih! Ulasan Anda berhasil dikirim dan menunggu moderasi admin sebelum tampil.');
    }
}
