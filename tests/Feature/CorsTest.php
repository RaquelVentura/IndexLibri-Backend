<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CorsTest extends TestCase
{
    public static function origins(): array
    {
        return [
            'localhost' => ['http://localhost:5173', true],
            '127.0.0.1' => ['http://127.0.0.1:5173', true],
            'otro sitio' => ['http://example.com', false],
        ];
    }

    #[DataProvider('origins')]
    public function test_solo_el_front_local_puede_leer_la_api(string $origin, bool $allowed): void
    {
        $response = $this->withHeader('Origin', $origin)->postJson('/api/login');

        $this->assertSame($allowed, $response->headers->get('Access-Control-Allow-Origin') === $origin);
    }
}
