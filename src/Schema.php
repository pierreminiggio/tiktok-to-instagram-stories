<?php

namespace PierreMiniggio\TiktokToInstagramStories;

use PierreMiniggio\TiktokReposter\RepostSchema;

/** The tables of this project, for the shared repositories. */
class Schema
{
    public static function make(): RepostSchema
    {
        return new RepostSchema(
            channelTable: 'instagram_stories_channel',
            linkTable: 'instagram_stories_channel_tiktok_account',
            linkChannelColumn: 'instagram_id',
            linkTiktokColumn: 'tiktok_id',
            accountColumn: 'action_uploader_account_name',
            postTable: 'instagram_story',
            postExternalIdColumn: 'instagram_id',
            pivotTable: 'instagram_story_tiktok_video',
            pivotPostColumn: 'instagram_id',
            unpostableTable: 'tiktok_video_unpostable_on_instagram_stories'
        );
    }
}
