# PDR — Documento de Definición de Producto y Reporte de Arquitectura del Sistema

**Sistema:** Neumo-LAV / Neumotar (Gestión de Historias Clínicas Electrónicas, Diagnósticos Neumológicos Especializados, Control de Turnos en Sala de Espera, Salud Ocupacional y Apoyo Radiológico con IA)  
**Versión del Sistema:** 3.4.0  
**Entorno Tecnológico:** PHP 8.1+ (8.3 compatible) / Laravel Framework 10.x / Vue 3.5+ (Composition API & `<script setup>`) / Pinia 4.x / Vite 5.x / Python 3.12 + FastAPI + ONNX Runtime (Microservicio Radiología opcional) / MySQL 8.0+ / MariaDB 10.5+ / AdminLTE 3 / Bootstrap 4  
**Entidad Propietaria:** Medytarq SAC (RUC: 20605677593)  
**Establecimiento:** Jr. Paraguay 136, Tarapoto, San Martín, Perú  

| Control del documento | |
| :--- | :--- |
| **Versión de la documentación** | **3.4.0** |
| **Versión del sistema documentada** | 3.4.0 (`app_versions`, 2026-12-28) |
| **Última revisión** | 2026-12-28, contra el código del commit `33f2812` |

> La documentación lleva **la misma versión que el sistema**. La versión vigente es la que muestra el pie de página de la aplicación y `/admin/config`. Al registrar una versión nueva, actualice esta tabla, el historial y las secciones afectadas en `README.md`, `PDR.md` y `docs/PDR.md`. Si los números no coinciden, este documento está desactualizado.

---

## Índice de Contenidos

