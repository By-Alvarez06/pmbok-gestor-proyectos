<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\CmiService;
use App\Services\PortfolioScorecardService;
use App\Services\ScorecardDataService;
use App\Services\ScorecardExportService;
use App\Services\ScorecardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controlador delgado del CMI completo: proyecto, portafolio y exportaciones (spec 010).
 */
final class ScorecardController extends Controller
{
    public function __construct(
        private readonly CmiService $cmiService,
        private readonly ScorecardService $scorecards,
        private readonly PortfolioScorecardService $portfolio,
        private readonly ScorecardDataService $data,
        private readonly ScorecardExportService $exports,
    ) {}

    public function project(Project $project): View
    {
        Gate::authorize('view', $project);

        $scorecard = $this->scorecards->forProject($project);

        return view('cmi.project', [
            'scorecard' => $scorecard,
            'cmi' => $scorecard->operational,
            'records' => $this->data->records($project),
        ]);
    }

    public function portfolio(): View
    {
        Gate::authorize('viewPortfolioCmi', Project::class);

        return view('cmi.portfolio', ['cmi' => $this->cmiService->forPortfolio(), 'board' => $this->portfolio->build()]);
    }

    public function exportProject(Request $request, Project $project, string $format): Response
    {
        Gate::authorize('view', $project);
        /** @var User $actor */
        $actor = $request->user();
        $scorecard = $this->scorecards->forProject($project);
        $name = 'cmi-'.Str::slug($project->code).'-'.$scorecard->generatedAt->format('Ymd');

        return $format === 'pdf'
            ? $this->download($this->exports->projectPdf($actor, $scorecard, $request->ip()), $name.'.pdf', 'application/pdf')
            : $this->download($this->exports->projectExcel($actor, $scorecard, $request->ip()), $name.'.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function exportPortfolio(Request $request, string $format): Response
    {
        Gate::authorize('viewPortfolioCmi', Project::class);
        /** @var User $actor */
        $actor = $request->user();
        $board = $this->portfolio->build();
        $name = 'cmi-portafolio-'.$board->generatedAt->format('Ymd');

        return $format === 'pdf'
            ? $this->download($this->exports->portfolioPdf($actor, $board, $request->ip()), $name.'.pdf', 'application/pdf')
            : $this->download($this->exports->portfolioExcel($actor, $board, $request->ip()), $name.'.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    private function download(string $content, string $filename, string $mime): Response
    {
        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($content),
        ]);
    }
}
