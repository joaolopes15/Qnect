<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminCreateAdmin extends Model
{
    use HasFactory;

    protected $table = 'admin_create_admin';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_admin',
        'id_new_admin',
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

    public function newAdmin(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'id_new_admin', 'id_reader');
    }
}
