<?php

namespace App\Models;

use App\Services\BadgeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBadge extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'badge',
        'period',
        'awarded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'awarded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return BadgeService::label($this->badge, (string) $this->period);
    }

    public function tier(): string
    {
        if (str_starts_with($this->badge, 'champion_')) {
            return 'champion';
        }

        return BadgeService::catalog()[$this->badge]['tier'] ?? 'bronze';
    }

    public function icon(): string
    {
        if (str_starts_with($this->badge, 'champion_')) {
            return 'trophy';
        }

        return BadgeService::catalog()[$this->badge]['icon'] ?? 'spark-ball';
    }
}
