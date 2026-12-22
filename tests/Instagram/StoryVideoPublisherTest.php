<?php

namespace PierreMiniggio\TiktokToInstagramStoriesTest\Instagram;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\InstagramStoryPoster\Api\ApiStoryUploader;
use PierreMiniggio\InstagramStoryPoster\InstagramStoryPoster;
use PierreMiniggio\TiktokReposter\LinkedChannel;
use PierreMiniggio\TiktokReposter\Video;
use PierreMiniggio\TiktokToInstagramStories\Instagram\ApiRequestFactory;
use PierreMiniggio\TiktokToInstagramStories\Instagram\StoryPublisher;
use PierreMiniggio\TiktokToInstagramStories\Instagram\StoryVideoPublisher;
use PierreMiniggio\TiktokToInstagramStoriesTest\Support\FakeGraphClient;
use PierreMiniggio\TiktokToInstagramStoriesTest\Support\FakeHistoricalStoryUploader;

class StoryVideoPublisherTest extends TestCase
{
    public function testPostsTheStoryOfAChannel(): void
    {
        $graph = new FakeGraphClient(static function (string $method, string $url): array {
            return $method === 'GET' ? ['status_code' => 'FINISHED'] : ['id' => '999'];
        });
        $poster = new InstagramStoryPoster(
            new FakeHistoricalStoryUploader(),
            new ApiStoryUploader($graph, static function (): void {
            })
        );
        $publisher = new StoryVideoPublisher(
            new StoryPublisher(
                $poster,
                new ApiRequestFactory(['my_account' => ['user_id' => '1', 'token' => 'TOKEN']]),
                static function (): void {
                }
            ),
            ['token' => 'GH', 'account' => 'owner', 'project' => 'repo'],
            null
        );

        self::assertSame(['999'], $publisher->publish(
            new LinkedChannel(1, 10, 'my_account'),
            new Video(5, 'Song', 'https://tiktok.test/5'),
            'https://cache.test/5.mp4'
        ));
    }
}
