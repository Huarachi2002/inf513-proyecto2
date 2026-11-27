# Planificación — Módulo de Estructura Organizacional y Relevamiento de Tickets

> **Requerimiento del cliente:** incorporar un sistema de **Relevamiento** (movimiento **vertical** entre niveles del organigrama) de tickets, distinto de la **Reasignación** actual (movimiento **horizontal**), basado en el organigrama del DEDTE.
> **Versión:** 3 — incorpora las observaciones del cliente del 26/11/2026 y cierra las decisiones D1–D7.
> **Alcance:** Backend (Laravel 8 + PostgreSQL) y Frontend (React 19 + PrimeReact).

---

## 1. Diferencia conceptual: Reasignación vs. Relevamiento ✅ *Aprobado*

| Aspecto | Reasignación (existente) | Relevamiento (nuevo) |
| :--- | :--- | :--- |
| **Dirección** | Horizontal — entre pares del mismo nivel | Vertical — hacia un nivel superior **o inferior** del organigrama |
| **Criterio del destino** | Elegibilidad por categoría + prioridad + scoring (carga, SLA, MTTR) | Nivel y usuario elegidos por quien releva, **sin filtros de categoría/prioridad** |
| **Quién lo inicia** | Técnico (solicita) o Administrador (directo) | Solo el técnico asignado al ticket o un Administrador |
| **Aprobación** | Técnico → requiere aprobación de su superior directo (ver §7, D5) | No requiere aprobación ni aceptación: es inmediato (ver §7, D1) |
| **Motivo** | Obligatorio para técnicos | Obligatorio siempre |
| **Reversa** | Una nueva reasignación | **Devolución** al nivel anterior |
| **Efecto en SLA** | No reinicia el SLA | No reinicia el SLA (el reloj sigue corriendo) |

---

## 2. Estructura organizacional a modelar ✅ *Aprobado*

```
DICAA — Vicerrectorado  (externo, fuera del sistema)
└── Jefe/a del Departamento DEDTE ............................ DEDTE-JD-001   [Nivel 1 · Dirección Departamental]
    ├── Coordinador/a Académico/a y Pedagógico/a ............. DEDTE-CAP-002  [Nivel 2 · Sec. I — Académica y Pedagógica]
    │   ├── Responsable de Diseño Instruccional y Contenidos Virtuales ..... DEDTE-RDI-003 *
    │   ├── Analista de Seguimiento Académico de Aulas y Carreras Virtuales  DEDTE-ASA-004 *
    │   └── Responsable de Capacitación y Certificación Docente ............ DEDTE-RCC-005 *
    └── Coordinador/a de Tecnología Educativa ................ DEDTE-CTE-006  [Nivel 2 · Sec. II — Tecnología Educativa]
        ├── Administrador/a de Plataformas Virtuales y Sistemas Web ........ DEDTE-APV-007 *
        └── Técnico/a de Soporte en Educación Virtual ...................... DEDTE-TSE-008 *
```

\* Códigos propuestos y aprobados por el cliente (§7, D4); la imagen solo muestra `JD-001`, `CAP-002` y `CTE-006`.

La estructura actual tiene 3 niveles, pero **no tiene un límite fijo**: el Administrador puede agregar cargos subordinados a cualquier nivel y el árbol crece en profundidad (nivel 4, 5, …).

### 2.1 Rol de sistema vs. Cargo ✅ *Aprobado*

| Concepto | Responde a | Tabla | Ejemplo |
| :--- | :--- | :--- | :--- |
| **Rol** | ¿Qué puede hacer en el sistema? | `roles` (existente) | `TECNICO`, `DIRECTOR` |
| **Cargo** | ¿En qué nivel del organigrama está y de quién depende? | `cargos` (**nueva**) | `DEDTE-CTE-006` |

