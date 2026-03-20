<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Experiment extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'avg_temperature',
        'avg_humidity',
        'actual_shelf_life_hours',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
