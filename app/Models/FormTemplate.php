<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormTemplate extends Model
{
    protected $fillable = [
        'created_by',
        'title',
        'description',
        'fields',
        'translations',
        'is_active',
        'show_after_member_create',
        'onboarding_order',
    ];

    protected $casts = [
        'fields' => 'array',
        'translations' => 'array',
        'is_active' => 'boolean',
        'show_after_member_create' => 'boolean',
        'onboarding_order' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }
}
