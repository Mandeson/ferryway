<?php

declare(strict_types=1);

namespace App\Controller;

use App\Session\Session;

/**
 * /dashboard has no page of its own yet: admins are forwarded to the admin
 * panel, ferry operators to the operator panel and everyone else gets 404.
 */
final class DashboardController extends AppController
{
    public function index(): void
    {
        $role = Session::get('user_role');

        if ($role === 'ADMIN') {
            $this->redirect('/admin');
        }

        if ($role === 'FERRY_OPERATOR') {
            $this->redirect('/operator');
        }

        http_response_code(404);
        (new DefaultController())->notFound();
    }
}
