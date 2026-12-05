<?php

namespace App\Http\Controllers;

use App\Models\ImportRun;
use App\Repositories\ImportRunRepository;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The import log: every run of every spreadsheet, newest first.
 */
class ImportRunController extends Controller
{
    public function __construct(private readonly ImportRunRepository $importRunRepository) {}

    public function index(): Response
    {
        return Inertia::render('import-runs/index', [
            'importRuns' => $this->importRunRepository->paginate(),
        ]);
    }

    /**
     * One run with its warnings and errors.
     */
    public function show(ImportRun $importRun): Response
    {
        return Inertia::render('import-runs/show', [
            'importRun' => $this->importRunRepository->loadSpreadsheet($importRun),
        ]);
    }
}
