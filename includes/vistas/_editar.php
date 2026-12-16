<dialog id="dlgEditar">
  <form method="post" autocomplete="off">
    <h2 class="titulo">Editar producto</h2>
    <?= ocultos('editar', ['id' => '', 'q' => $q, 'ver' => $actual['codigo'] ?? '']) ?>
    <label>Código<input name="codigo" required maxlength="64"></label>
    <label>Nombre<input name="nombre" required maxlength="200"></label>
    <label>Categoría<input name="categoria" maxlength="100" list="categorias"></label>
    <label>Descripción<textarea name="descripcion" rows="2"></textarea></label>
    <div class="dos">
      <label>Precio (IVA incl.)<input name="precio" inputmode="decimal" required pattern="\s*\$?\s*[0-9][0-9.,]*\s*" title="Escribe el precio, por ejemplo 28500 o 28.500"></label>
      <label>Stock<input name="stock" inputmode="numeric"></label>
    </div>
    <div class="fila fin">
      <button type="button" class="cerrar">Cancelar</button>
      <button class="pri">Guardar</button>
    </div>
  </form>
</dialog>
