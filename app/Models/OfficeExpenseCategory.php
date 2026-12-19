<?php

namespace App\Models;

use App\Enums\OfficeExpenseCategorySlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficeExpenseCategory extends Model
{
    protected $table = 'office_expense_categories';

    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'slug' => OfficeExpenseCategorySlug::class,
            'is_active' => 'boolean',
        ];
    }

    public function officeExpenses(): HasMany
    {
        return $this->hasMany(OfficeExpense::class, 'category_id');
    }
}
