<?php
require_once BITDIX_DIR.'general/controladores/administradores.php';

class logins extends administradores
{

    public $datosListado = array(
        'claseSingular' => 'usuario',
        'clasePlural' => 'usuarios',
        'claseUrl' => 'logins',
        'claseNombre' => 'Usuarios',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->sqlRegistrosListadosCustom = 'sqlLogins';
        $this->agregable = true;
        $this->ordenDT = array(
            array(
                0,
                'asc'
            )
        );
        $this->accionesAdicionales = array(
            'quitar',
            'editar'
            // 'notificar&&endpoint'
        );
        $pop = array_pop($this->datatablaUnAjaxConfig['columns']);
        $this->datatablaUnAjaxConfig['columns'][] = array(
            'title' => 'Apellido',
            'data' => 'apellido'
        );
        $this->datatablaUnAjaxConfig['columns'][] = array(
            'title' => 'Email',
            'data' => 'L*Email'
        );
        $this->datatablaUnAjaxConfig['columns'][] = array(
            'title' => 'Documento',
            'data' => 'documento'
        );
        $this->datatablaUnAjaxConfig['columns'][] = array(
            'title' => 'Celular',
            'data' => 'celular'
        );
        $this->datatablaUnAjaxConfig['columns'][] = $pop;
        $this->datatableUnAjax = true;
        $this->nombre = 'locales';
        $this->inciar($principal);
        $this->puedeAgregar = array(
            'webmasters',
            'administradores'
        );
        $this->puedeEditar = array(
            'webmasters',
            'administradores'
        );
        $this->campos = array(
            array(
                'tipo' => 'texto',
                'nombre' => 'nombre',
                'mostrar' => 'Nombre',
                'requerimiento' => 'texto'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'apellido',
                'requerimiento' => 'texto'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'email',
                'requerimiento' => 'texto,email',
                'unico' => true
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'documento',
                'requerimiento' => 'texto,numeroEntero',
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'celular',
                'requerimiento' => 'texto',
            ),
            'puestos' => array(
                'tipo' => 'multiple',
                'nombre' => 'puestos',
                'cruzada' => 'puestos',
                'mostrar' => 'Roles',
                'select2' => true,
                'filtro' => array(
                    array(
                        ' id>1 '
                    )
                )
            ),
            'contrasenia1' => array(
                'tipo' => 'password',
                'nombre' => 'contrasenia1',
                'mostrar' => 'Contraseña'
            ),
            'contrasenia2' => array(
                'tipo' => 'password',
                'nombre' => 'contrasenia2',
                'mostrar' => 'Confirmar contraseña'
            )
        );
    }

    function guardar()
    {
        return parent::guardarDerivado();
    }

    function intento()
    {
        return $this->login();
    }

    function getMisPermisos()
    {
        $hijos = $this->getHijosCompletos('puestos', $this->sesGet('idpublico', 'logins'));
        $ret = array();
        foreach ($hijos as $h)
            $ret[$h['acceso']] = $h;
        return $ret;
    }
}