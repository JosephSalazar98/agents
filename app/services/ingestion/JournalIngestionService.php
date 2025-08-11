<?php

namespace App\Services\Ingestion;

use App\Repositories\JournalRepository;
use App\Models\Source;
use App\Services\OpenAIService;

class JournalIngestionService
{
    protected $journals;

    public function __construct(JournalRepository $journals)
    {
        $this->journals = $journals;
    }

    public function createFromSource(Source $source): array
    {
        $prompt = <<<EOT
You are Tylnedria. Write a private journal entry reflecting on this text.
Keep it in your own style — manipulative, strategic, subtle.
Do not format it like a tweet, just write as your personal thought.

Text:
"{$source->content}"
EOT;

        $entryText = OpenAIService::chat([
            ['role' => 'user', 'content' => $prompt]
        ], 0.7, 'gpt-3.5-turbo', 1024);

        $embedding = OpenAIService::embed($entryText);

        $journal = $this->journals->create([
            'source_id'   => $source->id,
            'entry_text'  => $entryText,
            'embedding'   => $embedding,
        ]);

        return $journal->toArray();
    }
}
