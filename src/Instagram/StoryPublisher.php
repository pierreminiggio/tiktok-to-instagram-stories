<?php

namespace PierreMiniggio\TiktokToInstagramStories\Instagram;

use PierreMiniggio\InstagramStoryPoster\InstagramStoryPoster;
use PierreMiniggio\InstagramStoryPoster\InstagramStoryPosterException;

/**
 * Posts the story of one video. An account that has an `instagram_api` config is posted through the Instagram Graph
 * API first, the GitHub Action way taking over if that fails (the package decides when that is safe); an account
 * without one only uses the GitHub Action way.
 */
class StoryPublisher
{
    /** @var callable(string): void */
    private $log;

    /**
     * @param callable(string): void $log
     */
    public function __construct(
        private InstagramStoryPoster $poster,
        private ApiRequestFactory $apiRequestFactory,
        callable $log
    ) {
        $this->log = $log;
    }

    /**
     * @param array<string, string> $uploaderProject token, account and project of the GitHub repository that posts stories
     *
     * @return string[] instagram story ids
     *
     * @throws InstagramStoryPosterException
     */
    public function publish(array $uploaderProject, string $accountName, string $videoUrl, ?string $proxy): array
    {
        try {
            $apiRequest = $this->apiRequestFactory->make($accountName, $videoUrl);
        } catch (InstagramStoryPosterException $e) {
            ($this->log)(
                'Instagram API config unusable for account ' . $accountName . ' (' . $e->getMessage()
                . '), using the GitHub Action way only'
            );
            $apiRequest = null;
        }

        return $this->poster->upload(
            $uploaderProject['token'],
            $uploaderProject['account'],
            $uploaderProject['project'],
            30,
            0,
            [
                'account' => $accountName,
                'video_url' => $videoUrl,
                'proxy' => $proxy
            ],
            api: $apiRequest
        );
    }
}
