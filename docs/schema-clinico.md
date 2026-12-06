# Esquema clínico real — mapa de hechos para la Fase 1

> Fase 0 · auditoría **solo lectura** · 2026-12-06 · commit base `c2658a0`
>
> Esta auditoría no modifica ninguna tabla. Fuentes:
> 1. Migraciones del repositorio (`database/migrations/2024_01_01_*` y siguientes).
> 2. `information_schema.COLUMNS` de `neumotar_local`, creada con esas migraciones.
> 3. Comparación **solo de metadatos** (`information_schema`, sin leer filas) contra la BD `neumo_lav` de esta máquina. Las 15 tablas comparadas (clínicas, `diagnosticos`, `drogas` y `users`) coinciden columna a columna en tipo, nulabilidad y default.
> 4. Formularios Vue (`ExamForm.vue`, `HistoryForm.vue`) para la semántica de cada campo.
>
> No se han leído valores de producción. Los formatos de los campos de texto libre son **supuestos** hasta ejecutar el perfilado agregado de la §8.

## 0. Resumen para la Fase 1

| Pregunta | Respuesta |
|---|---|
| ¿Hay signos vitales estructurados? | Parcialmente: `examenes.ta, fc, rf, so2, peso, talla` son **VARCHAR(15)**. `imc` es FLOAT (0 = sin dato). Hay que parsearlos. |
| ¿Hay espirometría estructurada? | **No.** Solo `examenes.funcionpulmonar` (TEXT libre). FEV1, FVC y FEV1/FVC requieren extracción de texto. |
| ¿Hay síntomas estructurados? | **No.** Texto libre: `controles.sintomas`, `historias.sintomascardinales`, `motivoconsulta`, `relatocronologico`, `te`, `fi`, `c`. |
| ¿Hay antecedentes? | Sí, en TEXT libre por enfermedad (`asmabronquial`, `epoc`, `epid`, `tuberculosis`…). Los valores habituales («NO», «SI»…) están por confirmar. |
| ¿Hay alergias? | **No existe ninguna columna de alergias.** Podrían aparecer en texto libre (`antecedentes`, `otros`, `medicacion`). Decisión de Fase 1: tabla aditiva nueva o extracción de texto. |
| ¿Tabaquismo? | Sí, numérico: `cig` (cigarrillos/día), `aniosfum` (años), `result` = IPA (paquetes-año = cig·años/20, calculado en el front), `id_ct` (tipo de consumo). |
| ¿Diagnósticos codificados? | **No hay CIE-10.** `diagnosticos.descripcion` es VARCHAR(50) libre («Asma leve controlada», «EPOC GOLD 2»…). Hay que mapear a CIE-10 o a conceptos propios. |
| ¿Fármacos? | Catálogo `drogas` con categoría de riesgo en embarazo (`droga_categoria`: A, B, C, D, X, T) y presentación. Las posologías son texto libre (`descripcion`, 200). |
| ¿Borrado lógico? | Todas las tablas clínicas tienen `deleted_at` y `estado`. **Filtrar siempre `deleted_at IS NULL`.** |
| Edad / sexo | `historias.fecha_nacimiento` (DATE) e `id_sexo` (CHAR 'M'/'F'). La edad se calcula; no se guarda. |

## 1. Relaciones

```
historias (id, dni UNIQUE)
 ├── citas                (id_historia)                       agenda / turnos
 ├── controles            (id_historia NULL, dni → historias.dni)
 │    ├── control_diagnostico (id_control, id_diagnostico → diagnosticos)
 │    └── control_medicacion  (id_control NULL, id_droga → drogas)   FK dni ON UPDATE/DELETE CASCADE
 ├── examenes             (id_historia NULL, dni, id_tipo → tipo_examen)
 │    ├── examen_diagnostico  (id_examen, id_diagnostico)
 │    ├── examen_medicacion   (id_examen, id_droga NULL)
 │    └── imagenes            (id_examen, imagen = ruta relativa en disco public)
 ├── historia_informe     (id_historia NULL, dni) ── informe_diagnostico (id_informe)
 ├── historia_riesgo      (id_historia NULL, dni)
 └── radiografias         (id_historia, id_examen, id_imagen) ── radiografia_analisis ── radiografia_revisiones
```

