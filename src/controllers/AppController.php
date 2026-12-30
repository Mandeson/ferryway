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

        if (!isset($isOperator)) {
            $isOperator = Session::get('user_role') === 'FERRY_OPERATOR';
        }

        require $templatePath;
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /**
     * Sends a JSON response and stops the request. Used by the endpoints
     * consumed through the Fetch API (connections.js).
     */
    protected function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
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

    /**
     * Guards operator-only pages: guests are sent to the login form, admins
     * back to the admin panel and regular users to the connections list.
     */
    protected function requireOperator(): void
    {
        if (Session::get('user_id') === null) {
            $this->redirect('/login');
        }

        $role = Session::get('user_role');

        if ($role !== 'FERRY_OPERATOR') {
            $this->redirect($role === 'ADMIN' ? '/admin' : '/connections');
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
