<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Promotion extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'promotion_method',
        'name',
        'description',
        'type',
        'value',
        'max_discount',
        'minimum_purchase',
        'start_at',
        'end_at',
        'quota',
        'usage_limit_per_customer',
        'scope',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    
    public function products()
    {
        return $this->hasMany(PromotionProduct::class);
    }

    public function categories()
    {
        return $this->hasMany(PromotionCategory::class);
    }
}