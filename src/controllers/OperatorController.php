<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database\Connection;
use App\Exceptions\ValidationException;
use App\Models\Cabin;
use App\Models\Ferry;
use App\Models\FerryConnection;
use App\Repositories\CabinRepository;
use App\Repositories\FerryConnectionRepository;
use App\Repositories\FerryRepository;
use App\Security\Csrf;
use App\Services\ConnectionService;
use App\Services\FerryService;
use App\Session\Session;
use PDOException;
use RuntimeException;

/**
 * Operator panel: lets a FERRY_OPERATOR account manage its own ferries,
 * cabins and connections. Every query is scoped to the session user.
 */
final class OperatorController extends AppController
{
    public function index(): void
    {
        $this->requireOperator();
        $this->renderPanel();
    }

    public function createFerry(): void
    {
        $this->requireOperator();
        $this->guardPost('/operator');
        if (!$this->guardCsrf()) {
            return;
        }

        try {
            $this->ferryService()->createFerry($_POST, $this->operatorId());
        } catch (ValidationException $exception) {
            $this->renderPanel(errors: $exception->errors(), status: 422);

            return;
        } catch (PDOException | RuntimeException $exception) {
            error_log('Ferry creation failed: ' . $exception->getMessage());
            $this->renderPanel(
                errors: ['form' => 'We could not create the ferry right now. Please try again later.'],
                status: 500,
            );

            return;
        }

        Csrf::rotate();
        $this->redirect('/operator?ferry_created=1');
    }

    public function deleteFerry(int $id): void
    {
        $this->requireOperator();
        $this->guardPost('/operator');
        if (!$this->guardCsrf()) {
            return;
        }

        try {
            $deleted = $this->ferryService()->deleteFerry($id, $this->operatorId());
        } catch (PDOException | RuntimeException $exception) {
            error_log('Ferry deletion failed: ' . $exception->getMessage());
            $this->renderPanel(
                errors: ['form' => 'We could not delete the ferry right now. Please try again later.'],
                status: 500,
            );

            return;
        }

        Csrf::rotate();
        $this->redirect($deleted ? '/operator?ferry_deleted=1' : '/operator?ferry_deleted=0');
    }

    /**
     * The route placeholder is {id}, and the router passes route parameters
     * as named arguments — so the parameter must be called $id.
     */
    public function createCabin(int $id): void
    {
        $this->requireOperator();
        $this->guardPost('/operator');
        if (!$this->guardCsrf()) {
            return;
        }

        $ferryId = $id;

        try {
            $this->ferryService()->createCabin($_POST, $ferryId, $this->operatorId());
        } catch (ValidationException $exception) {
            $this->renderPanel(errors: $exception->errors(), cabinFerryId: $ferryId, status: 422);

            return;
        } catch (PDOException | RuntimeException $exception) {
            error_log('Cabin creation failed: ' . $exception->getMessage());
            $this->renderPanel(
                errors: ['form' => 'We could not create the cabin right now. Please try again later.'],
                cabinFerryId: $ferryId,
                status: 500,
            );

            return;
        }

        Csrf::rotate();
        $this->redirect('/operator?cabin_created=1');
    }

    public function deleteCabin(int $id): void
    {
        $this->requireOperator();
        $this->guardPost('/operator');
        if (!$this->guardCsrf()) {
            return;
        }

        try {
            $deleted = $this->ferryService()->deleteCabin($id, $this->operatorId());
        } catch (PDOException | RuntimeException $exception) {
            error_log('Cabin deletion failed: ' . $exception->getMessage());
            $this->renderPanel(
                errors: ['form' => 'We could not delete the cabin right now. Please try again later.'],
                status: 500,
            );

            return;
        }

        Csrf::rotate();
        $this->redirect($deleted ? '/operator?cabin_deleted=1' : '/operator?cabin_deleted=0');
    }

    public function createConnection(): void
    {
        $this->requireOperator();
        $this->guardPost('/operator');
        if (!$this->guardCsrf()) {
            return;
        }

        try {
            $this->connectionService()->create($_POST, $this->operatorId());
        } catch (ValidationException $exception) {
            $this->renderPanel(
                errors: $exception->errors(),
                values: $this->submittedConnectionValues(),
                status: 422,
            );

            return;
        } catch (PDOException | RuntimeException $exception) {
            error_log('Connection creation failed: ' . $exception->getMessage());
            $this->renderPanel(
                errors: ['form' => 'We could not create the connection right now. Please try again later.'],
                values: $this->submittedConnectionValues(),
                status: 500,
            );

            return;
        }

        Csrf::rotate();
        $this->redirect('/operator?connection_created=1');
    }

