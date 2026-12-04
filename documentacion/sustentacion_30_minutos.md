# Guion de Sustentación y Venta de Producto (30 Minutos)
## Sistema de Gestión de Inventarios GAMA (FastStock)

**Duración total:** 30 minutos (24 min de exposición + demo / 6 min de preguntas y objeciones)  
**Audiencia objetivo:** Cliente restaurante/comidas rápidas o Jurado evaluador  
**Objetivo:** Demostrar el valor comercial del producto, probar su funcionamiento real en vivo y respaldar su calidad técnica, seguridad y usabilidad.

---

## 1. Cronograma Minuto a Minuto

| Bloque | Minutos | Foco | Recurso en Pantalla |
| :--- | :---: | :--- | :--- |
| **1. Problema y Propuesta de Valor** | `00:00 – 04:00` | Dolor del restaurante y promesa de GAMA FastStock | Slide 1–3 (Sin abrir aún el código) |
| **2. Actores y Beneficios por Rol** | `04:00 – 07:00` | Cómo gana cada perfil en el negocio | Slide 4 + Vista `/login` |
| **3. Demo en Vivo (Flujo E2E)** | `07:00 – 18:00` | Historia continua real sobre el sistema | App corriendo en vivo |
| **4. Arquitectura, Seguridad y QA** | `18:00 – 22:00` | Evidencia de ingeniería seria y pruebas | Slide 5–6 + Reporte QA / PHPUnit |
| **5. Cierre Comercial y Escalabilidad** | `22:00 – 24:00` | Impacto en costos y próximos pasos | Slide 7 |
| **6. Preguntas y Objeciones (Q&A)** | `24:00 – 30:00` | Respuestas directas ante dudas del cliente/jurado | App + Docs OpenAPI |

---

## 2. Guion Detallado por Bloques

### Bloque 1: Gancho, Problema y Propuesta de Valor (`00:00 – 04:00`)
- **No arranques hablando de Laravel ni de tablas.** Abre con el problema operativo:
  > *"En un restaurante de comidas rápidas, entre el 4% y el 10% del margen se pierde cada mes por tres causas invisibles: insumos vencidos en nevera que nadie vio a tiempo, quiebres de stock en hora pico y recetas cuyos costos reales nadie descuenta plato por plato."*
- **Presenta el producto en una frase:**
  > *"GAMA FastStock es un sistema web de control de inventarios diseñado específicamente para restaurantes: conecta compras, lotes perecederos, recetas estándar y Kardex en una sola operación atómica en tiempo real."*

### Bloque 2: Actores y Control de Acceso (`04:00 – 07:00`)
- Muestra la pantalla de acceso (`/login`) y explica los 3 roles reales:
  1. **Empleado (`mrojas`):** Registra consumo y prepara recetas sin riesgo de alterar catálogos ni borrar información.
  2. **Encargado de inventario (`jvargas`):** Recibe compras, controla lotes próximos a vencer y mantiene proveedores y recetas al día.
  3. **Administrador (`cmendoza`):** Supervisa valoración financiera, auditoría completa y administración de cuentas.

### Bloque 3: Demo en Vivo Orientada a Valor (`07:00 – 18:00`)
Sigue esta **historia continua** (no hagas clic aleatorio por el menú):

1. **Diagnóstico Inicial en el Dashboard (`/` — 2 min):**
   - Inicia sesión como `cmendoza` (`Admin123*`).
   - Señala los 4 KPIs reales: productos totales, ítems en **Bajo Stock**, **Agotados** (ej. Mayonesa cremosa en 0) y **Lotes por Vencer**.
   - Abre la campana de notificaciones para mostrar las alertas activas generadas automáticamente.
2. **Validación y Gestión de Catálogo (`/inventario` — 2 min):**
   - Filtra por estado `Bajo Stock` o `Agotado` para ubicar rápido qué falta comprar.
   - Abre el modal **Nuevo Producto**, intenta guardar vacío para demostrar las validaciones claras en español en cliente y servidor, y muestra la ficha técnica de un producto existente con sus lotes asociados.
