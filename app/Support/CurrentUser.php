<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use RuntimeException;

/**
 * Injectable accessor for the authenticated user's id. Resolves the guard
 * lazily, because services may be constructed before the auth middleware
 * selects the request's guard.
 */
class CurrentUser
{
    public function __construct(private readonly AuthFactory $auth) {}

    public function id(): int
    {
        $id = $this->auth->guard()->id();

        if ($id === null) {
            throw new RuntimeException('No authenticated user for this operation.');
        }

        return (int) $id;
    }
}
