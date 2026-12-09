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
DocumentRoot nastavte na složku `public/` a povolte `mod_rewrite`.
Přístup k databázi se předává proměnnými prostředí `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.
