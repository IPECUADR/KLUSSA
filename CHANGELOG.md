# Historial de cambios de KLUSSA

## Versión 4.0.0

**Fecha de actualización:** 29 de julio de 2026

### Cambios solicitados

- Se habilitó el filtrado por clasificación RHOMB en los módulos de residuos peligrosos, residuos no peligrosos y consumo de combustible.
- Se habilitó el filtrado de la información correspondiente al consumo de agua de perforación.
- Se incorporaron sumatorias en los módulos de agua de sedes, aditivos y energía.
- Se habilitó la edición de los registros iniciales y periódicos en los módulos requeridos.
- Se aplicaron restricciones de acceso para la creación y modificación de datos maestros.
- Se restringió la creación y modificación de gestores y aditivos según los permisos del usuario.
- Se ordenaron los datos de las listas desplegables para facilitar su búsqueda y selección.
- Se ubicaron los valores totales y las sumatorias en la parte superior de las tablas para mejorar su visualización.
- Se corrigió el módulo de aditivos que presentaba una página en blanco.
- Se restableció la visualización y el registro de información en el módulo de aditivos.
- Se bloqueó la modificación de unidades en aditivos después de registrar una cantidad en kilogramos o litros.
- Se ordenó la información por fecha y proyecto en los módulos correspondientes.
- Se incorporó el cuadro de comentarios en el módulo de consumo de agua.
- Se configuró la protección de las cantidades registradas en el módulo de aditivos.
- Se habilitó la descarga de un consolidado general de los indicadores HSE.

### Cambios adicionales fuera de la petición

- Se creó el Consolidado General HSE con filtros por año, período y proyecto.
- Se incorporó una vista de resumen general de los indicadores ambientales.
- Se separaron las cantidades del resumen por unidad de medida:
  - Kilogramos.
  - Toneladas.
  - Metros cúbicos.
  - Litros.
  - Galones.
  - Kilovatios-hora.
- Se agregó la indicación `NO APLICA` cuando una unidad de medida no corresponde a un indicador.
- Se creó la exportación del Consolidado General HSE en formato Excel.
- Se agregaron al archivo Excel las siguientes hojas:
  - Resumen General.
  - Residuos Peligrosos.
  - Residuos No Peligrosos.
  - Agua Sedes.
  - Agua Perforación.
  - Energía.
  - Aditivos.
  - Combustible.
- Se incorporaron totales y cantidades de registros en las hojas del consolidado.
- Se agregaron encabezados institucionales, bordes, filtros automáticos y formatos numéricos.
- Se configuraron paneles inmovilizados y ajustes de texto para facilitar la revisión de los registros.
- Se configuró la orientación horizontal y el ajuste al ancho de página para la impresión.
- Se actualizó el nombre visible de Agua Pozos a Agua Perforación.
- Se actualizó el nombre de Agua Perforación en la pantalla principal, el módulo, el consolidado web y el consolidado Excel.
- Se corrigió la exportación del campo CRETIB en el Excel de residuos peligrosos.
- Se protegió la exportación frente a registros que no contienen la clave CRETIB.
- Se eliminó la columna visual Máquina de la tabla de consumo de combustible.
- Se mantuvo la máquina como dato interno para el registro, los filtros y la obtención de la serie.
- Se corrigió la alineación de las columnas de la tabla de consumo de combustible.
- Se actualizó la versión visible del sistema de 3.0.0 a 4.0.0.

### Validaciones realizadas

- Se validó la sintaxis de los archivos PHP modificados.
- Se comprobó la generación y descarga del Consolidado General HSE.
- Se verificó la creación de las ocho hojas del archivo Excel.
- Se revisaron los registros, totales y unidades de medida del resumen general.
- Se comprobaron los filtros por año, período y proyecto.
- Se verificó la visualización de Agua Perforación en las secciones actualizadas.
- Se comprobó la exportación del campo CRETIB.
- Se revisó la alineación de la tabla de consumo de combustible después de eliminar la columna Máquina.
- Se verificó la actualización visible de la versión 4.0.0.