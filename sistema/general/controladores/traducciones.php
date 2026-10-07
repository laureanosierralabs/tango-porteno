<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'particular/controladores/sitemap.php';

class traducciones
{
    use Objetos {
        guardar as objGuardar;
    }

    public $datosListado = array(
        'claseSingular' => 'traducción',
        'clasePlural' => 'traducciones',
        'claseUrl' => 'traducciones',
        'claseNombre' => 'Traducciones',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->nombre = 'traducciones';
        $this->datatableUnAjax = true;
        $this->accionesAdicionales = array(
            'editarRapido'
        );
        $this->sqlRegistrosListadosCustom = 'sqlTraducciones';
        $this->datatablaUnAjaxConfig = array(
            'columns' => array(
                array(
                    'title' => 'Clave',
                    'data' => 'nombre'
                ),
                array(
                    'title' => 'Español',
                    'data' => 'esp'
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
                'listado' => true,
                'mostrar' => 'Clave',
                'hint' => 'No cambiar',
                'buscar' => true,
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'esp',
                'listado' => true,
                'mostrar' => 'Español',
                'buscar' => true,
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'ing',
                'listado' => false,
                'buscar' => true,
                'mostrar' => 'Inglés'
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'por',
                'listado' => false,
                'buscar' => true,
                'mostrar' => 'Portugués'
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'chi',
                'listado' => false,
                'buscar' => true,
                'mostrar' => 'Chino'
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
        $this->post['esp'] = strip_tags($this->post['esp'], '<br><b><i><u>');
        $this->post['ing'] = strip_tags($this->post['ing'], '<br><b><i><u>');
        $ret = $this->objGuardar();
        return $ret;
    }

    function despuesDeTodo()
    {
        $otros = ['ing', 'por', 'chi'];
        $reg = $this->dbSelectQuery($this->sqlSelect($this->tabla, array(
            'activo' => 1
        ), 'id, esp, ' . implode(',', $otros) . ', nombre'));
        $ret = array(
            'esp' => array()
        );
        foreach ($otros as $o) {
            $ret[$o] = [];
        }
        foreach ($reg as $r) {
            //             $datos = array(
            //                 'esp' => strip_tags($r['esp'], '<br><b><i><u>'),
            //                 'ing' => strip_tags($r['ing'], '<br><b><i><u>')
            //             );
            //             $this->dbEjecutar($this->sqlUpdate('', $datos, array(
            //                 'id' => $r['id']
            //             )));
            $ret['esp']['l' . $r['id']] = $r['esp'];
            $ret['esp']['txt' . $r['nombre']] = $r['esp'];
            foreach ($otros as $o) {
                $ret[$o]['l' . $r['id']] = $r[$o] != '' ? $r[$o] : $r['esp'];
                $ret[$o]['txt' . $r['nombre']] = $r[$o] != '' ? $r[$o] : $r['esp'];
            }
        }
        foreach ($ret['esp'] as $num => $r) {
            $ret['esp']["{$num}"] = nl2br($r);
            $ret['esp']["{$num}NNL"] = strip_tags($r);
            foreach ($otros as $o) {
                $ret[$o]["{$num}"] = nl2br($ret[$o][$num]);
                $ret[$o]["{$num}NNL"] = nl2br($ret[$o][$num]);
            }
        }
        constatar('traducciones', $ret, BITDIX_DIR . '../archivos/traducciones');

        $sm = new sitemap($this->principal);
        $sm->actualizar();
    }
}
