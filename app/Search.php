<?php

namespace App;

use Illuminate\Support\Facades\Http;

class Search
{
    /**
     * Hardware synonym map mirroring the client-side elastic analyzer.
     *
     * @var array<string, list<string>>
     */
    private const SYNONYMS = [
        'matx' => ['micro-atx', 'micro', 'm-atx'],
        'itx' => ['mini-itx', 'm-itx', 'sff'],
        'eatx' => ['e-atx', 'extended'],
        'aio' => ['liquid', 'water', 'radiator'],
        'water' => ['liquid', 'aio'],
        'smps' => ['power', 'psu', 'watt'],
        'psu' => ['power', 'smps', 'watt'],
        'm2' => ['m.2', 'nvme'],
        'nvme' => ['m.2', 'pcie', 'ssd'],
        'mobo' => ['motherboard', 'board'],
        'cpu' => ['processor', 'ryzen', 'core', 'intel', 'amd'],
        'gpu' => ['graphics', 'rtx', 'radeon', 'rx', 'geforce'],
    ];

    /**
     * Search and rank catalogue items using Elasticsearch when configured, with built-in fuzzy BM25 fallback.
     *
     * @param  iterable<int, array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function query(iterable $items, ?string $rawQuery): array
    {
        $list = is_array($items) ? array_values($items) : iterator_to_array($items, false);
        $q = trim((string) $rawQuery);
        if ($q === '') {
            return $list;
        }

        $esUrl = rtrim((string) config('services.elasticsearch.url', ''), '/');
        if ($esUrl !== '') {
            $esIds = self::queryElasticsearch($esUrl, $q);
            if ($esIds !== null) {
                $byId = [];
                foreach ($list as $item) {
                    $byId[(int) $item['id']] = $item;
                }
                $ranked = [];
                foreach ($esIds as $id) {
                    if (isset($byId[$id])) {
                        $ranked[] = $byId[$id];
                    }
                }

                return $ranked;
            }
        }

        return self::fuzzyRank($list, $q);
    }

    /**
     * Query an external Elasticsearch index when services.elasticsearch.url is configured.
     *
     * @return list<int>|null
     */
    private static function queryElasticsearch(string $baseUrl, string $q): ?array
    {
        $index = (string) config('services.elasticsearch.index', 'genzpc_products');
        $apiKey = (string) config('services.elasticsearch.api_key', '');
        try {
            $req = Http::timeout(2)->acceptJson();
            if ($apiKey !== '') {
                $req = $req->withHeaders(['Authorization' => 'ApiKey '.$apiKey]);
            }
            $res = $req->post("{$baseUrl}/{$index}/_search", [
                'size' => 200,
                'query' => [
                    'multi_match' => [
                        'query' => $q,
                        'fields' => ['sku^5', 'model^4.5', 'name^4', 'brand^3', 'option^2.5', 'specs_text^2', 'description'],
                        'type' => 'best_fields',
                        'fuzziness' => 'AUTO',
                        'prefix_length' => 1,
                        'operator' => 'and',
                    ],
                ],
            ]);
            if (! $res->successful()) {
                return null;
            }
            $hits = $res->json('hits.hits', []);

            return array_values(array_filter(array_map(fn ($h) => isset($h['_id']) ? (int) $h['_id'] : null, $hits)));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Built-in multi-field fuzzy + prefix + compound-token ranker.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private static function fuzzyRank(array $items, string $rawQuery): array
    {
        $qLower = mb_strtolower($rawQuery);
        $rawTerms = preg_split('/\s+/u', $qLower, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $queryGroups = [];
        foreach ($rawTerms as $term) {
            $clean = trim($term, ".,;:!?\"'()[]{}");
            if ($clean === '') {
                continue;
            }
            $split = self::splitCompound($clean);
            if (count($split) > 1) {
                foreach ($split as $part) {
                    $queryGroups[] = array_unique(array_merge([$part], self::SYNONYMS[$part] ?? []));
                }
            } else {
                $queryGroups[] = array_unique(array_merge([$clean], self::SYNONYMS[$clean] ?? []));
            }
        }
        if ($queryGroups === []) {
            return $items;
        }

        $scored = [];
        foreach ($items as $item) {
            $fields = [
                ['text' => (string) ($item['sku'] ?? ''), 'weight' => 5.0],
                ['text' => (string) ($item['model'] ?? ''), 'weight' => 4.5],
                ['text' => (string) ($item['name'] ?? ''), 'weight' => 4.0],
                ['text' => (string) ($item['brand'] ?? ''), 'weight' => 3.2],
                ['text' => (string) ($item['option'] ?? ''), 'weight' => 2.8],
                ['text' => implode(' ', array_merge(array_keys($item['specs'] ?? []), array_map(fn ($v) => is_array($v) ? implode(' ', $v) : (string) $v, $item['specs'] ?? []))), 'weight' => 2.2],
                ['text' => (string) ($item['category'] ?? ''), 'weight' => 1.5],
            ];

            $fieldTokens = [];
            $fullBlob = '';
            foreach ($fields as $f) {
                $low = mb_strtolower($f['text']);
                $fullBlob .= ' '.$low;
                $fieldTokens[] = [
                    'low' => $low,
                    'tokens' => self::tokenize($low),
                    'weight' => $f['weight'],
                ];
            }

            $totalScore = 0.0;
            if (str_contains($fullBlob, $qLower)) {
                $totalScore += 18.0;
            }

            $allMatched = true;
            foreach ($queryGroups as $variants) {
                $bestGroupScore = 0.0;
                foreach ($variants as $idx => $variant) {
                    $synPenalty = $idx === 0 ? 1.0 : 0.82;
                    foreach ($fieldTokens as $ft) {
                        $s = self::scoreTokenAgainstField($variant, $ft['low'], $ft['tokens']) * $ft['weight'] * $synPenalty;
                        if ($s > $bestGroupScore) {
                            $bestGroupScore = $s;
                        }
                    }
                }
                if ($bestGroupScore <= 0.0) {
                    $allMatched = false;
                    break;
                }
                $totalScore += $bestGroupScore;
            }

            if ($allMatched && $totalScore > 0.0) {
                if (! empty($item['purchasable'])) {
                    $totalScore += 0.5;
                }
                $scored[] = ['item' => $item, 'score' => $totalScore];
            }
        }

        usort($scored, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: (($a['item']['price'] ?? 0) <=> ($b['item']['price'] ?? 0)));

        return array_map(fn (array $row): array => $row['item'], $scored);
    }

    /**
     * @return list<string>
     */
    private static function tokenize(string $text): array
    {
        $raw = preg_split('/[^a-z0-9.+-]+/i', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = [];
        foreach ($raw as $tok) {
            $t = trim($tok, '.+-');
            if ($t === '') {
                continue;
            }
            $out[] = $t;
            foreach (self::splitCompound($t) as $sub) {
                $out[] = $sub;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Split alpha-numeric compounds like "rtx5070" -> ["rtx", "5070"] or "16gb" -> ["16", "gb"].
     *
     * @return list<string>
     */
    private static function splitCompound(string $token): array
    {
        $parts = preg_split('/(?<=[a-z])(?=\d)|(?<=\d)(?=[a-z])/i', str_replace(['-', '/'], '', $token), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return count($parts) > 1 ? array_values(array_filter($parts, fn ($p) => strlen($p) >= 2 || ctype_digit($p))) : [];
    }

    /**
     * @param  list<string>  $tokens
     */
    private static function scoreTokenAgainstField(string $term, string $fieldText, array $tokens): float
    {
        $best = 0.0;
        $tLen = strlen($term);
        $hasLetters = (bool) preg_match('/[a-z]/i', $term) && ! (bool) preg_match('/\d/', $term);
        $maxDist = ! $hasLetters ? 0 : ($tLen >= 7 ? 2 : ($tLen >= 4 ? 1 : 0));

        foreach ($tokens as $tok) {
            if ($tok === $term) {
                return 10.0;
            }
            if (str_starts_with($tok, $term)) {
                $best = max($best, 7.5);

                continue;
            }
            if ($tLen >= 3 && str_contains($tok, $term)) {
                $best = max($best, 5.5);

                continue;
            }
            if ($maxDist > 0 && abs(strlen($tok) - $tLen) <= $maxDist && $tok[0] === $term[0]) {
                $d = levenshtein($term, $tok);
                if ($d <= $maxDist) {
                    $best = max($best, $d === 1 ? 4.8 : 3.2);
                }
            }
        }

        if ($best === 0.0 && $tLen >= 3 && str_contains($fieldText, $term)) {
            return 4.5;
        }

        return $best;
    }
}
