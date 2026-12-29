<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Catálogo de los permisos que usa el sistema. Al añadir uno en el código, agréguelo aquí
 * para que el botón "Sincronizar permisos" lo registre.
 */
class PermissionSyncService
{
    private const ADMIN_ROLE = 'administrador';

    /** @var array<string, string> */
    private const MODULES = [
        'historias' => 'historias clínicas',
        'examenes' => 'exámenes',
        'controles' => 'controles',
        'informes' => 'informes',
        'riesgos' => 'informes de riesgo',
        'categorias' => 'categorías',
        'presentaciones' => 'presentaciones',
        'farmacos' => 'fármacos',
        'diagnosticos' => 'diagnósticos',
        'ocupaciones' => 'ocupaciones',
        'empresa' => 'empresa',
        'posts' => 'publicaciones',
        'especialidades' => 'especialidades',
        'usuarios' => 'usuarios',
        'roles' => 'roles',
        'permisos' => 'permisos',
        'configuracion' => 'configuración',
        'seguridad' => 'seguridad',
        'documentos' => 'documentos',
        'mantenimiento' => 'mantenimiento',
        'reportes' => 'reportes',
        'dashboard' => 'dashboard',
        'radiografias' => 'radiografías',
    ];

    /** @var array<string, string> prefijo del permiso => módulo */
    private const CRUD = [
        'historia' => 'historias',
        'examen' => 'examenes',
        'control' => 'controles',
        'informe' => 'informes',
        'riesgo' => 'riesgos',
        'categoria' => 'categorias',
        'presentacion' => 'presentaciones',
        'farmaco' => 'farmacos',
        'diagnostico' => 'diagnosticos',
        'ocupacion' => 'ocupaciones',
        'empresa' => 'empresa',
        'post' => 'posts',
        'especialidad' => 'especialidades',
        'usuario' => 'usuarios',
        'rol' => 'roles',
        'permiso' => 'permisos',
        'configuracion' => 'configuracion',
    ];

    /** @var array<string, string> */
    private const ACTIONS = [
        'acceder' => 'Acceder a',
        'ver' => 'Ver',
        'crear' => 'Crear',
        'actualizar' => 'Actualizar',
        'borrar' => 'Borrar',
    ];

    /** @var array<string, string> */
    private const SPECIFIC = [
        'radiografia_ver' => 'Ver radiografías y su estado',
        'radiografia_analizar' => 'Ver y solicitar el análisis de radiografías',
        'radiografia_validar' => 'Validar el análisis de radiografías',
        'radiografia_ingesta' => 'Ingesta masiva de radiografías',
        'whatsapp_enviar' => 'Enviar recetas y documentos por WhatsApp',
    ];

    /**
     * @return array<string, string> nombre => descripción
     */
    public static function catalog(): array
    {
        $catalog = [];
        foreach (self::MODULES as $name => $label) {
            $catalog[$name] = "Módulo de {$label}";
        }
        foreach (self::CRUD as $prefix => $module) {
            foreach (self::ACTIONS as $action => $verb) {
                $catalog["{$prefix}_{$action}"] = "{$verb} ".self::MODULES[$module];
            }
        }

        return $catalog + self::SPECIFIC;
    }

    /**
     * Crea los permisos que faltan, se los da al administrador y completa descripciones vacías.
     * No borra permisos ni cambia lo ya asignado a roles o usuarios.
     *
     * @return array{created: array<int, string>, updated: int}
     */
    public function sync(): array
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $result = DB::transaction(function (): array {
            $existing = Permission::query()->where('guard_name', 'web')->get()->keyBy('name');
            $created = [];
            $updated = 0;

            foreach (self::catalog() as $name => $description) {
                $permission = $existing->get($name);
                if (! $permission) {
                    Permission::create(['name' => $name, 'guard_name' => 'web', 'description' => $description]);
                    $created[] = $name;
                } elseif (blank($permission->description)) {
                    $permission->update(['description' => $description]);
                    $updated++;
                }
            }

            if ($created) {
                Role::query()->where(['name' => self::ADMIN_ROLE, 'guard_name' => 'web'])->first()?->givePermissionTo($created);
            }

            return compact('created', 'updated');
        });

        $registrar->forgetCachedPermissions();

        return $result;
    }
}
