<?php
define('BITDIX_DIR', getcwd() . (($_SERVER['BITDIX_DESARROLLO'] ?? 0) == 1 ? '/../' : '/./') . 'sistema/');

require_once BITDIX_DIR . 'general/configuracion/iniciar.php';

class Principal
{

    public $get = array(), $post = array();

    public $originalGet = array(), $originalPost = array();

    public $permisos = array();

    private $base;

    function __construct()
    {
        if (count($_POST) > 0 && false) {
            $token = filter_input(INPUT_POST, 'token', FILTER_SANITIZE_STRING);
            if (!$token || $token !== $_SESSION['token']) {
                // return 405 http status code
                header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
                exit();
            } else {
                // process the form
                unset($_POST['token']);
            }
        } else {
            generarTokenCSRF();
        }
        // **PREVENTING SESSION HIJACKING**
        // Prevents javascript XSS attacks aimed to steal the session ID
        @ini_set('session.cookie_httponly', 1);

        // **PREVENTING SESSION FIXATION**
        // Session ID cannot be passed through URLs
        @ini_set('session.use_only_cookies', 1);

        // Uses a secure connection (HTTPS) if possible
        @ini_set('session.cookie_secure', 1);
        header("X-Frame-Options: SAMEORIGIN");
        $this->configurarAmbiente();
        if (@$_SERVER['HTTPS'] != 'on' && NAVEGACION_SEGURA) {
            header('Location: https://' . $_SERVER[SERVER_SVR_NAME] . $_SERVER['REQUEST_URI']);
            exit();
        }
        if (strpos(@$_SERVER[SERVER_SVR_NAME], 'www.') === 0 && SIN_WWW) {
            header('Location: http://' . str_replace('www.', '', $_SERVER[SERVER_SVR_NAME]) . $_SERVER['REQUEST_URI']);
            exit();
        }
        $this->armarAccesos();
        $this->limpiarVariables();
        $idioma = '';
        if (IDIOMA != '') {
            $idioma = IDIOMA . '/';
        }
        define('RaizPanel', Raiz . (PANEL_ADMIN ? LOGIN_ACTUAL . '/' : ((ForzarIdioma ? IDIOMA . '/' : $idioma) . (LOGIN_ACTUAL != 'logins' ? LOGIN_ACTUAL . '/' : ''))));
    }

    private function configurarAmbiente()
    {
        include_once BITDIX_DIR . 'particular/configuracion/ambiente.php';
        $ex = BITDIX_DIR . 'particular/configuracion/ambiente-exclusivo.php';
        if (file_exists($ex)) {
            include_once $ex;
        }
        define('BITDIX_PANELES', $paneles);
        define('Fecha_Desde', date('01-m-Y', strtotime('-1 month')));
        define('Fecha_Hasta', date('t-m-Y', strtotime('2 month')));
        define('TABLA_POR_PAGINA', 10);
        define('TABLA_RANGO_PAGINAS', 4);
        @date_default_timezone_set(ZONA);
        if (!defined('DBNAME') && defined('DBNAME_DEF')) {
            define('DBNAME', DBNAME_DEF);
        }
        if (!defined('Distribuidor')) {
            define('Distribuidor', 'Bitdix');
        }
        if (!defined('nombreGeneral')) {
            define('nombreGeneral', CLIENTE);
        }
        if (!defined('nombreGeneralCorto')) {
            define('nombreGeneralCorto', CLIENTE_2D);
        }
        if (!defined('GRAN_DOMINIO')) {
            define('GRAN_DOMINIO', $_SERVER[SERVER_SVR_NAME]);
        }
        header('Access-Control-Allow-Credentials: true');
        header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
        header("Cache-Control: post-check=0, pre-check=0", false);
        header('Expires: Sun, 01 Jan 2014 00:00:00 GMT');
        header("Pragma: no-cache");
        header('Access-Control-Allow-Origin: ' . CORS_ORIGEN);
        if (DEBUGEAR) {
            error_reporting(E_ALL);
            ini_set("display_errors", 1);
        } else {
            error_reporting(E_ALL);
            ini_set("display_errors", 0);
        }
        define('RaizURL', '//' . $_SERVER[SERVER_SVR_NAME]);
        define('SubURL', '/' . SUBCARPETA);
        define('Raiz', RaizURL . SubURL);
    }

