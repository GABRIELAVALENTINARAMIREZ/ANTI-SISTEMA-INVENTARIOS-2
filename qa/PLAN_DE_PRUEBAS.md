# Plan de Aseguramiento de Calidad y Pruebas Funcionales - Sprint 4
## Sistema de Gestión de Inventarios GAMA (FastStock)

**Versión:** 4.0 (Cierre Sprint 4)  
**Entorno de Ejecución:** Windows 10/11, PHP 8.2.12 (XAMPP), MySQL / MariaDB 10.4, Laravel 10  
**Herramientas:** PHPUnit 10.5, Laravel HTTP Tests, Inspección de Código & Validación HTTP en Vivo  

---

## 1. Objetivos de Pruebas Funcionales (Separados de Usabilidad)
Las pruebas funcionales validan **exactitud técnica, persistencia, reglas de negocio y seguridad**:
1. Autenticación Bearer, expiración/revocación y hash criptográfico (Bcrypt + SHA-256).
2. Autorización RBAC estricta en endpoints (`Administrador`, `Encargado de inventario`, `Empleado`).
3. Ciclos CRUD completos y validaciones servidor (`422`) e integridad referencial (`409`).
4. Lógica transaccional de negocio: movimientos atómicos Kardex con rollback ante stock insuficiente, preparación de recetas con descuento FEFO en lotes, bajas de lotes, auditoría y alertas automáticas.
5. Carga integral de todas las rutas web (`/`, `/login`, `/inventario`, `/categorias`, `/proveedores`, `/movimientos`, `/recetas`, `/lotes`, `/reportes`, `/usuarios`) y presencia de formularios, modales e integración JS (`/js/gama-api.js`).

---

## 2. Cobertura de Pruebas Automatizadas (28 Pruebas / 273 Aserciones)

| Suite | Pruebas | Cobertura Principal |
| :--- | :---: | :--- |
| `AuthApiTest` | 7 | Login exitoso, rechazo clave inválida (401), acceso sin token (401), consulta perfil, logout con revocación, registro público con política segura y flujo completo de recuperación/restablecimiento de contraseña |
| `RbacApiTest` | 3 | Permisos diferenciados Empleado (403 crear), Encargado (403 eliminar), Administrador (200) |
| `ProductCrudApiTest` | 3 | Validaciones 422, ciclo CRUD completo, protección 409 en productos con movimientos |
| `MovementApiTest` | 4 | Entradas múltiples por producto, rechazo salidas duplicadas superando stock, descuentos decimales, cantidades `<= 0` |
| `FullBusinessFlowIntegrationTest` | 7 | CRUD Categorías + 409; CRUD Proveedores + validación email/NIT; Movimientos atómicos + rollback + auditoría + alertas; Recetas CRUD + preparación FEFO + rollback; Lotes fechas + baja; Usuarios CRUD + RBAC + login nueva cuenta; Dashboard, ubicaciones, auditoría y errores 404/405 controlados |
| `WebFrontendIntegrationTest` | 2 | HTTP 200 en las 10 vistas web, inclusión de CSS/JS y verificación de modales/formularios |
| `UserModelTest` | 2 | `tieneRol()` y almacenamiento SHA-256 en `personal_access_tokens` |

---

## 3. Criterio de Aceptación Funcional
- **100% de pruebas en PHPUnit aprobadas (`28 tests, 273 assertions`)** después de la última corrección aplicada.
- Cero errores HTTP 500 o exposición de trazas SQL ante entradas maliciosas o rutas inexistentes.