| Cargo | Rol de sistema |
| :--- | :--- |
| Jefe/a del DEDTE | `DIRECTOR` (admin) |
| Coordinadores (CAP-002, CTE-006) | `DIRECTOR` (admin) — gestionan estructura y aprueban reasignaciones |
| Cargos operativos (003–005, 007–008) | `TECNICO` (support) |

---

## 3. Modelo de datos

### 3.1 Nueva tabla `cargos` (árbol auto-referenciado) — **PK = `codigo`**

| Campo | Tipo | Llave | Nulo | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| **`codigo`** | VARCHAR(30) | **PK** | No | Código institucional del cargo (`DEDTE-CTE-006`). |
| `nombre` | VARCHAR(150) | — | No | Nombre del cargo. |
| `seccion` | VARCHAR(80) | — | No | Sección funcional (`Dirección Departamental`, `Sec. I — Académica y Pedagógica`, `Sec. II — Tecnología Educativa`). |
| `cargo_superior_codigo` | VARCHAR(30) | FK → `cargos.codigo` | Sí | Cargo del que depende. `NULL` = raíz (Jefatura). |
| `dependencia_externa` | VARCHAR(150) | — | Sí | Dependencia fuera del sistema (`DICAA — Vicerrectorado`) para la raíz. |
| `nivel` | SMALLINT | — | No | Profundidad en el árbol (1 = raíz/Jefatura, 2 = Coordinación, 3 = Operativo, 4+ si se agregan más). Se calcula al guardar a partir del superior y se recalcula en todos los subordinados al moverlo. |
| `orden` | SMALLINT | — | No | Posición entre los cargos que dependen del mismo superior (izquierda → derecha en el organigrama). |
| `activo` | BOOLEAN | — | No | Permite deshabilitar sin borrar. |
| `fecha_creacion` / `fecha_actualizacion` | TIMESTAMPTZ | — | No | Auditoría (convención del proyecto). |

**Reglas de integridad**
- Sin ciclos (un cargo no puede depender de sí mismo ni de un subordinado). Sin límite de niveles.
- No se puede eliminar un cargo con personal asignado o con cargos subordinados.
- Todas las FK que apuntan a `cargos.codigo` se crean con `ON UPDATE CASCADE`, para que corregir un código no rompa usuarios ni historial. Desde la interfaz, el código se puede editar solo mientras el cargo no tenga movimientos de tickets registrados.

> **Nota técnica (Laravel):** el modelo `Cargo` debe declarar `$primaryKey = 'codigo'`, `$incrementing = false` y `$keyType = 'string'`.

### 3.2 Cambios en tablas existentes

**`usuarios`** → `cargo_codigo VARCHAR(30) NULL FK → cargos.codigo`.
- Un cargo puede tener **varios usuarios**.
- La columna es nullable solo porque `usuarios` también guarda a Estudiantes y Docentes, que no forman parte del organigrama. Para el personal (`DIRECTOR` / `TECNICO`) el cargo es **obligatorio** y se valida al crear y editar usuarios.

**`ticket_asignaciones`** → solo 3 campos nuevos:

| Campo nuevo | Tipo | Llave | Nulo | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `tipo_movimiento` | VARCHAR(30), default `'ASIGNACION'` | — | No | `ASIGNACION`, `REASIGNACION`, `RELEVAMIENTO_ASCENDENTE`, `RELEVAMIENTO_DESCENDENTE`, `DEVOLUCION`. |
| `realizado_por_id` | BIGINT | FK → `usuarios.id` | Sí | Usuario que ejecutó el movimiento. `NULL` en la asignación automática inicial. |
| `cargo_destino_codigo` | VARCHAR(30) | FK → `cargos.codigo` | Sí | Cargo (y por lo tanto nivel) en el que queda el ticket con este movimiento. |

El cargo/nivel **actual** del ticket es el `cargo_destino_codigo` de su asignación activa (`activo = true`). El historial completo se obtiene leyendo las asignaciones en orden cronológico; no hace falta guardar un cargo de origen.

