<?php

namespace App\Repositories;

use App\Models\Appeal;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class AppealRepository extends BaseRepository
{
    public function __construct(Appeal $model)
    {
        parent::__construct($model);
    }

    public function createAppeal(User $user, string $reason): Appeal
    {
        return $this->create([
            'reader_id' => $user->id,
            'reason' => $reason,
            'status' => 'pending',
            'created_at' => now(),
        ]);
    }

    public function getPendingAppeals(): Collection
    {
        return $this->model
            ->where('status', 'pending')
            ->with('user')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function hasPendingAppeal(User $user): bool
    {
        return $user->appeals()->where('status', 'pending')->exists();
    }

    public function handleAppeal(Appeal $appeal, User $admin, string $action): void
    {
        $appeal->admin_id = $admin->id;
        $appeal->reviewed_at = now();

        if ($action === 'accept') {
            $appeal->status = 'approved';
            
            $user = $appeal->user;
            $user->is_banned = false;
            $user->save();
        } else {
            $appeal->status = 'rejected';
        }

        $appeal->save();
    }
}
