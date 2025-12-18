<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory; 
use Illuminate\Database\Eloquent\Model; 
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vote extends Model
{
    use HasFactory; 

    protected $table = 'vote';
    protected $primaryKey = 'id'; 
    public $timestamps = false;

    protected $fillable = [
        'value',
        'date',
        'id_voter',
        'id_content',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
        ];
    }

    public function voter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_voter');
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'id_content');
    }
}