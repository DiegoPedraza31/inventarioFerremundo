# Pruebas de guardado

Prueban `inventario.html` en Chrome con una base de datos simulada (`mock-db.js`) que aplica las mismas reglas de ids que la base de datos de los Artifacts de Claude.

Cubren: crear productos (incluye códigos con espacio, `/`, `.` y tildes), buscar por código con teclado + Enter, escaneo con el foco fuera de la caja, +1, modos entrada y salida, editar, buscar en la lista y borrar.

```
npm install playwright && npx playwright install chromium
node pruebas/guardado.test.mjs inventario.html
```

Cada línea sale como PASS o FAIL. Para usar un Chrome ya instalado: `CHROME=/ruta/a/chrome node pruebas/guardado.test.mjs inventario.html`.
