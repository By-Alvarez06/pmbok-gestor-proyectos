<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PerformanceDomain;
use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use Illuminate\Database\Seeder;

/**
 * Inicializa de forma idempotente el catálogo base de 15 entregables PMBOK 7 por fase.
 */
class PhaseDeliverableTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::defaults() as $item) {
            PhaseDeliverableTemplate::query()->firstOrCreate(
                ['code' => $item['code']],
                $item,
            );
        }
    }

    /**
     * @return list<array{
     *     code: string,
     *     phase: string,
     *     name: string,
     *     description: string,
     *     performance_domains: list<string>,
     *     is_required: bool,
     *     is_active: bool,
     *     sort_order: int
     * }>
     */
    public static function defaults(): array
    {
        return [
            [
                'code' => 'ini-acta-constitucion',
                'phase' => ProjectPhase::Inicio->value,
                'name' => 'Acta de constitución del proyecto',
                'description' => 'Define objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares.',
                'performance_domains' => [PerformanceDomain::EnfoqueDesarrollo->value, PerformanceDomain::Interesados->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'ini-registro-interesados',
                'phase' => ProjectPhase::Inicio->value,
                'name' => 'Registro de interesados y matriz poder/interés',
                'description' => 'Identifica actores clave, nivel de influencia e interés y estrategia inicial de involucramiento.',
                'performance_domains' => [PerformanceDomain::Interesados->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'ini-aprobacion-sponsor',
                'phase' => ProjectPhase::Inicio->value,
                'name' => 'Aprobación inicial del sponsor',
                'description' => 'Respaldo formal del patrocinador para habilitar el arranque y pasar a planificación.',
                'performance_domains' => [PerformanceDomain::Interesados->value, PerformanceDomain::EnfoqueDesarrollo->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'pla-enfoque-desarrollo',
                'phase' => ProjectPhase::Planificacion->value,
                'name' => 'Selección del enfoque de desarrollo (predictivo, ágil o híbrido)',
                'description' => 'Sustenta la cadencia de entrega y el enfoque metodológico más adecuado para el proyecto.',
                'performance_domains' => [PerformanceDomain::EnfoqueDesarrollo->value, PerformanceDomain::Planificacion->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'pla-alcance-edt-backlog',
                'phase' => ProjectPhase::Planificacion->value,
                'name' => 'Alcance y estructura de desglose del trabajo (EDT/WBS o backlog)',
                'description' => 'Descompone entregables y alcance aprobado en paquetes de trabajo o elementos priorizados.',
                'performance_domains' => [PerformanceDomain::Planificacion->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'pla-cronograma-presupuesto',
                'phase' => ProjectPhase::Planificacion->value,
                'name' => 'Cronograma con hitos y presupuesto base',
                'description' => 'Establece dependencias, hitos principales y estimación presupuestaria de referencia.',
                'performance_domains' => [PerformanceDomain::Planificacion->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'pla-raci-riesgos-comunicaciones',
                'phase' => ProjectPhase::Planificacion->value,
                'name' => 'Matriz RACI, riesgos iniciales y plan de comunicaciones',
                'description' => 'Asigna responsabilidades del equipo, registra riesgos tempranos y acuerda canales de comunicación.',
                'performance_domains' => [PerformanceDomain::Equipo->value, PerformanceDomain::Incertidumbre->value, PerformanceDomain::Interesados->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'code' => 'pla-criterios-calidad',
                'phase' => ProjectPhase::Planificacion->value,
                'name' => 'Criterios de calidad y aceptación',
                'description' => 'Documenta métricas de calidad y definiciones de terminado para los entregables del proyecto.',
                'performance_domains' => [PerformanceDomain::Planificacion->value, PerformanceDomain::Entrega->value],
                'is_required' => false,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'code' => 'eje-seguimiento-tareas',
                'phase' => ProjectPhase::Ejecucion->value,
                'name' => 'Seguimiento de tareas y avance del trabajo',
                'description' => 'Controla la ejecución operativa de tareas asignadas y progreso de los paquetes de trabajo.',
                'performance_domains' => [PerformanceDomain::TrabajoProyecto->value, PerformanceDomain::Equipo->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'eje-horas-costos-reales',
                'phase' => ProjectPhase::Ejecucion->value,
                'name' => 'Registro de horas y costos reales',
                'description' => 'Consolida esfuerzo invertido y costo real devengado durante la construcción del producto.',
                'performance_domains' => [PerformanceDomain::TrabajoProyecto->value, PerformanceDomain::Medicion->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'eje-incidentes-aceptacion',
                'phase' => ProjectPhase::Ejecucion->value,
                'name' => 'Gestión de incidentes y aceptación parcial de entregables',
                'description' => 'Atiende bloqueos operativos y registra la conformidad parcial de los entregables construidos.',
                'performance_domains' => [PerformanceDomain::Entrega->value, PerformanceDomain::TrabajoProyecto->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'seg-valor-ganado-semaforos',
                'phase' => ProjectPhase::SeguimientoControl->value,
                'name' => 'Análisis de valor ganado y semáforos de desempeño',
                'description' => 'Evalúa variación de costo, cronograma, índices CPI/SPI y pronósticos frente a las líneas base.',
                'performance_domains' => [PerformanceDomain::Medicion->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'seg-riesgos-cambios-lecciones',
                'phase' => ProjectPhase::SeguimientoControl->value,
                'name' => 'Seguimiento de riesgos, cambios y lecciones en curso',
                'description' => 'Supervisa respuestas a riesgos, solicitudes de cambio aprobadas y aprendizajes del ciclo.',
                'performance_domains' => [PerformanceDomain::Incertidumbre->value, PerformanceDomain::Medicion->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'cie-aceptacion-informe-final',
                'phase' => ProjectPhase::Cierre->value,
                'name' => 'Aceptación formal de entregables e informe final',
                'description' => 'Confirma recepción definitiva del producto y resume resultados reales frente a líneas base.',
                'performance_domains' => [PerformanceDomain::Entrega->value, PerformanceDomain::Medicion->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'cie-lecciones-aprendidas',
                'phase' => ProjectPhase::Cierre->value,
                'name' => 'Consolidación de lecciones aprendidas',
                'description' => 'Documenta buenas prácticas y recomendaciones organizacionales previas al archivo en solo lectura.',
                'performance_domains' => [PerformanceDomain::Entrega->value, PerformanceDomain::TrabajoProyecto->value],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];
    }
}