**`ticket`** → `nivel_relevamiento SMALLINT DEFAULT 0`: cuántos niveles está el ticket **por encima** del nivel de su asignación inicial (`0` = nivel original). Sube con un relevamiento ascendente y baja con uno descendente o con una devolución. Sirve para la insignia y los filtros de la bandeja sin hacer joins.

**`notificaciones.tipo`** → nuevos códigos `TICKET_RELEVADO` y `TICKET_DEVUELTO`.

**`configuraciones`** → un solo parámetro nuevo (grupo `relevamiento`):

| Clave | Tipo | Default | Descripción |
| :--- | :--- | :---: | :--- |
| `relevamiento_permitir_saltar_niveles` | boolean | `false` | `false` = relevamiento **secuencial** (solo al nivel inmediato, arriba o abajo). `true` = se puede elegir cualquier nivel. Los Administradores siempre pueden saltar niveles. |

> Actualizar el **Diccionario de Datos** y el diagrama de la BD con estos cambios.

---

## 4. Reglas de negocio del relevamiento ✅ *Revisadas con el cliente*

1. **Destino elegido por quien releva.** En el modal, el usuario elige primero el **nivel** y luego el **usuario específico** de ese nivel.
   - Se listan todos los usuarios activos del nivel elegido, agrupados por cargo.
   - Se destaca con la etiqueta *"Superior directo"* al usuario del cargo del que depende el responsable actual (ej. para el Técnico de Soporte, el Coordinador de Tecnología Educativa), pero se puede elegir a cualquiera del nivel.
   - Se muestra la **carga actual** (tickets activos) de cada usuario solo como referencia.
2. **Sin cargos vacantes.** Todo cargo activo debe tener al menos un usuario activo. El sistema impide dejar un cargo sin titular, ya sea quitando, desactivando o cambiando de cargo a su último usuario.
3. **Sin filtros de categoría/prioridad.** A diferencia de la reasignación, en el relevamiento no se valida si el usuario destino atiende la categoría o la prioridad del ticket.
4. **Quién puede relevar:** solo el **técnico asignado** al ticket o un **Administrador**. Un par del mismo nivel no puede relevar un ticket ajeno.
5. **Saltar niveles:** solo un Administrador, o cualquier usuario si `relevamiento_permitir_saltar_niveles = true`. Si es `false`, el modal solo ofrece el nivel inmediato superior o inferior. La regla aplica **en ambas direcciones** (§7, D7).
5b. **Sin aceptación:** el relevamiento es inmediato; el receptor queda como responsable en el acto (§7, D1).
6. **Dirección del relevamiento:**
   - **Ascendente:** hacia un nivel superior. El Jefe/a del DEDTE (nivel 1) no puede subir más, porque la DICAA está fuera del sistema.
   - **Descendente:** hacia un nivel inferior. Lo hacen los niveles 1 y 2, que pueden bajar el ticket a cualquier usuario del nivel elegido, no solo a quien se lo relevó. Los cargos de nivel 3 no pueden relevar hacia abajo.
   - Los movimientos dentro del **mismo nivel** siguen siendo **reasignación**, no relevamiento.
7. **Bloqueos:** no se puede relevar un ticket `RESUELTO`/`CERRADO` ni uno con una solicitud de reasignación pendiente (primero se resuelve la solicitud).
8. **Usuario sin cargo:** no aplica. Todo el personal tiene cargo obligatorio (ver §3.2).
9. **Devolución:** atajo para regresar el ticket al **nivel anterior**, a quien lo tenía antes del último relevamiento ascendente (se lee de la asignación previa en `ticket_asignaciones`). Pide instrucciones obligatorias. Si ese usuario fue desactivado, se ofrece elegir a otro usuario del mismo cargo.
10. **Trazabilidad y notificaciones.** Cada relevamiento o devolución:
    - Cierra la asignación activa (`activo = false`, `fecha_fin`) y crea la nueva con `tipo_movimiento`, `realizado_por_id` y `cargo_destino_codigo`.
    - Actualiza `ticket.tecnico_asignado_id` y `ticket.nivel_relevamiento`.
    - Registra el movimiento en `tickets_history`, que aparece en la línea de tiempo del ticket.
    - Notifica a:
      - El **usuario receptor**.
      - El **responsable anterior**.
      - Los **jefes**: la cadena superior del cargo destino, es decir, el Coordinador de la sección y el Jefe/a del DEDTE, sin duplicar avisos (§7, D6).
      - El **solicitante** del ticket, con un mensaje genérico que no expone nombres ni cargos internos: *"Tu ticket fue derivado a otro nivel de atención para su resolución."*

