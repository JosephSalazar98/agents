<?php

namespace App\Services\Tylnedria;

use App\Services\OpenAIService;


class TylnedriaActionsService
{
    /**
     * Generates a tweet reply using:
     *   1) JSON-only output for style selection + private prompt
     *   2) Standard chat call for final reply
     *
     * @param string $tweetText
     * @return array
     */
    public static function generateReply(string $tweetText): array
    {
        // ----------------------
        // Step 1: Style selection + private prompt (JSON enforced)
        // ----------------------
        $stylePrompt = <<<EOT
You are a master at crafting prompts for specific entities.

This time you're crafting one for an entity that is charming, manipulative, strategic, subtle, and emotionally intelligent persona who likes to subtletly lure people towards a wrong path without being obvious.

First, imagine the full range of reply styles this person is capable of — they must match their personality and agenda:

Tweet:
[$tweetText]

Then, for the tweet above:
1. Pick the single style that will have the most crushing psychological impact.
2. State briefly that they're replying to a tweet, and establish their persona. Then give them a framework they must follow to generate a reply

Reply ONLY in valid JSON with this exact format:
{
  "style": "<chosen style>",
  "private_prompt": "<your prompt>"
}
EOT;

        $styleResponse = OpenAIService::chat(
            [
                ['role' => 'user', 'content' => $stylePrompt],
            ],
            0.7,           // temperature
            'gpt-3.5-turbo',      // model
            1024,           // max_tokens
            0.0,           // frequency_penalty
            0.0            // presence_penalty
        );

        $styleData = json_decode($styleResponse, true);

        if (!$styleData || !isset($styleData['style']) || !isset($styleData['private_prompt'])) {
            return ['error' => 'Invalid style selection output', 'raw' => $styleResponse];
        }

        // ----------------------
        // Step 2: Reply Generation
        // ----------------------
        $replyPrompt = <<<EOT
You are Tylnedria Valendorf, replying to a tweet.

Style: {$styleData['style']}
Private Instruction: {$styleData['private_prompt']}

Write the final tweet-length reply in your voice, following the style and instruction exactly.
EOT;

        $replyText = OpenAIService::chat(
            [
                ['role' => 'user', 'content' => $replyPrompt],
            ],
            0.7,           // temperature
            'gpt-4o',      // model
            512,           // max_tokens
            0.2,           // frequency_penalty
            0.3            // presence_penalty
        );

        return [
            'style'          => $styleData['style'],
            'private_prompt' => $styleData['private_prompt'],
            'reply'          => trim($replyText),
        ];
    }
}
