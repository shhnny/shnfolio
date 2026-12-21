<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expertise extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'percentage',
        'display_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'integer',
            'display_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
