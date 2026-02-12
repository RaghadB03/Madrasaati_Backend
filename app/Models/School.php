<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class School extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'email',
        'phone',
        'address',
        'description',
        'area',
        'category',
        'level',
        'president_name',
        'fees_range',
        'gender_type',
        'curriculum',
        'admin_user_id',
    ];

    /**
     * Keep React compatible: always return `logo` in JSON
     */
    protected $appends = ['logo'];

    /**
     * URL for the school logo.
     * - If logo_path exists and file exists on public disk => /storage/...
     * - Otherwise return default logo asset.
     */
    public function getLogoAttribute(): string
    {
        $path = $this->logo_path ? ltrim($this->logo_path, "/") : null;

        if ($path && Storage::disk('public')->exists($path)) {
            // returns something like: http://127.0.0.1:8000/storage/xxx.png
            return Storage::disk('public')->url($path);
        }

        // fallback (make sure this file exists in /public/images/)
        return asset('images/default-school-logo.png');
    }

    /**
     * Always use slug in routes binding.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(SchoolPhoto::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved');
    }
}
