<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\User;
use App\Repositories\Identity\UserRepository;
use Illuminate\Support\Str;

class UserService
{
    private const int INVITED_USER_PASSWORD_LENGTH = 40;

    public function __construct(private readonly UserRepository $users) {}

    public function findByEmail(string $email): ?User
    {
        return $this->users->findByEmail($email);
    }

    public function register(string $name, string $email, string $plainPassword): User
    {
        return $this->users->create($name, $email, $plainPassword);
    }

    /**
     * Invited users get an unusable random password until they set one.
     */
    public function findOrCreateInvited(string $name, string $email): User
    {
        return $this->users->findByEmail($email)
            ?? $this->users->create($name, $email, Str::password(self::INVITED_USER_PASSWORD_LENGTH));
    }

    /**
     * @param  list<int>  $ids
     * @return list<User>
     */
    public function findMany(array $ids): array
    {
        return $ids === [] ? [] : $this->users->findMany($ids);
    }
}
