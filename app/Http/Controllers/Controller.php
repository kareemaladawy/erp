<?php

declare(strict_types=1);

namespace App\Http\Controllers;

/**
 * Controllers are thin: map the validated request to a DTO, call a
 * service, return the response DTO with a status from Symfony's Response
 * constants. Authorization is enforced by route middleware, not here.
 */
abstract class Controller {}
