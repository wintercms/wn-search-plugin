<?php

namespace Winter\Search\Tests\Cases\Models;

use System\Tests\Bootstrap\PluginTestCase;
use Winter\Search\Classes\QueryWords;
use Winter\Search\Tests\Fixtures\SearchableModel;
use Winter\Storm\Support\Facades\Config;

class WordMatchingTest extends PluginTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Config::set('search.driver', 'database');
        Config::set('search.synonyms', [['register', 'registration', 'enrol']]);
        SearchableModel::truncate();
        // No factory text: lorem ipsum hides words such as "bus" in "quibusdam".
        foreach ([
            ['Registration', 'For Pre-Kindergarten to Grade 12.'],
            ['Early learning', 'Kindergarten programs.'],
            ['School buses', 'Who can ride.'],
        ] as [$title, $description]) {
            SearchableModel::factory()->create(['title' => $title, 'description' => $description, 'content' => '', 'keywords' => '']);
        }
    }

    protected function titles(string $query): array
    {
        return SearchableModel::search($query)->get()->pluck('title')->sort()->values()->all();
    }

    public function testPhraseModeKeepsScoutBehaviour()
    {
        Config::set('search.database.match', 'phrase');

        $this->assertSame([], $this->titles('kindergarten registration'));
    }

    public function testAllModeMatchesWordsInAnyOrder()
    {
        Config::set('search.database.match', 'all');

        $this->assertSame(['Registration'], $this->titles('kindergarten registration'));
        $this->assertSame(['Registration'], $this->titles('How do I enrol for kindergarten?'), 'Synonyms and stop words');
        $this->assertSame(['School buses'], $this->titles('bus'));
        $this->assertSame(['School buses'], $this->titles('buses'), 'Stemmed plural');
    }

    public function testAnyModeNeedsOneWord()
    {
        Config::set('search.database.match', 'any');

        $this->assertSame(['Early learning', 'Registration'], $this->titles('kindergarten registration'));
    }

    public function testQueryWords()
    {
        $words = new QueryWords('How do I register for the École buses?', [['register', 'enrol']], ['how', 'do', 'i', 'for', 'the']);

        $this->assertSame(['register', 'ecole', 'bus'], $words->words);
        $this->assertSame(['enrol'], $words->synonyms['register']);
        $this->assertSame(['ecole'], $words->alternatives()['ecole']);
        $this->assertArrayNotHasKey('snow', QueryWords::synonymMap([['snow day', 'closure']]));
    }
}
