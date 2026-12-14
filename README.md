# InvenTienda

Prototipo académico para apoyar el control básico de inventario y ventas de una tienda de barrio.

## Prototipo publicado

La versión de navegador está disponible en [GitHub Pages](https://ncm2004.github.io/InvenTienda/). Permite buscar productos, registrar entradas y ventas, consultar alertas y exportar inventario o ventas a CSV. Sus datos se guardan en el almacenamiento local del navegador y no se sincronizan entre dispositivos.

## Archivos

- `index.html`: prototipo visual de la actividad 4, con almacenamiento local.
- `index.php`: implementación académica en PHP orientado a objetos, con SQLite y exportación CSV.
- `docs/Manual_tecnico_InvenTienda.pdf`: manual actualizado, con historias de usuario, revisión funcional y código fuente.
- `docs/Manual_tecnico_InvenTienda.docx`: versión editable del manual.
- `.github/workflows/pages.yml`: flujo de publicación del prototipo de navegador.

## Ejecución local de la versión PHP

Requiere PHP 8 o superior con las extensiones `PDO` y `PDO_SQLite` habilitadas. Ejecuta `php -S localhost:8000` desde esta carpeta y abre <http://localhost:8000>. El archivo `inventienda.sqlite` se crea automáticamente. Acceso inicial de demostración: `admin` / `admin123`; cámbialo antes de usar información real.

La versión PHP guarda datos en SQLite y no comparte información automáticamente con el prototipo HTML. La gestión completa de usuarios, proveedores y edición de productos está pendiente. La validación con una persona representante de la tienda también está pendiente; el manual incluye las tareas y criterios para realizarla. Ninguna versión está lista para producción.
