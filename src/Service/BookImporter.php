<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\BookRepository;
use JsonException;
use PDOException;

/**
 * Import knih z JSON nebo CSV souboru (CSV čte CsvBookReader).
 *
 * - Každá kniha prochází stejnou kontrolou jako formulář (BookValidator).
 * - Kniha se stejným názvem a autorem, jaká už v evidenci je, se přeskočí.
 *   Import jde proto spustit opakovaně – doplní jen to, co chybí
 *   (např. když správce knihy omylem smaže).
 * - Chybná kniha import nezastaví; ostatní se nahrají a chyba se vypíše
 *   v souhrnu i s pořadím knihy v souboru.
 *
 * Očekávaný formát: pole objektů [{"title": "…", "author": "…", "year_published": 1936, …}],
 * nebo objekt s tímto polem pod klíčem "books".
 */
final class BookImporter
{
    /** Ochrana proti obřím souborům – import běží v rámci jednoho požadavku */
    public const MAX_BOOKS = 1000;

    private const NOT_A_BOOK = 'Položka není kniha – očekáván objekt ve složených závorkách {…}.';

    public function __construct(
        private readonly BookRepository $books,
        private readonly BookValidator $validator = new BookValidator(),
    ) {
    }

    /**
     * Přečte JSON a vrátí seznam položek ke zpracování.
     *
     * @return list<mixed>
     * @throws ImportException když soubor jako celek není seznam knih
     */
    public function parse(string $json): array
    {
        // Soubory uložené v Poznámkovém bloku mohou začínat neviditelným znakem BOM
        $json = preg_replace('/^\xEF\xBB\xBF/', '', $json) ?? $json;

        if (trim($json) === '') {
            throw new ImportException('Soubor je prázdný.');
        }

        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ImportException(
                'Soubor není platný JSON. Zkontrolujte čárky, uvozovky a závorky, např. v online validátoru JSON.'
            );
        }

        if (is_array($data) && !array_is_list($data) && isset($data['books'])) {
            $data = $data['books'];
        }

        if (!is_array($data) || !array_is_list($data)) {
            throw new ImportException(
                'Soubor musí obsahovat seznam knih v hranatých závorkách: [{"title": "…", "author": "…", "year_published": 1936}].'
            );
        }

        if ($data === []) {
            throw new ImportException('Soubor neobsahuje žádné knihy.');
        }

        if (count($data) > self::MAX_BOOKS) {
            throw new ImportException(sprintf(
                'Soubor obsahuje %d knih, najednou lze importovat nejvýše %d. Rozdělte ho prosím na menší části.',
                count($data),
                self::MAX_BOOKS,
            ));
        }

        return $data;
    }

    /**
     * Přehled před importem: kolik knih je nových, kolik už v evidenci je a kolik má chyby.
     *
     * @param list<mixed> $items výstup parse()
     * @return array{total: int, new: int, existing: int, invalid: int}
     */
    public function preview(array $items): array
    {
        return ['total' => count($items)] + self::countStatuses($this->analyze($items));
    }

    /**
     * Spočítá knihy v náhledu podle stavu.
     *
     * @param list<array{status: string}> $rows výstup analyze()
     * @return array{new: int, existing: int, invalid: int}
     */
    public static function countStatuses(array $rows): array
    {
        $counts = array_count_values(array_column($rows, 'status'));

        return [
            'new' => $counts['new'] ?? 0,
            'existing' => $counts['existing'] ?? 0,
            'invalid' => $counts['invalid'] ?? 0,
        ];
    }

    /**
     * Náhled každé knihy před importem – co se s ní stane, aniž by se cokoli uložilo.
     *
     * @param list<mixed> $items výstup parse() nebo CsvBookReader::parse()
     * @return list<array{position: int, title: string, author: string, year: string,
     *                    status: 'new'|'existing'|'invalid', messages: list<string>}>
     */
    public function analyze(array $items): array
    {
        $rows = [];
        $seen = [];

        foreach ($items as $index => $item) {
            $row = [
                'position' => $index + 1,
                'title' => '',
                'author' => '',
                'year' => '',
                'status' => 'invalid',
                'messages' => [],
            ];

            if (!is_array($item) || array_is_list($item)) {
                $row['messages'] = [self::NOT_A_BOOK];
                $rows[] = $row;
                continue;
            }

            $result = $this->validator->validate($item);
            $row['title'] = $result->data['title'];
            $row['author'] = $result->data['author'];
            $row['year'] = $this->displayValue($item['year_published'] ?? '');

            if (!$result->isValid()) {
                $row['messages'] = array_values($result->errors);
                $rows[] = $row;
                continue;
            }

            // Stejná kniha uvedená v souboru dvakrát se nahraje jen jednou
            $key = $this->duplicateKey($result->data);
            $exists = isset($seen[$key])
                || $this->books->existsByTitleAndAuthor($result->data['title'], $result->data['author']);
            $row['status'] = $exists ? 'existing' : 'new';
            $seen[$key] = true;
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Nahraje knihy do evidence. Vše běží v jedné transakci – při výpadku
     * databáze se nenahraje nic a import jde bezpečně zopakovat.
     *
     * @param list<mixed> $items výstup parse() nebo CsvBookReader::parse()
     */
    public function import(array $items): ImportResult
    {
        return $this->books->transaction(function () use ($items): ImportResult {
            $imported = [];
            $skipped = [];
            $errors = [];

            foreach ($items as $index => $item) {
                $position = $index + 1;

                if (!is_array($item) || array_is_list($item)) {
                    $errors[] = [
                        'position' => $position,
                        'label' => sprintf('Kniha č. %d', $position),
                        'messages' => [self::NOT_A_BOOK],
                    ];
                    continue;
                }

                $result = $this->validator->validate($item);
                $book = $result->data;

                if (!$result->isValid()) {
                    $errors[] = [
                        'position' => $position,
                        'label' => $this->label($book, $position),
                        'messages' => array_values($result->errors),
                    ];
                    continue;
                }

                $label = ['title' => $book['title'], 'author' => $book['author']];

                if ($this->books->existsByTitleAndAuthor($book['title'], $book['author'])) {
                    $skipped[] = $label;
                    continue;
                }

                try {
                    $this->books->create($book);
                    $imported[] = $label;
                } catch (PDOException $e) {
                    // Unikátní klíč (název + autor): knihu mezitím přidal někdo jiný
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }
                    $skipped[] = $label;
                }
            }

            return new ImportResult($imported, $skipped, $errors);
        });
    }

    /**
     * Pohodlná zkratka: přečte JSON a rovnou ho naimportuje.
     *
     * @throws ImportException
     */
    public function importJson(string $json): ImportResult
    {
        return $this->import($this->parse($json));
    }

    /**
     * Jak knihu pojmenovat v chybovém výpisu – podle názvu, pokud ho má.
     *
     * @param array<string, mixed> $book
     */
    private function label(array $book, int $position): string
    {
        $title = is_string($book['title'] ?? null) ? $book['title'] : '';
        if ($title === '') {
            return sprintf('Kniha č. %d', $position);
        }

        return sprintf('Kniha č. %d „%s“', $position, mb_strimwidth($title, 0, 80, '…'));
    }

    /** Hodnota ze souboru pro zobrazení v náhledu (i když neprošla kontrolou) */
    private function displayValue(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Klíč pro porovnání duplicit – stejně jako databáze nerozlišuje velikost písmen.
     *
     * @param array<string, mixed> $book
     */
    private function duplicateKey(array $book): string
    {
        return mb_strtolower($book['title'] . "\0" . $book['author']);
    }
}
