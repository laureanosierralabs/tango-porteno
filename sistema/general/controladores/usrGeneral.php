<?php

trait usrGeneral
{

    use Consultas;
    use BaseDeDatos;
    use Plantillas;
    use Sesion;

    public $data = array();

    public $principal;

    public $controlLogin = array();

    public $errores = array();

    public $usuarioCampo = 'email';

    function __construct(Principal $principal)
    {
        $this->principal = $principal;
    }

    public function preLogin() {}

    public function login($id = '')
    {
        $this->conectar();
        if ($id == '') {
            $this->preLogin();
            foreach ($this->controlLogin as $k => $c) {
                foreach ($c as $f) {
                    try {
                        $fun = "validar$f";
                        if (function_exists($fun))
                            @$fun(@$this->post[$k]);
                    } catch (Exception $e) {
                        $this->errores[$k] = $e->getMessage();
                    }
                }
            }
        }
        if (count($this->errores) > 0) {
            tirarError(25);
        } else {
            if ($id == '') {
                $reg = $this->dbSelectQuery($this->sqlLogin());
            } else {
                $reg = $this->dbSelectQuery($this->sqlLoginID($id));
            }
            if (count($reg) > 0) {
                if (!$this->permitirLogin($reg[0]['id'])) {
                    return array(
                        'error' => 0,
                        'mensaje' => '¡Error!',
                        'errores' => array(
                            $this->usuarioCampo => traerError(8)
                        )
                    );
                }
                $this->sesSetActual($reg[0]);
                $this->sesSet('recordar', @$this->post['recordar'] == 1);
                if (method_exists($this, 'arreglarSesion')) {
                    $this->arreglarSesion();
                }
                return array(
                    'error' => 0,
                    'mensaje' => traerError(27),
                    'redireccion' => RaizPanel . 'home'
                );
            } else {
                $this->errores[$this->usuarioCampo] = traerError(5);
                tirarError(1);
            }
        }
    }

    function permitirLogin($usuario = null)
    {
        return true;
    }

    function setDatosPlantilla()
    {
        $this->plnPonerArray($this->sesGetCompletoPlantilla());
        $ver = array();
        if (isset(BITDIX_PANELES[LOGIN_ACTUAL])) {
            foreach (BITDIX_PANELES[LOGIN_ACTUAL] as $k => $v) {
                if (is_string($v)) {
                    $ver['plnlog_' . $k] = $v;
                }
            }
        }
        $this->plnPonerArray($ver);
    }

    function noTieneAccesoVista()
    {
        return ($this->sesHayUsuario() && is_array(BITDIX_PANELES[LOGIN_ACTUAL]['puestos']) && count(array_intersect(@BITDIX_PANELES[LOGIN_ACTUAL]['puestos'], $this->sesGet('permisos'))) == 0);
    }

    function getPermisos()
    {
        $ret = array();
        if (!isset(BITDIX_PANELES[LOGIN_ACTUAL]['permisos']) || !is_array(@BITDIX_PANELES[LOGIN_ACTUAL]['permisos']) || count(@BITDIX_PANELES[LOGIN_ACTUAL]['permisos']) == 0 || $this->noTieneAccesoVista()) {
            return $ret;
        }
        $perm = BITDIX_PANELES[LOGIN_ACTUAL]['permisos'];
        foreach ($perm as $kp => $p) {
            if (!isset($p['nombre']))
                $p['nombre'] = ucfirst(@$p['link']);
            $p['active'] = @$p['link'] == @$_GET['ver'] ? 'active' : '';
            $p['nombreUrl'] = aURL($p['nombre']);
            if (isset($p['submenu'])) {
                $submenu = array();
                foreach ($p['submenu'] as $sm) {
                    if (!isset($sm['nombre'])) {
                        $sm['nombre'] = ucfirst($sm['link']);
                    }
                    $submenu[aURL($sm['nombre'])] = $sm;
                }
                ksort($submenu);
                $subs = array();
                $subs[0]['ponerBloques'][] = array(
                    $submenu,
                    'Submenu1'
                );
                $p['ponerBloques'][] = array(
                    $subs,
                    'Complejo'
                );
                unset($p['submenu']);
                unset($p['puestos']);
            } else
                $p['ponerBloques'][] = array(
                    true,
                    'Sencillo'
                );
            $ret[] = $p;
        }
        return $ret;
    }

