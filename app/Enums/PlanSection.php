<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\ProjectPlan;
use Illuminate\Validation\Rule;

/**
 * Secciones listables del plan: describe sus campos y reglas para el formulario genérico (spec 006).
 */
enum PlanSection: string
{
    case Alcance = 'alcance';
    case Cronograma = 'cronograma';
    case Presupuesto = 'presupuesto';
    case Equipo = 'equipo';
    case Raci = 'raci';
    case Riesgos = 'riesgos';
    case Comunicaciones = 'comunicaciones';
    case Calidad = 'calidad';

    public const array BUDGET_CATEGORIES = [
        'personal' => 'Personal',
        'infraestructura' => 'Infraestructura',
        'licencias' => 'Licencias y herramientas',
        'servicios' => 'Servicios de terceros',
        'contingencia' => 'Contingencia',
        'otros' => 'Otros',
    ];

    public const array FREQUENCIES = [
        'diaria' => 'Diaria',
        'semanal' => 'Semanal',
        'quincenal' => 'Quincenal',
        'mensual' => 'Mensual',
        'por_hito' => 'Por hito',
    ];

    public const array PRIORITIES = ['alta' => 'Alta', 'media' => 'Media', 'baja' => 'Baja'];

    public const array SCALE = ['1' => '1 – Muy baja', '2' => '2 – Baja', '3' => '3 – Media', '4' => '4 – Alta', '5' => '5 – Muy alta'];

    /** Campo del documento donde se guarda la lista. */
    public function key(): string
    {
        return match ($this) {
            self::Alcance => 'scope',
            self::Cronograma => 'schedule',
            self::Presupuesto => 'budget',
            self::Equipo => 'team',
            self::Raci => 'raci',
            self::Riesgos => 'risks',
            self::Comunicaciones => 'communications',
            self::Calidad => 'quality',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Alcance => 'Alcance (EDT o backlog)',
            self::Cronograma => 'Cronograma e hitos',
            self::Presupuesto => 'Presupuesto por partidas',
            self::Equipo => 'Equipo',
            self::Raci => 'Matriz RACI',
            self::Riesgos => 'Registro de riesgos',
            self::Comunicaciones => 'Plan de comunicaciones',
            self::Calidad => 'Criterios de calidad y aceptación',
        };
    }

    public function itemLabel(): string
    {
        return match ($this) {
            self::Alcance => 'elemento de alcance',
            self::Cronograma => 'actividad',
            self::Presupuesto => 'partida',
            self::Equipo => 'miembro del equipo',
            self::Raci => 'fila de la matriz RACI',
            self::Riesgos => 'riesgo',
            self::Comunicaciones => 'comunicación',
            self::Calidad => 'criterio',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Alcance => 'Descompone el alcance en paquetes de trabajo (EDT) o en un backlog priorizado, según el enfoque.',
            self::Cronograma => 'Actividades con fechas, dependencias e hitos; se dibujan en un diagrama de Gantt.',
            self::Presupuesto => 'Estimación de costos por partida; su total es la línea base de costo.',
            self::Equipo => 'Personas que participan en el proyecto y su rol.',
            self::Raci => 'Quién es Responsable, Aprobador, Consultado e Informado en cada actividad.',
            self::Riesgos => 'Riesgos con probabilidad, impacto, severidad calculada, respuesta y responsable.',
            self::Comunicaciones => 'A quién, qué, con qué frecuencia y por qué canal se comunica el proyecto.',
            self::Calidad => 'Criterios de calidad y de aceptación de los entregables (opcional).',
        };
    }

