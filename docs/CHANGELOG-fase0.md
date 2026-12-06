# CHANGELOG — Fase 0: línea base, pruebas y endurecimiento

Sin cambios funcionales: no hay migraciones nuevas, ni cambios en tablas existentes, ni rutas nuevas.
`EXPERT_SYSTEM_ENABLED` se crea con valor `false` y nada lo lee todavía.

## Añadido

- **BD local sintética `neumotar_local`.** `scripts/setup-local-db.sh` hace migrate, catálogos y `SyntheticClinicalSeeder`: 500 historias, ~3 controles y ~2 exámenes por historia, diagnósticos y fármacos por consulta, 20 fármacos respiratorios, 29 CIE-10 respiratorios, 40 citas de hoy y un admin sintético con contraseña aleatoria. El seeder se niega a ejecutarse fuera de `neumotar_local` o con `APP_ENV=production`, y no se repite si ya hay historias.
- **Factories:** `HistoryFactory` (DNI `99xxxxxx`), `CitaFactory`, `AppointmentFactory` (controles) y `ExamFactory` (signos vitales como texto, espirometría en texto libre).
- **`docs/schema-clinico.md`:** mapa de columnas → hechos para la Fase 1, discrepancias detectadas y consulta de perfilado solo con agregados.
- **Tests de caracterización** (`tests/Feature/Characterization`, 36 tests): `quickPatient`, `CitasController@store`, `AppointmentsController@store`, `ExamsController@store` e impresión A4/A5 de exámenes y controles.
- **`php artisan sx:checksum [--json] [--save=] [--compare=]`:** COUNT(*) y CHECKSUM TABLE de las tablas clínicas, más las `radiografia*` que encuentre. Es solo lectura; `--compare` devuelve exit 1 si algo cambió.
- **`scripts/baseline.sh`:** p50/p95 con `ab` tras un login real. Descarta las mediciones con respuestas no-2xx. Informe en `docs/baseline-20261206.md`.
- **Telescope y Debugbar** en `require-dev`, excluidos del auto-discovery. Solo los registra `DevToolsServiceProvider` con `APP_ENV=local`, y están apagados salvo `TELESCOPE_ENABLED=true` / `DEBUGBAR_ENABLED=true`. Las migraciones de Telescope se cargan desde `vendor` solo en local, de modo que nunca se crean tablas `telescope_*` en producción.
- `config/expert_system.php` (flag y lista de tablas clínicas) y variables nuevas en `.env.example`.

## Estado de la suite

`php artisan test` sobre `neumotar_local`: los 36 de caracterización y los 19 de herramientas están en verde. Siguen fallando los **7 tests previos** de radiología (defectos 1 y 2), más la intermitencia del defecto 5. No se han modificado esos tests ni el código que prueban.

## Cambiado (archivos existentes)

- `phpunit.xml`: los tests usan `DB_DATABASE=neumotar_local` (`force="true"`). Antes usaban la BD del `.env` (`neumo_lav`).
- `composer.json` / `composer.lock`: dos paquetes de desarrollo y `dont-discover`.
- `config/app.php`: registra `DevToolsServiceProvider`.

## Defectos previos detectados (no corregidos: Fase 0 no cambia funcionalidad)

1. `ExamsController@store` sin `imc` → 500: `''` en una columna FLOAT con modo estricto. Por eso fallan 6 tests de `ExamStoreRadiologyTest`, cuyo payload no envía `imc`.
2. `AnalyzeRadiographJobTest::test_running_twice_creates_a_single_analysis` falla: `intentos_ia` queda en 1 y el test espera 2.
3. `AppointmentsController@store` con `drug_id` sin `description` → `TypeError` (`saveMedication(array $description)`), que no captura `catch (\Exception)`. Resultado: 500 genérico y transacción abierta, que MySQL descarta al cerrar la conexión.
4. Re-guardar un examen sin cambios responde «Se ha añadido un nuevo examen».
5. `CitasStatusTest` y `UsersHomeTest` no usan transacción y dejan citas y usuarios persistentes en la BD de tests. Hasta este cambio, esa BD era `neumo_lav`. `UsersHomeTest::test_authorized_user_can_store_new_user` es intermitente: `createNickname()` solo toma el primer dígito del sufijo aleatorio y choca con usuarios de ejecuciones anteriores.
6. En una BD vacía, la migración `2026_10_21_170658_*` necesita `users.id = 1`.
7. `Exam::$fillable` declara `fecha_p`, `fecha_s` y `fecha_t`, que no existen; `Imagen::history()` está mal definida.

## Hardening (PR separado: `fase0/hardening`)

- `UserSeeder`: la contraseña compartida `123456789` se sustituye por contraseñas aleatorias de 16 caracteres, distintas por usuario y mostradas una sola vez en consola. **No afecta a usuarios ya existentes:** en `docs/hardening-archivos-pacientes.md` §5 está la comprobación de solo lectura para producción.
- `docs/hardening-archivos-pacientes.md`: inventario de rutas, vistas y servicios que escriben o sirven `storage/app/public/img/pacientes` (acceso público sin autenticación vía `public/storage`), riesgos y plan por etapas para pasar a un disco privado con streaming autenticado sin tocar `imagenes.imagen`. Es solo documento: no se cambia código de imágenes.
