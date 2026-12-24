<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('covers');
    }

    private function jpg(): UploadedFile
    {
        return $this->file("\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9");
    }

    // Un archivo real y no UploadedFile::fake(), que deduce el tipo por el nombre
    private function file(string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'portada');
        file_put_contents($path, $content);

        return new UploadedFile($path, 'foto.jpg', test: true);
    }

    public function test_el_encargado_sube_y_reemplaza_una_portada(): void
    {
        $book = $this->createBook();
        Sanctum::actingAs($this->createUser(Role::ENCARGADO));

        $this->postJson("/api/books/{$book->id}/portada", ['cover' => $this->jpg()])->assertOk();
        $first = $book->fresh()->cover_path;
        Storage::disk('covers')->assertExists($first);

        $url = $this->postJson("/api/books/{$book->id}/portada", ['cover' => $this->jpg()])->json('data.cover_url');
        $second = $book->fresh()->cover_path;

        $this->assertStringContainsString($second, $url);
        Storage::disk('covers')->assertExists($second);
        Storage::disk('covers')->assertMissing($first);
    }

    public function test_un_cliente_no_puede_cambiar_portadas(): void
    {
        $book = $this->createBook();
        Sanctum::actingAs($this->createUser());

        $this->postJson("/api/books/{$book->id}/portada", ['cover' => $this->jpg()])->assertForbidden();
        $this->deleteJson("/api/books/{$book->id}/portada")->assertForbidden();
    }

    public function test_no_acepta_archivos_que_no_son_imagenes(): void
    {
        $book = $this->createBook();
        Sanctum::actingAs($this->createUser(Role::ADMINISTRADOR));
        $file = $this->file('<html><script>alert(1)</script></html>');

        $this->postJson("/api/books/{$book->id}/portada", ['cover' => $file])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cover');
    }

    public function test_al_eliminar_un_libro_se_borra_su_portada(): void
    {
        $book = $this->createBook();
        Sanctum::actingAs($this->createUser(Role::ADMINISTRADOR));
        $this->postJson("/api/books/{$book->id}/portada", ['cover' => $this->jpg()])->assertOk();
        $path = $book->fresh()->cover_path;

        $this->deleteJson("/api/books/{$book->id}")->assertOk();

        Storage::disk('covers')->assertMissing($path);
    }

    public function test_un_libro_con_prestamos_no_se_elimina_y_avisa(): void
    {
        $loan = $this->createLoan($this->createUser(), Loan::DEVUELTO);
        Sanctum::actingAs($this->createUser(Role::ADMINISTRADOR));

        $this->deleteJson("/api/books/{$loan->book_id}")
            ->assertConflict()
            ->assertJsonPath('message', 'No se puede eliminar: el libro tiene préstamos registrados.');

        $this->assertNotNull($loan->book()->first());
    }
}
