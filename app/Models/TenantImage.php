<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TenantImage extends Model
{
    public const SECTIONS = [
        'hero' => 'Top slideshow',
        'about' => 'About us',
        'product' => 'Extra product photos',
        'gallery' => 'Gallery',
    ];

    protected $guarded = ['id'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
