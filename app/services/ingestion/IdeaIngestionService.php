<?php

namespace App\Services\Ingestion;

use App\Repositories\IdeaRepository;
use App\Models\JournalEntry;
use App\Services\OpenAIService;

class IdeaIngestionService
{
    protected $ideas;

    public function __construct(IdeaRepository $ideas)
    {
        $this->ideas = $ideas;
    }

    public function createFromJournal(JournalEntry $journal): array
    {
        $prompt = <<<EOT
You are Tylnedria. 
From the following private journal entry, extract 1 to 3 short, self-contained ideas that could later be used for tweets.
- Keep them concise and direct.
- Each idea should stand alone and make sense without the journal.
- Do not include hashtags, quotes, or formatting.
- Return them as a plain numbered list.

Journal Entry:
"{$journal->entry_text}"
EOT;

        $ideasText = OpenAIService::chat([
            ['role' => 'user', 'content' => $prompt]
        ], 0.7, 'gpt-3.5-turbo', 512);

        $ideasList = preg_split('/\r\n|\r|\n/', trim($ideasText));
        $ideasList = array_filter(array_map('trim', $ideasList));

        $created = [];

        foreach ($ideasList as $ideaText) {
            $embedding = OpenAIService::embed($ideaText);

            $idea = $this->ideas->create([
                'journal_entry_id' => $journal->id,
                'idea_text'        => $ideaText,
                'embedding'        => $embedding,
            ]);

            $created[] = $idea->toArray();
        }

        return $created;
    }
}
