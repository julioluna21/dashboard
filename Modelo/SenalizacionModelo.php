<?php
require_once "../Conexion/ConexionDB.php";

/**
 * Señalización (tabla senalizacion) y sus evidencias (tabla senalizacion_evidencia).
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

    /** Evidencias por registro: mínimo para poder finalizarlo y máximo que se pueden cargar. */
    const MIN_EVIDENCIAS = 4;
    const MAX_EVIDENCIAS = 6;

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
        $out['ESTADO'] = in_array(strtoupper((string)$out['ESTADO']), self::ESTADOS) ? strtoupper($out['ESTADO']) : 'PENDIENTE';
        return $out;
    }

    /** El N.º de punto crítico es obligatorio (entero desde 1). Recibe una fila ya normalizada. */
    public static function numeroValido(array $fila)
    {
        return $fila['NUMERO'] !== null && $fila['NUMERO'] >= 1;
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

    /** Elimina el registro; sus evidencias se borran por ON DELETE CASCADE. */
    public function eliminar($id)
    {
        $stmt = $this->bindEjecutar("DELETE FROM senalizacion WHERE ID_SENALIZACION = ?", 'i', array((int)$id));
        return $stmt && $stmt->affected_rows > 0;
    }

    public function mostrar($id)
    {
        $stmt = $this->bindEjecutar("SELECT * FROM senalizacion WHERE ID_SENALIZACION = ?", 'i', array((int)$id));
        return $stmt ? $stmt->get_result()->fetch_assoc() : null;
    }

    /** Lista con conteo de evidencias. $estado: PENDIENTE | FINALIZADO | TODOS */
    public function listar($estado = 'TODOS')
    {
        $sql = "SELECT s.*, (SELECT COUNT(*) FROM senalizacion_evidencia e WHERE e.ID_SENALIZACION = s.ID_SENALIZACION) AS TOTAL_EVIDENCIAS
                FROM senalizacion s";
        if ($estado === 'PEND_EVIDENCIA') {
            // Pendientes que ya tienen al menos una foto: listas para revisar y cerrar
            $stmt = $this->bindEjecutar(
                "$sql WHERE s.ESTADO = 'PENDIENTE' AND EXISTS (SELECT 1 FROM senalizacion_evidencia e WHERE e.ID_SENALIZACION = s.ID_SENALIZACION)
                 ORDER BY s.NUMERO, s.ID_SENALIZACION", '', array()
            );
        } elseif (in_array($estado, self::ESTADOS)) {
            $stmt = $this->bindEjecutar("$sql WHERE s.ESTADO = ? ORDER BY s.NUMERO, s.ID_SENALIZACION", 's', array($estado));
        } else {
            $stmt = $this->bindEjecutar("$sql ORDER BY s.NUMERO, s.ID_SENALIZACION", '', array());
        }
        return $stmt ? $stmt->get_result() : false;
    }

    public function totales()
    {
        $r = $this->db()->query(
            "SELECT COUNT(*) TOTAL, SUM(ESTADO='PENDIENTE') PENDIENTES, SUM(ESTADO='FINALIZADO') FINALIZADOS,
                    SUM(ESTADO='PENDIENTE' AND EXISTS (SELECT 1 FROM senalizacion_evidencia e WHERE e.ID_SENALIZACION = s.ID_SENALIZACION)) PEND_EVIDENCIA
             FROM senalizacion s"
        );
        return $r ? $r->fetch_assoc() : array();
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

    public function insertarEvidencia($idSenalizacion, $nombre, $mime, $base64, $descripcion, $usuario)
    {
        $fecha = date('Y-m-d H:i:s');
        $stmt = $this->bindEjecutar(
            "INSERT INTO senalizacion_evidencia (ID_SENALIZACION, NOMBRE_ARCHIVO, TIPO_MIME, IMAGEN_BASE64, DESCRIPCION, FECHA_CARGA, USUARIO_CARGA) VALUES (?,?,?,?,?,?,?)",
            'issssss',
            array((int)$idSenalizacion, $nombre, $mime, $base64, $descripcion, $fecha, $usuario)
        );
        return $stmt && $stmt->affected_rows > 0;
    }

    public function contarEvidencias($idSenalizacion)
    {
        $stmt = $this->bindEjecutar("SELECT COUNT(*) FROM senalizacion_evidencia WHERE ID_SENALIZACION = ?", 'i', array((int)$idSenalizacion));
        return $stmt ? (int)$stmt->get_result()->fetch_row()[0] : 0;
    }

    /** Metadatos de las evidencias de un registro (sin la imagen, para que la lista sea liviana). */
    public function listarEvidencias($idSenalizacion)
    {
        $stmt = $this->bindEjecutar(
            "SELECT ID_EVIDENCIA, ID_SENALIZACION, NOMBRE_ARCHIVO, TIPO_MIME, DESCRIPCION, FECHA_CARGA, USUARIO_CARGA
             FROM senalizacion_evidencia WHERE ID_SENALIZACION = ? ORDER BY FECHA_CARGA DESC, ID_EVIDENCIA DESC",
            'i', array((int)$idSenalizacion)
        );
        return $stmt ? $stmt->get_result() : false;
    }

    public function obtenerEvidencia($idEvidencia)
    {
        $stmt = $this->bindEjecutar("SELECT * FROM senalizacion_evidencia WHERE ID_EVIDENCIA = ?", 'i', array((int)$idEvidencia));
        return $stmt ? $stmt->get_result()->fetch_assoc() : null;
    }

    public function editarDescripcionEvidencia($idEvidencia, $descripcion)
    {
        $stmt = $this->bindEjecutar("UPDATE senalizacion_evidencia SET DESCRIPCION = ? WHERE ID_EVIDENCIA = ?", 'si', array($descripcion, (int)$idEvidencia));
        return $stmt !== false;
    }

    public function eliminarEvidencia($idEvidencia)
    {
        $stmt = $this->bindEjecutar("DELETE FROM senalizacion_evidencia WHERE ID_EVIDENCIA = ?", 'i', array((int)$idEvidencia));
        return $stmt && $stmt->affected_rows > 0;
    }
}
