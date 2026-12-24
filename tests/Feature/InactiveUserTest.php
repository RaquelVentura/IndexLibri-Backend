<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactiveUserTest extends TestCase
{
    use RefreshDatabase;

    private function me(string $token)
    {
        // Olvida al usuario de la petición anterior
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('/api/me');
    }

    private function token(User $user): string
    {
        return $user->createToken('prueba')->plainTextToken;
    }

    public function test_un_usuario_inactivo_no_puede_usar_su_token(): void
    {
        $client = $this->createUser();
        $token = $this->token($client);
        $this->me($token)->assertOk();

        $client->update(['active' => false]);

        $this->me($token)->assertUnauthorized();
    }

    public function test_desactivar_cierra_las_sesiones_aunque_luego_se_reactive(): void
    {
        $admin = $this->token($this->createUser(Role::ADMINISTRADOR));
        $client = $this->createUser();
        $token = $this->token($client);

        $this->withToken($admin)->deleteJson("/api/users/{$client->id}")->assertOk();
        $client->fresh()->update(['active' => true]);

        $this->me($token)->assertUnauthorized();
    }

    public function test_desactivar_desde_la_edicion_tambien_cierra_las_sesiones(): void
    {
        $admin = $this->token($this->createUser(Role::ADMINISTRADOR));
        $client = $this->createUser();
        $token = $this->token($client);

        $this->withToken($admin)->putJson("/api/users/{$client->id}", ['active' => false])->assertOk();
        $client->fresh()->update(['active' => true]);

        $this->me($token)->assertUnauthorized();
    }

    public function test_editar_otros_datos_no_cierra_las_sesiones(): void
    {
        $admin = $this->token($this->createUser(Role::ADMINISTRADOR));
        $client = $this->createUser();
        $token = $this->token($client);

        $this->withToken($admin)->putJson("/api/users/{$client->id}", ['name' => 'Otro'])->assertOk();

        $this->me($token)->assertOk();
    }
}
