<?php

namespace App\Http\Controllers;

use App\Models\ImportRun;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The import log: every run of every spreadsheet, newest first.
 */
class ImportRunController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('import-runs/index', [
            'importRuns' => ImportRun::query()
                ->withoutMessages()
                ->with('spreadsheet:id,name')
                ->latest('id')
                ->paginate(25),
        ]);
    }

    /**
     * One run with its warnings and errors.
     */
    public function show(ImportRun $importRun): Response
    {
        return Inertia::render('import-runs/show', [
            'importRun' => $importRun->load('spreadsheet:id,name'),
        ]);
    }
}
