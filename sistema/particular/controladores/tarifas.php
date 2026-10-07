<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';
require_once BITDIX_DIR . 'particular/controladores/sitemap.php';

class tarifas
{
    use Objetos {
        guardar as objGuardar;
    }

    public $datosListado = array(
        'claseSingular' => 'tarifas',
        'clasePlural' => 'tarifas',
        'claseUrl' => 'tarifas',
        'claseNombre' => 'Tarifas',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->nombre = 'tarifas';
        $this->datatableUnAjax = true;
        $this->accionesAdicionales = array(
            'editarRapido'
        );
        $this->sqlRegistrosListadosCustom = 'sqlTarifasAdmin';
        $this->datatablaUnAjaxConfig = array(
            'order' => [
                1, 'asc'
            ],
            'columns' => array(
                array(
                    'title' => 'Clave',
                    'data' => 'nombre'
                ),
                array(
                    'title' => 'Posición',
                    'data' => 'posicion'
                ),
                array(
                    'title' => 'Título en español',
                    'data' => 'traduccion_nombre_esp'
                ),
                array(
                    'title' => 'Precio en español',
                    'data' => 'traduccion_precio_esp'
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
            array(
                'tipo' => 'select',
                'nombre' => 'traduccion_nombre',
                'mostrar' => 'Traducción ID Nombre',
                'cruzada' => 'traducciones',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'traduccion_precio',
                'mostrar' => 'Traducción ID Precio',
                'cruzada' => 'traducciones',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'traduccion_sup',
                'mostrar' => 'Traducción ID Sup',
                'cruzada' => 'traducciones',
                'requerimiento' => 'texto',
            ),
            array(
                'tipo' => 'select',
                'nombre' => 'traduccion_texto',
                'mostrar' => 'Traducción ID Texto',
                'cruzada' => 'traducciones',
                'requerimiento' => 'texto',
            ),
        );
    }

    function getFront()
    {
        $reg = $this->dbSelectQuery($this->sqlTarifasFront());
        return carrusear($reg, 1, 'Imagenes');
    }

    function despuesDeTodo()
    {
        $sm = new sitemap($this->principal);
        $sm->actualizar();
    }
}
