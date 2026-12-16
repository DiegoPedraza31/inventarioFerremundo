# inventarioFerremundo

App web de inventario para Ferremundo, pensada para usarse con un lector de códigos de barras.

## Versión PHP + MySQL (WAMP)

La versión principal ahora es PHP con MySQL, con los colores de Ferremundo (azul rey, naranja y amarillo) y un menú lateral.

### Cómo abrirla

1. Enciende WAMP (ícono verde).
2. Abre <http://localhost:81/inventarioFerremundo/> (en este equipo Apache usa el puerto 81).
3. La primera vez la app crea sola la base de datos `ferremundo` y la tabla `productos`. Si prefieres crearlas a mano, ejecuta [`sql/esquema.sql`](sql/esquema.sql) en phpMyAdmin.

La conexión se configura en [`config.php`](config.php): por defecto `root` sin contraseña en `127.0.0.1:3306` (MySQL de WAMP). Para usar MariaDB de WAMP cambia el puerto a `3307`. Ahí también se ajusta cuántas unidades cuentan como "stock bajo" (5 por defecto).

### Qué hace

El menú lateral entra con una animación "reveal": se desliza y se descubre, y sus opciones aparecen una tras otra. La animación completa se ve una vez por sesión; al cambiar de vista solo se pinta la opción activa en naranja-amarillo. En computador el menú queda recogido como una franja de íconos con el logo reducido: al pasar el cursor (o al llegar con Tab) se extiende por encima del contenido y muestra los nombres; al elegir una opción vuelve a recogerse. En celular el menú se abre con el botón ☰. Si el sistema tiene activado "reducir movimiento", no hay animaciones.

Tiene tres vistas (`index.php?vista=consultar|agregar|salida`):

- **Consultar:** resumen (productos, unidades, stock bajo, valor del inventario), consulta por código con el lector, ficha del producto con ajustes (−1, +1 o cualquier cantidad), tabla del inventario con búsqueda, Editar, Eliminar y Exportar CSV.
- **Agregar:** el campo Categoría tiene un selector propio con las categorías existentes (y cuántos productos tiene cada una) y la opción "+ Crear categoría". Las categorías se guardan en la tabla `categorias`; no se repiten aunque cambien mayúsculas o tildes. Entrada de mercancía (código + cantidad) para productos que ya existen; formulario de producto nuevo (código, nombre, categoría, precio con IVA, stock y descripción); Importar CSV con resumen antes de guardar; tabla de entradas de hoy.
- **Salida de productos:** código + cantidad para descontar del stock (nunca lo deja por debajo de 0); tabla de salidas de hoy.

En las tres vistas el lector funciona aunque el cursor no esté en la caja. Si consultas un código que no existe, la app se queda en Consultar, muestra "Producto no registrado" y ofrece un botón para crearlo.

**Sonidos:** un pitido corto al consultar un producto, dos tonos que suben al agregar o hacer una entrada, dos tonos que bajan al hacer una salida y un tono grave doble cuando el código no existe o no hay stock suficiente. Los formularios se envían sin recargar la página, así el sonido suena siempre (el navegador solo permite audio después del primer clic o tecla en la página). Las entradas, salidas y ajustes quedan guardados en la tabla `movimientos`. Los precios aceptan `28500`, `28.500` o `1.500,50`.

### Usarla desde el celular

1. El celular debe estar en el mismo wifi que el computador.
2. Entra a `http://IP-DEL-PC:81/inventarioFerremundo/` (la IP se ve con `ipconfig`, por ejemplo `192.168.3.115`).
3. En Consultar, Agregar o Salida toca **📷 Capturar producto**: se abre la cámara, tomas la foto al código de barras y la app lo lee y hace lo mismo que la pistola.

Para que el celular pueda entrar, WAMP tiene en `bin/apache/apache2.4.65/conf/extra/httpd-vhosts.conf` un bloque que abre solo esta carpeta a la red local (192.168.x.x, 10.x.x.x, 172.16–31.x.x), y el Firewall de Windows debe permitir el puerto 81 en redes privadas. El archivo `.htaccess` del proyecto bloquea desde el navegador `.git`, `includes`, `sql`, `pruebas`, `config.php` y el README.

La lectura de la foto usa el lector de códigos del navegador cuando está disponible (Chrome solo lo activa en páginas https). Si no está, como al entrar por `http://IP:81`, usa la librería ZXing guardada en `assets/js/zxing.min.js` (`@zxing/library` 0.21.3, licencia Apache-2.0): reduce la foto a 1280 px y, si no lee, la prueba girada 90°. Lee EAN-13, EAN-8, UPC-A, UPC-E, Code 128, Code 39 y QR.

### Archivos

- `index.php`: acciones (consultar, entrada, salida, agregar, editar, eliminar, ajustar, importar) y elección de la vista.
- `exportar.php`: descarga del CSV.
- `config.php`: datos de conexión, stock bajo y zona horaria.
- `includes/`: conexión (`db.php`), consultas (`productos.php`), utilidades (`funciones.php`), plantilla con el menú (`layout.php`) y las vistas en `includes/vistas/`.
- `assets/estilos.css`, `assets/app.js`: estilos, animaciones y la parte de JavaScript (lector, menú en celular, diálogo de edición).
- `sql/esquema.sql`: tablas `productos`, `movimientos` y `categorias`.
- `img/logo.png`: logo del menú.

## Versión anterior (Artifact de Claude)

La versión original sigue en un solo archivo: [`inventario.html`](inventario.html). Lo que sigue describe esa versión.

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
