<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\CsvBookReader;
use App\Service\ImportException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class CsvBookReaderTest extends TestCase
{
    private CsvBookReader $reader;

    protected function setUp(): void
    {
        $this->reader = new CsvBookReader();
    }

    #[TestDox('CSV z českého Excelu (středník) se přečte podle záhlaví')]
    public function testSemicolonWithHeader(): void
    {
        $books = $this->reader->parse("Název;Autor;Rok vydání\nKrakatit;Karel Čapek;1924\n");

        self::assertSame([['title' => 'Krakatit', 'author' => 'Karel Čapek', 'year_published' => '1924']], $books);
    }

    #[TestDox('Oddělovač čárka i tabulátor se pozná automaticky')]
    public function testOtherDelimiters(): void
    {
        $comma = $this->reader->parse("Nazev,Autor,Rok\nKrakatit,Karel Čapek,1924");
        $tab = $this->reader->parse("Nazev\tAutor\tRok\nKrakatit\tKarel Čapek\t1924");

        self::assertSame('Karel Čapek', $comma[0]['author']);
        self::assertSame('Karel Čapek', $tab[0]['author']);
    }

    #[TestDox('Na pořadí sloupců, diakritice a velikosti písmen v záhlaví nezáleží')]
    public function testColumnOrderAndHeaderVariants(): void
    {
        $books = $this->reader->parse("ROK_VYDANI;autor;NÁZEV;Poznámka\n1924;Karel Čapek;Krakatit;ignoruje se\n");

        self::assertSame(['year_published' => '1924', 'author' => 'Karel Čapek', 'title' => 'Krakatit'], $books[0]);
    }

    #[TestDox('Soubor v kódování Windows-1250 (starší Excel) se převede do UTF-8')]
    public function testWindows1250(): void
    {
        $content = (string) iconv('UTF-8', 'CP1250', "Název;Autor;Rok\nBabička;Božena Němcová;1855\n");

        $books = $this->reader->parse($content);

        self::assertSame('Babička', $books[0]['title']);
        self::assertSame('Božena Němcová', $books[0]['author']);
    }

    #[TestDox('BOM na začátku souboru (Excel „CSV UTF-8“) nevadí')]
    public function testBom(): void
    {
        $books = $this->reader->parse("\xEF\xBB\xBFNázev;Autor;Rok\nKrakatit;Karel Čapek;1924");

        self::assertSame('Krakatit', $books[0]['title']);
    }

    #[TestDox('Text v uvozovkách může obsahovat oddělovač i zalomení řádku')]
    public function testQuotedValues(): void
    {
        $books = $this->reader->parse("Název;Autor;Rok;Anotace\n\"Válka; s mloky\";Karel Čapek;1936;\"První odstavec.\n\nDruhý.\"\n");

        self::assertSame('Válka; s mloky', $books[0]['title']);
        self::assertSame("První odstavec.\n\nDruhý.", $books[0]['annotation']);
    }

    #[TestDox('Prázdné řádky se přeskočí')]
    public function testEmptyRowsAreSkipped(): void
    {
        $books = $this->reader->parse("Název;Autor;Rok\n\n;;\nKrakatit;Karel Čapek;1924\n\n");

        self::assertCount(1, $books);
    }

    #[TestDox('Bez záhlaví se použije pořadí Název, Autor, Rok vydání')]
    public function testWithoutHeader(): void
    {
        $books = $this->reader->parse("Krakatit;Karel Čapek;1924\nMáj;Karel Hynek Mácha;1836");

        self::assertSame(['title' => 'Máj', 'author' => 'Karel Hynek Mácha', 'year_published' => '1836'], $books[1]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFiles(): iterable
    {
        yield 'prázdný soubor' => ['  ', 'Soubor je prázdný.'];
        yield 'chybí sloupec rok' => ["Název;Autor\nKrakatit;Karel Čapek", 'chybí sloupec Rok vydání'];
        yield 'jen záhlaví' => ['Název;Autor;Rok', 'jen záhlaví'];
        yield 'nepoznané sloupce' => ["a;b;c\nx;y;z", 'Nepodařilo se poznat sloupce'];
    }

    #[DataProvider('invalidFiles')]
    #[TestDox('Soubor, který nejde přečíst ($_dataName), skončí srozumitelnou chybou')]
    public function testInvalidFiles(string $content, string $message): void
    {
        $this->expectException(ImportException::class);
        $this->expectExceptionMessage($message);

        $this->reader->parse($content);
    }

    #[TestDox('Vzorový CSV soubor ke stažení jde přečíst')]
    public function testSampleFile(): void
    {
        $books = $this->reader->parse((string) file_get_contents(__DIR__ . '/../../public/downloads/vzor-import-knih.csv'));

        self::assertCount(3, $books);
        self::assertSame('Alois Jirásek', $books[0]['author']);
    }
}
