<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminCreateModerator extends Model
{
    use HasFactory;

    protected $table = 'admin_create_moderator';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_admin',
        'id_moderator',
        'creation_date',
        'notes',
    ];

    protected $casts = [
        'creation_date' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'id_admin', 'id_reader');
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(Moderator::class, 'id_moderator', 'id_reader');
    }
}
