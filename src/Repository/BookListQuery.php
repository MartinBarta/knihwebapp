<?php

declare(strict_types=1);

namespace App\Repository;

/**
 * Parametry výpisu knih z URL: hledání, řazení a stránka.
 *
 * Příklad: /?hledat=čapek&razeni=rok&smer=sestupne&strana=2
 *
 * Všechny hodnoty z URL se tu ověří, takže do SQL se dostanou jen povolené
 * sloupce a směry řazení.
 */
final class BookListQuery
{
    public const PER_PAGE = 10;

    /**
     * Řazení v URL → výraz pro ORDER BY.
     * Autoři se řadí podle příjmení (posledního slova jména), jak je zvykem v knihovnách.
     */
    private const SORT_COLUMNS = [
        'nazev' => 'title',
        'autor' => "SUBSTRING_INDEX(author, ' ', -1)",
        'rok' => 'year_published',
    ];

    private const DEFAULT_SORT = 'nazev';
    private const DEFAULT_DIRECTION = 'vzestupne';
    private const MAX_SEARCH_LENGTH = 100;

    private function __construct(
        public readonly string $search,
        public readonly string $sort,
        public readonly string $direction,
        public readonly int $page,
    ) {
    }

    /**
     * Vytvoří dotaz z parametrů URL ($_GET). Neplatné hodnoty nahradí výchozími.
     *
     * @param array<string, mixed> $params
     */
    public static function fromArray(array $params): self
    {
        $search = is_string($params['hledat'] ?? null)
            ? trim(mb_substr($params['hledat'], 0, self::MAX_SEARCH_LENGTH))
            : '';

        $sort = $params['razeni'] ?? self::DEFAULT_SORT;
        if (!is_string($sort) || !isset(self::SORT_COLUMNS[$sort])) {
            $sort = self::DEFAULT_SORT;
        }

        $direction = ($params['smer'] ?? null) === 'sestupne' ? 'sestupne' : self::DEFAULT_DIRECTION;

        $page = filter_var($params['strana'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return new self($search, $sort, $direction, $page === false ? 1 : $page);
    }

    public function withPage(int $page): self
    {
        return new self($this->search, $this->sort, $this->direction, max(1, $page));
    }

    /**
     * Odkaz pro záhlaví sloupce: první klik řadí vzestupně, další klik obrátí směr.
     * Při změně řazení se vrací na první stránku.
     */
    public function withSort(string $sort): self
    {
        $direction = $sort === $this->sort && $this->direction === 'vzestupne' ? 'sestupne' : 'vzestupne';

        return new self($this->search, $sort, $direction, 1);
    }

    public function sortExpression(): string
    {
        return self::SORT_COLUMNS[$this->sort];
    }

    public function sqlDirection(): string
    {
        return $this->direction === 'sestupne' ? 'DESC' : 'ASC';
    }

    public function offset(): int
    {
        return ($this->page - 1) * self::PER_PAGE;
    }

    public function isSearching(): bool
    {
        return $this->search !== '';
    }

    /**
     * Parametry pro URL – výchozí hodnoty se vynechávají, aby adresy zůstaly krátké.
     *
     * @return array<string, string|int>
     */
    public function toParams(): array
    {
        return array_filter([
            'hledat' => $this->search,
            'razeni' => $this->sort !== self::DEFAULT_SORT ? $this->sort : '',
            'smer' => $this->direction !== self::DEFAULT_DIRECTION ? $this->direction : '',
            'strana' => $this->page > 1 ? $this->page : '',
        ], static fn ($value) => $value !== '');
    }

    /**
     * Adresa se zachovaným hledáním, řazením a stránkou,
     * např. pro odkaz na detail knihy a zpět na seznam.
     */
    public function url(string $path = '/'): string
    {
        $params = $this->toParams();

        return $params === [] ? $path : $path . '?' . http_build_query($params);
    }
}
