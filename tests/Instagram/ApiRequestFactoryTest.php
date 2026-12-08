<?php

namespace PierreMiniggio\TiktokToInstagramStoriesTest\Instagram;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\InstagramStoryPoster\InstagramStoryPosterException;
use PierreMiniggio\TiktokToInstagramStories\Instagram\ApiRequestFactory;

class ApiRequestFactoryTest extends TestCase
{
    private const VIDEO_URL = 'https://cache.test/12.mp4';

    public function testAnAccountWithoutConfigGetsNoRequest(): void
    {
        $factory = new ApiRequestFactory(['other_account' => ['user_id' => '1789', 'token' => 'TOKEN']]);

        $this->assertNull($factory->make('my_account', self::VIDEO_URL));
    }

    public function testNoInstagramApiConfigAtAllGetsNoRequest(): void
    {
        $this->assertNull((new ApiRequestFactory([]))->make('my_account', self::VIDEO_URL));
    }

    public function testAConfiguredAccountGetsARequestForTheVideo(): void
    {
        $factory = new ApiRequestFactory(['my_account' => ['user_id' => '1789', 'token' => 'TOKEN']]);

        $request = $factory->make('my_account', self::VIDEO_URL);

        $this->assertSame('1789', $request->settings->userId);
        $this->assertSame('TOKEN', $request->settings->accessToken);
        $this->assertSame('https://graph.facebook.com/v23.0', $request->settings->graphBase());
        $this->assertCount(1, $request->medias);
        $this->assertTrue($request->medias[0]->isVideo());
        $this->assertSame(self::VIDEO_URL, $request->medias[0]->url);
    }

    public function testTheVersionAndTheHostCanBeConfigured(): void
    {
        $factory = new ApiRequestFactory(['my_account' => [
            'user_id' => '1789',
            'token' => 'TOKEN',
            'api_version' => 'v24.0',
            'graph_host' => 'https://graph.instagram.com',
        ]]);

        $request = $factory->make('my_account', self::VIDEO_URL);

        $this->assertSame('https://graph.instagram.com/v24.0', $request->settings->graphBase());
    }

    /**
     * @dataProvider incompleteConfigs
     *
     * @param array<string, string> $config
     */
    public function testAnIncompleteConfigIsRefused(array $config): void
    {
        $this->expectException(InstagramStoryPosterException::class);

        (new ApiRequestFactory(['my_account' => $config]))->make('my_account', self::VIDEO_URL);
    }

    /**
     * @return array<string, array<int, array<string, string>>>
     */
    public function incompleteConfigs(): array
    {
        return [
            'no token' => [['user_id' => '1789']],
            'no user id' => [['token' => 'TOKEN']],
            'empty token' => [['user_id' => '1789', 'token' => '']],
        ];
    }

    public function testAVideoThatIsNotOnHttpsIsRefused(): void
    {
        $factory = new ApiRequestFactory(['my_account' => ['user_id' => '1789', 'token' => 'TOKEN']]);

        $this->expectException(InstagramStoryPosterException::class);

        $factory->make('my_account', 'http://cache.test/12.mp4');
    }
}
