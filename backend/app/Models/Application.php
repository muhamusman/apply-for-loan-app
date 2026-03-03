<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name', 'last_name', 'email', 'phone', 'loan_amount',
        'employment_type', 'monthly_income', 'consent', 'risk_flag',
        'notes'
    ];

    protected $casts = [
        'consent' => 'boolean',
        'loan_amount' => 'integer',
        'monthly_income' => 'integer',
        'risk_flag' => 'boolean',
    ];
}
