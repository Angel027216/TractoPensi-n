# Instalación rápida

## Base de datos

1. Crea y selecciona una base de datos vacía en MySQL 8.0.30.
2. Importa `bases de datos/base.sql`.
3. Configura la conexión de la aplicación para usar esa base.

`base.sql` es el esquema canónico de una instalación nueva. Incluye las tablas
activas de la aplicación, la columna `camiones.foto`, el historial
`pagos_pensionados`, Control diario y los catálogos predeterminados de tarifas,
roles y materiales. Los pagos conservan el vencimiento anterior y los datos de
cancelación; también muestran el estado mensual calculado. Conserva las tablas
activas `espacios` y `terrenos`, pero no contiene usuarios, camiones ni
movimientos de la base de origen.

No importes `base.sql` sobre una base existente con datos: crea el esquema
completo y no es una migración. La base activa del proyecto ya tiene aplicados
los cambios de fotos y pagos.
