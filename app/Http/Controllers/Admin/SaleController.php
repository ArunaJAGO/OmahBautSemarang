<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObProduct;
use App\Models\ObSale;
use App\Models\ObSaleItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        $products = ObProduct::withCalculatedStock()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $sales = ObSale::with(['items.product'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('admin.accounting.sales', compact('products', 'sales'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'sale_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:ob_products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.selling_price' => ['required', 'numeric', 'min:0'],
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'sale_date.required' => 'Tanggal penjualan wajib diisi.',
            'payment_method.required' => 'Metode bayar wajib dipilih.',
            'items.required' => 'Minimal 1 baris barang wajib diisi.',
            'items.*.product_id.required' => 'Pilih produk pada setiap baris.',
            'items.*.quantity.min' => 'Jumlah barang harus lebih dari 0.',
            'items.*.selling_price.min' => 'Harga jual tidak boleh negatif.',
        ]);

        $sale = DB::transaction(function () use ($validated) {
            // Aggregate requested quantities per product so split rows cannot bypass stock guard.
            $requestedByProduct = [];
            foreach ($validated['items'] as $row) {
                $pid = (int) $row['product_id'];
                $requestedByProduct[$pid] = ($requestedByProduct[$pid] ?? 0.0) + (float) $row['quantity'];
            }

            $lockedProducts = [];
            foreach ($requestedByProduct as $pid => $requestedQty) {
                $product = ObProduct::whereKey($pid)->lockForUpdate()->firstOrFail();

                $stockInSum = (float) $product->stockIns()->sum('quantity');
                $soldSum = (float) $product->saleItems()->sum('quantity');
                $available = $stockInSum - $soldSum;

                if ($requestedQty > $available + 1e-6) {
                    $availDisplay = rtrim(rtrim(number_format(max(0, $available), 2, '.', ''), '0'), '.');
                    $reqDisplay = rtrim(rtrim(number_format($requestedQty, 2, '.', ''), '0'), '.');

                    throw ValidationException::withMessages([
                        'items' => "Stok \"{$product->name}\" tidak mencukupi (stok tersedia: {$availDisplay}, diminta: {$reqDisplay}). Penjualan tidak boleh membuat stok negatif.",
                    ]);
                }

                $lockedProducts[$pid] = $product;
            }

            $saleDate = Carbon::parse($validated['sale_date']);
            $receiptNumber = ObSale::generateReceiptNumber($saleDate);

            $sale = ObSale::create([
                'receipt_number' => $receiptNumber,
                'customer_name' => trim($validated['customer_name']),
                'sale_date' => $saleDate->toDateString(),
                'payment_method' => trim($validated['payment_method']),
                'notes' => isset($validated['notes']) && trim($validated['notes']) !== '' ? trim($validated['notes']) : null,
            ]);

            foreach ($validated['items'] as $row) {
                $product = $lockedProducts[(int) $row['product_id']];

                ObSaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'quantity' => (float) $row['quantity'],
                    'selling_price' => (float) $row['selling_price'],
                    'cost_price_snapshot' => (float) $product->avg_cost_price,
                ]);
            }

            return $sale;
        });

        return back()
            ->with('status', "Penjualan berhasil disimpan dengan nomor kwitansi {$sale->receipt_number}.")
            ->with('created_sale_id', $sale->id);
    }

    public function receipt(ObSale $sale): View
    {
        $sale->load('items.product');

        return view('admin.accounting.receipt', compact('sale'));
    }

    public function receiptPdf(Request $request, ObSale $sale): Response
    {
        $sale->load('items.product');

        $pdf = Pdf::loadView('admin.accounting.receipt-pdf', compact('sale'))
            ->setPaper('a4', 'portrait');

        $filename = "Kwitansi-{$sale->receipt_number}.pdf";

        if ($request->boolean('stream')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    public function update(Request $request, ObSale $sale): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'sale_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'sale_date.required' => 'Tanggal penjualan wajib diisi.',
            'payment_method.required' => 'Metode bayar wajib dipilih.',
        ]);

        $notes = trim((string) ($validated['notes'] ?? ''));

        $sale->update([
            'customer_name' => trim($validated['customer_name']),
            'sale_date' => Carbon::parse($validated['sale_date'])->toDateString(),
            'payment_method' => trim($validated['payment_method']),
            'notes' => $notes !== '' ? $notes : null,
        ]);

        return back()->with('status', "Data kwitansi {$sale->receipt_number} berhasil diperbarui.");
    }

    public function destroy(ObSale $sale): RedirectResponse
    {
        $receipt = $sale->receipt_number;

        DB::transaction(function () use ($sale) {
            $sale->items()->delete();
            $sale->delete();
        });

        return back()->with('status', "Penjualan {$receipt} dihapus. Stok barang otomatis kembali dan omzet laporan ikut berkurang.");
    }
}
