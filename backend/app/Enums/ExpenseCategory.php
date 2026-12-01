<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Food = 'food';
    case Transport = 'transport';
    case Housing = 'housing';
    case Health = 'health';
    case Education = 'education';
    case Leisure = 'leisure';
    case Other = 'other';
}
