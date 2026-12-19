<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Search Engine
    |--------------------------------------------------------------------------
    |
    | This option controls the default search connection that gets used while
    | using Winter Search. This connection is used when syncing all models
    | to the search service. You should adjust this based on your needs.
    |
    | Supported: "algolia", "meilisearch", "database", "collection", "null"
    |
    */

    'driver' => env('SEARCH_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Index Prefix
    |--------------------------------------------------------------------------
    |
    | Here you may specify a prefix that will be applied to all search index
    | names used by Winter Search. This prefix may be useful if you have
    | multiple "tenants" or applications sharing the same search infrastructure.
    |
    */

    'prefix' => env('SEARCH_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Queue Data Syncing
    |--------------------------------------------------------------------------
    |
    | This option allows you to control if the operations that sync your data
    | with your search engines are queued. When this is set to "true" then
    | all automatic data syncing will get queued for better performance.
    |
    */

    'queue' => env('SEARCH_QUEUE', false),

    /*
    |--------------------------------------------------------------------------
    | Database Transactions
    |--------------------------------------------------------------------------
    |
    | This configuration option determines if your data will only be synced
    | with your search indexes after every open database transaction has
    | been committed, thus preventing any discarded data from syncing.
    |
    */

    'after_commit' => false,

    /*
    |--------------------------------------------------------------------------
    | Chunk Sizes
    |--------------------------------------------------------------------------
    |
    | These options allow you to control the maximum chunk size when you are
    | mass importing data into the search engine. This allows you to fine
    | tune each of these chunk sizes based on the power of the servers.
    |
    */

    'chunk' => [
        'searchable' => 500,
        'unsearchable' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    |
    | This option allows to control whether to keep soft deleted records in
    | the search indexes. Maintaining soft deleted records can be useful
    | if your application still needs to search for the records later.
    |
    */

    'soft_delete' => false,

    /*
    |--------------------------------------------------------------------------
    | Identify User
    |--------------------------------------------------------------------------
    |
    | This option allows you to control whether to notify the search engine
    | of the user performing the search. This is sometimes useful if the
    | engine supports any analytics based on this application's users.
    |
    | Supported engines: "algolia"
    |
    */

    'identify' => env('SEARCH_IDENTIFY', false),

    /*
    |--------------------------------------------------------------------------
    | Algolia Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Algolia settings. Algolia is a cloud hosted
    | search engine which works great with Winter Search out of the box. Just
    | plug in your application ID and admin API key to get started searching.
    |
    */

    'algolia' => [
        'id' => env('ALGOLIA_APP_ID', ''),
        'secret' => env('ALGOLIA_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | MeiliSearch Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your MeiliSearch settings. MeiliSearch is an open
    | source search engine with minimal configuration. Below, you can state
    | the host and key information for your own MeiliSearch installation.
    |
    | See: https://docs.meilisearch.com/guides/advanced_guides/configuration.html
    |
    */

    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
        'key' => env('MEILISEARCH_KEY', null),
    ],

    /*
    |--------------------------------------------------------------------------
    | Database and Collection Engine Matching
    |--------------------------------------------------------------------------
    |
    | By default, the database engine matches the whole query as one phrase,
    | as Laravel Scout does. Set "match" to "all" to split the query into
    | words and require every word, or to "any" to require one word.
    | Relevance scoring can then rank the results.
    |
    | In "all" and "any" modes, words are lower-cased with accents folded,
    | stop words are dropped, plurals are lightly stemmed ("buses" finds
    | "bus"), and each word also matches its synonyms. Synonyms are groups
    | of single words that are treated as the same word.
    |
    */

    'database' => [
        'match' => env('SEARCH_DATABASE_MATCH', 'phrase'),
    ],

    'stemming' => true,

    'stop_words' => [
        'a', 'an', 'and', 'are', 'at', 'be', 'can', 'do', 'does', 'for', 'from', 'how', 'i', 'in',
        'is', 'it', 'me', 'my', 'of', 'on', 'or', 'our', 'the', 'there', 'to', 'what', 'when',
        'where', 'which', 'who', 'why', 'will', 'with', 'you', 'your',
    ],

    'synonyms' => [
        // ['register', 'registration', 'enrol', 'enroll'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Core plugin support
    |--------------------------------------------------------------------------
    |
    | The Search plugins supports multiple core plugins directly for applying
    | searching functionality. While creating your own search capabilities for
    | these plugins will work fine, you may wish to disable the in-built search
    | capabilities for one or more plugins by changing the following plugins
    | to `false`.
    |
    */

    'plugins' => [
        'cmsPages' => true,
        'staticPages' => true,
    ],

];
