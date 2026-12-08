<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Tenant extends Model
{
    protected $guarded = ['id'];

    protected $attributes = [
        'status' => 'trial',
        'primary_color' => '#b5651d',
        'secondary_color' => '#3b2314',
        'website_enabled' => true,
        'currency' => 'TSh',
        'attendant_max_discount' => 10,
        'default_locale' => 'en',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'website_enabled' => 'boolean',
            'attendant_max_discount' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class);
    }

    /** null = unlimited */
    public function limit(string $what): ?int
    {
        return $this->plan?->{'max_'.$what};
    }

    public function withinLimit(string $what): bool
    {
        $limit = $this->limit($what);
        if ($limit === null) {
            return true;
        }
        $count = $what === 'users' ? $this->users()->count() : $this->stations()->where('is_active', true)->count();

        return $count < $limit;
    }

    public function money(float|int|null $amount): string
    {
        return $this->currency.' '.number_format((float) $amount, 0);
    }

    public function images(): HasMany
    {
        return $this->hasMany(TenantImage::class)->orderBy('sort')->orderBy('id');
    }

    public function imagesFor(string $section)
    {
        return $this->images->where('section', $section)->values();
    }

    /** The bakery that owns this host name (www. ignored), or PRIMARY_TENANT, if any. */
    public static function forHost(string $host): ?self
    {
        $host = strtolower(preg_replace('/^www\./', '', $host));

        return static::where('domain', $host)->first()
            ?? (config('app.primary_tenant') ? static::where('slug', config('app.primary_tenant'))->first() : null);
    }

    public function logoUrl(): string
    {
        return $this->logo_path
            ? Storage::disk('public')->url($this->logo_path)
            : asset('assets/images/logo/bakery-default.svg');
    }

    public function isUsable(): bool
    {
        return $this->status === 'active'
            || ($this->status === 'trial' && (! $this->trial_ends_at || $this->trial_ends_at->isFuture()));
    }

    /** Phone in 255XXXXXXXXX form for wa.me / tel: links. */
    public function intlPhone(?string $number = null): ?string
    {
        $digits = preg_replace('/\D/', '', (string) ($number ?? $this->whatsapp ?? $this->phone));
        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '0') ? '255'.substr($digits, 1) : $digits;
    }

    public function whatsappLink(string $text = ''): ?string
    {
        $phone = $this->intlPhone($this->whatsapp ?: $this->phone);

        return $phone ? 'https://wa.me/'.$phone.($text !== '' ? '?text='.rawurlencode($text) : '') : null;
    }

    /** Darken/lighten a #rrggbb colour; used to build hover shades from the brand colour. */
    public static function shade(string $hex, float $percent): string
    {
        $hex = ltrim($hex, '#');
        $out = '#';
        foreach (str_split($hex, 2) as $part) {
            $v = hexdec($part);
            $v = $percent < 0 ? $v * (1 + $percent) : $v + (255 - $v) * $percent;
            $out .= str_pad(dechex((int) round(max(0, min(255, $v)))), 2, '0', STR_PAD_LEFT);
        }

        return $out;
    }
}
