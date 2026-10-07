<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'particular/controladores/sitemap.php';

class imagenes_variables
{
    use Objetos {
        guardar as objGuardar;
    }

    public $datosListado = array(
        'claseSingular' => 'imagen variable',
        'clasePlural' => 'imágenes variables',
        'claseUrl' => 'imagenes_variables',
        'claseNombre' => 'Imágenes variables',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->nombre = 'imagenes_variables';
        $this->datatableUnAjax = true;
        $this->accionesAdicionales = array(
            'editarRapido'
        );
        $this->sqlRegistrosListadosCustom = 'sqlImagenesVariables';
        $this->datatablaUnAjaxConfig = array(
            'columns' => array(
                array(
                    'title' => 'Clave',
                    'data' => 'nombre'
                ),
                array(
                    'title' => 'Acciones',
                    'data' => 'idpublico'
                )
            ),
            'columnDefs' => array(
                array(
                    "targets" => -1,
                    "searchable" => false,
                    "sortable" => false,
                    "render" => 'renderAcciones'
                )
            )
        );
        $this->inciar($principal);
        $this->puedeAgregar = array(
            1,
            50
        );
        $this->agregable = true;
        $this->campos = array(
            array(
                'tipo' => DEBUGEAR ? 'texto' : 'mostrar',
                'nombre' => 'nombre',
                'mostrar' => 'Clave',
                'hint' => 'No cambiar',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'imagen',
                'nombre' => 'desktop',
                'mostrar' => 'Desktop',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'imagen',
                'nombre' => 'mobile',
                'mostrar' => 'Mobile',
            ),
            array(
                'listado' => true,
                'nombre' => 'idpublico',
                'mostrar' => 'Acciones',
                'tablaEspecial' => 'id',
                'acciones' => 'editar,borrar'
            )
        );
    }

    function lista()
    {
        $ok = $this->dbSelectQuery($this->{$this->sqlRegistrosListadosCustom}());
        return array('error' => 0, 'data' => $ok);
    }

    function guardar()
    {
        $ret = $this->objGuardar();
        return $ret;
    }

    function despuesDeTodo()
    {
        $reg = $this->dbSelectQuery($this->sqlSelect($this->tabla, array(
            'activo' => 1
        ), 'id, desktop, mobile, nombre'));
        $ret = array();
        $pref = '/archivos/originales/';
        foreach ($reg as $r) {
            $ret['imgD' . $r['nombre']] = $pref . $r['desktop'];
            $ret['imgM' . $r['nombre']] = $pref . ($r['mobile'] != '' ? $r['mobile'] : $r['desktop']);
            $ret['imgIdD' . $r['id']] = $pref . $r['desktop'];
            $ret['imgIdM' . $r['id']] = $pref . ($r['mobile'] != '' ? $r['mobile'] : $r['desktop']);
        }
        constatar('imagenes', $ret, BITDIX_DIR . '../archivos/imagenes');
        $sm = new sitemap($this->principal);
        $sm->actualizar();
    }
}
