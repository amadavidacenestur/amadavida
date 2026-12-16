<?php

namespace App\Services;

use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use Illuminate\Support\Str;

class BrowseActivityCatalog
{
    public const array FACETS = ['area', 'category', 'difficulty', 'modalities', 'age_groups'];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{templates: list<array<string, mixed>>, facets: array<string, array<string, int>>, pagination: array{page: int, perPage: int, total: int, lastPage: int}}
     */
    public function handle(User $actor, array $filters): array
    {
        $query = TherapeuticActivityTemplate::query()->visibleTo($actor)->current()
            ->select(['id', 'title', 'code', 'scope', 'area', 'category', 'category_slug', 'clinical_profile', 'created_at', 'professional_id', 'archived_at'])
            ->withCount('files')
            ->when(isset($filters['scope']), fn ($query) => $query->where('scope', $filters['scope']));
        $search = self::searchable($filters['q'] ?? '');
        $facets = array_fill_keys(self::FACETS, []);
        $matches = [];

        // Titles and clinical profiles are encrypted. Decrypt the search projection only on the server.
        foreach ($query->lazyById(150, 'id') as $template) {
            $profile = $template->clinical_profile ?? [];
            if ($search !== '' && ! str_contains(self::searchable(implode(' ', [
                $template->title, $template->code, ...($profile['tags'] ?? []),
            ])), $search)) {
                continue;
            }

            $values = [
                'area' => array_filter([$template->area]),
                'category' => array_filter([$template->category_slug]),
                'difficulty' => array_filter([(string) ($profile['difficulty_level'] ?? '')]),
                'modalities' => $profile['modalities'] ?? [],
                'age_groups' => $profile['age_groups'] ?? [],
            ];
            $unmatched = [];
            foreach (self::FACETS as $facet) {
                if (isset($filters[$facet]) && $filters[$facet] !== [] && ! array_intersect($values[$facet], $filters[$facet])) {
                    $unmatched[] = $facet;
                }
            }

            foreach (count($unmatched) === 0 ? self::FACETS : (count($unmatched) === 1 ? $unmatched : []) as $facet) {
                foreach ($values[$facet] as $value) {
                    $facets[$facet][$value] = ($facets[$facet][$value] ?? 0) + 1;
                }
            }

            if ($unmatched === []) {
                $matches[] = self::row($template, $actor, $profile);
            }
        }

        $sort = $filters['sort'] ?? 'created';
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 1 : -1;
        usort($matches, static function (array $left, array $right) use ($sort, $direction): int {
            $compared = match ($sort) {
                'title' => self::searchable($left['title']) <=> self::searchable($right['title']),
                'difficulty' => $left['difficulty'] <=> $right['difficulty'],
                'duration' => $left['duration'] <=> $right['duration'],
                default => [$left['createdOn'], $left['id']] <=> [$right['createdOn'], $right['id']],
            };

            return $direction * ($compared ?: ($left['id'] <=> $right['id']));
        });

        $perPage = (int) ($filters['per_page'] ?? 20);
        $total = count($matches);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($lastPage, (int) ($filters['page'] ?? 1));

        return [
            'templates' => array_slice($matches, ($page - 1) * $perPage, $perPage),
            'facets' => $facets,
            'pagination' => ['page' => $page, 'perPage' => $perPage, 'total' => $total, 'lastPage' => $lastPage],
        ];
    }

    /**
     * @param  array<string, mixed>  $profile
     * @return array<string, mixed>
     */
    private static function row(TherapeuticActivityTemplate $template, User $actor, array $profile): array
    {
        return [
            'id' => $template->id,
            'title' => $template->title,
            'code' => $template->code,
            'scope' => $template->scope,
            'area' => $template->area,
            'editable' => $template->canEdit($actor),
            'deletable' => $actor->can('delete', $template),
            'duplicable' => $actor->can('duplicate', $template),
            'category' => $template->category,
            'categorySlug' => $template->category_slug,
            'difficulty' => $profile['difficulty_level'] ?? null,
            'duration' => $profile['estimated_duration_minutes'] ?? null,
            'modalities' => $profile['modalities'] ?? [],
            'ageGroups' => $profile['age_groups'] ?? [],
            'frequency' => $profile['suggested_frequency'] ?? null,
            'fileCount' => $template->files_count,
            'createdOn' => $template->created_at?->toIso8601String(),
        ];
    }

    private static function searchable(string $value): string
    {
        return Str::lower(Str::ascii(trim($value)));
    }
}
