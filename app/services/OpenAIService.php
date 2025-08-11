<?php

namespace App\Services;

use GuzzleHttp\Client;
use App\Models\User;

class OpenAIService
{
    protected static function client(User $user)
    {
        return new Client([
            'base_uri' => 'https://api.openai.com/v1/',
            'headers' => [
                'Authorization'     => 'Bearer ' . $user->openai_api_key,
                'Content-Type'      => 'application/json',
                'OpenAI-Project-ID' => $user->openai_project_id ?? '',
            ],
            'verify' => false,
        ]);
    }

    public static function chat(
        User $user,
        array $messages,
        float $temperature = 0.7,
        ?string $model = null,
        ?int $maxTokens = null,
        ?float $frequency_penalty = null,
        ?float $presence_penalty = null
    ): string {
        $payload = [
            'model' => $model ?? $user->default_openai_model,
            'temperature' => $temperature,
            'messages' => $messages,
        ];

        if ($maxTokens !== null) {
            $payload['max_tokens'] = $maxTokens;
        }

        if ($frequency_penalty !== null) {
            $payload['frequency_penalty'] = $frequency_penalty;
        }

        if ($presence_penalty !== null) {
            $payload['presence_penalty'] = $presence_penalty;
        }

        $response = self::client($user)->post('chat/completions', [
            'json' => $payload
        ]);

        $json = json_decode($response->getBody(), true);

        return $json['choices'][0]['message']['content'] ?? '[No response]';
    }

    public static function embed(User $user, string $input, ?string $model = null): array
    {
        $payload = [
            'model' => $model ?? 'text-embedding-3-small',
            'input' => $input,
        ];

        $response = self::client($user)->post('embeddings', [
            'json' => $payload
        ]);

        $json = json_decode($response->getBody(), true);

        return $json['data'][0]['embedding'] ?? [];
    }
}
