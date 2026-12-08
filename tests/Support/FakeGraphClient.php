<?php

namespace PierreMiniggio\TiktokToInstagramStoriesTest\Support;

use PierreMiniggio\InstagramStoryPoster\Api\GraphClient;

/**
 * Answers Graph API calls with a handler (method, url, params) that returns an array or throws, and records them.
 */
class FakeGraphClient implements GraphClient
{
    /** @var array<int, array{method: string, url: string, params: array<string, string>}> */
    public array $calls = [];

    /** @var callable(string, string, array<string, string>): array<string, mixed> */
    private $handler;

    public function __construct(callable $handler)
    {
        $this->handler = $handler;
    }

    public function post(string $url, array $params): array
    {
        $this->calls[] = ['method' => 'POST', 'url' => $url, 'params' => $params];

        return ($this->handler)('POST', $url, $params);
    }

    public function get(string $url, array $params): array
    {
        $this->calls[] = ['method' => 'GET', 'url' => $url, 'params' => $params];

        return ($this->handler)('GET', $url, $params);
    }
}
