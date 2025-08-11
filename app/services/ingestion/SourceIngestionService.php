<?php

namespace App\Services\Ingestion;

use App\Repositories\SourceRepository;
use App\Services\OpenAIService;

class SourceIngestionService
{
    protected $sources;

    public function __construct(SourceRepository $sources)
    {
        $this->sources = $sources;
    }

    public function ingest(array $data): array
    {
        if (empty($data['content'])) {
            throw new \InvalidArgumentException("Content is required for ingestion.");
        }

        $embedding = OpenAIService::embed($data['content']);

        $source = $this->sources->create([
            'source_type' => $data['type'] ?? 'unknown',
            'source_id'   => $data['external_id'] ?? null,
            'content'     => $data['content'],
            'metadata'    => $data['metadata'] ?? [],
            'embedding'   => $embedding,
        ]);

        return $source->toArray();
    }
}
