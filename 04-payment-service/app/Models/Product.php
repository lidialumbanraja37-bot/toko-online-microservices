<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// Model Product disalin dari product-service (disederhanakan: tanpa relasi categories()
// karena model Category tidak ada di service ini dan tidak dipakai).
class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'name', 'slug', 'description', 'price', 'stock', 'image', 'status',
    ];

    public function seller()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
