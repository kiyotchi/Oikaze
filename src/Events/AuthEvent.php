<?php

declare(strict_types=1);

namespace Oikaze\Events;

use Oikaze\Auth\IdentityInterface;

/**
 * Authentication event (M22): action is 'login' or 'logout'.
 */
final class AuthEvent
{
    public const LOGIN = 'login';
    public const LOGOUT = 'logout';

    public function __construct(
        public readonly string $action,
        public readonly ?IdentityInterface $identity = null,
        public readonly bool $rememberMe = false,
    ) {
    }
}