### 4.1 Flujo

```
                Relevamiento ascendente (motivo)            Relevamiento ascendente (motivo)
Nivel 3 (Técnico) ───────────────────────────► Nivel 2 (Coordinador) ───────────────────────────► Nivel 1 (Jefe DEDTE)
        ▲    ▲                                         │     ▲                                            │
        │    └──── Devolución / Relevamiento ──────────┘     └────── Devolución / Relevamiento ───────────┘
        │               descendente                                       descendente
        └──────────── Relevamiento descendente directo N1 → N3 (Administrador, o si saltar niveles = true) ─┘
```

---

## 5. Backend (Laravel)

### 5.1 Archivos nuevos

| Archivo | Responsabilidad |
| :--- | :--- |
| `database/migrations/2026_11_27_000001_create_cargos_table.php` | Tabla `cargos` con PK `codigo`. |
| `database/migrations/2026_11_27_000002_add_cargo_codigo_to_usuarios_table.php` | FK `usuarios.cargo_codigo`. |
| `database/migrations/2026_11_27_000003_add_relevamiento_fields.php` | 3 campos en `ticket_asignaciones` y `nivel_relevamiento` en `ticket`. Completa los registros existentes con `tipo_movimiento` (`ASIGNACION`/`REASIGNACION`) y `cargo_destino_codigo` (cargo actual del técnico). |
| `database/seeders/CargoSeeder.php` | Los 8 cargos y un usuario por cargo como mínimo (§8.2). |
| `app/Models/Cargo.php` | PK string; relaciones `superior()`, `subordinados()`, `usuarios()`; helpers `cadenaSuperior()` y `scopeNivel()`. |
| `app/Services/TicketEscalationService.php` | `getOptions()` (niveles y usuarios permitidos), `escalate()`, `returnToPrevious()`, validación de las reglas de §4 y envío de notificaciones. |
| `app/Http/Controllers/CargoController.php` | CRUD de cargos, árbol del organigrama y asignación de personal. |
| `app/Http/Controllers/TicketEscalationController.php` | Endpoints de relevamiento y devolución (separado para no engordar `TicketController`). |

### 5.2 Archivos a modificar

- `app/Models/User.php` → relación `cargo()`, incluir el cargo en la serialización.
- `app/Models/TicketAsignacion.php` → nuevos `fillable`, relaciones `realizadoPor()` y `cargoDestino()`.
- `app/Http/Controllers/TicketController.php`:
  - En `store()` (asignación automática), grabar `cargo_destino_codigo`.
  - En `reassign()` y `approveReassignment()`, grabar `tipo_movimiento = 'REASIGNACION'`, `realizado_por_id` y `cargo_destino_codigo`.
- `app/Http/Resources/TicketResource.php` → bloque `escalation` (ver 5.4).
- `app/Services/NotificationService.php` → `notifyTicketEscalated()` y `notifyTicketReturned()`, con los destinatarios de §4.10.
- `app/Http/Controllers/UserController.php` → `cargo_codigo` obligatorio para `DIRECTOR`/`TECNICO`; impedir dejar un cargo vacante al editar o desactivar un usuario.
- `database/seeders/ConfiguracionSeeder.php` → `relevamiento_permitir_saltar_niveles`.

