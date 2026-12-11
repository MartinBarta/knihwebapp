<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\BookRepository;
use App\Service\BookImporter;
use App\Service\CsvBookReader;
use App\Service\ImportException;
use App\Service\ImportResult;

/**
 * Import knih v administraci – z připraveného souboru data/books.json,
 * nebo ze souboru, který správce nahraje (CSV z Excelu nebo JSON).
 *
 * Nahraný soubor se nejdřív zobrazí v náhledu: uživatel vidí, které knihy
 * jsou nové, které už v evidenci jsou a které mají chybu, a import potvrdí.
 */
final class ImportController extends Controller
{
    /** Připravený soubor s ukázkovými knihami */
    public const PREPARED_FILE = __DIR__ . '/../../data/books.json';

    /** Vzorové soubory ke stažení (v public/, aby šly stáhnout přímo) */
    public const SAMPLE_CSV_URL = '/downloads/vzor-import-knih.csv';
    public const SAMPLE_JSON_URL = '/downloads/vzor-import-knih.json';

    /** Povolené přípony nahraných souborů */
    public const UPLOAD_EXTENSIONS = ['csv', 'json'];

    /** Největší povolený nahraný soubor (odpovídá upload_max_filesize v php.ini) */
    public const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;

    /** Hlášky pro nahrání souboru – stejné používá i kontrola v prohlížeči */
    public const UPLOAD_MESSAGES = [
        'required' => 'Vyberte soubor s knihami (CSV z Excelu nebo JSON).',
        'extension' => 'Vyberte soubor CSV (uložený z Excelu) nebo JSON.',
        'size' => 'Soubor je příliš velký. Nahrát lze soubor do 2 MB.',
    ];

    /** Pod tímto klíčem čeká výsledek importu v session na zobrazení */
    private const RESULT_KEY = 'import_result';

    /** Nahraný soubor čekající na potvrzení v náhledu */
    private const PENDING_KEY = 'import_pending';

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
     * Přečte soubor, který vybral uživatel, a zobrazí náhled importu.
     * Do evidence se zatím nic neuloží.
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
            $content = $this->readUploadedFile(is_array($file) ? $file : null);
            $items = $this->extension((string) $file['name']) === 'csv'
                ? (new CsvBookReader())->parse($content)
                : $this->importer()->parse($content);
        } catch (ImportException $e) {
            return $this->renderPage($e->getMessage());
        }

        $this->session->set(self::PENDING_KEY, [
            'items' => $items,
            'source' => $this->displayName((string) $file['name']),
        ]);

        return $this->redirect('/admin/import/nahled');
    }

    /**
     * Náhled nahraného souboru: co se s jednotlivými knihami při importu stane.
     */
    public function showPreview(): string
    {
        $this->requireLogin();

        $pending = $this->pendingUpload();
        if ($pending === null) {
            return $this->redirect('/admin/import');
        }

        $rows = $this->importer()->analyze($pending['items']);
        $counts = array_count_values(array_column($rows, 'status'));

        return $this->render('admin/import/preview', [
            'title' => 'Náhled importu',
            'source' => $pending['source'],
            'rows' => $rows,
            'counts' => [
                'new' => $counts['new'] ?? 0,
                'existing' => $counts['existing'] ?? 0,
                'invalid' => $counts['invalid'] ?? 0,
            ],
        ]);
    }

    /**
     * Potvrzení náhledu – teprve teď se knihy uloží do evidence.
     */
    public function confirmUpload(): string
    {
        $this->requireLogin();
        $this->verifyCsrf();

        $pending = $this->pendingUpload();
        if ($pending === null) {
            $this->session->flash('info', 'Náhled už není k dispozici. Nahrajte prosím soubor znovu.');

            return $this->redirect('/admin/import');
        }

        $result = $this->importer()->import($pending['items']);
        $this->session->remove(self::PENDING_KEY);

        return $this->showResult($result, $pending['source']);
    }

    /**
     * Zrušení náhledu – nahraný soubor se zahodí, nic se neuloží.
     */
    public function cancelUpload(): string
    {
        $this->requireLogin();
        $this->verifyCsrf();

        $this->session->remove(self::PENDING_KEY);
        $this->session->flash('info', 'Import byl zrušen, do evidence se nic neuložilo.');

        return $this->redirect('/admin/import');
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
            'sampleCsvUrl' => self::SAMPLE_CSV_URL,
            'sampleJsonUrl' => self::SAMPLE_JSON_URL,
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
        if (!in_array($this->extension((string) $file['name']), self::UPLOAD_EXTENSIONS, true)) {
            throw new ImportException(self::UPLOAD_MESSAGES['extension']);
        }

        $content = file_get_contents((string) $file['tmp_name']);
        if ($content === false) {
            throw new ImportException('Soubor se nepodařilo přečíst. Zkuste to prosím znovu.');
        }

        return $content;
    }

    private function extension(string $fileName): string
    {
        return strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    }

    /**
     * @return array{items: list<mixed>, source: string}|null
     */
    private function pendingUpload(): ?array
    {
        $pending = $this->session->get(self::PENDING_KEY);

        return is_array($pending) && is_array($pending['items'] ?? null)
            ? ['items' => array_values($pending['items']), 'source' => (string) ($pending['source'] ?? '')]
            : null;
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
