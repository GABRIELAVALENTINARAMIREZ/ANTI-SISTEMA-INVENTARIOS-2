# Auditoría y Pruebas de Usabilidad — Sprint 4
## Sistema de Gestión de Inventarios GAMA (FastStock)

**Enfoque:** Evaluación centrada en la **experiencia humana, claridad cognitiva, responsividad y accesibilidad operativa**, completamente diferenciada de las pruebas funcionales de backend/API.  
**Método aplicado:** Revisión heurística de Nielsen, inspección de código de interfaz (HTML/Blade, CSS, JS), verificación de flujos de usuario y auditoría responsive en 3 puntos de corte (`375px` móvil, `768px` tablet, `1280px+` escritorio).

> **Nota de transparencia:** La auditoría automatizada de navegador vía Chrome DevTools quedó bloqueada por falta de Chrome en modo depuración remota en el equipo local; por ello, las comprobaciones se ejecutaron mediante inspección exhaustiva de DOM/CSS/JS y pruebas HTTP sobre las vistas renderizadas, dejando listo el guion para su validación manual interactiva final con usuarios reales.

---

## 1. Matriz de Criterios Evaluados

| Criterio de Usabilidad | Qué se evaluó | Estado | Hallazgos y Mejoras Aplicadas |
| :--- | :--- | :---: | :--- |
| **Visibilidad del estado del sistema** | Feedback durante peticiones API (spinners, botones deshabilitados, toasts de éxito/error). | **APROBADO** | `GamaUI.setLoading()` deshabilita botones y muestra spinner durante cada `fetch`; `GamaUI.toast()` notifica éxito/error con cierre automático y manual. |
| **Prevención y recuperación de errores** | Mensajes claros en español campo por campo; confirmación antes de acciones destructivas. | **CORREGIDO** | Se corrigió `GamaValidation.clearErrors()` para limpiar `display: block` residual en `.invalid-feedback` de `.input-group` (ej. `/login`) y se añadió borde rojo unificado en grupos de entrada. |
| **Control y libertad del usuario** | Modales cancelables, botón de limpieza de filtros, cierre de sesión claro y login rápido de prueba. | **APROBADO** | `#gamaConfirmModal` evita borrados accidentales; filtro de inventario incluye botón limpiar; modal de login ofrece autocompletado por rol. |
| **Consistencia visual (Design System)** | Adhesión a `gama-template.css` (tipografía dual, bordes 1px, radios 0px/2px, paleta oficial). | **APROBADO** | Todas las 10 vistas mantienen la misma estructura de cabecera, tablas compactas y tarjetas sin sombras. |
| **Responsividad Móvil (`375px`) y Tablet (`768px`)** | Comportamiento de barra lateral, barras de filtros y tablas dentro de modales. | **CORREGIDO** | **Hallazgo crítico corregido:** La barra lateral tenía `collapse show` por defecto, ocupando toda la pantalla móvil. Se corrigió a `collapse` + `min-height: 100vh` solo en `>=768px`. Se ajustó la rejilla de filtros de `/inventario` para tablet y se añadió `min-width: 560px` a la tabla de ítems en `#movimientoModal`. |
| **Accesibilidad operativa (Teclado / Lectores)** | Etiquetas visibles (`<label>`), `aria-label` en botones de solo ícono, contraste de botones. | **CORREGIDO** | Se agregaron `aria-label` en menú móvil, filtros y acciones de lotes; se aseguró contraste legible en `.btn-outline-warning.text-dark:hover`. |
| **Claridad de permisos por rol** | Que un usuario estándar entienda por qué no puede editar usuarios. | **CORREGIDO** | Se añadió banner informativo (`#usuariosRbacNotice`) en `/usuarios` cuando el usuario autenticado no tiene rol Administrador. |

---

## 2. Guion Recomendado para Sesión con Usuarios Reales (Pre-Demo)
Para validar con 3 personas externas antes de la sustentación:
1. **Tarea 1 (Login y Diagnóstico):** *"Inicia sesión como encargado de inventario y dime qué producto está agotado."* (Meta: < 45 seg, sin ayuda).
2. **Tarea 2 (Registro de Producto):** *"Agrega un insumo nuevo llamado 'Salsa BBQ Demo' con stock mínimo de 10 unidades."* (Meta: < 60 seg).
3. **Tarea 3 (Descuento por Receta):** *"Registra la preparación de 3 Hamburguesas Clásicas y verifica que el sistema advierta si intentas preparar 500."* (Meta: < 45 seg).
4. **Tarea 4 (Móvil):** *"Abre la app desde el celular (o F12 $\rightarrow$ 375px), despliega el menú y navega a Lotes."* (Meta: cero scroll horizontal o solapamientos).
