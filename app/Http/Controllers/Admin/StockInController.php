<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObProduct;
use App\Models\ObStockIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockInController extends Controller
{
    public function index(): View
    {
        $products = ObProduct::withCalculatedStock()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $stockIns = ObStockIn::with('product')
            ->orderByDesc('stocked_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('admin.accounting.stock-ins', compact('products', 'stockIns'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'stocked_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:ob_products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required', 'string', 'max:50'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ], [
            'stocked_at.required' => 'Tanggal stok masuk wajib diisi.',
            'items.required' => 'Minimal 1 baris barang stok masuk wajib diisi.',
            'items.*.product_id.required' => 'Pilih produk pada setiap baris.',
            'items.*.quantity.min' => 'Jumlah stok masuk harus lebih dari 0.',
            'items.*.unit.required' => 'Satuan wajib diisi.',
            'items.*.unit_cost.min' => 'Harga modal per satuan tidak boleh negatif.',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['items'] as $row) {
                $product = ObProduct::whereKey($row['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $stockInSum = (float) $product->stockIns()->sum('quantity');
                $soldSum = (float) $product->saleItems()->sum('quantity');
                $existingStock = max(0.0, $stockInSum - $soldSum);
                $existingAvgCost = (float) $product->avg_cost_price;

                $qtyIn = (float) $row['quantity'];
                $unitCost = (float) $row['unit_cost'];
                $newTotalQty = $existingStock + $qtyIn;

                $newAvgCost = $newTotalQty > 0
                    ? (($existingStock * $existingAvgCost) + ($qtyIn * $unitCost)) / $newTotalQty
                    : $unitCost;

                $rowNote = trim((string) ($row['notes'] ?? ''));
                $batchNote = trim((string) ($validated['notes'] ?? ''));
                $finalNote = $rowNote !== '' ? $rowNote : ($batchNote !== '' ? $batchNote : null);

                ObStockIn::create([
                    'product_id' => $product->id,
                    'quantity' => $qtyIn,
                    'unit' => trim($row['unit']),
                    'unit_cost' => $unitCost,
                    'stocked_at' => $validated['stocked_at'],
                    'notes' => $finalNote,
                ]);

                $product->update([
                    'avg_cost_price' => round($newAvgCost, 2),
                ]);
            }
        });

        $count = count($validated['items']);

        return back()->with('status', "{$count} baris stok masuk berhasil dicatat dan harga modal rata-rata bergerak diperbarui.");
    }

    public function update(Request $request, ObStockIn $stockIn): RedirectResponse
    {
        $validated = $request->validate([
            'stocked_at' => ['required', 'date'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['required', 'string', 'max:50'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'stocked_at.required' => 'Tanggal stok masuk wajib diisi.',
            'quantity.min' => 'Jumlah stok masuk harus lebih dari 0.',
            'unit.required' => 'Satuan wajib diisi.',
            'unit_cost.min' => 'Harga modal per satuan tidak boleh negatif.',
        ]);

        DB::transaction(function () use ($stockIn, $validated) {
            $product = ObProduct::whereKey($stockIn->product_id)->lockForUpdate()->firstOrFail();

            $stockInSum = (float) $product->stockIns()->sum('quantity');
            $soldSum = (float) $product->saleItems()->sum('quantity');
            $newTotalIn = $stockInSum - (float) $stockIn->quantity + (float) $validated['quantity'];

            if ($newTotalIn < $soldSum - 1e-6) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah tidak bisa diturunkan sebanyak itu: \"{$product->name}\" sudah terjual {$this->fmt($soldSum)}, sehingga total stok masuk minimal {$this->fmt($soldSum)}.",
                ]);
            }

            $notes = trim((string) ($validated['notes'] ?? ''));

            $stockIn->update([
                'stocked_at' => $validated['stocked_at'],
                'quantity' => (float) $validated['quantity'],
                'unit' => trim($validated['unit']),
                'unit_cost' => (float) $validated['unit_cost'],
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $product->recalculateAvgCost();
        });

        return back()->with('status', 'Catatan stok masuk berhasil diperbarui dan harga modal rata-rata dihitung ulang.');
    }

    public function destroy(ObStockIn $stockIn): RedirectResponse
    {
        DB::transaction(function () use ($stockIn) {
            $product = ObProduct::whereKey($stockIn->product_id)->lockForUpdate()->firstOrFail();

            $stockInSum = (float) $product->stockIns()->sum('quantity');
            $soldSum = (float) $product->saleItems()->sum('quantity');
            $remainingIn = $stockInSum - (float) $stockIn->quantity;

            if ($remainingIn < $soldSum - 1e-6) {
                throw ValidationException::withMessages([
                    'stock_in' => "Stok masuk ini tidak bisa dihapus: \"{$product->name}\" sudah terjual {$this->fmt($soldSum)} sehingga stoknya akan menjadi negatif. Hapus penjualan terkait lebih dulu bila memang salah catat.",
                ]);
            }

            $stockIn->delete();
            $product->recalculateAvgCost();
        });

        return back()->with('status', 'Catatan stok masuk dihapus dan harga modal rata-rata dihitung ulang.');
    }

    private function fmt(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') ?: '0';
    }
}