    private function armarAccesos()
    {
        global $_GET;
        if (isset($_GET['vistaProcesada'])) {
            return;
        }
        $partesNum = explode('?', $_SERVER['REQUEST_URI']);
        $get = explode('/', $partesNum[0]);
        array_shift($get);
        $_GET['vista'] = 1;
        $primero = $get[0];
        array_shift($get);
        $idiomas = array(
            'ar',
            'es',
            'pt',
            'en',
            'zh',
            'fr',
            'arg',
            'esp',
            'por',
            'chi',
            'ing',
            'fra'
        );
        if (LlevaIdioma) {
            if (in_array($primero, $idiomas)) {
                define('IDIOMA', $primero);
                $primero = @$get[0];
                array_shift($get);
            } else {
                define('IDIOMA', 'es');
            }
        } else {
            // d('sin idioma');
        }
        if (in_array($primero, array_keys(BITDIX_PANELES))) {
            define('LOGIN_ACTUAL', $primero);
            $primero = @$get[0];
            array_shift($get);
        } else if (count($_POST) > 0) {
            $getRef = explode('/', parse_url(@$_SERVER['HTTP_REFERER'], PHP_URL_PATH));
            array_shift($getRef);
            $primeroRef = @$getRef[0];
            if (in_array($primeroRef, array_keys(BITDIX_PANELES))) {
                define('LOGIN_ACTUAL', $primeroRef);
            }
        }
        if (!defined('LOGIN_ACTUAL')) {
            define('LOGIN_ACTUAL', 'logins');
        }
        switch ($primero) {
            case 'archivos':
                $carpeta = 'archivos/';
                $originales = $carpeta . 'originales/';
                if (!file_exists($originales)) {
                    mkdir($originales, 0755, true);
                    $nombre = 'generico.png';
                    copy('general/configuracion/generico.png', $originales . $nombre);
                    chmod($originales . $nombre, 0755);
                    redirigir(Raiz . $originales . $nombre);
                }
                break;
            case 'backup':
                $_GET['vista'] = 0;
                $_GET['clase'] = 'backup';
                $_GET['metodo'] = 'backup';
                break;
            case 'api':
                $_GET['vista'] = 0;
                $segundo = @$get[0];
                $_GET['clase'] = $segundo;
                array_shift($get);
                $_GET['metodo'] = @$get[0];
                array_shift($get);
                $_GET['idpublico'] = @$get[0];
                $_GET['resto'] = $get;
                break;
            case 'mini':
                $_GET['vista'] = 0;
                $_GET['clase'] = 'imagenes';
                $_GET['metodo'] = 'construir';
                $segundo = @$get[0];
                array_shift($get);
                $_GET['tamanio'] = str_replace('X', 'x', strtoupper(aURL($segundo)));
                $tercero = @$get[0];
                array_shift($get);
                $_GET['archivo'] = $tercero;
                $carpeta = 'mini/';
                $originales = $carpeta . $segundo . '/';
                if (!file_exists($originales)) {
                    mkdir($originales, 0755, true);
                }
                break;
            default:
                $_GET['ver'] = $primero;
                $_GET['subver'] = @$get[0];
                array_shift($get);
                switch ($_GET['subver']) {
                    case 'editar':
                        $_GET['idpublico'] = @$get[0];
                        array_shift($get);
                        break;
                }
                $_GET['resto'] = $get;
                $_GET['query'] = @$partesNum[1];
                $partesq = explode('&', strval(@$partesNum[1]));
                $partesq2 = array();
                foreach ($partesq as &$a) {
                    $a = explode('=', $a);
                    $partesq2[$a[0]] = str_replace('+', ' ', strval(@$a[1]));
                }
                $_GET['query_desglosada'] = $partesq2;
                break;
        }
        if (!defined('IDIOMA')) {
            define('IDIOMA', 'esp');
        }
        define('PANEL_ADMIN', @BITDIX_PANELES[LOGIN_ACTUAL]['admin'] === true);
        define('SESION_LOGINS', @BITDIX_PANELES[LOGIN_ACTUAL]['sesion']);
        define('TABLA_LOGINS', @BITDIX_PANELES[LOGIN_ACTUAL]['tabla']);
        define('VIA_VISTA', intval(@$_GET['vista']) == 1);
        define('VISTA_ACTUAL', @BITDIX_PANELES[LOGIN_ACTUAL]['vista']);
        define('RaizVista', Raiz . 'particular/vistas/' . VISTA_ACTUAL . '/');
        define('RaizApi', Raiz . ((ForzarIdioma ? IDIOMA . '/' : '') . @BITDIX_PANELES[LOGIN_ACTUAL]['urlAdicional'] . 'api/'));
    }

