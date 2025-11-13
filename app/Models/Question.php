<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo; // Importar

class Question extends Model
{
    use HasFactory;

    // Informar o Laravel sobre o nome da tabela
    protected $table = 'question';

    // Informar que a PK 'id' não é auto-incrementada
    public $incrementing = false;

    // Desativar timestamps 'created_at' e 'updated_at'
    public $timestamps = false;

    /**
     * Get the content data (body, author, etc.) for this question.
     */
    public function content(): BelongsTo
    {
        // Liga 'question.id' a 'content.id'
        return $this->belongsTo(Content::class, 'id', 'id');
    }
}