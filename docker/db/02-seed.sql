-- Ukázková data: administrátor a několik knih, aby aplikace nebyla po spuštění prázdná.
-- Další knihy lze nahrát importem z data/books.json v administraci.

SET NAMES utf8mb4;

-- Přihlášení do administrace: admin / knihovna (heslo je uložené jako bcrypt hash)
INSERT INTO users (username, password_hash) VALUES
    ('admin', '$2y$10$M/QCjHjGxF.vRPRUQMYgFuPfbGoaq7Q0sKdhoLRE/FlcftSEA.wv2');

INSERT INTO books (title, author, year_published, annotation, rating, genre) VALUES
    (
        'Válka s mloky',
        'Karel Čapek',
        1936,
        'Kapitán van Toch objeví v Tichomoří inteligentní mloky a začne s nimi obchodovat. Z levné pracovní síly se postupně stane síla, která ohrozí celé lidstvo. Satirický román o chamtivosti, propagandě a slepotě vůči blížícímu se nebezpečí.',
        5,
        'Sci-fi'
    ),
    (
        'Babička',
        'Božena Němcová',
        1855,
        'Obrazy venkovského života v údolí pod Ratibořicemi viděné očima dětí, které k sobě přijmou babičku. Klidné vyprávění o ročních obdobích, zvycích a moudrosti obyčejných lidí.',
        4,
        'Román'
    ),
    (
        'Osudy dobrého vojáka Švejka za světové války',
        'Jaroslav Hašek',
        1921,
        'Prostý pražský obchodník se psy Josef Švejk se dostane do soukolí rakousko-uherské armády. Svou zdánlivou prostoduchostí a nekonečnými historkami odhaluje absurditu války i byrokracie.',
        5,
        'Satira'
    ),
    (
        'Ostře sledované vlaky',
        'Bohumil Hrabal',
        1965,
        'Mladý výpravčí Miloš Hrma prožívá na malé železniční stanici v době okupace své dospívání, nejistotu i první lásku. Krátká novela, ve které se všední humor mísí s tragédií.',
        4,
        'Novela'
    ),
    (
        'Nesnesitelná lehkost bytí',
        'Milan Kundera',
        1984,
        'Příběh chirurga Tomáše, fotografky Terezy a malířky Sabiny na pozadí pražského jara a sovětské okupace. Román se zamýšlí nad láskou, věrností a tím, zda má lidský život váhu.',
        NULL,
        'Román'
    );
