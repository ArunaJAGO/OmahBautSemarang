<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObExpense;
use App\Models\ObProduct;
use App\Models\ObSale;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$period, $dateFrom, $dateTo, $periodLabel, $selectedDate, $selectedMonth] = $this->resolveDateRange($request);

        $today = Carbon::today()->toDateString();
        $monthStart = Carbon::today()->startOfMonth()->toDateString();
        $monthEnd = Carbon::today()->endOfMonth()->toDateString();

        $dailyStats = $this->summarizeRange($today, $today);
        $monthlyStats = $this->summarizeRange($monthStart, $monthEnd);
        $filteredStats = $this->summarizeRange($dateFrom, $dateTo);

        $sales = ObSale::with(['items.product'])
            ->whereDate('sale_date', '>=', $dateFrom)
            ->whereDate('sale_date', '<=', $dateTo)
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        $topProducts = $this->computeTopProducts($sales);

        $paymentBreakdown = $sales->groupBy('payment_method')
            ->map(fn ($group) => [
                'count' => $group->count(),
                'omzet' => (float) $group->sum(fn (ObSale $sale) => $sale->total_amount),
            ])
            ->sortByDesc('omzet');

        $expenseByCategory = ObExpense::whereDate('expense_date', '>=', $dateFrom)
            ->whereDate('expense_date', '<=', $dateTo)
            ->get()
            ->groupBy('category')
            ->map(fn ($group) => [
                'count' => $group->count(),
                'total' => (float) $group->sum('amount'),
            ])
            ->sortByDesc('total');

        $inventoryValue = (float) ObProduct::withCalculatedStock()
            ->get()
            ->sum(fn (ObProduct $p) => $p->current_stock * (float) $p->avg_cost_price);

        $lowStockProducts = ObProduct::withCalculatedStock()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (ObProduct $p) => in_array($p->stock_status, [ObProduct::STOCK_MENIPIS, ObProduct::STOCK_HABIS], true) || $p->current_stock <= 10)
            ->sortBy('current_stock')
            ->values();

        return view('admin.accounting.reports', compact(
            'period',
            'dateFrom',
            'dateTo',
            'periodLabel',
            'selectedDate',
            'selectedMonth',
            'dailyStats',
            'monthlyStats',
            'filteredStats',
            'sales',
            'topProducts',
            'lowStockProducts',
            'paymentBreakdown',
            'expenseByCategory',
            'inventoryValue'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$period, $dateFrom, $dateTo] = $this->resolveDateRange($request);

        $sales = ObSale::with(['items.product'])
            ->whereDate('sale_date', '>=', $dateFrom)
            ->whereDate('sale_date', '<=', $dateTo)
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get();

        $filename = "laporan-penjualan-{$dateFrom}-sd-{$dateTo}.csv";

        return response()->streamDownload(function () use ($sales) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Indonesian Excel import
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Tanggal',
                'No Kwitansi',
                'Pelanggan',
                'Metode Bayar',
                'Produk',
                'Jumlah',
                'Harga Jual Satuan',
                'Harga Modal Snapshot',
                'Omzet (Subtotal)',
                'Total Modal',
                'Profit',
            ]);

            foreach ($sales as $sale) {
                foreach ($sale->items as $item) {
                    fputcsv($out, [
                        optional($sale->sale_date)->format('Y-m-d'),
                        $sale->receipt_number,
                        $sale->customer_name,
                        $sale->payment_method,
                        $item->product?->name ?? 'Produk #'.$item->product_id,
                        $item->quantity,
                        number_format((float) $item->selling_price, 2, '.', ''),
                        number_format((float) $item->cost_price_snapshot, 2, '.', ''),
                        number_format((float) $item->subtotal, 2, '.', ''),
                        number_format((float) $item->cost_total, 2, '.', ''),
                        number_format((float) $item->profit, 2, '.', ''),
                    ]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string}
     */
    private function resolveDateRange(Request $request): array
    {
        $period = $request->string('period', 'monthly')->toString();
        $selectedDate = $request->string('date', Carbon::today()->toDateString())->toString();
        $selectedMonth = $request->string('month', Carbon::today()->format('Y-m'))->toString();

        if ($period === 'daily') {
            $day = Carbon::parse($selectedDate)->toDateString();

            return ['daily', $day, $day, 'Harian ('.Carbon::parse($day)->format('d M Y').')', $day, $selectedMonth];
        }

        if ($period === 'custom') {
            $from = $request->string('date_from', Carbon::today()->startOfMonth()->toDateString())->toString();
            $to = $request->string('date_to', Carbon::today()->toDateString())->toString();
            $fromDate = Carbon::parse($from)->toDateString();
            $toDate = Carbon::parse($to)->toDateString();
            if ($fromDate > $toDate) {
                [$fromDate, $toDate] = [$toDate, $fromDate];
            }

            return ['custom', $fromDate, $toDate, Carbon::parse($fromDate)->format('d M Y').' - '.Carbon::parse($toDate)->format('d M Y'), $selectedDate, $selectedMonth];
        }

        // Default: monthly
        $monthStart = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        return ['monthly', $monthStart->toDateString(), $monthEnd->toDateString(), 'Bulanan ('.$monthStart->format('M Y').')', $selectedDate, $selectedMonth];
    }

    /**
     * @return array{omzet: float, modal: float, profit: float, expenses: float, net: float, transactions: int}
     */
    private function summarizeRange(string $from, string $to): array
    {
        $sales = ObSale::with('items')
            ->whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to)
            ->get();

        $omzet = 0.0;
        $modal = 0.0;
        $profit = 0.0;

        foreach ($sales as $sale) {
            $omzet += $sale->total_amount;
            $modal += $sale->total_cost;
            $profit += $sale->total_profit;
        }

        $expenses = (float) ObExpense::whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->sum('amount');

        return [
            'omzet' => $omzet,
            'modal' => $modal,
            'profit' => $profit,
            'expenses' => $expenses,
            'net' => $profit - $expenses,
            'transactions' => $sales->count(),
        ];
    }

    /**
     * @param \Illuminate\Support\Collection<int, ObSale> $sales
     * @return array<int, array<string, mixed>>
     */
    private function computeTopProducts($sales): array
    {
        $bucket = [];

        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $pid = $item->product_id;
                if (! isset($bucket[$pid])) {
                    $bucket[$pid] = [
                        'name' => $item->product?->name ?? 'Produk #'.$pid,
                        'brand' => $item->product?->brand ?? '',
                        'qty' => 0.0,
                        'omzet' => 0.0,
                        'modal' => 0.0,
                        'profit' => 0.0,
                    ];
                }
                $bucket[$pid]['qty'] += $item->quantity;
                $bucket[$pid]['omzet'] += $item->subtotal;
                $bucket[$pid]['modal'] += $item->cost_total;
                $bucket[$pid]['profit'] += $item->profit;
            }
        }

        usort($bucket, fn (array $a, array $b) => $b['qty'] <=> $a['qty']);

        return array_slice($bucket, 0, 10);
    }
}
