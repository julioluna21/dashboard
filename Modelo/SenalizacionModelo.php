<?php
require_once "../Conexion/ConexionDB.php";

/**
 * Señalización y sus evidencias.
 *  - senalizacion: un punto crítico con la cantidad requerida de cada tipo de señal.
 *  - senalizacion_evidencia: una fila por cada señal instalada (TIPO_SENAL = clave de TIPOS).
 *  - senalizacion_evidencia_detalle: las fotos de cada señal.
 * Usa sentencias preparadas: los valores nunca se concatenan al SQL.
 */
class Senalizacion
{
    /** Columnas editables de `senalizacion` => tipo bind_param (s = texto, i = entero, d = decimal) */
    const CAMPOS = array(
        'NUMERO'                     => 'i',
        'UF'                         => 's',
        'RUTA_NACIONAL'              => 's',
        'PR'                         => 's',
        'TRAMO'                      => 's',
        'COORDENADA_NORTE'           => 'd',
        'COORDENADA_ESTE'            => 'd',
        'LONGITUD'                   => 's',
        'HALLAZGO'                   => 's',
        'ESQUEMA_TIPICO_PMT'         => 's',
        'SR_30'                      => 'i',
        'DIAMETRO_SR_30'             => 's',
        'SPP0_26'                    => 'i',
        'SPP0_42'                    => 'i',
        'SPO_04'                     => 'i',
        'TAMANO_SENALES_PREVENTIVAS' => 's',
        'SIO_27'                     => 'i',
        'MENSAJE_SIO_27'             => 's',
        'TAMANO_TABLERO_SIO_27'      => 's',
        'BARRERA_PLASTICA'           => 'i',
        'ESTADO'                     => 's',
    );

    const ESTADOS = array('PENDIENTE', 'FINALIZADO');

    /** Fotos por cada señal: mínimo para darla por instalada y máximo que se pueden cargar. */
    const MIN_FOTOS = 4;
    const MAX_FOTOS = 6;

    /** Meta: señales instaladas que se esperan como mínimo cada día. */
    const META_DIARIA = 23;

    /** TIPO_SENAL => columna de cantidad y código. El número se guarda en la base: no reordenar. */
    const TIPOS = array(
        1 => array('campo' => 'SR_30',   'codigo' => 'SR-30'),
        2 => array('campo' => 'SPP0_26', 'codigo' => 'SPP0-26'),
        3 => array('campo' => 'SPP0_42', 'codigo' => 'SPP0-42'),
        4 => array('campo' => 'SPO_04',  'codigo' => 'SPO-04'),
        5 => array('campo' => 'SIO_27',  'codigo' => 'SIO-27'),
    );

    /** Cantidades: vacías se guardan como 0. La barrera plástica no es señal: no exige fotos. */
    const CANTIDADES = array(
        'SR_30' => 'SR-30', 'SPP0_26' => 'SPP0-26', 'SPP0_42' => 'SPP0-42',
        'SPO_04' => 'SPO-04', 'SIO_27' => 'SIO-27', 'BARRERA_PLASTICA' => 'Barrera plástica',
    );

    /** El diámetro de las SR-30 siempre es el mismo. */
    const DIAMETRO_SR_30 = 'D 75';

    private function db()
    {
        global $conexion;
        return $conexion;
    }

    /** Normaliza un registro recibido (formulario o Excel) a los tipos de la tabla. Vacío => NULL. */
    public static function normalizar(array $fila)
    {
        $out = array();
        foreach (self::CAMPOS as $campo => $tipo) {
            $v = isset($fila[$campo]) ? trim(preg_replace('/\s+/u', ' ', (string)$fila[$campo])) : '';
            if ($v === '') {
                $out[$campo] = null;
            } elseif ($tipo === 'i') {
                $out[$campo] = is_numeric($v) ? (int)round((float)$v) : null;
            } elseif ($tipo === 'd') {
                $v = str_replace(',', '.', $v);
                $out[$campo] = is_numeric($v) ? (float)$v : null;
            } else {
                $out[$campo] = mb_substr($v, 0, 255, 'UTF-8');
            }
        }
        foreach (self::CANTIDADES as $campo => $nombre) {
            if ($out[$campo] === null) $out[$campo] = 0;
        }
        // Sin SR-30 no aplica; con SR-30 y sin indicarlo, se usa el habitual
        $diametro = in_array($out['DIAMETRO_SR_30'], array(null, '-'), true) ? self::DIAMETRO_SR_30 : mb_substr($out['DIAMETRO_SR_30'], 0, 50, 'UTF-8');
        $out['DIAMETRO_SR_30'] = (int)$out['SR_30'] > 0 ? $diametro : null;
        $out['ESTADO'] = in_array(strtoupper((string)$out['ESTADO']), self::ESTADOS) ? strtoupper($out['ESTADO']) : 'PENDIENTE';
        return $out;
    }

