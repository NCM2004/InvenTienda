# InvenTienda

Prototipo académico para el control básico de inventario y ventas de una tienda de barrio.

## Requisitos

- PHP 8 o superior
- Extensiones `PDO` y `PDO_SQLite` habilitadas

## Inicio local

Desde esta carpeta, inicia el servidor integrado de PHP:

```bash
php -S localhost:8000
```

Abre <http://localhost:8000>. La base `inventienda.sqlite` se crea automáticamente al iniciar.

Acceso inicial para demostración: `admin` / `admin123`. Cambia esta clave antes de usar información real.

## Archivos

- `index.php`: aplicación y reglas de inventario en PHP orientado a objetos.
- `docs/Manual_tecnico_InvenTienda.pdf`: manual técnico y código fuente completo.
- `docs/Manual_tecnico_InvenTienda.docx`: versión editable del manual.

## Alcance de esta versión

El prototipo implementa consulta y creación de productos, registro de entradas y ventas, control de existencias, alertas de stock/vencimiento y consulta de ventas recientes. La gestión completa de usuarios y roles, proveedores, edición de productos y exportación de reportes queda pendiente. La carpeta de entregas recibida no contenía el prototipo de la actividad 4; por eso esta versión se construyó a partir de los requisitos de la actividad 2 y debe cotejarse con aquel prototipo antes de presentarla como transcripción exacta.

No es un sistema listo para producción.
