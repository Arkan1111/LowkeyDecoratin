<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description'];

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function inspirations(): HasMany
    {
        return $this->hasMany(Inspiration::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
