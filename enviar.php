<?php
// Recibe el formulario de cotización y lo envía al correo de la empresa.
$destino = 'g.vasquez@transportesghj.cl';
// El remitente debe ser del mismo dominio para que el correo no caiga en spam.
$remitente = 'g.vasquez@transportesghj.cl';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder($codigo, $ok)
{
    http_response_code($codigo);
    echo json_encode(array('ok' => $ok));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responder(405, false);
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
    if (!is_string($valor) || strlen($valor) > $regla[1] * 4) {
        responder(422, false);
    }
    $valor = trim($valor);
    // Sin saltos de línea en los campos cortos: evita inyectar encabezados.
    $datos[$campo] = $campo === 'mensaje' ? $valor : preg_replace('/[\r\n\t\0]+/', ' ', $valor);
}
if ($datos['nombre'] === '' || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
    responder(422, false);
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
