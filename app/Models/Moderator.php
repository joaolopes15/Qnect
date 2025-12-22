<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Moderator extends Model
{
    use HasFactory;

    protected $table = 'moderator';

    protected $primaryKey = 'id_reader';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_reader',
        'moderator_since',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_reader');
    }
}
