<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminManageTag extends Model
{
    use HasFactory;

    protected $table = 'admin_manage_tag';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_admin',
        'id_tag',
        'action_date',
        'action_type',
    ];

    protected $casts = [
        'action_date' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'id_admin', 'id_reader');
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class, 'id_tag');
    }
}
