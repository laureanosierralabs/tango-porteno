<?php

trait Sesion
{

    public $hayUsuario = false;

    function sesExiste($dato, $seccion = SESION_LOGINS)
    {
        return isset($_SESSION[$seccion][$dato]);
    }

    function sesGet($dato, $seccion = SESION_LOGINS)
    {
        return @$_SESSION[$seccion][$dato];
    }

    function sesGetCompleto($seccion = SESION_LOGINS)
    {
        if ($seccion === '*')
            return $_SESSION;
        return @$_SESSION[$seccion];
    }

    function sesGetCompletoPlantilla($seccion = SESION_LOGINS)
    {
        $ret = array();
        if (isset($_SESSION[$seccion])) {
            foreach ($_SESSION[$seccion] as $k => $v) {
                $ret['plnusr_' . $k] = $v;
            }
        }
        return $ret;
    }

    function sesUnset($dato, $seccion = SESION_LOGINS)
    {
        unset($_SESSION[$seccion][$dato]);
    }

    function sesSet($key, $dato, $seccion = SESION_LOGINS)
    {
        return @$_SESSION[$seccion][$key] = $dato;
    }

    function sesId()
    {
        return session_id();
    }

    function sesSetActual($arr, $seccion = SESION_LOGINS, $tabla = TABLA_LOGINS)
    {
        $this->conectar();
        @$_SESSION[$seccion] = $arr;
        $this->sesFotoSiglas($seccion, $tabla);
        $this->hayUsuario = true;
        if (PANEL_ADMIN) {
            $per = $this->dbSelectQuery($this->sqlRelacionesHijos(array(
                'hijos' => 'puestos',
                'padres' => $tabla,
                'padre' => $this->sesGet('idpublico')
            )));
            $this->sesSet('permisos', array_column($per, 'hijo'));
        }
        if (array_key_exists('ultimo_login', $arr)) {
            $this->dbEjecutar($this->sqlUpdate($tabla, array(
                'ultimo_login' => array(
                    'ultimo_login=now()'
                )
            ), array(
                'idpublico' => $_SESSION[$seccion]['idpublico']
            )));
        }
    }

    function sesFotoSiglas($seccion = SESION_LOGINS, $tabla = TABLA_LOGINS)
    {
        if (! isset($_SESSION[$seccion]['foto']) && ! isset($_SESSION[$seccion]['imagen'])) {
            return false;
        }
        if (! isset($_SESSION[$seccion]['nombre']) || $_SESSION[$seccion]['nombre'] == '') {
            return false;
        }
        $sigla = substr($_SESSION[$seccion]['nombre'], 0, 1);
        if (isset($_SESSION[$seccion]['apellido']) && $_SESSION[$seccion]['apellido'] != '') {
            $sigla .= substr($_SESSION[$seccion]['apellido'], 0, 1);
        }
        $archivo = 'siglas-' . random_color() . '-' . $sigla . '.jpg';
        $ques = array(
            'foto',
            'imagen'
        );
        foreach ($ques as $q) {
            if (isset($_SESSION[$seccion][$q]) && $_SESSION[$seccion][$q] == '') {
                $this->dbEjecutar($this->sqlUpdate($tabla, array(
                    $q => $archivo
                ), array(
                    'idpublico' => $_SESSION[$seccion]['idpublico']
                )));
                $_SESSION[$seccion][$q] = $archivo;
            }
        }
    }

    function sesDesloguear($seccion = SESION_LOGINS)
    {
        $arr_cookie_options = array(
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '.' . $_SERVER[SERVER_SVR_NAME], // leading dot for compatibility or use subdomain
            'secure' => true, // or false
            'httponly' => true, // or false
            'samesite' => 'Strict' // None || Lax || Strict
        );
        global $_COOKIE;
        $loginId = strtolower('lidp_' . $seccion);
        $loginhash = strtolower('lidph_' . $seccion);
        unset($_COOKIE[$loginId]);
        unset($_COOKIE[$loginhash]);
        setcookie($loginId, null, $arr_cookie_options);
        setcookie($loginhash, null, $arr_cookie_options);
        unset($_SESSION[$seccion]);
        $this->data = array();
        $this->hayUsuario = false;
    }

