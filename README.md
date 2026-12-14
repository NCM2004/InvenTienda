# InvenTienda

Prototipo web académico para apoyar el control de inventario y ventas de una tienda de barrio.

## Probar el prototipo

Cuando termine la publicación, estará disponible en: <https://ncm2004.github.io/InvenTienda/>

La aplicación trae productos de demostración y permite buscar, registrar productos, entradas, ventas, consultar alertas y exportar ventas o inventario a CSV. La información se guarda en el almacenamiento local del navegador, de modo que no se sincroniza entre dispositivos ni funciona como respaldo central.

## Archivos

- `index.html`: prototipo web interactivo, con clases JavaScript y almacenamiento local.
- `index.php`: versión académica PHP construida a partir de la formulación de actividad 2.
- `docs/Manual_tecnico_InvenTienda.pdf`: manual técnico y código fuente de la versión PHP.
- `docs/Manual_tecnico_InvenTienda.docx`: versión editable del manual.
- `.github/workflows/pages.yml`: publicación automática en GitHub Pages.

El código PHP se conserva para la entrega de implementación orientada a objetos. La versión web de GitHub Pages es un prototipo de navegador y no reemplaza el registro real de pruebas de aceptación con un representante de la tienda.

## Ejecución local de la versión PHP

Requiere PHP 8 o superior con las extensiones `PDO` y `PDO_SQLite` habilitadas. Ejecuta `php -S localhost:8000` desde esta carpeta y abre <http://localhost:8000>. El archivo `inventienda.sqlite` se crea automáticamente. Acceso de demostración: `admin` / `admin123`.

Ninguna de las dos versiones está lista para producción.
