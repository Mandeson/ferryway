<?php

declare(strict_types=1);

namespace App\Controller;

use App\Security\Csrf;
use App\Session\Session;

abstract class AppController
{
    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($variables, EXTR_SKIP);

        if (!isset($isLoggedIn)) {
            $isLoggedIn = Session::get('user_id') !== null;
        }

        if (!isset($isAdmin)) {
            $isAdmin = Session::get('user_role') === 'ADMIN';
        }

        require $templatePath;
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function redirect(string $location, int $status = 303): never
    {
        header('Location: ' . $location, true, $status);
        exit;
    }

    protected function requireLogin(): void
    {
        if (Session::get('user_id') === null) {
            $this->redirect('/login');
        }
    }

    /**
     * Guards admin-only pages: guests are sent to the login form and
     * authenticated users without the ADMIN role back to the connections list.
     */
    protected function requireAdmin(): void
    {
        if (Session::get('user_id') === null) {
            $this->redirect('/login');
        }

        if (Session::get('user_role') !== 'ADMIN') {
            $this->redirect('/connections');
        }
    }

    protected function csrfToken(): string
    {
        return Csrf::token();
    }

    protected function isCsrfTokenValid(?string $token): bool
    {
        return Csrf::validate($token);
    }
}
