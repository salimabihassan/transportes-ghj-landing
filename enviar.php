<?php
// Endpoint público de cotización. Los datos se envían únicamente al correo de la empresa.
declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function responder(int $codigo, bool $ok): void
{
    http_response_code($codigo);
    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') !== false) {
        header('Content-Type: text/html; charset=utf-8');
        $texto = $ok
            ? '¡Gracias! Recibimos tu solicitud y te contactaremos pronto.'
            : 'No pudimos enviar tu solicitud. Escríbenos por WhatsApp al +56 9 6777 8535 o a g.vasquez@transportesghj.cl.';
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Transportes G&amp;HJ SpA.</title></head><body><p>' . $texto . '</p><p><a href="./">Volver al sitio</a></p></body></html>';
    } else {
        echo json_encode(['ok' => $ok]);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responder(405, false);
}
if (strtolower((string) ($_SERVER['HTTPS'] ?? '')) !== 'on'
    || strcasecmp((string) ($_SERVER['HTTP_HOST'] ?? ''), 'transportesghj.cl') !== 0) {
    responder(403, false);
}

// El formulario es público: esto bloquea orígenes ajenos del navegador, no autentica clientes.
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origen !== '' && $origen !== 'https://transportesghj.cl') {
    responder(403, false);
}
if (in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '', ['cross-site', 'same-site'], true)) {
    responder(403, false);
}
if ($origen === '' && !empty($_SERVER['HTTP_REFERER'])) {
    $ref = parse_url($_SERVER['HTTP_REFERER']);
    if (!is_array($ref) || ($ref['scheme'] ?? '') !== 'https'
        || strcasecmp($ref['host'] ?? '', 'transportesghj.cl') !== 0
        || (isset($ref['port']) && $ref['port'] !== 443)
        || isset($ref['user']) || isset($ref['pass'])) {
        responder(403, false);
    }
}

$maxBody = 65536;
$longitud = $_SERVER['CONTENT_LENGTH'] ?? '';
if (!is_string($longitud) || !ctype_digit($longitud)) {
    responder(411, false);
}
if ((float) $longitud > $maxBody) {
    responder(413, false);
}
$tipo = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
if ($tipo !== 'application/x-www-form-urlencoded') {
    responder(415, false);
}
// Se analiza el cuerpo original: no se aceptan parámetros duplicados o nombres alterados por PHP.
$cuerpoRaw = file_get_contents('php://input', false, null, 0, $maxBody + 1);
if ($cuerpoRaw === false || strlen($cuerpoRaw) > $maxBody) {
    responder(413, false);
}
if (strlen($cuerpoRaw) !== (int) $longitud) {
    responder(400, false);
}

$campos = [
    'nombre' => ['Nombre', 150],
    'empresa' => ['Empresa', 150],
    'correo' => ['Correo electrónico', 200],
    'telefono' => ['Teléfono', 50],
    'servicio' => ['Tipo de servicio', 100],
    'mensaje' => ['Detalle', 5000],
];
$permitidos = array_merge(array_keys($campos), ['sitio_web']);
$entrada = [];
foreach (explode('&', $cuerpoRaw) as $par) {
    if ($par === '') continue;
    if (preg_match('/%(?![0-9a-f]{2})/i', $par)) responder(422, false);
    $partes = explode('=', $par, 2);
    if (count($partes) !== 2) responder(422, false);
    $clave = urldecode($partes[0]);
    if (!in_array($clave, $permitidos, true) || array_key_exists($clave, $entrada)) {
        responder(422, false);
    }
    $entrada[$clave] = urldecode($partes[1]);
}
if (($entrada['sitio_web'] ?? '') !== '') {
    responder(200, true); // Respuesta discreta: no se envía correo.
}

$datos = [];
foreach ($campos as $campo => $regla) {
    $valor = $entrada[$campo] ?? '';
    if (strlen($valor) > $regla[1] * 4 || !preg_match('//u', $valor)
        || preg_match_all('/./us', $valor) > $regla[1]) {
        responder(422, false);
    }
    // Se permiten saltos de línea y tabulaciones únicamente en el detalle.
    $controles = $campo === 'mensaje'
        ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/'
        : '/[\x00-\x1F\x7F]/';
    if (preg_match($controles, $valor)) responder(422, false);
    $datos[$campo] = trim($valor);
}
if ($datos['nombre'] === '' || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
    responder(422, false);
}
$servicios = [
    '', 'Transporte de carga', 'Contenedores y carga suelta', 'Embalaje de cargas especiales',
    'Equipos y maquinaria', 'Apoyo logístico', 'Etiquetas para carga peligrosa', 'Almacenaje',
    'Otro requerimiento',
];
if (!in_array($datos['servicio'], $servicios, true)) responder(422, false);

