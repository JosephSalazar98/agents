<?php

namespace App\Controllers;

use App\Repositories\SourceRepository;
use App\Repositories\JournalRepository;
use App\Services\Ingestion\SourceIngestionService;
use App\Services\Ingestion\JournalIngestionService;
use App\Models\Source;

class SourceController
{
    protected $sourceIngestion;
    protected $journalIngestion;

    public function __construct()
    {
        $this->sourceIngestion  = new SourceIngestionService(new SourceRepository());
        $this->journalIngestion = new JournalIngestionService(new JournalRepository());
    }

    public function store()
    {
        $data = request()->body();

        if (empty($data['content'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Content is required for ingestion.'
            ], 422);
        }

        $sourceArr = $this->sourceIngestion->ingest([
            'type'        => $data['type'] ?? 'unknown',
            'external_id' => $data['external_id'] ?? null,
            'content'     => $data['content'],
            'metadata'    => $data['metadata'] ?? [],
        ]);

        $sourceModel = Source::find($sourceArr['id']);
        $journalArr  = $this->journalIngestion->createFromSource($sourceModel);

        return response()->json([
            'status'  => 'success',
            'source'  => $sourceArr,
            'journal' => $journalArr
        ]);
    }
}
