<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class UserService
{
    public function register(array $data): User
    {
        $user = User::create($data)->refresh();
        Mail::to($user->email)->send(new WelcomeMail($user));

        return $user;
    }

    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            if ($user->wasChanged('password')) {
                $user->tokens()->delete();
            }
        });
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });
    }

    public function deleteNonAdmins(): void
    {
        User::where('role', '!=', UserRole::Admin->value)->chunkById(100, function ($users) {
            foreach ($users as $user) {
                $this->delete($user);
            }
        });
    }
}
