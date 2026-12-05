<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ObExpense extends Model
{
    public const CATEGORIES = [
        'Gaji / Upah',
        'Ongkir / Transport',
        'Listrik, Air & Internet',
        'Sewa Tempat',
        'Perlengkapan Toko',
        'Iklan / Promosi',
        'Lainnya',
    ];

    protected $table = 'ob_expenses';

    protected $fillable = [
        'expense_date',
        'category',
        'description',
        'amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount' => 'float',
        ];
    }
}
