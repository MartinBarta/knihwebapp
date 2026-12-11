<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Čte seznam knih z CSV souboru – typicky tabulky uložené z Excelu.
 *
 * Uživatel tak nemusí psát JSON: stačí tabulka se záhlavím (Název, Autor,
 * Rok vydání…) v libovolném pořadí sloupců. Čtečka si poradí s tím, jak
 * CSV ukládá český Excel – středník jako oddělovač a kódování Windows-1250.
 *
 * Výstupem jsou položky se stejnými klíči jako v JSON importu, takže je dál
 * zpracuje BookImporter se stejnou kontrolou jako formulář.
 */
final class CsvBookReader
{
    /**
     * Názvy sloupců, které čtečka pozná. Porovnávají se bez diakritiky,
     * mezer a velikosti písmen („Rok vydání“ = „rok_vydani“ = „ROK VYDANI“).
     */
    private const COLUMNS = [
        'title' => ['nazev', 'nazevknihy', 'kniha', 'titul', 'title'],
        'author' => ['autor', 'autorknihy', 'spisovatel', 'author'],
        'year_published' => ['rok', 'rokvydani', 'vydano', 'year', 'yearpublished'],
        'genre' => ['zanr', 'genre'],
        'rating' => ['hodnoceni', 'hvezdicky', 'rating'],
        'pages' => ['pocetstran', 'strany', 'stran', 'pages'],
        'isbn' => ['isbn'],
        'annotation' => ['anotace', 'popis', 'annotation', 'description'],
    ];

    /** Pořadí sloupců, když soubor záhlaví nemá */
    private const DEFAULT_ORDER = ['title', 'author', 'year_published', 'genre', 'rating', 'pages', 'isbn', 'annotation'];

    private const REQUIRED = ['title' => 'Název', 'author' => 'Autor', 'year_published' => 'Rok vydání'];

    /**
     * @return list<array<string, string>> knihy s klíči title, author, year_published…
     * @throws ImportException když soubor jako celek nejde přečíst
     */
    public function parse(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (trim($content) === '') {
            throw new ImportException('Soubor je prázdný.');
        }

        // Český Excel ukládá CSV v kódování Windows-1250, ne v UTF-8
        if (!mb_check_encoding($content, 'UTF-8')) {
            // mbstring kódování Windows-1250 nezná, převod zajistí iconv
            $converted = iconv('CP1250', 'UTF-8//IGNORE', $content);
            $content = $converted !== false ? $converted : mb_scrub($content, 'UTF-8');
        }

        $rows = $this->readRows($content, $this->detectDelimiter($content));
        if ($rows === []) {
            throw new ImportException('Soubor neobsahuje žádné knihy.');
        }

        $columns = $this->columnsFromHeader($rows[0]);
        if ($columns !== null) {
            array_shift($rows);
        } elseif ($this->looksLikeBook($rows[0])) {
            // Bez záhlaví: sloupce v pořadí Název, Autor, Rok vydání, …
            $columns = array_slice(self::DEFAULT_ORDER, 0, count($rows[0]));
        } else {
            throw new ImportException(
                'Nepodařilo se poznat sloupce. První řádek souboru má obsahovat jejich názvy, '
                . 'např. Název;Autor;Rok vydání – stáhněte si vzorový soubor.'
            );
        }

        $missing = array_diff_key(self::REQUIRED, array_flip(array_filter($columns)));
        if ($missing !== []) {
            throw new ImportException(sprintf(
                'V souboru chybí %s %s. Doplňte do prvního řádku název sloupce.',
                count($missing) === 1 ? 'sloupec' : 'sloupce',
                implode(', ', $missing),
            ));
        }

        if ($rows === []) {
            throw new ImportException('Soubor neobsahuje žádné knihy, jen záhlaví.');
        }

        if (count($rows) > BookImporter::MAX_BOOKS) {
            throw new ImportException(sprintf(
                'Soubor obsahuje %d knih, najednou lze importovat nejvýše %d. Rozdělte ho prosím na menší části.',
                count($rows),
                BookImporter::MAX_BOOKS,
            ));
        }

        return array_map(
            static function (array $row) use ($columns): array {
                $book = [];
                foreach ($columns as $index => $key) {
                    if ($key !== null) {
                        $book[$key] = trim((string) ($row[$index] ?? ''));
                    }
                }

                return $book;
            },
            $rows,
        );
    }

    /**
     * Oddělovač podle prvního řádku: středník (český Excel), čárka, nebo tabulátor.
     */
    private function detectDelimiter(string $content): string
    {
        $firstLine = strtok($content, "\r\n") ?: '';
        $counts = [
            ';' => substr_count($firstLine, ';'),
            ',' => substr_count($firstLine, ','),
            "\t" => substr_count($firstLine, "\t"),
        ];
        arsort($counts);

        return reset($counts) > 0 ? (string) array_key_first($counts) : ';';
    }

    /**
     * Řádky CSV bez úplně prázdných řádků. Hodnoty v uvozovkách mohou
     * obsahovat oddělovač i zalomení řádku (např. anotace s odstavci).
     *
     * @return list<list<string>>
     */
    private function readRows(string $content, string $delimiter): array
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $row = array_map(static fn ($cell) => (string) $cell, $row);
            if (implode('', array_map('trim', $row)) !== '') {
                $rows[] = $row;
            }
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Pozná sloupce podle záhlaví. Vrací pozici sloupce → klíč knihy
     * (null pro sloupce, které aplikace nezná), nebo null, když první
     * řádek záhlaví není.
     *
     * @param list<string> $header
     * @return array<int, string|null>|null
     */
    private function columnsFromHeader(array $header): ?array
    {
        $columns = [];
        $recognized = 0;

        foreach ($header as $index => $name) {
            $columns[$index] = null;
            $normalized = $this->normalize($name);
            foreach (self::COLUMNS as $key => $aliases) {
                if (in_array($normalized, $aliases, true) && !in_array($key, $columns, true)) {
                    $columns[$index] = $key;
                    $recognized++;
                    break;
                }
            }
        }

        return $recognized >= 2 ? $columns : null;
    }

    /**
     * Řádek bez záhlaví vypadá jako kniha, když má ve třetím sloupci rok.
     *
     * @param list<string> $row
     */
    private function looksLikeBook(array $row): bool
    {
        return count($row) >= 3 && preg_match('/^\s*\d{3,4}\s*$/', $row[2]) === 1;
    }

    /**
     * „Rok vydání“ → „rokvydani“: malá písmena, bez diakritiky a bez mezer.
     */
    private function normalize(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = strtr($name, [
            'á' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ň' => 'n',
            'ó' => 'o', 'ř' => 'r', 'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u', 'ý' => 'y', 'ž' => 'z',
        ]);

        return preg_replace('/[^a-z0-9]/', '', $name) ?? '';
    }
}
