<?php

namespace App\Http\Controllers\Traits;

trait ParsesSearchQueries
{
    /**
     * Parse a search query string into structured data.
     * Extracts tags [tagname], filters (user:, author:, answers:, score:, accepted:), and text term.
     */
    protected function parseSearchQuery(string $query): array
    {
        $result = [
            'term' => '',
            'tags' => [],
            'filters' => [],
        ];

        // Extract Tags: [tagname]
        preg_match_all('/\[([^\]]+)\]/', $query, $tagMatches);
        if (! empty($tagMatches[1])) {
            $result['tags'] = $tagMatches[1];
            $query = str_replace($tagMatches[0], '', $query);
        }

        // Extract Filters: key:value
        $filterPattern = '/\b(user|author|answers|score|votes|accepted|isaccepted):(\S+)/i';
        preg_match_all($filterPattern, $query, $filterMatches, PREG_SET_ORDER);

        foreach ($filterMatches as $match) {
            $key = strtolower($match[1]);
            $value = $match[2];

            switch ($key) {
                case 'user':
                case 'author':
                    if (is_numeric($value)) {
                        $result['filters']['user_id'] = (int) $value;
                    } else {
                        $result['filters']['username'] = $value;
                    }
                    break;
                case 'answers':
                    if (is_numeric($value)) {
                        $result['filters']['max_answers'] = (int) $value;
                    }
                    break;
                case 'score':
                case 'votes':
                    if (is_numeric($value)) {
                        $result['filters']['min_score'] = (int) $value;
                    }
                    break;
                case 'accepted':
                case 'isaccepted':
                    $boolVal = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    if ($boolVal !== null) {
                        $result['filters']['is_accepted'] = $boolVal;
                    }
                    break;
            }
            $query = str_replace($match[0], '', $query);
        }

        $result['term'] = trim(preg_replace('/\s+/', ' ', $query));

        return $result;
    }
}
