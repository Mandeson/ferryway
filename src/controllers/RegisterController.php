<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database\Connection;
use App\Exceptions\ValidationException;
use App\Repositories\UserRepository;
use App\Security\Csrf;
use App\Services\RegistrationService;
use App\Session\Session;
use PDOException;
use RuntimeException;

final class RegisterController extends AppController
{
    public function index(): void
    {
        $this->renderForm();
    }

    public function register(): void
    {
        Session::start();

        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            Csrf::rotate();
            http_response_code(403);
            $this->renderForm(
                values: [],
                errors: ['form' => 'Your session expired. Please submit the form again.'],
            );

            return;
        }

        try {
            $this->registrationService()->register($_POST);
        } catch (ValidationException $exception) {
            http_response_code(422);
            $this->renderForm($this->submittedValues(), $exception->errors());

            return;
        } catch (PDOException | RuntimeException $exception) {
            error_log('Registration failed: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderForm(
                $this->submittedValues(),
                ['form' => 'We could not create your account right now. Please try again later.'],
            );

            return;
        }

        Csrf::rotate();
        $this->redirect('/login?registered=1');
    }

    /**
     * @param array{name?: string, email?: string} $values
     * @param array<string, string> $errors
     */
    private function renderForm(array $values = [], array $errors = []): void
    {
        $this->render('register', [
            'pageTitle' => 'Register',
            'csrfToken' => Csrf::token(),
            'values' => $values + ['name' => '', 'email' => ''],
            'errors' => $errors,
        ]);
    }

    /**
     * @return array{name: string, email: string}
     */
    private function submittedValues(): array
    {
        return [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ];
    }

    private function registrationService(): RegistrationService
    {
        return new RegistrationService(
            new UserRepository(Connection::fromEnvironment()),
        );
    }
}
