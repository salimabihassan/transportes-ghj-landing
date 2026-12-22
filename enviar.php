<?php
// Recibe el formulario de cotización y lo envía al correo de la empresa.
$destino = 'g.vasquez@transportesghj.cl';
// El remitente debe ser del mismo dominio para que el correo no caiga en spam.
$remitente = 'g.vasquez@transportesghj.cl';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function responder($codigo, $ok)
{
    http_response_code($codigo);
    // Sin JavaScript el navegador muestra esta respuesta como página.
    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') !== false) {
        header('Content-Type: text/html; charset=utf-8');
        $texto = $ok
            ? '¡Gracias! Recibimos tu solicitud y te contactaremos pronto.'
            : 'No pudimos enviar tu solicitud. Escríbenos por WhatsApp al +56 9 6777 8535 o a g.vasquez@transportesghj.cl.';
        echo '<!DOCTYPE html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Transportes G&amp;HJ SpA.</title><p>' . $texto . '</p><p><a href="./">Volver al sitio</a></p></html>';
        exit;
    }
    echo json_encode(array('ok' => $ok));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responder(405, false);
}

// Solo se aceptan envíos hechos desde este mismo sitio.
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origen !== '') {
    $partes = parse_url($origen);
    $sitio = ($partes['host'] ?? '') . (isset($partes['port']) ? ':' . $partes['port'] : '');
    if (strcasecmp($sitio, $_SERVER['HTTP_HOST'] ?? '') !== 0) {
        responder(403, false);
    }
}

// Campo trampa: las personas no lo ven, los robots lo completan.
if (!empty($_POST['sitio_web'])) {
    responder(200, true);
}

$campos = array(
    'nombre' => array('Nombre', 150),
    'empresa' => array('Empresa', 150),
    'correo' => array('Correo electrónico', 200),
    'telefono' => array('Teléfono', 50),
    'servicio' => array('Tipo de servicio', 100),
    'mensaje' => array('Detalle', 5000),
);
$datos = array();
foreach ($campos as $campo => $regla) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor) || strlen($valor) > $regla[1] * 4 || !preg_match('//u', $valor)) {
        responder(422, false);
    }
    $valor = trim($valor);
    // Sin saltos de línea en los campos cortos: evita inyectar encabezados.
    $datos[$campo] = $campo === 'mensaje' ? $valor : preg_replace('/[\r\n\t\0]+/', ' ', $valor);
}
if ($datos['nombre'] === '' || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
    responder(422, false);
}

// Tope de envíos, para que nadie llene el correo de la empresa con un robot.
function dentroDelLimite($clave, $maximo, $segundos)
{
    $archivo = sys_get_temp_dir() . '/ghj-cotizacion-' . hash('sha256', __DIR__ . '|' . $clave);
    $f = @fopen($archivo, 'c+');
    if (!$f || !flock($f, LOCK_EX)) {
        return true; // Si el servidor no deja guardar el conteo, no se pierde la solicitud.
    }
    $desde = time() - $segundos;
    $envios = array_filter(explode(',', (string) stream_get_contents($f)), function ($t) use ($desde) {
        return (int) $t > $desde;
    });
    $permitido = count($envios) < $maximo;
    if ($permitido) {
        $envios[] = time();
        ftruncate($f, 0);
        rewind($f);
        fwrite($f, implode(',', $envios));
    }
    fclose($f);
    return $permitido;
}
if (!dentroDelLimite('ip|' . ($_SERVER['REMOTE_ADDR'] ?? ''), 5, 600) || !dentroDelLimite('total', 60, 3600)) {
    responder(429, false);
}

$lineas = array('Nueva solicitud de cotización desde transportesghj.cl', '');
foreach ($campos as $campo => $regla) {
    if ($datos[$campo] !== '') {
        $lineas[] = $regla[0] . ': ' . $datos[$campo];
    }
}
$lineas[] = '';
$lineas[] = 'Para contestarle al cliente, responde este correo.';

$asunto = '=?UTF-8?B?' . base64_encode('Nueva solicitud de cotización') . '?=';
$encabezados = implode("\r\n", array(
    'From: "Web Transportes G&HJ" <' . $remitente . '>',
    'Reply-To: ' . $datos['correo'],
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: base64',
));
$cuerpo = chunk_split(base64_encode(implode("\r\n", $lineas)));

$enviado = mail($destino, $asunto, $cuerpo, $encabezados, '-f' . $remitente);
responder($enviado ? 200 : 500, $enviado);