Notas:
- Todas las tablas hijas guardan **`id_historia` (nullable) y `dni`** (FK a `historias.dni`). Para unir, usar `id_historia`; `dni` es redundante.
- `control_medicacion.dni` tiene `ON DELETE CASCADE ON UPDATE CASCADE`: cambiar el DNI de una historia reescribe esa tabla. Ninguna otra hija lo tiene.
- `informe_diagnostico` no tiene FK de `dni`.

## 2. `historias` (paciente + anamnesis)

**Identificación (PHI: no usar como hecho, no registrar en logs):** `id`, `id_td`, `dni` VARCHAR(11) UNIQUE, `nombres` VARCHAR(150), `telefono` CHAR(11), `email`, `lugar_*`, `ubigeo_*` CHAR(6) → `ubigeo_distrito`, `ubigeo_extranjero`.

| Columna | Tipo | Null | UI | Hecho candidato |
|---|---|---|---|---|
| `fecha_nacimiento` | DATE | no | Fecha nac. | `edad` (calculada al momento de la consulta) |
| `id_sexo` | CHAR(1) → `sexo` | no | Sexo | `sexo` ∈ {M, F} |
| `id_gs` | INT → `grupo_sanguineo` (9 = «Sin datos») | no | Grupo sanguíneo | — |
| `id_gi` | INT → `grado_instruccion` (9 = «Sin grado») | no | Grado instrucción | — |
| `id_ocupacion` / `ocupacion` | INT → `ocupaciones` / VARCHAR(50) | no | Ocupación | `exposicion_ocupacional` (requiere mapear ocupaciones) |
| `id_estado` | INT (estado civil, **sin FK**) | no | Estado civil | — |
| `id_tipo_atencion` | INT → `tipos_atencion` (1 Nuevo, 2 Control, 3 Continuador) | no, def. 1 | — | — |
| `cirugias`, `transfusiones`, `traumatismos`, `hospitalizaciones`, `drogas` | TEXT | sí | Antecedentes personales | texto libre |
| `antecedentes` | TEXT | sí | «Antecedentes familiares» | texto libre (posible fuente de alergias) |
| `estadobasal` | TEXT | sí | Estado basal | p. ej. disnea mMRC (texto) |
| `medicacion` | TEXT | sí | Medicación habitual | texto libre |
| `animales`, `consumoagua`, `alimentacion`, `otros` | TEXT | sí | Otros antecedentes | `exposicion_aves` (de `animales`) |
| `asmabronquial`, `epoc`, `epid`, `tuberculosis`, `cancerpulmon`, `efusionpleural`, `neumonias` | TEXT | sí | Antecedentes respiratorios | booleanos `ant_asma`, `ant_epoc`, `ant_epid`, `ant_tbc`… (parsear «SI/NO») |
| `tabaquismo` | TEXT | sí | Tabaquismo | `fumador` |
| `id_ct` | INT → `tabaquismo` (1 Cigarro, 2 Tabaco, 3 Pipa, 4 NA) | no, def. 4 | Tipo consumo | `tipo_tabaco` |
| `cig` | FLOAT | sí | Cigarros × día | `cigarrillos_dia` |
| `aniosfum` | FLOAT | sí | Años fumando | `anios_fumador` |
| `result` | FLOAT | sí | Resultado (IPA) | `ipa_paquetes_anio` = cig·años/20 (calculado en `historyFormStore.js`) |
| `contactotbc` | TEXT | sí | Contacto TBC / COVID | `contacto_tbc` |
| `exposicionbiomasa` | TEXT | sí | Exposición a biomasa | `exposicion_biomasa` (relevante en la Amazonía) |
| `motivoconsulta` | TEXT | sí | Motivo consulta | texto libre |
| `sintomascardinales` | TEXT | sí | Síntomas cardinales | `sintomas[]` (tos, disnea, sibilancias, hemoptisis…) |
| `te` / `fi` / `c` | TEXT | sí | Tiempo de enfermedad / Forma de inicio / Curso | `tiempo_enfermedad_dias` (parsear «15 días», «2 meses») |
| `relatocronologico` | TEXT | sí | Relato | texto libre |
| `estado` | BOOL | no, def. 1 | — | filtro |
| `created_at`, `updated_at`, `deleted_at` | TIMESTAMP | sí | — | — |

