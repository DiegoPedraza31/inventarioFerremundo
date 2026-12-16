<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ferremundo · Sin base de datos</title><link rel="stylesheet" href="assets/estilos.css"></head>
<body class="solo"><main class="panel" style="max-width:640px;margin:60px auto">
<h2 class="titulo">No se pudo conectar a MySQL</h2>
<p>Revisa que WAMP esté encendido (ícono verde) y que los datos de <code>config.php</code> sean correctos.</p>
<p class="mut"><?= htmlspecialchars($errorDb ?? '', ENT_QUOTES, 'UTF-8') ?></p>
</main></body></html>
