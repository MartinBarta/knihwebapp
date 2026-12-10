# Knihovna – evidence knih

Webová aplikace pro evidenci knih s veřejnou a administrační částí.

## Funkce

**Veřejná část**
- výpis knih (název, autor, rok vydání) s vyhledáváním a řazením
- detail knihy (anotace, hodnocení, další údaje)
- tisk seznamu knih

**Administrace**
- přihlášení
- přidání nové knihy s validací
- import knih z připraveného souboru `books.json` nebo z vlastního souboru

## Technologie

- PHP 8.3 (bez frameworku), Apache
- MariaDB
- Docker + docker-compose
- HTML, SCSS, JavaScript

## Spuštění

Potřebujete jen [Docker](https://www.docker.com/) s docker-compose.

```bash
docker compose up -d --build
```

| Služba | Adresa |
|---|---|
| Aplikace | http://localhost:8080 |
| Adminer (správa DB) | http://localhost:8081 – server `db`, uživatel/heslo `knihovna` |

Výchozí nastavení funguje bez další konfigurace. Porty nebo přístupy k databázi lze změnit
zkopírováním `.env.example` do `.env`.

Zastavení: `docker compose down` (s parametrem `-v` se smaže i databáze).

### Databáze

Při prvním spuštění se automaticky vytvoří tabulky a vloží ukázková data
(skripty ve složce `docker/db/`). Pro obnovení do výchozího stavu:

```bash
docker compose down -v && docker compose up -d
```

**Přihlášení do administrace:** uživatel `admin`, heslo `knihovna`.

### Bez Dockeru

Aplikace běží na libovolném Apache s PHP 8.3 a rozšířením `pdo_mysql`.

1. `composer install` (vygeneruje autoloader; v Dockeru proběhne automaticky)
2. DocumentRoot nastavte na složku `public/` a povolte `mod_rewrite`.
3. Spusťte SQL skripty z `docker/db/` ve své databázi.
4. Přístup k databázi předejte proměnnými prostředí `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.

## Styly (SCSS)

Zdrojové styly jsou v `assets/scss/`, zkompilované CSS je přímo v repozitáři (`public/css/app.css`),
takže pro spuštění aplikace Node.js potřeba není. Jen při úpravě stylů:

```bash
npm install
npm run watch:css   # průběžná kompilace při vývoji
npm run build:css   # finální minifikované CSS
```

## Testy

Unit testy (PHPUnit) ověřují validaci knih a import z JSON. Import se testuje proti SQLite
databázi v paměti, takže testy nepotřebují běžící MariaDB a nic nezmění v datech aplikace.

```bash
docker compose exec app composer test
docker compose exec app composer test -- --testdox   # čitelný výpis po česku
```

## Struktura projektu

```
assets/scss/        zdrojové styly (proměnné, základ, layout, komponenty)
config/routes.php   přehled všech adres aplikace
public/             jediná složka dostupná z webu (index.php, CSS, JS)
src/Core/           router, připojení k DB, vykreslování šablon
src/Controller/     zpracování požadavků jednotlivých stránek
templates/          HTML šablony
docker/             konfigurace Dockeru a SQL skripty databáze
data/books.json     připravené knihy k importu v administraci
tests/              unit testy (PHPUnit)
```