- [1. Introducción y Visión General del Producto](#1-introducción-y-visión-general-del-producto)
  - [1.1 Propósito y Justificación Médica](#11-propósito-y-justificación-médica)
  - [1.2 Alcance Funcional y Clínico](#12-alcance-funcional-y-clínico)
  - [1.3 Perfiles de Usuario y Modelo de Roles (RBAC)](#13-perfiles-de-usuario-y-modelo-de-roles-rbac)
- [2. Arquitectura Tecnológica y Patrones de Diseño](#2-arquitectura-tecnológica-y-patrones-de-diseño)
  - [2.1 Diagrama de Arquitectura de Capas](#21-diagrama-de-arquitectura-de-capas)
  - [2.2 Flujos de Secuencia Clínica y Procesos Asistenciales](#22-flujos-de-secuencia-clínica-y-procesos-asistenciales)
  - [2.3 Pila Tecnológica y Dependencias Principales](#23-pila-tecnológica-y-dependencias-principales)
  - [2.4 Arquitectura Frontend Reactiva (Vue 3, Pinia y Vite)](#24-arquitectura-frontend-reactiva-vue-3-pinia-y-vite)
- [3. Capa de Seguridad, Autenticación, Credenciales y Auditoría](#3-capa-de-seguridad-autenticación-credenciales-y-auditoría)
  - [3.1 Control de Acceso y Pipeline de Middleware](#31-control-de-acceso-y-pipeline-de-middleware)
  - [3.2 Mecanismo Anti Fuerza Bruta y Protección de Sesión](#32-mecanismo-anti-fuerza-bruta-y-protección-de-sesión)
  - [3.3 Credenciales Médicas y Firma Digitalizada del Especialista](#33-credenciales-médicas-y-firma-digitalizada-del-especialista)
  - [3.4 Trazabilidad y Auditoría Transaccional Inmutable (`AuditLogTrait`)](#34-trazabilidad-y-auditoría-transaccional-inmutable-auditlogtrait)
- [4. Especificación Detallada de Módulos y Controladores](#4-especificación-detallada-de-módulos-y-controladores)
  - [4.1 Módulo Operativo: Citas, Turnos y Sala de Espera (`CitasController`)](#41-módulo-operativo-citas-turnos-y-sala-de-espera-citascontroller)
  - [4.2 Módulo Clínico: Historia Clínica Electrónica (`HistoriesController`)](#42-módulo-clínico-historia-clínica-electrónica-historiescontroller)
  - [4.3 Módulo Clínico: Controles Médicos y Recetas Duales A4/A5 (`AppointmentsController`)](#43-módulo-clínico-controles-médicos-y-recetas-duales-a4a5-appointmentscontroller)
  - [4.4 Módulo Clínico: Exámenes Auxiliares, Espirometría e Imagenología (`ExamsController`)](#44-módulo-clínico-exámenes-auxiliares-espirometría-e-imagenología-examscontroller)
  - [4.5 Módulo Clínico: Informes Médicos Formales (`ReportsController`)](#45-módulo-clínico-informes-médicos-formales-reportscontroller)
  - [4.6 Módulo Clínico: Informes de Riesgo Quirúrgico Neumológico (`RisksController`)](#46-módulo-clínico-informes-de-riesgo-quirúrgico-neumológico-riskscontroller)
  - [4.7 Módulo Estadístico y Analítica Epidemiológica (`StatisticsController`)](#47-módulo-estadístico-y-analítica-epidemiológica-statisticscontroller)
  - [4.8 Módulo de Mantenimiento y Catálogos Maestros](#48-módulo-de-mantenimiento-y-catálogos-maestros)
  - [4.9 Módulo de Seguridad y Administración de Usuarios y Roles](#49-módulo-de-seguridad-y-administración-de-usuarios-y-roles)
  - [4.10 Módulo de Gestión Empresarial y Contenidos CMS](#410-módulo-de-gestión-empresarial-y-contenidos-cms)
  - [4.11 Portal Web Público y Pre-registro](#411-portal-web-público-y-pre-registro)
  - [4.12 Módulo Clínico: Radiología con IA de Apoyo al Diagnóstico (`RadiologyController` y `ml-service/`)](#412-módulo-clínico-radiología-con-ia-de-apoyo-al-diagnóstico-radiologycontroller-y-ml-service)
  - [4.13 Módulo de Configuración y Versionado Semántico (`ConfigController`)](#413-módulo-de-configuración-y-versionado-semántico-configcontroller)
- [5. Servicios Especializados, Helpers y Validadores](#5-servicios-especializados-helpers-y-validadores)
  - [5.1 Consulta de DNI y RUC (Apachiy y Decolecta)](#51-consulta-de-dni-y-ruc-apachiy-y-decolecta)
  - [5.2 Envío de Documentos por WhatsApp (Apachiy)](#52-envío-de-documentos-por-whatsapp-apachiy)
  - [5.3 Servicio de Resumen Automatizado con IA (DeepSeek / Kimi AI)](#53-servicio-de-resumen-automatizado-con-ia-deepseek--kimi-ai)
  - [5.4 Motor de Renderizado de Recetas PDF (Formatos A4 y A5)](#54-motor-de-renderizado-de-recetas-pdf-formatos-a4-y-a5)
  - [5.5 Catálogo Exhaustivo de Form Requests (30 Validadores)](#55-catálogo-exhaustivo-de-form-requests-30-validadores)
  - [5.6 Catálogo de Recursos API (Eloquent Resources)](#56-catálogo-de-recursos-api-eloquent-resources)
- [6. Diccionario de Datos y Modelos Eloquent (43 Entidades)](#6-diccionario-de-datos-y-modelos-eloquent-43-entidades)
- [7. Catálogo de Procedimientos Almacenados y Vistas SQL](#7-catálogo-de-procedimientos-almacenados-y-vistas-sql)
  - [7.1 Procedimientos Almacenados (18 PA_*)](#71-procedimientos-almacenados-18-pa_)
  - [7.2 Vistas de Base de Datos Optimizadas (7 Vistas)](#72-vistas-de-base-de-datos-optimizadas-7-vistas)
- [8. Matriz Integral de Rutas del Sistema](#8-matriz-integral-de-rutas-del-sistema)
- [9. Despliegue, Respaldos y Mantenimiento Operativo](#9-despliegue-respaldos-y-mantenimiento-operativo)
  - [9.1 Parámetros de Configuración del Entorno (.env)](#91-parámetros-de-configuración-del-entorno-env)
  - [9.2 Política y Automatización de Respaldos de Base de Datos](#92-política-y-automatización-de-respaldos-de-base-de-datos)
  - [9.3 Compilación y Despliegue de Activos Frontend (Vite)](#93-compilación-y-despliegue-de-activos-frontend-vite)
- [10. Historial de Versiones y Control de Cambios (SemVer)](#10-historial-de-versiones-y-control-de-cambios-semver)
- [11. Limitaciones Conocidas](#11-limitaciones-conocidas)

---

## 1. Introducción y Visión General del Producto

### 1.1 Propósito y Justificación Médica
El software **Neumo-LAV** (denominado comercialmente en la atención al paciente como **Neumotar**) constituye una solución integral de alta especialización concebida para la gestión médica, asistencial, preventiva, ocupacional, epidemiológica y administrativa de la clínica de neumología y salud respiratoria operada por la sociedad **Medytarq SAC** en la ciudad de Tarapoto, Región San Martín, Perú.

La solución aborda de forma sistemática los requerimientos asistenciales del sector salud peruano (normativas y directivas del Ministerio de Salud - MINSA):
- **Cero Papel y Custodia Digital:** Supresión de expedientes físicos vulnerables al extravío, degradación biológica o manipulación no autorizada, garantizando custodia digital inalterable.
- **Estandarización Diagnóstica Internacional:** Integración de la codificación **CIE-10** en todos los actos médicos (controles, exámenes auxiliares, informes clínicos y peritajes).
- **Cálculo Objetivo de Carga Tabáquica:** Determinación algorítmica instantánea del **Índice Paquete Año (IPA)**:
  $$\text{IPA} = \frac{\text{Cigarrillos al día} \times \text{Años de consumo}}{20}$$
- **Vigilancia de Factores Ambientales de la Amazonía:** Registro sistemático de exposición doméstica a humo de biomasa/leña en cocina tradicional, polvos ocupacionales orgánicos e inorgánicos (minería, madereras, agroindustria) y antecedentes de tuberculosis (contacto TBC intradomiciliario) y secuelas de COVID-19.
- **Trazabilidad Farmacológica y Receta Médica Dual:** Generación automática de recetas médicas normalizadas en formatos **A4** (expediente formal) y **A5** (medio pliego para recetario de mostrador), con membrete de la clínica. Las que se envían por WhatsApp llevan además firma y sello del especialista (CMP y RNE).
- **Optimización de Sala de Espera y Turnos:** Flujo operativo automatizado bajo principio First-In, First-Out (FIFO) para el llamado de pacientes, control de tiempos de espera y clasificación del tipo de atención (`Nuevo`, `Control`, `Continuador`).

### 1.2 Alcance Funcional y Clínico
La plataforma abarca la totalidad del ciclo de atención del paciente ambulatorio y ocupacional:
1. **Admisión y Filiación Demográfica Asistida:** Consulta sincrónica a la base de datos de **RENIEC** mediante Apachiy (DNI y RUC) en la historia clínica y Decolecta en el registro rápido. Normalización territorial según los 1,874 distritos del **Ubigeo Nacional** y clasificación de ocupación bajo el estándar **CIUO**.
2. **Gestión de Turnos y Sala de Espera del Día:** Tablero interactivo en la vista principal (`/admin/home`) con semaforización de estados (`Pendiente`, `Confirmado`, `Cancelado`, `Reagendado`, `No asistió`, `Atendido`, `En Espera`), filtro por fecha, buscador predictivo y registro express de pacientes (`quickPatient`).
3. **Historia Clínica Neumológica (HCL):** Anamnesis completa, tiempo de enfermedad, síntomas cardinales respiratorios (tos, disnea, dolor torácico, expectoración, hemoptisis), antecedentes mórbidos (asma bronquial, EPOC, EPID, TBC, cáncer pulmonar, efusión pleural, neumonías recurrentes) y encolamiento automático de citas en admisión.
4. **Controles Médicos y Consultas Asistenciales:** Registro evolutivo de cada cita médica, funciones vitales completas, formulación posológica detallada, visualización de historial (`/admin/appointments/see/{id}`) con paginación de cliente (10 registros por página) y modal interactivo de recetas (`PrescriptionDetailModal.vue`), además de impresión y envío por WhatsApp de recetas A4/A5.
5. **Exámenes Auxiliares de Diagnóstico:** Gestión de pruebas de función pulmonar (espirometría en texto libre, campo `funcionpulmonar`), análisis de laboratorio y fluidos pleurales (ADA, PAP, cultivos, BK), con repositorio fotográfico, tabla radiológica corregida en `/admin/exams/edit/{id}` (`ImagesUploader.vue`) y visor modal detallado de imágenes y trazados (`ExamImageModal.vue`). Historial (`/admin/exams/see/{id}`) paginado (10 registros por página) y modal interactivo de detalle (`PrescriptionDetailModal.vue`).
6. **Informes Médicos e Informes de Riesgo Quirúrgico:** Emisión de dictámenes clínicos oficiales para empleadores, peritajes o trámites de salud pública, y evaluaciones de riesgo quirúrgico neumológico preoperatorio. Ambas vistas (`reports/see/{id}` y `risks/see/{id}`) cuentan con paginación de 10 registros por página y modales dedicados (`ReportDetailModal.vue` y `RiskDetailModal.vue`).
7. **Analítica Epidemiológica y Drill-Down en Tiempo Real:** Tableros estadísticos interactivos desarrollados con Highcharts que visualizan morbilidad respiratoria, Top 15 de diagnósticos, Top 15 de medicamentos, métricas sociodemográficas y desglose mensual interactivo con un clic en el gráfico de producción anual.
8. **Arquitectura SPA Híbrida con Vue 3 / Pinia / Vite:** Motor de navegación SPA híbrida (`spa-engine.js`), filtros estandarizados, componente Select2 asíncrono (`SearchSelect.vue`) con limitación inteligente de 5 resultados y **31 stores reactivos de Pinia**.
9. **Apoyo al Diagnóstico Radiológico con IA (`RADIOLOGY_AI_ENABLED`):** Procesamiento asíncrono en segundo plano (`AnalyzeRadiographJob` en cola dedicada `radiology`) conectado a un microservicio local FastAPI + ONNX Runtime (`ml-service/` en `127.0.0.1:8500`) para detección multi-etiqueta en radiografías de tórax, con validación clínica obligatoria del médico especialista, mapas de calor y almacenamiento privado sin transmisión externa de PHI.
10. **Control de Versionado Semántico (`ConfigController`):** Módulo administrativo en `/admin/config` para inspección de cambios, registro y trazabilidad de versiones SemVer (`app_versions`).
11. **Portal Web y Pre-registro:** Sitio público (SPA) con servicios y artículos, y solicitud de cita que crea un pre-registro del paciente y abre el chat de WhatsApp del consultorio.
12. **Envío de Documentos por WhatsApp:** Recetas e informes en PDF, firmados y sellados, a través de Apachiy y sujetos al permiso `whatsapp_enviar`.

### 1.3 Perfiles de Usuario y Modelo de Roles (RBAC)
El sistema implementa el paquete `spatie/laravel-permission` estructurado en una matriz de tres roles institucionales:

| Rol | Identificador | Nivel de Acceso y Funciones |
| :--- | :--- | :--- |
| **Administrador** | `administrador` | Acceso global irrestricto. Gestión de usuarios, asignación de roles y permisos granulares mediante interfaz dual-panel, configuración institucional corporativa, gestión de copias de seguridad del sistema y acceso a todos los submódulos clínicos. |
| **Especialista** | `especialista` | Perfil médico (Neumólogo / Médico Cirujano). Acceso integral al circuito clínico: apertura y edición de historias clínicas, consultas y controles, exámenes auxiliares, carga de imágenes diagnósticas, emisión de informes clínicos y de riesgo quirúrgico, prescripción de recetas A4/A5, firma digitalizada y consulta del dashboard estadístico. |
| **Asistente** | `asistente` | Personal asistencial y de recepción. Permiso de consulta y creación de admisiones de pacientes, asignación de turnos en cola diaria FIFO, registro rápido de pacientes (`quickPatient`), cambio de estado en sala de espera (`En Espera`) y confirmación de turnos. Restringido para emisión de diagnósticos y prescripciones. |

---

## 2. Arquitectura Tecnológica y Patrones de Diseño

### 2.1 Diagrama de Arquitectura de Capas

```mermaid
graph TD
    ClientBrowser[Navegador Web / Terminal del Consultorio / Recepción] -->|HTTPS Requests| ReverseProxy[Servidor Web Nginx / Apache]
    
    subgraph Capa de Presentacion y UI Reactiva
        ReverseProxy --> BladeViews[Vistas Blade / AdminLTE 3 / Bootstrap 4 / SPA Engine]
        BladeViews --> VueApp[Capa Reactiva Vue 3: SFCs .vue compilados por Vite 5]
        VueApp --> PiniaStores[31 Stores de Estado Global Reactivo: Pinia 4]
        VueApp --> Select2Comp[SearchSelect.vue: Select2 Asíncrono con Criterio de 5 Elementos]
        VueApp --> ClientPag[Composable useClientPagination: 10 registros por página]
        VueApp --> Modals[Modales Clínicos: PrescriptionDetailModal, ExamImageModal, ReportDetailModal, RiskDetailModal, QuickViewModal]
        BladeViews --> ClientLibs[Highcharts / SweetAlert2 / DataTables]
    end

    subgraph Capa de Enrutamiento y Middleware
        ReverseProxy --> RouteEngine[Laravel Route Engine: routes/web.php]
        RouteEngine --> MiddlewarePipeline[Pipeline de Seguridad: Auth, CheckPermission, PreventBackHistory, PreventBrowserCache, EnsureRadiologyEnabled, LogUserActivity]
    end

    subgraph Capa de Controladores
        MiddlewarePipeline --> CitasCtrl[CitasController: Turnos FIFO, Sala de Espera, Quick Patient]
        MiddlewarePipeline --> HclControllers[Controladores Clinicos: Histories, Appointments, Exams, Radiology, Reports, Risks, Statistics]
        MiddlewarePipeline --> MaintControllers[Controladores Maestros: Drugs, Categories, Presentations, Diagnostics, Occupations]
        MiddlewarePipeline --> SecControllers[Controladores de Seguridad: Users, Roles, Permissions, Specialties, Config]
        MiddlewarePipeline --> WebControllers[Controladores Publicos: HomePage, Auth, Enterprise, Posts]
    end

    subgraph Capa de Servicios y Logica de Negocio
        HclControllers --> TableViewService[TableViewService: Tablas Dinamicas]
        HclControllers --> RadiologyQueue[Cola radiology: AnalyzeRadiographJob -> ml-service FastAPI/ONNX 127.0.0.1:8500]
        SecControllers --> SemVerService[SemanticVersioningService: Control de Versiones]
        HclControllers --> DomPdfEngine[Barryvdh DomPDF: Generador de recetas A4 / A5 e informes]
        HclControllers --> WhatsAppApi[ApachiyService: DNI/RUC y envío de PDF por WhatsApp]
        WebControllers --> PreReg[PreRegistrationService y PublicSiteService]
        SecControllers --> PermSync[PermissionSyncService: catálogo de permisos]
        HclControllers --> ReniecApi[API Decolecta: DNI en registro rápido]
    end

    subgraph Capa de Persistencia y Base de Datos
        HclControllers --> EloquentModels[43 Modelos Eloquent: History, Cita, Appointment, Exam, Radiografia, AppVersion, etc.]
        SecControllers --> SpatieModels[Spatie Permission: Role, Permission, User]
        EloquentModels --> AuditTrait[AuditLogTrait: Trazabilidad Automatica]
        AuditTrait --> DB[(Base de Datos MySQL 8.0+ / MariaDB 10.5+)]
        DB --> StoredProcs[18 Procedimientos Almacenados: PA_*]
        DB --> SqlViews[7 Vistas SQL Optimizadas: view_active_*, vista_*]
    end
```

### 2.2 Flujos de Secuencia Clínica y Procesos Asistenciales

#### Flujo 1: Admisión, Registro Rápido y Asignación de Turnos (FIFO)
```mermaid
sequenceDiagram
    autonumber
    actor Paciente as Paciente
    actor Recepcion as Asistente / Recepción
    participant Controller as CitasController / HistoriesController
    participant Reniec as API RENIEC (Decolecta)
    participant BD as Base de Datos MySQL

    Paciente->>Recepcion: Se presenta en mostrador para consulta
    alt Paciente Nuevo con Atención Rápida
        Recepcion->>Controller: Invoca quickPatient con DNI
        Controller->>Reniec: Consulta sincrónica número de documento
        Reniec-->>Controller: Retorna nombres completos oficiales
        Controller->>BD: Inicia transacción atómica (DB::beginTransaction)
        Controller->>BD: Crea Historia con valores seguros por defecto y Tipo de Atención: Nuevo (1)
        Controller->>BD: Calcula turno máximo del día (MAX(numero_turno) + 1)
        Controller->>BD: Crea Cita con fecha actual, turno asignado y estado "Pendiente"
        Controller->>BD: Confirma transacción (DB::commit)
        Controller-->>Recepcion: Retorna éxito con # de turno asignado
    else Paciente Existente en Archivo
        Recepcion->>Controller: Busca paciente por DNI o nombres (searchPatients)
        Controller->>BD: Consulta historias clínicas activas
        BD-->>Controller: Retorna listado coincidente
        Recepcion->>Controller: Selecciona paciente y agenda cita (store)
        Controller->>BD: Reutiliza la cita activa de esa fecha o genera el turno siguiente
        Controller-->>Recepcion: Cita agendada con # de turno asignado
    end
    Recepcion->>Controller: Actualiza estado a "En Espera" (id_estado: 7)
```

#### Flujo 2: Consulta Médica, Prescripción y Receta Dual A4/A5
```mermaid
sequenceDiagram
    autonumber
    actor Medico as Médico Especialista
    participant Controller as AppointmentsController
    participant BD as Base de Datos MySQL
    participant PDF as Motor DomPDF
    actor Paciente as Paciente

    Medico->>Controller: Selecciona paciente de la cola diaria
    Controller->>BD: Actualiza estado de Cita a "Atendido" (id_estado: 6)
    Medico->>Controller: Ingresa Anamnesis, Funciones Vitales y Relato Cronológico
    Medico->>Controller: Busca y asigna diagnósticos CIE-10 (diagnosticos)
    Medico->>Controller: Selecciona fármacos del vademécum y define posología
    Controller->>BD: Ejecuta transacción: guarda controles, control_diagnostico, control_medicacion
    Medico->>Controller: Solicita impresión de receta (Formato 'a4' o 'a5')
    Controller->>BD: Obtiene datos del paciente y membrete de empresa
    Controller->>PDF: Renderiza vista Blade correspondiente (pdf-a4 o pdf-a5)
    PDF-->>Medico: Entrega documento PDF
    alt Entrega impresa
        Medico->>Paciente: Entrega receta impresa con indicaciones
    else Envío por WhatsApp (permiso whatsapp_enviar)
        Medico->>Controller: sendWhatsApp con número y formato
        Controller->>PDF: Renderiza la receta con firma y sello
        Controller->>Paciente: Envía el PDF mediante Apachiy
        Controller->>BD: Registra el envío en audit_logs
    end
```

### 2.3 Pila Tecnológica y Dependencias Principales

| Categoría | Tecnología / Paquete | Versión | Propósito en la Solución |
| :--- | :--- | :--- | :--- |
| **Lenguaje Core** | PHP | `^8.1` / `8.3.6` | Motor de ejecución del servidor con soporte de tipado estricto y constructor promotion. |
| **Framework Web** | `laravel/framework` | `^10.10` | Arquitectura MVC, inyección de dependencias, Eloquent ORM, validación y migraciones. |
| **Framework Frontend Reactivo** | `vue` | `^3.5.43` | Reactividad declarativa, Single File Components (`.vue`), Composition API y `<script setup>`. |
| **Enrutamiento SPA Cliente** | `vue-router` / `spa-engine.js` | `^4.6.4` | `vue-router` en el portal público; `spa-engine.js` en el panel, para navegar sin recargas completas. |
| **Gestión de Estado Reactivo** | `pinia` | `^4.0.3` | Tienda de estado global y modular con 31 stores reactivos para cada dominio del sistema. |
| **Empaquetador y Bundler** | `vite` | `^5.0.0` | Servidor de compilación ultrarrápido con Hot Module Replacement (HMR) y generación de assets. |
| **Plugin Vue para Vite** | `@vitejs/plugin-vue` | `^6.0.10` | Compilación y transformación de SFCs de Vue en el pipeline de Vite. |
| **Integración Laravel-Vite** | `laravel-vite-plugin`| `^1.0.0` | Directivas Blade `@vite` para enlace y resolución automática de manifiesto de chunks. |
| **Cliente HTTP Frontend** | `axios` | `^1.20.0` | Cliente asíncrono para peticiones REST a controladores con manejo de CSRF token. |
| **Microservicio IA Radiología (Opcional)** | Python / `FastAPI` / `onnxruntime` | `3.12` / `0.115.5` / `1.20.1` | Inferencia local en CPU para radiografías de tórax (`ml-service/`), Pillow y `pydicom` en `127.0.0.1:8500`. |
| **Generador PDF** | `barryvdh/laravel-dompdf` | `^3.1` | Renderizado de documentos clínicos y recetas médicas duales (A4 / A5). |
| **Gestión de Permisos** | `spatie/laravel-permission` | `^6.21` | Implementación de RBAC en rutas, vistas y controladores con interfaz dual-panel. |
| **Copias de Seguridad** | `spatie/laravel-backup` | `^8.8` | Respaldo periódico programado de la base de datos y archivos multimedia de exámenes. |
| **Notificaciones WhatsApp** | `netflie/whatsapp-cloud-api`| `^2.2` | Instalado, pero sin uso en el código: el envío se hace con Apachiy. |
| **Cliente HTTP Backend** | `guzzlehttp/guzzle` | `^7.2` | Cliente HTTP para Apachiy, Decolecta y `ml-service`. |
| **Machine Learning** | `php-ai/php-ml` | `^0.10.0` | Instalado, pero sin uso en el código. |
| **Autenticación API** | `laravel/sanctum` | `^3.3` | Emisión de tokens de autenticación para servicios móviles y API. |
| **UI Framework** | AdminLTE | `v3.2` | Plantilla administrativa basada en Bootstrap 4.6. |
| **Gráficos Estadísticos** | Highcharts JS | `v10+` | Renderizado de tableros epidemiológicos interactivos, series de tiempo y drilldown mensual. |
| **Tablas Dinámicas** | DataTables & JTable | `v1.10+` | Renderizado de listados paginados por AJAX con filtros avanzados y ordenamiento. |

### 2.4 Arquitectura Frontend Reactiva (Vue 3, Pinia y Vite)

El sistema implementa una arquitectura **SPA Híbrida** sobre vistas Blade / AdminLTE 3 impulsada por el motor [`resources/js/spa-engine.js`](../resources/js/spa-engine.js), donde los módulos reactivos desarrollados en **Vue 3** y compilados con **Vite 5** se montan dinámicamente sin perder la persistencia de la barra lateral ni la cabecera:

#### 1. Configuración Modular de Vite (`vite.config.js`)
En lugar de un bundle monolítico, el archivo `vite.config.js` expone **34 puntos de entrada**: 31 módulos (`resources/js/modules/*.js`), `app.js` y dos hojas de estilo, permitiendo la carga condicional de JavaScript exclusivamente en las vistas donde se requiere (ej. `specialties.js`, `appointments-see.js`, `exam-form.js`, `config.js`, `dashboard.js`, `quickview.js`, etc.).

#### 2. Gestión de Estado con Pinia (`resources/js/stores/`)
Se implementan **31 stores de Pinia** que desacoplan la lógica de presentación del consumo de datos:
- Manejo reactivo de loading (`loading`, `submitting`), paginación (`currentPage`, `pageSize`, `total`), términos de búsqueda, estado de imágenes (`examFormStore.js`) y control de versiones (`configStore.js`).
- Acciones asíncronas para consumo de endpoints REST con Axios y propagación automática de cambios al DOM.

#### 3. Componente Select2 Asíncrono Reutilizable (`SearchSelect.vue`)
- Componente nativo de Vue 3 que emula y supera las capacidades de Select2 clásico.
- Soporta búsqueda asíncrona parametrizable (`:search-fn`), debounce configurable, navegación por teclado (`ArrowUp`, `ArrowDown`, `Enter`), botón de limpieza inmediata y resaltado de fragmentos coincidentes.
- Admite variantes de tamaño: `size="sm"` (altura fija de 31px para cabeceras y barras de filtros) y `size="md"` (para formularios modales).
- **Control de Sobrecarga del Servidor:** Integrado en filtros como el de Especialidades con un límite estricto de 5 elementos (`:max-results="5"` en frontend y `->limit(5)` en backend).

#### 4. Composables de Negocio (`resources/js/composables/`)
- `useClientPagination.js`: Encapsula la lógica de paginación en cliente para conjuntos de datos (historiales clínicos), fijando un estándar de **10 registros por página** con controles responsivos (anterior, siguiente, salto directo a página y contador de rango).
- `useHighcharts.js`: Abstrae la inicialización reactiva y redimensionamiento de gráficos epidemiológicos.
- `useWhatsAppSend.js`: Envía el documento por WhatsApp y arma la sección de envío de la alerta de guardado. Nunca reintenta.
- `useSitePage.js`: Carga los datos y el SEO de cada vista del portal público.
- `useTipoAtencionModal.js`: Gestiona el diálogo interactivo de cambio de tipo de atención (`Nuevo`, `Control`, `Continuador`).

#### 5. Modales Clínicos y Administrativos Especializados
- `PrescriptionDetailModal.vue`: Modal reactivo para visualización detallada de diagnósticos CIE-10 y posología de medicamentos en controles y exámenes.
- `ExamImageModal.vue`: Modal dedicado para la visualización ampliable (zoom) y detalle completo de imágenes radiológicas desde `/admin/exams/edit/{id}` (con validación de existencia física y fallback controlado).
- `ReportDetailModal.vue`: Modal interactivo de detalle para informes médicos.
- `RiskDetailModal.vue`: Modal interactivo de detalle para informes de riesgo quirúrgico.
- `QuickViewModal.vue`: Expediente rápido multisección en `/admin/home` y tablas de pacientes, con botones de acción interactivos ("Receta", "Ver Examen", "Imprimir").
- `NewVersionModal.vue` y `VersionDetailModal.vue`: Modales de detección de cambios Git, generación e inspección de versiones SemVer en `/admin/config`.

---

## 3. Capa de Seguridad, Autenticación, Credenciales y Auditoría

### 3.1 Control de Acceso y Pipeline de Middleware
El archivo [`app/Http/Kernel.php`](../app/Http/Kernel.php) configura la secuencia de filtros obligatorios para cada solicitud HTTP:

```
[Cliente HTTP]
       │
       ▼
[Global Stack: TrustProxies -> PreventRequestsDuringMaintenance -> ValidatePostSize -> TrimStrings -> ConvertEmptyStringsToNull]
       │
       ▼
[Grupo 'web': EncryptCookies -> AddQueuedCookiesToResponse -> StartSession -> ShareErrorsFromSession -> VerifyCsrfToken -> SubstituteBindings]
       │
       ├─► [LogUserActivity] (Registra acceso en la tabla audit_logs)
       ├─► [PreventBrowserCacheAfterLogout] (Inyecta cabeceras No-Cache, No-Store, Must-Revalidate)
       │
       ▼
[Route Matching: Rutas protegidas bajo el prefijo /admin]
       │
       ├─► [auth] (Verifica sesión válida del usuario)
       ├─► [prevent.back] (Anula caché de historial del navegador para evitar navegar atrás post-logout)
       ├─► [role:administrador|especialista|asistente] (Verifica pertenencia al rol)
       └─► [permission:nombre_permiso] (Middleware personalizado CheckPermission)
```

#### Middleware `CheckPermission` ([`app/Http/Middleware/CheckPermission.php`](../app/Http/Middleware/CheckPermission.php))
Permite evaluar listas de permisos utilizando separadores por coma o mediante el operador lógico pleca (`|`). Si el usuario autenticado posee al menos uno de los permisos declarados, se autoriza el paso; en caso contrario, se interrumpe la ejecución arrojando una excepción HTTP `403 (No tienes permiso para realizar esta acción)`.

#### Middleware `PreventBackHistory` y `PreventBrowserCacheAfterLogout`
Inyectan las cabeceras estándar de protección de privacidad médica en respuestas con contenido `text/html`:
```http
Cache-Control: no-cache, no-store, max-age=0, must-revalidate
Pragma: no-cache
Expires: Fri, 01 Jan 1990 00:00:00 GMT
```
Esto impide que una terminal compartida en el consultorio exponga historias clínicas o datos sensibles de pacientes al presionar el botón "Atrás" del navegador tras finalizar la sesión.

### 3.2 Mecanismo Anti Fuerza Bruta y Protección de Sesión
El controlador [`app/Http/Controllers/auth/AuthController.php`](../app/Http/Controllers/auth/AuthController.php) resguarda el punto de entrada al sistema:
1. **Limitación de Tasa (Rate Limiting):** Se evalúa la llave criptográfica `throttleKey` conformada por la transliteración del correo electrónico y la dirección IP del cliente:
   ```php
   Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
   ```
   Se autoriza un máximo de **5 intentos fallidos**. Superado dicho umbral, se bloquea la autenticación de manera progresiva por tiempo (`auth.throttle`).
2. **Filtrado de Usuarios Activos:** Se valida explícitamente que el usuario no cuente con una marca de baja lógica (`whereNull('deleted_at')`).
3. **Regeneración de Identificador de Sesión:** Tras validar las credenciales con `Auth::attempt()`, se ejecuta `$request->session()->regenerate()` para prevenir ataques de fijación de sesión (*Session Fixation*).
4. **Registro de Último Inicio de Sesión:** Se actualiza o crea un registro en la tabla `user_last_login` documentando la marca de tiempo `last_login` y la IP del cliente.
5. **Cierre de Sesión Seguro (`logout`):** Invalida completamente la sesión en el servidor (`$request->session()->invalidate()`) y regenera el token CSRF (`$request->session()->regenerateToken()`).

### 3.3 Credenciales Médicas y Firma Digitalizada del Especialista
En la gestión de usuarios y en el perfil personal del facultativo (`/admin/profile`, gestionado por `UsersController@profile` y `updateProfile`), se han integrado campos especializados:
- **Colegio Médico del Perú (CMP):** Almacenado en la columna `cmp` de la tabla `users`.
- **Registro Nacional de Especialista (RNE):** Almacenado en la columna `rne` de la tabla `users`.
- **Firma Digitalizada (`firma_digital`):** Carga segura de imagen de firma y sello en `storage/app/public/signatures/`.
  - El modelo `User` expone el accesor dinámico `digital_signature_url`, que verifica la existencia física en el disco `public` antes de generar la URL absoluta.
  - `User::canSignDocuments()` exige nombre, CMP, RNE e imagen de firma existente.

| Documento | Impreso | Enviado por WhatsApp |
| :--- | :--- | :--- |
| Recetas (exámenes y controles) | Sin firma; membrete con nombre, CMP y RNE de quien registró la receta o, si no tiene CMP, de quien la imprime. Si ninguno lo tiene, en blanco | Firma y sello obligatorios |
| Informes y riesgo quirúrgico | Nombre, CMP y RNE del usuario que imprime, en blanco los que le falten; firma opcional, también suya | Firma y sello obligatorios |

En los envíos, todo usuario con `whatsapp_enviar` elige qué especialista firma, entre los que tienen nombre, CMP, RNE y firma. Se propone a quien registró el documento o, si no puede firmar, a quien lo envía; un administrador nunca firma. La auditoría guarda quién envió y quién firmó. Sin un especialista válido, el servidor responde `422 signer_required`, o `422 signature_missing` si no hay ninguno con credenciales completas, y no envía nada.

### 3.4 Trazabilidad y Auditoría Transaccional Inmutable (`AuditLogTrait`)
El sistema implementa el trait [`app/Traits/AuditLogTrait.php`](../app/Traits/AuditLogTrait.php) en los modelos clínicos, de catálogo y de seguridad (columna «Rasgos» de la sección 6). Intercepta automáticamente los eventos de Eloquent:
- `create`: módulo e identificador del registro creado.
- `update`: además guarda en `old_data` los valores previos al cambio.
- `delete`: guarda en `new_data` el estado del registro al eliminarlo.
- `access`: cada petición autenticada (`LogUserActivity`).
- `whatsapp`: cada envío, con número, archivo, firmante, resultado e identificador del mensaje.
- Todos los registros incluyen `user_id`, dirección IP y User-Agent.

---

## 4. Especificación Detallada de Módulos y Controladores

### 4.1 Módulo Operativo: Citas, Turnos y Sala de Espera (`CitasController`)
- **Controlador:** [`app/Http/Controllers/CitasController.php`](../app/Http/Controllers/CitasController.php)
- **Modelos:** `Cita`, `History`, `AppointmentStatus`, `TipoAtencion`
- **Validadores:** `QuickPatientValidate`, `RescheduleValidate`
- **Vista Principal:** Integrada en [`resources/views/home/index.blade.php`](../resources/views/home/index.blade.php) y componentes Vue en [`resources/js/components/home/`](../resources/js/components/home)

#### Funcionalidades y Acciones
1. `index(Request $request)`: Redirecciona al panel principal `home` conservando los parámetros de consulta por fecha.
2. `list(Request $request)`: Retorna la lista de citas del día para la tabla interactiva AJAX. Aplica ordenamiento secuencial FIFO (`COALESCE(numero_turno, 999999) ASC, created_at ASC`), genera badges coloreados del tipo de atención y renderiza el grupo de botones de acciones clínicas contextuales.
3. `stats(Request $request)`: Retorna los contadores estadísticos del día: total de citas, en espera (sala), atendidos, pendientes y cancelados.
4. `store(Request $request)`: Agenda una cita para un paciente existente. Si ya tiene una cita activa en esa fecha (no cancelada), la actualiza y conserva su turno; si no, asigna el siguiente turno del día.
5. `quickPatient(QuickPatientValidate $request)`: Registra a un nuevo paciente con valores demográficos seguros y genera su primera cita con turno secuencial en una única transacción atómica (`DB::beginTransaction`).
6. `reschedule(RescheduleValidate $request, int $id)`: Reagenda una cita para una nueva fecha. Valida que el paciente no tenga otra cita activa en el día de destino, asigna un nuevo número de turno secuencial y actualiza el estado a `4 (Reagendado)`.
7. `updateStatus(Request $request, int $id)`: Modifica el estado de la cita (`En Espera`, `Atendido`, `Cancelado`, etc.).
8. `updateTipoAtencion(Request $request, int $id)`: Permite cambiar el tipo de atención (`1: Nuevo`, `2: Control`, `3: Continuador`), sincronizando el valor tanto en la cita como en la historia clínica del paciente.
9. `searchPatients(Request $request)`: Servicio de autocompletado predictivo para buscar pacientes por DNI o nombres al programar citas en mostrador.
10. `destroy(int $id)`: Ejecuta la eliminación lógica (soft delete) de la cita seleccionada.
11. **Modal de Resumen Rápido (`QuickViewModal.vue`):** Componente interactivo Vue 3 integrado en la barra de acciones de citas para consultar expediente en un clic. Incluye pestañas de filiación, antecedentes, controles previos y exámenes auxiliares, con botones de acción ("Receta", "Ver Examen" e "Imprimir") de alto contraste y vinculación directa a los modales de prescripción y detalle clínico.

---

### 4.2 Módulo Clínico: Historia Clínica Electrónica (`HistoriesController`)
- **Controlador:** [`app/Http/Controllers/hcl/HistoriesController.php`](../app/Http/Controllers/hcl/HistoriesController.php)
- **Modelo:** [`app/Models/History.php`](../app/Models/History.php)
- **Validador:** [`app/Http/Requests/HistoryValidate.php`](../app/Http/Requests/HistoryValidate.php)
- **Vistas:** [`resources/views/hcl/histories/`](../resources/views/hcl/histories) y componentes Vue en [`resources/js/components/histories/`](../resources/js/components/histories)

#### Funcionalidades y Acciones
1. `index()`: Listado principal de pacientes (`HistoriesIndex.vue`), con filtro de pre-registros.
2. `list(Request $request)`: Consume la vista SQL `view_active_histories` para ofrecer paginación rápida por servidor (`jtStartIndex`, `jtPageSize`) con cálculo exacto de edad cronológica.
3. `add()` / `edit(History $history)`: Formularios de apertura y modificación de expediente, vinculando catálogos de Ubigeo, Ocupaciones CIUO, Grados de Instrucción, Grupos Sanguíneos y Tipos de Atención.
4. `store(HistoryValidate $request)`: Almacena o actualiza la historia clínica. Cada guardado, también al editar, agenda al paciente en la cola del día o actualiza la cita que ya tenga hoy. Guardar la ficha completa convierte un pre-registro web en historia.
5. Consulta y control de documentos:
   - `lookupDocument`: DNI o RUC en Apachiy, con los datos listos para el formulario de historia.
   - `searchDni`: DNI en Decolecta, usado por el registro rápido.
   - `checkDni`: indica si el documento ya tiene historia, activa o desactivada.
   - `reactivate`: reactiva una historia desactivada y devuelve sus datos.
6. `searchLocation(Request $request)`: Búsqueda dinámica de Ubigeo territorial por código, departamento, provincia o distrito.
7. `searchOccupation(Request $request)`: Búsqueda predictiva de ocupaciones CIUO.
8. `quickView(int|string $id)`: Retorna un resumen JSON para la ventana modal reactiva de consulta rápida (`QuickViewModal.vue`), incorporando datos de filiación, signos vitales recientes y últimos exámenes/controles.
9. `destroy(History $hc)`: Eliminación lógica con verificación de integridad referencial.

---

### 4.3 Módulo Clínico: Controles Médicos y Recetas Duales A4/A5 (`AppointmentsController`)
- **Controlador:** [`app/Http/Controllers/hcl/AppointmentsController.php`](../app/Http/Controllers/hcl/AppointmentsController.php)
- **Modelos:** `Appointment` (tabla `controles`), `DiagnosticAppointment`, `MedicationAppointment`, `Enterprise`
- **Validador:** [`app/Http/Requests/AppointmentValidate.php`](../app/Http/Requests/AppointmentValidate.php)
- **Servicio:** [`app/Services/TableViewService.php`](../app/Services/TableViewService.php)
- **Componentes Vue:** [`AppointmentsSee.vue`](../resources/js/components/appointments/AppointmentsSee.vue), [`PrescriptionDetailModal.vue`](../resources/js/components/shared/PrescriptionDetailModal.vue)

#### Funcionalidades y Acciones
1. `index()` / `see(History $hc)`: Panel de visualización de consultas y controles asociados a un paciente (`/admin/appointments/see/{hc}`).
   - **Paginación en Cliente (10 registros por página):** Implementada mediante el composable `useClientPagination.js`, permitiendo navegación rápida con botones anterior, siguiente, páginas directas y contador de registros.
   - **Modal Interactivo de Receta Médica (`PrescriptionDetailModal.vue`):** Permite inspeccionar en una ventana flotante el diagnóstico formal CIE-10 y la lista completa de medicamentos prescritos con posología (dosis, vía, frecuencia y duración), evitando saltos de pantalla o descargas innecesarias de PDF para revisión rápida.
2. `add(History $hc)` / `edit(Appointment $ap)`: Formularios de consulta clínica médica.
3. `store(AppointmentValidate $request)`: Transacción que persiste el control clínico, asocia diagnósticos CIE-10 (`control_diagnostico`) y prescribe medicamentos con posología (`control_medicacion`).
4. `viewDetail(Appointment $ap)`: Retorna la información clínica completa del control en formato JSON.
5. `listAppointments(History $hc)`: Invoca el procedimiento almacenado `PA_getAppointmentsByMedicalHistory`.
6. `listOfDiagnosticsByApp(Appointment $ap)`: Invoca el procedimiento `PA_getDiagnosticByAppointment`.
7. `listOfMedicationByApp(Appointment $ap)`: Invoca el procedimiento `PA_getMedicationByAppointment`.
8. `printPrescription(Appointment $ap, string $format = 'a5')`: Genera el documento PDF de la receta médica a través de DomPDF. Soporta formato `a4` (expediente clínico completo) o `a5` (recetario de mano), con el membrete de la clínica. La impresión no lleva firma.
   - `sendWhatsApp`: Envía la receta en PDF, con firma y sello, al número indicado. Exige `whatsapp_enviar` además del permiso del módulo (sección 5.2).
9. `destroy(Appointment $ap)`: Eliminación lógica del control médico.
10. `destroyDiagnosticAppointment` / `destroyMedicationAppointment`: Eliminación individual de diagnósticos o prescripciones específicas de la consulta.

---

### 4.4 Módulo Clínico: Exámenes Auxiliares, Espirometría e Imagenología (`ExamsController`)
- **Controlador:** [`app/Http/Controllers/hcl/ExamsController.php`](../app/Http/Controllers/hcl/ExamsController.php)
- **Modelos:** `Exam`, `ExamType`, `DiagnosticExam`, `MedicationExam`, `Imagen`
- **Validador:** [`app/Http/Requests/ExamValidate.php`](../app/Http/Requests/ExamValidate.php)
- **Componentes Vue:** [`ExamsSee.vue`](../resources/js/components/exams/ExamsSee.vue), [`ExamForm.vue`](../resources/js/components/exams/ExamForm.vue), [`ImagesUploader.vue`](../resources/js/components/exams/ImagesUploader.vue), [`ExamImageModal.vue`](../resources/js/components/exams/ExamImageModal.vue), [`PrescriptionDetailModal.vue`](../resources/js/components/shared/PrescriptionDetailModal.vue)

#### Funcionalidades y Acciones
1. `index()` / `see(History $hc)`: Listado cronológico de exámenes auxiliares realizados al paciente (`/admin/exams/see/{hc}`).
   - **Paginación en Cliente (10 registros por página):** Implementada con `useClientPagination.js`.
   - **Modal Interactivo de Detalle (`PrescriptionDetailModal.vue`):** Despliega diagnósticos CIE-10, medicación y acceso directo a formatos PDF A4/A5.
2. `add(History $hc)` / `edit(Exam $ex)`: Registro de funciones vitales completas, examen físico general, paneles laboratoriales, fluidos pleurales (ADA, PAP, cultivos) y función pulmonar en texto libre (`funcionpulmonar`).
   - **Tabla y Visor Modal de Imágenes Radiológicas (`/admin/exams/edit/{ex}`):** `edit.blade.php` e `ImageResource` validan la existencia física de cada archivo en el disco `public` y resuelven su URL relativa al host activo mediante `asset('storage/...')`. En `ImagesUploader.vue`, cada imagen muestra su miniatura (o indicador seguro cuando el archivo no existe en disco), fecha de examen y botón **Ver**, abriendo `ExamImageModal.vue` con vista ampliable (zoom), nombre de archivo, fecha del examen, fecha de carga y estado físico.
3. `store(ExamValidate $request)`: Guarda el examen, asocia diagnósticos CIE-10, fármacos administrados y procesa la carga múltiple de imágenes médicas (`imagenes`) almacenadas en `storage/app/public/img/pacientes/{dni}`. Tras `DB::commit()`, invoca `queueRadiologyAnalysis(Exam $exam)` en modo no bloqueante (`try/catch`) si `RADIOLOGY_AI_ENABLED=true`.
4. `viewDetail(Exam $ex)`: Retorna el detalle clínico del examen mediante JSON.
5. `viewExamImage(Imagen $image)` / `listOfImagesByExam(Exam $ex)`: Consulta metadatos (`ImageResource`), estado de existencia en disco y listado de radiografías para el visor modal.
6. `printPrescription(Exam $ex, string $format = 'a5')`: Emisión de la receta del examen en PDF (A4 / A5), sin firma.
   - `sendWhatsApp`: Envía la receta en PDF, con firma y sello, al número indicado. Exige `whatsapp_enviar` además del permiso del módulo (sección 5.2).
7. `destroy(Exam $ex)` / `destroyExamImage(Imagen $ix)`: Eliminación lógica del examen o desvinculación individual de imágenes diagnósticas.

---

### 4.5 Módulo Clínico: Informes Médicos Formales (`ReportsController`)
- **Controlador:** [`app/Http/Controllers/hcl/ReportsController.php`](../app/Http/Controllers/hcl/ReportsController.php)
- **Modelos:** `Report` (tabla `historia_informe`), `DiagnosticReport`, `History`
- **Validador:** [`app/Http/Requests/ReportValidate.php`](../app/Http/Requests/ReportValidate.php)
- **Componentes Vue:** [`ReportsSee.vue`](../resources/js/components/reports/ReportsSee.vue), [`ReportDetailModal.vue`](../resources/js/components/reports/ReportDetailModal.vue)

#### Funcionalidades y Acciones
1. `index()` / `see(History $hc)`: Historial de informes médicos emitidos al paciente (`/admin/reports/see/{hc}`).
   - **Paginación en Cliente (10 registros por página):** Gestionada reactivamente con `useClientPagination.js`.
   - **Modal de Detalle de Informe (`ReportDetailModal.vue`):** Despliega el resumen estructurado del dictamen antes de imprimir.
2. `add(History $hc)` / `edit(Report $rp)`: Formulario estructurado para emisión de dictámenes: antecedentes, historia de la enfermedad actual, examen físico, exámenes complementarios, correlación diagnóstica CIE-10, tratamiento y sugerencias.
3. `store(ReportValidate $request)`: Persistencia transaccional del informe y sus diagnósticos vinculados.
4. `listReports(History $hc)`: Invoca el procedimiento almacenado `PA_getReportsByMedicalHistory`.
5. `printReport(Request $request, Report $rp)`: Renderizado y descarga de informe clínico oficial en PDF, con firma opcional (`?signature=1`) del usuario que imprime.
   - `sendWhatsApp`: Envía el informe en PDF, con firma y sello, al número indicado. Exige `whatsapp_enviar` además del permiso del módulo (sección 5.2).
6. `destroy(Report $rp)` / `destroyDiagnosticReport`: Anulación del informe o retiro de diagnósticos específicos.

---

### 4.6 Módulo Clínico: Informes de Riesgo Quirúrgico Neumológico (`RisksController`)
- **Controlador:** [`app/Http/Controllers/hcl/RisksController.php`](../app/Http/Controllers/hcl/RisksController.php)
- **Modelos:** `Risk` (tabla `historia_riesgo`), `History`
- **Validador:** [`app/Http/Requests/RiskValidate.php`](../app/Http/Requests/RiskValidate.php)
- **Componentes Vue:** [`RisksSee.vue`](../resources/js/components/risks/RisksSee.vue), [`RiskDetailModal.vue`](../resources/js/components/risks/RiskDetailModal.vue)

#### Funcionalidades y Acciones
1. `index()` / `see(History $hc)`: Listado de evaluaciones preoperatorias registradas (`/admin/risks/see/{hc}`).
   - **Paginación en Cliente (10 registros por página):** Gestionada reactivamente con `useClientPagination.js`.
   - **Modal de Detalle de Riesgo Quirúrgico (`RiskDetailModal.vue`):** Permite inspeccionar la estratificación de riesgo, parámetros ventilatorios y recomendaciones perioperatorias.
2. `add(History $hc)` / `edit(Risk $rk)`: Formulario de valoración prequirúrgica: motivo de intervención, antecedentes cardiorrespiratorios, examen físico segmentario, pruebas de espirometría/gases arteriales, estratificación de riesgo neumológico (Bajo, Moderado, Alto) y recomendaciones anestésicas perioperatorias.
3. `store(RiskValidate $request)`: Guarda o actualiza la evaluación de riesgo.
4. `listRisks(History $hc)`: Invoca el procedimiento `PA_getRisksByMedicalHistory`.
5. `printRiskReport(Request $request, Risk $rk)`: Emisión del informe de riesgo en PDF, con firma opcional (`?signature=1`).
   - `sendWhatsApp`: Envía el informe en PDF, con firma y sello, al número indicado. Exige `whatsapp_enviar` además del permiso del módulo (sección 5.2).
6. `destroy(Risk $rk)`: Eliminación lógica del registro.

---

### 4.7 Módulo Estadístico y Analítica Epidemiológica (`StatisticsController`)
- **Controlador:** [`app/Http/Controllers/hcl/StatisticsController.php`](../app/Http/Controllers/hcl/StatisticsController.php)
- **Vistas:** [`resources/views/hcl/statistics/index.blade.php`](../resources/views/hcl/statistics/index.blade.php) y componentes Vue en [`resources/js/components/statistics/`](../resources/js/components/statistics)

#### Endpoints y Métricas Epidemiológicas
1. `index()`: Vista principal del dashboard analítico.
2. `getCountRows()`: Métricas acumuladas: total de historias clínicas, exámenes auxiliares, citas de control y nuevos pacientes admitidos.
3. `HCByMonth()` / `getAnnualData($year)`: Serie temporal de 12 meses comparando el volumen mensual de historias clínicas y atenciones.
4. **Drill-Down Interactivo por Mes y Categoría (`AnnualChart.vue`, `getMonthlyDetail`):** Al interactuar con el gráfico de barras del "Reporte de Historias Clínicas" (producción de historias, exámenes y controles), hacer clic sobre cualquier barra permite profundizar inmediatamente hacia una vista mensual detallada de dicha categoría en el mes seleccionado. El gráfico incluye un botón largo y estilizado de "Volver al Reporte Anual" para restablecer la vista panorámica sin recargar la página.
5. `getDiagnosticsByExam()`: Ranking interactivo del **Top 15 de diagnósticos más frecuentes** en la práctica neumológica del centro.
6. `getDrugsByExam()`: Ranking interactivo del **Top 15 de fármacos respiratorios más recetados**.
7. `getHistoriesBySex()`: Distribución demográfica por sexo biológico (Masculino / Femenino).
8. `getHistoriesBySmoking()`: Distribución poblacional por consumo de tabaco consumiendo la vista `vista_tabaquismo`.
9. `getHistoriesByBloodingGroup()`: Distribución por grupo sanguíneo y factor Rh mediante `vista_grupo_sanguineo`.
10. `getHistoriesByMaritalStatus()`: Distribución por estado civil mediante `vista_estado_civil`.
11. `getHistoriesByDegreeIntruction()`: Distribución por nivel de instrucción educativa.

---

### 4.8 Módulo de Mantenimiento y Catálogos Maestros

| Controlador | Modelo Principal | Endpoint Base | Responsabilidad Funcional |
| :--- | :--- | :--- | :--- |
| [`CategoriesController`](../app/Http/Controllers/maintenance/CategoriesController.php) | `Category` (`droga_categoria`) | `/admin/categories` | Gestión CRUD de familias farmacológicas (Broncodilatadores, Corticoides, etc.). |
| [`PresentationsController`](../app/Http/Controllers/maintenance/PresentationsController.php) | `Presentation` (`droga_presentacion`) | `/admin/presentations` | Gestión CRUD de formas farmacéuticas (Inhalador MDI, Polvo seco DPI, Tabletas, Jarabes). |
| [`DrugsController`](../app/Http/Controllers/maintenance/DrugsController.php) | `Drug` (`drogas`) | `/admin/drugs` | Vademécum activo de fármacos y concentraciones, consumiendo la vista SQL `view_active_drugs`. |
| [`DiagnosticsController`](../app/Http/Controllers/maintenance/DiagnosticsController.php) | `Diagnostic` (`diagnosticos`) | `/admin/diagnostics` | Catálogo de enfermedades CIE-10 con búsqueda predictiva AJAX (`advancedSearch` y `autocomplete`). |
| [`OccupationsController`](../app/Http/Controllers/maintenance/OccupationsController.php) | `Occupation` (`ocupaciones`) | `/admin/occupations` | Catálogo de ocupaciones CIUO para vigilancia de riesgos respiratorios en el trabajo. |

---

### 4.9 Módulo de Seguridad y Administración de Usuarios y Roles

#### [`UsersController`](../app/Http/Controllers/security/UsersController.php)
- Gestión integral de usuarios con validación `UserValidate`.
- Visualización consolidada mediante la vista SQL `view_user_roles_last_login`.
- Asignación y revocación de roles Spatie Permission y permisos directos por usuario (`storePermission`).
- Reseteo administrativo de contraseñas mediante `storePassword` con `ResetPasswordValidate`.
- Submódulo **Mi Perfil (`profile.edit` / `profile.update`)**: Actualización de avatar, biografía, número de colegiatura médica (`cmp`), registro de especialista (`rne`) y carga de la firma digitalizada (`firma_digital`) utilizada en recetas e informes.

#### [`RolesController`](../app/Http/Controllers/security/RolesController.php)
- Gestión CRUD de roles (`Role::updateOrCreate`).
- Panel dual modal para inspeccionar permisos disponibles y permisos asignados (`getPermissions`).
- Sincronización masiva de permisos mediante `syncPermissions(Request $request, int $id)`.
- Consulta de usuarios asignados al rol seleccionado (`getUsers`).

#### [`PermissionController`](../app/Http/Controllers/security/PermissionController.php)
- Mantenimiento del catálogo de permisos granulares Spatie (`permiso_acceder`, `rol_acceder`, `control_crear`, etc.).
- **`sync()` — botón «Sincronizar permisos»:** compara la base con el catálogo de [`PermissionSyncService`](../app/Services/PermissionSyncService.php) (113 permisos), crea los que faltan, los otorga al rol `administrador` y completa descripciones vacías. No borra permisos ni cambia asignaciones. Exige `permiso_crear`.
- **`whatsapp_enviar`:** se activa o retira por rol (`/admin/roles`) o por usuario (`/admin/users/role/{id}`). Lo heredado de un rol solo se retira en el rol.
- Al usar un permiso nuevo en el código hay que añadirlo al catálogo; `PermissionSyncTest` lo comprueba.

#### [`SpecialtiesController`](../app/Http/Controllers/security/SpecialtiesController.php)
- **Mantenimiento y Filtrado Inteligente de Especialidades:**
  - `options()`: Retorna el catálogo de ocupaciones asociadas para los modales de especialidad.
  - `search(Request $request)`: Endpoint especializado para el componente Select2 (`SearchSelect.vue`). Realiza búsqueda parcial por descripción y **aplica una restricción estricta de 5 elementos (`->limit(5)`)** para garantizar tiempos de respuesta ultrarrápidos y evitar sobrecarga en el servidor de base de datos.
  - `list(Request $request)`: Soporta filtrado por `specialty_id` para acotar la tabla al registro seleccionado desde la cabecera.
  - **Filtro de Cabecera Estandarizado (`SpecialtiesFilters.vue`):** Implementa `SearchSelect.vue` con tamaño compacto (`size="sm"` de 31px de altura) integrado armónicamente con el grupo de búsqueda general.

---

### 4.10 Módulo de Gestión Empresarial y Contenidos CMS

#### [`EnterpriseController`](../app/Http/Controllers/business/EnterpriseController.php)
- Administra los datos fiscales e institucionales de la empresa **Medytarq SAC**: Razón Social, RUC (20605677593), Dirección física, teléfonos, correos, coordenadas e iframe de Google Maps.
- Gestión modular de cuatro recursos gráficos independientes:
  1. `foto-representante`: Fotografía del director médico / representante legal.
  2. `logo`: Logotipo institucional principal (login y cabeceras web).
  3. `mini-logo`: Isotipo optimizado para la barra lateral contraída de AdminLTE.
  4. `logo-receta`: Logotipo previsto para recetas; las plantillas PDF actuales no lo incluyen.
- **WhatsApp:** `updateWhatsApp` guarda el número vinculado en Apachiy y `testWhatsApp` envía un mensaje de prueba. Exigen `empresa_actualizar`.

#### [`PostsController`](../app/Http/Controllers/business/PostsController.php)
- Administrador de contenidos (CMS) para artículos educativos de salud respiratoria.
- Soporte para etiquetas temáticas, imágenes de cabecera, tipos de publicación y autor médico.

---

### 4.11 Portal Web Público y Pre-registro
- **Controlador:** [`HomePageController`](../app/Http/Controllers/web/HomePageController.php)
- **Servicios:** [`PublicSiteService`](../app/Services/PublicSiteService.php) (contenido y SEO) y [`PreRegistrationService`](../app/Services/PreRegistrationService.php)
- **Frontend:** [`resources/js/modules/site.js`](../resources/js/modules/site.js) y [`resources/js/components/site/`](../resources/js/components/site)
- **Configuración:** [`config/site.php`](../config/site.php) (horario, redes y días máximos de reserva)

1. **Vistas:** inicio, artículos, artículo, nosotros y contacto. Cada URL responde HTML y, con el prefijo `/sitio/datos`, el mismo contenido en JSON para navegar sin recargar. `sitemap()` genera `/sitemap.xml`.
2. **`preRegister(PreRegistrationValidate $request)`** (`POST /reservar-cita`, 6 solicitudes por minuto):
   - Exige consentimiento, rechaza domingos y admite fechas hasta 90 días.
   - Guarda la solicitud en `reservations`. Si el documento es nuevo, crea la historia con `pre_registro = true`; una historia existente nunca se modifica desde la web.
   - Devuelve un enlace `wa.me` con la solicitud escrita. La respuesta es igual exista o no el paciente, para no revelar quién se atiende.
   - No reserva turno: recepción confirma y agenda la cita.

---

### 4.12 Módulo Clínico: Radiología con IA de Apoyo al Diagnóstico (`RadiologyController` y `ml-service/`)
- **Controlador Laravel:** [`app/Http/Controllers/hcl/RadiologyController.php`](../app/Http/Controllers/hcl/RadiologyController.php)
- **Configuración y Cola:** [`config/radiology.php`](../config/radiology.php), [`config/queue.php`](../config/queue.php) (conexión dedicada `radiology`), [`config/filesystems.php`](../config/filesystems.php) (disco privado `radiology`)
- **Middleware:** [`app/Http/Middleware/EnsureRadiologyEnabled.php`](../app/Http/Middleware/EnsureRadiologyEnabled.php)
- **Job y Servicios:** [`app/Jobs/AnalyzeRadiographJob.php`](../app/Jobs/AnalyzeRadiographJob.php), [`ExamRadiographRegistrar.php`](../app/Services/Radiology/ExamRadiographRegistrar.php), [`GuzzleRadiologyAiClient.php`](../app/Services/Radiology/GuzzleRadiologyAiClient.php), [`MockRadiologyAiClient.php`](../app/Services/Radiology/MockRadiologyAiClient.php)
- **Modelos:** `Radiografia`, `RadiografiaAnalisis`, `RadiografiaRevision`, `RadiografiaModelo`, `RadiografiaLoteIngesta`, `RadiografiaDatasetItem`
- **Microservicio Python:** [`ml-service/`](../ml-service) (`FastAPI`, `onnxruntime` CPU, `Pillow`, `pydicom`)

#### Principios de Diseño y Seguridad Clínica
1. **Apoyo al Diagnóstico (No Diagnóstico Autónomo):** El servicio de IA produce probabilidades multi-etiqueta (`consolidacion`, `nodulo_masa`, `cavitacion`, `derrame_pleural`, `neumotorax`, `cardiomegalia`, `normal`) junto con un score de calidad; el médico especialista siempre realiza la revisión y validación final (`aprobada`, `rechazada` o `corregida`).
2. **Feature Flag (`RADIOLOGY_AI_ENABLED`):** Cuando es `false`, todas las rutas `/admin/radiology/*` responden `404` vía `EnsureRadiologyEnabled` y `ExamsController@store` omite el módulo sin impacto alguno.
3. **Desacoplamiento y Tolerancia a Fallos:** El registro del examen nunca depende del servicio de IA. `ExamRadiographRegistrar` registra las imágenes elegibles post-commit y despacha `AnalyzeRadiographJob` (`afterCommit = true`, `tries = 3`, backoff `[30, 120, 300]`, timeout `120s`) en la cola `radiology`.
4. **Privacidad de Datos Clínicos (Zero External PHI):** El microservicio `ml-service/` escucha únicamente en `127.0.0.1:8500`, exige la cabecera `X-Service-Secret`, no persiste archivos de pacientes ni escribe PHI en logs, verifica la integridad de los pesos `.onnx` mediante SHA-256 (`models/registry.json`) e incluye `Dockerfile` y unidad systemd (`neumo-radiology.service`). Las imágenes y mapas de calor se transmiten desde Laravel mediante streaming autenticado con cabeceras `Cache-Control: private, no-store, no-cache, must-revalidate` y `X-Content-Type-Options: nosniff`.
5. **Modelo de desarrollo:** `models/registry.json` trae activo `mock_v0_1`, un marcador que devuelve 0,5 en todas las etiquetas. **No debe usarse clínicamente**; hace falta un modelo validado antes de activar el módulo.
6. **Control de Acceso Granular (RBAC):** Seeder [`RadiologyPermissionsSeeder`](../database/seeders/RadiologyPermissionsSeeder.php) con 5 permisos: `radiografias`, `radiografia_ver`, `radiografia_analizar`, `radiografia_validar` y `radiografia_ingesta` (el rol `asistente` queda restringido a `radiografias` y `radiografia_ver`).

---

### 4.13 Módulo de Configuración y Versionado Semántico (`ConfigController`)
- **Controlador:** [`app/Http/Controllers/security/ConfigController.php`](../app/Http/Controllers/security/ConfigController.php)
- **Modelo y Servicio:** [`app/Models/AppVersion.php`](../app/Models/AppVersion.php), [`app/Services/SemanticVersioningService.php`](../app/Services/SemanticVersioningService.php)
- **Validador:** [`app/Http/Requests/StoreVersionValidate.php`](../app/Http/Requests/StoreVersionValidate.php)
- **Componentes Vue:** [`ConfigIndex.vue`](../resources/js/components/config/ConfigIndex.vue), [`VersionTable.vue`](../resources/js/components/config/VersionTable.vue), [`NewVersionModal.vue`](../resources/js/components/config/NewVersionModal.vue), [`VersionDetailModal.vue`](../resources/js/components/config/VersionDetailModal.vue)

#### Funcionalidades y Acciones
1. `index()`: Panel SPA de administración de versiones en `/admin/config`, hidratado con permisos, versión actual (`AppVersion::latestVersion()`) y último release registrado.
2. `list(Request $request)`: Listado paginado y filtrable por tipo (`MAJOR`, `MINOR`, `PATCH`) o término de búsqueda.
3. `detect()`: Analiza automáticamente commits y cambios recientes en el repositorio Git para sugerir el siguiente incremento SemVer y generar el resumen de cambios.
4. `generate(StoreVersionValidate $request)` / `show($id)` / `destroy($id)`: Registra, inspecciona o elimina versiones en la tabla `app_versions` vinculadas al usuario creador y commit hash, reflejando la versión activa en el pie de página (`footer.blade.php`).

---

## 5. Servicios Especializados, Helpers y Validadores

### 5.1 Consulta de DNI y RUC (Apachiy y Decolecta)
- **Apachiy** ([`ApachiyService::lookup`](../app/Services/ApachiyService.php)): DNI (8 dígitos) y RUC (11) desde el formulario de historia. Devuelve nombres, teléfono, correo, dirección y ubigeo, cuando existen. Usa `APACHIY_TOKEN`.
- **Decolecta** (`HistoriesController@searchDni`): DNI en el registro rápido de citas. Usa `DECOLECTA_TOKEN`.
- Si el servicio falla, el usuario puede escribir los datos a mano.

### 5.2 Envío de Documentos por WhatsApp (Apachiy)
Implementado en el trait [`SendsWhatsAppDocuments`](../app/Traits/SendsWhatsAppDocuments.php) y en `ApachiyService`.

1. **Requisitos:** número de la empresa guardado y vinculado en Apachiy, token con permiso de envío (`APACHIY_WHATSAPP_TOKEN` o, en su defecto, `APACHIY_TOKEN`), permiso `whatsapp_enviar` y un especialista con credenciales completas.
2. **Destino:** el teléfono del paciente, editable. Un celular peruano de 9 dígitos recibe el prefijo 51; los de otros países se escriben con `+`.
3. **Firma:** según la sección 3.3; la interfaz muestra quién firmará antes de enviar.
4. **Sin reintentos:** ante un corte la respuesta es `502 unconfirmed`, porque el mensaje pudo haberse entregado; hay que revisar el chat antes de reenviar.
5. **Límite:** 8 MB por documento.
6. **Auditoría:** los envíos confirmados y los no confirmados quedan en `audit_logs` con la acción `whatsapp`.

### 5.3 Servicio de Resumen Automatizado con IA (DeepSeek / Kimi AI)
[`SummaryService`](../app/Services/SummaryService.php) consulta DeepSeek y, si falla, Kimi AI (15 segundos de espera cada uno); si ambos fallan devuelve `null`. **Ningún módulo lo utiliza en la versión 3.4.0.**

### 5.4 Motor de Renderizado de Recetas PDF (Formatos A4 y A5)
Implementado en `AppointmentsController` y `ExamsController` (`prescriptionPdf`):
- Utiliza la fachada `Barryvdh\DomPDF\Facade\Pdf`.
- Ofrece dos plantillas de renderizado:
  - `hcl.appointments.pdf-a4`: Formato A4 tradicional con márgenes amplios (10mm superior/inferior, 15mm laterales) para historias clínicas completas.
  - `hcl.appointments.pdf-a5`: Formato de recetario de bolsillo A5 con márgenes optimizados de 0.5mm, ideal para entrega inmediata de indicaciones farmacológicas en mostrador.
- La firma y el sello (`hcl.partials.signature-stamp`) se añaden solo al enviar por WhatsApp.
- Configuración de aislamiento y seguridad:
  - `isHtml5ParserEnabled`: `true`
  - `isRemoteEnabled`: `false` (Previene ataques de Server-Side Request Forgery - SSRF vía inclusión de recursos remotos en plantillas).
  - `chroot`: Restringido al directorio raíz del proyecto mediante `realpath(base_path())`.

### 5.5 Catálogo Exhaustivo de Form Requests (30 Validadores)

| Form Request | Ubicación | Reglas y Campos Clave Validados |
| :--- | :--- | :--- |
| `AppointmentValidate` | `app/Http/Requests/AppointmentValidate.php` | Valida campos clínicos del control: síntomas, diagnósticos CIE-10 y medicamentos prescritos. |
| `CategoryValidate` | `app/Http/Requests/CategoryValidate.php` | Valida descripción única de categoría farmacológica. |
| `DiagnosticValidate` | `app/Http/Requests/DiagnosticValidate.php` | Valida descripción y formato del diagnóstico CIE-10. |
| `DocumentLookupValidate` | `app/Http/Requests/DocumentLookupValidate.php` | Valida el DNI o RUC que se consulta en Apachiy. |
| `DrugValidate` | `app/Http/Requests/DrugValidate.php` | Valida descripción del fármaco, categoría y presentación asociada. |
| `EnterpriseValidate` | `app/Http/Requests/EnterpriseValidate.php` | Valida razón social, RUC (11 dígitos), correo, teléfono y archivos gráficos. |
| `ExamValidate` | `app/Http/Requests/ExamValidate.php` | Valida tipo de examen, signos vitales, parámetros espirométricos y archivos de imagen. |
| `HistoryDniValidate` | `app/Http/Requests/HistoryDniValidate.php` | Valida el documento al comprobar si ya tiene historia. |
| `HistoryValidate` | `app/Http/Requests/HistoryValidate.php` | Valida DNI (8 dígitos), nombres, fecha de nacimiento, sexo, ubigeo y antecedentes. |
| `LoginValidate` | `app/Http/Requests/LoginValidate.php` | Valida formato de correo y presencia de contraseña. |
| `ModuleValidate` | `app/Http/Requests/ModuleValidate.php` | Valida nombre e icono del módulo. |
| `OccupationValidate` | `app/Http/Requests/OccupationValidate.php` | Valida código y descripción de ocupación CIUO. |
| `PermissionValidate` | `app/Http/Requests/PermissionValidate.php` | Valida nombre único de permiso Spatie y guard_name. |
| `PostValidate` | `app/Http/Requests/PostValidate.php` | Valida título, contenido, tipo de post, imagen destacada y etiquetas. |
| `PresentationValidate` | `app/Http/Requests/PresentationValidate.php` | Valida denominación de presentación farmacéutica. |
| `ProfileUpdateValidate` | `app/Http/Requests/ProfileUpdateValidate.php` | Valida nombre, biografía, CMP, RNE, archivo de avatar y archivo de firma digital. |
| `QuickPatientValidate` | `app/Http/Requests/QuickPatientValidate.php` | Valida DNI, nombres, fecha de nacimiento, sexo, teléfono, fecha y hora de cita para registro express. |
| `RadiografiaValidarValidate` | `app/Http/Requests/RadiografiaValidarValidate.php` | Valida acción del especialista (`aprobada`/`rechazada`/`corregida`), comentario, diagnóstico CIE-10 y marcado para dataset. |
| `RadiologyIndexValidate` | `app/Http/Requests/RadiologyIndexValidate.php` | Valida filtros de búsqueda y parámetros de paginación en el panel de radiología. |
| `ReportValidate` | `app/Http/Requests/ReportValidate.php` | Valida anamnesis, examen físico, conclusiones y diagnósticos de informes clínicos. |
| `RescheduleValidate` | `app/Http/Requests/RescheduleValidate.php` | Valida fecha de destino futura o actual y formato de hora para reagendamiento de citas. |
| `PreRegistrationValidate` | `app/Http/Requests/PreRegistrationValidate.php` | Valida la solicitud de cita web: documento, nombres, celular, fecha, consentimiento y campo trampa contra bots. |
| `ResetPasswordValidate`| `app/Http/Requests/ResetPasswordValidate.php` | Valida longitud mínima (6 caracteres) y confirmación de nueva contraseña. |
| `RiskValidate` | `app/Http/Requests/RiskValidate.php` | Valida motivo quirúrgico, examen físico, riesgo neumológico y sugerencias perioperatorias. |
| `RoleValidate` | `app/Http/Requests/RoleValidate.php` | Valida nombre único de rol institucional en Spatie Permission. |
| `SpecialtyValidate` | `app/Http/Requests/SpecialtyValidate.php` | Valida denominación de la especialidad médica. |
| `StoreVersionValidate` | `app/Http/Requests/StoreVersionValidate.php` | Valida versión SemVer, tipo (`MAJOR`/`MINOR`/`PATCH`), resumen y notas de lanzamiento. |
| `SubmoduleValidate` | `app/Http/Requests/SubmoduleValidate.php` | Valida nombre, ruta y módulo padre de submódulos. |
| `WhatsAppNumberValidate` | `app/Http/Requests/WhatsAppNumberValidate.php` | Valida el número de WhatsApp y el formato (`a4`/`a5`). |
| `UserValidate` | `app/Http/Requests/UserValidate.php` | Valida nombre de usuario, correo único, contraseña, rol y especialidad. |

### 5.6 Catálogo de Recursos API (Eloquent Resources)
- `CategoryResource`: Transformación estructurada de categorías farmacológicas.
- `DiagnosticResource`: Formateo de diagnósticos CIE-10 para respuestas AJAX.
- `DrugResource`: Presentación de vademécum activo.
- `ImageResource`: Metadatos, bandera de existencia física (`exists`), nombre de archivo (`file_name`) y URL relativa al host activo (`asset('storage/...')`) para el visor modal.
- `OccupationResource`: Formateo de oficios CIUO.
- `PresentationResource`: Presentación de formatos de medicamentos.
- `RadiografiaResource`: Datos de radiografía, URL de streaming privado autenticada, estado IA y análisis cargado.
- `RadiografiaAnalisisResource`: Hallazgos multi-etiqueta, calidad de imagen, modelo usado, validador y revisiones.
- `RadiografiaRevisionResource`: Historial de revisiones del especialista sobre análisis de IA.
- `RadiologyPatientResource`: Resumen por paciente con conteos agregados (`withCount`) de radiografías pendientes, completadas, fallidas, omitidas y por revisar.

---

## 6. Diccionario de Datos y Modelos Eloquent (43 Entidades)

El sistema opera con **43 modelos Eloquent activos** en [`app/Models/`](../app/Models):

| # | Modelo | Tabla | Clave Primaria | Rasgos (Traits) | Relaciones Principales | Descripción Funcional |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `Appointment` | `controles` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(History)`, `hasMany(DiagnosticAppointment)`, `hasMany(MedicationAppointment)` | Consultas y controles médicos clínicos, anamnesis y prescripción. |
| 2 | `AppointmentStatus` | `estado_cita` | `id` | — | — | Catálogo de estados de citas (`Pendiente`, `Atendido`, `Cancelado`, `En Espera`, `Reagendado`). |
| 3 | `AuditLog` | `audit_logs` | `id` | — | `belongsTo(User)` | Bitácora de accesos, cambios y envíos por WhatsApp. |
| 4 | `BloodGroups` | `grupo_sanguineo` | `id` | — | `hasMany(History)` | Grupos sanguíneos y factores Rh (A+, O+, B-, etc.). |
| 5 | `Category` | `droga_categoria` | `id` | SoftDeletes, AuditLogTrait | `hasMany(Drug)` | Familias y categorías farmacológicas de medicamentos. |
| 6 | `Cita` | `citas` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(History)`, `belongsTo(AppointmentStatus)`, `belongsTo(TipoAtencion)` | Turnos del día, cola de atención FIFO, fecha, hora, estado y tipo de atención. |
| 7 | `DegreesInstruction` | `grado_instruccion` | `id` | — | `hasMany(History)` | Nivel educativo alcanzado por el paciente. |
| 8 | `Diagnostic` | `diagnosticos` | `id` | SoftDeletes, AuditLogTrait | `hasMany(DiagnosticAppointment)`, `hasMany(DiagnosticExam)`, `hasMany(DiagnosticReport)` | Catálogo de patologías según la codificación internacional CIE-10. |
| 9 | `DiagnosticAppointment` | `control_diagnostico` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Appointment)`, `belongsTo(Diagnostic)`, `belongsTo(History)` | Diagnósticos CIE-10 asignados en una consulta médica de control. |
| 10 | `DiagnosticExam` | `examen_diagnostico` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Exam)`, `belongsTo(Diagnostic)`, `belongsTo(History)` | Diagnóstico específico identificado durante un examen auxiliar. |
| 11 | `DiagnosticReport` | `informe_diagnostico` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Diagnostic)`, `belongsTo(History)`, `belongsTo(Report)` | Diagnósticos vinculados a un informe médico formal. |
| 12 | `DocumentType` | `tipo_documento` | `id` | — | `hasMany(History)` | Documentos de identidad oficiales (DNI, Carné de Extranjería, Pasaporte). |
| 13 | `Drug` | `drogas` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Category)`, `belongsTo(Presentation)`, `hasMany(DiagnosticAppointment)`, `hasMany(DiagnosticExam)` | Vademécum de fármacos disponibles para prescripción médica. |
| 14 | `Enterprise` | `empresa` | `id` | AuditLogTrait | — | Datos fiscales e institucionales de Medytarq SAC y 4 activos multimedia. |
| 15 | `Exam` | `examenes` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(History)`, `belongsTo(Exam)`, `belongsTo(ExamType)`, `hasMany(DiagnosticExam)`, `hasMany(MedicationExam)`, `hasMany(Imagen)` | Pruebas diagnósticas, espirometrías, signos vitales y fluidos pleurales. |
| 16 | `ExamType` | `tipo_examen` | `id` | — | `hasMany(Exam)` | Clasificación de exámenes auxiliares (Espirometría, TAC, Radiografía, etc.). |
| 17 | `History` | `historias` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(DocumentType)`, `hasMany(Appointment)`, `hasMany(Cita)`, `hasMany(Reservation)`, `hasMany(Exam)`, `hasMany(Report)`, `hasMany(Risk)`, `hasOne(History)`, `hasMany(DiagnosticAppointment)`, `hasMany(DiagnosticExam)`, `hasMany(MedicationExam)`, `hasMany(MedicationAppointment)`, `hasMany(Imagen)`, `belongsTo(UbigeoDistrict)`, `belongsTo(Occupation)`, `belongsTo(Sex)`, `belongsTo(MaritalStatus)`, `belongsTo(DegreesInstruction)`, `belongsTo(BloodGroups)`, `belongsTo(Smoking)`, `belongsTo(TipoAtencion)` | Expediente clínico neumológico central, factores de riesgo, IPA y filiación. |
| 18 | `Imagen` | `imagenes` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Exam)`, `hasMany(History)` | Archivos gráficos de exámenes (radiografías, curvas espirométricas, TAC). |
| 19 | `MaritalStatus` | `estado_civil` | `id` | — | `hasMany(History)` | Estado civil del paciente. |
| 20 | `MedicationAppointment` | `control_medicacion` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(History)`, `belongsTo(Appointment)`, `belongsTo(Drug)` | Medicamentos y posología prescritos en una consulta médica de control. |
| 21 | `MedicationExam` | `examen_medicacion` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(History)`, `belongsTo(Exam)`, `belongsTo(Drug)` | Fármacos administrados durante o después de un examen auxiliar. |
| 22 | `Occupation` | `ocupaciones` | `id` | SoftDeletes, AuditLogTrait | `hasMany(History)` | Oficios y profesiones según la clasificación CIUO. |
| 23 | `Post` | `post` | `id` | SoftDeletes | `belongsTo(User)`, `belongsTo(PostType)` | Artículos médicos y de salud pública publicados en el blog. |
| 24 | `PostType` | `post_type` | `id` | — | `hasMany(Post)` | Categorías temáticas de publicaciones informativas. |
| 25 | `Presentation` | `droga_presentacion` | `id` | SoftDeletes, AuditLogTrait | `hasMany(Drug)` | Formas farmacéuticas (Inhalador MDI, Polvo seco DPI, Tabletas, Jarabes). |
| 26 | `Profile` | `perfiles` (sin tabla) | `id` | SoftDeletes, AuditLogTrait | `hasMany(User)` | Perfiles complementarios de usuario en el sistema. |
| 27 | `Report` | `historia_informe` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(History)`, `hasMany(DiagnosticReport)` | Informes médicos oficiales de neumología. |
| 28 | `Reservation` | `reservations` | `id` | — | `belongsTo(History)` | Solicitudes de cita del portal público, vinculadas a la historia (`id_historia`). |
| 29 | `Risk` | `historia_riesgo` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(History)` | Evaluaciones de riesgo quirúrgico pulmonar y cardiovascular. |
| 30 | `Sex` | `sexo` | `id` | — | `hasMany(History)` | Sexo biológico del paciente (`Masculino`, `Femenino`). |
| 31 | `Smoking` | `tabaquismo` | `id` | — | `hasMany(History)` | Categorías de consumo de tabaco (`No fumador`, `Exfumador`, `Fumador`). |
| 32 | `Specialty` | `especialidades` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Occupation)`, `hasMany(User)` | Especialidades médicas de los profesionales (`Neumología`, etc.). |
| 33 | `TipoAtencion` | `tipos_atencion` | `id` | — | `hasMany(Cita)`, `hasMany(History)` | Catálogo de tipos de atención (`1: Nuevo`, `2: Control`, `3: Continuador`). |
| 34 | `UbigeoDistrict` | `ubigeo_districto` (sin tabla) | `id` | — | — | Distritos de la división político-administrativa del Perú (6 dígitos). |
| 35 | `User` | `users` | `id` | HasApiTokens, HasRoles, SoftDeletes, AuditLogTrait | `hasOne(Profile)`, `hasOne(UserLastLogin)`, `hasOne(Specialty)` | Cuentas de acceso, credenciales CMP/RNE y firma digitalizada. |
| 36 | `UserLastLogin` | `user_last_login` | `id` | AuditLogTrait | `belongsTo(User)` | Registro de auditoría con la última fecha de login e IP por usuario. |
| 37 | `AppVersion` | `app_versions` | `id` | — | `belongsTo(User)` | Control de versiones SemVer (`MAJOR`, `MINOR`, `PATCH`) con métricas de cambios y commit hash. |
| 38 | `Radiografia` | `radiografias` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Exam)`, `belongsTo(Imagen)`, `belongsTo(History)`, `belongsTo(RadiografiaLoteIngesta)`, `hasOne(RadiografiaAnalisis)`, `hasMany(RadiografiaDatasetItem)` | Registro de estudio radiológico vinculado al examen, disco, hash SHA-256 y estado IA. |
| 39 | `RadiografiaAnalisis` | `radiografia_analisis` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Radiografia)`, `belongsTo(RadiografiaModelo)`, `belongsTo(User)`, `hasMany(RadiografiaRevision)`, `hasMany(RadiografiaDatasetItem)` | Hallazgos multi-etiqueta, score de calidad, confianza y estado de validación médica. |
| 40 | `RadiografiaRevision` | `radiografia_revisiones` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(RadiografiaAnalisis)`, `belongsTo(User)`, `belongsTo(Diagnostic)` | Bitácora de validaciones, correcciones o reenvíos hechos por el especialista. |
| 41 | `RadiografiaModelo` | `radiografia_modelos` | `id` | AuditLogTrait | `hasMany(RadiografiaAnalisis)` | Catálogo de versiones de modelos ONNX y su arquitectura/estado activo. |
| 42 | `RadiografiaLoteIngesta` | `radiografia_lotes_ingesta` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(User)`, `hasMany(Radiografia)` | Lotes de ingesta radiológica para carga y trazabilidad estructurada. |
| 43 | `RadiografiaDatasetItem` | `radiografia_dataset_items` | `id` | SoftDeletes, AuditLogTrait | `belongsTo(Radiografia)`, `belongsTo(RadiografiaAnalisis)` | Casos etiquetados por especialistas para curación de dataset de reentrenamiento. |

---

## 7. Catálogo de Procedimientos Almacenados y Vistas SQL

Para optimizar el rendimiento y evitar sobrecarga de consultas en tablas de gran volumen, la base de datos incorpora **18 Procedimientos Almacenados** y **7 Vistas SQL** nativas.

### 7.1 Procedimientos Almacenados (18 PA_*)

| Procedimiento Almacenado | Parámetros de Entrada | Conjunto de Datos Retornado | Uso en el Sistema |
| :--- | :--- | :--- | :--- |
| `PA_getAppointmentsByHC` | `IN p_dni VARCHAR(20)` | Citas médicas vinculadas al DNI, fechas, estados e identificadores. | Consultas rápidas por DNI en mostrador. |
| `PA_getAppointmentsByMedicalHistory` | `IN p_id_historia INT` | Listado histórico de citas ordenadas por fecha de atención. | `AppointmentsController@listAppointments` |
| `PA_getDiagnosticByAppointment` | `IN p_id_control INT` | Diagnósticos CIE-10 (código y descripción) asignados a una cita. | Vista de detalle de receta y controles. |
| `PA_getDiagnosticByExam` | `IN p_id_examen INT` | Diagnósticos asociados a un examen auxiliar o espirometría. | `ExamsController@viewDetail` |
| `PA_getDiagnosticByReport` | `IN p_id_informe INT` | Diagnósticos vinculados a un informe médico formal. | `ReportsController@viewReportDetail` |
| `PA_getExamsByDNI` | `IN p_dni VARCHAR(20)` | Exámenes realizados a un paciente buscando por su DNI. | Búsqueda pericial en recepción. |
| `PA_getExamsbyMedicalHistory` | `IN p_id_historia INT` | Relación cronológica de exámenes auxiliares del paciente. | `ExamsController@listExams` |
| `PA_getImgByExam` | `IN p_id_examen INT` | Rutas de archivos y metadatos de imágenes vinculadas a un examen. | Visor de imágenes radiológicas. |
| `PA_getMedicalHistoryByAppointment` | `IN p_id_control INT` | Datos del paciente (nombres, edad, DNI) a partir de la cita. | Membrete de impresión de receta médica. |
| `PA_getMedicalHistoryByExam` | `IN p_id_examen INT` | Datos del paciente a partir del identificador de examen. | Impresión de resultados de examen. |
| `PA_getMedicalHistoryByReport` | `IN p_id_informe INT` | Datos del paciente a partir del identificador de informe médico. | Impresión de informe clínico en PDF. |
| `PA_getMedicalHistoryByRisk` | `IN p_id_riesgo INT` | Datos del paciente a partir del identificador de riesgo quirúrgico. | Impresión de informe de riesgo en PDF. |
| `PA_getMedicationByAppointment` | `IN p_id_control INT` | Fármacos, presentaciones, dosis y posología de la cita médica. | Detalle de prescripción en receta médica. |
| `PA_getMedicationByExam` | `IN p_id_examen INT` | Medicación administrada durante o después de la prueba diagnóstica.| Detalle de examen auxiliar. |
| `PA_getReportsByDNI` | `IN p_dni VARCHAR(20)` | Informes clínicos emitidos a un paciente buscando por su DNI. | Búsqueda rápida de informes emitidos. |
| `PA_getReportsByMedicalHistory` | `IN p_id_historia INT` | Historial de informes médicos ordenados descendentemente. | `ReportsController@listReports` |
| `PA_getRisksByDNI` | `IN p_dni VARCHAR(20)` | Evaluaciones de riesgo quirúrgico vinculadas a un DNI. | Auditoría médica preoperatoria. |
| `PA_getRisksByMedicalHistory` | `IN p_id_historia INT` | Evaluaciones de riesgo vinculadas a la historia clínica. | `RisksController@listRisks` |

### 7.2 Vistas de Base de Datos Optimizadas (7 Vistas)
Definidas en la migración `2026_09_03_090013_create_report_views.php`:
1. `view_active_drugs`: Realiza un `JOIN` entre `drogas`, `droga_categoria` y `droga_presentacion` filtrando registros activos (`deleted_at IS NULL`). Alimenta los listados de vademécum en `DrugsController`.
2. `view_active_histories`: Proyecta los pacientes activos con su fecha de admisión, DNI, nombres en mayúsculas, cálculo matemático exacto de edad actual en base a la fecha de nacimiento y descripción de sexo y marca de pre-registro. Alimenta el grid de `HistoriesController`.
3. `view_active_users`: Consolida los usuarios activos con su último inicio de sesión obtenido mediante subconsulta sobre `user_last_login`.
4. `view_user_roles_last_login`: Une la tabla de usuarios con `model_has_roles`, la tabla `roles` y la subconsulta de último login. Alimenta el listado de usuarios de `UsersController@list`.
5. `vista_estado_civil`: Conteo agrupado y descendente de pacientes clasificados por su estado civil para el dashboard analítico.
6. `vista_grupo_sanguineo`: Conteo agrupado y descendente de pacientes clasificados por su grupo sanguíneo y factor Rh.
7. `vista_tabaquismo`: Distribución de la población de pacientes según su grado de consumo de tabaco (`tabaquismo`).

---

## 8. Matriz Integral de Rutas del Sistema

218 rutas de [`routes/web.php`](../routes/web.php) y [`routes/api.php`](../routes/api.php), obtenidas con `php artisan route:list --except-vendor`. La última columna reúne los permisos de la ruta y del controlador: con ` + ` se exigen **todos**; con `|` basta **uno**.

| Método | URI | Nombre | Controlador y acción | Middleware | Acceso exigido |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | — | `HomePageController@index` | `web` | Público |
| `DELETE` | `/admin/ap-dx/delete/{dx}` | — | `AppointmentsController@destroyDiagnosticAppointment` | `web`, `auth`, `prevent.back` | `controles` + `control_borrar` |
| `DELETE` | `/admin/ap-mx/delete/{mx}` | — | `AppointmentsController@destroyMedicationAppointment` | `web`, `auth`, `prevent.back` | `controles` + `control_borrar` |
| `GET` | `/admin/appointments/add/{hc}` | `hcl.appointments.add` | `AppointmentsController@add` | `web`, `auth`, `prevent.back` | `controles` + `control_crear` |
| `DELETE` | `/admin/appointments/delete/{ap}` | — | `AppointmentsController@destroy` | `web`, `auth`, `prevent.back` | `controles` + `control_borrar` |
| `GET` | `/admin/appointments/edit/{ap}` | `hcl.appointments.edit` | `AppointmentsController@edit` | `web`, `auth`, `prevent.back` | `controles` + `control_actualizar` |
| `GET` | `/admin/appointments/home` | `hcl.appointments.home` | `AppointmentsController@index` | `web`, `auth`, `prevent.back` | `controles` + `control_acceder` |
| `POST` | `/admin/appointments/list-histories` | — | `AppointmentsController@listHistories` | `web`, `auth`, `prevent.back` | `controles` + `control_acceder` |
| `GET` | `/admin/appointments/list/{hc}` | — | `AppointmentsController@listAppointments` | `web`, `auth`, `prevent.back` | `controles` + `control_ver` |
| `GET` | `/admin/appointments/listAppointments/{id}` | — | `AppointmentsController@listAppointmentsByHC` | `web`, `auth`, `prevent.back` | `controles` |
| `GET` | `/admin/appointments/listDiagnostic/{ap}` | — | `AppointmentsController@listOfDiagnosticsByApp` | `web`, `auth`, `prevent.back` | `controles` |
| `GET` | `/admin/appointments/listMedication/{ap}` | — | `AppointmentsController@listOfMedicationByApp` | `web`, `auth`, `prevent.back` | `controles` |
| `GET` | `/admin/appointments/print/{ap}/{format}` | `hcl.appointments.print` | `AppointmentsController@printPrescription` | `web`, `auth`, `prevent.back` | `controles` |
| `GET` | `/admin/appointments/see/{hc}` | `hcl.appointments.see` | `AppointmentsController@see` | `web`, `auth`, `prevent.back` | `controles` |
| `POST` | `/admin/appointments/store` | — | `AppointmentsController@store` | `web`, `auth`, `prevent.back` | `controles` + `control_crear` + `control_actualizar` |
| `POST` | `/admin/appointments/view-table` | — | `AppointmentsController@viewTable` | `web`, `auth`, `prevent.back` | `controles` |
| `GET` | `/admin/appointments/viewDetail/{ap}` | — | `AppointmentsController@viewDetail` | `web`, `auth`, `prevent.back` | `controles` + `control_ver` |
| `POST` | `/admin/appointments/whatsapp/{ap}` | `hcl.appointments.whatsapp` | `AppointmentsController@sendWhatsApp` | `web`, `auth`, `prevent.back` | `controles` + `control_ver\|control_crear\|control_actualizar` + `whatsapp_enviar` |
| `GET` | `/admin/categories` | `maintenance.categories` | `CategoriesController@index` | `web`, `auth`, `prevent.back` | `categorias` + `categoria_acceder` |
| `DELETE` | `/admin/categories/delete/{cat}` | — | `CategoriesController@destroy` | `web`, `auth`, `prevent.back` | `categorias` + `categoria_borrar` |
| `GET/POST` | `/admin/categories/list` | — | `CategoriesController@list` | `web`, `auth`, `prevent.back` | `categorias` + `categoria_ver` |
| `POST` | `/admin/categories/store` | — | `CategoriesController@store` | `web`, `auth`, `prevent.back` | `categorias` + `categoria_crear\|categoria_actualizar` |
| `GET` | `/admin/categories/{cat}` | — | `CategoriesController@show` | `web`, `auth`, `prevent.back` | `categorias` + `categoria_ver` |
| `DELETE` | `/admin/categories/{cat}` | — | `CategoriesController@destroy` | `web`, `auth`, `prevent.back` | `categorias` + `categoria_borrar` |
| `GET` | `/admin/checkStatusPatient/{id}` | — | `HistoriesController@checkStatusPatient` | `web`, `auth`, `prevent.back` | Autenticado |
| `GET` | `/admin/citas` | `citas.index` | `CitasController@index` | `web`, `auth`, `prevent.back` | Autenticado |
| `GET` | `/admin/citas/list` | `citas.list` | `CitasController@list` | `web`, `auth`, `prevent.back` | Autenticado |
| `POST` | `/admin/citas/quick-patient` | `citas.quickPatient` | `CitasController@quickPatient` | `web`, `auth`, `prevent.back` | Autenticado |
| `GET` | `/admin/citas/search-patients` | `citas.searchPatients` | `CitasController@searchPatients` | `web`, `auth`, `prevent.back` | Autenticado |
| `GET` | `/admin/citas/stats` | `citas.stats` | `CitasController@stats` | `web`, `auth`, `prevent.back` | Autenticado |
| `POST` | `/admin/citas/store` | `citas.store` | `CitasController@store` | `web`, `auth`, `prevent.back` | Autenticado |
| `DELETE` | `/admin/citas/{id}` | `citas.destroy` | `CitasController@destroy` | `web`, `auth`, `prevent.back` | Autenticado |
| `POST` | `/admin/citas/{id}/reschedule` | `citas.reschedule` | `CitasController@reschedule` | `web`, `auth`, `prevent.back` | Autenticado |
| `POST` | `/admin/citas/{id}/status` | `citas.updateStatus` | `CitasController@updateStatus` | `web`, `auth`, `prevent.back` | Autenticado |
| `POST` | `/admin/citas/{id}/tipo-atencion` | `citas.updateTipoAtencion` | `CitasController@updateTipoAtencion` | `web`, `auth`, `prevent.back` | Autenticado |
| `GET` | `/admin/config` | `security.config` | `ConfigController@index` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `configuracion` + `configuracion_acceder` |
| `GET` | `/admin/config/detect` | `security.config.detect` | `ConfigController@detect` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `configuracion` + `configuracion_ver` |
| `POST` | `/admin/config/generate` | `security.config.generate` | `ConfigController@generate` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `configuracion` + `configuracion_crear` |
| `GET/POST` | `/admin/config/list` | `security.config.list` | `ConfigController@list` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `configuracion` + `configuracion_ver` |
| `GET` | `/admin/config/{id}` | `security.config.show` | `ConfigController@show` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `configuracion` + `configuracion_ver` |
| `DELETE` | `/admin/config/{id}` | `security.config.destroy` | `ConfigController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `configuracion` + `configuracion_borrar` |
| `GET` | `/admin/dashboard` | `dashboard` | `StatisticsController@index` | `web`, `auth`, `prevent.back` | `reportes` + `dashboard` |
| `GET` | `/admin/dashboard/diagnosticsByExam` | — | `StatisticsController@getDiagnosticsByExam` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/drugsByExam` | — | `StatisticsController@getDrugsByExam` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/hcByMonth` | — | `StatisticsController@HCByMonth` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/hcCount` | — | `StatisticsController@getCountRows` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/histories/{year}` | — | `StatisticsController@getAnnualData` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/historiesByBloodingGroup` | — | `StatisticsController@getHistoriesByBloodingGroup` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/historiesByDegreeIntruction` | — | `StatisticsController@getHistoriesByDegreeIntruction` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/historiesByMaritalStatus` | — | `StatisticsController@getHistoriesByMaritalStatus` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/historiesBySex` | — | `StatisticsController@getHistoriesBySex` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/historiesBySmoking` | — | `StatisticsController@getHistoriesBySmoking` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/dashboard/monthlyDetail/{year}/{month}` | — | `StatisticsController@getMonthlyDetail` | `web`, `auth`, `prevent.back` | `reportes` |
| `GET` | `/admin/diagnostics` | `maintenance.diagnostics` | `DiagnosticsController@index` | `web`, `auth`, `prevent.back` | `diagnosticos` + `diagnostico_acceder` |
| `GET` | `/admin/diagnostics/autocomplete` | — | `DiagnosticsController@advancedSearch` | `web`, `auth`, `prevent.back` | `diagnosticos` |
| `DELETE` | `/admin/diagnostics/delete/{diagnostic}` | — | `DiagnosticsController@destroy` | `web`, `auth`, `prevent.back` | `diagnosticos` + `diagnostico_borrar` |
| `GET/POST` | `/admin/diagnostics/list` | — | `DiagnosticsController@list` | `web`, `auth`, `prevent.back` | `diagnosticos` + `diagnostico_ver` |
| `POST` | `/admin/diagnostics/search` | — | `DiagnosticsController@search` | `web`, `auth`, `prevent.back` | `diagnosticos` |
| `POST` | `/admin/diagnostics/store` | — | `DiagnosticsController@store` | `web`, `auth`, `prevent.back` | `diagnosticos` + `diagnostico_crear\|diagnostico_actualizar` |
| `GET` | `/admin/diagnostics/{diagnostic}` | — | `DiagnosticsController@show` | `web`, `auth`, `prevent.back` | `diagnosticos` + `diagnostico_ver` |
| `DELETE` | `/admin/diagnostics/{diagnostic}` | — | `DiagnosticsController@destroy` | `web`, `auth`, `prevent.back` | `diagnosticos` + `diagnostico_borrar` |
| `GET` | `/admin/drugs` | `maintenance.drugs` | `DrugsController@index` | `web`, `auth`, `prevent.back` | `farmacos` + `farmaco_acceder` |
| `DELETE` | `/admin/drugs/delete/{drug}` | — | `DrugsController@destroy` | `web`, `auth`, `prevent.back` | `farmacos` + `farmaco_borrar` |
| `GET/POST` | `/admin/drugs/list` | — | `DrugsController@list` | `web`, `auth`, `prevent.back` | `farmacos` + `farmaco_ver` |
| `GET` | `/admin/drugs/options` | — | `DrugsController@options` | `web`, `auth`, `prevent.back` | `farmacos` + `farmaco_ver` |
| `POST` | `/admin/drugs/search` | — | `DrugsController@search` | `web`, `auth`, `prevent.back` | `farmacos` |
| `POST` | `/admin/drugs/store` | — | `DrugsController@store` | `web`, `auth`, `prevent.back` | `farmacos` + `farmaco_crear\|farmaco_actualizar` |
| `GET` | `/admin/drugs/{drug}` | — | `DrugsController@show` | `web`, `auth`, `prevent.back` | `farmacos` + `farmaco_ver` |
| `DELETE` | `/admin/drugs/{drug}` | — | `DrugsController@destroy` | `web`, `auth`, `prevent.back` | `farmacos` + `farmaco_borrar` |
| `GET` | `/admin/enterprise` | `business.enterprise` | `EnterpriseController@index` | `web`, `auth`, `prevent.back` | `empresa` + `empresa_acceder` |
| `GET` | `/admin/enterprise/data` | — | `EnterpriseController@getData` | `web`, `auth`, `prevent.back` | `empresa` + `empresa_ver` |
| `GET` | `/admin/enterprise/images` | — | `EnterpriseController@getImages` | `web`, `auth`, `prevent.back` | `empresa_ver` |
| `POST` | `/admin/enterprise/store` | — | `EnterpriseController@store` | `web`, `auth`, `prevent.back` | `empresa` + `empresa_actualizar` |
| `POST` | `/admin/enterprise/whatsapp` | `business.enterprise.whatsapp` | `EnterpriseController@updateWhatsApp` | `web`, `auth`, `prevent.back` | `empresa` + `empresa_actualizar` |
| `POST` | `/admin/enterprise/whatsapp/test` | `business.enterprise.whatsapp.test` | `EnterpriseController@testWhatsApp` | `web`, `auth`, `prevent.back` | `empresa` + `empresa_actualizar` |
| `GET` | `/admin/entreprise/dataEnterprise` | — | `EnterpriseController@getEnterprise` | `web`, `auth`, `prevent.back` | `empresa_ver` |
| `DELETE` | `/admin/ex-dx/delete/{dx}` | — | `ExamsController@destroyExamDiagnostic` | `web`, `auth`, `prevent.back` | `examenes` |
| `DELETE` | `/admin/ex-img/delete/{ix}` | — | `ExamsController@destroyExamImage` | `web`, `auth`, `prevent.back` | `examenes` + `examen_borrar` |
| `DELETE` | `/admin/ex-mx/delete/{mx}` | — | `ExamsController@destroyPrescriptionDrug` | `web`, `auth`, `prevent.back` | `examenes` + `examen_borrar` |
| `GET` | `/admin/exams/add/{hc}` | `hcl.exams.add` | `ExamsController@add` | `web`, `auth`, `prevent.back` | `examenes` + `examen_crear` |
| `DELETE` | `/admin/exams/delete/{ex}` | — | `ExamsController@destroy` | `web`, `auth`, `prevent.back` | `examenes` + `examen_borrar` |
| `GET` | `/admin/exams/edit/{ex}` | `hcl.exams.edit` | `ExamsController@edit` | `web`, `auth`, `prevent.back` | `examenes` + `examen_crear` |
| `GET` | `/admin/exams/home` | `hcl.exams.home` | `ExamsController@index` | `web`, `auth`, `prevent.back` | `examenes` + `examen_acceder` |
| `POST` | `/admin/exams/list-histories` | — | `ExamsController@listHistories` | `web`, `auth`, `prevent.back` | `examenes` |
| `GET` | `/admin/exams/list/{hc}` | — | `ExamsController@listExams` | `web`, `auth`, `prevent.back` | `examenes` + `examen_ver` |
| `GET` | `/admin/exams/listDiagnostic/{ex}` | — | `ExamsController@listOfDiagnosticsByExam` | `web`, `auth`, `prevent.back` | `examenes` |
| `GET` | `/admin/exams/listImg/{ex}` | — | `ExamsController@listOfImagesByExam` | `web`, `auth`, `prevent.back` | `examenes` |
| `GET` | `/admin/exams/listMedication/{ex}` | — | `ExamsController@listOfMedicationByExam` | `web`, `auth`, `prevent.back` | `examenes` |
| `GET` | `/admin/exams/print/{ex}/{format}` | `hcl.exams.print` | `ExamsController@printPrescription` | `web`, `auth`, `prevent.back` | `examenes` |
| `GET` | `/admin/exams/see/{hc}` | `hcl.exams.see` | `ExamsController@see` | `web`, `auth`, `prevent.back` | `examenes` |
| `POST` | `/admin/exams/store` | — | `ExamsController@store` | `web`, `auth`, `prevent.back` | `examenes` + `examen_crear` |
| `GET` | `/admin/exams/viewDetail/{ex}` | — | `ExamsController@viewDetail` | `web`, `auth`, `prevent.back` | `examenes` + `examen_ver` |
| `GET` | `/admin/exams/viewImg/{image}` | — | `ExamsController@viewExamImage` | `web`, `auth`, `prevent.back` | `examenes` |
| `POST` | `/admin/exams/whatsapp/{ex}` | `hcl.exams.whatsapp` | `ExamsController@sendWhatsApp` | `web`, `auth`, `prevent.back` | `examenes` + `examen_ver\|examen_crear\|examen_actualizar` + `whatsapp_enviar` |
| `GET` | `/admin/histories/add` | `hcl.histories.add` | `HistoriesController@add` | `web`, `auth`, `prevent.back` | `historias` + `historia_crear` |
| `POST` | `/admin/histories/check-dni` | `hcl.histories.checkDni` | `HistoriesController@checkDni` | `web`, `auth`, `prevent.back` | `historias` + `historia_crear` |
| `POST` | `/admin/histories/dni` | — | `HistoriesController@searchDni` | `web`, `auth`, `prevent.back` | `historias` |
| `GET` | `/admin/histories/edit/{history}` | `hcl.histories.edit` | `HistoriesController@edit` | `web`, `auth`, `prevent.back` | `historias` + `historia_actualizar` |
| `GET` | `/admin/histories/home` | `hcl.histories.home` | `HistoriesController@index` | `web`, `auth`, `prevent.back` | `historias` + `historia_acceder` |
| `POST` | `/admin/histories/list` | — | `HistoriesController@list` | `web`, `auth`, `prevent.back` | `historias` + `historia_ver` |
| `POST` | `/admin/histories/location` | — | `HistoriesController@searchLocation` | `web`, `auth`, `prevent.back` | `historias` |
| `POST` | `/admin/histories/lookup` | `hcl.histories.lookup` | `HistoriesController@lookupDocument` | `web`, `auth`, `prevent.back` | `historias` + `historia_crear\|historia_actualizar` |
| `POST` | `/admin/histories/occupation` | — | `HistoriesController@searchOccupation` | `web`, `auth`, `prevent.back` | `historias` |
| `GET` | `/admin/histories/quick-view/{id}` | `hcl.histories.quickView` | `HistoriesController@quickView` | `web`, `auth`, `prevent.back` | Autenticado |
| `GET` | `/admin/histories/quotes/{hc}` | — | `HistoriesController@addQuotes` | `web`, `auth`, `prevent.back` | Autenticado |
| `POST` | `/admin/histories/store` | — | `HistoriesController@store` | `web`, `auth`, `prevent.back` | `historias` + `historia_crear` + `historia_actualizar` |
| `DELETE` | `/admin/histories/{hc}` | — | `HistoriesController@destroy` | `web`, `auth`, `prevent.back` | `historias` + `historia_borrar` |
| `POST` | `/admin/histories/{history}/reactivate` | `hcl.histories.reactivate` | `HistoriesController@reactivate` | `web`, `auth`, `prevent.back` | `historias` + `historia_crear` + `historia_actualizar` |
| `GET` | `/admin/home` | `home` | `HomeController@index` | `web`, `auth`, `prevent.back` | Autenticado |
| `GET` | `/admin/occupations` | `maintenance.occupations` | `OccupationsController@index` | `web`, `auth`, `prevent.back` | `ocupaciones` + `ocupacion_acceder` |
| `DELETE` | `/admin/occupations/delete/{oc}` | — | `OccupationsController@destroy` | `web`, `auth`, `prevent.back` | `ocupaciones` + `ocupacion_borrar` |
| `GET/POST` | `/admin/occupations/list` | — | `OccupationsController@list` | `web`, `auth`, `prevent.back` | `ocupaciones` + `ocupacion_ver` |
| `POST` | `/admin/occupations/search` | — | `OccupationsController@search` | `web`, `auth`, `prevent.back` | `ocupaciones` |
| `POST` | `/admin/occupations/store` | — | `OccupationsController@store` | `web`, `auth`, `prevent.back` | `ocupaciones\|historias` + `ocupacion_crear\|ocupacion_actualizar\|historia_crear\|historia_actualizar` |
| `GET` | `/admin/occupations/{oc}` | — | `OccupationsController@show` | `web`, `auth`, `prevent.back` | `ocupaciones` + `ocupacion_ver` |
| `DELETE` | `/admin/occupations/{oc}` | — | `OccupationsController@destroy` | `web`, `auth`, `prevent.back` | `ocupaciones` + `ocupacion_borrar` |
| `GET` | `/admin/permissions` | `security.permissions` | `PermissionController@index` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `permisos` + `permiso_acceder` |
| `DELETE` | `/admin/permissions/delete/{id}` | — | `PermissionController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `permisos` + `permiso_borrar` |
| `GET/POST` | `/admin/permissions/list` | — | `PermissionController@list` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `permisos` + `permiso_ver` |
| `POST` | `/admin/permissions/search` | — | `PermissionController@search` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `permisos` |
| `POST` | `/admin/permissions/store` | — | `PermissionController@store` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `permisos` + `permiso_crear\|permiso_actualizar` |
| `POST` | `/admin/permissions/sync` | `security.permissions.sync` | `PermissionController@sync` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `permisos` + `permiso_crear` |
| `GET` | `/admin/permissions/{id}` | — | `PermissionController@show` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `permisos` + `permiso_ver` |
| `DELETE` | `/admin/permissions/{id}` | — | `PermissionController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `permisos` + `permiso_borrar` |
| `GET` | `/admin/presentations` | `maintenance.presentations` | `PresentationsController@index` | `web`, `auth`, `prevent.back` | `presentaciones` + `presentacion_acceder` |
| `DELETE` | `/admin/presentations/delete/{pre}` | — | `PresentationsController@destroy` | `web`, `auth`, `prevent.back` | `presentaciones` + `presentacion_borrar` |
| `GET/POST` | `/admin/presentations/list` | — | `PresentationsController@list` | `web`, `auth`, `prevent.back` | `presentaciones` + `presentacion_ver` |
| `POST` | `/admin/presentations/store` | — | `PresentationsController@store` | `web`, `auth`, `prevent.back` | `presentaciones` + `presentacion_crear\|presentacion_actualizar` |
| `GET` | `/admin/presentations/{pre}` | — | `PresentationsController@show` | `web`, `auth`, `prevent.back` | `presentaciones` + `presentacion_ver` |
| `DELETE` | `/admin/presentations/{pre}` | — | `PresentationsController@destroy` | `web`, `auth`, `prevent.back` | `presentaciones` + `presentacion_borrar` |
| `GET` | `/admin/profile` | `profile.edit` | `UsersController@profile` | `web`, `auth`, `prevent.back` | Autenticado |
| `POST` | `/admin/profile` | `profile.update` | `UsersController@updateProfile` | `web`, `auth`, `prevent.back` | Autenticado |
| `GET` | `/admin/publications` | `business.posts` | `PostsController@index` | `web`, `auth`, `prevent.back` | `posts` + `post_acceder` |
| `GET` | `/admin/publications/add` | `business.posts.add` | `PostsController@add` | `web`, `auth`, `prevent.back` | `posts` + `post_acceder` |
| `DELETE` | `/admin/publications/delete/{id}` | — | `PostsController@destroy` | `web`, `auth`, `prevent.back` | `posts` + `post_borrar` |
| `GET` | `/admin/publications/edit/{id}` | `business.posts.edit` | `PostsController@edit` | `web`, `auth`, `prevent.back` | `posts` + `post_acceder` |
| `GET/POST` | `/admin/publications/list` | — | `PostsController@list` | `web`, `auth`, `prevent.back` | `posts` + `post_ver` |
| `GET` | `/admin/publications/options` | — | `PostsController@options` | `web`, `auth`, `prevent.back` | `posts` + `post_ver` |
| `POST` | `/admin/publications/store` | — | `PostsController@store` | `web`, `auth`, `prevent.back` | `posts` + `post_crear\|post_actualizar` |
| `GET` | `/admin/publications/{id}` | — | `PostsController@show` | `web`, `auth`, `prevent.back` | `posts` + `post_ver` |
| `DELETE` | `/admin/publications/{id}` | — | `PostsController@destroy` | `web`, `auth`, `prevent.back` | `posts` + `post_borrar` |
| `GET` | `/admin/qoutes` | — | `HistoriesController@getQuotes` | `web`, `auth`, `prevent.back` | Autenticado |
| `POST` | `/admin/radiology/analyses/{analisis}/reviews` | `radiology.analyses.reviews.store` | `RadiologyController@revisar` | `web`, `auth`, `prevent.back`, `EnsureRadiologyEnabled` | `radiografia_validar` |
| `GET` | `/admin/radiology/patients` | `radiology.patients.index` | `RadiologyController@index` | `web`, `auth`, `prevent.back`, `EnsureRadiologyEnabled` | `radiografias` |
| `GET` | `/admin/radiology/patients/{history}` | `radiology.patients.show` | `RadiologyController@show` | `web`, `auth`, `prevent.back`, `EnsureRadiologyEnabled` | `radiografia_ver` |
| `GET` | `/admin/radiology/radiographs/{radiografia}/analysis` | `radiology.radiographs.analysis` | `RadiologyController@analisis` | `web`, `auth`, `prevent.back`, `EnsureRadiologyEnabled` | `radiografia_analizar` |
| `GET` | `/admin/radiology/radiographs/{radiografia}/heatmap` | `radiology.radiographs.heatmap` | `RadiologyController@heatmap` | `web`, `auth`, `prevent.back`, `EnsureRadiologyEnabled` | `radiografia_analizar` |
| `GET` | `/admin/radiology/radiographs/{radiografia}/image` | `radiology.radiographs.image` | `RadiologyController@stream` | `web`, `auth`, `prevent.back`, `EnsureRadiologyEnabled` | `radiografia_ver` |
| `POST` | `/admin/radiology/radiographs/{radiografia}/reanalyze` | `radiology.radiographs.reanalyze` | `RadiologyController@reanalizar` | `web`, `auth`, `prevent.back`, `EnsureRadiologyEnabled` | `radiografia_analizar` |
| `GET` | `/admin/reports/add/{hc}` | `hcl.reports.add` | `ReportsController@add` | `web`, `auth`, `prevent.back` | `informes` + `informe_crear` |
| `DELETE` | `/admin/reports/delete/{rp}` | — | `ReportsController@destroy` | `web`, `auth`, `prevent.back` | `informes` + `informe_borrar` |
| `GET` | `/admin/reports/edit/{rp}` | `hcl.reports.edit` | `ReportsController@edit` | `web`, `auth`, `prevent.back` | `informes` + `informe_actualizar` |
| `GET` | `/admin/reports/home` | `hcl.reports.home` | `ReportsController@index` | `web`, `auth`, `prevent.back` | `informes` + `informe_acceder` |
| `POST` | `/admin/reports/list-histories` | — | `ReportsController@listHistories` | `web`, `auth`, `prevent.back` | `informes` + `informe_acceder` |
| `GET` | `/admin/reports/list/{hc}` | — | `ReportsController@listReports` | `web`, `auth`, `prevent.back` | `informes` + `informe_ver` |
| `GET` | `/admin/reports/listDiagnostic/{rp}` | — | `ReportsController@listOfDiagnosticsByReport` | `web`, `auth`, `prevent.back` | `informes` + `informe_ver` |
| `GET` | `/admin/reports/listReports/{hc}` | — | `ReportsController@listReportsByDNI` | `web`, `auth`, `prevent.back` | `informes` + `informe_ver` |
| `GET` | `/admin/reports/print/{rp}` | `hcl.reports.print` | `ReportsController@printReport` | `web`, `auth`, `prevent.back` | `informes` |
| `GET` | `/admin/reports/see/{hc}` | `hcl.reports.see` | `ReportsController@see` | `web`, `auth`, `prevent.back` | `informes` + `informe_ver` |
| `POST` | `/admin/reports/store` | — | `ReportsController@store` | `web`, `auth`, `prevent.back` | `informes` + `informe_crear` + `informe_actualizar` |
| `GET` | `/admin/reports/viewDetail/{rp}` | — | `ReportsController@viewReportDetail` | `web`, `auth`, `prevent.back` | `informes` + `informe_ver` |
| `POST` | `/admin/reports/whatsapp/{rp}` | `hcl.reports.whatsapp` | `ReportsController@sendWhatsApp` | `web`, `auth`, `prevent.back` | `informes` + `informe_ver\|informe_crear\|informe_actualizar` + `whatsapp_enviar` |
| `GET` | `/admin/risks/add/{hc}` | `hcl.risks.add` | `RisksController@add` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_crear` |
| `DELETE` | `/admin/risks/delete/{rk}` | — | `RisksController@destroy` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_borrar` |
| `GET` | `/admin/risks/edit/{rk}` | `hcl.risks.edit` | `RisksController@edit` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_actualizar` |
| `GET` | `/admin/risks/home` | `hcl.risks.home` | `RisksController@index` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_acceder` |
| `POST` | `/admin/risks/list-histories` | — | `RisksController@listHistories` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_acceder` |
| `GET` | `/admin/risks/list/{hc}` | — | `RisksController@listRisks` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_ver` |
| `GET` | `/admin/risks/listRisks/{hc}` | — | `RisksController@listRisksByDNI` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_ver` |
| `GET` | `/admin/risks/print/{rk}` | `hcl.risks.print` | `RisksController@printRiskReport` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_ver` |
| `GET` | `/admin/risks/see/{hc}` | `hcl.risks.see` | `RisksController@see` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_ver` |
| `POST` | `/admin/risks/store` | — | `RisksController@store` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_crear` + `riesgo_actualizar` |
| `GET` | `/admin/risks/viewDetail/{rk}` | — | `RisksController@viewRiskDetail` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_ver` |
| `POST` | `/admin/risks/whatsapp/{rk}` | `hcl.risks.whatsapp` | `RisksController@sendWhatsApp` | `web`, `auth`, `prevent.back` | `riesgos` + `riesgo_ver\|riesgo_crear\|riesgo_actualizar` + `whatsapp_enviar` |
| `GET` | `/admin/roles` | `security.roles` | `RolesController@index` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_acceder` |
| `DELETE` | `/admin/roles/delete/{id}` | — | `RolesController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_borrar` |
| `GET/POST` | `/admin/roles/list` | — | `RolesController@list` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_ver` |
| `POST` | `/admin/roles/store` | — | `RolesController@store` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_crear\|rol_actualizar` |
| `GET` | `/admin/roles/{id}` | — | `RolesController@show` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_ver` |
| `DELETE` | `/admin/roles/{id}` | — | `RolesController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_borrar` |
| `GET` | `/admin/roles/{id}/permissions` | — | `RolesController@getPermissions` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_ver` |
| `POST` | `/admin/roles/{id}/syncPermissions` | `security.roles.syncPermissions` | `RolesController@syncPermissions` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_actualizar` |
| `GET` | `/admin/roles/{id}/users` | — | `RolesController@getUsers` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `roles` + `rol_ver` |
| `DELETE` | `/admin/rp-dx/delete/{dx}` | — | `ReportsController@destroyDiagnosticReport` | `web`, `auth`, `prevent.back` | `informes` + `informe_borrar` |
| `GET` | `/admin/specialties` | `security.specialties` | `SpecialtiesController@index` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `especialidades` + `especialidad_acceder` |
| `DELETE` | `/admin/specialties/delete/{id}` | — | `SpecialtiesController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `especialidades` + `especialidad_borrar` |
| `GET/POST` | `/admin/specialties/list` | — | `SpecialtiesController@list` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `especialidades` + `especialidad_ver` |
| `GET` | `/admin/specialties/options` | — | `SpecialtiesController@options` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `especialidades` + `especialidad_ver` |
| `GET` | `/admin/specialties/search` | `security.specialties.search` | `SpecialtiesController@search` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `especialidades` + `especialidad_ver` |
| `POST` | `/admin/specialties/store` | — | `SpecialtiesController@store` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `especialidades` + `especialidad_crear\|especialidad_actualizar` |
| `GET` | `/admin/specialties/{id}` | — | `SpecialtiesController@show` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `especialidades` + `especialidad_ver` |
| `DELETE` | `/admin/specialties/{id}` | — | `SpecialtiesController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `especialidades` + `especialidad_borrar` |
| `GET` | `/admin/users/add` | `security.users.add` | `UsersController@add` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_crear` |
| `DELETE` | `/admin/users/delete/{id}` | — | `UsersController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_borrar` |
| `GET` | `/admin/users/edit/{id}` | `security.users.edit` | `UsersController@edit` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_actualizar` |
| `GET` | `/admin/users/home` | `security.users.home` | `UsersController@index` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_acceder` |
| `GET/POST` | `/admin/users/list` | — | `UsersController@list` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_ver` |
| `GET` | `/admin/users/role/{id}` | `security.users.role` | `UsersController@permissions` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` |
| `POST` | `/admin/users/store` | — | `UsersController@store` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_crear\|usuario_actualizar` |
| `POST` | `/admin/users/storePassword/{user}` | — | `UsersController@storePassword` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_actualizar` |
| `POST` | `/admin/users/storePermission/{user}` | `securty.users.storePermission` | `UsersController@storePermission` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_actualizar` |
| `GET` | `/admin/users/{id}` | — | `UsersController@show` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_ver` |
| `DELETE` | `/admin/users/{id}` | — | `UsersController@destroy` | `web`, `auth`, `prevent.back` | rol `administrador` + `seguridad` + `usuarios` + `usuario_borrar` |
| `GET` | `/api/user` | — | `Closure` | `api`, `auth:sanctum` | Autenticado |
| `GET` | `/contacto` | `contact` | `HomePageController@contact` | `web` | Público |
| `GET` | `/login` | `login` | `AuthController@showLoginForm` | `web`, `guest` | Público |
| `POST` | `/login` | — | `AuthController@login` | `web`, `guest` | Público |
| `POST` | `/logout` | `logout` | `AuthController@logout` | `web`, `auth` | Autenticado |
| `GET` | `/nosotros` | `nosotros` | `HomePageController@aboutus` | `web` | Público |
| `GET` | `/post/{url}` | `post.show` | `HomePageController@show` | `web` | Público |
| `GET` | `/posts/{tags?}` | `posts` | `HomePageController@posts` | `web` | Público |
| `POST` | `/reservar-cita` | `pre-register` | `HomePageController@preRegister` | `web`, `throttle:6,1` | Público |
| `GET` | `/sitemap.xml` | `sitemap` | `HomePageController@sitemap` | `web` | Público |
| `GET` | `/sitio/datos` | — | `HomePageController@index` | `web` | Público |
| `GET` | `/sitio/datos/contacto` | — | `HomePageController@contact` | `web` | Público |
| `GET` | `/sitio/datos/nosotros` | — | `HomePageController@aboutus` | `web` | Público |
| `GET` | `/sitio/datos/post/{url}` | — | `HomePageController@show` | `web` | Público |
| `GET` | `/sitio/datos/posts/{tags?}` | — | `HomePageController@posts` | `web` | Público |

---

## 9. Despliegue, Respaldos y Mantenimiento Operativo

### 9.1 Parámetros de Configuración del Entorno (.env)
El archivo `.env` debe encontrarse debidamente parametrizado con los siguientes bloques de configuración para garantizar el funcionamiento pleno de todos los servicios:

```ini
APP_NAME=Neumotar
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://hcl.neumotar.com

LOG_CHANNEL=daily
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=neumotar_hcl
DB_USERNAME=usuario_bd
DB_PASSWORD=clave_robusta_bd

BROADCAST_DRIVER=log
CACHE_DRIVER=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
SESSION_DRIVER=file
SESSION_LIFETIME=120

# Correo
MAIL_MAILER=smtp
MAIL_HOST=smtp.servidor.com
MAIL_PORT=465
MAIL_USERNAME=notificaciones@neumotar.com
MAIL_PASSWORD=clave_correo
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS="notificaciones@neumotar.com"
MAIL_FROM_NAME="Neumotar - Atención de Citas"

# Apachiy: consulta de DNI/RUC y envío de WhatsApp
APACHIY_TOKEN=myt_...
# Token con permiso de envío; si falta se usa APACHIY_TOKEN
APACHIY_WHATSAPP_TOKEN=myt_...
APACHIY_URL=https://apachiy.mytems.cloud
APACHIY_TIMEOUT=20
APACHIY_WHATSAPP_TIMEOUT=60

# Decolecta: DNI en el registro rápido
DECOLECTA_TOKEN=...

# Resúmenes con IA (SummaryService, sin uso en 3.4.0)
DEEPSEEK_API_KEY=sk-deepseek-...
KIMI_API_KEY=kimi-...

# Módulo de Radiología con IA (Apoyo al Diagnóstico)
RADIOLOGY_AI_ENABLED=false
RADIOLOGY_AI_DRIVER=http
RADIOLOGY_AI_SERVICE_URL=http://127.0.0.1:8500
RADIOLOGY_AI_SERVICE_SECRET=secreto_compartido_interno
RADIOLOGY_AI_TIMEOUT=60
RADIOLOGY_AI_CONNECT_TIMEOUT=5
RADIOLOGY_MAX_FILE_SIZE_KB=20480
RADIOLOGY_QUEUE_CONNECTION=radiology
RADIOLOGY_QUEUE_RETRY_AFTER=210
RADIOLOGY_JOB_QUEUE=radiology
RADIOLOGY_JOB_TIMEOUT=120
```

### 9.2 Política y Automatización de Respaldos de Base de Datos
El paquete `spatie/laravel-backup` permite salvaguardar el estado de la base de datos MySQL y los archivos adjuntos (imágenes radiológicas, firmas digitales y espirometrías):

```bash
# Realizar respaldo completo (Base de Datos + Archivos de Storage)
php artisan backup:run

# Realizar respaldo exclusivo de la estructura y datos MySQL
php artisan backup:run --only-db

# Monitorear la integridad y tamaño de las copias existentes
php artisan backup:monitor

# Limpiar respaldos obsoletos según política de retención
php artisan backup:clean
```

La aplicación programa `backup:run` cada día a medianoche (`app/Console/Kernel.php`). Para que se ejecute, el `crontab` del servidor debe llamar al planificador:
```cron
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

### 9.3 Compilación y Despliegue de Activos Frontend (Vite)

La suite de interfaces reactivas en Vue 3 y estilos de la aplicación se compilan a través de Vite. Durante el aprovisionamiento o actualización del servidor, se deben ejecutar los siguientes comandos:

```bash
# 1. Instalación de dependencias de Node.js
npm install

# 2. Generación del bundle optimizado para producción
npm run build
```

El build genera los archivos minificados y versionados con hash en `public/build/` y genera el archivo de manifiesto `public/build/manifest.json`, que es consumido por las directivas `@vite` en las vistas Blade. `public/build` no se versiona: hay que compilar en cada despliegue, junto con `php artisan migrate --force`. En caso de requerir desarrollo activo con Hot Module Replacement (HMR), se ejecuta:

```bash
npm run dev
```

---

## 10. Historial de Versiones y Control de Cambios (SemVer)

El proyecto adopta **Semantic Versioning 2.0.0** (`MAJOR.MINOR.PATCH`). A continuación se detallan las versiones registradas y los hitos recientes de la plataforma:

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
10. **Fase 0:** base sintética `neumotar_local`, tests de caracterización, `sx:checksum` y contraseñas iniciales aleatorias. Detalle en [`CHANGELOG-fase0.md`](CHANGELOG-fase0.md).

### Versiones 3.3.1 y 3.3.2 (2026-10-21) — PATCH

- Panel `/admin/config` de versionado semántico (`ConfigController`, `AppVersion`, `SemanticVersioningService`).
- Rediseño de las plantillas PDF de recetas e informes.

### Versión 3.3.0 (2026-10-20) — Release Asistencial y Frontend Reactivo Avanzado

Partiendo de la versión base `3.2.0`, esta entrega incorpora mejoras sustanciales en rendimiento del servidor, experiencia de usuario y componentes de consulta clínica interactiva, clasificándose como un incremento de versión **MINOR** bajo Semantic Versioning:

1. **Componente Select2 Asíncrono con Limitación de Servidor (`SearchSelect.vue`):**
   - Selector reactivo en Vue 3 con consulta en vivo mediante debounce, resaltado de coincidencias y navegación por teclado.
   - Variantes de tamaño (`sm` de 31px para cabeceras de tablas y `md` para formularios generales).
   - Conexión con endpoint `/admin/specialties/search` con **límite estricto de 5 resultados (`->limit(5)`)** para evitar saturación de memoria y consumo de red en el servidor.
   - Integrado en `/admin/specialties` con filtrado dinámico reactivo (`specialty_id`).
2. **Paginación en Cliente en Módulos de Historial Clínico (10 registros por página):**
   - Composable `useClientPagination.js` integrado en las vistas de historial:
     - `/admin/appointments/see/{id}` (Controles y consultas)
     - `/admin/exams/see/{id}` (Exámenes auxiliares)
     - `/admin/reports/see/{id}` (Informes médicos)
     - `/admin/risks/see/{id}` (Informes de riesgo quirúrgico)
   - Controles de navegación responsivos, conteo dinámico de elementos y transición instantánea sin recarga de página.
3. **Modales Clínicos de Detalle y Previsualización Rápida:**
   - `PrescriptionDetailModal.vue`: Modal para visualizar diagnósticos y prescripciones farmacológicas detalladas de controles previos y exámenes.
   - `ReportDetailModal.vue`: Modal de visualización detallada de informes médicos certificados.
   - `RiskDetailModal.vue`: Modal de visualización detallada de informes de riesgo quirúrgico preoperatorio.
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

## 11. Limitaciones Conocidas

Verificadas en el código de la versión 3.4.0:

1. **Imágenes de pacientes en disco público:** `storage/app/public/img/pacientes` es accesible sin sesión a quien conozca la URL. Plan de corrección en [`hardening-archivos-pacientes.md`](hardening-archivos-pacientes.md).
2. **Contraseña por defecto:** un usuario creado desde el panel sin contraseña recibe `password`.
3. **Instalación desde cero:** la migración `2026_10_21_170658` necesita el usuario 1; hay que migrar, sembrar y volver a migrar.
4. **Modelo de IA de prueba:** el microservicio de radiología no incluye un modelo clínico.
5. **Errores al guardar:** un examen sin `imc` y un control con fármacos sin indicaciones responden 500.
6. **Tests:** 347 correctos y 10 fallidos el 2026-12-28; los 10 ya fallaban antes de los últimos cambios (radiología, 7; vistas de categorías, fármacos y presentaciones, 3).
7. **Código sin uso:** `SummaryService`, los paquetes `netflie/whatsapp-cloud-api` y `php-ai/php-ml`, y los modelos `Profile` y `UbigeoDistrict`, que apuntan a tablas inexistentes.

---

**Documento elaborado para:** Medytarq SAC / Neumotar  
**Tarapoto, San Martín, Perú**

