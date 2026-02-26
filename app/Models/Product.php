<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    //
    protected $fillable = [
        'name',
        'description',
        'slug',
        'price',
        'stock',
        'sku',
        'is_active',
        'image',
    ];

    // is stock available
    public function isInStock()
    {
        return $this->stock > 0;
    }

    // global scope for active products
    protected static function booted()
    {
        static::addGlobalScope('active', function ($query) {
            $query->where('is_active', true);
        });
    }

    public function scopePriceRange($query, $min, $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }
    // get image url attribute, we can use this attribute to get the image url in frontend, we can also use this attribute to get the image path and use storage facade to get the image url, but for now we will return the image url stored in the database
    public function getImageUrlAttribute(){
        return $this->image ? asset('storage/' . $this->image) : null; // return the image url stored in the database, we can also return the image path and use storage facade to get the image url, but for now we will return the image url stored in the database
    }
}
