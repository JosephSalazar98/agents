<?php

namespace App\Repositories;

use App\Models\Tweet;

class TweetRepository
{
    /**
     * Create a tweet record
     */
    public static function create(array $attributes): Tweet
    {
        return Tweet::create($attributes);
    }

    /**
     * Update a tweet by ID
     */
    public function update(int $id, array $attributes): bool
    {
        return Tweet::where('id', $id)->update($attributes) > 0;
    }

    /**
     * Find by X post ID
     */
    public function findByTweetXId(string $tweetXId): ?Tweet
    {
        return Tweet::where('tweet_x_id', $tweetXId)->first();
    }
}
