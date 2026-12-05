<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LessonCategory;
use App\Enums\ProjectStatus;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;

/**
 * Biblioteca de lecciones de proyectos archivados (spec 009, FR-010): los gerentes ven solo las compartidas
 * y el Superadmin todas. Solo consulta; no tiene colección propia.
 */
final class LessonLibraryService
{
    /**
     * @return list<array{title: string, description: string, category: LessonCategory, domain: string|null, project_name: string, project_code: string, closed_at: string|null, author: string|null, shared: bool}>
     */
    public function list(User $actor, ?string $category = null, ?string $domain = null, ?string $search = null): array
    {
        if ($category !== null && $category !== '' && LessonCategory::tryFrom($category) === null) {
            return [];
        }

        $projects = [];
        foreach (Project::query()->where('status', ProjectStatus::Archivado->value)->get() as $project) {
            $projects[(string) $project->getKey()] = $project;
        }

        if ($projects === []) {
            return [];
        }

        $query = LessonLearned::query()->whereIn('project_id', array_keys($projects));
        if (! $actor->isSuperadmin()) {
            $query->where('shared', true);
        }
        if ($category !== null && $category !== '') {
            $query->where('category', $category);
        }
        if ($domain !== null && $domain !== '') {
            $query->where('domain', $domain);
        }

        $needle = $search !== null ? mb_strtolower(trim($search)) : '';
        $rows = [];
        foreach ($query->orderByDesc('_id')->get() as $lesson) {
            if ($needle !== '' && ! str_contains(mb_strtolower($lesson->title.' '.$lesson->description), $needle)) {
                continue;
            }

            $project = $projects[$lesson->project_id];
            $rows[] = [
                'title' => $lesson->title,
                'description' => $lesson->description,
                'category' => $lesson->category,
                'domain' => $lesson->domain,
                'project_name' => $project->name,
                'project_code' => $project->code,
                'closed_at' => $project->closed_at?->format('Y-m-d'),
                'author' => $lesson->created_by_name,
                'shared' => $lesson->shared,
            ];
        }

        return $rows;
    }
}
