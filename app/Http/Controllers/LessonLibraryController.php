<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Models\User;
use App\Services\LessonLibraryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador delgado de la biblioteca de lecciones del portafolio (solo lectura).
 */
final class LessonLibraryController extends Controller
{
    public function __construct(private readonly LessonLibraryService $library) {}

    public function index(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();
        $category = $request->query('categoria');
        $domain = $request->query('dominio');
        $search = $request->query('q');
        $category = is_string($category) ? $category : '';
        $domain = is_string($domain) ? $domain : '';
        $search = is_string($search) ? trim($search) : '';

        return view('lessons.library', [
            'lessons' => $this->library->list($actor, $category, $domain, $search),
            'filters' => ['categoria' => $category, 'dominio' => $domain, 'q' => $search],
            'categories' => LessonCategory::cases(),
            'domains' => PerformanceDomain::cases(),
            'isSuperadmin' => $actor->isSuperadmin(),
        ]);
    }
}
