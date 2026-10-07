<?php

trait ConsultasBase
{

    public $ignore = ' ignore ';

    function sqlRelacionesHijos($filtro)
    {
        if (!isset($filtro['hijos_nombre']))
            $filtro['hijos_nombre'] = $filtro['hijos'];
        $sql = "SELECT r.hijo, s.idpublico as hijopublico
			FROM " . DBPREF . "relaciones r
			inner join " . DBPREF . "{$filtro['hijos']} s on s.id=r.hijo
			where r.hijos='{$filtro['hijos_nombre']}'
			and r.padres='{$filtro['padres']}'
			and r.padre='{$filtro['padre']}'
			and s.activo=1
			order by r.posicion asc";
        return $sql;
    }

    function sqlRelacionesHijosCompletos($filtro)
    {
        $sql = "SELECT s.*
			FROM " . DBPREF . "relaciones r
			inner join " . DBPREF . "{$filtro['hijos']} s on s.id=r.hijo
			where r.hijos='{$filtro['hijos']}'
			and r.padres='{$filtro['padres']}'
			and r.padre='{$filtro['padre']}'
			and s.activo=1
			order by r.posicion asc";
        return $sql;
    }

    function sqlRelacionesPadres($filtro)
    {
        $sql = "SELECT padre
			FROM " . DBPREF . "relaciones r
			inner join ab_{$filtro['padres']} b on b.id=r.padre and b.activo=1
			where r.hijos='{$filtro['hijos']}'
			and r.padres='{$filtro['padres']}'
			and r.hijo={$filtro['hijo']}
			order by r.id asc";
        return $sql;
    }

    function sqlLoginID($id = '', $tabla = TABLA_LOGINS)
    {
        $post = array(
            'idpublico' => $id,
            'activo' => 1,
            'publicado' => 1
        );
        $sql = $this->sqlSelect($tabla, $post);
        return $sql;
    }

    function sqlRelacionesAdjuntos($filtro)
    {
        $sql = "SELECT a.original, a.nombre as nombreArchivo, a.id as aid
			FROM `" . DBPREF . "adjuntos` a
			inner join " . DBPREF . "relaciones r
				on r.hijos='{$filtro['hijos']}'
				and r.padres='{$filtro['padres']}'
				and r.padre='{$filtro['padre']}'
				and r.hijo=a.id
				order by r.posicion asc";
        return $sql;
    }

    function sqlCruzada($tabla, $datos, $filtro = null, $conOrdenamiento = false)
    {
        if (is_null($filtro))
            $filtro = array(
                'activo' => 1
            );
        $filtros = sqlArmarArrays($filtro);
        $filtros = implode(' and ', $filtros);
        $orden = "{$datos['etiqueta']} asc";
        if ($conOrdenamiento)
            $orden = " posicion asc, id desc ";
        $sql = "SELECT {$datos['valor']} as valor, {$datos['etiqueta']} as etiqueta
			from " . DBPREF . "$tabla where $filtros order by $orden";
        return $sql;
    }

    function sqlLogin()
    {
        $tabla = (PANEL_ADMIN ? 'administradores' : 'usuarios');
        $post = array(
            $this->usuarioCampo => $this->post[$this->usuarioCampo],
            'contrasenia' => md5($this->post['contrasenia']),
            'activo' => 1
        );
        $sql = $this->sqlSelect($tabla, $post);
        return $sql;
    }

    function sqlExisteEmailUsuario()
    {
        $post = array(
            $this->usuarioCampo => $this->post[$this->usuarioCampo],
            'activo' => 1
        );
        $sql = $this->sqlSelect('usuarios', $post);
        return $sql;
    }

    function sqlRegistro()
    {
        $tabla = (PANEL_ADMIN ? 'administradores' : 'usuarios');
        $post = array(
            $this->usuarioCampo => $this->post[$this->usuarioCampo],
            'nombre' => $this->post['nombre'],
            'contrasenia' => md5('123')
        );
        $sql = $this->sqlInsert($tabla, $post);
        return $sql;
    }

    function sqlSelect($tabla = '', $filtro = array('activo' => 1), $datos = '*', $orden = ' id asc')
    {
        if ($tabla == '')
            $tabla = $this->tabla;
        if (is_array($datos))
            $datos = implode(',', $datos);
        $filtros = sqlArmarArrays($filtro);
        $filtros = implode(' and ', $filtros);
        $sql = "SELECT $datos from " . DBPREF . "$tabla where $filtros order by $orden";
        return $sql;
    }

    function sqlInsert($tabla = '', $dato = array(), $extraData = true)
    {
        if ($tabla == '')
            $tabla = $this->tabla;
        $datos = sqlArmarArrays($dato);
        if ($extraData) {
            $datos[] = "activo=1";
            $datos[] = "creado=now()";
            if (isset($this->defaultPublicado) && !isset($dato['publicado']))
                $datos[] = "publicado={$this->defaultPublicado}";
        }
        $datos = implode(', ', $datos);
        $sql = "insert " . $this->ignore . " into " . DBPREF . "$tabla set $datos";
        return $sql;
    }

