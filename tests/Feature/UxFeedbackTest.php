<?php

declare(strict_types=1);

use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\Support\HtmlAudit;

uses(RefreshesMongoDatabase::class);

it('muestra un resumen de errores enfocable con enlaces a los campos tras un envío inválido', function (): void {
    $response = $this->from('/login')->followingRedirects()->post('/login', ['email' => 'no-es-correo', 'password' => '']);

    $response->assertOk()
        ->assertSee('id="resumen-errores"', false)
        ->assertSee('role="alert" tabindex="-1"', false)
        ->assertSee('errores que corregir')
        ->assertSee('href="#email"', false);
});

it('no muestra el resumen cuando no hay errores', function (): void {
    $this->get('/login')->assertOk()->assertDontSee('resumen-errores');
});

it('usa el singular cuando hay un solo error', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)->from('/admin/cmi/indicadores')->followingRedirects()
        ->put('/admin/cmi/indicadores/cpi', ['target' => 1.0, 'warning' => 0.8, 'critical' => 0.9])
        ->assertOk()
        ->assertSee('Hay 1 error que corregir');
});

it('explica los estados vacíos en las listas principales', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)->get('/proyectos')->assertOk()->assertSee('No hay proyectos disponibles');
    $this->actingAs($superadmin)->get('/lecciones')->assertOk()->assertSee('Aún no hay lecciones disponibles');
    $this->actingAs($superadmin)->get('/cmi')->assertOk()->assertSee('Aún no hay proyectos en el portafolio');
});

it('renderiza páginas de error accesibles para 404, 419, 500 y 503', function (): void {
    foreach (['404', '419', '500', '503'] as $code) {
        $html = view('errors.'.$code)->render();

        expect(HtmlAudit::check($html))->toBe([])
            ->and($html)->toContain('Error '.$code);
    }
});

it('sigue mostrando la página 404 aunque no haya sesión ni errores compartidos', function (): void {
    $this->get('/ruta-que-no-existe')->assertNotFound()->assertSee('Página no encontrada')->assertDontSee('resumen-errores');
});
