<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PrepareCovers extends Command
{
    protected $signature = 'covers:prepare';

    protected $description = 'Crea en MinIO el espacio de las portadas y permite leerlas';

    public function handle(): int
    {
        $client = Storage::disk('covers')->getClient();
        $bucket = config('filesystems.disks.covers.bucket');

        try {
            // MinIO puede tardar unos segundos en arrancar
            retry(10, function () use ($client, $bucket) {
                if (! $client->doesBucketExistV2($bucket)) {
                    $client->createBucket(['Bucket' => $bucket]);
                }
            }, 1000);

            // El navegador puede leer una portada, pero no listar ni escribir
            $client->putBucketPolicy([
                'Bucket' => $bucket,
                'Policy' => json_encode([
                    'Version' => '2012-10-17',
                    'Statement' => [[
                        'Effect' => 'Allow',
                        'Principal' => ['AWS' => ['*']],
                        'Action' => ['s3:GetObject'],
                        'Resource' => ["arn:aws:s3:::{$bucket}/*"],
                    ]],
                ]),
            ]);
        } catch (Throwable $e) {
            $this->error('No se pudo preparar MinIO: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Portadas listas en MinIO.');

        return self::SUCCESS;
    }
}
