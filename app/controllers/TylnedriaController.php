<?php

namespace App\Controllers;

use App\Models\Source;
use App\Models\JournalEntry;
use App\Repositories\IdeaRepository;
use App\Repositories\TweetRepository;
use App\Services\TwitterOAuthService;
use App\Repositories\SourceRepository;
use App\Repositories\JournalRepository;
use App\Services\Ingestion\IdeaIngestionService;
use App\Services\Ingestion\SourceIngestionService;
use App\Services\Mutators\TylnedriaMutatorService;
use App\Services\Ingestion\JournalIngestionService;

class TylnedriaController
{
    protected $sourceIngestion;
    protected $journalIngestion;
    protected $ideaIngestion;
    protected $oauthService;
    protected $mutator;

    public function __construct()
    {
        $this->sourceIngestion  = new SourceIngestionService(new SourceRepository());
        $this->journalIngestion = new JournalIngestionService(new JournalRepository());
        $this->ideaIngestion    = new IdeaIngestionService(new IdeaRepository());
        $this->oauthService     = new TwitterOAuthService();
        $this->mutator          = new TylnedriaMutatorService();
    }

    public function fullThoughtToTweet()
    {
        $data = request()->body();

        if (empty($data['content'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Content is required for pipeline execution.'
            ], 422);
        }

        // Step 1: Ingest Source
        $sourceArr   = $this->sourceIngestion->ingest([
            'type'        => $data['type'] ?? 'unknown',
            'external_id' => $data['external_id'] ?? null,
            'content'     => $data['content'],
            'metadata'    => $data['metadata'] ?? [],
        ]);
        $sourceModel = Source::find($sourceArr['id']);

        // Step 2: Create Journal Entry
        $journalArr   = $this->journalIngestion->createFromSource($sourceModel);
        $journalModel = JournalEntry::find($journalArr['id']);

        // Step 3: Create Ideas from Journal
        $ideasArr = $this->ideaIngestion->createFromJournal($journalModel);
        if (empty($ideasArr)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No ideas generated to tweet.'
            ], 500);
        }

        // Step 4: Mutate into Tylnedria style
        $rawIdea = $ideasArr[0]['idea_text'];
        $mutatedIdea = $this->mutator->mutate($rawIdea);

        // Step 5: Tweet
        $tweetResponse = $this->oauthService->postSimpleTweet($mutatedIdea);

        return response()->json([
            'status'         => 'success',
            'source'         => $sourceArr,
            'journal'        => $journalArr,
            'ideas'          => $ideasArr,
            'idea_selected'  => $rawIdea,
            'tweet_mutated'  => $mutatedIdea,
            'tweet_result'   => $tweetResponse
        ]);
    }

    public function replyToTweet()
    {
        $data = request()->body();

        // 1. Validation
        if (empty($data['tweet_text'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'tweet_text is required'
            ], 422);
        }

        $tweetId     = $data['tweet_id']     ?? null;
        $tweetAuthor = $data['tweet_author'] ?? null;

        // 2. Generate reply in Tylnedria's style
        $replyText = $this->mutator->toxicReply($data['tweet_text']);

        // 3. Post reply
        $tweetResponse = null;
        if (!empty($tweetId)) {
            $tweetResponse = $this->oauthService->postReplyToTweet($replyText, $tweetId);
        }

        // 4. Persist to DB
        $savedTweet = TweetRepository::create([
            'idea_id'    => null,
            'tweet_text' => $replyText,
            'status'     => !empty($tweetResponse) ? 'posted' : 'draft',
            'tweet_x_id' => $tweetResponse['data']['id'] ?? null,
            'posted_at'  => !empty($tweetResponse) ? date('Y-m-d H:i:s') : null,
        ]);


        // 5. Return result
        return response()->json([
            'status'       => 'success',
            'original'     => [
                'tweet_text'   => $data['tweet_text'],
                'tweet_id'     => $tweetId,
                'tweet_author' => $tweetAuthor,
            ],
            'reply_text'   => $replyText,
            'tweet_result' => $tweetResponse,
            'saved_tweet'  => $savedTweet
        ]);
    }
}
