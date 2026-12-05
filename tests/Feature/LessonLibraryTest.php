<?php

declare(strict_types=1);

use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->manager = User::factory()->administrador()->create();
    $project = Project::factory()->archived()->create(['code' => 'PRJ-A', 'name' => 'Portal A']);
    LessonLearned::factory()->create(['project_id' => (string) $project->getKey(), 'title' => 'Compartida visible', 'category' => 'funciono', 'shared' => true]);
    LessonLearned::factory()->create(['project_id' => (string) $project->getKey(), 'title' => 'Privada oculta', 'category' => 'recomendacion', 'shared' => false]);
});

it('muestra a un gerente solo las lecciones compartidas, con su proyecto de origen', function (): void {
    $this->actingAs($this->manager)->get('/lecciones')
        ->assertOk()
        ->assertSee('Biblioteca de lecciones')
        ->assertSee('Compartida visible')
        ->assertSee('Portal A')
        ->assertDontSee('Privada oculta');
});

it('muestra al Superadmin todas las lecciones de proyectos archivados', function (): void {
    $this->actingAs(User::factory()->superadmin()->create())->get('/lecciones')
        ->assertOk()->assertSee('Compartida visible')->assertSee('Privada oculta');
});

it('filtra por categoría y por texto y muestra el estado vacío', function (): void {
    $this->actingAs($this->manager)->get('/lecciones?categoria=funciono')->assertOk()->assertSee('Compartida visible');
    $this->actingAs($this->manager)->get('/lecciones?q=zzz')->assertOk()->assertSee('No hay lecciones que coincidan');
    $this->actingAs($this->manager)->get('/lecciones?categoria=falsa')->assertOk()->assertSee('No hay lecciones que coincidan');
});

it('exige iniciar sesión y es de solo lectura', function (): void {
    $this->get('/lecciones')->assertRedirect('/login');

    $this->actingAs($this->manager)->post('/lecciones')->assertStatus(405);
});
