<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SchoolPhoto extends Model
{
    protected $fillable = ['school_id', 'file_path'];

    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path); // => /storage/...
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
