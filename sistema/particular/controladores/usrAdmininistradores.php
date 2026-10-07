<?php
require_once BITDIX_DIR . 'general/controladores/usrGeneral.php';

class usrAdmininistradores
{

    use usrGeneral;

    function mostrar($plantilla = '', $subPlantilla = '')
    {
        if (!$this->sesHayUsuario()) {
            $this->plnIncluir('comunes/usuarios/login', 'pagina');
            $this->plnIncluir('comunes/usuarios/css', 'cssPropio');
            return;
        }
        $this->plnIncluir('comunes/interna', 'pagina');
        switch ($plantilla) {
            case 'nsslider':
            case 'tarifas':
            case 'prensa':
            case 'blog':
            case 'traducciones':
            case 'imagenes_variables':
                $this->mostrarDinamico($plantilla, $subPlantilla);
                break;
            case 'tarifasHero':
                $this->editarFormulario($plantilla, $subPlantilla, 'unicotah');
                break;
            case 'popup':
                $this->editarFormulario($plantilla, $subPlantilla, 'unicoit');
                break;
            default:
                redirigir(RaizPanel . 'traducciones');
                break;
        }
        $this->plnPonerArray([
            'menuActive' . ucfirst($plantilla) => 'active'
        ]);
    }
}
