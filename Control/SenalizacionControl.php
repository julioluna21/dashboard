<?php
session_start();
date_default_timezone_set("America/Bogota"); 
require_once "../Modelo/SenalizacionModelo.php";

header('Content-Type: application/json; charset=utf-8');

function responder($ok, $msg, $extra = array())
{
    echo json_encode(array_merge(array('ok' => $ok, 'msg' => $msg), $extra));
    exit;
}

function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// --- Sesión y permisos (M45 = Señalización, M46 = Evidencias de señalización) ---
if (!isset($_SESSION['IdUsuarios'])) {
    http_response_code(401);
    responder(false, 'Sesión expirada, vuelve a iniciar sesión.');
}
$modulosAcceso = explode(',', $_SESSION['perfil'] ?? '');
$permSenal     = in_array('M45', $modulosAcceso);
$permEvid      = in_array('M46', $modulosAcceso);

$op = $_GET['op'] ?? '';
$opsEvidencia = array('listarEvidencias', 'verEvidencia', 'subirEvidencia', 'editarEvidencia', 'eliminarEvidencia', 'buscar');
$permitido = in_array($op, $opsEvidencia) ? $permEvid : $permSenal;
// La lista/consulta de un registro también la usa el módulo de evidencias.
if (in_array($op, array('mostrar', 'listar')) && $permEvid) $permitido = true;
if (!$permitido) {
    http_response_code(403);
    responder(false, 'No tienes permiso para esta acción.');
}

$modelo = new Senalizacion();
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

// Tamaño máximo de una imagen en base64 (el navegador ya la comprime).
// Debe quedar por debajo del max_allowed_packet de MySQL (1 MB en el servidor local).
const MAX_BASE64 = 900 * 1024;

/** Corta la petición si el registro no tiene las evidencias mínimas para quedar FINALIZADO. */
function exigirEvidenciasMinimas($modelo, $id)
{
    $min   = Senalizacion::MIN_EVIDENCIAS;
    $total = $id > 0 ? $modelo->contarEvidencias($id) : 0;
    if ($total < $min) {
        responder(false, "No se puede finalizar: no cumple el requerimiento mínimo de evidencias. Tiene $total y se requieren mínimo $min (máximo "
            . Senalizacion::MAX_EVIDENCIAS . "). Faltan " . ($min - $total) . ".");
    }
}

