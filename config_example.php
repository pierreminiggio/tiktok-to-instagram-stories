<?php

return [
    'spinner_api' => null, // [url => string, token => string]
    'cache_url' => 'https://cache.com',
    'proxy' => 'http://toulouse.ggio.fr:808',
    'uploaderProjects' => [
        [
            'token' => '',
            'account' => '',
            'project' => ''
        ]
    ],
    // Accounts listed here are posted through the Instagram Graph API first, the GitHub Action way taking over if that
    // fails; accounts that are not listed only use the GitHub Action way.
    // Keys: the action_uploader_account_name of the instagram_stories_channel row.
    // 'api_version' (default 'v23.0') and 'graph_host' (default 'https://graph.facebook.com') are optional.
    'instagram_api' => [
        'my_instagram_account' => [
            'user_id' => '17841000000000000',
            'token' => 'EAAB-dummy-access-token'
        ]
    ],
    'snap_tik_api_action' => [
        'token' => '',
        'owner' => 'pierreminiggio',
        'repo' => 'snaptik-api'
    ],
    'db' => [
        'host' => '',
        'database' => 'channel_storage',
        'username' => '',
        'password' => ''
    ]
];
