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

// --- Sesión y permisos (M45 = Señalización, M46 = Evidencias, M47 = Reporte de evidencias) ---
if (!isset($_SESSION['IdUsuarios'])) {
    http_response_code(401);
    responder(false, 'Sesión expirada, vuelve a iniciar sesión.');
}
$modulosAcceso = explode(',', $_SESSION['perfil'] ?? '');
$permSenal     = in_array('M45', $modulosAcceso);
$permEvid      = in_array('M46', $modulosAcceso);
$permReporte   = in_array('M47', $modulosAcceso);

$op = $_GET['op'] ?? '';
$opsEvidencia = array('buscar', 'detallePunto', 'subirFoto', 'editarFecha', 'editarFoto', 'eliminarFoto');
$opsReporte   = array('reporte', 'reporteDetalle', 'avanceReporte');
if ($op === 'verFoto')                    $permitido = $permEvid || $permReporte;
elseif (in_array($op, $opsReporte))       $permitido = $permReporte;
elseif (in_array($op, $opsEvidencia))     $permitido = $permEvid;
else                                      $permitido = $permSenal;
if (!$permitido) {
    http_response_code(403);
    responder(false, 'No tienes permiso para esta acción.');
}

session_write_close(); // libera la sesión para que las fotos carguen en paralelo

$modelo = new Senalizacion();
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

// Tamaño máximo de una imagen en base64 (el navegador ya la comprime).
// Debe quedar por debajo del max_allowed_packet de MySQL (1 MB en el servidor local).
const MAX_BASE64 = 900 * 1024;

/** Corta la petición si a alguna señal de $reg le faltan fotos para poder finalizar. */
function exigirSenalesCompletas($modelo, $reg, $aviso = 'No se puede finalizar. ')
{
    if (!$reg) responder(false, 'Registro no encontrado');
    $senales = $modelo->senales($reg);
    if ($senales === false) responder(false, 'No se pudieron consultar las evidencias.');
    if (!$senales) {
        responder(false, 'No se puede finalizar: este punto crítico no tiene señales asignadas. Edítalo y agrega al menos 1 señal por instalar.');
    }
    $faltan = array();
    foreach ($senales as $s) {
        if (!$s['completa']) {
            $n = Senalizacion::MIN_FOTOS - count($s['fotos']);
            $faltan[] = "Señal {$s['consecutivo']} ({$s['codigo']}): " . ($n === 1 ? 'falta 1 foto' : "faltan $n fotos");
        }
    }
    if ($faltan) {
        $resto = count($faltan) - 6;
        responder(false, $aviso . 'Cada señal necesita mínimo ' . Senalizacion::MIN_FOTOS . ' fotos. '
            . implode('; ', array_slice($faltan, 0, 6)) . ($resto > 0 ? "; y $resto señales más" : '') . '.');
    }
}

/** Fecha de instalación válida (AAAA-MM-DD, no futura) o corta la petición. */
function exigirFecha($v)
{
    $f = DateTime::createFromFormat('!Y-m-d', (string)$v);
    if (!$f || $f->format('Y-m-d') !== $v || $v < '2000-01-01') responder(false, 'Indica la fecha de instalación de la señal.');
    if ($v > date('Y-m-d')) responder(false, 'La fecha de instalación no puede ser futura.');
    return $v;
}

/** Ficha del punto crítico que se muestra en Evidencias y en el Reporte. */
function fichaPunto($reg)
{
    $campos = array('ID_SENALIZACION', 'NUMERO', 'UF', 'RUTA_NACIONAL', 'PR', 'TRAMO', 'HALLAZGO', 'ESQUEMA_TIPICO_PMT',
        'LONGITUD', 'COORDENADA_NORTE', 'COORDENADA_ESTE', 'BARRERA_PLASTICA', 'ESTADO');
    return array_intersect_key($reg, array_flip($campos));
}

