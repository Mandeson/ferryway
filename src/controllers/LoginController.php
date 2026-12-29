<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database\Connection;
use App\Repositories\UserRepository;
use App\Security\Csrf;
use App\Session\Session;
use RuntimeException;

final class LoginController extends AppController
{
    public function index(): void
    {
        $this->renderForm();
    }

    public function login(): void
    {
        if (!$this->isPost()) {
            $this->redirect('/login');
        }

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!$this->isCsrfTokenValid((string) ($_POST['csrf_token'] ?? ''))) {
            $this->renderForm(
                errors: ['form' => 'Your session expired. Please submit the form again.'],
                email: $email,
                status: 403,
            );

            return;
        }

        try {
            $credentials = $this->userRepository()->findCredentialsByEmail($email);
        } catch (RuntimeException $exception) {
            error_log('Login failed: ' . $exception->getMessage());
            $this->renderForm(
                errors: ['form' => 'We could not sign you in right now. Please try again later.'],
                email: $email,
                status: 500,
            );

            return;
        }

        if ($credentials === null || !password_verify($password, $credentials['password_hash'])) {
            // One generic message so the form does not reveal whether the email exists.
            $this->renderForm(
                errors: ['form' => 'Invalid email or password.'],
                email: $email,
                status: 401,
            );

            return;
        }

        $user = $credentials['user'];

        Session::regenerate();
        Session::set('user_id', $user->id);
        Session::set('user_email', $user->email);
        Session::set('user_name', $user->name);
        Session::set('user_role', $user->role);
        Session::set('logged_in_at', time());
        Csrf::rotate();

        // Admins land on their panel, operators on theirs, everyone else on
        // the connections list.
        $this->redirect(match ($user->role) {
            'ADMIN' => '/admin',
            'FERRY_OPERATOR' => '/operator',
            default => '/connections',
        });
    }

    public function logout(): void
    {
        if (!$this->isCsrfTokenValid((string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Invalid CSRF token');
        }

        Session::destroy();
        $this->redirect('/login');
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderForm(array $errors = [], string $email = '', int $status = 200): void
    {
        http_response_code($status);

        $this->render('login', [
            'pageTitle' => 'Login',
            'csrfToken' => $this->csrfToken(),
            'errors' => $errors,
            'email' => $email,
            'registered' => ($_GET['registered'] ?? null) === '1',
        ]);
    }

    private function userRepository(): UserRepository
    {
        return new UserRepository(Connection::fromEnvironment());
    }
}
