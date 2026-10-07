<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';

class sitemap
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

    function __construct(Principal $principal) {}

    function actualizar()
    {
        try {
            $this->plnIniciar('particular/vistas/tango24/');
            $this->plnIncluir('paginas/sitemap.xml', 'contenido');
            $paginas = [
                '',
                'nuestra-casa',
                'nuestro-show',
                'gastronomia',
                'eventos',
                'blog',
                'tarifas',
                'contacto'
            ];
            $fecha = date('c');
            $parsed = [];
            foreach ($paginas as $p) {
                $parsed[] = [
                    'loc' => 'https:' . Raiz . 'esp/' . $p,
                    'lastmod' => $fecha,
                ];
            }
            $this->plnPonerBloque($parsed, 'Paginas');
            $this->plnLimpiar();
            file_put_contents('sitemap.xml', $this->contenido);
        } catch (Exception $e) {
        }
    }
}