    /** El N.º de punto crítico es obligatorio (entero desde 1). Recibe una fila ya normalizada. */
    public static function numeroValido(array $fila)
    {
        return $fila['NUMERO'] !== null && $fila['NUMERO'] >= 1;
    }

    /** Nombres de las cantidades que no son un entero desde 0 (vacío o "-" valen 0). Recibe la fila sin normalizar. */
    public static function cantidadesInvalidas(array $fila)
    {
        $malas = array();
        foreach (self::CANTIDADES as $campo => $nombre) {
            if (!preg_match('/^(\d{1,4}|-?)$/', trim((string)($fila[$campo] ?? '')))) $malas[] = $nombre;
        }
        return $malas;
    }

    /** Total de señales por instalar de una fila (no incluye la barrera plástica). */
    public static function totalSenales(array $fila)
    {
        $total = 0;
        foreach (self::TIPOS as $t) $total += max(0, (int)$fila[$t['campo']]);
        return $total;
    }

    /** Prepara y ejecuta. Devuelve el statement, o false si falla (el error queda en el log de PHP). */
    private function bindEjecutar($sql, $tipos, array $valores)
    {
        try {
            $stmt = $this->db()->prepare($sql);
            if (!$stmt) {
                error_log("Senalizacion: prepare falló: " . $this->db()->error);
                return false;
            }
            if ($tipos !== '') {
                $stmt->bind_param($tipos, ...$valores);
            }
            if (!$stmt->execute()) {
                error_log("Senalizacion: execute falló: " . $stmt->error);
                return false;
            }
            return $stmt;
        } catch (\mysqli_sql_exception $e) {
            error_log("Senalizacion: " . $e->getMessage());
            return false;
        }
    }

    public function insertar(array $fila)
    {
        $fila = self::normalizar($fila);
        $cols = array_keys(self::CAMPOS);
        $sql = "INSERT INTO senalizacion (" . implode(',', $cols) . ") VALUES (" . rtrim(str_repeat('?,', count($cols)), ',') . ")";
        $stmt = $this->bindEjecutar($sql, implode('', self::CAMPOS), array_values($fila));
        return $stmt && $stmt->affected_rows > 0;
    }

    public function editar($id, array $fila)
    {
        $fila = self::normalizar($fila);
        $set = implode(',', array_map(function ($c) { return "$c = ?"; }, array_keys(self::CAMPOS)));
        $valores = array_values($fila);
        $valores[] = (int)$id;
        $stmt = $this->bindEjecutar("UPDATE senalizacion SET $set WHERE ID_SENALIZACION = ?", implode('', self::CAMPOS) . 'i', $valores);
        return $stmt !== false;
    }

    public function cambiarEstado($id, $estado)
    {
        if (!in_array($estado, self::ESTADOS)) return false;
        $stmt = $this->bindEjecutar("UPDATE senalizacion SET ESTADO = ? WHERE ID_SENALIZACION = ?", 'si', array($estado, (int)$id));
        return $stmt !== false;
    }

    /** Ejecuta $fn en una transacción; si falla o devuelve false, no queda nada guardado. */
    private function enTransaccion(callable $fn)
    {
        $db = $this->db();
        try {
            $db->begin_transaction();
            $r = $fn();
            $r === false ? $db->rollback() : $db->commit();
            return $r;
        } catch (\Throwable $e) {
            error_log("Senalizacion: " . $e->getMessage());
            try { $db->rollback(); } catch (\Throwable $e2) { /* conexión perdida */ }
            return false;
        }
    }

