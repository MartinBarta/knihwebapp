<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\BookValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class BookValidatorTest extends TestCase
{
    private BookValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new BookValidator();
    }

    /**
     * Platná kniha s povinnými údaji – jednotlivé testy mění jen to, co zkoušejí.
     *
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function book(array $overrides = []): array
    {
        return [
            'title' => 'Válka s mloky',
            'author' => 'Karel Čapek',
            'year_published' => '1936',
            ...$overrides,
        ];
    }

    #[TestDox('Kniha s povinnými údaji je platná a nepovinné údaje jsou NULL')]
    public function testValidMinimalBook(): void
    {
        $result = $this->validator->validate($this->book());

        self::assertTrue($result->isValid());
        self::assertSame([
            'title' => 'Válka s mloky',
            'author' => 'Karel Čapek',
            'year_published' => 1936,
            'genre' => null,
            'rating' => null,
            'pages' => null,
            'isbn' => null,
            'annotation' => null,
        ], $result->data);
    }

    #[TestDox('Prázdný formulář vrátí chybu u všech povinných polí')]
    public function testRequiredFields(): void
    {
        $result = $this->validator->validate([]);

        self::assertFalse($result->isValid());
        self::assertSame([
            'title' => 'Zadejte název knihy.',
            'author' => 'Zadejte autora knihy.',
            'year_published' => 'Zadejte rok vydání.',
        ], $result->errors);
    }

    #[TestDox('Pole jen s mezerami se považuje za nevyplněné')]
    public function testWhitespaceOnlyIsEmpty(): void
    {
        $result = $this->validator->validate($this->book(['title' => "  \t ", 'author' => "\n"]));

        self::assertArrayHasKey('title', $result->errors);
        self::assertArrayHasKey('author', $result->errors);
    }

    #[TestDox('Okrajové mezery se odstraní a více mezer uvnitř se sloučí do jedné')]
    public function testTextIsNormalized(): void
    {
        $result = $this->validator->validate($this->book([
            'title' => '  Válka   s  mloky ',
            'author' => "Karel\tČapek",
            'genre' => '  Sci-fi ',
        ]));

        self::assertSame('Válka s mloky', $result->data['title']);
        self::assertSame('Karel Čapek', $result->data['author']);
        self::assertSame('Sci-fi', $result->data['genre']);
    }

    #[TestDox('Čísla z JSON (int) se přijmou stejně jako text z formuláře')]
    public function testNumbersFromJson(): void
    {
        $result = $this->validator->validate($this->book(['year_published' => 1936, 'rating' => 5, 'pages' => 288]));

        self::assertTrue($result->isValid());
        self::assertSame(1936, $result->data['year_published']);
        self::assertSame(5, $result->data['rating']);
        self::assertSame(288, $result->data['pages']);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalidYears(): iterable
    {
        $nextYear = (int) date('Y') + 1;
        $range = sprintf('Rok vydání musí být mezi 1000 a %d.', $nextYear - 1);

        yield 'text' => ['abc', 'Rok vydání zadejte jako číslo, např. 1936.'];
        yield 'desetinné číslo' => ['1936.5', 'Rok vydání zadejte jako číslo, např. 1936.'];
        yield 'záporné číslo' => ['-1936', 'Rok vydání zadejte jako číslo, např. 1936.'];
        yield 'příliš starý' => ['999', $range];
        yield 'budoucnost' => [(string) $nextYear, $range];
    }

    #[DataProvider('invalidYears')]
    #[TestDox('Neplatný rok vydání ($year) vrátí srozumitelnou chybu')]
    public function testInvalidYear(mixed $year, string $message): void
    {
        $result = $this->validator->validate($this->book(['year_published' => $year]));

        self::assertSame($message, $result->errors['year_published'] ?? null);
    }

    #[TestDox('Rok vydání může být i letošní')]
    public function testCurrentYearIsAllowed(): void
    {
        $result = $this->validator->validate($this->book(['year_published' => date('Y')]));

        self::assertTrue($result->isValid());
    }

    /**
     * @return iterable<string, array{mixed, bool}>
     */
    public static function ratings(): iterable
    {
        yield 'bez hodnocení' => ['', true];
        yield 'nejnižší' => ['1', true];
        yield 'nejvyšší' => ['5', true];
        yield 'nula' => ['0', false];
        yield 'šest' => ['6', false];
        yield 'text' => ['výborná', false];
    }

    #[DataProvider('ratings')]
    #[TestDox('Hodnocení „$rating“ je platné: $valid')]
    public function testRating(mixed $rating, bool $valid): void
    {
        $result = $this->validator->validate($this->book(['rating' => $rating]));

        self::assertSame($valid, $result->isValid());
    }

    #[TestDox('Počet stran musí být celé číslo od 1 do 10 000')]
    public function testPages(): void
    {
        self::assertTrue($this->validator->validate($this->book(['pages' => '10000']))->isValid());
        self::assertFalse($this->validator->validate($this->book(['pages' => '0']))->isValid());
        self::assertFalse($this->validator->validate($this->book(['pages' => '10001']))->isValid());
        self::assertFalse($this->validator->validate($this->book(['pages' => '12a']))->isValid());
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function isbns(): iterable
    {
        yield 'ISBN-13 s pomlčkami' => ['978-0-306-40615-7', '9780306406157'];
        yield 'ISBN-13 s mezerami' => ['978 0 306 40615 7', '9780306406157'];
        yield 'ISBN-10' => ['0-306-40615-2', '0306406152'];
        yield 'ISBN-10 s X na konci' => ['0-8044-2957-x', '080442957X'];
        yield 'špatná kontrolní číslice' => ['978-0-306-40615-8', null];
        yield 'krátké' => ['12345', null];
        yield 'písmena' => ['ABC-DEF', null];
    }

    #[DataProvider('isbns')]
    #[TestDox('ISBN $isbn se uloží jako $expected (null = neplatné)')]
    public function testIsbn(string $isbn, ?string $expected): void
    {
        $result = $this->validator->validate($this->book(['isbn' => $isbn]));

        if ($expected === null) {
            self::assertArrayHasKey('isbn', $result->errors);
        } else {
            self::assertTrue($result->isValid());
            self::assertSame($expected, $result->data['isbn']);
        }
    }

    #[TestDox('Anotace si zachová odstavce, sjednotí konce řádků a odstraní mezery na koncích řádků')]
    public function testAnnotationKeepsParagraphs(): void
    {
        $result = $this->validator->validate($this->book([
            'annotation' => "  První odstavec.   \r\n\r\nDruhý  odstavec.\r\n",
        ]));

        self::assertSame("První odstavec.\n\nDruhý  odstavec.", $result->data['annotation']);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function maxLengths(): iterable
    {
        yield 'název' => ['title', BookValidator::MAX_TITLE_LENGTH];
        yield 'autor' => ['author', BookValidator::MAX_AUTHOR_LENGTH];
        yield 'žánr' => ['genre', BookValidator::MAX_GENRE_LENGTH];
        yield 'anotace' => ['annotation', BookValidator::MAX_ANNOTATION_LENGTH];
    }

    #[DataProvider('maxLengths')]
    #[TestDox('Délka pole $field se počítá ve znacích (i s diakritikou) a má limit')]
    public function testMaxLength(string $field, int $max): void
    {
        // „č“ má v UTF-8 dva bajty – limit se ale počítá ve znacích
        $atLimit = $this->validator->validate($this->book([$field => str_repeat('č', $max)]));
        $overLimit = $this->validator->validate($this->book([$field => str_repeat('č', $max + 1)]));

        self::assertTrue($atLimit->isValid());
        self::assertArrayHasKey($field, $overLimit->errors);
    }

    #[TestDox('Nečekaný typ hodnoty (pole, bool, null) aplikaci neshodí – je to jako nevyplněné pole')]
    public function testUnexpectedTypes(): void
    {
        $result = $this->validator->validate([
            'title' => ['Válka s mloky'],
            'author' => true,
            'year_published' => null,
        ]);

        self::assertSame(['title', 'author', 'year_published'], array_keys($result->errors));
    }

    #[TestDox('Neplatné UTF-8 se nahradí znakem „?“, aby ho šlo bezpečně uložit')]
    public function testInvalidUtf8IsScrubbed(): void
    {
        $result = $this->validator->validate($this->book(['title' => "Válka \xC3\x28 mloky"]));

        self::assertTrue($result->isValid());
        self::assertTrue(mb_check_encoding($result->data['title'], 'UTF-8'));
    }

    #[TestDox('Hlášky pro kontrolu v prohlížeči jsou stejné jako hlášky validátoru')]
    public function testMessagesAreShared(): void
    {
        $messages = BookValidator::messages();
        $result = $this->validator->validate(['year_published' => 'abc', 'isbn' => '123']);

        self::assertSame($messages['title.required'], $result->errors['title']);
        self::assertSame($messages['year_published.integer'], $result->errors['year_published']);
        self::assertSame($messages['isbn.invalid'], $result->errors['isbn']);
    }
}
