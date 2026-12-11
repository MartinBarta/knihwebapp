# Knihovna – evidence knih

Webová aplikace pro evidenci knih s veřejnou částí (seznam, detail, tisk) a administrací
(přihlášení, přidání knihy, import z CSV/Excelu nebo JSON). Napsaná v čistém PHP 8.3
bez frameworku, běží v Dockeru na Apache s MariaDB.

![Seznam knih](docs/screenshots/seznam-knih.png)

## Rychlé spuštění

Potřebujete jen [Docker](https://www.docker.com/) (Docker Desktop obsahuje i docker-compose).

```bash
git clone https://github.com/MartinBarta/knihwebapp.git
cd knihwebapp
docker compose up -d --build
```

Za chvíli je aplikace na **http://localhost:8080**. První spuštění trvá déle – stahují se
obrazy, instalují závislosti a databáze se naplní ukázkovými daty.

| | |
|---|---|
| **Aplikace** | http://localhost:8080 |
| **Administrace** | http://localhost:8080/admin – uživatel **`admin`**, heslo **`knihovna`** |
| **Adminer** (prohlížení databáze) | http://localhost:8081 – server `db`, uživatel i heslo `knihovna` |

Nic dalšího není potřeba nastavovat. Porty nebo přístupy k databázi lze změnit zkopírováním
`.env.example` do `.env`.

```bash
docker compose down        # zastavení
docker compose down -v     # zastavení a smazání databáze (při dalším startu se znovu naplní)
```

## Co aplikace umí

### Veřejná část

- **Seznam knih** – název, autor a rok vydání; stránkování po 10 knihách.
- **Vyhledávání** podle názvu nebo autora – nezáleží na velikosti písmen ani diakritice
  („capek“ najde Čapka).
- **Řazení** kliknutím na záhlaví sloupce (autoři podle příjmení). Hledání, řazení i stránka
  jsou v adrese – odkaz jde poslat dál a tlačítko Zpět funguje.
- **Detail knihy** – anotace, hodnocení hvězdičkami, žánr, počet stran, ISBN.
- **Tisk seznamu** – samostatná tisková verze (respektuje aktuální hledání a řazení).

### Administrace

- **Přihlášení** – hesla v bcryptu, ochrana proti hádání hesla (po 5 pokusech minuta pauza).
- **Přehled knih** s hledáním, řazením a mazáním (s potvrzením).
- **Přidání knihy** – kontrola údajů v prohlížeči i na serveru se stejnými hláškami, souhrn
  chyb s odkazy na pole, kontrola ISBN včetně kontrolní číslice, upozornění na duplicitu.
- **Import z připraveného souboru** [`data/books.json`](data/books.json) (27 knih) jedním kliknutím.
- **Import vlastního seznamu knih** – tabulka z Excelu uložená jako **CSV**, nebo JSON.
  Před uložením se zobrazí **náhled**: u každé knihy je vidět, zda se nahraje, přeskočí, nebo
  má chybu. Vzorové soubory jsou ke stažení.

## Ukázky

| Detail knihy | Formulář s chybami |
|---|---|
| ![Detail knihy](docs/screenshots/detail-knihy.png) | ![Formulář s chybami](docs/screenshots/formular-chyby.png) |

| Správa knih | Import |
|---|---|
| ![Správa knih](docs/screenshots/administrace.png) | ![Import knih](docs/screenshots/import.png) |

<img src="docs/screenshots/mobil.png" alt="Seznam knih na mobilu" width="300">

## Import knih

Import je v administraci pod tlačítkem **Importovat knihy** (`/admin/import`).

- Před importem připraveného souboru stránka ukáže, kolik knih z něj v evidenci chybí.
- **Vlastní soubor** (CSV nebo JSON) se nejdřív zobrazí v **náhledu** – do evidence se uloží
  až po potvrzení.
- **Knihy, které už v evidenci jsou** (stejný název a autor), **se přeskočí** – import jde spustit
  opakovaně. Když knihy smažete, import je vrátí.
- Každá kniha prochází stejnou kontrolou jako formulář. Chybná kniha import nezastaví;
  v souhrnu je uvedená i s pořadím v souboru a konkrétní chybou.
- Vše běží v jedné transakci – při chybě databáze se nenahraje nic.

**Jak to vyzkoušet:**

1. V databázi je po spuštění 5 knih. Klikněte na **Importovat připravené knihy** – přibude 22
   knih a 5 se přeskočí.
2. Spusťte import znovu – nic nepřibude, všech 27 se přeskočí.
3. Smažte několik knih a importujte znovu – vrátí se jen ty smazané.
4. Stáhněte **vzorovou tabulku (CSV)**, otevřete ji v Excelu, upravte (třeba smažte autora
   u jedné knihy), uložte jako CSV a nahrajte – v náhledu uvidíte chybu u konkrétního řádku.

### CSV (tabulka z Excelu)

První řádek obsahuje názvy sloupců, každý další řádek jednu knihu. Povinné sloupce jsou
**Název**, **Autor** a **Rok vydání**; nepovinné Žánr, Hodnocení, Počet stran, ISBN a Anotace.

```
Název;Autor;Rok vydání;Žánr;Hodnocení
Válka s mloky;Karel Čapek;1936;Sci-fi;5
```

- Na pořadí sloupců, velikosti písmen ani diakritice v záhlaví nezáleží
  („Rok vydání“, „rok_vydani“ i „ROK“), neznámé sloupce se ignorují.
- Oddělovač (středník z českého Excelu, čárka, tabulátor) a kódování (UTF-8 i Windows-1250
  ze staršího Excelu) aplikace pozná sama.
- Soubor bez záhlaví se čte v pořadí Název, Autor, Rok vydání, …

### JSON

Pole objektů, povinné jsou `title`, `author` a `year_published`:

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

## Technické řešení

- **PHP 8.3 bez frameworku** – vlastní router, front controller (`public/index.php`), šablony
  s layoutem, controllery, repozitáře (veškeré SQL) a služby (validace, import).
  Autoloading přes Composer (PSR-4).
- **MariaDB** s `utf8mb4_czech_ci` – správné české řazení. Unikátní klíč (název + autor) brání
  duplicitám i při souběžném ukládání.
- **Frontend** – sémantické HTML, SCSS (proměnné, komponenty, tiskové styly), vanilla JavaScript.
  Aplikace funguje i bez JavaScriptu; skripty jen přidávají pohodlí (kontrola formuláře,
  počítadlo znaků, potvrzení smazání…).

**Bezpečnost**

- PDO s prepared statements, výstupy escapované (`e()`), řazení jen z povoleného seznamu sloupců.
- CSRF token u všech formulářů, session cookie `HttpOnly` + `SameSite=Lax`, nové ID session
  při přihlášení.
- Hlavičky `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`;
  stránky administrace se neukládají do cache.
- Po odeslání formuláře přesměrování (Post/Redirect/Get) – obnovení stránky nic neodešle znovu.

**Přístupnost a UX**

- Kontrast textu i ovládacích prvků podle WCAG AA, viditelný fokus (i v režimu vysokého
  kontrastu), odkaz „Přeskočit na obsah“.
- Chyby formuláře jsou propojené s poli (`aria-describedby`, `aria-invalid`) a nejsou
  rozlišené jen barvou; čtečka obrazovky ohlásí i zprávy po přesměrování.
- Responzivní od 320 px – tabulky se na telefonu vejdou bez posouvání do strany,
  dotykové plochy mají dostatečnou velikost.

## Databáze

Tabulky a ukázková data vytvoří SQL skripty ve složce [`docker/db/`](docker/db) při prvním
startu (prázdná databáze):

- `01-schema.sql` – tabulky `books` a `users`,
- `02-seed.sql` – administrátor a 5 ukázkových knih.

Obnovení do výchozího stavu: `docker compose down -v && docker compose up -d`.

## Testy

Unit testy (PHPUnit) ověřují validaci knih, čtení CSV a import. Import se testuje proti SQLite
databázi v paměti, takže testy nepotřebují běžící MariaDB a nic nezmění v datech aplikace.

```bash
docker compose exec app composer test
docker compose exec app composer test -- --testdox   # čitelný výpis po česku
```

## Úprava stylů (SCSS)

Zdrojové styly jsou v `assets/scss/`, zkompilované CSS je přímo v repozitáři (`public/css/app.css`),
takže pro spuštění aplikace Node.js potřeba není. Jen při úpravě stylů:

```bash
npm install
npm run watch:css   # průběžná kompilace při vývoji
npm run build:css   # finální minifikované CSS
```

## Spuštění bez Dockeru

Aplikace běží na libovolném Apache s PHP 8.3 a rozšířením `pdo_mysql`.

1. `composer install` (vygeneruje autoloader; v Dockeru proběhne automaticky).
2. DocumentRoot nastavte na složku `public/` a povolte `mod_rewrite`.
3. Spusťte SQL skripty z `docker/db/` ve své databázi MariaDB.
4. Přístup k databázi předejte proměnnými prostředí `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.

## Struktura projektu

```
config/routes.php       přehled všech adres aplikace
public/                 jediná složka dostupná z webu (index.php, CSS, JS, vzorový soubor)
src/Core/               router, připojení k DB, šablony, session, CSRF
src/Controller/         zpracování požadavků jednotlivých stránek
src/Repository/         SQL dotazy (knihy, uživatelé, parametry seznamu)
src/Service/            přihlášení, validace knihy, čtení CSV, import
templates/              HTML šablony (layout, stránky, opakovaně použitelné části)
assets/scss/            zdrojové styly (proměnné, základ, layout, komponenty, tisk)
data/books.json         připravené knihy k importu
docker/                 Dockerfile, konfigurace Apache a PHP, SQL skripty databáze
tests/                  unit testy (PHPUnit)
docs/screenshots/       snímky obrazovky do README
```
