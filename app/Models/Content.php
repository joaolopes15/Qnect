<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Reader;

class Content extends Model
{
    protected $table = 'content';
    protected $primaryKey = 'id';
    public $timestamps = false;

    public function author()
    {
        return $this->belongsTo(Reader::class, 'id_author');
    }
}