    function sqlInsertBulk($tabla = '', $datos = array(), $extra = true, $ignore = ' ignore ', $accion = 'insert')
    {
        if ($tabla == '')
            $tabla = $this->tabla;
        if (count($datos) == 0)
            return null;
        $datos = array_values($datos);
        $cols = array_keys($datos[0]);
        if ($extra) {
            $cols[] = 'activo';
            $cols[] = 'creado';
            if (isset($this->defaultPublicado) && !isset($cols[0]['publicado']))
                $cols[] = "publicado";
        }
        $columnas = implode(',', $cols);
        $registros = array();
        foreach ($datos as $registro) {
            $registros[] = "('" . implode("','", $registro) . ($extra ? "',1,now()" . (isset($this->defaultPublicado) && !isset($cols[0]['publicado']) ? ',' . $this->defaultPublicado : '') : "'") . ")";
        }
        $corte = 100;
        if (count($registros) > $corte) {
            $registros = array_chunk($registros, $corte);
            $sqls = array();
            foreach ($registros as $ress) {
                $sqls[] = "$accion $ignore into " . DBPREF . "$tabla ($columnas) values " . implode(', ', $ress) . ';';
            }
            return $sqls;
        }
        $sql = "$accion $ignore into " . DBPREF . "$tabla ($columnas) values " . implode(', ', $registros);
        return $sql;
    }

    function sqlUpdate($tabla = '', $dato = array(), $filtro = array())
    {
        if ($tabla == '')
            $tabla = $this->tabla;
        $datos = sqlArmarArrays($dato);
        $datos = implode(', ', $datos);
        $filtros = sqlArmarArrays($filtro);
        $filtros = implode(' and ', $filtros);
        $sql = "update " . DBPREF . "$tabla set $datos where $filtros";
        return $sql;
    }

    function sqlDelete($tabla = '', $filtro = array())
    {
        if ($tabla == '')
            $tabla = $this->tabla;
        $filtros = sqlArmarArrays($filtro);
        $filtros = implode(' and ', $filtros);
        $sql = "delete from " . DBPREF . "$tabla where $filtros";
        return $sql;
    }

    function sqlDeleteHuerfanos($filtro = array())
    {
        $sql = "delete p
            FROM " . DBPREF . "{$filtro['hijos']} p
            left outer join " . DBPREF . "relaciones r on p.id=r.hijo and r.hijos='{$filtro['hijos']}'
            where r.id is null";
        return $sql;
    }

    function sqlValidarTokenSesion($token = '')
    {
        $sql = "SELECT usuario, if(vencimiento>now(),1,0) as vigente, vencimiento, idpublico as token
            FROM `" . DBPREF . "sesiones` where idpublico='$token' and activo=1";
        return $sql;
    }

    function sqlBuscar($b)
    {
        $this->buscarLista = $b;
        $filtrar = '';
        $filtros = array();
        foreach ($this->filtro as $que => $val) {
            $filtros[] = " $que ='{$val}' ";
        }
        if (@$b['nombre'] != '')
            $filtros[] = " p.nombre like '%{$b['nombre']}%' ";
        if (count($filtros) > 0)
            $filtrar = " where (" . implode(' and ', $filtros) . ")";
        $bases = array(
            'parte' => "SELECT p.idpublico as idp, p.*, p.nombre as nombreLista
                FROM " . DBPREF . $this->tabla . " p $filtrar
                order by nombre",
            'total' => "SELECT count(*) as cantidad
                FROM " . DBPREF . $this->tabla . " p $filtrar"
        );
        if (!$this->conOrdenamiento && !is_null($this->sqlRegistrosListadosCustom)) {
            $sql = $this->{$this->sqlRegistrosListadosCustom}();
            if (is_array($sql)) {
                $bases = $sql;
            } else {
                $bases['parte'] = $sql;
                $sql = str_replace(PHP_EOL, ' ', $sql);
                $select = get_string_between($sql, 'SELECT ', ' FROM ');
                $bases['total'] = str_replace($select, ' count(*) as cantidad ', $sql);
            }
            // v($bases);
        }
        $cantidad = intval(@$b['bd_cantidad']);
        $inicio = intval(@$b['bd_inicio']);
        $limite = " limit {$inicio}, {$cantidad}";
        if ($this->datatableUnAjax) {
            return $bases['parte'];
        }
        $sql = array(
            'parte' => "{$bases['parte']} $limite",
            'total' => $bases['total']
        );
        return $sql;
    }

    function sqlReplicarHijos($padres = '', $viejo = '', $nuevo = '')
    {
        $sql = "insert into " . DBPREF . "relaciones (activo, creado, padres, padre, hijos, hijo, posicion, idpublico, publicado)
            SELECT activo, now(), padres, '$nuevo', hijos, hijo, posicion, idpublico, publicado
            FROM " . DBPREF . "relaciones
            where padres='$padres' and padre='$viejo' and activo=1";
        return $sql;
    }

    function sqlLogins()
    {
        $sql = "select *, nombre as 'L*Nombre', email as 'L*Email' from " . DBPREF . "logins where activo=1";
        return $sql;
    }

    function sqlTraducciones()
    {
        $sql = "select *, concat('l',id) as 'L*ID', esp as 'L*Español' from " . DBPREF . "traducciones where activo=1 order by esp asc";
        return $sql;
    }

    function sqlImagenesVariables()
    {
        $sql = "select *, concat('i',id) as 'I*ID' from " . DBPREF . "imagenes_variables where activo=1 order by nombre asc";
        return $sql;
    }

    function sqlUltimosEmails()
    {
        $sql = "SELECT *
            FROM " . DBPREF . "emails
            where intentos<10 and enviado=0
            order by creado desc, id desc
            limit 60";
        return $sql;
    }
}