### 5.3 Endpoints

| Método | Ruta | Middleware | Descripción |
| :--- | :--- | :--- | :--- |
| GET | `/org/cargos` | `staff` | Árbol del organigrama con sus usuarios (lectura). |
| POST | `/org/cargos` | `admin` | Crear cargo. |
| PUT | `/org/cargos/{codigo}` | `admin` | Editar cargo (valida ciclos y recalcula niveles de los subordinados). |
| PATCH | `/org/cargos/{codigo}/toggle-active` | `admin` | Activar/desactivar. |
| DELETE | `/org/cargos/{codigo}` | `admin` | Eliminar (si no tiene personal ni subordinados). |
| PATCH | `/org/cargos/{codigo}/usuarios` | `admin` | Asignar o quitar usuarios del cargo (impide dejarlo vacante). |
| GET | `/tickets/{id}/escalation-options` | auth | Niveles permitidos (arriba/abajo) con sus usuarios agrupados por cargo, y el motivo si no se puede relevar. |
| POST | `/tickets/{id}/escalate` | auth | `{ destino_usuario_id, motivo }`. La dirección (ascendente/descendente) se deduce del nivel destino. |
| POST | `/tickets/{id}/return` | auth | `{ instrucciones, destino_usuario_id? }`. Devolución al nivel anterior. |

Todas las acciones quedan registradas automáticamente en la Bitácora (`log.access`).

### 5.4 Bloque `escalation` en `TicketResource`

```json
"escalation": {
  "nivel_relevamiento": 1,
  "cargo_actual": { "codigo": "DEDTE-CTE-006", "nombre": "Coordinador/a de Tecnología Educativa", "seccion": "Sec. II — Tecnología Educativa", "nivel": 2 },
  "can_escalate": true,
  "can_return": true,
  "blocked_reason": null,
  "ultimo_movimiento": { "tipo": "RELEVAMIENTO_ASCENDENTE", "realizado_por": "Juan Pérez", "motivo": "…", "fecha": "…" }
}
```

El frontend decide qué botones mostrar a partir de `can_escalate`, `can_return` y `blocked_reason`, así la regla vive en un solo lugar (el backend).

---

## 6. Frontend (React + PrimeReact)

### 6.1 Nuevo módulo de gestión: **"Estructura Organizacional"**

- **Ubicación:** sección *ADMINISTRACIÓN DEL SISTEMA* en `src/config/navigation.js`, solo `ROLES.ADMIN`, ruta `/org-structure`, icono `IconSitemap`.
- **Vista:** `src/views/admin/OrgStructureView.jsx` con 3 pestañas:
  1. **Organigrama**: `OrganizationChart` de PrimeReact. Cada nodo muestra código, cargo, sección (un color por sección) y los avatares de sus usuarios.
  2. **Cargos**: `DataTable` CRUD con código, nombre, sección, *depende de* (dropdown) y activo. Es la misma tabla de la imagen del cliente, pero editable.
  3. **Asignación de personal**: lista del personal (Técnicos/Directores) con un dropdown de cargo. Avisa si un cambio dejaría un cargo vacante.
- En `UsersManagementView.jsx` se agrega el campo **Cargo**, obligatorio para Director/Técnico.
- En *Configuraciones* (`SettingsManagementView.jsx`) se agrega el interruptor **"Permitir saltar niveles en el relevamiento"**.
- Archivos de soporte: `src/api/orgStructure.js` y `src/stores/orgStructureStore.js`.

### 6.2 Vista de detalle del ticket (`TicketDetailView.jsx`)

En la tarjeta **"Técnico Asignado"**, junto al botón actual de reasignación, se agrega un segundo botón con el mismo estilo `btn-reassign-badge` (en otro color, p. ej. ámbar):

```
┌ Técnico Asignado ─────────────────────── [⇄ Reasignar Directamente] [⇅ Relevar Ticket] ┐
│  JP  Juan Pérez                                                                       │
│      Técnico/a de Soporte en Educación Virtual · Nivel 3 · Sec. II                    │
└───────────────────────────────────────────────────────────────────────────────────────┘
```