    public function ver()
    {
        $plantilla = @$this->principal->originalGet['ver'];
        $subPlantilla = @$this->principal->originalGet['subver'];
        if ($plantilla == 'salir' || $subPlantilla == 'salir') {
            $this->sesDesloguearYSalir();
        }
        $this->plnIniciar('particular/vistas/' . BITDIX_PANELES[LOGIN_ACTUAL]['vista'] . '/');
        $this->plnIncluir('comunes/universal', 'contenido');
        $this->fetchUsuario();
        try {
            $this->mostrar($plantilla, $subPlantilla);
        } catch (Exception $e) {
            header('HTTP/1.0 404 not found');
            $this->contenido = '{contenido}';
            $this->plnIncluir('comunes/universal', 'contenido');
            if (method_exists($this, 'ponerInterna')) {
                // v($_GET);
                $this->ponerInterna();
            }
            $this->plnIncluir('alertas/error-404', 'interna');
            if (DEBUGEAR) {
                $this->plnPonerArray(array(
                    'codigo' => $e->getCode(),
                    'mensaje' => $e->getMessage()
                ));
            } else {
                $this->plnPonerArray(array(
                    'codigo' => 345345,
                    'mensaje' => 'No encontramos lo que estás buscando'
                ));
            }
            if (defined('EP_marca_variables')) {
                $this->plnPonerArray(EP_marca_variables);
            }
        }
        $this->plnPonerBloque(true, $this->fetchUsuario() ? 'Adentro' : 'Afuera');
        $this->plnPonerBloque(true, AMBIENTE . '1');
        $this->plnPonerBloque(true, AMBIENTE . '2');
        $this->plnPonerBloque(true, AMBIENTE . '3');
        $this->plnPonerArray(array(
            'plantilla' => $plantilla,
            'raiz' => Raiz,
            'raizVista' => RaizVista,
            'raizApi' => RaizApi,
            'raizPanel' => RaizPanel,
            'cliente' => CLIENTE,
            'cliente_2d' => CLIENTE_2D,
            'panelSesionesClase' => SESION_LOGINS,
            'instancia' => INSTANCIA,
            'JStiempos' => JStiempos,
            'FacebookAPIKey' => defined('FacebookAPIKey') ? FacebookAPIKey : '',
            'FacebookAPIVersion' => defined('FacebookAPIVersion') ? FacebookAPIVersion : '',
            'GoogleClientID' => defined('GoogleClientID') ? GoogleClientID : '',
            'GoogleAPI' => defined('GoogleAPI') ? GoogleAPI : '',
            'version' => date('Ymd' . (DEBUGEAR ? 'His' : 'His')),
            'anio' => date('Y'),
            'ambiente' => AMBIENTE,
            'GranDominio' => GRAN_DOMINIO,
            'ahora' => date('Y-m-d H.i.s'),
            'Webpush_Public' => defined('Webpush_Public') ? Webpush_Public : '',
            'GoogleRecaptchaPublic' => GoogleRecaptchaPublic,
            'nombreGeneral' => defined('nombreGeneral') ? nombreGeneral : CLIENTE,
            'nombreGeneralCorto' => defined('nombreGeneralCorto') ? nombreGeneralCorto : CLIENTE,
            'idioma' => IDIOMA
        ));
        $this->setDatosPlantilla();
        $this->plnPonerBloque($this->getPermisos(), 'SubMenu');
        $this->plnPonerBloque(IDIOMA == 'esp', 'Espaniol');
        $this->plnPonerBloque(IDIOMA == 'ing', 'Ingles');
        $this->plnPonerBloque(IDIOMA == 'por', 'Portugues');
        $this->plnPonerBloque(IDIOMA == 'chi', 'Chino');
        $this->plnPonerArray(traerIdioma());
        $this->plnMostrar(true, false);
    }

    function buscarSubdominio($url, $tabla)
    {
        if ($_SERVER[SERVER_SVR_NAME] != GRAN_DOMINIO)
            redirigir(RaizPanel . 'home');
        $url = aURL($url);
        $reg = $this->dbSelectQuery($this->sqlSelect($tabla, array(
            'subdominio' => $url,
            'publicado' => 1,
            'activo' => 1
        )));
        if (count($reg) > 0) {
            redirigir('//' . $url . '.' . GRAN_DOMINIO);
        }
        redirigir(RaizPanel . 'home');
    }

    function editarFormulario($plantilla, $subPlantilla, $idpublico)
    {
        $archivo = BITDIX_DIR . 'particular/controladores/' . $plantilla . '.php';
        if (!file_exists($archivo) || !include_once($archivo)) {
            $archivo = BITDIX_DIR . 'general/controladores/' . $plantilla . '.php';
            if (!file_exists($archivo) || !include_once($archivo)) {
                redirigir(RaizPanel . '');
            }
        }
        $obj = new $plantilla($this->principal);
        $this->plnIncluir('comunes/editar-formulario', 'interna', [
            'idpublico' => $idpublico,
            'claseUrl' => $plantilla,
            'jsonRegistro' => json_encode($obj->traerEdicion($idpublico))
        ]);
        $this->plnIncluir('comunes/formulario-lineas', 'lineasFormulario');
        // TODO: restringir el acceso realmente
        $obj->accesoNecesario = true;
        $this->plnPonerBloque($obj->armarFormulario(), 'Lineas');
    }

