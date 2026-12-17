<?php

declare(strict_types=1);

namespace App\Repositories\Identity;

use App\Models\User;

class UserRepository
{
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    public function create(string $name, string $email, string $plainPassword): User
    {
        // The `hashed` cast on User::password hashes the value on save.
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $plainPassword,
        ]);
    }

    /**
     * @param  list<int>  $ids
     * @return list<User>
     */
    public function findMany(array $ids): array
    {
        return array_values(User::query()->whereKey($ids)->get()->all());
    }
}
