<?php
require_once BITDIX_DIR.'general/controladores/objetos.php';

class puestos
{
    use Objetos;

    public $datosListado = array(
        'claseSingular' => 'puesto',
        'clasePlural' => 'puestos',
        'claseUrl' => 'puestos',
        'claseNombre' => 'Puestos',
        'listaNombre' => 'Nombre'
    );

    function __construct(Principal $principal)
    {
        $this->datatableUnAjax = true;
        $this->inciar($principal);
        $this->puedeAgregar = array(
            1
        );
        $this->puedeEditar = $this->puedeAgregar;
        $this->puedeBorrar = $this->puedeAgregar;
        $this->campos = array(
            array(
                'tipo' => 'texto',
                'nombre' => 'nombre',
                'requerimiento' => 'texto'
            ),
            array(
                'tipo' => 'texto',
                'nombre' => 'clase',
                'requerimiento' => 'texto'
            )
        );
    }
}