<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/**
 * Vykreslování PHP šablon ze složky templates/.
 * Šablona se vloží do společného layoutu (hlavička, navigace, patička).
 */
final class View
{
    /** @var array<string, mixed> Data dostupná ve všech šablonách */
    private array $shared = [];

    public function __construct(private readonly string $templatesPath)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $content = $this->renderFile($template, $data);

        return $this->renderFile('layout', [...$data, 'content' => $content]);
    }

    /**
     * Malý opakovaně použitelný kousek šablony ze složky templates/partials/.
     * V šabloně: <?= $this->partial('rating', ['rating' => 4]) ?>
     *
     * @param array<string, mixed> $data
     */
    public function partial(string $name, array $data = []): string
    {
        return $this->renderFile('partials/' . $name, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderFile(string $template, array $data): string
    {
        $file = $this->templatesPath . '/' . $template . '.php';

        if (!is_file($file)) {
            throw new RuntimeException("Šablona „{$template}“ neexistuje.");
        }

        extract([...$this->shared, ...$data], EXTR_SKIP);

        ob_start();
        try {
            require $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
