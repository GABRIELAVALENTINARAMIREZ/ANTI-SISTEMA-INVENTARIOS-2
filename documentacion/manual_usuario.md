# Manual de Usuario — Sistema de Inventarios GAMA (FastStock)

**Versión:** 4.0 (Sprint 4)  
**Dirigido a:** Administradores, Encargados de Inventario y Empleados de Cocina / Barra  

---

## 1. Inicio de Sesión y Roles de Acceso

1. Ingresa al sistema en `http://localhost:8000` (o la URL asignada tras el despliegue).
2. Haz clic en **Iniciar Sesión** en la esquina superior derecha (o navega a `/login`).
3. Ingresa tu **usuario o correo** y tu **contraseña**.

### Capacidades por Rol
- **Administrador (`cmendoza`):** Control total del sistema (crear, editar y eliminar en Inventario, Categorías, Proveedores, Lotes, Recetas, Movimientos, Reportes, Auditoría y gestión de Usuarios).
- **Encargado de inventario (`jvargas`):** Creación y edición de insumos, categorías, proveedores, lotes, recetas, registro de entradas/salidas/bajas de lotes y consulta de auditoría. No puede eliminar registros históricos.
- **Empleado (`mrojas`):** Consulta de inventario, recetas y lotes, registro de consumo operativo en Kardex y preparación de recetas con descuento automático.

---

## 2. Flujo Diario de Operación

### 2.1 Dashboard (`/`)
- Visualiza de un vistazo: **Total Productos**, **Bajo Stock**, **Agotados** y **Lotes por Vencer (próximos 5 días)**.
- Revisa los **Movimientos Recientes de Kardex** y las **Notificaciones del Sistema** (puedes marcarlas como leídas con el botón **Leída** o desde la campana en la barra superior).

### 2.2 Catálogo de Inventario (`/inventario`)
- **Buscar y filtrar:** Usa la barra superior para filtrar por nombre/código, categoría o estado (`Disponible`, `Bajo Stock`, `Agotado`).
- **Crear / Editar producto:** Haz clic en **Nuevo** (o ícono lápiz), completa código SKU, nombre, categoría, proveedor, ubicación, stock, unidad de medida, stock mínimo y precio de compra.
- **Ver Ficha Técnica:** El ícono de ojo muestra proveedor, ubicación y lotes vigentes asociados al producto.

### 2.3 Categorías (`/categorias`) y Proveedores (`/proveedores`)
- Organiza tus familias de insumos con ícono y color identificativo.
- Registra proveedores con su NIT, teléfono, correo, dirección y lista de suministros frecuentes separados por coma.

### 2.4 Movimientos de Kardex (`/movimientos`)
- Haz clic en **Registrar Movimiento**.
- Selecciona **Entrada (+ Stock)** (Compra a proveedor, Ajuste positivo, Devolución) o **Salida (- Stock)** (Consumo operativo, Venta / Receta, Pérdida / Desperdicio).
- Agrega uno o varios productos en la tabla dinámica; el costo unitario se precarga y el total COP se calcula automáticamente.
- El sistema valida existencias suficientes antes de procesar cualquier salida.

### 2.5 Recetas y Descuento Automático (`/recetas`)
- Cada tarjeta muestra precio de venta, **costo estimado de ingredientes** y **margen**.
- Para registrar ventas o producción de cocina, haz clic en **Preparar y Descontar del Inventario**:
  1. Indica cuántas porciones vas a preparar.
  2. Revisa en la tabla previa el consumo calculado vs. disponible (en rojo si falta algún ingrediente).
  3. Confirma para descontar stock, aplicar rebaja FEFO en lotes vigentes y generar automáticamente el movimiento y la auditoría.

### 2.6 Lotes y Vencimientos (`/lotes`)
- Registra nuevos lotes especificando fecha de ingreso y vencimiento (el sistema valida que el vencimiento no sea anterior al ingreso).
- Filtra por **Vigentes**, **Próximos a Vencer**, **Vencidos** o **Dados de baja**.
- Usa el botón **Dar de baja** (ícono de archivo) para retirar lotes vencidos o dañados y descontar la merma en Kardex.

### 2.7 Reportes y Auditoría (`/reportes`)
- Consulta la valoración total del inventario en COP y la lista de insumos bajo stock mínimo.
- Usa **Reabastecer Ahora** para abrir una orden de compra rápida prellenada con la cantidad sugerida.
- Descarga el listado de stock crítico con **Exportar Stock Crítico (CSV)**.
- Revisa la **Bitácora de Auditoría** con trazabilidad completa de usuario, acción y fecha.
