<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use Core\Auth\Authenticator;

class UserController extends BaseController
{
    public function me(): void
    {
        $user = Authenticator::user();
        $safe = array_diff_key($user, array_flip([
            'password_hash', 'totp_secret', 'totp_recovery_codes',
        ]));
        $this->json($safe);
    }
}
