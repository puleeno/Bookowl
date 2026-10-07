<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Handles authentication flows: login form, login submit, and logout.
 *
 * This is a minimal implementation that delegates actual credential
 * verification to the session. A real implementation should inject an
 * AuthManager / UserRepository and hash passwords properly.
 */
class AuthController
{
    /** Session key used to store the authenticated user payload. */
    private const SESSION_USER_KEY = 'auth_user';

    // -------------------------------------------------------------------------
    // GET /login
    // -------------------------------------------------------------------------

    public function showLogin(Request $request): Response
    {
        if ($this->isLoggedIn()) {
            return $this->redirectTo('/dashboard');
        }

        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);

        $html = $this->renderLoginPage($error);

        return Response::html($html);
    }

    // -------------------------------------------------------------------------
    // POST /login
    // -------------------------------------------------------------------------

    public function handleLogin(Request $request): Response
    {
        $this->startSession();

        $username = trim((string) ($request->post('username', '') ?? ''));
        $password = (string) ($request->post('password', '') ?? '');

        if ($username === '' || $password === '') {
            $_SESSION['login_error'] = 'Username and password are required.';
            return $this->redirectTo('/login');
        }

        if (!$this->verifyCredentials($username, $password)) {
            $_SESSION['login_error'] = 'Invalid username or password.';
            return $this->redirectTo('/login');
        }

        // Store minimal user info in session
        $_SESSION[self::SESSION_USER_KEY] = [
            'id'       => 1,
            'username' => $username,
            'role'     => 'admin',
        ];

        session_regenerate_id(true);

        $redirect = $request->query('redirect', '/dashboard');
        // Prevent open redirects — only allow relative paths
        if (!str_starts_with($redirect, '/')) {
            $redirect = '/dashboard';
        }

        return $this->redirectTo($redirect);
    }

    // -------------------------------------------------------------------------
    // GET /logout
    // -------------------------------------------------------------------------

    public function handleLogout(Request $request): Response
    {
        $this->startSession();

        unset($_SESSION[self::SESSION_USER_KEY]);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        return $this->redirectTo('/login');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function isLoggedIn(): bool
    {
        $this->startSession();
        $user = $_SESSION[self::SESSION_USER_KEY] ?? null;
        return is_array($user) && !empty($user['id']);
    }

    /**
     * Verify username/password against the configured admin credentials.
     *
     * Reads ADMIN_USERNAME and ADMIN_PASSWORD_HASH from the environment.
     * ADMIN_PASSWORD_HASH should be a bcrypt/argon2 hash created with
     * password_hash($password, PASSWORD_DEFAULT).
     *
     * Falls back to a plain-text comparison if ADMIN_PASSWORD_HASH is not set
     * (development only — not suitable for production).
     */
    private function verifyCredentials(string $username, string $password): bool
    {
        $expectedUsername = getenv('ADMIN_USERNAME') ?: 'admin';
        $passwordHash     = getenv('ADMIN_PASSWORD_HASH') ?: '';

        if ($username !== $expectedUsername) {
            return false;
        }

        if ($passwordHash !== '') {
            return password_verify($password, $passwordHash);
        }

        // Dev fallback: plain-text comparison via ADMIN_PASSWORD
        $plainPassword = getenv('ADMIN_PASSWORD') ?: '';
        return $plainPassword !== '' && hash_equals($plainPassword, $password);
    }

    private function redirectTo(string $url): Response
    {
        return new Response('', 302, ['Location' => $url]);
    }

    private function renderLoginPage(?string $error): string
    {
        $errorHtml = $error !== null
            ? '<p class="error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>'
            : '';

        return <<<HTML
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Sign in — PrestoWorld</title>
            <style>
                *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
                body {
                    font-family: system-ui, sans-serif;
                    background: #f1f5f9;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    min-height: 100vh;
                }
                .card {
                    background: #fff;
                    border-radius: 8px;
                    box-shadow: 0 2px 16px rgba(0,0,0,.08);
                    padding: 2.5rem 2rem;
                    width: 100%;
                    max-width: 380px;
                }
                h1 { font-size: 1.4rem; margin-bottom: 1.5rem; color: #1e293b; }
                label { display: block; font-size: .875rem; color: #475569; margin-bottom: .25rem; }
                input {
                    width: 100%; padding: .625rem .75rem;
                    border: 1px solid #cbd5e1; border-radius: 6px;
                    font-size: 1rem; margin-bottom: 1rem;
                    outline: none; transition: border-color .15s;
                }
                input:focus { border-color: #6366f1; }
                button {
                    width: 100%; padding: .7rem;
                    background: #6366f1; color: #fff;
                    border: none; border-radius: 6px;
                    font-size: 1rem; cursor: pointer;
                    transition: background .15s;
                }
                button:hover { background: #4f46e5; }
                .error {
                    background: #fef2f2; color: #b91c1c;
                    border: 1px solid #fecaca; border-radius: 6px;
                    padding: .625rem .75rem; margin-bottom: 1rem;
                    font-size: .875rem;
                }
            </style>
        </head>
        <body>
            <div class="card">
                <h1>Sign in</h1>
                {$errorHtml}
                <form method="POST" action="/login">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username"
                           autocomplete="username" required autofocus>
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           autocomplete="current-password" required>
                    <button type="submit">Sign in</button>
                </form>
            </div>
        </body>
        </html>
        HTML;
    }
}
