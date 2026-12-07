<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TenantImage extends Model
{
    public const SECTIONS = [
        'hero' => 'Hero slideshow (juu kabisa)',
        'about' => 'About us (kuhusu sisi)',
        'product' => 'Products (bidhaa zetu)',
        'gallery' => 'Gallery (picha)',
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