    /**
     * Campos del formulario y de la tabla de la sección.
     *
     * @return list<array{name: string, label: string, type: string, required: bool, max?: int, min?: float|int, hint?: string, options?: array<string, string>, after_or_equal?: string, decimals?: bool}>
     */
    public function fields(ProjectPlan $plan): array
    {
        return match ($this) {
            self::Alcance => [
                ['name' => 'code', 'label' => 'Código EDT', 'type' => 'text', 'required' => $plan->approach === DevelopmentApproach::Predictivo, 'max' => 20, 'hint' => 'Ej. 1.2. Obligatorio en enfoque predictivo.'],
                ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'max' => 160],
                ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'required' => false, 'max' => 500],
                ['name' => 'priority', 'label' => 'Prioridad', 'type' => 'select', 'required' => $plan->approach === DevelopmentApproach::Agil, 'options' => self::PRIORITIES, 'hint' => 'Obligatoria en enfoque ágil.'],
            ],
            self::Cronograma => [
                ['name' => 'name', 'label' => 'Actividad', 'type' => 'text', 'required' => true, 'max' => 160],
                ['name' => 'start_date', 'label' => 'Inicio', 'type' => 'date', 'required' => true],
                ['name' => 'end_date', 'label' => 'Fin', 'type' => 'date', 'required' => false, 'after_or_equal' => 'start_date', 'hint' => 'Obligatorio salvo que sea un hito.'],
                ['name' => 'is_milestone', 'label' => 'Es un hito', 'type' => 'checkbox', 'required' => false, 'hint' => 'Un hito dura un solo día: su fin es igual a su inicio.'],
                ['name' => 'depends_on', 'label' => 'Depende de', 'type' => 'multiselect', 'required' => false, 'options' => $plan->activityOptions()],
            ],
            self::Presupuesto => [
                ['name' => 'name', 'label' => 'Partida', 'type' => 'text', 'required' => true, 'max' => 160],
                ['name' => 'category', 'label' => 'Categoría', 'type' => 'select', 'required' => true, 'options' => self::BUDGET_CATEGORIES],
                ['name' => 'amount', 'label' => 'Monto (USD)', 'type' => 'number', 'required' => true, 'min' => 0, 'decimals' => true],
            ],
            self::Equipo => [
                ['name' => 'name', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'max' => 160],
                ['name' => 'role', 'label' => 'Rol en el proyecto', 'type' => 'text', 'required' => true, 'max' => 160],
            ],
            self::Raci => [
                ['name' => 'activity', 'label' => 'Actividad o responsabilidad', 'type' => 'text', 'required' => true, 'max' => 160],
                ['name' => 'responsible', 'label' => 'Responsable (R)', 'type' => 'select', 'required' => true, 'options' => $plan->teamOptions()],
                ['name' => 'accountable', 'label' => 'Aprobador (A)', 'type' => 'select', 'required' => true, 'options' => $plan->teamOptions()],
                ['name' => 'consulted', 'label' => 'Consultados (C)', 'type' => 'multiselect', 'required' => false, 'options' => $plan->teamOptions()],
                ['name' => 'informed', 'label' => 'Informados (I)', 'type' => 'multiselect', 'required' => false, 'options' => $plan->teamOptions()],
            ],
            self::Riesgos => [
                ['name' => 'description', 'label' => 'Riesgo', 'type' => 'textarea', 'required' => true, 'max' => 300],
                ['name' => 'probability', 'label' => 'Probabilidad', 'type' => 'select', 'required' => true, 'options' => self::SCALE],
                ['name' => 'impact', 'label' => 'Impacto', 'type' => 'select', 'required' => true, 'options' => self::SCALE],
                ['name' => 'response', 'label' => 'Respuesta', 'type' => 'textarea', 'required' => true, 'max' => 500],
                ['name' => 'owner', 'label' => 'Responsable', 'type' => 'text', 'required' => true, 'max' => 120],
            ],
            self::Comunicaciones => [
                ['name' => 'audience', 'label' => 'Audiencia', 'type' => 'text', 'required' => true, 'max' => 160],
                ['name' => 'information', 'label' => 'Información a comunicar', 'type' => 'textarea', 'required' => true, 'max' => 300],
                ['name' => 'frequency', 'label' => 'Frecuencia', 'type' => 'select', 'required' => true, 'options' => self::FREQUENCIES],
                ['name' => 'channel', 'label' => 'Canal', 'type' => 'text', 'required' => true, 'max' => 120],
                ['name' => 'owner', 'label' => 'Responsable', 'type' => 'text', 'required' => true, 'max' => 120],
            ],
            self::Calidad => [
                ['name' => 'deliverable', 'label' => 'Entregable', 'type' => 'text', 'required' => true, 'max' => 160],
                ['name' => 'criterion', 'label' => 'Criterio de calidad', 'type' => 'textarea', 'required' => true, 'max' => 300],
                ['name' => 'acceptance_criteria', 'label' => 'Criterio de aceptación', 'type' => 'textarea', 'required' => true, 'max' => 300],
            ],
        };
    }

    /**
     * Reglas de validación derivadas de los campos.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(ProjectPlan $plan): array
    {
        $rules = [];

        foreach ($this->fields($plan) as $field) {
            $name = $field['name'];
            $presence = match (true) {
                $field['type'] === 'checkbox' => 'sometimes',
                $field['required'] => 'required',
                default => 'nullable',
            };

            $rules[$name] = [$presence, ...match ($field['type']) {
                'text', 'textarea' => ['string', 'max:'.($field['max'] ?? 255)],
                'number' => ['numeric', 'min:'.($field['min'] ?? 0), ...(($field['decimals'] ?? false) ? ['decimal:0,2'] : [])],
                'date' => ['date', ...(isset($field['after_or_equal']) ? ['after_or_equal:'.$field['after_or_equal']] : [])],
                'select' => [Rule::in(array_keys($field['options'] ?? []))],
                'multiselect' => ['array'],
                default => ['boolean'],
            }];

            if ($field['type'] === 'multiselect') {
                $rules[$name.'.*'] = ['string', Rule::in(array_keys($field['options'] ?? []))];
            }
        }

        return $rules;
    }
}
