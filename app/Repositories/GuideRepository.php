<?php

namespace App\Repositories;

use App\Core\Database;

final class GuideRepository
{
    public function collections(bool $includeVisits): array
    {
        $statement = Database::connection()->prepare(<<<'SQL'
            SELECT a.id, s.name AS section, a.title, a.body_html AS body,
                   (SELECT json_object_agg(c.code, ca.sort_order)
                    FROM guide_collection_articles ca JOIN guide_collections c ON c.id = ca.collection_id
                    WHERE ca.article_id = a.id) AS positions,
                   (SELECT json_agg(lower(c.code))
                    FROM guide_article_filters f JOIN guide_conditions c ON c.id = f.condition_id
                    WHERE f.article_id = a.id) AS filters,
                   (SELECT json_object_agg(lower(c.code), p.priority_value)
                    FROM guide_article_priorities p JOIN guide_conditions c ON c.id = p.condition_id
                    WHERE p.article_id = a.id) AS weights
            FROM guide_articles a LEFT JOIN guide_sections s ON s.id = a.section_id
            WHERE a.is_published
            SQL);
        $statement->execute();
        $collections = ['full' => []];
        foreach ($statement as $article) {
            $positions = json_decode($article['positions'] ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            unset($article['positions']);
            foreach (['filters', 'weights'] as $key) {
                $article[$key] = json_decode($article[$key] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
            }
            foreach ($positions as $code => $position) {
                if ($code === 'full' || ($includeVisits && str_starts_with($code, 'visit_'))) {
                    $collections[$code][] = $article + ['position' => $position];
                }
            }
        }
        foreach ($collections as &$items) {
            usort($items, static fn ($a, $b) => $a['position'] <=> $b['position']);
        }
        return $collections;
    }
}
