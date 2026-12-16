<?php
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// $ 28.500 (pesos colombianos, sin decimales si no hacen falta)
function dinero($n): string
{
    $n = (float)$n;
    $dec = fmod($n, 1) == 0 ? 0 : 2;
    return "$\u{00A0}" . number_format($n, $dec, ',', '.');
}

function numero($n): string
{
    return number_format((float)$n, 0, ',', '.');
}

// Acepta 1500 · 1.500 · 1,500.50 · 1.500,50 · $ 2.000. Devuelve null si no es un número.
function leer_numero($v): ?float
{
    $t = preg_replace('/[\s$]/u', '', (string)$v);
    if ($t === '') return 0.0;
    $lc = strrpos($t, ',');
    $ld = strrpos($t, '.');
    if ($lc !== false && $ld !== false) {
        $t = $lc > $ld ? str_replace(',', '.', str_replace('.', '', $t)) : str_replace(',', '', $t);
    } elseif ($lc !== false) {
        $t = preg_match('/^-?\d{1,3}(,\d{3})+$/', $t) ? str_replace(',', '', $t) : str_replace(',', '.', $t);
    } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $t)) {
        $t = str_replace('.', '', $t);
    }
    return preg_match('/^-?\d*\.?\d+$/', $t) ? (float)$t : null;
}

function fecha_larga(): string
{
    $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    return $dias[date('w')] . ', ' . date('j') . ' de ' . $meses[date('n') - 1] . ' de ' . date('Y');
}

// Mensajes que sobreviven a una redirección
function aviso(string $texto, string $tipo = 'ok', ?string $son = null): void
{
    $_SESSION['aviso'] = ['texto' => $texto, 'tipo' => $tipo];
    sonido($son ?? ($tipo === 'error' ? 'error' : 'ok'));
}

// Sonido que la página reproduce al cargar: consulta, entrada, salida, ok o error
function sonido(string $tipo): void
{
    $_SESSION['sonido'] = $tipo;
}

function tomar_sonido(): ?string
{
    $s = $_SESSION['sonido'] ?? null;
    unset($_SESSION['sonido']);
    return $s;
}

function tomar_aviso(): ?array
{
    $a = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $a;
}

function token(): string
{
    return $_SESSION['token'] ??= bin2hex(random_bytes(16));
}

function verificar_token(): void
{
    if (!hash_equals(token(), (string)($_POST['token'] ?? ''))) {
        http_response_code(400);
        exit('La página caducó. Vuelve atrás y recarga.');
    }
}

function volver(array $params = []): never
{
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    $q = $params ? '?' . http_build_query($params) : '';
    header('Location: index.php' . $q, true, 303);
    exit;
}

// Campos ocultos de todo formulario POST: token, acción, vista y extras
function ocultos(string $accion, array $extra = []): string
{
    global $vista;
    $campos = ['token' => token(), 'accion' => $accion, 'vista' => $vista] + $extra;
    $html = '';
    foreach ($campos as $k => $v) $html .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $html;
}

function hora($fecha): string
{
    return date('g:i a', strtotime((string)$fecha));
}