    /** Elimina el registro con sus evidencias. Las fotos van primero: su llave foránea no borra en cascada. */
    public function eliminar($id)
    {
        return $this->enTransaccion(function () use ($id) {
            $fotos = $this->bindEjecutar(
                "DELETE d FROM senalizacion_evidencia_detalle d
                 INNER JOIN senalizacion_evidencia e ON e.ID_EVIDENCIA = d.ID_EVIDENCIA_DETALLE
                 WHERE e.ID_SENALIZACION = ?", 'i', array((int)$id)
            );
            if (!$fotos) return false;
            $stmt = $this->bindEjecutar("DELETE FROM senalizacion WHERE ID_SENALIZACION = ?", 'i', array((int)$id));
            return $stmt && $stmt->affected_rows > 0;
        });
    }

    public function mostrar($id)
    {
        $stmt = $this->bindEjecutar("SELECT * FROM senalizacion WHERE ID_SENALIZACION = ?", 'i', array((int)$id));
        return $stmt ? $stmt->get_result()->fetch_assoc() : null;
    }

    /** Registros con su avance: TOTAL_SENALES, SENALES_INSTALADAS, TOTAL_FOTOS y ULTIMA_INSTALACION. */
    private function sqlAvance()
    {
        $total = implode(' + ', array_map(function ($t) {
            return "GREATEST(COALESCE(s.{$t['campo']}, 0), 0)";
        }, self::TIPOS));
        return "SELECT s.*, ($total) AS TOTAL_SENALES,
                       LEAST(COALESCE(a.INSTALADAS, 0), $total) AS SENALES_INSTALADAS,
                       COALESCE(a.FOTOS, 0) AS TOTAL_FOTOS, a.ULTIMA_INSTALACION
                FROM senalizacion s
                LEFT JOIN (
                    SELECT e.ID_SENALIZACION, SUM(COALESCE(d.FOTOS, 0) >= " . self::MIN_FOTOS . ") AS INSTALADAS,
                           SUM(COALESCE(d.FOTOS, 0)) AS FOTOS, MAX(e.FECHA_INSTALACION) AS ULTIMA_INSTALACION
                    FROM senalizacion_evidencia e
                    LEFT JOIN (SELECT ID_EVIDENCIA_DETALLE, COUNT(*) AS FOTOS FROM senalizacion_evidencia_detalle
                               GROUP BY ID_EVIDENCIA_DETALLE) d ON d.ID_EVIDENCIA_DETALLE = e.ID_EVIDENCIA
                    GROUP BY e.ID_SENALIZACION
                ) a ON a.ID_SENALIZACION = s.ID_SENALIZACION";
    }

    /** Porcentaje con un decimal, hacia abajo: solo llega a 100 cuando están todas. null = sin señales. */
    public static function porcentaje($instaladas, $total)
    {
        return $total > 0 ? floor($instaladas * 1000 / $total) / 10 : null;
    }

