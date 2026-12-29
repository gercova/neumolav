# Neumo-LAV / Neumotar

> **Plataforma Integral de Gestión de Historias Clínicas Electrónicas (HCL), Control de Citas y Turnos en Sala de Espera, Diagnósticos Neumológicos Especializados, Salud Ocupacional, Prescripción Farmacológica Dual (A4/A5) y Analítica Epidemiológica.**

[![Laravel 10](https://img.shields.io/badge/Laravel-10.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Vue 3](https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white)](https://vuejs.org)
[![Pinia](https://img.shields.io/badge/Pinia-4.0-FFE564?style=for-the-badge&logo=pinia&logoColor=black)](https://pinia.vuejs.org)
[![Vite](https://img.shields.io/badge/Vite-5.0-646CFF?style=for-the-badge&logo=vite&logoColor=white)](https://vitejs.dev)
[![MySQL 8](https://img.shields.io/badge/MySQL-8.0+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![AdminLTE 3](https://img.shields.io/badge/AdminLTE-3.2-1E88E5?style=for-the-badge)](https://adminlte.io)
[![Bootstrap 4](https://img.shields.io/badge/Bootstrap-4.6-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![Version](https://img.shields.io/badge/Version-v3.4.0-0ea5e9?style=for-the-badge)](README.md)
[![License](https://img.shields.io/badge/License-Proprietary-blue?style=for-the-badge)]()

| Control del documento | |
| :--- | :--- |
| **Versión de la documentación** | **3.4.0** |
| **Versión del sistema documentada** | 3.4.0 (`app_versions`, 2026-12-28) |
| **Última revisión** | 2026-12-28, contra el código del commit `33f2812` |

> La documentación lleva **la misma versión que el sistema**. La versión vigente es la que muestra el pie de página de la aplicación y `/admin/config`. Al registrar una versión nueva, actualice esta tabla, el historial y las secciones afectadas en `README.md`, `PDR.md` y `docs/PDR.md`. Si los números no coinciden, este documento está desactualizado.

---

## Tabla de Contenidos

- [1. Descripción del Proyecto](#1-descripción-del-proyecto)
- [2. Capacidades y Características Clínicas](#2-capacidades-y-características-clínicas)
- [3. Arquitectura del Sistema](#3-arquitectura-del-sistema)
- [4. Estructura de Controladores y Módulos](#4-estructura-de-controladores-y-módulos)
- [5. Flujo Operativo y Ciclo de Vida del Paciente](#5-flujo-operativo-y-ciclo-de-vida-del-paciente)
- [6. Seguridad, RBAC, Credenciales Médicas y Auditoría](#6-seguridad-rbac-credenciales-médicas-y-auditoría)
- [7. Base de Datos: Modelos, Procedimientos Almacenados y Vistas](#7-base-de-datos-modelos-procedimientos-almacenados-y-vistas)
- [8. Servicios Especializados e Integraciones Externas](#8-servicios-especializados-e-integraciones-externas)
- [9. Requisitos del Entorno](#9-requisitos-del-entorno)
- [10. Guía de Instalación y Puesta en Marcha](#10-guía-de-instalación-y-puesta-en-marcha)
- [11. Usuarios y Roles Preconfigurados](#11-usuarios-y-roles-preconfigurados)
- [12. Copias de Seguridad y Tareas Programadas](#12-copias-de-seguridad-y-tareas-programadas)
- [13. Documento de Definición de Producto (PDR)](#13-documento-de-definición-de-producto-pdr)
- [14. Historial de Versiones y Release Notes (v3.4.0)](#14-historial-de-versiones-y-release-notes-v340)

---

## 1. Descripción del Proyecto

**Neumo-LAV** (denominado comercialmente en la atención de pacientes como **Neumotar**) es una solución informática médica de nivel empresarial diseñada específicamente para digitalizar, optimizar y auditar la gestión asistencial y administrativa de centros especializados en **Neumología, Medicina Respiratoria y Salud Ocupacional**. Concebido para la empresa **Medytarq SAC** en Tarapoto (San Martín, Perú), el sistema erradica el uso del papel mediante un ecosistema digital seguro, rápido y conforme a los estándares sanitarios del Ministerio de Salud (MINSA).

### Objetivos Clave y Alcance

1. **Filiación Asistida e Identidad Validada:** Consulta de DNI y RUC con Apachiy en la historia clínica, y de DNI con Decolecta en el registro rápido, con codificación geográfica normalizada según el estándar de Ubigeo nacional (1,874 distritos).
2. **Gestión de Flujo y Turnos en Espera (FIFO):** Tablero operativo en tiempo real en la página principal (`/admin/home`) con asignación secuencial de turnos, semaforización de estados (`Pendiente`, `Confirmado`, `Cancelado`, `Reagendado`, `No asistió`, `Atendido`, `En Espera`) y categorización por tipo de atención (`Nuevo`, `Control`, `Continuador`).
3. **Registro Rápido de Pacientes (`quickPatient`):** Admisión express en una única transacción atómica para pacientes que requieren atención inmediata en mostrador.
4. **Evaluación de Factores de Riesgo Pulmonar:** Cálculo automático del **Índice Paquete Año (IPA)** para tabaquismo, detección de exposición a humo de biomasa/leña (propio de la Amazonía peruana) y trazabilidad de contacto con Tuberculosis (TBC) y COVID-19.
5. **Consultas Médicas y Recetas Duales (A4 / A5):** Formulación posológica de medicamentos vinculada a diagnósticos **CIE-10**, con generación e impresión instantánea de recetas médicas en formato institucional **A4** o recetario de bolsillo **A5** con membrete, y envío por WhatsApp con firma y sello del especialista.
6. **Apoyo al Diagnóstico, Espirometría e Imagenología:** Registro de función pulmonar en texto libre y paneles de laboratorio, almacenamiento multimedia de imágenes diagnósticas en `storage/app/public/img/pacientes/{dni}`, visor modal ampliable (`ExamImageModal.vue`) en `/admin/exams/edit/{id}` y módulo opcional de **Radiología con IA** (`RADIOLOGY_AI_ENABLED`) conectado a un microservicio local FastAPI + ONNX CPU (`ml-service/`).
7. **Informes Médicos y Riesgo Quirúrgico:** Emisión estructurada de dictámenes clínicos oficiales y evaluaciones de riesgo quirúrgico neumológico preoperatorio.
8. **Analítica Epidemiológica y Drill-Down Interactivo:** Tableros estadísticos interactivos desarrollados con Highcharts y Vue 3 que visualizan morbilidad respiratoria, Top 15 de diagnósticos, Top 15 de medicamentos prescritos, métricas sociodemográficas y desglose mensual interactivo con un clic en el reporte anual de producción.
9. **UI SPA Híbrida (Vue 3 + Pinia + Vite):** Modernización integral mediante motor de navegación SPA híbrida (`spa-engine.js`), Single File Components (`.vue`), **34 puntos de entrada en `vite.config.js`**, **31 stores reactivos de Pinia**, componente Select2 asíncrono (`SearchSelect.vue`) con limitación inteligente de 5 resultados, modales clínicos de inspección inmediata y paginación en cliente de 10 registros por página (`useClientPagination.js`).
10. **Configuración y Versionado Semántico (`ConfigController`):** Panel `/admin/config` con detección automática de cambios en Git (`SemanticVersioningService`), registro de versiones SemVer en `app_versions` e indicador dinámico en el pie de página.
11. **Portal Web y Pre-registro:** Sitio público (SPA) con servicios y artículos, y solicitud de cita que crea un pre-registro del paciente y abre el chat de WhatsApp del consultorio.
12. **Documentos por WhatsApp:** Recetas, informes y riesgos en PDF con firma y sello, sujetos al permiso `whatsapp_enviar`.

---

## 2. Capacidades y Características Clínicas

### 2.1 Módulo Operativo de Citas y Turnos (`CitasController`)

- **Control de Sala de Espera del Día:** Visualización cronológica y por turno (FIFO) de los pacientes agendados para la fecha seleccionada.
- **Métricas Instantáneas del Día:** Contadores dinámicos de total de citas, pacientes en espera física en sala, atendidos, pendientes y cancelados.
- **Tipos de Atención:** Distinción visual mediante badges interactivos:
  - <span style="color:#28a745; font-weight:bold;">Nuevo (Verde):</span> Primera consulta del paciente en el centro.
  - <span style="color:#007bff; font-weight:bold;">Control (Azul):</span> Cita de seguimiento o revisión de tratamiento.
  - <span style="color:#ffc107; font-weight:bold;">Continuador (Amarillo):</span> Paciente recurrente con tratamiento crónico en curso.
  - Cambio inmediato de tipo de atención con un clic desde la tabla de citas, sincronizando el estado tanto en la cita como en la historia clínica.
- **Reagendamiento Seguro:** Reprogramación de fecha y hora validando que el paciente no posea ya otra cita activa en el día destino, recalculando su turno de forma secuencial.
- **Acciones Directas desde Mostrador:** Menú contextual para abrir la historia, iniciar un nuevo control, registrar un examen auxiliar, emitir un informe o evaluar riesgo quirúrgico.
- **QuickView Modal Optimizado:** Modal reactivo de resumen rápido en `/admin/home` con pestañas de filiación, antecedentes, controles previos y exámenes auxiliares; incluye botones de acción de alta legibilidad y contraste ("Receta", "Ver Examen" e "Imprimir") con apertura directa de modales clínicos.

### 2.2 Historia Clínica Neumológica (HCL) (`HistoriesController`)

- **Consulta de DNI y RUC:** Autocompletado de nombres, teléfono, correo, dirección y ubigeo con Apachiy.
- **Historias desactivadas:** Al ingresar un documento ya registrado se ofrece abrir la historia o reactivarla.
- **Pre-registros web:** Los pacientes que solicitan cita desde el portal aparecen marcados y se pueden filtrar; al guardar la ficha completa pasan a historia.
- **Cálculo Automatizado de Carga Tabáquica (IPA):**
  $$
  \text{IPA} = \frac{\text{Cigarrillos al día} \times \text{Años fumando}}{20}
  $$
- **Riesgo Ambiental Regional:** Exposición a humo de leña/biomasa en cocina tradicional y antecedentes de tuberculosis pulmonar (contacto intradomiciliario TBC).
- **Antecedentes Mórbidos:** Asma bronquial, EPOC, EPID, neoplasias pulmonares, efusión pleural y neumonías previas.
- **Resumen Clínico Rápido (`quickView`):** Modal reactivo que extrae en una sola llamada el resumen demográfico del paciente, sus últimas funciones vitales y su historial reciente de exámenes y controles.

### 2.3 Controles Médicos y Prescripción Farmacológica (`AppointmentsController`)

- **Anamnesis Evolutiva:** Tiempo de enfermedad, funciones vitales y relato cronológico de síntomas.
- **Diagnóstico Multivariado CIE-10:** Selección asistida por autocompletado de uno o varios diagnósticos por consulta.
- **Prescripción Posológica Detallada:** Selección de fármacos por principio activo, presentación y concentración con indicaciones en texto libre para cada uno.
- **Vista de Historial Clínico de Controles (`/admin/appointments/see/{id}`):**
  - Tabla reactiva Vue 3 con **paginación en cliente de 10 registros por página** (`useClientPagination.js`).
  - Modal especializado de recetas (`PrescriptionDetailModal.vue`) que despliega la relación completa de diagnósticos CIE-10 asignados y la posología farmacológica detallada sin abandonar la vista.
- **Impresión Dual en PDF:** Formato formal **A4** para el archivo clínico y formato **A5** (medio pliego) para recetario entregable al paciente. La receta impresa no lleva firma digital.
- **Envío por WhatsApp:** Desde la alerta de guardado o el modal de detalle, en A4 o A5, con firma y sello obligatorios.

### 2.4 Exámenes Auxiliares e Imagenología (`ExamsController` y `RadiologyController`)

- **Espirometría y Función Pulmonar:** Registro en texto libre (campo `funcionpulmonar`).
- **Paneles de Laboratorio y Fluidos:** Hemograma, bioquímica, perfil hepático, coagulación, reumatología, orina, esputo y análisis citoquímico de líquido pleural (ADA, PAP, cultivos bacteriológicos, BK directo).
- **Vista de Historial de Exámenes (`/admin/exams/see/{id}`):**
  - Tabla reactiva con **paginación de 10 registros por página** (`ExamsSee.vue`).
  - Modal interactivo de detalle (`PrescriptionDetailModal.vue`) para visualizar diagnósticos, medicación aplicada e impresión directa en PDF A4/A5.
- **Tabla y Visor Modal de Radiografías (`/admin/exams/edit/{id}`):**
  - Componente `ImagesUploader.vue` conectado a `examFormStore.js` y `ImageResource.php` con validación de existencia física en el disco `public`, resolución dinámica de URLs (`asset('storage/...')`), fallback seguro cuando falta un archivo en disco y visor modal ampliable con zoom y metadatos completos (`ExamImageModal.vue`).
- **Módulo de Radiología con IA de Apoyo al Diagnóstico (`/admin/radiology/*`, opcional):**
  - Habilitable mediante feature flag `RADIOLOGY_AI_ENABLED` (`config/radiology.php`); cuando está apagado las rutas responden `404`.
  - Análisis asíncrono post-commit mediante `AnalyzeRadiographJob` sobre la cola dedicada `radiology`, conectado al microservicio local `ml-service/` (`FastAPI` + `onnxruntime` CPU + `Pillow` + `pydicom`, enlazado únicamente a `127.0.0.1:8500` con `X-Service-Secret`), sin transmisión externa de PHI y con validación final obligatoria del especialista. El modelo incluido es de desarrollo y **no debe usarse clínicamente**.

### 2.5 Informes Médicos e Informes de Riesgo Quirúrgico

- **Informes Clínicos (`ReportsController`):** Documentos médico-legales certificados para instituciones laborales, aseguradoras o referencias hospitalarias.
  - Vista de historial (`/admin/reports/see/{id}`) con paginación de 10 registros por página y modal de detalle (`ReportDetailModal.vue`).
- **Riesgo Quirúrgico (`RisksController`):** Valoración preoperatoria neumológica y recomendaciones en PDF.
  - Vista de historial (`/admin/risks/see/{id}`) con paginación de 10 registros por página y modal de detalle (`RiskDetailModal.vue`).

### 2.6 Analítica Epidemiológica y Dashboard Interactivo (`StatisticsController`)

- **Reporte Anual de Producción:** Comparativo mensual de historias clínicas, exámenes auxiliares y citas de control mediante Highcharts.
- **Drill-Down Mensual Dinámico:** Al hacer clic sobre cualquiera de las barras del gráfico anual (ej. "Historias", "Exámenes" o "Controles" de un mes específico), el gráfico conmuta automáticamente a una vista mensual detallada de dicha categoría, con un botón armonizado y estilizado de "Volver al Reporte Anual".
- **Top 15 Epidemiológico:** Gráficos de barras horizontales con los 15 diagnósticos más comunes y los 15 medicamentos más recetados.

### 2.7 Componente Select2 Asíncrono y Filtros de Cabecera Estandarizados

- **Componente `SearchSelect.vue`:**
  - Selector Select2 reactivo para Vue 3 con autocompletado en vivo, debounce en escritura, resaltado de texto coincidente y navegación completa por teclado (flechas y Enter).
  - Admite variantes de tamaño (`size="sm"` de 31px de altura para cabeceras y `size="md"` para formularios generales).
- **Filtro de Especialidades (`/admin/specialties`):**
  - Sustitución de select estático por `SearchSelect.vue` conectado al endpoint asíncrono `/admin/specialties/search`.
  - **Limitación estricta a 5 resultados (`->limit(5)`):** Evita la sobrecarga de consultas y memoria en el servidor al filtrar grandes volúmenes de especialidades.
  - Filtrado instantáneo de la tabla por `specialty_id` y reseteo suave del estado.
- **Cabeceras de Filtros Unificadas:** Diseño estético y coherente entre el grupo de búsqueda y los selectores en todos los módulos administrativos (`SpecialtiesFilters`, `AppointmentsFilters`, etc.).

### 2.8 Inteligencia Artificial Aplicada a Contenidos (`SummaryService`)

- Servicio de resumen con respaldo entre **DeepSeek** y **Kimi AI**. En la versión 3.4.0 ningún módulo lo utiliza.


---

## 3. Arquitectura del Sistema

El sistema implementa una arquitectura híbrida que combina el patrón **Modelo-Vista-Controlador (MVC)** desacoplado en el backend (Laravel 10) con una capa frontend reactiva moderna basada en **Vue 3 (Composition API / `<script setup>`)**, **Pinia** y **Vite 5**:

```
[Navegador / Terminal Consultorio / Recepción / Portal Web]
                             │
                             ▼
                 [Servidor Web Nginx / Apache]
                             │
                             ▼
  [Pipeline de Middleware: Autenticación, Rate Limiting, Anti-Caché, Auditoría]
                             │
                             ▼
                   [Capa de Controladores]
      ┌──────────────────────┬──────────────────────┬──────────────────────┐
      │                      │                      │                      │
[Citas & Recepción]    [Módulo Clínico]      [Mantenimiento & CMS]    [Seguridad & RBAC]
CitasController        HistoriesController   DrugsController          UsersController
HomeController         AppointmentsController CategoriesController    RolesController
                       ExamsController       DiagnosticsController    PermissionController
                       ReportsController     OccupationsController    SpecialtiesController
                       RisksController       EnterpriseController     AuthController
                       StatisticsController  PostsController          HomePageController
      └──────────────────────┼──────────────────────┴──────────────────────┘
                             │
                             ▼
           [Capa de Presentación y Frontend Reactivo]
      ├─► Vistas Blade maestras (AdminLTE 3 / Bootstrap 4) + Motor SPA Híbrido (spa-engine.js)
      ├─► Componentes Reactivos Vue 3 (.vue) montados por módulo (34 entry points en Vite 5)
      ├─► Gestión de Estado con Pinia (31 Stores reactivos independientes)
      ├─► Componente Select2 Asíncrono (SearchSelect.vue con limitación de 5 resultados)
      ├─► Composables especializados: useClientPagination (10 registros/pág), useHighcharts
      └─► Modales integrados: PrescriptionDetailModal, ExamImageModal, ReportDetailModal, RiskDetailModal, QuickViewModal
                             │
                             ▼
                 [Capa de Servicios y Negocio]
      ├─► [SummaryService: Integración IA DeepSeek / Kimi]
      ├─► [Radiología IA: AnalyzeRadiographJob -> ml-service FastAPI/ONNX 127.0.0.1:8500]
      ├─► [SemanticVersioningService: Control de Versiones SemVer]
      ├─► [TableViewService: Renderizado Dinámico de Tablas]
      ├─► [DomPDF Engine: Recetas A4 / A5, informes y riesgos]
      ├─► [ApachiyService: DNI/RUC y envío de documentos por WhatsApp]
      ├─► [Decolecta: DNI en el registro rápido]
      ├─► [PublicSiteService / PreRegistrationService: portal y pre-registro]
      └─► [PermissionSyncService: catálogo de permisos]
                             │
                             ▼
            [Capa de Persistencia Eloquent: 43 Modelos]
                             │
                             ▼
       [Base de Datos Relacional: MySQL 8.0+ / MariaDB 10.5+]
      ├─► 18 Procedimientos Almacenados (PA_*)
      ├─► 7 Vistas SQL Optimizadas (view_*, vista_*)
      └─► Auditoría Transaccional Automática (audit_logs)
```

---

## 4. Estructura de Controladores y Módulos

El código fuente de la aplicación se organiza bajo una estructura modular clara:

```
app/Http/Controllers/
├── ApplicationController.php              # Controlador base de aplicación
├── Controller.php                         # Clase abstracta base de Laravel
├── HomeController.php                     # Dashboard inicial y métricas generales
├── CitasController.php                    # Control de citas, turnos FIFO, tipos de atención y sala de espera
├── auth/
│   └── AuthController.php                 # Autenticación, Rate Limiting, sesión y prevención de caché
├── business/
│   ├── EnterpriseController.php           # Configuración institucional, geolocalización, WhatsApp y 4 activos gráficos
│   └── PostsController.php                # CMS de divulgación respiratoria y artículos médicos
├── hcl/
│   ├── AppointmentsController.php         # Consultas de control, recetas médicas y PDFs A4/A5
│   ├── ExamsController.php                # Pruebas de función pulmonar, espirometría e imágenes médicas
│   ├── HistoriesController.php            # Historias clínicas, RENIEC DNI, ubigeos y modal quickView
│   ├── RadiologyController.php            # Apoyo radiológico con IA, streaming privado y validaciones médicas
│   ├── ReportsController.php              # Emisión y descarga de informes clínicos oficiales en PDF
│   ├── RisksController.php                # Evaluaciones de riesgo quirúrgico neumológico en PDF
│   └── StatisticsController.php           # Analítica epidemiológica y gráficos Highcharts
├── maintenance/
│   ├── CategoriesController.php           # Categorías y familias farmacológicas
│   ├── DiagnosticsController.php          # Catálogo maestro de patologías CIE-10
│   ├── DrugsController.php                # Vademécum activo de fármacos y principios activos
│   ├── OccupationsController.php          # Catálogo de ocupaciones y oficios CIUO
│   └── PresentationsController.php        # Formas y presentaciones farmacéuticas
├── security/
│   ├── ConfigController.php               # Configuración global, detección de cambios Git y SemVer
│   ├── PermissionController.php           # Catálogo y sincronización de permisos
│   ├── RolesController.php                # Roles institucionales y sincronización dual-panel de permisos
│   ├── SpecialtiesController.php          # Especialidades médicas de los profesionales
│   └── UsersController.php                # Cuentas de usuario, reseteo de claves y perfil con CMP/RNE/firma
└── web/
    └── HomePageController.php             # Portal web público, artículos, sitemap y pre-registro
```

---

## 5. Flujo Operativo y Ciclo de Vida del Paciente

```mermaid
sequenceDiagram
    autonumber
    actor Paciente as Paciente
    actor Recepcion as Asistente / Recepción
    actor Medico as Médico Especialista
    participant Sistema as Plataforma Neumotar
    participant Reniec as API RENIEC
    participant BD as Base de Datos MySQL
    participant PDF as Motor DomPDF

    Note over Paciente,Recepcion: 1. Admisión o Llegada a Consulta
    Paciente->>Recepcion: Acude a consulta o solicita turno
    alt Paciente Nuevo
        Recepcion->>Sistema: Ingresa DNI en Registro Rápido (quickPatient)
        Sistema->>Reniec: Valida DNI de forma sincrónica
        Reniec-->>Sistema: Retorna Nombres y Apellidos oficiales
        Recepcion->>Sistema: Asigna Tipo de Atención: Nuevo (Badge Verde)
        Sistema->>BD: Crea Historia y Cita con Turno Secuencial #X (FIFO)
    else Paciente Existente
        Recepcion->>Sistema: Busca por DNI o Nombres en módulo Citas
        Recepcion->>Sistema: Asigna Tipo de Atención: Control o Continuador
        Sistema->>BD: Agenda Cita con Turno Secuencial #X para la fecha
    end

    Note over Recepcion,Medico: 2. Espera y Llamado en Sala
    Recepcion->>Sistema: Marca estado "En Espera"
    Medico->>Sistema: Observa tablero de Citas del Día ordenado por turno
    Medico->>Sistema: Inicia atención y actualiza estado a "Atendido"

    Note over Medico,PDF: 3. Acto Médico y Prescripción
    Medico->>Sistema: Registra Anamnesis, Funciones Vitales y Síntomas
    Medico->>Sistema: Asocia Diagnósticos CIE-10
    Medico->>Sistema: Prescribe Medicamentos con Posología
    Sistema->>BD: Guarda Consulta de forma transaccional (controles)
    Medico->>Sistema: Solicita impresión de receta (Formato A4 o A5)
    Sistema->>PDF: Renderiza documento con membrete
    PDF-->>Medico: Retorna Receta Oficial en PDF
    Medico->>Paciente: Entrega la receta impresa o la envía por WhatsApp con firma y sello
```

---

## 6. Seguridad, RBAC, Credenciales Médicas y Auditoría

### 6.1 Pipeline de Seguridad y Control de Caché

- **Protección contra Fuerza Bruta:** El método `AuthController@login` restringe el acceso tras 5 intentos fallidos consecutivos mediante hash transliterado de correo e IP (`Str::transliterate(Str::lower($email).'|'.$ip)`).
- **Protección de Privacidad Post-Logout (`PreventBackHistory` y `PreventBrowserCacheAfterLogout`):** Inyección obligatoria de cabeceras HTTP que impiden la visualización de datos médicos sensibles al utilizar el botón "Atrás" del navegador:
  ```http
  Cache-Control: no-cache, no-store, max-age=0, must-revalidate
  Pragma: no-cache
  Expires: Fri, 01 Jan 1990 00:00:00 GMT
  ```
- **Control Granular con Spatie Permission (`CheckPermission`):** Soporte de operadores lógicos OR (`|`) y listas delimitadas de permisos evaluadas directamente en rutas y controladores.

### 6.2 Roles Institucionales Preconfigurados

1. **Administrador (`administrador`):** Control total de seguridad, usuarios, roles, sincronización de permisos, auditoría, catálogos maestros y copias de seguridad.
2. **Especialista (`especialista`):** Perfil facultativo con acceso al circuito clínico completo: historias clínicas, atención de citas, emisión de recetas A4/A5, órdenes de exámenes auxiliares, informes de riesgo quirúrgico y dashboard epidemiológico.
3. **Asistente (`asistente`):** Perfil de recepción y triaje para admisión de pacientes, gestión de la cola de turnos, confirmación de citas y consulta de historias clínicas.

### 6.3 Sincronización de Permisos y Envío por WhatsApp

- **«Sincronizar permisos»** (`/admin/permissions`): registra los permisos nuevos del sistema y los otorga al administrador, sin borrar ni reasignar nada. Úselo después de cada actualización.
- **`whatsapp_enviar`**: activa o bloquea el envío de documentos por rol (`/admin/roles`) o por usuario (`/admin/users`). Lo heredado de un rol solo se retira en el rol.

### 6.4 Perfil del Facultativo y Firma Digitalizada

A través de la ruta `/admin/profile` (`UsersController@profile` y `updateProfile`), cada especialista gestiona:

- Fotografía o avatar institucional.
- **Colegiatura Médica (CMP):** Número oficial del Colegio Médico del Perú.
- **Registro Nacional de Especialista (RNE):** Acreditación como especialista en Neumología o Medicina Respiratoria.
- **Firma Digitalizada (`firma_digital`):** Archivo gráfico de alta resolución almacenado en disco seguro (`storage/app/public/signatures/`) que se usa así:
  - **Por WhatsApp:** obligatoria en todos los documentos. Quien envía elige al especialista que firma, entre los que tienen los datos completos; se propone a quien registró el documento o, si no puede firmar, a quien lo envía. Si no hay ninguno, no se envía.
  - **Impresión:** opcional en informes y riesgos; las recetas impresas no la incluyen.

### 6.5 Trazabilidad y Auditoría Transaccional (`AuditLogTrait`)

El trait `AuditLogTrait` intercepta los eventos del ciclo de vida de los modelos (`created`, `updated`, `deleted`) y registra en la tabla `audit_logs`:

- Identificador del usuario responsable.
- Módulo y clave primaria afectada.
- Dirección IP y User-Agent del navegador.
- El estado anterior al modificar (`old_data`) y el estado final al eliminar (`new_data`), en JSON.
- Los accesos al sistema y los envíos por WhatsApp, con número, archivo, firmante y resultado.

---

## 7. Base de Datos: Modelos, Procedimientos Almacenados y Vistas

### 7.1 Modelos Eloquent del Sistema (43 Entidades)

| # | Modelo                    | Tabla                   | Relaciones y Propósito Principal                                                                          |
| :-: | :------------------------ | :---------------------- | :--------------------------------------------------------------------------------------------------------- |
| 1 | `Appointment`           | `controles`           | Consultas médicas de control, funciones vitales y anamnesis evolutiva.                                    |
| 2 | `AppointmentStatus`     | `estado_cita`         | Catálogo de estados de citas (`Pendiente`, `Atendido`, `Cancelado`, `En Espera`, `Reagendado`). |
| 3 | `AuditLog`              | `audit_logs`          | Registro inmutable de eventos de auditoría y trazabilidad transaccional.                                  |
| 4 | `BloodGroups`           | `grupo_sanguineo`     | Grupos sanguíneos y factor Rh.                                                                            |
| 5 | `Category`              | `droga_categoria`     | Categorías y familias farmacológicas.                                                                    |
| 6 | `Cita`                  | `citas`               | Turnos del día, cola de atención FIFO, fecha, hora, estado y tipo de atención.                          |
| 7 | `DegreesInstruction`    | `grado_instruccion`   | Niveles de instrucción académica.                                                                        |
| 8 | `Diagnostic`            | `diagnosticos`        | Catálogo internacional de enfermedades CIE-10.                                                            |
| 9 | `DiagnosticAppointment` | `control_diagnostico` | Diagnósticos asociados a una consulta médica de control.                                                 |
| 10 | `DiagnosticExam`        | `examen_diagnostico`  | Diagnósticos asociados a un examen auxiliar o espirometría.                                              |
| 11 | `DiagnosticReport`      | `informe_diagnostico` | Diagnósticos vinculados a un informe médico formal.                                                      |
| 12 | `DocumentType`          | `tipo_documento`      | Documentos de identidad oficiales (DNI, Carné de Extranjería, Pasaporte).                                |
| 13 | `Drug`                  | `drogas`              | Vademécum maestro de fármacos y principios activos.                                                      |
| 14 | `Enterprise`            | `empresa`             | Datos fiscales de Medytarq SAC, geolocalización y 4 recursos gráficos.                                   |
| 15 | `Exam`                  | `examenes`            | Pruebas diagnósticas, espirometrías, signos vitales y fluidos pleurales.                                 |
| 16 | `ExamType`              | `tipo_examen`         | Clasificación de exámenes (Espirometría, TAC, Radiografía, etc.).                                      |
| 17 | `History`               | `historias`           | Expediente clínico del paciente, factores ambientales, IPA y filiación.                                  |
| 18 | `Imagen`                | `imagenes`            | Archivos gráficos de exámenes (radiografías, trazados de espirometría, TAC).                           |
| 19 | `MaritalStatus`         | `estado_civil`        | Estados civiles del paciente.                                                                              |
| 20 | `MedicationAppointment` | `control_medicacion`  | Fármacos y posología prescritos en una consulta médica.                                                 |
| 21 | `MedicationExam`        | `examen_medicacion`   | Medicación administrada durante o después de un examen auxiliar.                                         |
| 22 | `Occupation`            | `ocupaciones`         | Clasificación de ocupaciones CIUO para riesgo respiratorio laboral.                                       |
| 23 | `Post`                  | `post`                | Artículos divulgativos y noticias en el blog del portal público.                                         |
| 24 | `PostType`              | `post_type`           | Categorías temáticas de publicaciones.                                                                   |
| 25 | `Presentation`          | `droga_presentacion`  | Formas farmacéuticas (Inhalador MDI, Polvo seco DPI, Tabletas, Jarabes).                                  |
| 26 | `Profile`               | `perfiles` (sin tabla) | Perfiles de configuración de usuario.                                                                     |
| 27 | `Report`                | `historia_informe`    | Informes médicos oficiales de neumología.                                                                |
| 28 | `Reservation`           | `reservations`        | Reservas de citas solicitadas desde la página web pública.                                               |
| 29 | `Risk`                  | `historia_riesgo`     | Evaluaciones de riesgo quirúrgico neumológico y cardiovascular.                                          |
| 30 | `Sex`                   | `sexo`                | Sexo biológico del paciente.                                                                              |
| 31 | `Smoking`               | `tabaquismo`          | Categorías de consumo de tabaco (`No fumador`, `Exfumador`, `Fumador`).                             |
| 32 | `Specialty`             | `especialidades`      | Especialidades médicas de los profesionales.                                                              |
| 33 | `TipoAtencion`          | `tipos_atencion`      | Catálogo de tipos de atención (`Nuevo`, `Control`, `Continuador`).                                 |
| 34 | `UbigeoDistrict`        | `ubigeo_districto` (sin tabla)     | Catálogo de distritos del Perú (Ubigeo nacional de 6 dígitos).                                          |
| 35 | `User`                  | `users`               | Cuentas de usuario con roles, credenciales médicas CMP/RNE y firma digital.                               |
| 36 | `UserLastLogin`         | `user_last_login`     | Registro del último acceso al sistema con fecha, hora y dirección IP.                                    |
| 37 | `AppVersion`            | `app_versions`        | Historial de versiones SemVer (`MAJOR`, `MINOR`, `PATCH`), resumen de cambios y commit hash.             |
| 38 | `Radiografia`           | `radiografias`        | Estudios radiológicos vinculados a exámenes/imágenes, disco, SHA-256 y estado de análisis IA.            |
| 39 | `RadiografiaAnalisis`   | `radiografia_analisis`| Resultados multi-etiqueta, score de calidad, confianza y estado de validación médica.                    |
| 40 | `RadiografiaRevision`   | `radiografia_revisiones` | Historial de revisiones, aprobaciones, correcciones o reenvíos hechos por especialistas.              |
| 41 | `RadiografiaModelo`     | `radiografia_modelos` | Catálogo de versiones de modelos ONNX y su configuración activa.                                         |
| 42 | `RadiografiaLoteIngesta`| `radiografia_lotes_ingesta` | Lotes de ingesta radiológica para carga y trazabilidad estructurada.                               |
| 43 | `RadiografiaDatasetItem`| `radiografia_dataset_items` | Casos etiquetados por especialistas para curación de dataset de reentrenamiento.                   |

### 7.2 Procedimientos Almacenados (18 PA_*)

- `PA_getAppointmentsByHC`: Consulta rápida de controles médicos por DNI.
- `PA_getAppointmentsByMedicalHistory`: Historial de consultas médicas por ID de historia.
- `PA_getDiagnosticByAppointment`: Diagnósticos CIE-10 asignados a una consulta médica.
- `PA_getDiagnosticByExam`: Diagnósticos asociados a un examen auxiliar.
- `PA_getDiagnosticByReport`: Diagnósticos incluidos en un informe médico formal.
- `PA_getExamsByDNI` / `PA_getExamsbyMedicalHistory`: Historial de exámenes auxiliares por DNI o ID de historia.
- `PA_getImgByExam`: Imágenes y trazados radiológicos vinculados a un examen.
- `PA_getMedicalHistoryByAppointment`: Datos de filiación del paciente a partir de la consulta médica.
- `PA_getMedicalHistoryByExam` / `PA_getMedicalHistoryByReport` / `PA_getMedicalHistoryByRisk`: Filiación para membretes de documentos clínicos oficiales.
- `PA_getMedicationByAppointment`: Fármacos y posología prescritos en una cita médica.
- `PA_getMedicationByExam`: Fármacos vinculados a un procedimiento diagnóstico.
- `PA_getReportsByDNI` / `PA_getReportsByMedicalHistory`: Historial de informes clínicos emitidos.
- `PA_getRisksByDNI` / `PA_getRisksByMedicalHistory`: Historial de evaluaciones de riesgo quirúrgico.

### 7.3 Vistas SQL Optimizadas (7 Vistas)

- `view_active_drugs`: Vademécum activo uniendo categoría, descripción y presentación farmacéutica.
- `view_active_histories`: Pacientes vigentes con cálculo de edad cronológica exacta a la fecha.
- `view_active_users`: Usuarios activos y la fecha de su último acceso al sistema.
- `view_user_roles_last_login`: Usuarios, roles asignados y último acceso registrado.
- `vista_estado_civil` / `vista_grupo_sanguineo` / `vista_tabaquismo`: Métricas demográficas agregadas para gráficos Highcharts.

---

## 8. Servicios Especializados e Integraciones Externas

### 8.1 Consulta de DNI y RUC

- **Apachiy** (`ApachiyService`): DNI y RUC en el formulario de historia clínica.
- **Decolecta** (`HistoriesController@searchDni`): DNI en el registro rápido de citas.

### 8.2 Envío de Documentos por WhatsApp (Apachiy)

Para activarlo:

1. Vincule el número de la clínica en el panel de Apachiy.
2. Defina `APACHIY_WHATSAPP_TOKEN` (con permiso de envío) en `.env`.
3. Guarde el número en **Empresa → WhatsApp** y use **Probar el envío**.
4. Complete CMP, RNE y firma digital de cada especialista.
5. Otorgue `whatsapp_enviar` a los roles que correspondan.

Los envíos nunca se reintentan solos: si no hay confirmación, revise el chat antes de reenviar.

### 8.3 Resumen con IA (DeepSeek / Kimi AI)

`SummaryService` está disponible, pero ningún módulo lo utiliza en la versión 3.4.0.

### 8.4 Motor de Renderizado de Recetas PDF A4 y A5

- Implementado mediante `barryvdh/laravel-dompdf`.
- Emisión dual adaptada a estándares de archivo clínico (A4) o recetario de mano (A5) con membrete institucional, fecha, datos del paciente y prescripción. La firma y el sello se añaden al enviar por WhatsApp.

---

## 9. Requisitos del Entorno

- **PHP:** Versión `8.1` o superior (probado y compatible con PHP `8.3.6`).
- **Extensiones PHP obligatorias:** `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `curl`, `fileinfo`, `gd`.
- **Node.js & NPM:** Node.js `18.x` o `20.x` LTS y NPM `9.x+` (para compilación de componentes Vue 3 y bundles con Vite).
- **Servidor de Base de Datos:** MySQL `8.0+` o MariaDB `10.5+`.
- **Gestor de Paquetes PHP:** Composer `2.2+`.
- **Servidor Web:** Nginx o Apache con módulo `mod_rewrite` habilitado.
- **Almacenamiento:** Permisos de lectura/escritura en directorios `storage/` y `bootstrap/cache/`.

---

## 10. Guía de Instalación y Puesta en Marcha

### Paso 1: Clonación del Repositorio

```bash
git clone <url-del-repositorio> neumo-lav
cd neumo-lav
```

### Paso 2: Instalación de Dependencias PHP y JavaScript

```bash
# Dependencias backend (Composer)
composer install --no-interaction --prefer-dist --optimize-autoloader

# Dependencias frontend (Vue 3, Pinia, Vite)
npm install
```

### Paso 3: Compilación de Activos Frontend (Vite)

```bash
# Compilación para entorno de producción
npm run build

# O en entorno de desarrollo activo con Hot Module Replacement (HMR):
# npm run dev
```

### Paso 4: Configuración del Archivo de Entorno

```bash
cp .env.example .env
php artisan key:generate
```

Edite el archivo `.env` y configure las credenciales de base de datos y servicios:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=neumotar_db
DB_USERNAME=root
DB_PASSWORD=su_clave_segura

# Correo Transaccional
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=su_correo@gmail.com
MAIL_PASSWORD=su_clave_aplicacion
MAIL_ENCRYPTION=tls

# Apachiy: consulta de DNI/RUC y envío de WhatsApp
APACHIY_TOKEN=
APACHIY_WHATSAPP_TOKEN=

# Decolecta: DNI en el registro rápido
DECOLECTA_TOKEN=

# APIs de Inteligencia Artificial (sin uso en 3.4.0)
DEEPSEEK_API_KEY=sk-...
KIMI_API_KEY=...

# Módulo de Radiología con IA (Opcional - por defecto desactivado)
RADIOLOGY_AI_ENABLED=false
RADIOLOGY_AI_DRIVER=http
RADIOLOGY_AI_SERVICE_URL=http://127.0.0.1:8500
RADIOLOGY_AI_SERVICE_SECRET=
RADIOLOGY_QUEUE_CONNECTION=radiology
RADIOLOGY_JOB_QUEUE=radiology
```

### Paso 5: Ejecución de Migraciones y Poblado de Datos

El proyecto incluye migraciones para tablas, procedimientos almacenados y vistas SQL:

```bash
# 1. En una base vacía se detiene en 2026_10_21_170658 (necesita el usuario 1): es lo esperado
php artisan migrate

# 2. Catálogos, ubigeos, usuarios, roles y empresa. Anote las contraseñas que muestra
php artisan db:seed

# 3. Completa las migraciones restantes
php artisan migrate
```

Para **actualizar** una instalación existente basta con `php artisan migrate` y `npm run build`; después use «Sincronizar permisos».

Para desarrollo y tests, `scripts/setup-local-db.sh` **borra y recrea** la base `neumotar_local` con datos sintéticos. Los tests (`php artisan test`) solo usan esa base.

### Paso 6: Enlace Simbólico del Almacenamiento

Para habilitar el acceso a imágenes de exámenes, firmas digitales y logotipos:

```bash
php artisan storage:link
```

### Paso 7: Optimización y Limpieza de Caché

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Paso 8: Inicio del Servidor de Desarrollo

```bash
php artisan serve
```

Acceda a la aplicación mediante su navegador en `http://127.0.0.1:8000`.

---

## 11. Usuarios y Roles Preconfigurados

`php artisan db:seed` crea los roles `administrador`, `especialista` y `asistente`, y cuatro usuarios: el primero es administrador y los otros tres, especialistas. Los asistentes se crean desde `/admin/users/home`.

**No hay contraseñas predeterminadas:** el seeder genera una distinta por usuario y la muestra, junto con su correo, **una sola vez** en la consola.

> **Seguridad:** al crear usuarios desde el panel escriba siempre una contraseña; si se deja vacía, el sistema asigna `password`.

---

## 12. Copias de Seguridad y Tareas Programadas

El sistema integra `spatie/laravel-backup` para el resguardo periódico de la base de datos y de las imágenes médicas:

```bash
# Ejecutar respaldo de la base de datos exclusivamente
php artisan backup:run --only-db

# Ejecutar respaldo completo (Base de Datos + Archivos de Storage)
php artisan backup:run

# Monitorear estado de los respaldos
php artisan backup:monitor

# Limpiar respaldos antiguos según política de retención
php artisan backup:clean
```

La aplicación programa `backup:run` cada día a medianoche. Para que se ejecute, añada el planificador al `crontab` del servidor:

```cron
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

---

## 13. Documento de Definición de Producto (PDR)

Para consultar la especificación técnica pormenorizada, el diccionario completo de las 43 entidades de datos, la matriz de las 218 rutas del sistema con sus permisos, las limitaciones conocidas, la lógica detallada de cada controlador y los diagramas de secuencia clínica, revise el documento:

- **[Documento de Definición de Producto y Reporte de Arquitectura (PDR)](docs/PDR.md)** (Versión canónica en directorio `docs/`)
- También disponible en la raíz del repositorio como [`PDR.md`](PDR.md).

---

## 14. Historial de Versiones y Release Notes (v3.4.0)

El proyecto se gestiona bajo el estándar **Semantic Versioning 2.0.0** (`MAJOR.MINOR.PATCH`).

### Versión 3.4.0 (2026-12-28) — MINOR

Reúne todo lo incorporado desde la 3.3.2.

1. **Envío de documentos por WhatsApp (Apachiy):** recetas de exámenes y controles (A4/A5), informes e informes de riesgo se envían en PDF desde la alerta de guardado y desde los modales de detalle. El número emisor se configura y se prueba en Empresa → WhatsApp.
2. **Firma y sello obligatorios en lo enviado:** nombre, especialidad, CMP, RNE e imagen de la firma. Quien envía elige al especialista que firma, entre los que tienen los datos completos; se propone a quien registró el documento o, si no puede firmar, a quien lo envía. Si no hay ninguno, no se envía.
3. **Permiso `whatsapp_enviar`:** habilita o bloquea el envío por rol o por usuario. La migración lo otorga a quienes ya podían enviar.
4. **Sincronización de permisos:** botón en `/admin/permissions` que registra los permisos nuevos del sistema (`PermissionSyncService`).
5. **Portal público rediseñado:** SPA con `vue-router`, datos SEO, `sitemap.xml` y pre-registro de pacientes (`/reservar-cita`) que abre el chat de WhatsApp con la solicitud escrita. Sustituye al formulario de contacto y al correo de reservas.
6. **Consulta de DNI y RUC con Apachiy** en el formulario de historia clínica.
7. **Reactivación de historias desactivadas** al ingresar un documento ya registrado.
8. **Radiología con IA de apoyo** (`RADIOLOGY_AI_ENABLED`, apagada por defecto): tablas `radiografia*`, cola propia, permisos y microservicio `ml-service/`.
9. **Imágenes de exámenes:** corrección de URL y visor ampliable (`ExamImageModal.vue`).
10. **Fase 0:** base sintética `neumotar_local`, tests de caracterización, `sx:checksum` y contraseñas iniciales aleatorias. Detalle en [`CHANGELOG-fase0.md`](docs/CHANGELOG-fase0.md).

### Versiones 3.3.1 y 3.3.2 (2026-10-21) — PATCH

- Panel `/admin/config` de versionado semántico (`ConfigController`, `AppVersion`, `SemanticVersioningService`).
- Rediseño de las plantillas PDF de recetas e informes.

### Versión 3.3.0 (2026-10-20) — Release Asistencial y Frontend Reactivo Avanzado

Partiendo de la versión base `3.2.0`, esta entrega introduce nuevas capacidades funcionales y asistenciales 100% compatibles hacia atrás, constituyendo un incremento de versión **MINOR**:

1. **Componente Select2 Asíncrono con Límite de Servidor (`SearchSelect.vue`):**
   - Selector reactivo para Vue 3 con búsqueda en vivo, debounce en escritura, resaltado dinámico de coincidencias y navegación completa por teclado (flechas y Enter).
   - Soporte para tamaños `sm` (31px de altura ajustado al diseño de cabeceras) y `md` (formularios estándar).
   - Endpoint `/admin/specialties/search` limitado estrictamente a 5 registros (`->limit(5)`) para optimizar el consumo de CPU y memoria en el servidor.
   - Integrado en el filtro de la tabla de especialidades (`/admin/specialties`) con filtrado dinámico por `specialty_id`.
2. **Paginación en Cliente (10 registros por página):**
   - Composable `useClientPagination.js` integrado en las vistas de historial clínico:
     - `/admin/appointments/see/{id}` (Controles médicos)
     - `/admin/exams/see/{id}` (Exámenes auxiliares)
     - `/admin/reports/see/{id}` (Informes médicos)
     - `/admin/risks/see/{id}` (Informes de riesgo quirúrgico)
   - Controles de navegación responsivos, conteo dinámico de elementos y cambio fluido de páginas sin recargar el navegador.
3. **Modales Clínicos de Detalle y Previsualización Rápida:**
   - `PrescriptionDetailModal.vue`: Modal para visualizar diagnósticos y prescripciones farmacológicas detalladas de controles previos y exámenes.
   - `ReportDetailModal.vue`: Modal de visualización de informes médicos certificados.
   - `RiskDetailModal.vue`: Modal de visualización de informes de riesgo quirúrgico preoperatorio.
   - `QuickViewModal.vue`: Corrección funcional de los botones de "Receta" (controles) y "Ver" (exámenes) en `/admin/home`, con rediseño visual armónico en contraste con el botón de impresión.
4. **Dashboard y Reporte de Historias Clínicas Interactivo con Drill-Down Mensual:**
   - Gráfico de producción anual interactivo (`AnnualChart.vue`).
   - Al hacer clic sobre cualquier barra mensual (Historias, Exámenes o Controles), el gráfico se conmuta automáticamente a una vista de desglose mensual de la categoría seleccionada.
   - Botón alargado, estrecho y estilizado de "Volver al Reporte Anual" integrado armoniosamente con el diseño.
5. **Estandarización Estética de Filtros de Búsqueda:**
   - Rediseño homogéneo en dos columnas equilibradas de los grupos de filtro y búsqueda en los módulos principales de la plataforma.
6. **Actualización de Versión en Plantilla Principal:**
   - Indicador visual dinámico (`v{{ \App\Models\AppVersion::latestVersion() }} • SPA`) en el pie de página (`resources/views/partials/footer.blade.php`).

---

**Desarrollado para:** Medytarq SAC / Neumotar  
**Tarapoto, San Martín, Perú**

