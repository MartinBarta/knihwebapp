<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Výsledek importu: co se nahrálo, co se přeskočilo a co obsahovalo chyby.
 *
 * Výsledek se po importu uloží do session a zobrazí na stránce importu
 * (Post/Redirect/Get), proto jde převést na pole a zpět.
 *
 * @phpstan-type BookLabel array{title: string, author: string}
 * @phpstan-type BookError array{position: int, label: string, messages: list<string>}
 */
final class ImportResult
{
    /**
     * @param list<BookLabel> $imported nově přidané knihy
     * @param list<BookLabel> $skipped  knihy, které už v evidenci byly
     * @param list<BookError> $errors   knihy s chybou (pořadí v souboru od 1)
     */
    public function __construct(
        public readonly array $imported = [],
        public readonly array $skipped = [],
        public readonly array $errors = [],
    ) {
    }

    public function total(): int
    {
        return count($this->imported) + count($this->skipped) + count($this->errors);
    }

    /**
     * @return array{imported: list<BookLabel>, skipped: list<BookLabel>, errors: list<BookError>}
     */
    public function toArray(): array
    {
        return [
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'errors' => $this->errors,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            array_values($data['imported'] ?? []),
            array_values($data['skipped'] ?? []),
            array_values($data['errors'] ?? []),
        );
    }
}
