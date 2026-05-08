<?php

namespace App\Controllers;

use Core\Auth\Authenticator;
use Core\Auth\TOTP;
use Core\Session\SessionManager;
use App\Services\AuditService;

class AuthController extends BaseController
{
    private Authenticator $auth;

    public function __construct()
    {
        parent::__construct();
        $this->auth = new Authenticator();
    }

    public function showLogin(): void
    {
        if (Authenticator::check()) {
            $this->redirect('/');
        }
        $this->render('auth.login', [
            'title'    => 'Connexion — Wiki INEO',
            'expired'  => isset($_GET['expired']),
            'noLayout' => true,
        ]);
    }

    public function login(): void
    {
        $this->verifyCsrf();
        $username = trim($this->input('username', ''));
        $password = $this->input('password', '');
        $ip       = $_SERVER['REMOTE_ADDR'] ?? '';

        if (!$username || !$password) {
            $this->flash('error', 'Identifiants requis');
            $this->redirect('/login');
        }

        $result = $this->auth->attempt($username, $password, $ip);

        if (!$result['success']) {
            $this->flash('error', $result['error']);
            $this->redirect('/login');
        }

        if ($result['requires_2fa'] ?? false) {
            $this->redirect('/login/2fa');
        }

        $redirect = SessionManager::getFlash('redirect_after_login') ?? '/';
        $this->redirect($redirect);
    }

    public function show2fa(): void
    {
        if (!SessionManager::has('2fa_pending_user_id')) {
            $this->redirect('/login');
        }
        $this->render('auth.2fa', [
            'title'    => 'Vérification 2FA — Wiki INEO',
            'noLayout' => true,
        ]);
    }

    public function verify2fa(): void
    {
        $this->verifyCsrf();
        $code = trim($this->input('code', ''));
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '';

        $result = $this->auth->verify2fa($code, $ip);

        if (!$result['success']) {
            $this->flash('error', $result['error']);
            $this->redirect('/login/2fa');
        }

        $redirect = SessionManager::getFlash('redirect_after_login') ?? '/';
        $this->redirect($redirect);
    }

    public function logout(): void
    {
        Authenticator::logout();
        $this->redirect('/login');
    }
}
