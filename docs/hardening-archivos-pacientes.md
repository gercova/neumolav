<!--
  Hardening Fase 0 (b). Documento de propuesta: este PR NO cambia código de imágenes ni datos.
-->
# Imágenes de pacientes: de disco público a disco privado con streaming autenticado

> Estado: **propuesta**, sin implementar · 2026-12-06 · base `c2658a0`
> Alcance: archivos en `storage/app/public/img/pacientes/{dni}/…` (columna `imagenes.imagen`).
> Restricciones: no se modifica ni se borra ningún dato clínico; `imagenes.imagen` conserva su valor; todo va detrás de un flag.

## 1. Situación actual

### 1.1 Cómo se sirven hoy

`public/storage` es un symlink a `storage/app/public` (`config/filesystems.php → links`). El servidor web entrega directamente cualquier archivo bajo `/storage/...`, **sin pasar por Laravel**: sin sesión, sin permisos y sin auditoría.

```
https://<dominio>/storage/img/pacientes/{dni}/{NNNN}.{ext}   → 200 para cualquiera que conozca la URL
```

### 1.2 Inventario de código que escribe, lee o expone estos archivos

| # | Dónde | Ruta HTTP / disparador | Qué hace |
|---|---|---|---|
| E1 | `app/Http/Controllers/hcl/ExamsController.php::uploadImage()` (l. 217-242) | `POST /admin/exams/store` (`permission:examenes` + `examen_crear`) | Guarda en disco **`public`** como `img/pacientes/{dni}/{mt_rand(1000,9999)}.{ext}` y crea la fila `imagenes`. |
| L1 | `app/Http/Resources/ImageResource.php` (l. 13-21) | `GET /admin/exams/viewImg/{image}` → `ExamsController::viewExamImage()` | Devuelve `imagen = asset('storage/'.ruta)`: URL pública directa. |
| L2 | `resources/views/hcl/exams/edit.blade.php` (l. 5-20) | `GET /admin/exams/edit/{ex}` | Construye `preview = asset('storage/'.ruta)` para cada imagen. |
| L3 | `ExamsController::listOfImagesByExam()` + `PA_getImgByExam` | `GET /admin/exams/listImg/{ex}` | Solo ids y fechas (no expone la ruta). |
| L4 | `resources/js/components/exams/ExamImageModal.vue` (l. 61-84), `ImagesUploader.vue` (l. 29, 95), `ExamForm.vue` | navegador | Pintan `<img :src>` con la URL pública de L1/L2. |
| D1 | `ExamsController::destroyExamImage()` | `DELETE /admin/ex-img/delete/{ix}` | Soft delete de la fila. **El archivo sigue publicado.** |
| R1 | `app/Services/Radiology/ExamRadiographRegistrar.php` (l. 58-77) | post-commit de `exams/store` (flag `RADIOLOGY_AI_ENABLED`) | Lee con `config('radiology.source_disk')` (= `public`) y copia la ruta a `radiografias.ruta_archivo` / `disco`. |
| R2 | `app/Jobs/AnalyzeRadiographJob.php` (l. 55) | cola `radiology` | Lee `Storage::disk($radiografia->disco)`. |
| R3 | `RadiologyController::stream()` (l. 216) | `GET /admin/radiology/radiographs/{id}/image` (`auth` + `permission:radiografia_ver`) | **Ya hace streaming autenticado** con `Cache-Control: private, no-store` y `nosniff`. Es el patrón a replicar. |
| B1 | `config/backup.php` (`include => base_path()`) | `backup:run` diario | Incluye `storage/app/public` en el backup. Al mover archivos, el backup debe seguir incluyéndolos. |

Otros archivos sensibles bajo el mismo disco público, fuera de este alcance pero con el mismo problema:
- `storage/app/public/signatures/*`: **firma digital de los médicos** (`users.firma_digital`), pública y descargable, lo que permitiría falsificar recetas. Prioridad alta.
- `users/*` (avatares), `photos/*`, `homepage/*`: pueden seguir siendo públicos.

### 1.3 Riesgos

