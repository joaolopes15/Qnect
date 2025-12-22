<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appeal extends Model
{
    use HasFactory;

    protected $table = 'appeal';

    public $timestamps = false;

    protected $fillable = [
        'reader_id',
        'admin_id',
        'reason',
        'status',
        'created_at',
        'reviewed_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'reader_id');
    }

    public function admin()
    {
        return $this->belongsTo(Administrator::class, 'admin_id', 'id_reader');
    }
}
