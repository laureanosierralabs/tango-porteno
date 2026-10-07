<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'particular/controladores/sitemap.php';

class nsslider
{
    use Objetos {
        guardar as objGuardar;
    }

    public $datosListado = array(
        'claseSingular' => 'nsslider',
        'clasePlural' => 'nsslider',
        'claseUrl' => 'nsslider',
        'claseNombre' => 'Nuestro Show - Slider',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->nombre = 'nsslider';
        $this->datatableUnAjax = true;
        $this->accionesAdicionales = array(
            'editarRapido'
        );
        $this->sqlRegistrosListadosCustom = 'sqlNSSliderAdmin';
        $this->datatablaUnAjaxConfig = array(
            'order' => [
                2,
                'asc'
            ],
            'columns' => array(
                array(
                    'title' => 'Título',
                    'data' => 'nombre'
                ),
                array(
                    'title' => 'Imagen ID',
                    'data' => 'imagen_etiqueta'
                ),
                array(
                    'title' => 'Posición',
                    'data' => 'posicion'
                ),
                array(
                    'title' => 'Visible',
                    'data' => 'B*publicado'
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
                'mostrar' => 'Nombre',
                'hint' => 'No es visible',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'posicion',
                'mostrar' => 'Posición',
                'hint' => 'No es visible, pero es el orden en que aparece. Cuidado con que se repitan.',
                'requerimiento' => 'texto,numeroEntero',
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'publicado',
                'mostrar' => '¿Visible?',
                'opciones' => BITDIX_BINARIOS,
                'requerimiento' => 'texto',
                'default' => 0
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'imagen_variable',
                'mostrar' => 'Imagen ID',
                'cruzada' => 'imagenes_variables',
                'requerimiento' => 'texto'
            ),
        );
    }

    function getFront()
    {
        $reg = $this->dbSelectQuery($this->sqlNSSliderFront());
        return carrusear($reg, 1, 'Imagenes');
    }
    function despuesDeTodo()
    {
        $sm = new sitemap($this->principal);
        $sm->actualizar();
    }

    function getFrontGastro()
    {
        $idi = traerIdioma();
        $imagenes = [];
        for ($i = 1; $i <= 4; $i++) {
            if ($idi['imgDhomeGSlide' . $i] != '') {
                $nuevo = [
                    'mobileGS' => $idi['imgMhomeGSlide' . $i],
                    'desktopGS' => $idi['imgDhomeGSlide' . $i]
                ];
                $imagenes[] = $nuevo;
            }
        }
        return carrusear($imagenes, 1, 'ImagenGastronomiaSlider');
    }
}