    /** Lista con avance. $estado: PENDIENTE | PEND_EVIDENCIA (pendientes con alguna foto) | FINALIZADO | TODOS.
     *  $fecha (AAAA-MM-DD, opcional): solo puntos con señales completas instaladas ese día. */
    public function listar($estado = 'TODOS', $fecha = '')
    {
        $sql = "SELECT * FROM (" . $this->sqlAvance() . ") t";
        $orden = " ORDER BY t.NUMERO, t.ID_SENALIZACION";
        $donde = array(); $tipos = ''; $valores = array();
        if ($estado === 'PEND_EVIDENCIA') {
            $donde[] = "t.ESTADO = 'PENDIENTE' AND t.TOTAL_FOTOS > 0";
        } elseif (in_array($estado, self::ESTADOS)) {
            $donde[] = 't.ESTADO = ?'; $tipos .= 's'; $valores[] = $estado;
        }
        if ($fecha !== '') {
            $donde[] = "t.ID_SENALIZACION IN (
                SELECT e.ID_SENALIZACION FROM senalizacion_evidencia e
                INNER JOIN (SELECT ID_EVIDENCIA_DETALLE FROM senalizacion_evidencia_detalle
                            GROUP BY ID_EVIDENCIA_DETALLE HAVING COUNT(*) >= " . self::MIN_FOTOS . ") d ON d.ID_EVIDENCIA_DETALLE = e.ID_EVIDENCIA
                WHERE e.FECHA_INSTALACION = ?)";
            $tipos .= 's'; $valores[] = $fecha;
        }
        $stmt = $this->bindEjecutar($sql . ($donde ? ' WHERE ' . implode(' AND ', $donde) : '') . $orden, $tipos, $valores);
        return $stmt ? $stmt->get_result() : false;
    }

    public function totales()
    {
        $stmt = $this->bindEjecutar(
            "SELECT COUNT(*) TOTAL, SUM(t.ESTADO = 'PENDIENTE') PENDIENTES, SUM(t.ESTADO = 'FINALIZADO') FINALIZADOS,
                    SUM(t.ESTADO = 'PENDIENTE' AND t.TOTAL_FOTOS > 0) PEND_EVIDENCIA,
                    SUM(t.TOTAL_SENALES) SENALES, SUM(t.SENALES_INSTALADAS) INSTALADAS
             FROM (" . $this->sqlAvance() . ") t", '', array()
        );
        $r = $stmt ? $stmt->get_result()->fetch_assoc() : array();
        $r['PORCENTAJE'] = self::porcentaje((int)($r['INSTALADAS'] ?? 0), (int)($r['SENALES'] ?? 0));
        return $r;
    }

    /** Puntos críticos y señales según su avance, para las gráficas. */
    public function resumenAvance()
    {
        $stmt = $this->bindEjecutar(
            "SELECT SUM(t.ESTADO = 'FINALIZADO') CERRADOS,
                    SUM(t.ESTADO <> 'FINALIZADO' AND t.TOTAL_SENALES > 0 AND t.TOTAL_FOTOS > 0) ABIERTOS,
                    SUM(t.ESTADO <> 'FINALIZADO' AND t.TOTAL_SENALES > 0 AND t.TOTAL_FOTOS = 0) PENDIENTES,
                    SUM(t.ESTADO <> 'FINALIZADO' AND t.TOTAL_SENALES = 0) SIN_SENALES,
                    SUM(t.TOTAL_SENALES) SENALES, SUM(t.SENALES_INSTALADAS) COMPLETAS
             FROM (" . $this->sqlAvance() . ") t", '', array()
        );
        if (!$stmt) return false;
        $r = array_map('intval', $stmt->get_result()->fetch_assoc());
        $reg = $this->bindEjecutar("SELECT COUNT(*) FROM senalizacion_evidencia", '', array());
        if (!$reg) return false;
        $enProceso = max(0, (int)$reg->get_result()->fetch_row()[0] - $r['COMPLETAS']);
        return array(
            'puntos'  => array('cerrados' => $r['CERRADOS'], 'abiertos' => $r['ABIERTOS'], 'pendientes' => $r['PENDIENTES'], 'sinSenales' => $r['SIN_SENALES']),
            'senales' => array('completas' => $r['COMPLETAS'], 'enProceso' => $enProceso, 'sinFotos' => max(0, $r['SENALES'] - $r['COMPLETAS'] - $enProceso)),
        );
    }

    /** Señales con sus fotos completas por fecha de instalación: array(array('fecha', 'n')), en orden. */
    public function instaladasPorDia()
    {
        $stmt = $this->bindEjecutar(
            "SELECT e.FECHA_INSTALACION fecha, COUNT(*) n
             FROM senalizacion_evidencia e
             INNER JOIN (SELECT ID_EVIDENCIA_DETALLE FROM senalizacion_evidencia_detalle
                         GROUP BY ID_EVIDENCIA_DETALLE HAVING COUNT(*) >= " . self::MIN_FOTOS . ") d ON d.ID_EVIDENCIA_DETALLE = e.ID_EVIDENCIA
             GROUP BY e.FECHA_INSTALACION ORDER BY e.FECHA_INSTALACION", '', array()
        );
        if (!$stmt) return false;
        $dias = array();
        foreach ($stmt->get_result() as $r) $dias[] = array('fecha' => $r['fecha'], 'n' => (int)$r['n']);
        return $dias;
    }

    /** ¿Ya existe un registro con el mismo N.º, UF y coordenadas? Evita duplicar al recargar el mismo Excel. */
    public function existe(array $fila)
    {
        $stmt = $this->bindEjecutar(
            "SELECT 1 FROM senalizacion WHERE NUMERO <=> ? AND UF <=> ? AND COORDENADA_NORTE <=> ? AND COORDENADA_ESTE <=> ? LIMIT 1",
            'isdd',
            array($fila['NUMERO'], $fila['UF'], $fila['COORDENADA_NORTE'], $fila['COORDENADA_ESTE'])
        );
        return $stmt && $stmt->get_result()->num_rows > 0;
    }

    /** Cargue masivo en una transacción. Devuelve [insertados, duplicados, errores]. */
    public function insertarMasivo(array $filas)
    {
        $db = $this->db();
        $insertados = 0; $duplicados = 0; $errores = 0;
        $db->begin_transaction();
        try {
            foreach ($filas as $fila) {
                $n = self::normalizar($fila);
                if (!self::numeroValido($n)) { $errores++; continue; }
                $n['ESTADO'] = 'PENDIENTE'; // sin evidencias aún no se puede finalizar
                if ($this->existe($n)) { $duplicados++; continue; }
                $this->insertar($n) ? $insertados++ : $errores++;
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            error_log("Senalizacion insertarMasivo: " . $e->getMessage());
            return array(0, $duplicados, count($filas));
        }
        return array($insertados, $duplicados, $errores);
    }

    /* ----------------------------- Evidencias ----------------------------- */

    /** Características que debe cumplir la señal según lo registrado en el punto crítico. */
    private static function requisitos($tipo, array $reg)
    {
        if ($tipo === 1) {
            $r = array('Velocidad' => '30 km/h', 'Diámetro' => $reg['DIAMETRO_SR_30'] ?: self::DIAMETRO_SR_30);
        } elseif ($tipo === 5) {
            $r = array('Mensaje' => $reg['MENSAJE_SIO_27'], 'Tablero' => $reg['TAMANO_TABLERO_SIO_27']);
        } else {
            $r = array('Tamaño' => $reg['TAMANO_SENALES_PREVENTIVAS']);
        }
        return array_filter($r, function ($v) { return (string)$v !== ''; });
    }

    /**
     * Señales que requiere el punto, una por cada unidad de cantidad, numeradas de 1 a N.
     * El consecutivo no se guarda: se calcula por tipo y, dentro del tipo, por orden de registro.
     * Por eso solo la primera señal vacía de cada tipo queda habilitada para cargar.
     */
    public function senales(array $reg)
    {
        $id = (int)$reg['ID_SENALIZACION'];
        $stmt = $this->bindEjecutar("SELECT * FROM senalizacion_evidencia WHERE ID_SENALIZACION = ? ORDER BY ID_EVIDENCIA", 'i', array($id));
        if (!$stmt) return false;
        $porTipo = array();
        foreach ($stmt->get_result() as $e) $porTipo[(int)$e['TIPO_SENAL']][] = $e;

        // Sin IMAGEN_BASE64, para que la lista sea liviana
        $stmt = $this->bindEjecutar(
            "SELECT d.ID_DETALLE_SENALIZACION, d.ID_EVIDENCIA_DETALLE, d.NOMBRE_ARCHIVO, d.DESCRIPCION
             FROM senalizacion_evidencia_detalle d
             INNER JOIN senalizacion_evidencia e ON e.ID_EVIDENCIA = d.ID_EVIDENCIA_DETALLE
             WHERE e.ID_SENALIZACION = ? ORDER BY d.ID_DETALLE_SENALIZACION", 'i', array($id)
        );
        if (!$stmt) return false;
        $fotos = array();
        foreach ($stmt->get_result() as $f) {
            $fotos[(int)$f['ID_EVIDENCIA_DETALLE']][] = array(
                'id' => (int)$f['ID_DETALLE_SENALIZACION'], 'nombre' => $f['NOMBRE_ARCHIVO'], 'descripcion' => (string)$f['DESCRIPCION'],
            );
        }

        $out = array();
        foreach (self::TIPOS as $tipo => $t) {
            $registradas = $porTipo[$tipo] ?? array();
            $cantidad = max(0, (int)$reg[$t['campo']], count($registradas));
            for ($k = 0; $k < $cantidad; $k++) {
                $e = $registradas[$k] ?? null;
                $f = $e ? ($fotos[(int)$e['ID_EVIDENCIA']] ?? array()) : array();
                $out[] = array(
                    'consecutivo'      => count($out) + 1,
                    'tipo'             => $tipo,
                    'codigo'           => $t['codigo'],
                    'requisitos'       => (object)self::requisitos($tipo, $reg),
                    'idEvidencia'      => $e ? (int)$e['ID_EVIDENCIA'] : 0,
                    'fechaInstalacion' => $e ? $e['FECHA_INSTALACION'] : null,
                    'fechaCarga'       => $e ? $e['FECHA_CARGA'] : null,
                    'usuario'          => $e ? $e['USUARIO_CARGA'] : null,
                    'fotos'            => $f,
                    'completa'         => count($f) >= self::MIN_FOTOS,
                    'habilitada'       => $k <= count($registradas),
                );
            }
        }
        return $out;
    }

    /** Señales ya registradas de cada tipo en un punto: array(tipo => cantidad). */
    public function registradasPorTipo($id)
    {
        $stmt = $this->bindEjecutar("SELECT TIPO_SENAL, COUNT(*) N FROM senalizacion_evidencia WHERE ID_SENALIZACION = ? GROUP BY TIPO_SENAL", 'i', array((int)$id));
        $out = array();
        if ($stmt) foreach ($stmt->get_result() as $r) $out[(int)$r['TIPO_SENAL']] = (int)$r['N'];
        return $out;
    }

    private function contarFotos($idEvidencia)
    {
        $stmt = $this->bindEjecutar("SELECT COUNT(*) FROM senalizacion_evidencia_detalle WHERE ID_EVIDENCIA_DETALLE = ?", 'i', array((int)$idEvidencia));
        if (!$stmt) throw new \RuntimeException('No se pudieron contar las fotos');
        return (int)$stmt->get_result()->fetch_row()[0];
    }

    /** Bloquea el punto crítico durante la transacción, para que dos cargues a la vez no superen los límites. */
    private function bloquearPunto($id)
    {
        $stmt = $this->bindEjecutar("SELECT * FROM senalizacion WHERE ID_SENALIZACION = ? FOR UPDATE", 'i', array((int)$id));
        return $stmt ? $stmt->get_result()->fetch_assoc() : null;
    }

    /**
     * Guarda una foto. Con $idEvidencia = 0 registra primero la señal (cabecera) y le asocia la foto.
     * Devuelve array(idEvidencia, '') o array(0, motivo).
     */
    public function insertarFoto($idSenalizacion, $tipo, $idEvidencia, $fechaInstalacion, $nombre, $mime, $base64, $descripcion, $usuario)
    {
        $motivo = 'No se pudo guardar la foto.';
        $idFinal = $this->enTransaccion(function () use ($idSenalizacion, $tipo, $idEvidencia, $fechaInstalacion, $nombre, $mime, $base64, $descripcion, $usuario, &$motivo) {
            $reg = $this->bloquearPunto($idSenalizacion);
            if (!$reg) { $motivo = 'El punto crítico ya no existe.'; return false; }

            if ($idEvidencia > 0) {
                $ev = $this->obtenerEvidencia($idEvidencia);
                if (!$ev || (int)$ev['ID_SENALIZACION'] !== (int)$idSenalizacion || (int)$ev['TIPO_SENAL'] !== (int)$tipo) {
                    $motivo = 'La señal ya no existe. Vuelve a abrir el punto crítico.';
                    return false;
                }
                if ($this->contarFotos($idEvidencia) >= self::MAX_FOTOS) {
                    $motivo = 'Esta señal ya tiene el máximo de ' . self::MAX_FOTOS . ' fotos.';
                    return false;
                }
            } else {
                $registradas = $this->registradasPorTipo($idSenalizacion);
                if (($registradas[$tipo] ?? 0) >= (int)$reg[self::TIPOS[$tipo]['campo']]) {
                    $motivo = 'Ya están registradas todas las señales ' . self::TIPOS[$tipo]['codigo'] . ' de este punto crítico.';
                    return false;
                }
                $stmt = $this->bindEjecutar(
                    "INSERT INTO senalizacion_evidencia (ID_SENALIZACION, FECHA_CARGA, USUARIO_CARGA, FECHA_INSTALACION, TIPO_SENAL) VALUES (?,?,?,?,?)",
                    'isssi', array((int)$idSenalizacion, date('Y-m-d H:i:s'), $usuario, $fechaInstalacion, (int)$tipo)
                );
                if (!$stmt) return false;
                $idEvidencia = $stmt->insert_id;
            }

            $stmt = $this->bindEjecutar(
                "INSERT INTO senalizacion_evidencia_detalle (ID_EVIDENCIA_DETALLE, NOMBRE_ARCHIVO, TIPO_MIME, IMAGEN_BASE64, DESCRIPCION) VALUES (?,?,?,?,?)",
                'issss', array((int)$idEvidencia, $nombre, $mime, $base64, $descripcion)
            );
            return $stmt && $stmt->affected_rows > 0 ? (int)$idEvidencia : false;
        });
        return $idFinal ? array($idFinal, '') : array(0, $motivo);
    }

    public function obtenerEvidencia($idEvidencia)
    {
        $stmt = $this->bindEjecutar("SELECT * FROM senalizacion_evidencia WHERE ID_EVIDENCIA = ?", 'i', array((int)$idEvidencia));
        return $stmt ? $stmt->get_result()->fetch_assoc() : null;
    }

    public function editarFechaInstalacion($idEvidencia, $fecha)
    {
        return $this->bindEjecutar("UPDATE senalizacion_evidencia SET FECHA_INSTALACION = ? WHERE ID_EVIDENCIA = ?", 'si', array($fecha, (int)$idEvidencia)) !== false;
    }

    /** Foto con el punto crítico al que pertenece y su estado. */
    public function obtenerFoto($idFoto)
    {
        $stmt = $this->bindEjecutar(
            "SELECT d.*, e.ID_SENALIZACION, s.ESTADO
             FROM senalizacion_evidencia_detalle d
             INNER JOIN senalizacion_evidencia e ON e.ID_EVIDENCIA = d.ID_EVIDENCIA_DETALLE
             INNER JOIN senalizacion s ON s.ID_SENALIZACION = e.ID_SENALIZACION
             WHERE d.ID_DETALLE_SENALIZACION = ?", 'i', array((int)$idFoto)
        );
        return $stmt ? $stmt->get_result()->fetch_assoc() : null;
    }

    public function editarDescripcionFoto($idFoto, $descripcion)
    {
        return $this->bindEjecutar("UPDATE senalizacion_evidencia_detalle SET DESCRIPCION = ? WHERE ID_DETALLE_SENALIZACION = ?", 'si', array($descripcion, (int)$idFoto)) !== false;
    }

    /** Elimina una foto y, si era la última, también el registro de la señal. Devuelve '' o el motivo del rechazo. */
    public function eliminarFoto($idFoto)
    {
        $motivo = 'No se pudo eliminar la foto.';
        $ok = $this->enTransaccion(function () use ($idFoto, &$motivo) {
            $foto = $this->obtenerFoto($idFoto);
            if (!$foto) { $motivo = 'La foto ya no existe.'; return false; }
            $reg = $this->bloquearPunto($foto['ID_SENALIZACION']);
            $idEv = (int)$foto['ID_EVIDENCIA_DETALLE'];
            $total = $this->contarFotos($idEv);
            if ($reg && $reg['ESTADO'] === 'FINALIZADO' && $total <= self::MIN_FOTOS) {
                $motivo = 'El punto crítico está finalizado y cada señal debe conservar mínimo ' . self::MIN_FOTOS . ' fotos. Para eliminar esta foto, primero vuelve a dejarlo como pendiente.';
                return false;
            }
            if (!$this->bindEjecutar("DELETE FROM senalizacion_evidencia_detalle WHERE ID_DETALLE_SENALIZACION = ?", 'i', array((int)$idFoto))) return false;
            if ($total <= 1 && !$this->bindEjecutar("DELETE FROM senalizacion_evidencia WHERE ID_EVIDENCIA = ?", 'i', array($idEv))) return false;
            return true;
        });
        return $ok ? '' : $motivo;
    }
}
