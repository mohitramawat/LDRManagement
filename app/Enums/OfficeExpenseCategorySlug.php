<?php

namespace App\Enums;

enum OfficeExpenseCategorySlug: string
{
    case OfficeRent = 'office_rent';
    case Electricity = 'electricity';
    case TeaPantry = 'tea_pantry';
    case InternetPhone = 'internet_phone';
    case Stationery = 'stationery';
    case Inventory = 'inventory';
    case CleaningMaterials = 'cleaning_materials';
    case OtherOfficeExpenses = 'other_office_expenses';

    public function label(): string
    {
        return match ($this) {
            self::OfficeRent => 'Office Rent',
            self::Electricity => 'Electricity',
            self::TeaPantry => 'Tea / Pantry',
            self::InternetPhone => 'Internet / Phone',
            self::Stationery => 'Stationery',
            self::Inventory => 'Inventory',
            self::CleaningMaterials => 'Cleaning Materials',
            self::OtherOfficeExpenses => 'Other Office Expenses',
        };
    }
}
