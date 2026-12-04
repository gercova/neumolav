<?php

namespace Tests\Concerns;

use App\Contracts\RadiologyAiClientInterface;
use App\Models\History;
use App\Models\Radiografia;
use App\Models\RadiografiaAnalisis;
use App\Models\RadiografiaModelo;
use App\Models\User;
use Database\Seeders\RadiologyPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

trait InteractsWithRadiology
{
    protected function enableRadiology(): void
    {
        config([
            'radiology.enabled' => true,
            'radiology.driver' => 'http',
            'radiology.source_disk' => 'public',
            'radiology.disk' => 'radiology',
        ]);
        Storage::fake('public');
        Storage::fake('radiology');
    }

    protected function existingHistory(): History
    {
        $history = History::query()->orderBy('id')->first();

        if (! $history) {
            $this->markTestSkipped('La base de datos de pruebas no tiene historias clínicas.');
        }

        return $history;
    }

    /**
     * User whose only role mirrors the radiology permissions of a real role in RadiologyPermissionsSeeder.
     *
     * @param  array<int, string>  $extraPermissions
     */
    protected function userWithRadiologyRole(string $roleName, array $extraPermissions = []): User
    {
        $permissions = array_merge(RadiologyPermissionsSeeder::ROLE_PERMISSIONS[$roleName] ?? [], $extraPermissions);

        return $this->userWithPermissions($permissions);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    protected function userWithPermissions(array $permissions): User
    {
        $role = Role::findOrCreate('test_radiologia_'.uniqid(), 'web');

        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    protected function pngBytes(): string
    {
        return UploadedFile::fake()->image('rx.png', 64, 64)->get();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeRadiografia(array $overrides = []): Radiografia
    {
        $history = $this->existingHistory();
        $path = 'img/pacientes/'.$history->dni.'/'.uniqid().'.png';
        Storage::disk('public')->put($path, $this->pngBytes());

        return Radiografia::create(array_merge([
            'id_historia' => $history->id,
            'dni' => $history->dni,
            'ruta_archivo' => $path,
            'disco' => 'public',
            'mime_type' => 'image/png',
            'tamanio_bytes' => 100,
            'tipo_estudio' => 'rx_torax',
            'fecha_estudio' => now()->toDateString(),
            'estado_ia' => Radiografia::ESTADO_PENDIENTE,
            'intentos_ia' => 0,
            'estado' => true,
        ], $overrides));
    }

    protected function makeAnalisis(Radiografia $radiografia): RadiografiaAnalisis
    {
        $modelo = RadiografiaModelo::firstOrCreate(
            ['nombre' => 'IA test-1.0.0'],
            ['version' => 'test-1.0.0', 'tipo_estudio' => 'rx_torax', 'activo' => true]
        );

        return RadiografiaAnalisis::create([
            'id_radiografia' => $radiografia->id,
            'id_modelo' => $modelo->id,
            'hallazgos' => [['etiqueta' => 'consolidacion', 'probabilidad' => 0.81, 'umbral' => 0.5, 'marcado' => true]],
            'calidad' => ['is_chest_xray' => true, 'score' => 0.9],
            'confianza_global' => 0.81,
            'tiempo_inferencia_ms' => 900,
            'estado_validacion' => 'pendiente',
        ]);
    }

    /**
     * @param  callable(string, string, string): array<string, mixed>  $behaviour
     */
    protected function fakeAiClient(callable $behaviour): object
    {
        $client = new class($behaviour) implements RadiologyAiClientInterface
        {
            public int $calls = 0;

            /** @var callable */
            private $behaviour;

            public function __construct(callable $behaviour)
            {
                $this->behaviour = $behaviour;
            }

            public function analyze(string $contents, string $fileName, string $mimeType): array
            {
                $this->calls++;

                return ($this->behaviour)($contents, $fileName, $mimeType);
            }
        };

        $this->app->instance(RadiologyAiClientInterface::class, $client);

        return $client;
    }
}
