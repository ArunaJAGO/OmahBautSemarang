<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObGalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class GalleryController extends Controller
{
    public function index(): View
    {
        $items = ObGalleryItem::orderBy('sort_order')->orderByDesc('id')->get();
        $cloudDisk = ObGalleryItem::cloudDisk();

        return view('admin.gallery.index', compact('items', 'cloudDisk'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul foto wajib diisi.',
            'image.required' => 'File gambar wajib dipilih.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar yang didukung: JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $disk = ObGalleryItem::cloudDisk();

        if ($disk === 'local' || $disk === 'public') {
            return back()->withErrors([
                'image' => 'Konfigurasi disk unggahan harus memakai cloud storage (misal FILESYSTEM_CLOUD=s3), bukan disk lokal.',
            ])->withInput();
        }

        try {
            $path = Storage::disk($disk)->putFile('gallery', $request->file('image'), 'public');
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'image' => 'Gagal mengunggah gambar ke penyimpanan cloud. Silakan coba kembali beberapa saat lagi.',
            ])->withInput();
        }

        if (! $path) {
            return back()->withErrors([
                'image' => 'Gagal menyimpan file gambar ke cloud storage.',
            ])->withInput();
        }

        $nextOrder = (int) ($validated['sort_order'] ?? ((int) ObGalleryItem::max('sort_order') + 1));

        ObGalleryItem::create([
            'title' => trim($validated['title']),
            'caption' => isset($validated['caption']) ? trim($validated['caption']) : null,
            'image_path' => $path,
            'sort_order' => $nextOrder,
            'is_visible' => $request->boolean('is_visible', true),
        ]);

        return back()->with('status', 'Foto galeri berhasil diunggah ke cloud storage.');
    }

    public function update(Request $request, ObGalleryItem $galleryItem): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0'],
            'is_visible' => ['sometimes', 'boolean'],
        ]);

        $data = [];
        if (array_key_exists('title', $validated)) {
            $data['title'] = trim($validated['title']);
        }
        if (array_key_exists('caption', $validated)) {
            $data['caption'] = $validated['caption'] !== null ? trim($validated['caption']) : null;
        }
        if (array_key_exists('sort_order', $validated)) {
            $data['sort_order'] = (int) $validated['sort_order'];
        }
        if ($request->has('is_visible')) {
            $data['is_visible'] = $request->boolean('is_visible');
        }

        $galleryItem->update($data);

        return back()->with('status', "Item galeri \"{$galleryItem->title}\" berhasil diperbarui.");
    }

    public function destroy(ObGalleryItem $galleryItem): RedirectResponse
    {
        $disk = ObGalleryItem::cloudDisk();
        $path = (string) $galleryItem->image_path;

        if ($path !== '' && ! str_starts_with($path, '/') && ! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://')) {
            try {
                Storage::disk($disk)->delete($path);
            } catch (Throwable) {
                // Allow deleting DB record even if remote object was already removed
            }
        }

        $title = $galleryItem->title;
        $galleryItem->delete();

        return back()->with('status', "Foto galeri \"{$title}\" berhasil dihapus.");
    }
}
