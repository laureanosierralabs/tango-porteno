<?php

trait BaseDeDatos
{

    public $conexion = false;

    public $post = array();

    public $get = array();

    public $sql = array();

    public $log = null;

    function conectar()
    {
        global $_POST, $_GET;
        $this->conexion = new mysqli();
        $this->conexion->connect(DBHOST, DBUSER, DBPASS, DBNAME, DBPORT);
        if ($this->conexion->connect_errno > 0) {
            if ($this->conexion->connect_errno == 1049 && DEBUGEAR) {
                $this->conexion->connect(DBHOST, DBUSER, DBPASS, null, DBPORT);
                $this->conexion->query('create database ' . DBNAME);
            } else
                throw new Exception('No se pudo conectar a la base de datos. ' . $this->conexion->connect_error);
        }
        $this->dbElegirBase(DBNAME);
        $this->post = limpiarVariable($_POST, $this->conexion);
        $this->get = limpiarVariable($_GET, $this->conexion);
    }

    function dbElegirBase($base)
    {
        $this->conexion->select_db($base);
        $sqls = array(
            'SET NAMES UTF8;',
            'SET SESSION group_concat_max_len = 3000000;',
            "SET sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION';"
        );
        foreach ($sqls as $sq) {
            $this->query($sq);
        }
        if (defined('EP_diferencia_horaria')) {
            $sql = "SET time_zone = '" . EP_diferencia_horaria . "';";
            $this->query($sql);
        }
    }

    function dbSelectQuery($sql, $log = null)
    {
        if (is_array($sql)) {
            $ret = array();
            foreach ($sql as $k => $v) {
                $ret[$k] = $this->dbSelectQuery($v);
            }
            return $ret;
        }
        $retorno = array();
        if ($this->conexion === false) {
            $this->conectar();
        }
        $this->guardarActividad($sql, $log);
        $resultado = $this->query($sql);
        while ($r = @$resultado->fetch_assoc()) {
            foreach ($r as &$i) {
                if (is_string($i)) {
                    $i = stripcslashes($i);
                }
                // if (is_numeric($i) && intval($i)==$i)
                // {
                // $i=intval($i);
                // }
            }
            $retorno[] = $r;
        }
        return $retorno;
    }

    function guardarActividad($sql, $log = null)
    {
        return;
        // TODO: reactivar ésto
        if (is_null($log)) {
            $log = $this->log;
        }
        if (!is_null($log)) {
            $log[] = array(
                "creado=now()"
            );
            $encrypted_string = openssl_encrypt($sql, "AES-128-ECB", CODENAME);
            // $decrypted_string=openssl_decrypt($encrypted_string,"AES-128-ECB",CODENAME);
            // v($decrypted_string);
            $md5 = md5(random() . $encrypted_string);
            $archivo = 'archivos/logs/' . INSTANCIA . '_' . date('YmdH') . '.txt';
            @file_put_contents($archivo, ':' . $md5 . ': ' . $encrypted_string . PHP_EOL, FILE_APPEND);
            chmod($archivo, 0777);
            $log['laquery'] = $md5;
            $this->log = null;
            $this->dbEjecutar($this->sqlInsert('actividad_log', $log, false));
        }
    }

    function dbGetUnico($tabla = null, $bulk = array(), $largo = 8, $alfabeto = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890')
    {
        if (is_null($tabla))
            $tabla = $this->tabla;
        do {
            $nuevo = random($largo, $alfabeto);
            $datos = array(
                'idpublico' => $nuevo
            );
            $previo = false;
            if (is_array($bulk))
                if (count($bulk) > 0) {
                    foreach ($bulk as $b) {
                        if (@$b['idpublico'] == $nuevo) {
                            $previo = true;
                            break;
                        }
                    }
                }
            $dbl = $this->dbSelectQuery($this->sqlSelect($tabla, $datos));
        } while (count($dbl) > 0 && !$previo);
        return $datos['idpublico'];
    }

    function dbEjecutar($sql, $mostrar = false)
    {
        if (is_array($sql)) {
            $ret = array();
            foreach ($sql as $k => $v) {
                $ret[$k] = $this->dbEjecutar($v);
            }
            return $ret;
        }
        if ($this->conexion === false) {
            $this->conectar();
        }
        $this->guardarActividad($sql);
        $resultado = $this->query($sql);
        return $resultado;
    }

    function dbUltimoInsertId()
    {
        return $this->conexion->insert_id;
    }

    function query($sql)
    {
        try {
            $resultado = $this->conexion->query($sql);
            $this->dbEvaluar($sql);
        } catch (Exception $e) {
            $this->dbEvaluar($sql);
            throw $e;
        }
        return $resultado;
    }

    private function dbEvaluar($sql)
    {
        if (DEBUGEAR) {
            $this->sql[] = $sql;
            if (!is_null($this->conexion->errno)) {
                switch ($this->conexion->errno) {
                    case 1146:
                        $sql = "CREATE TABLE `" . DBPREF . "{$this->tabla}` (
                              `id` int(11) NOT NULL AUTO_INCREMENT,
                              `idpublico` char(8) DEFAULT NULL,
                              `activo` tinyint(4) NOT NULL DEFAULT 1,
                              `publicado` tinyint(4) NOT NULL DEFAULT 1,
                              `creado` datetime DEFAULT NULL,
                              `creador` int(11) DEFAULT NULL,
                              `modificado` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                              `modificador` int(11) DEFAULT NULL,
                              `posicion` int(11) DEFAULT NULL,
                              `nombre` varchar(256) DEFAULT NULL,
                              PRIMARY KEY (`id`),
                              UNIQUE KEY `idpublico` (`idpublico`)
                            ) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8;";
                        $this->dbEjecutar($sql);
                        break;
                    case 0:
                        return;
                        break;
                }
                throw new Exception('No se pudo ejecutar la consulta.' . (DEBUGEAR ? PHP_EOL . $this->conexion->error . ' ' . $this->conexion->errno . PHP_EOL . $sql : ''), $this->conexion->errno);
            }
        }
    }

    function error()
    {
        if (DEBUGEAR) {
            if (VIA_VISTA) {
            }
        }
    }

    public function dbRollback()
    {
        @$this->conexion->rollback();
    }

    public function dbAutocommit($bool = true)
    {
        @$this->conexion->autocommit($bool);
    }

    public function dbCommit()
    {
        @$this->conexion->commit();
    }
}
