<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Content extends Model
{
    protected $table = 'content';
    protected $fillable = ['content_body', 'creation_date', 'last_edited_date', 'id_author'];

    public function author()
    {
        return $this->belongsTo(Reader::class, 'id_author');
    }
}
