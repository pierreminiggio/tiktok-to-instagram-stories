<?php

namespace PierreMiniggio\TiktokToInstagramStories\Instagram;

use PierreMiniggio\InstagramStoryPoster\Api\ApiStoryRequest;
use PierreMiniggio\InstagramStoryPoster\Api\InstagramApiSettings;
use PierreMiniggio\InstagramStoryPoster\Api\StoryMedia;
use PierreMiniggio\InstagramStoryPoster\InstagramStoryPosterException;

/**
 * Builds the Graph API request of a story from the `instagram_api` section of config.php, which is keyed by the
 * action uploader account name of the Instagram channel.
 */
class ApiRequestFactory
{
    /**
     * @param array<string, array<string, string>> $accounts
     */
    public function __construct(private array $accounts)
    {
    }

    /**
     * @return ApiStoryRequest|null null when the account has no API config: only the historical way is used then
     *
     * @throws InstagramStoryPosterException when the account has an API config that cannot be used (missing or empty
     *                                       value, video that is not on https)
     */
    public function make(string $accountName, string $videoUrl): ?ApiStoryRequest
    {
        $config = $this->accounts[$accountName] ?? null;

        if ($config === null) {
            return null;
        }

        $settings = new InstagramApiSettings(
            (string) ($config['user_id'] ?? ''),
            (string) ($config['token'] ?? ''),
            (string) ($config['api_version'] ?? 'v23.0'),
            (string) ($config['graph_host'] ?? 'https://graph.facebook.com')
        );

        return new ApiStoryRequest($settings, [StoryMedia::video($videoUrl)]);
    }
}
