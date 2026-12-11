<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Core\Database;
use App\Repository\BookRepository;
use App\Service\BookImporter;
use App\Service\CsvBookReader;
use App\Service\ImportException;
use App\Service\ImportResult;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Import běží proti SQLite databázi v paměti – testy tak ověří i skutečné
 * SQL dotazy repozitáře (vložení, kontrola duplicit, transakce) bez MariaDB.
 */
final class BookImporterTest extends TestCase
{
    private Database $db;
    private BookImporter $importer;

    protected function setUp(): void
    {
        $this->db = new Database('sqlite::memory:', '', '');

        // Stejné sloupce jako v docker/db/01-schema.sql; NOCASE odpovídá
        // porovnávání bez ohledu na velikost písmen v MariaDB
        $this->db->pdo()->exec(
            'CREATE TABLE books (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title VARCHAR(255) NOT NULL COLLATE NOCASE,
                author VARCHAR(255) NOT NULL COLLATE NOCASE,
                year_published INTEGER NOT NULL,
                annotation TEXT NULL,
                rating INTEGER NULL,
                genre VARCHAR(100) NULL,
                isbn VARCHAR(17) NULL,
                pages INTEGER NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (title, author)
            )'
        );

        $this->importer = new BookImporter(new BookRepository($this->db));
    }

    /**
     * @param list<mixed> $books
     */
    private function json(array $books): string
    {
        return json_encode($books, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function countBooks(): int
    {
        return (int) $this->db->pdo()->query('SELECT COUNT(*) FROM books')->fetchColumn();
    }

    // --- Čtení souboru ---------------------------------------------------

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFiles(): iterable
    {
        yield 'prázdný soubor' => ['   ', 'Soubor je prázdný.'];
        yield 'neplatný JSON' => ['[{"title": "A",}]', 'Soubor není platný JSON'];
        yield 'jedna kniha místo seznamu' => ['{"title": "A", "author": "B"}', 'Soubor musí obsahovat seznam knih'];
        yield 'text místo seznamu' => ['"knihy"', 'Soubor musí obsahovat seznam knih'];
        yield 'prázdný seznam' => ['[]', 'Soubor neobsahuje žádné knihy.'];
        yield 'prázdný seznam pod klíčem books' => ['{"books": []}', 'Soubor neobsahuje žádné knihy.'];
    }

    #[DataProvider('invalidFiles')]
    #[TestDox('Soubor, který nejde importovat ($_dataName), skončí srozumitelnou chybou')]
    public function testInvalidFile(string $json, string $message): void
    {
        $this->expectException(ImportException::class);
        $this->expectExceptionMessage($message);

        $this->importer->parse($json);
    }

    #[TestDox('Příliš mnoho knih najednou se odmítne')]
    public function testTooManyBooks(): void
    {
        $this->expectException(ImportException::class);
        $this->expectExceptionMessage('najednou lze importovat nejvýše 1000');

        $this->importer->parse($this->json(array_fill(0, BookImporter::MAX_BOOKS + 1, [])));
    }

    #[TestDox('Seznam knih může být i pod klíčem "books" a soubor může začínat znakem BOM')]
    public function testAlternativeFormats(): void
    {
        $books = [['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915]];

        self::assertSame($books, $this->importer->parse($this->json(['books' => $books])));
        self::assertSame($books, $this->importer->parse("\xEF\xBB\xBF" . $this->json($books)));
    }

    // --- Import ----------------------------------------------------------

    #[TestDox('Platné knihy se uloží do databáze včetně nepovinných údajů')]
    public function testImportsValidBooks(): void
    {
        $result = $this->importer->importJson($this->json([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915, 'rating' => 4, 'isbn' => '978-0-306-40615-7'],
            ['title' => 'Máj', 'author' => 'Karel Hynek Mácha', 'year_published' => 1836],
        ]));

        self::assertCount(2, $result->imported);
        self::assertSame([], $result->skipped);
        self::assertSame([], $result->errors);
        self::assertSame(2, $this->countBooks());

        $row = $this->db->pdo()->query("SELECT * FROM books WHERE title = 'Krysař'")->fetch();
        self::assertSame(4, (int) $row['rating']);
        self::assertSame('9780306406157', $row['isbn']);
    }

    #[TestDox('Opakovaný import knihy nezdvojí – už nahrané knihy se přeskočí')]
    public function testReimportSkipsExistingBooks(): void
    {
        $json = $this->json([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915],
            ['title' => 'Máj', 'author' => 'Karel Hynek Mácha', 'year_published' => 1836],
        ]);

        $this->importer->importJson($json);
        $second = $this->importer->importJson($json);

        self::assertSame([], $second->imported);
        self::assertSame([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk'],
            ['title' => 'Máj', 'author' => 'Karel Hynek Mácha'],
        ], $second->skipped);
        self::assertSame(2, $this->countBooks());
    }

    #[TestDox('Duplicita se pozná i při jiné velikosti písmen a mezerách navíc')]
    public function testDuplicateDetectionIgnoresCaseAndSpaces(): void
    {
        $result = $this->importer->importJson($this->json([
            ['title' => 'Krysar', 'author' => 'Viktor Dyk', 'year_published' => 1915],
            ['title' => '  KRYSAR ', 'author' => 'viktor   dyk', 'year_published' => 1915],
        ]));

        self::assertCount(1, $result->imported);
        self::assertCount(1, $result->skipped);
        self::assertSame(1, $this->countBooks());
    }

    #[TestDox('Chybná kniha import nezastaví – ostatní se nahrají a chyba má pořadí v souboru')]
    public function testInvalidBooksAreReported(): void
    {
        $result = $this->importer->importJson($this->json([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915],
            ['title' => 'Bez autora', 'year_published' => 3000],
            'text místo knihy',
            ['author' => 'Neznámý'],
            ['title' => 'Máj', 'author' => 'Karel Hynek Mácha', 'year_published' => 1836],
        ]));

        self::assertCount(2, $result->imported);
        self::assertSame(2, $this->countBooks());

        self::assertSame([2, 3, 4], array_column($result->errors, 'position'));
        self::assertSame('Kniha č. 2 „Bez autora“', $result->errors[0]['label']);
        self::assertSame(
            ['Zadejte autora knihy.', sprintf('Rok vydání musí být mezi 1000 a %s.', date('Y'))],
            $result->errors[0]['messages'],
        );
        self::assertSame('Kniha č. 3', $result->errors[1]['label']);
        self::assertSame('Kniha č. 4', $result->errors[2]['label']);
    }

    #[TestDox('Při chybě databáze se nenahraje nic (transakce) a import jde zopakovat')]
    public function testDatabaseFailureRollsBack(): void
    {
        // Simulovaný výpadek: vložení třetí knihy selže chybou databáze
        $this->db->pdo()->exec(
            "CREATE TRIGGER simulated_failure BEFORE INSERT ON books WHEN NEW.title = 'Výpadek'
             BEGIN INSERT INTO missing_table VALUES (1); END"
        );

        try {
            $this->importer->importJson($this->json([
                ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915],
                ['title' => 'Máj', 'author' => 'Karel Hynek Mácha', 'year_published' => 1836],
                ['title' => 'Výpadek', 'author' => 'Test', 'year_published' => 2000],
            ]));
            self::fail('Chyba databáze se měla propsat ven.');
        } catch (PDOException) {
            self::assertSame(0, $this->countBooks());
        }

        // Po odstranění příčiny proběhne stejný import celý
        $this->db->pdo()->exec('DROP TRIGGER simulated_failure');
        $result = $this->importer->importJson($this->json([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915],
            ['title' => 'Výpadek', 'author' => 'Test', 'year_published' => 2000],
        ]));

        self::assertCount(2, $result->imported);
        self::assertSame(2, $this->countBooks());
    }

    #[TestDox('Náhled před importem spočítá nové, existující a chybné knihy')]
    public function testPreview(): void
    {
        $this->importer->importJson($this->json([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915],
        ]));

        $items = $this->importer->parse($this->json([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915],
            ['title' => 'Máj', 'author' => 'Karel Hynek Mácha', 'year_published' => 1836],
            ['title' => 'máj', 'author' => 'Karel Hynek Mácha', 'year_published' => 1836],
            ['title' => 'Bez roku', 'author' => 'X'],
            42,
        ]));

        self::assertSame(
            ['total' => 5, 'new' => 1, 'existing' => 2, 'invalid' => 2],
            $this->importer->preview($items),
        );
        // Náhled nic neukládá
        self::assertSame(1, $this->countBooks());
    }

    #[TestDox('Náhled ukáže u každé knihy, zda je nová, už v evidenci, nebo má chybu')]
    public function testAnalyze(): void
    {
        $this->importer->importJson($this->json([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => 1915],
        ]));

        $rows = $this->importer->analyze([
            ['title' => 'Krysař', 'author' => 'Viktor Dyk', 'year_published' => '1915'],
            ['title' => 'Máj', 'author' => 'Karel Hynek Mácha', 'year_published' => '1836'],
            ['title' => 'Bez autora', 'year_published' => '2000'],
        ]);

        self::assertSame(['existing', 'new', 'invalid'], array_column($rows, 'status'));
        self::assertSame([1, 2, 3], array_column($rows, 'position'));
        self::assertSame(['Zadejte autora knihy.'], $rows[2]['messages']);
        self::assertSame('1836', $rows[1]['year']);
        // Náhled nic neukládá
        self::assertSame(1, $this->countBooks());
    }

    #[TestDox('Knihy z CSV projdou stejným importem jako JSON')]
    public function testCsvItemsImport(): void
    {
        $items = (new CsvBookReader())->parse("Název;Autor;Rok vydání;Hodnocení\nKrakatit;Karel Čapek;1924;4\n");

        $result = $this->importer->import($items);

        self::assertCount(1, $result->imported);
        self::assertSame(4, (int) $this->db->pdo()->query("SELECT rating FROM books WHERE title = 'Krakatit'")->fetchColumn());
    }

    #[TestDox('Připravený soubor data/books.json je platný a obsahuje knihy bez duplicit')]
    public function testPreparedFileIsValid(): void
    {
        $json = (string) file_get_contents(__DIR__ . '/../../data/books.json');
        $result = $this->importer->importJson($json);

        self::assertSame([], $result->errors);
        self::assertSame([], $result->skipped);
        self::assertGreaterThanOrEqual(20, count($result->imported));
    }

    #[TestDox('Vzorový soubor ke stažení jde naimportovat bez chyb')]
    public function testSampleFileIsValid(): void
    {
        $json = (string) file_get_contents(__DIR__ . '/../../public/downloads/vzor-import-knih.json');
        $result = $this->importer->importJson($json);

        self::assertSame([], $result->errors);
        self::assertCount(3, $result->imported);
    }

    #[TestDox('Výsledek importu přežije uložení do session (převod na pole a zpět)')]
    public function testResultRoundTrip(): void
    {
        $result = new ImportResult(
            [['title' => 'Krysař', 'author' => 'Viktor Dyk']],
            [['title' => 'Máj', 'author' => 'Karel Hynek Mácha']],
            [['position' => 3, 'label' => 'Kniha č. 3', 'messages' => ['Zadejte název knihy.']]],
        );

        $restored = ImportResult::fromArray(unserialize(serialize($result->toArray())));

        self::assertEquals($result, $restored);
        self::assertSame(3, $restored->total());
    }
}
