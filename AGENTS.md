# AGENTS.md

Working rules and accumulated knowledge for **tiktok-to-instagram-stories** (`pierreminiggio/tiktok-to-instagram-stories`), the PHP project that reposts TikTok videos as Instagram stories. It posts through the owner's Composer package `pierreminiggio/instagram-story-poster` (see that package's `AGENTS.md` for everything about the two upload ways, the fallback rules and the Graph API setup); these rules are modelled on the ones of annotated-sky-content-manager.

> Merge this file with anything already in this repository's own `AGENTS.md` / `README.md` rather than replacing it, and correct any detail that the code contradicts: the code wins.

## Delivery workflow (mandatory, every time changes are made)

1. **Return a zip of the changes**: every file **created or edited**, under its proper relative path from the project root, no extra top-level folder, so it can be dragged and dropped onto the project. Even if only one file changed. Do not include unchanged files.
2. **List deletions as `rm` commands in chat** (paths relative to the project root), or say explicitly that there is nothing to delete.
3. **Say whether a database migration is needed** (and give it) in the same reply. The schema lives in `README.md`: a migration also updates that SQL, in the same zip.
4. **Rehearse the delivery**: unzip all the zips delivered so far into a clean copy of the project, apply the `rm` commands, run the tests there. A zip that only works on top of the author's working copy is a broken delivery.
5. **Composer**: allowed, but only `composer.json` is delivered (never `vendor/`, never a lock file nobody asked for). When `require` changes, say which `composer update` command to run, since the lock file is not delivered.
6. **Say what was not tested.** Tests use fakes: whatever only a real Instagram account, a real token, a real TikTok download or a real GitHub run can prove is listed as still to confirm.

## Development method

- **TDD**: red (a failing test that describes the behaviour or reproduces the bug), green (minimum code), refactor. No behaviour change without a test. Tests ship in the same zip as the code they cover.
- **The project has no test suite yet**: all the logic is in `App::run()`, which reads `config.php`, talks to the database, TikTok, the spinner API and Instagram directly. The first change that touches behaviour starts the suite: PHPUnit `^9.5` in `require-dev`, `autoload-dev` for `PierreMiniggio\TiktokToInstagramStoriesTest\` in `tests/`, a `test` script, and the touched logic extracted out of `App::run()` into small classes that receive their collaborators. Do not rewrite what a change does not touch.
- **PHP 8.0 minimum** (the code already uses promoted constructor properties and `catch (Exception)` without a variable): avoid PHP 8.1+ syntax (enums, readonly properties, `new` in initialisers, first-class callable syntax, pure intersection types, never return type, fibers) unless the owner says the VPS runs a newer PHP. Check each new construct against 8.0.
- **Cron lines are given without `cd`** (the owner's scheduler runs them from the right directory, as for annotated-sky-content-manager); a line that starts with `cd project &&` will be rejected.
- **Secrets never appear in chat, in tests or in committed files.** They live **only in `config.php`** (git-ignored; `config_example.php` documents the keys with dummy values): the GitHub tokens of `uploaderProjects`, the `snap_tik_api_action` token, the spinner API token, the database password, the proxy URL, and any Instagram access token. When a new config key is introduced, tell the owner **where in `config.php`** to put it and give a dummy example value, and add it to `config_example.php`. Tests use dummy values (`TOKEN`).
- Keep logic pure and injectable (the story poster, the downloader, the database repositories, the clock) so it can be unit-tested without network, without a database and without `sleep()`.

## What this project does

`main.php` runs `App::run()` (meant to be started by a scheduler):

1. Loads `config.php` (no `db` key: it stops), creates `cache/` if needed, builds the TikTok downloader (`pierreminiggio/multi-sources-tiktok-downloader`, with the optional `snap_tik_api_action` source) and picks one random entry of `uploaderProjects` (the GitHub repository whose `upload-story.yml` workflow posts the stories).
2. For each linked channel (`instagram_stories_channel` joined to `instagram_stories_channel_tiktok_account`): finds **one** TikTok video of the linked TikTok account that no story of this channel has been posted for (`NonUploadedVideoRepository`, `limit(1)`).
3. Gets a public URL for that video: the rendered video of the spinner API when `spinner_api` is set and it has one (`pierreminiggio/video-render-for-tiktok-video-checker`), else the TikTok video downloaded into `cache/<video id>.mp4` and served at `cache_url`.
4. Posts it with `InstagramStoryPoster::upload()`: historical way today, with the inputs `account` (the channel's `action_uploader_account_name`), `video_url` and `proxy`.
5. Records every returned story ID (`StoryToPostRepository::insertStoryIfNeeded`: a row in `instagram_story` per channel and ID, and a row in the pivot `instagram_story_tiktok_video`), then deletes the cached file.

The database is MySQL (MyISAM tables, **no transactions**) accessed through `pierreminiggio/database-fetcher`; the schema is in `README.md`. `composer.json` already requires `pierreminiggio/instagram-story-poster` `^5.0`.

## Pits (things the code does that are easy to forget)

- **A story that went live but was not recorded is posted again at the next run**, because the video still has no row in `instagram_story_tiktok_video`. Never lose the IDs of stories that went live, and never leave a video unrecorded when a story may be live (a lost network answer counts).
- A failed download (`downloadVideoFileIfNeeded`) `break`s out of the channel's video loop; an exception from the story upload is **not** caught in `App`, so it aborts the whole run, remaining channels included (`main.php` prints the class and the message and exits).
- The video file must stay reachable at its public URL until the upload call has returned: it is deleted right after the IDs are recorded.
- `instagram_story.instagram_id` is a `varchar(255)`: it holds both kinds of IDs (`2629…_4899…` from the GitHub Action way, plain numbers from the Graph API). There is no unique index; uniqueness of `(channel_id, instagram_id)` is only checked in `StoryToPostRepository`.
- `getRunnerAndDownloader()` is used to set the GitHub run creation check timings (30 s, 20 checks) of the historical way.
- `config.php` is `require`d from `App` and `cache/` is created next to `src/`: both are relative to the project root.

## Next step (not started)

Use version 5.0.0 of `instagram-story-poster` to post through the Instagram Graph API, the GitHub Action way staying as the package's fallback. The plan has to be agreed first; once it is, write it here (config keys, data changes, order of work) as the content manager's `AGENTS.md` does for its integrations.
