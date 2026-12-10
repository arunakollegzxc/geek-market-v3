<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['filters' => 'array', 'created_at' => 'immutable_datetime'];
    }

    public function moderator()
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }
}
