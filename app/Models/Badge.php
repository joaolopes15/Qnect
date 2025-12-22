<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Badge extends Model
{
    public $timestamps = false;

    protected $table = 'badge';

    protected $fillable = [
        'name',
        'description',
        'icon',
    ];

    /**
     * Badge type constants
     */
    const NEWCOMER = 1;
    const HELPER = 2;
    const CURIOUS = 3;
    const EXPERT = 4;
    const VOTER = 5;
    const POPULAR = 6;
    const CONSISTENT = 7;

    /**
     * Get the users who have earned this badge
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reader_badge', 'id_badge', 'id_reader');
    }
}
