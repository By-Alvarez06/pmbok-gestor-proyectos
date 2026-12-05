<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\PhaseDeliverableTemplateController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\ScorecardSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BaselineVersionController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\ClosureReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\LessonConsolidationController;
use App\Http\Controllers\LessonLearnedController;
use App\Http\Controllers\LessonLibraryController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\PerformanceMeasurementController;
use App\Http\Controllers\ProjectAccessController;
use App\Http\Controllers\ProjectCharterController;
use App\Http\Controllers\ProjectClosureController;
use App\Http\Controllers\ProjectControlController;
use App\Http\Controllers\ProjectDeliverableController;
use App\Http\Controllers\ProjectExecutionController;
use App\Http\Controllers\ProjectPhaseController;
use App\Http\Controllers\ProjectPlanController;
use App\Http\Controllers\ProjectTaskController;
use App\Http\Controllers\RiskTrackingController;
use App\Http\Controllers\ScorecardController;
use App\Http\Controllers\ScorecardDataController;
use App\Http\Controllers\StakeholderController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\WorkEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StatusController::class, 'show'])->name('status.home');
Route::get('/estado', [StatusController::class, 'show'])->name('status.show');
Route::get('/health', [StatusController::class, 'health'])->name('status.health');
Route::get('/metrics', [MetricsController::class, 'show'])->name('metrics');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/contrasena/olvide', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/contrasena/olvide', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/contrasena/restablecer/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/contrasena/restablecer', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->withoutMiddleware('active.user')
        ->name('logout');

    Route::get('/panel', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/cmi', [ScorecardController::class, 'portfolio'])->name('cmi.portfolio');
    Route::get('/cmi/exportar/{format}', [ScorecardController::class, 'exportPortfolio'])->whereIn('format', ['pdf', 'excel'])->name('cmi.portfolio.export');
    Route::get('/admin/cmi/indicadores', [ScorecardSettingsController::class, 'index'])->name('admin.scorecard.index');
    Route::put('/admin/cmi/indicadores/{key}', [ScorecardSettingsController::class, 'update'])->name('admin.scorecard.update');
    Route::delete('/admin/cmi/indicadores/{key}', [ScorecardSettingsController::class, 'reset'])->name('admin.scorecard.reset');
    Route::get('/lecciones', [LessonLibraryController::class, 'index'])->name('lessons.library');

    Route::prefix('proyectos')->name('projects.')->group(function (): void {
        Route::get('/', [ProjectAccessController::class, 'index'])->name('index');
        Route::get('/{project}', [ProjectAccessController::class, 'show'])->name('show');
        Route::put('/{project}', [ProjectAccessController::class, 'update'])->name('update');

        Route::get('/{project}/cmi', [ScorecardController::class, 'project'])->name('cmi.show');
        Route::get('/{project}/cmi/exportar/{format}', [ScorecardController::class, 'exportProject'])->whereIn('format', ['pdf', 'excel'])->name('cmi.export');
        Route::post('/{project}/cmi/satisfaccion', [ScorecardDataController::class, 'satisfaction'])->name('cmi.satisfaction.store');
        Route::post('/{project}/cmi/capacitacion', [ScorecardDataController::class, 'training'])->name('cmi.training.store');
        Route::post('/{project}/cmi/equipo', [ScorecardDataController::class, 'movement'])->name('cmi.movement.store');
        Route::delete('/{project}/cmi/{kind}/{record}', [ScorecardDataController::class, 'destroy'])->whereIn('kind', ['satisfaccion', 'capacitacion', 'equipo'])->name('cmi.record.destroy');

        Route::get('/{project}/acta', [ProjectCharterController::class, 'show'])->name('charter.show');
        Route::put('/{project}/acta', [ProjectCharterController::class, 'update'])->name('charter.update');
        Route::post('/{project}/acta/decision', [ProjectCharterController::class, 'decide'])->name('charter.decide');

        Route::get('/{project}/planificacion', [ProjectPlanController::class, 'show'])->name('plan.show');
        Route::put('/{project}/planificacion/enfoque', [ProjectPlanController::class, 'approach'])->name('plan.approach');
        Route::get('/{project}/planificacion/{section}', [ProjectPlanController::class, 'section'])->name('plan.section');
        Route::post('/{project}/planificacion/{section}', [ProjectPlanController::class, 'store'])->name('plan.item.store');
        Route::put('/{project}/planificacion/{section}/{item}', [ProjectPlanController::class, 'update'])->name('plan.item.update');
        Route::delete('/{project}/planificacion/{section}/{item}', [ProjectPlanController::class, 'destroy'])->name('plan.item.destroy');

        Route::get('/{project}/ejecucion', [ProjectExecutionController::class, 'show'])->name('execution.show');
        Route::post('/{project}/ejecucion/tareas', [ProjectTaskController::class, 'store'])->name('execution.tasks.store');
        Route::put('/{project}/ejecucion/tareas/{task}', [ProjectTaskController::class, 'update'])->name('execution.tasks.update');
        Route::patch('/{project}/ejecucion/tareas/{task}/estado', [ProjectTaskController::class, 'move'])->name('execution.tasks.move');
        Route::delete('/{project}/ejecucion/tareas/{task}', [ProjectTaskController::class, 'destroy'])->name('execution.tasks.destroy');
        Route::get('/{project}/ejecucion/horas', [WorkEntryController::class, 'index'])->name('execution.entries.index');
        Route::post('/{project}/ejecucion/horas', [WorkEntryController::class, 'store'])->name('execution.entries.store');
        Route::put('/{project}/ejecucion/horas/{entry}', [WorkEntryController::class, 'update'])->name('execution.entries.update');
        Route::delete('/{project}/ejecucion/horas/{entry}', [WorkEntryController::class, 'destroy'])->name('execution.entries.destroy');
        Route::get('/{project}/ejecucion/incidentes', [IncidentController::class, 'index'])->name('execution.incidents.index');
        Route::post('/{project}/ejecucion/incidentes', [IncidentController::class, 'store'])->name('execution.incidents.store');
        Route::put('/{project}/ejecucion/incidentes/{incident}', [IncidentController::class, 'update'])->name('execution.incidents.update');
        Route::patch('/{project}/ejecucion/incidentes/{incident}/resolver', [IncidentController::class, 'resolve'])->name('execution.incidents.resolve');
        Route::patch('/{project}/ejecucion/incidentes/{incident}/reabrir', [IncidentController::class, 'reopen'])->name('execution.incidents.reopen');
        Route::delete('/{project}/ejecucion/incidentes/{incident}', [IncidentController::class, 'destroy'])->name('execution.incidents.destroy');
        Route::get('/{project}/cierre', [ProjectClosureController::class, 'show'])->name('closure.show');
        Route::get('/{project}/cierre/informe', [ClosureReportController::class, 'show'])->name('closure.report.show');
        Route::post('/{project}/cierre/informe', [ClosureReportController::class, 'generate'])->name('closure.report.generate');
        Route::get('/{project}/cierre/lecciones', [LessonConsolidationController::class, 'show'])->name('closure.lessons.show');
        Route::post('/{project}/cierre/lecciones/confirmar', [LessonConsolidationController::class, 'confirm'])->name('closure.lessons.confirm');
        Route::patch('/{project}/cierre/lecciones/{lesson}/compartir', [LessonConsolidationController::class, 'share'])->name('closure.lessons.share');
        Route::get('/{project}/seguimiento', [ProjectControlController::class, 'show'])->name('control.show');
        Route::post('/{project}/seguimiento/mediciones', [PerformanceMeasurementController::class, 'store'])->name('control.measurements.store');
        Route::get('/{project}/seguimiento/cambios', [ChangeRequestController::class, 'index'])->name('control.changes.index');
        Route::post('/{project}/seguimiento/cambios', [ChangeRequestController::class, 'store'])->name('control.changes.store');
        Route::get('/{project}/seguimiento/cambios/{change}', [ChangeRequestController::class, 'show'])->name('control.changes.show');
        Route::put('/{project}/seguimiento/cambios/{change}', [ChangeRequestController::class, 'update'])->name('control.changes.update');
        Route::delete('/{project}/seguimiento/cambios/{change}', [ChangeRequestController::class, 'destroy'])->name('control.changes.destroy');
        Route::post('/{project}/seguimiento/cambios/{change}/items', [ChangeRequestController::class, 'addItem'])->name('control.changes.items.store');
        Route::delete('/{project}/seguimiento/cambios/{change}/items/{index}', [ChangeRequestController::class, 'removeItem'])->whereNumber('index')->name('control.changes.items.destroy');
        Route::patch('/{project}/seguimiento/cambios/{change}/enviar', [ChangeRequestController::class, 'submit'])->name('control.changes.submit');
        Route::patch('/{project}/seguimiento/cambios/{change}/decision', [ChangeRequestController::class, 'decide'])->name('control.changes.decide');
        Route::get('/{project}/seguimiento/riesgos', [RiskTrackingController::class, 'index'])->name('control.risks.index');
        Route::post('/{project}/seguimiento/riesgos', [RiskTrackingController::class, 'store'])->name('control.risks.store');
        Route::patch('/{project}/seguimiento/riesgos/{tracking}/estado', [RiskTrackingController::class, 'status'])->name('control.risks.status');
        Route::delete('/{project}/seguimiento/riesgos/{tracking}', [RiskTrackingController::class, 'destroy'])->name('control.risks.destroy');
        Route::get('/{project}/seguimiento/lecciones', [LessonLearnedController::class, 'index'])->name('control.lessons.index');
        Route::post('/{project}/seguimiento/lecciones', [LessonLearnedController::class, 'store'])->name('control.lessons.store');
        Route::put('/{project}/seguimiento/lecciones/{lesson}', [LessonLearnedController::class, 'update'])->name('control.lessons.update');
        Route::delete('/{project}/seguimiento/lecciones/{lesson}', [LessonLearnedController::class, 'destroy'])->name('control.lessons.destroy');
        Route::get('/{project}/seguimiento/lineas-base', [BaselineVersionController::class, 'index'])->name('control.baselines.index');
        Route::get('/{project}/seguimiento/lineas-base/{number}', [BaselineVersionController::class, 'show'])->whereNumber('number')->name('control.baselines.show');
        Route::get('/{project}/ejecucion/entregables', [ProjectDeliverableController::class, 'index'])->name('execution.deliverables.index');
        Route::patch('/{project}/ejecucion/entregables/{deliverable}/presentar', [ProjectDeliverableController::class, 'present'])->name('execution.deliverables.present');
        Route::patch('/{project}/ejecucion/entregables/{deliverable}/decision', [ProjectDeliverableController::class, 'decide'])->name('execution.deliverables.decide');
        Route::patch('/{project}/ejecucion/entregables/{deliverable}/reabrir', [ProjectDeliverableController::class, 'reopen'])->name('execution.deliverables.reopen');

        Route::get('/{project}/interesados', [StakeholderController::class, 'index'])->name('stakeholders.index');
        Route::get('/{project}/interesados/crear', [StakeholderController::class, 'create'])->name('stakeholders.create');
        Route::post('/{project}/interesados', [StakeholderController::class, 'store'])->name('stakeholders.store');
        Route::get('/{project}/interesados/{stakeholder}/editar', [StakeholderController::class, 'edit'])->name('stakeholders.edit');
        Route::put('/{project}/interesados/{stakeholder}', [StakeholderController::class, 'update'])->name('stakeholders.update');
        Route::delete('/{project}/interesados/{stakeholder}', [StakeholderController::class, 'destroy'])->name('stakeholders.destroy');

        Route::patch('/{project}/entregables/{template}', [ProjectPhaseController::class, 'toggleDeliverable'])
            ->name('deliverables.toggle');
        Route::post('/{project}/transiciones', [ProjectPhaseController::class, 'requestTransition'])
            ->name('transitions.request');
        Route::post('/{project}/transiciones/retroceder', [ProjectPhaseController::class, 'rollback'])
            ->name('transitions.rollback');
        Route::post('/{project}/transiciones/{transition}/aprobar', [ProjectPhaseController::class, 'approveTransition'])
            ->name('transitions.approve');
        Route::post('/{project}/transiciones/{transition}/rechazar', [ProjectPhaseController::class, 'rejectTransition'])
            ->name('transitions.reject');
    });

    Route::get('/admin/auditoria', [AuditLogController::class, 'index'])->name('admin.audit.index');

    Route::prefix('admin/entregables')->name('admin.deliverables.')->group(function (): void {
        Route::get('/', [PhaseDeliverableTemplateController::class, 'index'])->name('index');
        Route::get('/crear', [PhaseDeliverableTemplateController::class, 'create'])->name('create');
        Route::post('/', [PhaseDeliverableTemplateController::class, 'store'])->name('store');
        Route::get('/{template}/editar', [PhaseDeliverableTemplateController::class, 'edit'])->name('edit');
        Route::put('/{template}', [PhaseDeliverableTemplateController::class, 'update'])->name('update');
        Route::patch('/{template}/estado', [PhaseDeliverableTemplateController::class, 'toggleStatus'])->name('toggle-status');
    });

    Route::prefix('admin/proyectos')->name('admin.projects.')->group(function (): void {
        Route::get('/crear', [AdminProjectController::class, 'create'])->name('create');
        Route::post('/', [AdminProjectController::class, 'store'])->name('store');
        Route::get('/{project}/editar', [AdminProjectController::class, 'edit'])->name('edit');
        Route::put('/{project}', [AdminProjectController::class, 'update'])->name('update');
    });

    Route::prefix('admin/usuarios')->name('admin.users.')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/crear', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/editar', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/estado', [UserController::class, 'toggleStatus'])->name('toggle-status');
    });
});
