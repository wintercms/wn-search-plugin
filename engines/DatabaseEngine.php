<?php

namespace Winter\Search\Engines;

use Laravel\Scout\Attributes\SearchUsingFullText;
use Laravel\Scout\Builder;
use Laravel\Scout\Engines\DatabaseEngine as BaseDatabaseEngine;
use ReflectionMethod;
use Winter\Search\Classes\QueryWords;
use Winter\Storm\Database\Traits\SoftDelete;
use Winter\Storm\Support\Arr;
use Winter\Storm\Support\Facades\Config;

class DatabaseEngine extends BaseDatabaseEngine
{
    /**
     * Ensure that soft delete handling is properly applied to the query.
     *
     * @param  \Winter\Search\Classes\Builder  $builder
     * @param  \Illuminate\Database\Query\Builder  $query
     * @return \Illuminate\Database\Query\Builder
     */
    protected function constrainForSoftDeletes($builder, $query)
    {
        if (Arr::get($builder->wheres, '__soft_deleted') === 0) {
            return $query->withoutTrashed();
        } elseif (Arr::get($builder->wheres, '__soft_deleted') === 1) {
            return $query->onlyTrashed();
        } elseif (in_array(SoftDelete::class, class_uses_recursive(get_class($builder->model))) &&
                  config('search.soft_delete', false)) {
            return $query->withTrashed();
        }

        return $query;
    }

    /**
     * Builds the search query. With `search.database.match` set to "all" or "any", the query is
     * split into words (see QueryWords) instead of being matched as one phrase: "all" needs every
     * word in some column, "any" needs one. A word also matches through its synonyms. "phrase"
     * (the default) keeps Scout's behaviour.
     *
     * @param  \Winter\Search\Classes\Builder  $builder
     */
    protected function initializeSearchQuery(Builder $builder, array $columns, array $prefixColumns = [], array $fullTextColumns = [])
    {
        $mode = Config::get('search.database.match', 'phrase');

        if (!in_array($mode, ['all', 'any'], true) || blank($builder->query)) {
            return parent::initializeSearchQuery($builder, $columns, $prefixColumns, $fullTextColumns);
        }

        $query = method_exists($builder->model, 'newScoutQuery')
            ? $builder->model->newScoutQuery($builder)
            : $builder->model->newQuery();

        $alternatives = (new QueryWords((string) $builder->query))->alternatives();
        if (!count($alternatives)) {
            return $query;
        }

        $likeOperator = $builder->modelConnectionType() === 'pgsql' ? 'ilike' : 'like';
        $columns = array_values(array_diff($columns, $fullTextColumns));

        return $query->where(function ($query) use ($alternatives, $columns, $builder, $likeOperator, $mode) {
            foreach ($alternatives as $words) {
                $clause = function ($query) use ($words, $columns, $builder, $likeOperator) {
                    foreach ($words as $word) {
                        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word);
                        foreach ($columns as $column) {
                            $query->orWhere($builder->model->qualifyColumn($column), $likeOperator, '%' . $escaped . '%');
                        }
                    }
                };
                $mode === 'all' ? $query->where($clause) : $query->orWhere($clause);
            }
        });
    }

    /**
     * Get the columns marked with a given attribute.
     *
     * Since Winter adds Scout capabilities through behaviours, we have no way to support the
     * attributes method of defining columns.
     *
     * @param  \Winter\Search\Classes\Builder  $builder
     * @param  string  $attributeClass
     * @return array
     */
    protected function getAttributeColumns(Builder $builder, $attributeClass)
    {
        return [];
    }

    /**
     * Get the full-text search options for the query.
     *
     * Since Winter adds Scout capabilities through behaviours, we have no way to support the
     * attributes method of defining columns.
     *
     * @param  \Winter\Search\Classes\Builder  $builder
     * @return array
     */
    protected function getFullTextOptions(Builder $builder)
    {
        return [];
    }
}
