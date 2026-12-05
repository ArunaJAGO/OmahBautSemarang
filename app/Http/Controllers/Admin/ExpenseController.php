<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ObExpense;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->string('month')->toString();
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = Carbon::today()->format('Y-m');
        }

        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $expenses = ObExpense::whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $end->toDateString())
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $total = (float) $expenses->sum('amount');
        $byCategory = $expenses->groupBy('category')
            ->map(fn ($group) => (float) $group->sum('amount'))
            ->sortDesc();

        $categories = ObExpense::CATEGORIES;
        $monthLabel = $start->format('M Y');

        return view('admin.accounting.expenses', compact(
            'expenses', 'total', 'byCategory', 'categories', 'month', 'monthLabel'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        ObExpense::create($this->validated($request));

        return back()->with('status', 'Biaya operasional berhasil dicatat.');
    }

    public function update(Request $request, ObExpense $expense): RedirectResponse
    {
        $expense->update($this->validated($request));

        return back()->with('status', 'Biaya operasional berhasil diperbarui.');
    }

    public function destroy(ObExpense $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('status', 'Biaya operasional berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', Rule::in(ObExpense::CATEGORIES)],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'expense_date.required' => 'Tanggal biaya wajib diisi.',
            'category.required' => 'Kategori biaya wajib dipilih.',
            'category.in' => 'Kategori biaya tidak valid.',
            'description.required' => 'Keterangan biaya wajib diisi.',
            'amount.required' => 'Nominal biaya wajib diisi.',
            'amount.min' => 'Nominal biaya harus lebih dari 0.',
        ]);
    }
}
