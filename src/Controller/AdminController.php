<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Administrace – dostupná jen přihlášeným uživatelům.
 */
final class AdminController extends Controller
{
    public function dashboard(): string
    {
        $this->requireLogin();

        return $this->render('admin/dashboard', [
            'title' => 'Administrace',
            'user' => $this->auth()->user(),
        ]);
    }
}
