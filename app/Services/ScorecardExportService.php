<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\Scorecard\PortfolioScorecard;
use App\Support\Scorecard\ProjectScorecard;
use Dompdf\Dompdf;
use Dompdf\Options;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Exportación a PDF y Excel de los cuadros de mando, a partir de los mismos objetos que se ven en pantalla (spec 010, US5).
 */
final class ScorecardExportService
{
    public function __construct(private readonly AuditService $auditService) {}

    public function projectPdf(User $actor, ProjectScorecard $scorecard, ?string $ip = null): string
    {
        $this->record($actor, 'project', 'pdf', (string) $scorecard->project->getKey(), $ip);

        return $this->pdf(view('cmi.export-project', ['scorecard' => $scorecard])->render());
    }

    public function portfolioPdf(User $actor, PortfolioScorecard $portfolio, ?string $ip = null): string
    {
        $this->record($actor, 'portfolio', 'pdf', null, $ip);

        return $this->pdf(view('cmi.export-portfolio', ['portfolio' => $portfolio])->render());
    }

    public function projectExcel(User $actor, ProjectScorecard $scorecard, ?string $ip = null): string
    {
        $this->record($actor, 'project', 'excel', (string) $scorecard->project->getKey(), $ip);

        return $this->xlsx(function (Writer $writer) use ($scorecard): void {
            $first = true;
            foreach ($scorecard->byPerspective() as $results) {
                $perspective = $results[0]->definition->perspective->label();
                $this->sheet($writer, mb_substr($perspective, 0, 31), $first);
                $first = false;
                $writer->addRow(Row::fromValues(['Indicador', 'Valor', 'Valor (texto)', 'Meta', 'Estado', 'Umbrales', 'Tendencia']));
                foreach ($results as $result) {
                    $writer->addRow(Row::fromValues([
                        $result->definition->name, $result->value, $result->display(), $result->definition->format($result->definition->target),
                        $result->status->label(), $result->definition->thresholdText(), $result->trend,
                    ]));
                }
            }

            $this->sheet($writer, 'Resumen', $first);
            $writer->addRow(Row::fromValues(['Proyecto', $scorecard->project->code.' · '.$scorecard->project->name]));
            $writer->addRow(Row::fromValues(['Salud general', $scorecard->health->label()]));
            $writer->addRow(Row::fromValues(['Generado', $scorecard->generatedAt->format('Y-m-d H:i')]));
            if ($scorecard->budget !== null) {
                $writer->addRow(Row::fromValues(['Presupuesto (BAC)', $scorecard->budget['bac']]));
                $writer->addRow(Row::fromValues(['Costo real (AC)', $scorecard->budget['ac']]));
            }
        });
    }

    public function portfolioExcel(User $actor, PortfolioScorecard $portfolio, ?string $ip = null): string
    {
        $this->record($actor, 'portfolio', 'excel', null, $ip);
        $data = $portfolio->toArray();

        return $this->xlsx(function (Writer $writer) use ($data): void {
            $this->sheet($writer, 'Ranking de salud', true);
            $writer->addRow(Row::fromValues(['Puesto', 'Proyecto', 'Gerente', 'Fase', 'Salud', 'Puntuación', 'Indicadores en rojo', 'Indicadores en ámbar']));
            foreach ($data['ranking'] as $row) {
                $writer->addRow(Row::fromValues([$row['position'], $row['project'], $row['manager'], $row['phase'], $row['health'], $row['score'], $row['red'], $row['amber']]));
            }

            $this->sheet($writer, 'Presupuesto', false);
            $writer->addRow(Row::fromValues(['Proyecto', 'Presupuesto (BAC)', 'Ejecutado (AC)', '% ejecutado']));
            foreach ($data['budget']['rows'] as $row) {
                $writer->addRow(Row::fromValues([$row['project'], $row['bac'], $row['ac'], $row['percent']]));
            }
            $writer->addRow(Row::fromValues(['Total', $data['budget']['total_budget'], $data['budget']['total_actual'], $data['budget']['executed_percent']]));
            foreach ($data['budget']['without_baseline'] as $name) {
                $writer->addRow(Row::fromValues([$name, 'Sin presupuesto base']));
            }
        });
    }

    private function sheet(Writer $writer, string $name, bool $first): void
    {
        $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName($name);
    }

    /**
     * @param  callable(Writer): void  $fill
     */
    private function xlsx(callable $fill): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cmi');
        $writer = new Writer;
        $writer->openToFile($path);
        $fill($writer);
        $writer->close();

        $content = (string) file_get_contents($path);
        @unlink($path);

        return $content;
    }

    private function pdf(string $html): string
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function record(User $actor, string $board, string $format, ?string $projectId, ?string $ip): void
    {
        $this->auditService->record($actor, 'scorecard.exported', 'scorecard', $projectId, null, ['board' => $board, 'format' => $format], $ip);
    }
}
