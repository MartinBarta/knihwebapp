<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Kontrola údajů o knize. Používá ho formulář pro přidání knihy i import
 * z JSON souboru, takže pravidla platí všude stejně.
 *
 * Hlášky jsou psané tak, aby uživatel věděl, co přesně má opravit.
 */
final class BookValidator
{
    public const MIN_YEAR = 1000;
    public const MAX_TITLE_LENGTH = 255;
    public const MAX_AUTHOR_LENGTH = 255;
    public const MAX_GENRE_LENGTH = 100;
    public const MAX_ANNOTATION_LENGTH = 5000;
    public const MAX_PAGES = 10000;

    /**
     * @param array<string, mixed> $input např. $_POST nebo jedna kniha z JSON
     */
    public function validate(array $input): ValidationResult
    {
        $data = [];
        $errors = [];

        // Název a autor – povinné
        $data['title'] = $this->text($input['title'] ?? null);
        if ($data['title'] === '') {
            $errors['title'] = 'Zadejte název knihy.';
        } elseif (mb_strlen($data['title']) > self::MAX_TITLE_LENGTH) {
            $errors['title'] = sprintf('Název může mít nejvýše %d znaků.', self::MAX_TITLE_LENGTH);
        }

        $data['author'] = $this->text($input['author'] ?? null);
        if ($data['author'] === '') {
            $errors['author'] = 'Zadejte autora knihy.';
        } elseif (mb_strlen($data['author']) > self::MAX_AUTHOR_LENGTH) {
            $errors['author'] = sprintf('Jméno autora může mít nejvýše %d znaků.', self::MAX_AUTHOR_LENGTH);
        }

        // Rok vydání – povinný, nesmí být v budoucnosti
        $currentYear = (int) date('Y');
        $year = $this->text($input['year_published'] ?? null);
        $data['year_published'] = ctype_digit($year) ? (int) $year : null;
        if ($year === '') {
            $errors['year_published'] = 'Zadejte rok vydání.';
        } elseif ($data['year_published'] === null) {
            $errors['year_published'] = 'Rok vydání zadejte jako číslo, např. 1936.';
        } elseif ($data['year_published'] < self::MIN_YEAR || $data['year_published'] > $currentYear) {
            $errors['year_published'] = sprintf('Rok vydání musí být mezi %d a %d.', self::MIN_YEAR, $currentYear);
        }

        // Nepovinné údaje – prázdná hodnota se uloží jako NULL
        $data['genre'] = $this->optionalText($input['genre'] ?? null);
        if ($data['genre'] !== null && mb_strlen($data['genre']) > self::MAX_GENRE_LENGTH) {
            $errors['genre'] = sprintf('Žánr může mít nejvýše %d znaků.', self::MAX_GENRE_LENGTH);
        }

        $rating = $this->text($input['rating'] ?? null);
        $data['rating'] = $rating === '' ? null : (ctype_digit($rating) ? (int) $rating : -1);
        if ($data['rating'] !== null && ($data['rating'] < 1 || $data['rating'] > 5)) {
            $errors['rating'] = 'Hodnocení musí být číslo od 1 do 5.';
        }

        $pages = $this->text($input['pages'] ?? null);
        $data['pages'] = $pages === '' ? null : (ctype_digit($pages) ? (int) $pages : -1);
        if ($data['pages'] !== null && ($data['pages'] < 1 || $data['pages'] > self::MAX_PAGES)) {
            $errors['pages'] = sprintf('Počet stran zadejte jako celé číslo od 1 do %d.', self::MAX_PAGES);
        }

        $isbn = $this->text($input['isbn'] ?? null);
        $data['isbn'] = $isbn === '' ? null : $this->normalizeIsbn($isbn);
        if ($data['isbn'] !== null && !$this->isValidIsbn($data['isbn'])) {
            $errors['isbn'] = 'ISBN není platné. Zkontrolujte, že má 10 nebo 13 číslic, např. 978-0-306-40615-7.';
        }

        $data['annotation'] = $this->optionalText($input['annotation'] ?? null, keepNewlines: true);
        if ($data['annotation'] !== null && mb_strlen($data['annotation']) > self::MAX_ANNOTATION_LENGTH) {
            $errors['annotation'] = sprintf('Anotace může mít nejvýše %d znaků.', self::MAX_ANNOTATION_LENGTH);
        }

        return new ValidationResult($data, $errors);
    }

    /**
     * Text bez okrajových mezer a s jednou mezerou mezi slovy.
     * Čísla z JSON (např. "year": 1936) převede na řetězec.
     */
    private function text(mixed $value, bool $keepNewlines = false): string
    {
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (!is_string($value)) {
            return '';
        }

        // Neplatné UTF-8 (např. podvržený požadavek) nahradí znakem „?“, aby databáze nespadla
        $value = mb_scrub($value, 'UTF-8');

        if ($keepNewlines) {
            // Sjednotí konce řádků a odstraní mezery na koncích řádků
            return trim(preg_replace('/[ \t]+\n/', "\n", str_replace(["\r\n", "\r"], "\n", $value)) ?? '');
        }

        return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    }

    private function optionalText(mixed $value, bool $keepNewlines = false): ?string
    {
        $text = $this->text($value, $keepNewlines);

        return $text === '' ? null : $text;
    }

    /**
     * ISBN se ukládá bez pomlček a mezer (978-80-... → 97880...).
     */
    private function normalizeIsbn(string $isbn): string
    {
        return strtoupper(str_replace(['-', ' '], '', $isbn));
    }

    /**
     * Ověří délku i kontrolní číslici ISBN-10 a ISBN-13.
     */
    private function isValidIsbn(string $isbn): bool
    {
        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $digit = $isbn[$i] === 'X' ? 10 : (int) $isbn[$i];
                $sum += $digit * (10 - $i);
            }

            return $sum % 11 === 0;
        }

        if (preg_match('/^\d{13}$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 13; $i++) {
                $sum += (int) $isbn[$i] * ($i % 2 === 0 ? 1 : 3);
            }

            return $sum % 10 === 0;
        }

        return false;
    }
}
