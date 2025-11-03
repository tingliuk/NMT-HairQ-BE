<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GuestToken extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'token',
        'customer_name',
        'customer_phone',
        'last_used_at',
        'expires_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Generate a new guest token.
     *
     * @param string $customerPhone
     * @param string|null $customerName
     * @param string|null $customerEmail
     * @param int $expiresInDays
     * @return array{token: GuestToken, plainToken: string}
     */
    public static function generate(
        string $customerName,
        string $customerPhone,
        int $expiresInDays = 30
    ): array {
        $plainToken = Str::random(40);
        $hashedToken = hash('sha256', $plainToken);
        
        $token = self::create([
            'token' => $hashedToken,
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'expires_at' => Carbon::now()->addDays($expiresInDays),
        ]);
        
        return [
            'token' => $token,
            'plainToken' => $plainToken,
        ];
    }

    /**
     * Find a valid token by the plain text token.
     *
     * @param string $plainToken
     * @return static|null
     */
    public static function findValidToken(string $plainToken): ?self
    {
        $hashedToken = hash('sha256', $plainToken);
        
        return self::where('token', $hashedToken)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', Carbon::now());
            })
            ->first();
    }

    /**
     * Update the last used timestamp.
     *
     * @return void
     */
    public function updateLastUsed(): void
    {
        $this->update(['last_used_at' => Carbon::now()]);
    }

    /**
     * Check if the token is expired.
     *
     * @return bool
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
