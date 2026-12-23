<?php

namespace PierreMiniggio\TiktokToInstagramStoriesTest;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\TiktokReposter\Repository\LinkedChannelRepository;
use PierreMiniggio\TiktokReposter\Repository\NonPostedVideoRepository;
use PierreMiniggio\TiktokReposter\Repository\PostedVideoRepository;
use PierreMiniggio\TiktokReposter\Testing\SqliteDatabaseFetcher;
use PierreMiniggio\TiktokToInstagramStories\Schema;

/** The shared repositories on the tables of this project. */
class SchemaTest extends TestCase
{
    public function testTheExistingTablesStillWork(): void
    {
        $db = new SqliteDatabaseFetcher();

        foreach ([
            'CREATE TABLE instagram_stories_channel (id INTEGER PRIMARY KEY, action_uploader_account_name TEXT)',
            'CREATE TABLE instagram_stories_channel_tiktok_account (id INTEGER PRIMARY KEY, instagram_id INT, tiktok_id INT)',
            'CREATE TABLE instagram_story (id INTEGER PRIMARY KEY, channel_id INT, instagram_id TEXT)',
            'CREATE TABLE instagram_story_tiktok_video (id INTEGER PRIMARY KEY, instagram_id INT, tiktok_id INT)',
            'CREATE TABLE tiktok_video_unpostable_on_instagram_stories (id INTEGER PRIMARY KEY, tiktok_id INT)',
            'CREATE TABLE tiktok_video (id INTEGER PRIMARY KEY, account_id INT, legend TEXT, tiktok_url TEXT)',
            "INSERT INTO instagram_stories_channel VALUES (1, 'my_account')",
            'INSERT INTO instagram_stories_channel_tiktok_account VALUES (1, 1, 10)',
            "INSERT INTO tiktok_video VALUES (100, 10, 'A', 'a'), (101, 10, 'B', 'b'), (102, 10, 'C', 'c')",
            'INSERT INTO tiktok_video_unpostable_on_instagram_stories VALUES (1, 101)',
        ] as $sql) {
            $db->rawExec($sql);
        }

        $schema = Schema::make();
        [$channel] = (new LinkedChannelRepository($db, $schema))->findAll();
        self::assertSame('my_account', $channel->accountName);

        (new PostedVideoRepository($db, $schema))->insertIfNeeded('story-1', $channel->id, 100);
        [$next] = (new NonPostedVideoRepository($db, $schema))->findNext($channel);

        // 101 is listed as unpostable.
        self::assertSame(102, $next->id);
    }
}
