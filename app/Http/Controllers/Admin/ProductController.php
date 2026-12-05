<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObProduct;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = ObProduct::withCalculatedStock()->orderBy('sort_order')->orderBy('id')->get();
        $summary = $this->buildSummary($products);

        return view('admin.products.index', compact('products', 'summary'));
    }

    public function updateStock(Request $request, ObProduct $product): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'stock_status' => [
                'required',
                Rule::in([
                    ObProduct::STOCK_READY,
                    ObProduct::STOCK_MENIPIS,
                    ObProduct::STOCK_HABIS,
                ]),
            ],
        ]);

        $product->update([
            'stock_status' => $validated['stock_status'],
        ]);

        if ($request->expectsJson()) {
            $summary = $this->buildSummary(ObProduct::all());

            return response()->json([
                'ok' => true,
                'id' => $product->id,
                'stock_status' => $product->stock_status,
                'stock_label' => $product->stock_label,
                'summary' => $summary,
                'message' => "Status stok \"{$product->name}\" diperbarui ke {$product->stock_label}.",
            ]);
        }

        return back()->with('status', "Status stok \"{$product->name}\" diperbarui ke {$product->stock_label}.");
    }

    public function update(Request $request, ObProduct $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(['screw', 'dynabolt', 'insulation'])],
            'brand' => ['required', 'string', 'max:255'],
            'brand_tag' => ['nullable', 'string', 'max:100'],
            'head_style' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sizes' => ['nullable', 'string', 'max:500'],
            'packing' => ['nullable', 'string', 'max:500'],
            'avg_cost_price' => ['required', 'numeric', 'min:0'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'stock_status' => [
                'required',
                Rule::in([
                    ObProduct::STOCK_READY,
                    ObProduct::STOCK_MENIPIS,
                    ObProduct::STOCK_HABIS,
                ]),
            ],
        ]);

        $specs = $product->specifications ?? [];
        $specs['sizes'] = $validated['sizes'] ?? ($specs['sizes'] ?? '');
        $specs['packing'] = $validated['packing'] ?? ($specs['packing'] ?? '');

        $product->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'brand' => $validated['brand'],
            'brand_tag' => $validated['brand_tag'] ?? $product->brand_tag,
            'head_style' => $validated['head_style'] ?? $product->head_style,
            'description' => $validated['description'] ?? $product->description,
            'specifications' => $specs,
            'avg_cost_price' => $validated['avg_cost_price'],
            'sort_order' => $validated['sort_order'],
            'stock_status' => $validated['stock_status'],
        ]);

        return back()->with('status', "Data produk \"{$product->name}\" berhasil disimpan.");
    }

    /**
     * @param \Illuminate\Support\Collection<int, ObProduct> $products
     * @return array<string, int>
     */
    private function buildSummary($products): array
    {
        return [
            'total' => $products->count(),
            'ready' => $products->where('stock_status', ObProduct::STOCK_READY)->count(),
            'menipis' => $products->where('stock_status', ObProduct::STOCK_MENIPIS)->count(),
            'habis' => $products->where('stock_status', ObProduct::STOCK_HABIS)->count(),
        ];
    }
}
