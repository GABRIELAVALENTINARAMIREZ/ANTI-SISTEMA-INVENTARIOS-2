# Informe de Hallazgos, Priorización por Impacto y Correcciones — Sprint 4
## Sistema de Gestión de Inventarios GAMA (FastStock)

Durante la revisión integral de Sprint 4 (pruebas funcionales, inspección de flujo full-stack, validaciones y auditoría de usabilidad), se priorizaron y resolvieron los siguientes defectos por impacto:

---

### Resumen de Priorización (P0 – P3)

| ID | Prioridad | Módulo / Archivo | Descripción del Problema | Corrección Aplicada | Estado |
| :--- | :---: | :--- | :--- | :--- | :---: |
| **BUG-01** | **P1 — Crítico** | `resources/views/layouts/app.blade.php`, `public/css/gama-template.css` | La barra lateral (`#sidebarMenu`) incluía `collapse show`, apareciendo desplegada por defecto en pantallas móviles (`<768px`) y empujando todo el contenido fuera de pantalla con `min-height: 100vh`. | Se removió `show` dejando `collapse d-md-block` y se restringió `min-height: 100vh` a `@media (min-width: 768px)`. | **RESUELTO** |
| **BUG-02** | **P1 — Crítico** | `app/Http/Controllers/Api/V1/DashboardApiController.php` | El KPI `lotes_proximos` usaba `$lotesProximos->count()` sobre una consulta limitada con `take(6)`, reportando un máximo de 6 aunque existieran más lotes por vencer. | Se agregó conteo real previo `$lotesProximosCount` sin `take(6)`. | **RESUELTO** |
| **BUG-03** | **P1 — Crítico** | `resources/views/reportes/index.blade.php` | En la generación inline del botón *Reabastecer Ahora*, si `id_proveedor` fuese `null`, el argumento JavaScript quedaba vacío produciendo error de sintaxis JS. | Se cambió a `{{ $p->id_proveedor ?? 'null' }}`. | **RESUELTO** |
| **BUG-04** | **P1 — Crítico** | `app/Http/Controllers/Api/V1/RecetaApiController.php`, `resources/views/recetas/index.blade.php` | Era posible enviar ingredientes repetidos (`id_producto` duplicado) al crear o editar una receta. | Se agregó validación `distinct` en servidor y validación `Set` en cliente con mensaje claro. | **RESUELTO** |
| **BUG-05** | **P1 — Crítico** | `app/Exceptions/Handler.php`, `MovimientoApiController.php`, `RecetaApiController.php` | Excepciones 404/405 o errores 500 en API podían devolver trazas HTML o `$e->getMessage()`. | Se estandarizó `Handler.php` para retornar JSON controlado (`404`, `405`, `409`, `422`, `500`) sin exponer detalles internos. | **RESUELTO** |
| **BUG-06** | **P2 — Medio** | `public/js/gama-api.js`, `public/css/gama-template.css` | Al limpiar errores en formularios con `.input-group` (`/login`), `display: block` en `.invalid-feedback` no se limpiaba y el borde izquierdo del input no se resaltaba en foco/error. | Se limpió `el.style.display = ''` en `clearErrors()` y se agregaron estilos `.input-group:focus-within` e `.input-group:has(.is-invalid)`. | **RESUELTO** |
| **BUG-07** | **P2 — Medio** | `resources/views/inventario/index.blade.php` | La columna `col-md-3` del formulario de filtros apretaba 3 botones en resoluciones tablet (`768px–991px`). | Reajuste responsivo (`col-12 col-lg-4`) para distribuir filtros y acciones limpiamente en móvil, tablet y escritorio. | **RESUELTO** |
| **BUG-08** | **P2 — Medio** | `resources/views/movimientos/index.blade.php`, `app/Models/Lote.php` | En móvil, la tabla de ítems dentro de `#movimientoModal` comprimía los inputs numéricos; en `Lote::getEstadoAttribute()`, faltaba guarda si `fecha_vencimiento` fuese nula. | Se estableció `min-width: 560px` en la tabla dentro del contenedor responsive del modal y guarda defensiva en `Lote.php`. | **RESUELTO** |
| **BUG-09** | **P2 — Medio** | `resources/views/usuarios/index.blade.php`, `resources/views/lotes/index.blade.php` | Un usuario no Administrador veía la vista de Usuarios sin aviso explícito de solo lectura; botones de acción por ícono carecían de `aria-label`. | Se incorporó `#usuariosRbacNotice` dinámico por rol y `aria-label` descriptivos en botones de acción. | **RESUELTO** |
