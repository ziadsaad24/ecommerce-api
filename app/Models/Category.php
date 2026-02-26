<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
        'parent_id',
    ];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // is top level category
    public function isTopLevel()
    {
        return $this->parent_id === null;
    }

    // is active child category
    public function isActiveChild()
    {
        return $this->is_active && $this->children()->where('is_active', true)->exists();
    }

    public function products()
    {
        return $this->belongsToMany(Product::class);
    }
}
