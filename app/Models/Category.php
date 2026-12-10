<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'parent_id'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function adverts()
    {
        return $this->hasMany(Advert::class);
    }

    public function getFullNameAttribute(): string
    {
        if (array_key_exists('parent_name', $this->attributes)) {
            return ($this->parent_name ? $this->parent_name.' / ' : '').$this->name;
        }

        return ($this->parent ? $this->parent->name.' / ' : '').$this->name;
    }
}
