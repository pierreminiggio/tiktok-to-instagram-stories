<?php

namespace PierreMiniggio\TiktokToInstagramStoriesTest\Instagram;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\InstagramStoryPoster\Api\ApiStoryUploader;
use PierreMiniggio\InstagramStoryPoster\Api\ApiStoryUploadException;
use PierreMiniggio\InstagramStoryPoster\Api\GraphException;
use PierreMiniggio\InstagramStoryPoster\InstagramStoryPoster;
use PierreMiniggio\InstagramStoryPoster\InstagramStoryPosterException;
use PierreMiniggio\TiktokToInstagramStories\Instagram\ApiRequestFactory;
use PierreMiniggio\TiktokToInstagramStories\Instagram\StoryPublisher;
use PierreMiniggio\TiktokToInstagramStoriesTest\Support\FakeGraphClient;
use PierreMiniggio\TiktokToInstagramStoriesTest\Support\FakeHistoricalStoryUploader;

class StoryPublisherTest extends TestCase
{
    private const VIDEO_URL = 'https://cache.test/12.mp4';

    /** @var string[] */
    private array $logs = [];

    /** @var array<string, string> */
    private array $uploaderProject = ['token' => 'GH-TOKEN', 'account' => 'gh-owner', 'project' => 'gh-repo'];

    /**
     * @param array<string, array<string, string>> $apiConfig
     */
    private function publisher(
        FakeHistoricalStoryUploader $historical,
        FakeGraphClient $graph,
        array $apiConfig
    ): StoryPublisher {
        $this->logs = [];
        $poster = new InstagramStoryPoster(
            $historical,
            new ApiStoryUploader($graph, static function (): void {
            }),
            function (ApiStoryUploadException $e): void {
                $this->logs[] = 'API failed: ' . $e->getMessage();
            }
        );

        return new StoryPublisher($poster, new ApiRequestFactory($apiConfig), function (string $message): void {
            $this->logs[] = $message;
        });
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function config(): array
    {
        return ['my_account' => ['user_id' => '1789', 'token' => 'TOKEN']];
    }

    private function workingGraph(): FakeGraphClient
    {
        return new FakeGraphClient(static function (string $method, string $url): array {
            if ($method === 'GET') {
                return ['status_code' => 'FINISHED'];
            }

            return ['id' => str_ends_with($url, '/media_publish') ? 'API-STORY' : 'CONTAINER'];
        });
    }

    private function refusingGraph(): FakeGraphClient
    {
        return new FakeGraphClient(static function (): array {
            throw new GraphException('Graph API error 190: Invalid OAuth access token', 190);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function expectedHistoricalCall(): array
    {
        return [
            'token' => 'GH-TOKEN',
            'owner' => 'gh-owner',
            'repo' => 'gh-repo',
            'refreshTime' => 30,
            'retries' => 0,
            'inputs' => ['account' => 'my_account', 'video_url' => self::VIDEO_URL, 'proxy' => 'http://proxy.test:808'],
            'ref' => 'main',
        ];
    }

    public function testAnAccountWithoutApiConfigOnlyUsesTheHistoricalWay(): void
    {
        $historical = new FakeHistoricalStoryUploader(['legacy-1']);
        $graph = $this->workingGraph();

        $ids = $this->publisher($historical, $graph, [])->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, 'http://proxy.test:808');

        $this->assertSame(['legacy-1'], $ids);
        $this->assertSame([$this->expectedHistoricalCall()], $historical->calls);
        $this->assertSame([], $graph->calls);
    }

    public function testAnAccountWithApiConfigUsesTheApiFirst(): void
    {
        $historical = new FakeHistoricalStoryUploader();
        $graph = $this->workingGraph();

        $ids = $this->publisher($historical, $graph, $this->config())->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, 'http://proxy.test:808');

        $this->assertSame(['API-STORY'], $ids);
        $this->assertSame([], $historical->calls);
        $this->assertSame(
            ['media_type' => 'STORIES', 'video_url' => self::VIDEO_URL, 'access_token' => 'TOKEN'],
            $graph->calls[0]['params']
        );
    }

    public function testTheHistoricalWayTakesOverWhenTheApiFailsAndTheFailureIsLogged(): void
    {
        $historical = new FakeHistoricalStoryUploader(['legacy-1']);

        $ids = $this->publisher($historical, $this->refusingGraph(), $this->config())->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, 'http://proxy.test:808');

        $this->assertSame(['legacy-1'], $ids);
        $this->assertSame([$this->expectedHistoricalCall()], $historical->calls);
        $this->assertCount(1, $this->logs);
        $this->assertStringContainsString('Invalid OAuth access token', $this->logs[0]);
    }

    public function testAnUnusableApiConfigFallsBackToTheHistoricalWayAndIsLogged(): void
    {
        $historical = new FakeHistoricalStoryUploader(['legacy-1']);
        $graph = $this->workingGraph();

        $ids = $this->publisher($historical, $graph, ['my_account' => ['user_id' => '1789', 'token' => '']])
            ->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, 'http://proxy.test:808');

        $this->assertSame(['legacy-1'], $ids);
        $this->assertSame([], $graph->calls);
        $this->assertCount(1, $this->logs);
        $this->assertStringContainsString('my_account', $this->logs[0]);
    }

