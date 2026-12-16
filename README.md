# inventarioFerremundo

App web de inventario para Ferremundo, pensada para usarse con un lector de códigos de barras. Todo está en un solo archivo: [`inventario.html`](inventario.html).

## Qué hace

- **Escanear y consultar:** al escanear un código se muestra el producto con su nombre, descripción, valor unitario y unidades en stock.
- **Crear productos:** si el código no existe, la app avisa con un pitido y ofrece crear el producto con ese código ya escrito.
- **Tres modos de escaneo:**
  - **Consultar:** solo muestra el producto.
  - **Entrada +1:** cada escaneo suma una unidad. Si el código no existe, abre el formulario de producto nuevo.
  - **Salida −1:** cada escaneo resta una unidad.
- **Ajustes manuales:** botones −1 / +1 y "Ajustar cantidad…" para sumar o restar cualquier cantidad (por ejemplo `12` o `-5`).
- **Editar y eliminar** productos (eliminar pide confirmar pulsando dos veces).
- **Lista de productos** ordenada por nombre, con búsqueda por nombre o código. Los productos con 3 unidades o menos se marcan en rojo.
- **Resumen arriba:** número de productos, unidades totales y valor total del inventario (stock × valor unitario), en formato de pesos colombianos.
- **Exportar CSV:** descarga un archivo `inventario-AAAA-MM-DD.csv` con las columnas `codigo, nombre, descripcion, valor, unidades` (UTF-8, se abre bien en Excel y Google Sheets).
- **Importar CSV** para carga masiva. La primera fila debe tener los encabezados; se aceptan `codigo`, `nombre`, `descripcion`, `valor` (o `precio`) y `unidades` (o `stock`), separados por coma, punto y coma o tabulador. Antes de guardar, la app muestra un resumen:
  - **Nuevos:** códigos que no están en el inventario; se crean.
  - **Ya existen:** códigos que ya están en el inventario; puedes **omitirlos** (opción por defecto) o **actualizarlos** con los datos del CSV.
  - **Repetidos en el archivo:** si un código aparece más de una vez, solo se usa la primera fila.
  - **Con errores:** filas sin código o nombre, o con valor o unidades no válidos; no se importan.
  - Los valores aceptan formatos como `1500`, `1.500`, `1.500,50` o `$ 2.000`.
- Modo claro y oscuro automático según el sistema.

## Dónde se guardan los datos

La app guarda el inventario con la base de datos de los Artifacts de Claude (`window.claude.use('db')`), y se sincroniza en vivo entre los dispositivos donde esté abierta. Por eso **debe abrirse como Artifact en claude.ai** con la sesión iniciada.

Si abres `inventario.html` directamente en el navegador (doble clic o GitHub Pages), la interfaz carga pero muestra "No hay acceso a la base de datos" y no guarda nada. Para usarla fuera de claude.ai habría que cambiar la sección `Connect` / `Data` del script por otro almacenamiento (por ejemplo `localStorage` o Firebase).

## Cómo conectar el lector de códigos de barras

Los lectores USB y Bluetooth comunes funcionan **como un teclado**: al leer un código "escriben" los números muy rápido y al final pulsan **Enter**. La app no necesita drivers ni configuración especial.

### Lector USB

1. Conecta el lector a un puerto USB del computador.
2. Espera unos segundos a que el sistema lo reconozca como teclado (no hay que instalar nada).
3. Abre la app y escanea un código.

### Lector Bluetooth

1. Pon el lector en modo de emparejamiento (revisa el manual; normalmente es mantener pulsado el gatillo o escanear un código de "Pairing" que viene en el manual).
2. Asegúrate de que esté en modo **HID / teclado** (a veces se llama "HID mode" o "Keyboard mode"). Si está en modo SPP o serial, no funcionará con la app; el manual trae un código para cambiarlo.
3. Empareja desde la configuración Bluetooth del computador, tablet o celular. Aparecerá como un teclado.
4. Abre la app y escanea un código.

### Comprobar que funciona

Abre el Bloc de notas (o cualquier editor de texto) y escanea un producto. Debe aparecer el número del código y el cursor debe bajar a la línea siguiente. Si es así, el lector está listo.

### Consejos

- **No hace falta hacer clic en la caja de código:** la app detecta el escaneo aunque el cursor no esté ahí (reconoce la escritura rápida que termina en Enter). Solo no lo detecta si estás escribiendo en otro campo, como la búsqueda de la lista.
- **Si el código no termina con Enter**, el lector no tiene activado el sufijo "CR" o "Enter". Escanea el código de configuración "Add CR suffix" / "Enter" de su manual.
- **Si aparecen letras o símbolos raros** en vez de números, el lector está configurado con otra distribución de teclado. Configúralo como teclado de Estados Unidos o Español según tu sistema, usando los códigos de su manual.
- **En celular o tablet con lector Bluetooth**, el teclado en pantalla puede ocultarse al conectar el lector; es normal.
- **También se puede escribir el código a mano** en la caja y pulsar "Buscar".

## Uso rápido

1. Elige el modo: **Consultar**, **Entrada +1** o **Salida −1**.
2. Escanea el producto.
3. Si no existe, llena nombre, descripción, valor y stock, y pulsa **Guardar**. Dentro del formulario, un escaneo en el campo de código salta al campo de nombre en vez de guardar.
4. Haz clic en cualquier fila de la lista para ver ese producto arriba.
