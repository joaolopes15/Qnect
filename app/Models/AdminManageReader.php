<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminManageReader extends Model
{
    use HasFactory;

    protected $table = 'admin_manage_reader';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_admin',
        'id_reader',
        'action_date',
        'action_type',
        'notes',
    ];

    protected $casts = [
        'action_date' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'id_admin', 'id_reader');
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_reader');
    }
}
