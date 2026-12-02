<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberMealPlan extends Model
{
    protected $fillable = [
        'tenant_id',
        'member_id',
        'title',
        'goal',
        'daily_calories',
        'protein_g',
        'carbs_g',
        'fat_g',
        'start_date',
        'review_date',
        'meals',
        'notes',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'meals' => 'array',
        'start_date' => 'date',
        'review_date' => 'date',
        'is_active' => 'boolean',
        'daily_calories' => 'integer',
        'protein_g' => 'integer',
        'carbs_g' => 'integer',
        'fat_g' => 'integer',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