## 3. `controles` (consulta de seguimiento)

| Columna | Tipo | Null / default | UI | Hecho candidato |
|---|---|---|---|---|
| `id_historia` | BIGINT → historias | sí | — | — |
| `dni` | VARCHAR(11) → historias.dni | no | — | — |
| `sintomas` | TEXT | sí, def. 'NO' (el formulario lo exige) | Síntomas | `sintomas[]` del control; frecuencia de despertares nocturnos (control del asma) |
| `diagnostico` | TEXT | sí, def. 'NO' | — | **Legado**: el formulario actual no lo escribe; los diagnósticos van a `control_diagnostico` |
| `plan` | TEXT | sí, def. 'NO' (requerido) | Plan | texto libre |
| `tratamiento` | TEXT | sí, def. 'NO' | — | **Legado**: la medicación va a `control_medicacion` |
| `recomendaciones` | VARCHAR(255) | sí | Recomendaciones | texto libre |
| `estado`, timestamps, `deleted_at` | | | | |

- `control_diagnostico`: `id_control`, `id_historia`, `dni`, `id_diagnostico` → `diagnosticos`, `estado`, timestamps, `deleted_at`.
- `control_medicacion`: `id_control` (nullable), `id_historia`, `dni`, `id_droga` (nullable) → `drogas`, `descripcion` VARCHAR(200) = posología libre.
- Al actualizar un control, los diagnósticos y fármacos nuevos **se añaden** a los existentes; no se reemplazan (ver `AppointmentsStoreCharacterizationTest`).

## 4. `examenes` (examen físico + exámenes auxiliares)

`id_tipo` → `tipo_examen` (1 Examen, 2 Revaluación). Todas las columnas TEXT de abajo son **NOT NULL sin default**; el `FormRequest` envía `''` cuando faltan.

### 4.1 Signos vitales y antropometría

| Columna | Tipo | UI | Formato supuesto | Hecho candidato |
|---|---|---|---|---|
| `ta` | VARCHAR(15) NOT NULL | TA | «120/80» | `pas`, `pad` (mmHg) |
| `fc` | VARCHAR(15) NOT NULL | FC | «78» | `fc_lpm` |
| `rf` | VARCHAR(15) NOT NULL | RF | «18» | `fr_rpm` |
| `so2` | VARCHAR(15) NOT NULL | SO2 | «96» o «96%» | `spo2_pct` (aire ambiente, no consta FiO2) |
| `peso` | VARCHAR(15) NOT NULL | Peso (kg) | validado `^\d+(\.\d{1,2})?$` | `peso_kg` |
| `talla` | VARCHAR(15) NOT NULL | Talla (m) | validado igual que peso (metros) | `talla_m` |
| `imc` | FLOAT NOT NULL def. 0 | IMC (calculado en el front, solo lectura) | 0 = sin dato | `imc` (recalcular desde peso/talla si es 0) |

Desde la UI, `ta`, `fc`, `rf` y `so2` llegan como `''` cuando se dejan vacíos: **cadena vacía = sin dato**.

### 4.2 Examen físico por aparatos (TEXT libre)

`pym` (piel y mucosas), `typ` (tórax y pulmones: crépitos, sibilancias, MV), `cv`, `abdomen`, `hemolinfopoyetico`, `tcs` (TCS / edemas), `neurologico`.
Hechos candidatos: `sibilancias`, `crepitos`, `mv_disminuido`, `edemas` (extracción de texto de `typ` y `tcs`).

### 4.3 Laboratorio y microbiología (TEXT libre)

