<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Database;
use App\Core\View;

/**
 * Společný základ všech controllerů.
 */
abstract class Controller
{
    public function __construct(
        protected readonly View $view,
        protected readonly Database $db,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = []): string
    {
        return $this->view->render($template, $data);
    }
}
