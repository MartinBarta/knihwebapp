# Knihovna – evidence knih

![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![MariaDB 11](https://img.shields.io/badge/MariaDB-11-003545?logo=mariadb&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-compose-2496ED?logo=docker&logoColor=white)
![SCSS](https://img.shields.io/badge/SCSS-styly-CC6699?logo=sass&logoColor=white)
![PHPUnit](https://img.shields.io/badge/testy-PHPUnit-3C9CD7)

Webová aplikace pro evidenci knih. Veřejná část nabízí seznam knih, detail a tisk.
Administrace umožňuje přihlášení, přidání knihy a import z Excelu (CSV) nebo JSON.
Napsaná v čistém PHP 8.3 bez frameworku, běží v Dockeru na Apache s MariaDB.

![Seznam knih](docs/screenshots/seznam-knih.png)

## Obsah

- [Instalace a spuštění](#instalace-a-spuštění)
- [Ukázky](#ukázky)
- [Co aplikace umí](#co-aplikace-umí)
- [Import knih](#import-knih)
- [Technické řešení](#technické-řešení)
- [Pro vývojáře](#pro-vývojáře)

---

## Instalace a spuštění

Stačí mít nainstalovaný [Docker Desktop](https://www.docker.com/products/docker-desktop/).

**1. Stáhněte projekt**

```bash
git clone https://github.com/MartinBarta/knihwebapp.git
cd knihwebapp
```

**2. Spusťte aplikaci**

```bash
docker compose up -d --build
```

První spuštění trvá pár minut: stahují se obrazy, instalují závislosti a databáze se naplní
ukázkovými daty. Nic dalšího není potřeba nastavovat.

**3. Otevřete v prohlížeči**

| Co | Adresa | Přihlášení |
|---|---|---|
| **Aplikace** | http://localhost:8080 | – |
| **Administrace** | http://localhost:8080/admin | uživatel `admin`, heslo `knihovna` |
| **Adminer** (prohlížení databáze) | http://localhost:8081 | server `db`, uživatel i heslo `knihovna` |

**Zastavení**

```bash
docker compose down        # zastaví aplikaci, data zůstanou
docker compose down -v     # zastaví aplikaci a smaže databázi (při dalším startu se znovu naplní)
```

> [!TIP]
> Porty nebo přístupy k databázi změníte zkopírováním `.env.example` do `.env`.

<details>
<summary><strong>Spuštění bez Dockeru</strong></summary>

<br>

Aplikace běží na libovolném Apache s PHP 8.3 a rozšířením `pdo_mysql`.

1. Spusťte `composer install` (vygeneruje autoloader).
2. DocumentRoot nastavte na složku `public/` a povolte `mod_rewrite`.
3. Ve své databázi MariaDB spusťte SQL skripty ze složky `docker/db/`.
4. Přístup k databázi předejte proměnnými prostředí `DB_HOST`, `DB_NAME`, `DB_USER` a `DB_PASSWORD`.

</details>

---

## Ukázky

| Detail knihy | Formulář s chybami |
|---|---|
| ![Detail knihy](docs/screenshots/detail-knihy.png) | ![Formulář s chybami](docs/screenshots/formular-chyby.png) |

| Správa knih | Náhled importu |
|---|---|
| ![Správa knih](docs/screenshots/administrace.png) | ![Náhled importu](docs/screenshots/nahled-importu.png) |

<details>
<summary><strong>Celá stránka importu</strong></summary>

<br>

![Import knih](docs/screenshots/import.png)

</details>

<p align="center">
  <img src="docs/screenshots/mobil.png" alt="Seznam knih na mobilu" width="300">
  <br>
  <em>Seznam knih na mobilu</em>
</p>

---

## Co aplikace umí

### Veřejná část

| Funkce | Popis |
|---|---|
| **Seznam knih** | Název, autor a rok vydání, stránkování po 10 knihách. |
| **Vyhledávání** | Podle názvu nebo autora, bez ohledu na velikost písmen a diakritiku („capek“ najde Čapka). |
| **Řazení** | Kliknutím na záhlaví sloupce, autoři podle příjmení. Hledání, řazení i stránka jsou v adrese, takže odkaz jde poslat dál a tlačítko Zpět funguje. |
| **Detail knihy** | Anotace, hodnocení hvězdičkami, žánr, počet stran a ISBN. |
| **Tisk seznamu** | Samostatná tisková verze, která respektuje aktuální hledání a řazení. |

### Administrace

| Funkce | Popis |
|---|---|
| **Přihlášení** | Hesla uložená v bcryptu, po 5 špatných pokusech minuta pauza. |
| **Správa knih** | Přehled s hledáním, řazením a mazáním (s potvrzením). |
| **Přidání knihy** | Kontrola v prohlížeči i na serveru se stejnými hláškami, souhrn chyb s odkazy na pole, kontrola ISBN včetně kontrolní číslice, upozornění na duplicitu. |
| **Import připravených knih** | Soubor [`data/books.json`](data/books.json) s 27 knihami jedním kliknutím. |
| **Import vlastního seznamu** | Tabulka z Excelu (CSV) nebo JSON, s náhledem před uložením. Vzorové soubory jsou ke stažení. |

---

## Import knih

Import najdete v administraci pod tlačítkem **Importovat knihy** (`/admin/import`).

- **Náhled před uložením:** vlastní soubor se nejdřív zobrazí v náhledu. U každé knihy je vidět,
  jestli se nahraje, přeskočí, nebo má chybu. Do evidence se uloží až po potvrzení.
- **Bez duplicit:** knihy, které už v evidenci jsou (stejný název a autor), se přeskočí. Import
  proto jde spustit opakovaně a smazané knihy vrátí.
- **Stejná kontrola jako formulář:** chybná kniha import nezastaví. V souhrnu je uvedená i s pořadím
  v souboru a konkrétní chybou.
- **Všechno, nebo nic:** import běží v jedné transakci, takže při chybě databáze se nenahraje nic.

### Jak to vyzkoušet

1. Po spuštění je v databázi 5 knih. Klikněte na **Importovat připravené knihy**: přibude 22 knih
   a 5 se přeskočí.
2. Spusťte import znovu: nic nepřibude, všech 27 knih se přeskočí.
3. Smažte několik knih a importujte znovu: vrátí se jen ty smazané.
4. Stáhněte **vzorovou tabulku (CSV)** a otevřete ji v Excelu. Upravte ji (třeba smažte autora
   u jedné knihy), uložte jako CSV a nahrajte. V náhledu uvidíte chybu u konkrétní knihy.

### Formát souboru

| Sloupec v CSV | Klíč v JSON | Povinný | Příklad |
|---|---|:---:|---|
| Název | `title` | ✔ | Válka s mloky |
| Autor | `author` | ✔ | Karel Čapek |
| Rok vydání | `year_published` | ✔ | 1936 |
| Žánr | `genre` | | Sci-fi |
| Hodnocení | `rating` | | 1–5 |
| Počet stran | `pages` | | 288 |
| ISBN | `isbn` | | 978-80-… (ISBN-10 nebo ISBN-13) |
| Anotace | `annotation` | | popis knihy |

<details>
<summary><strong>CSV (tabulka z Excelu)</strong></summary>

<br>

První řádek obsahuje názvy sloupců, každý další řádek jednu knihu:

```csv
Název;Autor;Rok vydání;Žánr;Hodnocení
Válka s mloky;Karel Čapek;1936;Sci-fi;5
```

- Na pořadí sloupců, velikosti písmen ani diakritice v záhlaví nezáleží („Rok vydání“,
  „rok_vydani“ i „ROK“). Neznámé sloupce se ignorují.
- Oddělovač (středník z českého Excelu, čárku i tabulátor) a kódování (UTF-8 i Windows-1250
  ze staršího Excelu) aplikace pozná sama.
- Soubor bez záhlaví se čte v pořadí Název, Autor, Rok vydání, …

</details>

<details>
<summary><strong>JSON</strong></summary>

<br>

Pole objektů s klíči z tabulky výše:

```json
[
  {
    "title": "Válka s mloky",
    "author": "Karel Čapek",
    "year_published": 1936,
    "genre": "Sci-fi",
    "rating": 5,
    "pages": 288,
    "isbn": null,
    "annotation": "Kapitán van Toch objeví v Tichomoří inteligentní mloky…"
  }
]
```

</details>

---

## Technické řešení

| Oblast | Řešení |
|---|---|
| **Backend** | PHP 8.3 bez frameworku: vlastní router, front controller (`public/index.php`), šablony s layoutem, controllery, repozitáře (veškeré SQL) a služby (validace, import). Autoloading přes Composer (PSR-4). |
| **Databáze** | MariaDB s kolací `utf8mb4_czech_ci` pro správné české řazení. Unikátní klíč (název + autor) brání duplicitám i při souběžném ukládání. |
| **Frontend** | Sémantické HTML, SCSS (proměnné, komponenty, tiskové styly) a čistý JavaScript. Aplikace funguje i bez JavaScriptu, skripty jen přidávají pohodlí (kontrola formuláře, počítadlo znaků, potvrzení smazání…). |

### Bezpečnost

- PDO s prepared statements, escapované výstupy (`e()`), řazení jen podle povolených sloupců.
- CSRF token u všech formulářů, session cookie `HttpOnly` a `SameSite=Lax`, nové ID session
  při přihlášení.
- Hlavičky `Content-Security-Policy`, `X-Frame-Options` a `X-Content-Type-Options`. Stránky
  administrace se neukládají do cache.
- Po odeslání formuláře následuje přesměrování (Post/Redirect/Get), takže obnovení stránky
  nic neodešle znovu.

### Přístupnost a UX

- Kontrast textu i ovládacích prvků podle WCAG AA, viditelný fokus (i v režimu vysokého
  kontrastu) a odkaz „Přeskočit na obsah“.
- Chyby formuláře jsou propojené s poli (`aria-describedby`, `aria-invalid`) a nejsou rozlišené
  jen barvou. Čtečka obrazovky ohlásí i zprávy po přesměrování.
- Responzivní od 320 px: tabulky se na telefonu vejdou bez posouvání do strany a dotykové plochy
  mají dostatečnou velikost.

---

## Pro vývojáře

### Testy

Unit testy (PHPUnit) ověřují validaci knih, čtení CSV a import. Import se testuje proti SQLite
databázi v paměti, takže testy nepotřebují běžící MariaDB a nezmění data aplikace.

```bash
docker compose exec app composer test
docker compose exec app composer test -- --testdox   # čitelný výpis testů
```

### Úprava stylů (SCSS)

Zdrojové styly jsou v `assets/scss/`. Zkompilované CSS (`public/css/app.css`) je přímo
v repozitáři, takže ke spuštění aplikace Node.js potřeba není. Jen při úpravě stylů:

```bash
npm install
npm run watch:css   # průběžná kompilace při vývoji
npm run build:css   # finální minifikované CSS
```

### Databáze

Tabulky a ukázková data vytvoří při prvním startu (prázdná databáze) SQL skripty ve složce
[`docker/db/`](docker/db):

| Soubor | Obsah |
|---|---|
| `01-schema.sql` | tabulky `books` a `users` |
| `02-seed.sql` | administrátor a 5 ukázkových knih |

Obnovení do výchozího stavu:

```bash
docker compose down -v
docker compose up -d
```

### Struktura projektu

```
knihwebapp/
├── assets/scss/        zdrojové styly (proměnné, základ, layout, komponenty, tisk)
├── config/routes.php   přehled všech adres aplikace
├── data/books.json     připravené knihy k importu
├── docker/             Dockerfile, konfigurace Apache a PHP, SQL skripty databáze
├── docs/screenshots/   snímky obrazovky do README
├── public/             jediná složka dostupná z webu (index.php, CSS, JS, vzorové soubory)
├── src/
│   ├── Core/           router, připojení k DB, šablony, session, CSRF
│   ├── Controller/     zpracování požadavků jednotlivých stránek
│   ├── Repository/     SQL dotazy (knihy, uživatelé, parametry seznamu)
│   └── Service/        přihlášení, validace knihy, čtení CSV, import
├── templates/          HTML šablony (layout, stránky, opakovaně použitelné části)
└── tests/              unit testy (PHPUnit)
```
