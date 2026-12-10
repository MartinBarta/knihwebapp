<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\BookRepository;
use App\Service\BookImporter;
use App\Service\ImportException;
use App\Service\ImportResult;

/**
 * Import knih z JSON souboru v administraci – z připraveného souboru
 * data/books.json, nebo ze souboru, který správce nahraje.
 */
final class ImportController extends Controller
{
    /** Připravený soubor s ukázkovými knihami */
    public const PREPARED_FILE = __DIR__ . '/../../data/books.json';

    /** Vzorový soubor ke stažení (v public/, aby šel stáhnout přímo) */
    public const SAMPLE_URL = '/downloads/vzor-import-knih.json';

    /** Největší povolený nahraný soubor (odpovídá upload_max_filesize v php.ini) */
    public const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;

    /** Hlášky pro nahrání souboru – stejné používá i kontrola v prohlížeči */
    public const UPLOAD_MESSAGES = [
        'required' => 'Vyberte soubor JSON s knihami.',
        'extension' => 'Vyberte soubor ve formátu JSON (s příponou .json).',
        'size' => 'Soubor je příliš velký. Nahrát lze soubor do 2 MB.',
    ];

    /** Pod tímto klíčem čeká výsledek importu v session na zobrazení */
    private const RESULT_KEY = 'import_result';

    /**
     * Stránka importu: přehled připraveného souboru, nahrání vlastního
     * a výsledek posledního importu.
     */
    public function show(): string
    {
        $this->requireLogin();

        return $this->renderPage();
    }

    /**
     * Nahraje knihy z připraveného souboru data/books.json.
     */
    public function importPrepared(): string
    {
        $this->requireLogin();
        $this->verifyCsrf();

        try {
            $result = $this->importer()->importJson($this->readPreparedFile());
        } catch (ImportException $e) {
            $this->session->flash('error', 'Import se nepodařil: ' . $e->getMessage());

            return $this->redirect('/admin/import');
        }

        return $this->showResult($result, 'data/books.json');
    }

    /**
     * Nahraje knihy ze souboru, který vybral uživatel.
     */
    public function importUpload(): string
    {
        $this->requireLogin();

        // Příliš velký požadavek PHP celý zahodí – chyběl by i CSRF token
        // a uživatel by místo srozumitelné hlášky viděl „Přístup odepřen“
        if ($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            return $this->renderPage(self::UPLOAD_MESSAGES['size']);
        }

        $this->verifyCsrf();

        $file = $_FILES['file'] ?? null;

        try {
            $json = $this->readUploadedFile(is_array($file) ? $file : null);
            $result = $this->importer()->importJson($json);
        } catch (ImportException $e) {
            return $this->renderPage($e->getMessage());
        }

        return $this->showResult($result, $this->displayName((string) $file['name']));
    }

    /**
     * @param string|null $uploadError chyba u nahrávaného souboru
     */
    private function renderPage(?string $uploadError = null): string
    {
        if ($uploadError !== null) {
            http_response_code(422);
        }

        $preview = null;
        $fileError = null;
        try {
            $importer = $this->importer();
            $preview = $importer->preview($importer->parse($this->readPreparedFile()));
        } catch (ImportException $e) {
            $fileError = $e->getMessage();
        }

        // Výsledek se zobrazí jen jednou – po obnovení stránky už zmizí
        $stored = $this->session->get(self::RESULT_KEY);
        $this->session->remove(self::RESULT_KEY);

        return $this->render('admin/import/index', [
            'title' => ($uploadError !== null ? 'Chyba: ' : '') . 'Import knih',
            'preview' => $preview,
            'fileError' => $fileError,
            'uploadError' => $uploadError,
            'result' => is_array($stored) ? ImportResult::fromArray($stored['result'] ?? []) : null,
            'resultSource' => is_array($stored) ? (string) ($stored['source'] ?? '') : '',
            'sampleUrl' => self::SAMPLE_URL,
            'maxUploadBytes' => self::MAX_UPLOAD_BYTES,
            'uploadMessages' => self::UPLOAD_MESSAGES,
        ]);
    }

    /**
     * Uloží výsledek do session a přesměruje na jeho zobrazení (Post/Redirect/Get).
     */
    private function showResult(ImportResult $result, string $source): string
    {
        $this->session->set(self::RESULT_KEY, ['result' => $result->toArray(), 'source' => $source]);

        return $this->redirect('/admin/import#vysledek');
    }

    /**
     * @throws ImportException
     */
    private function readPreparedFile(): string
    {
        $content = is_readable(self::PREPARED_FILE) ? file_get_contents(self::PREPARED_FILE) : false;
        if ($content === false) {
            throw new ImportException('Připravený soubor data/books.json nebyl nalezen.');
        }

        return $content;
    }

    /**
     * Ověří nahraný soubor a vrátí jeho obsah.
     *
     * @param array<string, mixed>|null $file položka z $_FILES
     * @throws ImportException
     */
    private function readUploadedFile(?array $file): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new ImportException(self::UPLOAD_MESSAGES['required']);
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new ImportException(self::UPLOAD_MESSAGES['size']);
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new ImportException('Soubor se nepodařilo nahrát. Zkuste to prosím znovu.');
        }
        if ((int) $file['size'] > self::MAX_UPLOAD_BYTES) {
            throw new ImportException(self::UPLOAD_MESSAGES['size']);
        }
        if (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'json') {
            throw new ImportException(self::UPLOAD_MESSAGES['extension']);
        }

        $content = file_get_contents((string) $file['tmp_name']);
        if ($content === false) {
            throw new ImportException('Soubor se nepodařilo přečíst. Zkuste to prosím znovu.');
        }

        return $content;
    }

    /**
     * Název souboru pro souhrn – bez cesty a v rozumné délce.
     */
    private function displayName(string $name): string
    {
        $name = mb_scrub(basename(str_replace('\\', '/', $name)), 'UTF-8');

        return mb_strimwidth($name, 0, 80, '…');
    }

    private function importer(): BookImporter
    {
        return new BookImporter(new BookRepository($this->db));
    }
}
