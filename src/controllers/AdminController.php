<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database\Connection;
use App\Exceptions\ValidationException;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Security\Csrf;
use App\Services\OperatorService;
use PDOException;
use RuntimeException;

final class AdminController extends AppController
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->renderPanel();
    }

    public function createOperator(): void
    {
        $this->requireAdmin();

        if (!$this->isPost()) {
            $this->redirect('/admin');
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            Csrf::rotate();
            $this->renderPanel(
                errors: ['form' => 'Your session expired. Please submit the form again.'],
                status: 403,
            );

            return;
        }

        try {
            $this->operatorService()->create($_POST);
        } catch (ValidationException $exception) {
            $this->renderPanel(
                errors: $exception->errors(),
                values: $this->submittedValues(),
                status: 422,
            );

            return;
        } catch (PDOException | RuntimeException $exception) {
            error_log('Operator creation failed: ' . $exception->getMessage());
            $this->renderPanel(
                errors: ['form' => 'We could not create the operator right now. Please try again later.'],
                values: $this->submittedValues(),
                status: 500,
            );

            return;
        }

        Csrf::rotate();
        $this->redirect('/admin?created=1');
    }

    public function deleteOperator(int $id): void
    {
        $this->requireAdmin();

        if (!$this->isPost()) {
            $this->redirect('/admin');
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            Csrf::rotate();
            $this->renderPanel(
                errors: ['form' => 'Your session expired. Please submit the form again.'],
                status: 403,
            );

            return;
        }

        try {
            $deleted = $this->operatorService()->delete($id);
        } catch (PDOException | RuntimeException $exception) {
            error_log('Operator deletion failed: ' . $exception->getMessage());
            $this->renderPanel(
                errors: ['form' => 'We could not delete the operator right now. Please try again later.'],
                status: 500,
            );

            return;
        }

        Csrf::rotate();
        $this->redirect($deleted ? '/admin?deleted=1' : '/admin?deleted=0');
    }

    /**
     * @param array<string, string> $errors
     * @param array{name?: string, email?: string} $values
     */
    private function renderPanel(
        array $errors = [],
        array $values = [],
        int $status = 200,
    ): void {
        http_response_code($status);

        $deletedFlag = $_GET['deleted'] ?? null;

        /** @var list<User> $operators */
        $operators = $this->userRepository()->findAllByRole(OperatorService::ROLE);

        $this->render('admin', [
            'pageTitle' => 'Admin panel',
            'csrfToken' => Csrf::token(),
            'operators' => $operators,
            'errors' => $errors,
            'values' => $values + ['name' => '', 'email' => ''],
            'created' => ($_GET['created'] ?? null) === '1',
            // null = no deletion attempted, true/false = outcome of the last one
            'deleted' => $deletedFlag === null ? null : $deletedFlag === '1',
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

    private function userRepository(): UserRepository
    {
        return new UserRepository(Connection::fromEnvironment());
    }

    private function operatorService(): OperatorService
    {
        return new OperatorService($this->userRepository());
    }
}
