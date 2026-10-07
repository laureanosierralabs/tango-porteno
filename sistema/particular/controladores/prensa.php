<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'particular/controladores/sitemap.php';

class prensa
{
    use Objetos {
        guardar as objGuardar;
    }

    public $datosListado = array(
        'claseSingular' => 'artículo de prensa',
        'clasePlural' => 'artículos de prensa',
        'claseUrl' => 'prensa',
        'claseNombre' => 'Prensa',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->nombre = 'prensa';
        $this->datatableUnAjax = true;
        $this->accionesAdicionales = array(
            'editarRapido'
        );
        // $this->sqlRegistrosListadosCustom = 'sqlPrensa';
        $this->datatablaUnAjaxConfig = array(
            'columns' => array(
                array(
                    'title' => 'Título',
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
                'tipo' => 'texto',
                'nombre' => 'nombre',
                'mostrar' => 'Título',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'cuerpo',
                'mostrar' => 'Cuerpo',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'link',
                'mostrar' => 'Link',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'imagen',
                'nombre' => 'imagen',
                'mostrar' => 'Imagen',
                'requerimiento' => 'texto',
            ),
        );
    }

    // function lista()
    // {
    //     $ok = $this->dbSelectQuery($this->{$this->sqlRegistrosListadosCustom}());
    //     return array('error' => 0, 'data' => $ok);
    // }
    function despuesDeTodo()
    {
        $sm = new sitemap($this->principal);
        $sm->actualizar();
    }
}