1. **Acceso sin autenticación** a imágenes clínicas (PHI). Cualquier filtración de una URL (historial del navegador, captura, proxy, correo) da acceso permanente.
2. **URLs adivinables:** el DNI es conocido o enumerable y el nombre son 4 dígitos (9 000 combinaciones por extensión). Se puede recorrer la carpeta de un paciente con unas decenas de miles de peticiones.
3. **El borrado no revoca:** tras `destroyExamImage()` el archivo sigue respondiendo 200.
4. **Sin trazabilidad:** el servidor web entrega el archivo sin pasar por `audit_logs`.
5. **Colisión de nombres (integridad):** `storeAs()` sobrescribe si `mt_rand` repite un número ya usado en la carpeta del paciente, y la imagen anterior se pierde sin aviso. Con ~20 imágenes por paciente la probabilidad ya es de ~2 %. No se corrige en Fase 0 porque cambia funcionalidad; se resuelve en la etapa E1 (§3).
6. La copia de desarrollo de esta máquina contiene **359 imágenes reales en 1 851 carpetas** bajo `storage/app/public/img/pacientes`, servidas por `php artisan serve`. Conviene sacarlas del equipo de desarrollo o cifrar el disco.

## 2. Diseño propuesto

### 2.1 Disco privado con la misma ruta relativa

```php
// config/filesystems.php (nuevo disco, aditivo)
'pacientes' => [
    'driver' => 'local',
    'root' => storage_path('app/private'),   // fuera de storage/app/public → sin symlink
    'visibility' => 'private',
    'throw' => false,
],
```

Se conserva la **misma ruta relativa** (`img/pacientes/{dni}/{archivo}`), así que `imagenes.imagen` y `radiografias.ruta_archivo` **no cambian**: cero migraciones de datos.

Flag nuevo en `config/patient_files.php`:

```php
'private_enabled' => (bool) env('PATIENT_FILES_PRIVATE', false), // lee y escribe en 'pacientes'
'public_fallback' => (bool) env('PATIENT_FILES_PUBLIC_FALLBACK', true), // durante la transición
```

### 2.2 Ruta de streaming autenticado

```php
// routes/web.php, dentro del grupo auth + prevent.back + permission:examenes
Route::get('/exams/images/{imagen}/file', [ExamImageFileController::class, 'show'])
    ->middleware('permission:examen_ver')
    ->name('hcl.exams.images.file')
    ->whereNumber('imagen');
```

```php
// app/Http/Controllers/hcl/ExamImageFileController.php (nuevo)
public function show(Imagen $imagen, PatientFileLocator $files): StreamedResponse
{
    // Route model binding excluye soft-deleted → 404 tras borrar (revoca el acceso).
    [$disk, $path] = $files->locate($imagen->imagen);   // 'pacientes' y, si falta y hay fallback, 'public'
    abort_if($disk === null, 404);

    AuditLog::create([...'action' => 'view_file', 'module' => 'Imagen', 'record_id' => $imagen->id, ...]); // sin PHI

    return Storage::disk($disk)->response($path, basename($path), [
        'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'X-Content-Type-Options' => 'nosniff',
        'Content-Security-Policy' => "default-src 'none'",
    ]);
}
```

- `PatientFileLocator` centraliza la decisión de disco y la usan `ExamsController::uploadImage()`, `ImageResource`, `edit.blade.php`, `ExamRadiographRegistrar` y `AnalyzeRadiographJob`.
- `ImageResource` y `edit.blade.php` pasan de `asset('storage/'.$path)` a `route('hcl.exams.images.file', $img)`. El front (`ExamImageModal.vue`, `ImagesUploader.vue`) no cambia, porque ya consume `imagen` y `preview` como URL opaca.
- La sesión viaja en la cookie del mismo dominio, así que `<img src>` funciona sin tokens en la URL. No se usan URLs firmadas: caducan, pero se pueden compartir mientras dura su validez.
- Opcional: `ETag`/`Last-Modified` para que el navegador cachee de forma privada sin volver a descargar.

### 2.3 Nombres de archivo

