<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['organization_id', 'user_id', 'name', 'prefix', 'hash', 'last_four', 'last_used_at', 'revoked_at'])]
#[Hidden(['hash'])]
class ApiKey extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * The user who created this key.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user who created this key.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Issue a fresh API key owned by the organization and attributed to the
     * creator. Returns the persisted record and the one-time plaintext token
     * (prefix + secret) which is never stored and can only be shown once.
     *
     * @return array{0: self, 1: string}
     */
    public static function issue(Organization $organization, User $creator, string $name): array
    {
        $prefix = 'tk_live_'.Str::lower(Str::random(8));
        $secret = Str::random(40);
        $plaintext = $prefix.'_'.$secret;

        $key = $organization->apiKeys()->create([
            'user_id' => $creator->id,
            'name' => $name,
            'prefix' => $prefix,
            'hash' => hash('sha256', $plaintext),
            'last_four' => Str::substr($secret, -4),
        ]);

        return [$key, $plaintext];
    }

    /**
     * Resolve an active (non-revoked) key from a plaintext token.
     */
    public static function resolve(string $plaintext): ?self
    {
        return static::query()
            ->whereNull('revoked_at')
            ->where('hash', hash('sha256', $plaintext))
            ->first();
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function maskedLabel(): string
    {
        return $this->prefix.'…'.$this->last_four;
    }
}