3. **La Funcionalidad Estrella: Escandallo y Descuento Automático por Receta (`/recetas` — 3.5 min):**
   - Muestra cómo cada receta ya calcula **costo real de ingredientes vs. precio de venta y margen**.
   - Haz clic en **Preparar y Descontar del Inventario** sobre *Hamburguesa clásica*:
     - Primero digita `9999` porciones para enseñar cómo la vista previa alerta en rojo los ingredientes insuficientes y bloquea la operación sin corromper el stock.
     - Luego digita `2` porciones y confirma: muestra el *toast* de éxito y explica qué ocurrió por debajo (transacción atómica `DB::transaction`, descuento de cada ingrediente en `productos`, descuento **FEFO** del lote más próximo a vencer y registro automático en Kardex y Auditoría).
4. **Reposición desde Reportes y Trazabilidad (`/reportes` y `/movimientos` — 2 min):**
   - Entra a `/reportes`, muestra la valoración total del inventario en COP y la tabla de stock crítico.
   - Haz clic en **Reabastecer Ahora** sobre un producto en déficit para registrar una entrada inmediata en Kardex y exporta el CSV de stock crítico.
   - Muestra en `/reportes` o `/movimientos` el registro exacto en la **Bitácora de Auditoría** con fecha, usuario y detalle.
5. **Control de Seguridad RBAC en Vivo (`1.5 min`):**
   - Haz clic en **Salir**, inicia sesión con el botón de **Empleado (`mrojas`)** y entra a `/inventario` o `/usuarios`: demuestra que los botones de eliminación/edición de catálogo desaparecen y que la API bloquea con `403 Forbidden` cualquier intento no autorizado.

### Bloque 4: Respaldo Técnico, Seguridad y QA (`18:00 – 22:00`)
- **Arquitectura y Stack:** Laravel 10 (PHP 8.2), MySQL relacional con migraciones + soporte Liquibase, API REST v1 documentada en OpenAPI 3.0 y frontend desacoplado consumiendo JSON vía Bearer Tokens.
- **Seguridad Aplicada:**
  - Contraseñas cifradas con **Bcrypt** y tokens opacos de 64 caracteres almacenados como hash **SHA-256** con expiración de 8 horas.
  - Consultas 100% parametrizadas vía Eloquent ORM (protección contra Inyección SQL).
  - Principio de mínimo privilegio en MySQL (`app_inventario` limitado a operaciones DML, separado del usuario de migraciones).
- **Calidad Verificada:** Presenta el resultado real de las pruebas automatizadas (PHPUnit) y el informe de pruebas de usabilidad y correcciones de Sprint 4.

### Bloque 5: Cierre Comercial (`22:00 – 24:00`)
- Resume los **3 beneficios clave**: (1) reducción de mermas por alertas tempranas de lotes, (2) control exacto del costo por plato mediante recetas atómicas, (3) trazabilidad total por usuario y rol.
- Cierra abriendo espacio a preguntas del cliente/jurado.

---

## 3. Banco de Preguntas y Objeciones (24:00 – 30:00)

- **"¿Qué pasa si dos cajeros o cocineros preparan la última porción al mismo tiempo?"**
  - *Respuesta:* Usamos bloqueos pesimistas a nivel de fila (`lockForUpdate()`) dentro de transacciones `DB::transaction()`. El segundo proceso espera o recibe validación controlada de stock insuficiente (`422`), impidiendo existencias negativas.
- **"¿Qué ocurre si un empleado malintencionado intenta borrar productos usando Postman o la consola del navegador?"**
  - *Respuesta:* Ocultar botones en la interfaz es solo comodidad visual; la autorización real se ejecuta en el servidor mediante el middleware `EnsureRole` (`403 Forbidden`) y tokens revocables al instante.
- **"¿Por qué usar tokens propios con hash SHA-256 en vez de JWT sin estado?"**
  - *Respuesta:* En un restaurante con rotación de turnos, cuando un empleado termina su turno o pierde un dispositivo necesitamos revocar su sesión de forma **inmediata e irreversible** desde la base de datos (`/api/v1/auth/logout`), sin depender de infraestructura extra como listas negras en Redis.
- **"¿Cómo garantizan que los datos de prueba no dependan de internet o se pierdan en la presentación?"**
  - *Preparación previa:* Antes de iniciar la sustentación, resetea la base de datos con `php artisan migrate:fresh --seed`, verifica las credenciales de demostración y ten una grabación de respaldo de 2 minutos del flujo completo por si ocurre un corte de red externa.
