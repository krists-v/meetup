<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalRanking extends Model
{
    protected $fillable = [
        'source',
        'gender',
        'rank',
        'player_name',
        'country',
        'points',
        'movement',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'points' => 'integer',
            'movement' => 'integer',
            'fetched_at' => 'datetime',
        ];
    }
}