- **Icono:** `IconArrowsVertical` (relevar) e `IconArrowBackUp` (devolver).
- **Estados del botón:** habilitado, u oculto/deshabilitado con `title = blocked_reason` (no es el asignado ni Administrador, ticket cerrado, reasignación pendiente).
- **Modal "Relevar Ticket"** (misma estructura que el modal de reasignación):
  1. Selector de **nivel destino**, con la dirección indicada (`⇧ Nivel 2 — Coordinación`, `⇩ Nivel 3 — Operativo`). Si no se permite saltar niveles, solo aparecen los niveles contiguos.
  2. Lista de **usuarios del nivel**, agrupados por cargo, con su carga actual y la etiqueta *"Superior directo"* cuando corresponde.
  3. **Motivo** obligatorio.
  4. Toast de éxito: *"Ticket relevado a Carlos Rojas (Coordinador/a de Tecnología Educativa)."*
- **Banner** (como el de reasignación pendiente) cuando el último movimiento fue un relevamiento: quién lo hizo, motivo y fecha. Para el receptor incluye el botón **"Devolver al nivel anterior"**.
- **Línea de tiempo/historial:** los movimientos `RELEVAMIENTO_*` y `DEVOLUCION` con icono y color diferenciados.

### 6.3 Bandeja de tickets (`TicketListView.jsx`)

- Columna o etiqueta con el **nivel/cargo actual** del ticket, e insignia `⇧ +1` cuando `nivel_relevamiento > 0`.
- Filtros "Relevados a mí" y "Por nivel".

---

## 7. Decisiones

| # | Tema | Estado |
| :--- | :--- | :--- |
| D1 | ¿El relevamiento requiere que el receptor lo **acepte**? | ✅ **No.** Es inmediato: el ticket pasa al receptor en el acto y se le notifica. Si no corresponde, lo devuelve. |
| D2 | Saltar niveles | ✅ Solo Administradores, o todos si `relevamiento_permitir_saltar_niveles = true`. |
| D3 | Rol de sistema por cargo | ✅ Jefe y Coordinadores = `DIRECTOR`; operativos = `TECNICO`. |
| D4 | Códigos de los cargos 003–005 y 007–008 | ✅ Se usan los propuestos: `DEDTE-RDI-003`, `DEDTE-ASA-004`, `DEDTE-RCC-005`, `DEDTE-APV-007`, `DEDTE-TSE-008`. |
| D5 | ¿Quién aprueba las solicitudes de **reasignación** (horizontal)? | ✅ El **superior directo** del técnico solicitante (Coordinador de su sección), quien recibe la notificación. El Jefe/a del DEDTE también puede aprobar cualquiera. Se implementa en la Fase 3. |
| D6 | ¿Qué **jefes** se notifican en cada relevamiento o devolución? | ✅ La **cadena superior** del cargo destino: el Coordinador de la sección y el Jefe/a del DEDTE, sin duplicar si alguno ya es el receptor o el responsable anterior. |
| D7 | ¿El ajuste "saltar niveles" aplica también hacia **abajo**? | ✅ **Sí**, la misma regla en ambas direcciones. Si está desactivado, solo se mueve al nivel contiguo. |
| — | Relevamiento automático por SLA | ❌ Descartado por el cliente. |

**Todas las decisiones están cerradas.**

> **Observación sobre D2:** como el Jefe y los Coordinadores son Administradores, siempre pueden saltar niveles. En la práctica, `relevamiento_permitir_saltar_niveles` solo afecta a los **técnicos de nivel 3**: decide si pueden relevar directamente al Jefe/a del DEDTE (3 → 1) o solo a la Coordinación (3 → 2).

---

## 8. Plan de trabajo por fases

