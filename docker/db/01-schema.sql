-- Schéma databáze Knihovna
-- Spouští se automaticky při prvním startu kontejneru s MariaDB.

SET NAMES utf8mb4;

CREATE TABLE books (
    id             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    title          VARCHAR(255)      NOT NULL,
    author         VARCHAR(255)      NOT NULL,
    year_published SMALLINT          NOT NULL,
    annotation     TEXT              NULL,
    rating         TINYINT UNSIGNED  NULL COMMENT 'Hodnocení 1–5, NULL = nehodnoceno',
    genre          VARCHAR(100)      NULL,
    isbn           VARCHAR(17)       NULL,
    pages          SMALLINT UNSIGNED NULL,
    created_at     TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    -- Stejná kniha od stejného autora nesmí být v evidenci dvakrát (využívá i import)
    UNIQUE KEY uq_books_title_author (title, author),
    KEY idx_books_author (author),
    KEY idx_books_year (year_published),

    CONSTRAINT chk_books_year   CHECK (year_published BETWEEN 1000 AND 2100),
    CONSTRAINT chk_books_rating CHECK (rating IS NULL OR rating BETWEEN 1 AND 5),
    CONSTRAINT chk_books_pages  CHECK (pages IS NULL OR pages > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;
