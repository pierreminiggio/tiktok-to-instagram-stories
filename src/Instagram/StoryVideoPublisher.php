<?php

namespace PierreMiniggio\TiktokToInstagramStories\Instagram;

use PierreMiniggio\TiktokReposter\LinkedChannel;
use PierreMiniggio\TiktokReposter\Publisher;
use PierreMiniggio\TiktokReposter\Video;

/** Plugs StoryPublisher into the shared reposting loop. */
class StoryVideoPublisher implements Publisher
{
    /**
     * @param array<string, string> $uploaderProject
     */
    public function __construct(
        private StoryPublisher $storyPublisher,
        private array $uploaderProject,
        private ?string $proxy
    ) {
    }

    public function publish(LinkedChannel $channel, Video $video, string $videoUrl): array
    {
        return $this->storyPublisher->publish($this->uploaderProject, $channel->accountName, $videoUrl, $this->proxy);
    }
}
