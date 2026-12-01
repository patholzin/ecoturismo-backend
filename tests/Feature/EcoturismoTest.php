<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EcoturismoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $visitor;

    private Servicio $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'password' => 'password123', 'role' => 'admin']);
        $this->visitor = User::create(['name' => 'Visitante', 'email' => 'user@test.local', 'password' => 'password123']);
        $category = Categoria::create(['nombre' => 'Senderismo']);
        $this->service = Servicio::create(['usuario_id' => $this->admin->id, 'categoria_id' => $category->id, 'titulo' => 'Bosque', 'descripcion' => 'Sendero', 'duracion' => '2 horas', 'precio' => 150, 'cupo' => 4]);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace(['servicio_id' => $this->service->id, 'fecha_reservacion' => now()->addDays(2)->toDateString(), 'numero_personas' => 2, 'metodo_pago' => 'efectivo'], $overrides);
    }

    public function test_public_catalog_and_authentication(): void
    {
        $this->getJson('/api/servicios')->assertOk()->assertJsonPath('data.0.titulo', 'Bosque');
        $this->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/register', ['name' => 'Nuevo', 'email' => 'new@test.local', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'admin'])->assertOk()->assertJsonPath('user.role', 'usuario')->assertJsonStructure(['token']);
        $login = $this->postJson('/api/login', ['email' => 'user@test.local', 'password' => 'password123'])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('token')];
        $this->getJson('/api/me', $headers)->assertOk()->assertJsonPath('email', 'user@test.local');
        $this->postJson('/api/logout', [], $headers)->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 1); // Solo permanece el token del registro.
    }

    public function test_visitor_cannot_modify_catalog_or_other_accounts(): void
    {
        Sanctum::actingAs($this->visitor);
        $this->postJson('/api/servicios', [])->assertForbidden();
        $this->getJson('/api/usuarios')->assertForbidden();
        $this->patchJson('/api/me', ['role' => 'admin'])->assertOk()->assertJsonPath('role', 'usuario');
    }

    public function test_booking_computes_total_enforces_capacity_and_notifies(): void
    {
        Sanctum::actingAs($this->visitor);
        $this->postJson('/api/reservaciones', $this->payload(['precio_pagado' => 1, 'estado' => 'pagado']))->assertCreated()->assertJsonPath('precio_pagado', '300.00')->assertJsonPath('estado', 'pendiente');
        $this->postJson('/api/reservaciones', $this->payload(['numero_personas' => 3]))->assertUnprocessable();
        $this->assertDatabaseCount('reservaciones', 1);
        $this->assertDatabaseCount('notificaciones', 1);
        $this->postJson('/api/reservaciones', $this->payload(['fecha_reservacion' => now()->subDay()->toDateString()]))->assertUnprocessable();
    }

    public function test_batch_is_atomic_when_capacity_is_exceeded(): void
    {
        Sanctum::actingAs($this->visitor);
        $this->postJson('/api/reservaciones/lote', ['reservaciones' => [$this->payload(['numero_personas' => 3]), $this->payload(['numero_personas' => 2])]])->assertUnprocessable();
        $this->assertDatabaseCount('reservaciones', 0);
        $this->assertDatabaseCount('notificaciones', 0);
    }

    public function test_ownership_favorites_and_notifications(): void
    {
        Sanctum::actingAs($this->visitor);
        $b = $this->postJson('/api/reservaciones', $this->payload())->assertCreated()->json();
        $favorite = $this->postJson('/api/favoritos', ['servicio_id' => $this->service->id])->assertCreated()->json();
        $this->postJson('/api/favoritos', ['servicio_id' => $this->service->id])->assertCreated();
        $this->assertDatabaseCount('favoritos', 1);
        $other = User::create(['name' => 'Otra', 'email' => 'other@test.local', 'password' => 'password123']);
        Sanctum::actingAs($other);
        $this->getJson('/api/reservaciones/'.$b['id'])->assertForbidden();
        $this->deleteJson('/api/favoritos/'.$favorite['id'])->assertForbidden();
        $this->patchJson('/api/notificaciones/1/leer')->assertForbidden();
        Sanctum::actingAs($this->visitor);
        $this->patchJson('/api/reservaciones/'.$b['id'].'/cancelar', ['motivo_cancelacion' => 'Cambio de planes'])->assertOk()->assertJsonPath('estado', 'cancelado');
        $this->postJson('/api/reservaciones', $this->payload(['numero_personas' => 4]))->assertCreated();
    }

    public function test_state_machine_and_verified_reviews(): void
    {
        Sanctum::actingAs($this->visitor);
        $b = $this->postJson('/api/reservaciones', $this->payload(['fecha_reservacion' => today()->toDateString()]))->json();
        $this->patchJson('/api/reservaciones/'.$b['id'].'/confirmar')->assertForbidden();
        $this->postJson('/api/resenas', ['reservacion_id' => $b['id'], 'calificacion' => 5])->assertUnprocessable();
        Sanctum::actingAs($this->admin);
        $url = '/api/reservaciones/'.$b['id'].'/estado';
        $this->patchJson($url, ['estado' => 'completado'])->assertUnprocessable();
        foreach (['pagado', 'confirmado', 'completado'] as $state) {
            $this->patchJson($url, ['estado' => $state])->assertOk()->assertJsonPath('estado', $state);
        }
        $this->getJson('/api/reservaciones/reporte/ventas')->assertOk()->assertJsonPath('reservaciones', 1);
        Sanctum::actingAs($this->visitor);
        $this->postJson('/api/resenas', ['reservacion_id' => $b['id'], 'calificacion' => 5, 'comentario' => 'Muy bien'])->assertCreated();
        $this->postJson('/api/resenas', ['reservacion_id' => $b['id'], 'calificacion' => 4])->assertUnprocessable();
    }

    public function test_suspension_revokes_access_and_category_history_is_preserved(): void
    {
        Sanctum::actingAs($this->admin);
        $this->deleteJson('/api/categorias/'.$this->service->categoria_id)->assertUnprocessable();
        $this->patchJson('/api/usuarios/'.$this->admin->id, ['role' => 'usuario'])->assertUnprocessable();
        $this->patchJson('/api/usuarios/'.$this->visitor->id, ['suspended_indefinitely' => true])->assertOk();
        $this->postJson('/api/login', ['email' => 'user@test.local', 'password' => 'password123'])->assertForbidden();
        Sanctum::actingAs($this->visitor->fresh());
        $this->getJson('/api/me')->assertForbidden();
    }
}