switch ($op) {

    case 'guardar':
        $fila = array();
        foreach (array_keys(Senalizacion::CAMPOS) as $campo) {
            $fila[$campo] = $_POST[$campo] ?? '';
        }
        $normal = Senalizacion::normalizar($fila);
        if (!Senalizacion::numeroValido($normal)) {
            responder(false, 'El N.º de punto crítico es obligatorio.');
        }
        if (trim($fila['HALLAZGO']) === '' && trim($fila['UF']) === '') {
            responder(false, 'Debes diligenciar al menos UF y Hallazgo.');
        }
        // Solo se valida al pasar a FINALIZADO; un registro que ya estaba finalizado se puede seguir editando.
        $anterior = $id > 0 ? $modelo->mostrar($id) : null;
        if ($normal['ESTADO'] === 'FINALIZADO' && ($anterior['ESTADO'] ?? '') !== 'FINALIZADO') {
            exigirEvidenciasMinimas($modelo, $id);
        }
        if ($id > 0) {
            $ok = $modelo->editar($id, $fila);
            responder($ok, $ok ? 'Registro actualizado' : 'No se pudo actualizar el registro');
        }
        $ok = $modelo->insertar($fila);
        responder($ok, $ok ? 'Registro guardado' : 'No se pudo guardar el registro');

    case 'mostrar':
        $reg = $modelo->mostrar($id);
        $reg ? responder(true, '', array('data' => $reg)) : responder(false, 'Registro no encontrado');

    case 'cambiarEstado':
        $estado = strtoupper($_POST['estado'] ?? '');
        if ($estado === 'FINALIZADO') exigirEvidenciasMinimas($modelo, $id);
        $ok = $modelo->cambiarEstado($id, $estado);
        responder($ok, $ok ? "Registro marcado como $estado" : 'No se pudo cambiar el estado');

    case 'eliminar':
        $ok = $modelo->eliminar($id);
        responder($ok, $ok ? 'Registro eliminado junto con sus evidencias' : 'No se pudo eliminar el registro');

    case 'cargueMasivo':
        $filas = json_decode($_POST['filas'] ?? '[]', true);
        if (!is_array($filas) || !count($filas)) {
            responder(false, 'El archivo no tiene filas válidas para cargar.');
        }
        if (count($filas) > 5000) {
            responder(false, 'Máximo 5.000 filas por cargue.');
        }
        foreach ($filas as $fila) {
            if (!is_array($fila) || !Senalizacion::numeroValido(Senalizacion::normalizar($fila))) {
                responder(false, 'Hay filas sin N.º de punto crítico válido. Complétalas en el Excel y vuelve a cargarlo.');
            }
        }
        list($ins, $dup, $err) = $modelo->insertarMasivo($filas);
        $msg = "Se cargaron $ins registros.";
        if ($dup) $msg .= " $dup ya existían y se omitieron.";
        if ($err) $msg .= " $err filas no se pudieron cargar.";
        responder($ins > 0 || $dup > 0, $msg, array('insertados' => $ins, 'duplicados' => $dup, 'errores' => $err));

    case 'totales':
        responder(true, '', array('data' => $modelo->totales()));

    case 'listar':
        $estado = strtoupper($_GET['estado'] ?? 'TODOS');
        $rs = $modelo->listar($estado);
        $data = array();
        while ($rs && $r = $rs->fetch_assoc()) {
            $rid = (int)$r['ID_SENALIZACION'];
            $fin = $r['ESTADO'] === 'FINALIZADO';
            $badge = $fin
                ? '<span class="snl-badge snl-badge-ok">Finalizado</span>'
                : '<span class="snl-badge snl-badge-pend">Pendiente</span>';

            $bot = '';
            if ($permSenal) {
                $bot .= '<button type="button" class="btn btn-light btn-sm" title="Editar" onclick="mostrar(' . $rid . ')"><i class="fa fa-pencil"></i></button> ';
                $bot .= $fin
                    ? '<button type="button" class="btn btn-light btn-sm" title="Marcar pendiente" onclick="cambiarEstado(' . $rid . ',\'PENDIENTE\')"><i class="fa fa-undo"></i></button> '
                    : '<button type="button" class="btn btn-light btn-sm" title="Marcar finalizado" onclick="cambiarEstado(' . $rid . ',\'FINALIZADO\')"><i class="fa fa-check"></i></button> ';
            }
            if ($permEvid) {
                $bot .= '<a class="btn btn-light btn-sm" title="Evidencias" href="EvidenciasSenalizacionVista.php?id=' . $rid . '"><i class="fa fa-camera"></i> ' . (int)$r['TOTAL_EVIDENCIAS'] . '</a> ';
            }
            if ($permSenal) {
                $bot .= '<button type="button" class="btn btn-light btn-sm" title="Eliminar" onclick="eliminar(' . $rid . ')"><i class="fa fa-trash"></i></button>';
            }

            $data[] = array(
                e($r['NUMERO']), e($r['UF']), e($r['RUTA_NACIONAL']), e($r['PR']), e($r['TRAMO']),
                e($r['COORDENADA_NORTE']), e($r['COORDENADA_ESTE']), e($r['LONGITUD']), e($r['HALLAZGO']),
                e($r['ESQUEMA_TIPICO_PMT']), e($r['SR_30']), e($r['DIAMETRO_SR_30']), e($r['SPP0_26']),
                e($r['SPP0_42']), e($r['SPO_04']), e($r['TAMANO_SENALES_PREVENTIVAS']), e($r['SIO_27']),
                e($r['MENSAJE_SIO_27']), e($r['TAMANO_TABLERO_SIO_27']), e($r['BARRERA_PLASTICA']),
                $badge, '<div class="snl-acciones">' . $bot . '</div>',
            );
        }
        echo json_encode(array('sEcho' => 1, 'iTotalRecords' => count($data), 'iTotalDisplayRecords' => count($data), 'aaData' => $data));
        exit;

    /* ------------------------------ Evidencias ------------------------------ */

    case 'buscar':
        // Opciones para el selector de registros en el módulo de evidencias
        $rs = $modelo->listar(strtoupper($_GET['estado'] ?? 'TODOS'));
        $out = array();
        while ($rs && $r = $rs->fetch_assoc()) {
            $out[] = array(
                'id'    => (int)$r['ID_SENALIZACION'],
                'text'  => 'N.º ' . $r['NUMERO'] . ' · ' . $r['UF'] . ' · PR ' . $r['PR'] . ' · ' . $r['HALLAZGO'] . ' (' . $r['ESTADO'] . ')',
                'total' => (int)$r['TOTAL_EVIDENCIAS'],
            );
        }
        responder(true, '', array('data' => $out));

    case 'listarEvidencias':
        $idS = (int)($_GET['id'] ?? $id);
        $rs = $modelo->listarEvidencias($idS);
        $out = array();
        while ($rs && $r = $rs->fetch_assoc()) $out[] = $r;
        responder(true, '', array('data' => $out, 'min' => Senalizacion::MIN_EVIDENCIAS, 'max' => Senalizacion::MAX_EVIDENCIAS));

    case 'verEvidencia':
        // Devuelve la imagen como archivo para usarla directamente en <img src="...">
        $ev = $modelo->obtenerEvidencia((int)($_GET['idEvidencia'] ?? 0));
        if (!$ev) { http_response_code(404); responder(false, 'Evidencia no encontrada'); }
        $mime = preg_match('#^image/(jpeg|png|webp|gif)$#', $ev['TIPO_MIME']) ? $ev['TIPO_MIME'] : 'image/jpeg';
        header('Content-Type: ' . $mime);
        header('Cache-Control: private, max-age=86400');
        if (!empty($_GET['descargar'])) {
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.\-]/', '_', $ev['NOMBRE_ARCHIVO'] ?: 'evidencia.jpg') . '"');
        }
        echo base64_decode($ev['IMAGEN_BASE64']);
        exit;

    case 'subirEvidencia':
        $idS  = (int)($_POST['idSenalizacion'] ?? 0);
        $data = $_POST['imagen'] ?? '';
        if (!$idS || !$modelo->mostrar($idS)) responder(false, 'Selecciona un registro de señalización válido.');
        if ($modelo->contarEvidencias($idS) >= Senalizacion::MAX_EVIDENCIAS) {
            responder(false, 'Este registro ya tiene el máximo de ' . Senalizacion::MAX_EVIDENCIAS . ' evidencias.');
        }
        if (!preg_match('#^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=]+)$#', $data, $m)) {
            responder(false, 'El archivo no es una imagen válida (JPG, PNG o WEBP).');
        }
        if (strlen($m[2]) > MAX_BASE64) responder(false, 'La imagen es demasiado grande incluso después de comprimirla.');
        $bin = base64_decode($m[2], true);
        if ($bin === false || @getimagesizefromstring($bin) === false) responder(false, 'El contenido no corresponde a una imagen.');
        $nombre = mb_substr(basename($_POST['nombre'] ?? 'evidencia.jpg'), 0, 255, 'UTF-8');
        $desc   = mb_substr(trim($_POST['descripcion'] ?? ''), 0, 500, 'UTF-8');
        $ok = $modelo->insertarEvidencia($idS, $nombre, $m[1], $m[2], $desc, $_SESSION['nombrecolab'] ?? '');
        responder($ok, $ok ? 'Evidencia cargada' : 'No se pudo guardar la evidencia');

    case 'editarEvidencia':
        $ok = $modelo->editarDescripcionEvidencia((int)($_POST['idEvidencia'] ?? 0), mb_substr(trim($_POST['descripcion'] ?? ''), 0, 500, 'UTF-8'));
        responder($ok, $ok ? 'Descripción actualizada' : 'No se pudo actualizar');

    case 'eliminarEvidencia':
        $idEv = (int)($_POST['idEvidencia'] ?? 0);
        $ev   = $modelo->obtenerEvidencia($idEv);
        if (!$ev) responder(false, 'Evidencia no encontrada');
        // Un registro finalizado no puede quedar por debajo del mínimo
        $reg = $modelo->mostrar($ev['ID_SENALIZACION']);
        if ($reg && $reg['ESTADO'] === 'FINALIZADO' && $modelo->contarEvidencias($ev['ID_SENALIZACION']) <= Senalizacion::MIN_EVIDENCIAS) {
            responder(false, 'El registro está finalizado y debe conservar mínimo ' . Senalizacion::MIN_EVIDENCIAS . ' evidencias. Para eliminar esta foto, primero vuelve a dejarlo como pendiente.');
        }
        $ok = $modelo->eliminarEvidencia($idEv);
        responder($ok, $ok ? 'Evidencia eliminada' : 'No se pudo eliminar la evidencia');

    default:
        http_response_code(400);
        responder(false, 'Operación no válida');
}
