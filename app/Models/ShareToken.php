<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSite;
use Database\Factories\ShareTokenFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class ShareToken extends Model
{
    use BelongsToSite;

    /** @use HasFactory<ShareTokenFactory> */
    use HasFactory;

    protected $fillable = [
        'site_id',
        'token',
        'shareable_type',
        'shareable_id',
        'expires_at',
        'password',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ShareToken $shareToken): void {
            if (empty($shareToken->token)) {
                $shareToken->token = $shareToken->friendlyToken();
            }
        });
    }

    /**
     * Readable, unguessable token: a slug of the gallery/album name plus 10
     * random lowercase characters (about 52 bits), e.g. "nathan-x7k2q9m4ab".
     * Old 48-character tokens keep working; lookup is by exact token string.
     */
    public function friendlyToken(): string
    {
        $shareable = $this->shareable;
        $name = $shareable?->title ?? $shareable?->name ?? '';
        $prefix = Str::limit(Str::slug((string) $name), 40, '');
        $prefix = rtrim($prefix, '-');

        do {
            $random = strtolower(Str::random(10));
            $token = $prefix !== '' ? $prefix.'-'.$random : Str::random(48);
        } while (static::query()->withoutGlobalScopes()->where('token', $token)->exists());

        return $token;
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function shareable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isPasswordProtected(): bool
    {
        return $this->password !== null;
    }
}
