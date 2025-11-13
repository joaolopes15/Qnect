<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo; // Importar
use Illuminate\Database\Eloquent\Relations\HasOne; // Importar

class Content extends Model
{
    use HasFactory;

    // Informar o Laravel sobre o nome da tabela
    protected $table = 'content';

    // O 'content' não usa 'created_at' e 'updated_at' por defeito
    // mas sim 'creation_date' e 'last_edited_date'.
    // Para simplificar por agora, vamos desativar os timestamps.
    public $timestamps = false;

    /**
     * Get the author (reader) of the content.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_author');
    }

    /**
     * Check if this content is a question.
     * Se for, vai devolver o registo da tabela 'question'.
     * Se não for, devolve null.
     */
    public function question(): HasOne
    {
        // Liga 'content.id' a 'question.id'
        return $this->hasOne(Question::class, 'id', 'id');
    }
}