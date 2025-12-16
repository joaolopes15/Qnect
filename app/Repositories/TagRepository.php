<?php

namespace App\Repositories;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;

class TagRepository extends BaseRepository
{
    public function __construct(Tag $model)
    {
        parent::__construct($model);
    }

    /**
     * Get all tags ordered by name
     * 
     * @return Collection
     */
    public function getAllOrdered(): Collection
    {
        return $this->model->orderBy('name')->get();
    }
}