| Grupo | Columnas (UI) |
|---|---|
| Laboratorio | `hemograma`, `bioquimico`, `perfilhepatico`, `perfilcoagulacion`, `perfilreumatologico`, `orina` |
| Microbiología | `sangre`, `esputo`, `heces`, `lcr` |
| Líquido pleural | `citoquimico`, `adalp` (ADA), `paplp` (PAP), `bclp` (Block cell), `cgchlp` (cultivo GCH), `cbklp` (cultivo BK) |
| Aspirado bronquial | `bkdab` (BK directo), `bkcab` (BK cultivo), `cgchab` (cultivo GCH), `papab` (PAP), `bcab` (Block cell) |
| Biopsia pleuro-pulmonar | `pulmon`, `pleurabpp` (pleura) |

Hechos candidatos: `bk_esputo_positivo`, `ada_liquido_pleural` (valor numérico en texto), `eosinofilia` (de `hemograma`).

### 4.4 Función pulmonar e imagen

| Columna | Tipo | UI | Hecho candidato |
|---|---|---|---|
| `funcionpulmonar` | TEXT NOT NULL | Función pulmonar | **Espirometría en texto libre**: `fev1_l`, `fev1_pct_pred`, `fvc_pct_pred`, `fev1_fvc`, `post_bd`, `reversibilidad`. Sin estructura: requiere un parser versionado con su confianza. |
| `medicinanuclear` | TEXT sí | Medicina nuclear | — |
| `plandiag`, `plan`, `otros` | TEXT sí | Plan diagnóstico / Plan / Otros | — |

- `examen_diagnostico` y `examen_medicacion`: misma forma que en controles, con `id_examen`.
- `imagenes`: `id_examen`, `id_historia`, `dni`, `fecha_examen` DATE, `imagen` VARCHAR(50) = ruta relativa `img/pacientes/{dni}/{4 dígitos}.{ext}` en el disco `public` (ver `docs/hardening-archivos-pacientes.md`).
- Radiología IA (`radiografias`, `radiografia_analisis`, `radiografia_revisiones`): hallazgos y probabilidades **ya estructurados** (JSON `hallazgos`), validados o no por el médico en `radiografia_revisiones`. Fuente de hechos de imagen; usar solo los análisis con revisión.

## 5. Otras tablas clínicas

| Tabla | Columnas relevantes | Uso en Fase 1 |
|---|---|---|
| `citas` | `id_historia`, `id_tipo_atencion`, `fecha_cita` DATE, `hora_cita` TIME, `numero_turno`, `motivo` (255), `observaciones`, `descripcion` (150, legado), `id_estado` → `estado_cita` (1 Pendiente … 6 Atendido, 7 En espera) | contexto (adherencia a controles) |
| `historia_informe` | `antecedentes`, `historial_enfermedad`, `examen_fisico`, `examen_complementario`, `diagnostico`, `tratamiento`, `sugerencia` (TEXT NOT NULL salvo `diagnostico`) + `informe_diagnostico` | informes narrativos; no se recomiendan como fuente de hechos |
| `historia_riesgo` | `motivo`, `antecedente`, `sintomas`, `examen_fisico`, `examen_complementario`, `riesgo_neumologico`, `sugerencia` (TEXT NOT NULL) | riesgo prequirúrgico en texto libre |

## 6. Catálogos referenciados

| Catálogo | Clave | Nota |
|---|---|---|
| `diagnosticos` | `descripcion` VARCHAR(50) UNIQUE | Sin código CIE-10. En `neumotar_local` el seeder sintético añade 29 entradas «J45.9 Asma, no especificada»… solo para pruebas. |
| `drogas` | `id_categoria` → `droga_categoria` (A, B, C, D, X, T: riesgo en embarazo), `id_presentacion` → `droga_presentacion` (Tableta, Inhalador…), `descripcion` (50), `detalle` (100) | La categoría en embarazo es un hecho útil para alertas (p. ej. categoría X + paciente F en edad fértil). |
| `tipo_examen`, `tabaquismo`, `sexo`, `estado_cita`, `tipos_atencion` | ids fijos (ver seeders) | |