    private function limpiarVariables()
    {
        global $_GET, $POST;
        $this->originalGet = $_GET;
        $this->originalPost = $_POST;
    }

    public function ejecutar()
    {
        try {
            if (PANEL_ADMIN) {
                require_once BITDIX_DIR . 'particular/controladores/usrAdmininistradores.php';
                $usr = new usrAdmininistradores($this);
            } else {
                if (IDIOMA === 'unset' && ForzarIdioma) {
                    redirigir(Raiz . 'esp/');
                }
                require_once BITDIX_DIR . 'particular/controladores/usrUsuarios.php';
                $usr = new usrUsuarios($this);
            }
            if (VIA_VISTA) {
                header('Content-type: text/html; charset=utf-8');
                $usr->ver();
            } else {
                $metodo = @$this->originalGet['metodo'];
                $clase = @$this->originalGet['clase'];
                $clasesPublicas = array_merge(@BITDIX_PANELES[LOGIN_ACTUAL]['clasesPublicas'], @BITDIX_PANELES['logins']['clasesPublicas']);
                $habilitado = habilitarRequest($clasesPublicas);
                if (!$habilitado) {
                    $habilitado = $usr->fetchUsuario();
                }
                define('HABILITADO', $habilitado);
                if (HABILITADO) {
                    if (!file_exists(BITDIX_DIR . "particular/controladores/$clase.php")) {
                        if (!file_exists(BITDIX_DIR . "general/controladores/$clase.php")) {
                            throw new Exception('No se encuentra la clase: ' . $clase, 501);
                        } else {
                            require_once BITDIX_DIR . "general/controladores/$clase.php";
                        }
                    } else {
                        require_once BITDIX_DIR . "particular/controladores/$clase.php";
                    }
                    $instancia = new $clase($this);
                    if (!method_exists($instancia, $metodo)) {
                        throw new Exception('No se encuentra el método: ' . $metodo, 502);
                    }
                    $retorno = $instancia->{$metodo}();
                    if (DEBUGEAR) {
                        $retorno['sql'] = @$instancia->sql;
                    }
                } else {
                    throw new Exception('La sesión ha terminado', 999);
                }
                if (!isset($retorno['error'])) {
                    $retorno['error'] = 0;
                }
                // if (isset($retorno['redireccion']))
                // $retorno['redireccion'] .= '?sessionid=' . session_id();
                echoJson($retorno);
            }
        } catch (Exception $e) {
            $retorno = array(
                'error' => $e->getCode() ?? 500,
                'errMensaje' => $e->getMessage()
            );
            if (isset($instancia) && is_array($instancia->errores) && count(@$instancia->errores) > 0) {
                $retorno['errores'] = @$instancia->errores;
            }
            if (isset($usr) && count($usr->errores) > 0) {
                $retorno['errores'] = $usr->errores;
            }
            if ($e->getCode() == 999) {
                $retorno['redireccion'] = RaizPanel;
            }
            if (DEBUGEAR) {
                $retorno['debug'] = true;
                $retorno['sql'] = @$instancia->sql;
            }
            $retorno['icono'] = 'fa-exclamation-triangle';
            // if (isset($retorno['redireccion']))
            // $retorno['redireccion'] .= '?sessionid=' . session_id();
            echoJson($retorno);
        }
    }
}