    public function deleteConnection(int $id): void
    {
        $this->requireOperator();
        $this->guardPost('/operator');
        if (!$this->guardCsrf()) {
            return;
        }

        try {
            $deleted = $this->connectionService()->delete($id, $this->operatorId());
        } catch (PDOException | RuntimeException $exception) {
            error_log('Connection deletion failed: ' . $exception->getMessage());
            $this->renderPanel(
                errors: ['form' => 'We could not delete the connection right now. Please try again later.'],
                status: 500,
            );

            return;
        }

        Csrf::rotate();
        $this->redirect($deleted ? '/operator?connection_deleted=1' : '/operator?connection_deleted=0');
    }

    /**
     * @param array<string, string> $errors
     * @param array{ferry_id?: string, departure_port?: string, arrival_port?: string,
     *              departure_date?: string, departure_time?: string,
     *              arrival_time?: string, price?: string} $values
     * @param int|null $cabinFerryId ferry whose cabin form should show the errors
     */
    private function renderPanel(
        array $errors = [],
        array $values = [],
        int $status = 200,
        ?int $cabinFerryId = null,
    ): void {
        http_response_code($status);

        $operatorId = $this->operatorId();

        /** @var list<Ferry> $ferries */
        $ferries = $this->ferryRepository()->findAllByOperator($operatorId);

        /** @var array<int, list<Cabin>> $cabins grouped by ferry id */
        $cabins = $this->cabinRepository()->findAllByOperator($operatorId);

        /** @var list<FerryConnection> $connections */
        $connections = $this->connectionRepository()->findAllByOperator($operatorId);

        $this->render('operator', [
            'pageTitle' => 'Operator panel',
            'csrfToken' => Csrf::token(),
            'ferries' => $ferries,
            'cabins' => $cabins,
            'connections' => $connections,
            'errors' => $errors,
            'values' => $values,
            'cabinFerryId' => $cabinFerryId,
            'ferryCreated' => ($_GET['ferry_created'] ?? null) === '1',
            'ferryDeleted' => $this->flag('ferry_deleted'),
            'cabinCreated' => ($_GET['cabin_created'] ?? null) === '1',
            'cabinDeleted' => $this->flag('cabin_deleted'),
            'connectionCreated' => ($_GET['connection_created'] ?? null) === '1',
            'connectionDeleted' => $this->flag('connection_deleted'),
        ]);
    }

    /**
     * null = no deletion attempted, true/false = outcome of the last one.
     */
    private function flag(string $parameter): ?bool
    {
        $value = $_GET[$parameter] ?? null;

        return $value === null ? null : $value === '1';
    }

    /**
     * @return array{ferry_id: string, departure_port: string, arrival_port: string,
     *               departure_date: string, departure_time: string,
     *               arrival_time: string, price: string}
     */
    private function submittedConnectionValues(): array
    {
        return [
            'ferry_id' => (string) ($_POST['ferry_id'] ?? ''),
            'departure_port' => trim((string) ($_POST['departure_port'] ?? '')),
            'arrival_port' => trim((string) ($_POST['arrival_port'] ?? '')),
            'departure_date' => trim((string) ($_POST['departure_date'] ?? '')),
            'departure_time' => trim((string) ($_POST['departure_time'] ?? '')),
            'arrival_time' => trim((string) ($_POST['arrival_time'] ?? '')),
            'price' => trim((string) ($_POST['price'] ?? '')),
        ];
    }

    private function guardPost(string $location): void
    {
        if (!$this->isPost()) {
            $this->redirect($location);
        }
    }

    /**
     * Renders the panel with a session-expired message and returns false
     * when the CSRF token is missing or no longer valid.
     */
    private function guardCsrf(): bool
    {
        if ($this->isCsrfTokenValid($_POST['csrf_token'] ?? null)) {
            return true;
        }

        Csrf::rotate();
        $this->renderPanel(
            errors: ['form' => 'Your session expired. Please submit the form again.'],
            status: 403,
        );

        return false;
    }

    private function operatorId(): int
    {
        return (int) Session::get('user_id');
    }

    private function database(): Connection
    {
        return Connection::fromEnvironment();
    }

    private function ferryRepository(): FerryRepository
    {
        return new FerryRepository($this->database());
    }

    private function cabinRepository(): CabinRepository
    {
        return new CabinRepository($this->database());
    }

    private function connectionRepository(): FerryConnectionRepository
    {
        return new FerryConnectionRepository($this->database());
    }

    private function ferryService(): FerryService
    {
        return new FerryService($this->ferryRepository(), $this->cabinRepository());
    }

    private function connectionService(): ConnectionService
    {
        return new ConnectionService($this->connectionRepository(), $this->ferryRepository());
    }
}
