<?php

namespace App\Repositories;

use App\Models\PasswordReset;
use Illuminate\Support\Str;

class PasswordResetRepository extends BaseRepository
{
    public function __construct(PasswordReset $model)
    {
        parent::__construct($model);
    }

    public function createToken(string $email): PasswordReset
    {
        $this->deleteByEmail($email);

        $token = Str::random(60);

        return $this->create([
            'email' => $email,
            'token' => hash('sha256', $token),
            'created_at' => now(),
            'expires_at' => now()->addHour(),
        ], $token);
    }

    public function create(array $data, ?string $plainToken = null): PasswordReset|array
    {
        $passwordReset = parent::create($data);
        
        if ($plainToken) {
            return [
                'model' => $passwordReset,
                'token' => $plainToken,
            ];
        }
        
        return $passwordReset;
    }

    public function findByToken(string $token): ?PasswordReset
    {
        $hashedToken = hash('sha256', $token);
        
        return $this->model
            ->where('token', $hashedToken)
            ->where('expires_at', '>', now())
            ->first();
    }

    public function deleteByEmail(string $email): void
    {
        $this->model->where('email', $email)->delete();
    }

    public function deleteToken(PasswordReset $passwordReset): void
    {
        $passwordReset->delete();
    }

    public function deleteExpired(): void
    {
        $this->model->where('expires_at', '<', now())->delete();
    }
}
