<?php

namespace PierreMiniggio\TiktokToInstagramStories;

use PierreMiniggio\DatabaseFetcher\DatabaseFetcher;
use PierreMiniggio\InstagramStoryPoster\Api\ApiStoryUploadException;
use PierreMiniggio\InstagramStoryPoster\InstagramStoryPoster;
use PierreMiniggio\TiktokReposter\ChannelReposter;
use PierreMiniggio\TiktokReposter\Connection\DatabaseConnectionFactory;
use PierreMiniggio\TiktokReposter\Repository\LinkedChannelRepository;
use PierreMiniggio\TiktokReposter\Repository\NonPostedVideoRepository;
use PierreMiniggio\TiktokReposter\Repository\PostedVideoRepository;
use PierreMiniggio\TiktokReposter\Video\VideoUrlResolverFactory;
use PierreMiniggio\TiktokToInstagramStories\Instagram\ApiRequestFactory;
use PierreMiniggio\TiktokToInstagramStories\Instagram\StoryPublisher;
use PierreMiniggio\TiktokToInstagramStories\Instagram\StoryVideoPublisher;

class App
{

    public function run(): int
    {

        $code = 0;

        $config = require(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'config.php');

        if (empty($config['db'])) {
            echo 'No DB config';

            return $code;
        }

        $cacheDir = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'cache';

        $databaseFetcher = new DatabaseFetcher((new DatabaseConnectionFactory())->makeFromConfig($config['db']));
        $schema = Schema::make();

        $uploaderProjects = $config['uploaderProjects'];
        $uploaderProject = $uploaderProjects[array_rand($uploaderProjects)];

        $log = static function (string $message): void {
            echo PHP_EOL . $message;
        };
        $storyUploader = new InstagramStoryPoster(
            onApiFailure: static function (ApiStoryUploadException $e) use ($log): void {
                $log('Instagram API upload failed (' . $e->getMessage() . '), trying the GitHub Action way');
            }
        );
        $runnerAndDownloader = $storyUploader->getRunnerAndDownloader();
        $runnerAndDownloader->sleepTimeBetweenRunCreationChecks = 30;
        $runnerAndDownloader->numberOfRunCreationChecksBeforeAssumingItsNotCreated = 20;

        // No onFailure: an upload error stops the run.
        (new ChannelReposter(
            new LinkedChannelRepository($databaseFetcher, $schema),
            new NonPostedVideoRepository($databaseFetcher, $schema),
            new PostedVideoRepository($databaseFetcher, $schema),
            (new VideoUrlResolverFactory())->makeFromConfig($config, $cacheDir),
            new StoryVideoPublisher(
                new StoryPublisher($storyUploader, new ApiRequestFactory($config['instagram_api'] ?? []), $log),
                $uploaderProject,
                $config['proxy']
            ),
            $log
        ))->run();

        return $code;
    }
}
