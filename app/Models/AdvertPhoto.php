<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvertPhoto extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    public function advert()
    {
        return $this->belongsTo(Advert::class);
    }
}