// Un solo registro acotado y protegido por bloqueo exclusivo, fuera de la raíz web.
// Retorna null si no se pudo garantizar el control; nunca se envía correo en ese caso.
function dentroDelLimite(string $ip): ?bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return null;
    $directorio = rtrim(sys_get_temp_dir(), '/\\') . '/ghj-cotizacion-' . hash('sha256', __DIR__);
    if (!is_dir($directorio) && !@mkdir($directorio, 0700) && !is_dir($directorio)) return null;
    if (is_link($directorio) || !is_dir($directorio)) return null;
    $archivo = $directorio . '/eventos.json';
    if (is_link($archivo)) return null;
    $f = @fopen($archivo, 'c+b');
    if ($f === false) return null;
    try {
        if (!@flock($f, LOCK_EX)) return null;
        $stat = fstat($f);
        if (!$stat || ($stat['mode'] & 0170000) !== 0100000 || $stat['size'] > 32768) return null;
        @chmod($archivo, 0600);
        $raw = stream_get_contents($f, 32769);
        if ($raw === false || strlen($raw) !== $stat['size']) return null;
        $eventos = $raw === '' ? [] : json_decode($raw, true);
        if (!is_array($eventos) || !array_is_list($eventos) || count($eventos) > 60) return null;
        $ahora = time();
        $clave = hash('sha256', __DIR__ . '|' . $ip);
        $vigentes = [];
        $porIp = 0;
        foreach ($eventos as $e) {
            if (!is_array($e) || !isset($e['t'], $e['ip']) || !is_int($e['t'])
                || !is_string($e['ip']) || !preg_match('/^[a-f0-9]{64}$/D', $e['ip'])
                || $e['t'] > $ahora) return null;
            if ($e['t'] <= $ahora - 3600) continue;
            $vigentes[] = $e;
            if ($e['ip'] === $clave && $e['t'] > $ahora - 600) $porIp++;
        }
        if ($porIp >= 5 || count($vigentes) >= 60) return false;
        $vigentes[] = ['t' => $ahora, 'ip' => $clave];
        $nuevo = json_encode($vigentes);
        if ($nuevo === false || !rewind($f) || fwrite($f, $nuevo) !== strlen($nuevo)
            || !ftruncate($f, strlen($nuevo)) || !fflush($f)) return null;
        return true;
    } finally {
        fclose($f);
    }
}
$limite = dentroDelLimite($_SERVER['REMOTE_ADDR'] ?? '');
if ($limite === null) {
    error_log('GHJ: no fue posible verificar el límite de cotizaciones.');
    header('Retry-After: 60');
    responder(503, false);
}
if (!$limite) {
    header('Retry-After: 3600');
    responder(429, false);
}

$destino = 'g.vasquez@transportesghj.cl';
$remitente = 'g.vasquez@transportesghj.cl';
$lineas = ['Nueva solicitud de cotización desde transportesghj.cl', ''];
foreach ($campos as $campo => $regla) {
    if ($datos[$campo] !== '') $lineas[] = $regla[0] . ': ' . $datos[$campo];
}
$lineas[] = '';
$lineas[] = 'Para contestarle al cliente, responde este correo.';
$asunto = '=?UTF-8?B?' . base64_encode('Nueva solicitud de cotización') . '?=';
$encabezados = implode("\r\n", [
    'From: "Web Transportes G&HJ" <' . $remitente . '>',
    'Reply-To: ' . $datos['correo'],
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: base64',
]);
$cuerpo = chunk_split(base64_encode(implode("\r\n", $lineas)));
try {
    $enviado = @mail($destino, $asunto, $cuerpo, $encabezados, '-f' . $remitente);
} catch (Throwable $e) {
    $enviado = false;
}
if (!$enviado) error_log('GHJ: no fue posible entregar una cotización al servidor de correo.');
responder($enviado ? 200 : 503, $enviado);