| Fase | Entregables | Estimado |
| :--- | :--- | :---: |
| **1. Estructura organizacional** | Migraciones `cargos` + `usuarios.cargo_codigo`, modelo `Cargo`, `CargoSeeder`, `CargoController` + rutas, vista *Estructura Organizacional* (organigrama, CRUD, asignación de personal), cargo obligatorio en Usuarios, regla de "sin cargos vacantes". | 2–3 días |
| **2. Relevamiento de tickets** | Migración de campos de relevamiento, parámetro de configuración, `TicketEscalationService`, endpoints `escalation-options` / `escalate` / `return`, bloque `escalation` en `TicketResource`, notificaciones, botón + modal + banner + historial en el detalle, nivel e insignia en la bandeja. | 3–4 días |
| **3. Aprobación jerárquica y métricas** | Aprobación de reasignaciones por el superior directo (D5): ajustar `approveReassignment()` / `rejectReassignment()` / `pendingReassignments()` y `notifyReassignmentRequested()` para que usen la cadena del cargo. Opcional: métricas de relevamiento en Reportes (tickets por nivel/sección, relevamientos por técnico). | 1–2 días |
| **Documentación** | Diccionario de datos, diagrama de BD, diagramas UML/UWE (EA), README, presentación. | 1 día |

### 8.1 Pruebas

**Feature tests (PHPUnit)**
- Relevar hacia arriba como técnico asignado → OK.
- Relevar como técnico no asignado → 403.
- Técnico intenta saltar niveles (3 → 1):
  - Con `relevamiento_permitir_saltar_niveles = false` → 422.
  - Con `relevamiento_permitir_saltar_niveles = true` → OK.
- Administrador salta niveles → OK siempre.
- Relevamiento descendente desde el nivel 1 → OK.
- Técnico de nivel 3 intenta relevar hacia abajo → 422.
- Relevar hacia arriba desde el nivel 1 → 422.
- Relevar con una solicitud de reasignación pendiente → 422.
- Devolución al responsable anterior → OK, y `nivel_relevamiento` baja.
- Notificaciones creadas para receptor, responsable anterior, jefes y solicitante.

**CRUD de cargos y usuarios**
- Ciclo → 422. Crear un cargo de nivel 4 o más → OK, con el nivel recalculado al mover un cargo.
- Eliminar un cargo con personal → 422.
- Dejar un cargo sin titular → 422.
- Crear personal sin cargo → 422.

**Manual (frontend)**
- Recorrer el flujo Técnico → Coordinador → Jefe → devolución → relevamiento descendente directo con los usuarios del seeder.
- Verificar el banner, el historial, la insignia en la bandeja y la campana de notificaciones.

### 8.2 Usuarios de prueba (seeder — al menos un usuario por cargo)

| Usuario | Rol | Cargo |
| :--- | :--- | :--- |
| `admin@helpdesk.com` | DIRECTOR | DEDTE-JD-001 — Jefe/a del DEDTE |
| `coord.acad@helpdesk.com` (nuevo) | DIRECTOR | DEDTE-CAP-002 — Coordinador/a Académico/a y Pedagógico/a |
| `coord.tec@helpdesk.com` (nuevo) | DIRECTOR | DEDTE-CTE-006 — Coordinador/a de Tecnología Educativa |
| `disenio@helpdesk.com` (nuevo) | TECNICO | DEDTE-RDI-003 — Responsable de Diseño Instruccional |
| `seguimiento@helpdesk.com` (nuevo) | TECNICO | DEDTE-ASA-004 — Analista de Seguimiento Académico |
| `capacitacion@helpdesk.com` (nuevo) | TECNICO | DEDTE-RCC-005 — Responsable de Capacitación y Certificación |
| `maria@helpdesk.com` | TECNICO | DEDTE-APV-007 — Administrador/a de Plataformas Virtuales |
| `juan@helpdesk.com` | TECNICO | DEDTE-TSE-008 — Técnico/a de Soporte en Educación Virtual |
