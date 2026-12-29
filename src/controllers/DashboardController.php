<?php

declare(strict_types=1);

namespace App\Controller;

use App\Session\Session;

/**
 * /dashboard nie ma jeszcze własnej strony — dla administratora kończy się
 * przekierowaniem do panelu admina, dla pozostałych użytkowników 404.
 */
final class DashboardController extends AppController
{
    public function index(): void
    {
        if (Session::get('user_role') === 'ADMIN') {
            $this->redirect('/admin');
        }

        http_response_code(404);
        (new DefaultController())->notFound();
    }
}