switch ($op) {

    case 'guardar':
        $fila = array();
        foreach (array_keys(Senalizacion::CAMPOS) as $campo) {
            $fila[$campo] = $_POST[$campo] ?? '';
        }
        // El estado no se edita aquí: lo nuevo entra Pendiente y lo existente conserva el suyo (se cambia desde el listado)
        $anterior = $id > 0 ? $modelo->mostrar($id) : null;
        if ($id > 0 && !$anterior) responder(false, 'Registro no encontrado');
        $fila['ESTADO'] = $anterior ? $anterior['ESTADO'] : 'PENDIENTE';
        $normal = Senalizacion::normalizar($fila);
        if (!Senalizacion::numeroValido($normal)) {
            responder(false, 'El N.º de punto crítico es obligatorio.');
        }
        if (trim($fila['HALLAZGO']) === '' && trim($fila['UF']) === '') {
            responder(false, 'Debes diligenciar al menos UF y Hallazgo.');
        }
        $malas = Senalizacion::cantidadesInvalidas($fila);
        if ($malas) {
            responder(false, 'La cantidad de ' . implode(', ', $malas) . ' debe ser un número entero desde 0.');
        }
        // Los puntos que ya venían sin señales (cargue masivo) se pueden corregir sin asignarlas todavía
        if (Senalizacion::totalSenales($normal) === 0 && (!$anterior || Senalizacion::totalSenales($anterior) > 0)) {
            responder(false, 'El punto crítico debe tener al menos 1 señal por instalar (SR-30, SPP0-26, SPP0-42, SPO-04 o SIO-27).');
        }
        $cambianCantidades = false;
        if ($anterior) {
            $registradas = $modelo->registradasPorTipo($id);
            foreach (Senalizacion::TIPOS as $tipo => $t) {
                $n = $registradas[$tipo] ?? 0;
                if ($normal[$t['campo']] < $n) {
                    responder(false, "La cantidad de {$t['codigo']} no puede ser menor a $n: ya hay $n con fotos cargadas. Elimina primero esas fotos en Evidencias.");
                }
                if ($normal[$t['campo']] !== (int)$anterior[$t['campo']]) $cambianCantidades = true;
            }
        }
        // Un registro que ya estaba finalizado se puede seguir editando, salvo que cambien las señales requeridas.
        if ($normal['ESTADO'] === 'FINALIZADO' && $cambianCantidades) {
            exigirSenalesCompletas($modelo, array_merge($anterior, $normal),
                'Este punto está finalizado y con ese cambio quedaría incompleto. Márcalo como pendiente en el listado y vuelve a editarlo. ');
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
        if ($estado === 'FINALIZADO') exigirSenalesCompletas($modelo, $modelo->mostrar($id));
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
            $malas = Senalizacion::cantidadesInvalidas($fila);
            if ($malas) {
                responder(false, 'N.º ' . $fila['NUMERO'] . ': la cantidad de ' . implode(', ', $malas) . ' debe ser un número entero desde 0. Corrígela en el Excel y vuelve a cargarlo.');
            }
        }
        list($ins, $dup, $err) = $modelo->insertarMasivo($filas);
        $msg = "Se cargaron $ins registros.";
        if ($dup) $msg .= " $dup ya existían y se omitieron.";
        if ($err) $msg .= " $err filas no se pudieron cargar.";
        responder($ins > 0 || $dup > 0, $msg, array('insertados' => $ins, 'duplicados' => $dup, 'errores' => $err));

    case 'totales':
        responder(true, '', array('data' => $modelo->totales()));

    case 'avance':
    case 'avanceReporte':
        // Gráficas: estado de los puntos y señales, y señales instaladas por día.
        // La meta diaria es un control interno: no se envía al reporte del cliente.
        $resumen = $modelo->resumenAvance();
        $dias    = $modelo->instaladasPorDia();
        if (!$resumen || $dias === false) responder(false, 'No se pudo consultar el avance.');
        responder(true, '', array('resumen' => $resumen, 'dias' => $dias, 'hoy' => date('Y-m-d'))
            + ($op === 'avance' ? array('metaDiaria' => Senalizacion::META_DIARIA) : array()));

    case 'listar':
        $estado = strtoupper($_GET['estado'] ?? 'TODOS');
        $fecha  = (string)($_GET['fecha'] ?? '');   // filtro por día de instalación
        $rs = $modelo->listar($estado, $fecha === '' ? '' : exigirFecha($fecha));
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
                $bot .= '<a class="btn btn-light btn-sm" title="Evidencias" href="EvidenciasSenalizacionVista.php?id=' . $rid . '"><i class="fa fa-camera"></i> ' . (int)$r['TOTAL_FOTOS'] . '</a> ';
            }
            if ($permSenal) {
                $bot .= '<button type="button" class="btn btn-light btn-sm" title="Eliminar" onclick="eliminar(' . $rid . ')"><i class="fa fa-trash"></i></button>';
            }

            $pct = Senalizacion::porcentaje((int)$r['SENALES_INSTALADAS'], (int)$r['TOTAL_SENALES']);
            $avance = $pct === null
                ? '<span class="snl-sin-senales">Sin señales</span>'
                : '<div class="snl-avance"><strong>' . str_replace('.', ',', (string)$pct) . '%</strong> <span>' . (int)$r['SENALES_INSTALADAS'] . ' de ' . (int)$r['TOTAL_SENALES']
                    . ' señales</span><div class="snl-barra"><i style="width:' . $pct . '%"></i></div></div>';

            $data[] = array(
                e($r['NUMERO']), e($r['UF']), e($r['RUTA_NACIONAL']), e($r['PR']), e($r['TRAMO']),
                e($r['COORDENADA_NORTE']), e($r['COORDENADA_ESTE']), e($r['LONGITUD']), e($r['HALLAZGO']),
                e($r['ESQUEMA_TIPICO_PMT']), (int)$r['SR_30'], (int)$r['SR_30'] > 0 ? e($r['DIAMETRO_SR_30'] ?: Senalizacion::DIAMETRO_SR_30) : '', (int)$r['SPP0_26'],
                (int)$r['SPP0_42'], (int)$r['SPO_04'], e($r['TAMANO_SENALES_PREVENTIVAS']), (int)$r['SIO_27'],
                e($r['MENSAJE_SIO_27']), e($r['TAMANO_TABLERO_SIO_27']), (int)$r['BARRERA_PLASTICA'],
                $avance, $badge, '<div class="snl-acciones">' . $bot . '</div>',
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
                'total'      => (int)$r['TOTAL_SENALES'],
                'instaladas' => (int)$r['SENALES_INSTALADAS'],
            );
        }
        responder(true, '', array('data' => $out));

    case 'detallePunto':
        $reg = $modelo->mostrar((int)($_GET['id'] ?? 0));
        if (!$reg) responder(false, 'Registro no encontrado');
        $senales = $modelo->senales($reg);
        if ($senales === false) responder(false, 'No se pudieron consultar las evidencias.');
        responder(true, '', array(
            'punto' => fichaPunto($reg), 'senales' => $senales,
            'min' => Senalizacion::MIN_FOTOS, 'max' => Senalizacion::MAX_FOTOS, 'hoy' => date('Y-m-d'),
        ));

    case 'verFoto':
        // Devuelve la imagen como archivo para usarla directamente en <img src="...">
        $foto = $modelo->obtenerFoto((int)($_GET['idFoto'] ?? 0));
        // Quien solo tiene el reporte no puede ver fotos de puntos sin finalizar
        if ($foto && !$permEvid && $foto['ESTADO'] !== 'FINALIZADO') $foto = null;
        if (!$foto) { http_response_code(404); responder(false, 'Foto no encontrada'); }
        $mime = preg_match('#^image/(jpeg|png|webp)$#', $foto['TIPO_MIME']) ? $foto['TIPO_MIME'] : 'image/jpeg';
        header('Content-Type: ' . $mime);
        header('Cache-Control: private, max-age=3600');
        if (!empty($_GET['descargar'])) {
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.\-]/', '_', $foto['NOMBRE_ARCHIVO'] ?: 'evidencia.jpg') . '"');
        }
        echo base64_decode($foto['IMAGEN_BASE64']);
        exit;

    case 'subirFoto':
        $tipo = (int)($_POST['tipo'] ?? 0);
        $idEv = (int)($_POST['idEvidencia'] ?? 0);
        $data = $_POST['imagen'] ?? '';
        if (!isset(Senalizacion::TIPOS[$tipo])) responder(false, 'Tipo de señal no válido.');
        $fecha = $idEv > 0 ? null : exigirFecha($_POST['fechaInstalacion'] ?? '');
        if (!preg_match('#^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=]+)$#', $data, $m)) {
            responder(false, 'El archivo no es una imagen válida (JPG, PNG o WEBP).');
        }
        if (strlen($m[2]) > MAX_BASE64) responder(false, 'La imagen es demasiado grande incluso después de comprimirla.');
        $bin = base64_decode($m[2], true);
        if ($bin === false || @getimagesizefromstring($bin) === false) responder(false, 'El contenido no corresponde a una imagen.');
        $nombre = mb_substr(basename($_POST['nombre'] ?? 'evidencia.jpg'), 0, 255, 'UTF-8');
        $desc   = mb_substr(trim($_POST['descripcion'] ?? ''), 0, 500, 'UTF-8');
        list($idEv, $motivo) = $modelo->insertarFoto((int)($_POST['idSenalizacion'] ?? 0), $tipo, $idEv, $fecha, $nombre, $m[1], $m[2], $desc, $_SESSION['nombrecolab'] ?? '');
        responder($idEv > 0, $motivo ?: 'Foto cargada', array('idEvidencia' => $idEv));

    case 'editarFecha':
        $fecha = exigirFecha($_POST['fechaInstalacion'] ?? '');
        $ok = $modelo->editarFechaInstalacion((int)($_POST['idEvidencia'] ?? 0), $fecha);
        responder($ok, $ok ? 'Fecha actualizada' : 'No se pudo actualizar la fecha');

    case 'editarFoto':
        $ok = $modelo->editarDescripcionFoto((int)($_POST['idFoto'] ?? 0), mb_substr(trim($_POST['descripcion'] ?? ''), 0, 500, 'UTF-8'));
        responder($ok, $ok ? 'Descripción actualizada' : 'No se pudo actualizar');

    case 'eliminarFoto':
        $motivo = $modelo->eliminarFoto((int)($_POST['idFoto'] ?? 0));
        responder($motivo === '', $motivo ?: 'Foto eliminada');

    /* ------------------------ Reporte (solo finalizados) ------------------------ */

    case 'reporte':
        $fecha = (string)($_GET['fecha'] ?? '');   // filtro por día de instalación
        $rs = $modelo->listar('FINALIZADO', $fecha === '' ? '' : exigirFecha($fecha));
        $out = array();
        while ($rs && $r = $rs->fetch_assoc()) {
            $out[] = fichaPunto($r) + array(
                'SENALES' => (int)$r['TOTAL_SENALES'], 'INSTALADAS' => (int)$r['SENALES_INSTALADAS'],
                'FOTOS' => (int)$r['TOTAL_FOTOS'], 'ULTIMA_INSTALACION' => $r['ULTIMA_INSTALACION'],
            );
        }
        responder((bool)$rs, $rs ? '' : 'No se pudo consultar el reporte.', array('data' => $out));

    case 'reporteDetalle':
        $reg = $modelo->mostrar((int)($_GET['id'] ?? 0));
        if (!$reg || $reg['ESTADO'] !== 'FINALIZADO') responder(false, 'Este punto crítico no está finalizado.');
        $senales = $modelo->senales($reg);
        if ($senales === false) responder(false, 'No se pudieron consultar las evidencias.');
        // Datos internos que no van en el reporte del cliente
        foreach ($senales as &$s) unset($s['usuario'], $s['fechaCarga'], $s['habilitada']);
        unset($s);
        responder(true, '', array('punto' => fichaPunto($reg), 'senales' => $senales));

    default:
        http_response_code(400);
        responder(false, 'Operación no válida');
}
