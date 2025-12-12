<?php

namespace App\Services;

class SearchService
{
    public function parse(string $query): array
    {
        $result = [
            'term' => '',
            'tags' => [],
            'filters' => [],
        ];

        // Extract Tags: [tagname]
        preg_match_all('/\[([^\]]+)\]/', $query, $tagMatches);
        if (!empty($tagMatches[1])) {
            $result['tags'] = $tagMatches[1];
            // Remove tags from the query string
            $query = str_replace($tagMatches[0], '', $query);
        }

        // Extract Filters: key:value
        $filterPattern = '/\b(user|author|answers|score|votes|accepted|isaccepted):(\S+)/i';
        preg_match_all($filterPattern, $query, $filterMatches, PREG_SET_ORDER);

        foreach ($filterMatches as $match) {
            $key = strtolower($match[1]);
            $value = $match[2];

            $this->applyFilter($result['filters'], $key, $value);
            // Remove filter from query string
            $query = str_replace($match[0], '', $query);
        }

        // Text Search Term
        $term = trim(preg_replace('/\s+/', ' ', $query));
        $result['term'] = $term;
        return $result;
    }

    private function applyFilter(array &$filters, string $key, string $value): void
    {
        switch ($key) {
            case 'user':
            case 'author':
                if (is_numeric($value)) {
                    $filters['user_id'] = (int)$value;
                } else {
                    $filters['username'] = $value;
                }
                break;

            case 'answers':
                if (is_numeric($value)) {
                    $filters['max_answers'] = (int)$value;
                }
                break;

            case 'score':
            case 'votes':
                if (is_numeric($value)) {
                    $filters['min_score'] = (int)$value;
                }
                break;

            case 'accepted':
            case 'isaccepted':
                // Supports 'yes', 'true', '1' vs 'no', 'false', '0'
                $boolVal = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($boolVal !== null) {
                    $filters['is_accepted'] = $boolVal;
                }
                break;
        }
    }
}