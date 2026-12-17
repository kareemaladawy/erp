<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ErrorCode;

final class ResourceNotFoundException extends ApiException
{
    public function __construct()
    {
        parent::__construct(ErrorCode::ResourceNotFound);
    }
}
