<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\BookRepository;
use App\Service\BookImporter;
use App\Service\ImportException;
use App\Service\ImportResult;

/**
 * Import knih z JSON souboru v administraci.
 */
final class ImportController extends Controller
{
    /** Připravený soubor s ukázkovými knihami */
    public const PREPARED_FILE = __DIR__ . '/../../data/books.json';

    /** Pod tímto klíčem čeká výsledek importu v session na zobrazení */
    private const RESULT_KEY = 'import_result';

    /**
     * Stránka importu: přehled připraveného souboru a výsledek posledního importu.
     */
    public function show(): string
    {
        $this->requireLogin();

        $preview = null;
        $fileError = null;
        try {
            $importer = $this->importer();
            $preview = $importer->preview($importer->parse($this->readPreparedFile()));
        } catch (ImportException $e) {
            $fileError = $e->getMessage();
        }

        // Výsledek se zobrazí jen jednou – po obnovení stránky už zmizí
        $result = $this->session->get(self::RESULT_KEY);
        $this->session->remove(self::RESULT_KEY);

        return $this->render('admin/import/index', [
            'title' => 'Import knih',
            'preview' => $preview,
            'fileError' => $fileError,
            'result' => is_array($result) ? ImportResult::fromArray($result) : null,
        ]);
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

        $this->session->set(self::RESULT_KEY, $result->toArray());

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

    private function importer(): BookImporter
    {
        return new BookImporter(new BookRepository($this->db));
    }
}