## 7. Objetos de BD que leen tablas clínicas

- **Vistas:** `view_active_histories` (listado de historias), `vista_tabaquismo`, `vista_estado_civil`, `vista_grupo_sanguineo` (dashboard).
- **Procedimientos** (`DB::select('CALL …')`): `PA_getMedicalHistoryByExam|ByAppointment|ByReport|ByRisk` (cabecera de PDFs, edad calculada), `PA_getDiagnosticByExam|ByAppointment|ByReport`, `PA_getMedicationByExam|ByAppointment`, `PA_getImgByExam`, `PA_getExamsByDNI`, `PA_getExamsbyMedicalHistory`, `PA_getAppointmentsByHC`, `PA_getAppointmentsByMedicalHistory`, `PA_getReportsBy*`, `PA_getRisksBy*`.
- La Fase 1 debe leer con Eloquent o vistas nuevas propias, **sin modificar** estos objetos.

## 8. Perfilado de formatos (pendiente, solo agregados)

Para fijar los parsers de la Fase 1 hace falta conocer los formatos reales **sin extraer valores**. Propuesta: que una persona autorizada ejecute esta consulta en producción, fuera de horario y en una réplica si existe. Devuelve **solo conteos**:

```sql
SELECT
  COUNT(*)                                                    AS examenes,
  SUM(ta  REGEXP '^[0-9]{2,3}/[0-9]{2,3}$')                    AS ta_formato_pas_pad,
  SUM(ta = '')                                                AS ta_vacia,
  SUM(so2 REGEXP '^[0-9]{2,3}%?$')                            AS so2_numerico,
  SUM(so2 = '')                                               AS so2_vacia,
  SUM(fc  REGEXP '^[0-9]{2,3}$')                              AS fc_numerica,
  SUM(rf  REGEXP '^[0-9]{1,2}$')                              AS rf_numerica,
  SUM(imc = 0)                                                AS imc_cero,
  SUM(funcionpulmonar = '')                                   AS fp_vacia,
  SUM(funcionpulmonar REGEXP 'FEV1')                          AS fp_menciona_fev1,
  SUM(funcionpulmonar REGEXP 'FEV1 ?/ ?FVC|VEF1 ?/ ?CVF')     AS fp_menciona_cociente
FROM examenes WHERE deleted_at IS NULL;

SELECT asmabronquial AS valor, COUNT(*) AS n            -- vocabulario de antecedentes
FROM historias WHERE deleted_at IS NULL
GROUP BY asmabronquial HAVING COUNT(*) >= 20 ORDER BY n DESC LIMIT 20;
```

La segunda consulta devuelve valores literales de un campo de antecedentes. El `HAVING COUNT(*) >= 20` evita exponer textos únicos que podrían identificar a alguien. Hay que repetirla para `epoc`, `tuberculosis`, `exposicionbiomasa` y `contactotbc`.

## 9. Discrepancias código ↔ esquema detectadas (sin corregir en Fase 0)

1. `App\Models\Exam::$fillable` incluye `fecha_p`, `fecha_s`, `fecha_t`, que **no existen** en `examenes`. No falla porque `ExamValidate` no las valida.
2. `examenes.imc` es FLOAT NOT NULL y `ExamValidate::prepareForValidation()` lo convierte en `''` si falta. Con `strict` activado, MySQL rechaza el insert (HTTP 500). La UI siempre lo envía; afecta a clientes que no lo hagan. Lo cubre `ExamsStoreCharacterizationTest::test_missing_imc_fails_with_500_and_saves_nothing`.
3. `App\Models\Imagen::history()` declara `hasMany(History::class, 'id_historia', 'dni')`: la relación está invertida y no devuelve resultados útiles.
4. `historias.id_estado` (estado civil) no tiene FK.
5. En una BD vacía, la migración `2026_10_21_170658_add_config_permissions_and_seed_versions` falla hasta que existe `users.id = 1` (inserta `created_by = 1`). `scripts/setup-local-db.sh` lo sortea con migrate → seed → migrate.