    function sesSalir($seccion = SESION_LOGINS)
    {
        redirigir(RaizPanel . $seccion);
    }

    function sesDesloguearYSalir($seccion = SESION_LOGINS)
    {
        $this->sesDesloguear($seccion);
        $this->sesSalir($seccion);
    }

    function sesHayUsuario($seccion = SESION_LOGINS)
    {
        return isset($_SESSION[$seccion]);
    }

    public function fetchUsuario($seccion = SESION_LOGINS)
    {
        $this->sesMirarCookies($seccion);
        return $this->sesHayUsuario($seccion);
    }

    function sesMirarCookies($seccion = SESION_LOGINS, $redirigir = true)
    {
        if ($this->sesHayUsuario($seccion) && ! $redirigir)
            return true;
        global $_COOKIE;
        $loginId = strtolower('lidp_' . $seccion);
        $loginhash = strtolower('lidph_' . $seccion);
        if (! isset($_COOKIE[$loginId]) && ! $redirigir)
            return false;
        if (! $this->sesHayUsuario($seccion) && isset($_COOKIE[$loginId]) && md5($seccion . CODENAME . $_COOKIE[$loginId]) == @$_COOKIE[$loginhash]) {
            try {
                $this->sesLogin($_COOKIE[$loginId], $seccion);
            } catch (Exception $e) {
                if ($redirigir) {
                    redirigir(RaizPanel . 'salir');
                }
                return false;
            }
            $this->sesSet('recordar', true, $seccion);
            $uris = explode('/', @$_SERVER['REQUEST_URI']);
            if (@$uris[0] == '')
                array_shift($uris);
            if (PANEL_ADMIN)
                array_shift($uris);
            if ($redirigir) {
                redirigir(RaizPanel . implode('/', $uris));
            }
            $this->sesPonerCookies($seccion);
            return true;
        }
    }

    function sesLogin($id = '', $seccion = SESION_LOGINS, $tabla = TABLA_LOGINS)
    {
        $this->conectar();
        $reg = $this->dbSelectQuery($this->sqlLoginID($id, $tabla));
        if (count($reg) > 0) {
            if (method_exists($this, 'setActualArreglado')) {
                $this->setActualArreglado($reg[0], $seccion);
            } else {
                $this->sesSetActual($reg[0], $seccion);
            }
            $this->sesSet('recordar', true, $seccion);
            return array(
                'error' => 0,
                'mensaje' => traerError(27)
            );
        } else {
            if (property_exists($this, 'usuarioCampo'))
                $this->errores[$this->usuarioCampo] = traerError(5);
            tirarError(1);
        }
    }

    function sesRefresh($seccion = SESION_LOGINS, $goTo = RaizPanel)
    {
        try {
            if (! $this->sesHayUsuario($seccion))
                tirarError(1);
            $idp = $this->sesGet('idpublico', $seccion);
            $this->sesDesloguear($seccion);
            $this->sesLogin($idp, $seccion);
            if (! $this->sesHayUsuario($seccion))
                tirarError(2);
            $this->sesPonerCookies($seccion);
        } catch (Exception $e) {
            if (VIA_VISTA)
                redirigir($goTo);
            else
                v(array(
                    'error' => 9213 + $e->getCode(),
                    'mensaje' => 'Sesión terminada',
                    'redireccion' => $goTo
                ));
        }
    }

    function sesPonerCookies($seccion = SESION_LOGINS)
    {
        $arr_cookie_options = array(
            'expires' => time() + 60 * 60 * 24 * 180,
            'path' => '/',
            'domain' => '.' . $_SERVER[SERVER_SVR_NAME], // leading dot for compatibility or use subdomain
            'secure' => true, // or false
            'httponly' => true, // or false
            'samesite' => 'Strict' // None || Lax || Strict
        );
        $loginId = strtolower('lidp_' . $seccion);
        $loginhash = strtolower('lidph_' . $seccion);
        if ($this->sesHayUsuario($seccion) && $this->sesGet('recordar', $seccion)) {
            setcookie($loginId, $this->sesGet('idpublico', $seccion), $arr_cookie_options);
            setcookie($loginhash, md5($seccion . CODENAME . $this->sesGet('idpublico', $seccion)), $arr_cookie_options);
        }
    }
}