    public function testAVideoNotOnHttpsFallsBackToTheHistoricalWay(): void
    {
        $historical = new FakeHistoricalStoryUploader(['legacy-1']);
        $graph = $this->workingGraph();

        $ids = $this->publisher($historical, $graph, $this->config())
            ->publish($this->uploaderProject, 'my_account', 'http://cache.test/12.mp4', null);

        $this->assertSame(['legacy-1'], $ids);
        $this->assertSame([], $graph->calls);
        $this->assertSame('http://cache.test/12.mp4', $historical->calls[0]['inputs']['video_url']);
        $this->assertNull($historical->calls[0]['inputs']['proxy']);
    }

    public function testTheTokenNeverReachesTheLogs(): void
    {
        $this->publisher(new FakeHistoricalStoryUploader(), $this->refusingGraph(), $this->config())
            ->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, null);
        $this->publisher(new FakeHistoricalStoryUploader(), $this->workingGraph(), ['my_account' => ['user_id' => '1789', 'token' => '']])
            ->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, null);

        $this->assertStringNotContainsString('TOKEN', implode(' ', $this->logs));
    }

    public function testALostPublicationAnswerIsNotFollowedByTheHistoricalWay(): void
    {
        $historical = new FakeHistoricalStoryUploader();
        $graph = new FakeGraphClient(static function (string $method, string $url): array {
            if ($method === 'POST' && str_ends_with($url, '/media_publish')) {
                throw new GraphException('Request to the Graph API failed: Operation timed out', 0, 0, true);
            }

            return $method === 'POST' ? ['id' => 'CONTAINER'] : ['status_code' => 'FINISHED'];
        });

        try {
            $this->publisher($historical, $graph, $this->config())->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, null);
            $this->fail('The API failure should have been thrown.');
        } catch (ApiStoryUploadException $e) {
            $this->assertTrue($e->mayHavePublished());
        }

        $this->assertSame([], $historical->calls);
    }

    public function testWhenBothWaysFailTheErrorIsThrown(): void
    {
        $historical = new FakeHistoricalStoryUploader([], 'Action failed: Error while blabla');

        $this->expectException(InstagramStoryPosterException::class);
        $this->expectExceptionMessage('Error while blabla');

        $this->publisher($historical, $this->refusingGraph(), $this->config())->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, null);
    }

    public function testWhenTheHistoricalWayFailsAloneTheErrorIsThrown(): void
    {
        $historical = new FakeHistoricalStoryUploader([], 'Action failed: Error while blabla');

        $this->expectException(InstagramStoryPosterException::class);

        $this->publisher($historical, $this->workingGraph(), [])->publish($this->uploaderProject, 'my_account', self::VIDEO_URL, null);
    }
}
