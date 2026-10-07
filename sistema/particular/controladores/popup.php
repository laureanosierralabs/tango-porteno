<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'particular/controladores/sitemap.php';

class popup
{
    use Objetos {
        guardar as objGuardar;
    }

    public $datosListado = array(
        'claseSingular' => 'popup',
        'clasePlural' => 'popups',
        'claseUrl' => 'popup',
        'claseNombre' => 'Popups',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->nombre = 'popup';
        $this->datatableUnAjax = true;
        $this->accionesAdicionales = array(
            'editarRapido'
        );
        $this->sqlRegistrosListadosCustom = 'sqlPopups';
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
                'tipo' => 'imagen',
                'nombre' => 'img_esp',
                'mostrar' => 'Español',
                'anchoBS4' => 'col-lg-3'
            ),
            array(
                'tipo' => 'imagen',
                'nombre' => 'img_ing',
                'mostrar' => 'Inglés',
                'anchoBS4' => 'col-lg-3'
            ),
            array(
                'tipo' => 'imagen',
                'nombre' => 'img_por',
                'mostrar' => 'Portugués',
                'anchoBS4' => 'col-lg-3'
            ),
            array(
                'tipo' => 'imagen',
                'nombre' => 'img_chi',
                'mostrar' => 'Chino',
                'anchoBS4' => 'col-lg-3'
            ),
            array(
                'tipo' => 'fecha',
                'nombre' => 'desde',
                'anchoBS4' => 'col-lg-5',
                'requerimiento' => 'texto,fechaValida'
            ),
            array(
                'tipo' => 'fecha',
                'nombre' => 'hasta',
                'anchoBS4' => 'col-lg-5',
                'requerimiento' => 'texto,fechaValida'
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'link1_visible',
                'mostrar' => 'Botón 1 visible',
                'anchoBS4' => 'col-lg-3',
                'opciones' => BITDIX_BINARIOS,
                'requerimiento' => 'texto'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'link1_texto',
                'mostrar' => 'Variable de texto del botón 1',
                'anchoBS4' => 'col-lg-4',
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'link1_url',
                'mostrar' => 'Link botón 1',
                'anchoBS4' => 'col-lg-5',
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'link2_visible',
                'mostrar' => 'Botón 2 visible',
                'anchoBS4' => 'col-lg-3',
                'opciones' => BITDIX_BINARIOS,
                'requerimiento' => 'texto'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'link2_texto',
                'mostrar' => 'Variable de texto del botón 2',
                'anchoBS4' => 'col-lg-4',
            ),
            array(
                'tipo' => 'textoLargo',
                'nombre' => 'link2_url',
                'mostrar' => 'Link botón 2',
                'anchoBS4' => 'col-lg-5',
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
        @mkdir(BITDIX_DIR . '../imagenes/', 0755, true);
        // foreach ($this->campos as $campo) {
        //     switch ($campo['tipo']) {
        //         case 'imagen':
        //             $img = $campo['nombre'];
        //             if (isset($ret[$img]) && $ret[$img] != '') {
        //                 try {
        //                     $nuevo = $ret[$img] . '.webp';
        //                     resizeAndCropToWebP(BITDIX_DIR . '../archivos/originales/' . $ret[$img], BITDIX_DIR . '../imagenes/' . $nuevo, 500, 350);
        //                     $ret[$img] = $nuevo;
        //                 } catch (Exception $e) {
        //                     // Manejo de errores
        //                 }
        //             }
        //             break;
        //     }
        // }
        constatar('popups', $ret, BITDIX_DIR . '../archivos/popups');
        $sm = new sitemap($this->principal);
        $sm->actualizar();
    }

    function info()
    {
        // phpinfo();
        // exit();
    }
}