En la etapa E1, los archivos **nuevos** se guardan como `img/pacientes/{dni}/{Str::ulid()}.{ext}`. Eso evita colisiones y adivinación. Los existentes conservan su nombre, y por tanto el valor de `imagenes.imagen` no cambia.

## 3. Plan de migración por etapas (sin tocar datos clínicos)

| Etapa | Acción | Verificación | Rollback |
|---|---|---|---|
| E0 | `php artisan sx:checksum --save=storage/app/sx-e0.json`. Manifiesto SHA-256 de `storage/app/public/img/pacientes` (nuevo comando solo lectura `patient-files:manifest`). | Manifiesto guardado fuera del webroot. | — |
| E1 | Desplegar disco `pacientes`, `PatientFileLocator`, ruta autenticada y nombres ULID con **`PATIENT_FILES_PRIVATE=false`**. | Tests de caracterización verdes y comportamiento idéntico. | revertir deploy |
| E2 | `rsync -a --ignore-existing storage/app/public/img/pacientes/ storage/app/private/img/pacientes/` (**copiar, no mover**). Permisos `0640`, propietario el usuario de PHP-FPM. | `patient-files:manifest --compare`: 100 % de hashes iguales. | borrar la copia privada |
| E3 | Activar `PATIENT_FILES_PRIVATE=true` con `PATIENT_FILES_PUBLIC_FALLBACK=true`. Las URLs pasan a la ruta autenticada y las nuevas subidas van al disco privado. | Logs: 0 fallbacks a `public` durante N días. Prueba manual: URL sin sesión → 302 a `/login`. | `PATIENT_FILES_PRIVATE=false` |
| E4 | Defensa en profundidad en el servidor web: `location ^~ /storage/img/pacientes/ { deny all; }` (nginx) o `Require all denied` (Apache). | `curl -I https://…/storage/img/pacientes/<dni>/<archivo>` → 403. | quitar la regla |
| E5 | Pasados ≥30 días sin fallbacks, y con backup verificado, eliminar las copias públicas. Única acción irreversible: requiere aprobación explícita. | `sx:checksum --compare=storage/app/sx-e0.json` sin cambios en `imagenes`; manifiesto privado completo. | restaurar desde backup |

`backup:run` sigue incluyendo `storage/app/private` porque está bajo `base_path()`. Hay que verificar la restauración en E5.

## 4. Pruebas a añadir (cuando se implemente)

- Usuario sin sesión → 302 `/login`; sin `examen_ver` → 403; imagen con soft delete → 404.
- Con el flag apagado, `ImageResource` sigue devolviendo `asset('storage/…')` (caracterización actual).
- Con el flag encendido, `ImageResource::imagen` apunta a `hcl.exams.images.file` y la respuesta lleva `Cache-Control: private, no-store` y `nosniff`.
- Fallback: archivo solo en `public` → se sirve y se registra un warning (con id, sin PHI).
- Dos subidas para el mismo paciente nunca colisionan (ULID).
- `RadiologyControllerTest` y `ExamStoreRadiologyTest` siguen verdes con `radiology.source_disk = pacientes`.

## 5. Otros hallazgos de seguridad relacionados (no corregidos en este PR)

1. **`UsersController::store()` (l. 334)**: si se crea un usuario sin contraseña, se le asigna `Hash::make('password')`. Propuesta: exigir contraseña o generar una aleatoria y forzar el cambio.
2. **Contraseñas por defecto ya existentes:** este PR cambia `UserSeeder` para instalaciones nuevas, pero **no toca usuarios existentes**. Para saber si alguna cuenta de producción conserva `123456789`, una persona autorizada puede ejecutar este comando de solo lectura. Imprime ids, no hashes:
   ```bash
   php artisan tinker --execute 'App\Models\User::query()->get(["id","password"])->filter(fn ($u) => Illuminate\Support\Facades\Hash::check("123456789", $u->password) || Illuminate\Support\Facades\Hash::check("password", $u->password))->pluck("id")->dump();'
   ```
   Las cuentas afectadas deben cambiar su contraseña. No requiere migración.
3. Firmas digitales públicas (§1.2): aplicar este mismo plan a `signatures/`.
