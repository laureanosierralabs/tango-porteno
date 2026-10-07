<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';

class tarifasHero
{
    use Objetos {
        guardar as objGuardar;
    }

    public $datosListado = array(
        'claseSingular' => 'hero de tarifas',
        'clasePlural' => 'heros de tarifas',
        'claseUrl' => 'tarifasHero',
        'claseNombre' => 'Heros de Tarifas',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->nombre = 'tarifasHero';
        $this->datatableUnAjax = true;
        $this->accionesAdicionales = array(
            'editarRapido'
        );
        $this->sqlRegistrosListadosCustom = 'sqlTarifasHero';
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
        $this->campos = array(
            array(
                'tipo' => 'fecha',
                'nombre' => 'desde',
                'anchoBS4' => 'col-lg-3',
                'requerimiento' => 'texto,fechaValida'
            ),
            array(
                'tipo' => 'fecha',
                'nombre' => 'hasta',
                'anchoBS4' => 'col-lg-3',
                'requerimiento' => 'texto,fechaValida'
            ),
        );
    }

    function guardar()
    {
        $ret = $this->objGuardar();
        if ($ret['error'] == 0) {
            $ret['errMensaje'] = 'Cambios guardados correctamente';
        }
        return $ret;
    }

    function despuesDeTodo()
    {
        $reg = $this->lista();
        $ret = $reg['data'][0];
        constatar('tarifasHero', $ret, BITDIX_DIR . '../archivos/tarifasHero');
    }

    function getFront()
    {
        $ok = @include_once(BITDIX_DIR . '../archivos/tarifasHero.php');
        if ($ok === false) {
            return false;
        }
        $date = date('Y-m-d');
        if ($date >= $tarifasHero['desde'] && $date <= $tarifasHero['hasta']) {
            return true;
        }
        return false;
    }
}
