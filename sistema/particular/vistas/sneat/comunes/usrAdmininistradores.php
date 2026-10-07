<?php
require_once BITDIX_DIR . 'general/controladores/usrGeneral.php';

class usrAdmininistradores
{

    use usrGeneral;

    function mostrar($plantilla = '', $subPlantilla = '')
    {
        if (!$this->sesHayUsuario()) {
            $this->plnIncluir('paginas/usuarios/login', 'pagina');
            $this->plnIncluir('paginas/usuarios/css', 'cssPropio');
            return;
        }
        $this->plnIncluir('comunes/interna', 'pagina');
        switch ($plantilla) {
            case 'traducciones':
                $this->plnIncluir('paginas/dinamico/interna', 'interna');
                break;
            default:
                redirigir(RaizPanel.'traducciones');
                break;
        }
    }
}