    function mostrarDinamico($plantilla, $subPlantilla)
    {
        $archivo = BITDIX_DIR . 'particular/controladores/' . $plantilla . '.php';
        if (!file_exists($archivo) || !include_once($archivo)) {
            $archivo = BITDIX_DIR . 'general/controladores/' . $plantilla . '.php';
            if (!file_exists($archivo) || !include_once($archivo)) {
                redirigir(RaizPanel . '');
            }
        }
        $obj = new $plantilla($this->principal);
        if ($obj->datatableUnAjax) {
            switch ($subPlantilla) {
                case 'editar':
                    $this->plnIncluir('comunes/formulario-suelto', 'interna', $obj->datosListado);
                    $this->plnPonerArray(array(
                        'idpublico' => $obj->getId()
                    ));
                    break;
                default:
                    $this->plnIncluir('comunes/interna', 'pagina');
                    $this->plnIncluir('comunes/dinamico/interna', 'interna');
                    $this->plnIncluir('comunes/dinamico/head', 'cssPropio');
                    $this->plnIncluir('comunes/dinamico/foot', 'jsPropio');
                    $obj->accesoNecesario = true;
                    $this->plnIncluir('comunes/formulario-lineas', 'lineasFormulario');
                    $this->plnPonerBloque($obj->armarFormulario(), 'Lineas');
                    $this->plnPonerBloque($obj->armarLista(), 'Listables');
                    $this->plnPonerArray(array(
                        'rutaDinamicaEditar' =>  $plantilla . '/traerEdicion',
                        'rutaDinamicaBorrar' =>  $plantilla . '/borrar',
                        'rutaDinamicaAlJson' => $plantilla . '/lista',
                        'claseUrl' => $plantilla,
                        'dataTableConfig' => json_encode($obj->datatablaUnAjaxConfig)
                    ));
                    break;
            }
        } elseif ($obj->datatable) {
            switch ($subPlantilla) {
                case 'editar':
                    $this->plnIncluir('comunes/formulario-suelto', 'interna', $obj->datosListado);
                    $this->plnPonerArray(array(
                        'idpublico' => $obj->getId()
                    ));
                    break;
                default:
                    $this->plnIncluir(is_null($obj->customListaPlantilla) ? 'comunes/lista-datatable' : $obj->customListaPlantilla, 'interna', $obj->datosListado);
                    $parseados = parsearRegistrosDatatable($obj->getRegistrosOrdenados());
                    $this->plnPonerBloque($parseados['columnasListadas'], 'Encabezados');
                    // v($parseados['registros']);
                    $this->plnPonerBloque($parseados['registros'], 'Registros');
                    $this->plnPonerArray(array(
                        'jsonRegistros' => json_encode($parseados['registros']),
                        'ordenDT' => json_encode($obj->ordenDT)
                    ));
                    $this->plnPonerBloque($obj->puedeExportar, 'PuedeExportar');
                    $this->plnPonerBloque($obj->puedeFiltrar, 'PuedeFiltrar');
                    // TODO: mostrar el agregar según los puestos asignados
                    $this->plnPonerBloque($obj->agregable, 'PuedeAgregar');
                    break;
            }
        } elseif ($obj->conOrdenamiento) {
            $this->plnIncluir(is_null($obj->customListaPlantilla) ? 'comunes/lista-ordenada' : $obj->customListaPlantilla, 'interna', $obj->datosListado);
            $registros = $obj->getRegistrosOrdenados();
            $this->plnPonerBloque($registros, 'Registros');
            $this->plnPonerArray(array(
                'jsonRegistros' => json_encode($registros)
            ));
        } else {
            $this->plnIncluir(is_null($obj->customListaPlantilla) ? 'comunes/lista' : $obj->customListaPlantilla, 'interna', $obj->datosListado);
            $this->plnPonerBloque($obj->puedeClonar, 'Clonar');
            if (count($obj->accionesAdicionales) > 0) {
                foreach ($obj->accionesAdicionales as $accion) {
                    $this->plnPonerBloque(true, ucfirst($accion));
                }
            }
        }
        $this->plnIncluir('comunes/formulario-lineas', 'lineasRegistro');
        // TODO: restringir el acceso realmente
        $obj->accesoNecesario = true;
        $this->plnPonerBloque($obj->armarFormulario(), 'Lineas');
    }

    function mostrarDinamicoHijosOrdenados($plantilla = '', $subPlantilla = '')
    {
        $archivo = BITDIX_DIR . 'particular/controladores/' . $plantilla . '.php';
        require_once $archivo;
        $obj = new $plantilla($this->principal);
        $this->plnIncluir(is_null($obj->customListaPlantilla) ? 'comunes/lista-ordenada-hijos' : $obj->customListaPlantilla, 'interna', $obj->datosListado);
        $this->plnPonerArray($obj->getPadre($subPlantilla));
        $registros = $obj->getRegistrosOrdenados();
        $this->plnPonerBloque($registros, 'Registros');
        $this->plnPonerArray(array(
            'jsonRegistros' => json_encode($registros)
        ));
        $this->plnIncluir('comunes/formulario-lineas', 'lineasRegistro');
        $obj->accesoNecesario = true;
        $this->plnPonerBloque($obj->armarFormulario(), 'Lineas');
    }
}
