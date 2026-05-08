<?php

namespace App\Controllers;

use Core\Auth\Authenticator;
use Core\Auth\TOTP;
use App\Services\AuditService;

class ProfileController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();
        $user = Authenticator::user();
        $this->render('profile.index', [
            'title' => 'Mon profil — Wiki INEO',
            'user'  => $user,
        ]);
    }

    public function update(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user = Authenticator::user();

        $updates = [
            'display_name' => sanitizeInput($this->input('display_name', ''), 200),
            'firstname'    => sanitizeInput($this->input('firstname', ''), 100),
            'lastname'     => sanitizeInput($this->input('lastname', ''), 100),
        ];

        $currentPass = $this->input('current_password', '');
        $newPass     = $this->input('new_password', '');
        if ($newPass) {
            if (!$currentPass || !password_verify($currentPass, $user['password_hash'] ?? '')) {
                $this->json(['error' => 'Mot de passe actuel incorrect'], 422);
            }
            if (mb_strlen($newPass) < 8) {
                $this->json(['error' => 'Nouveau mot de passe trop court (min. 8)'], 422);
            }
            $updates['password_hash']       = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
            $updates['password_changed_at'] = date('Y-m-d H:i:s');
        }

        $this->db->update('users', $updates, 'id = ?', [$user['id']]);
        AuditService::log('profile_update', 'user', $user['id'], $user['username']);
        $this->json(['success' => true]);
    }

    public function setup2fa(): void
    {
        $this->requireAuth();
        $user   = Authenticator::user();
        $secret = TOTP::generateSecret();
        $totp   = new TOTP($secret);
        $uri    = $totp->getUri('Wiki INEO', $user['username']);

        // Stocker le secret temporairement en session
        \Core\Session\SessionManager::set('2fa_setup_secret', $secret);

        $this->json([
            'secret' => $secret,
            'uri'    => $uri,
        ]);
    }

    public function enable2fa(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user   = Authenticator::user();
        $secret = \Core\Session\SessionManager::get('2fa_setup_secret');
        $code   = trim($this->input('code', ''));

        if (!$secret) $this->json(['error' => 'Session expirée, recommencez'], 422);

        $totp = new TOTP($secret);
        if (!$totp->verify($code)) {
            $this->json(['error' => 'Code incorrect'], 422);
        }

        $recoveryCodes = TOTP::generateRecoveryCodes();
        $this->db->update('users', [
            'totp_secret'          => $secret,
            'totp_enabled'         => 1,
            'totp_recovery_codes'  => json_encode($recoveryCodes),
        ], 'id = ?', [$user['id']]);

        \Core\Session\SessionManager::delete('2fa_setup_secret');
        AuditService::log('2fa_enabled', 'user', $user['id'], $user['username']);
        $this->json(['success' => true, 'recovery_codes' => $recoveryCodes]);
    }

    public function disable2fa(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();
        $user = Authenticator::user();
        $pass = $this->input('password', '');

        if (!password_verify($pass, $user['password_hash'] ?? '')) {
            $this->json(['error' => 'Mot de passe incorrect'], 422);
        }

        $this->db->update('users', [
            'totp_secret'          => null,
            'totp_enabled'         => 0,
            'totp_recovery_codes'  => null,
        ], 'id = ?', [$user['id']]);

        AuditService::log('2fa_disabled', 'user', $user['id'], $user['username']);
        $this->json(['success' => true]);
    }
}
