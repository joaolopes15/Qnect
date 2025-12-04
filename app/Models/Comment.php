<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Comment extends Model
{
    use HasFactory;

    protected $table = 'comment';
    protected $primaryKey = 'id';
    public $incrementing = false; 
    public $timestamps = false;

    protected $fillable = [
        'id', 
        'parent_comment_id', 
        'parent_answer_id'
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'id', 'id');
    }

    public function author(): HasOneThrough
    {
        return $this->hasOneThrough(
            User::class,     
            Content::class,  
            'id',           
            'id',            
            'id',           
            'id_author'      
        );
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'id_content', 'id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_comment_id');
    }

    public function parentComment(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_comment_id');
    }
}