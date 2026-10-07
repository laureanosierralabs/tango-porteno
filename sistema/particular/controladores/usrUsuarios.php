<?php
require_once BITDIX_DIR . 'general/controladores/usrGeneral.php';
require_once BITDIX_DIR . 'particular/controladores/prensa.php';
require_once BITDIX_DIR . 'particular/controladores/tarifas.php';
require_once BITDIX_DIR . 'particular/controladores/tarifasHero.php';
require_once BITDIX_DIR . 'particular/controladores/nsslider.php';
require_once BITDIX_DIR . 'particular/controladores/sitemap.php';
require_once BITDIX_DIR . 'particular/controladores/front26.php';

class usrUsuarios
{

    use usrGeneral;
    use Front26;

    function mostrar($plantilla = '', $subPlantilla = '')
    {
        if (VISTA_ACTUAL === 'tango26') {
            if ($this->mostrar26($plantilla, $subPlantilla)) {
                return;
            }
            // Página todavía no rediseñada: se muestra con la vista anterior.
            $this->contenido = '{contenido}';
            $this->plnIniciar('particular/vistas/tango24/');
            $this->plnIncluir('comunes/universal', 'contenido');
        }
        $menuNombre = @ucfirst($plantilla);
        $perLink = array();
        $sliderNS = false;
        switch ($plantilla) {
            case 'imagenes':
                require_once BITDIX_DIR . 'general/controladores/imagenes.php';
                $sm = new imagenes($this->principal);
                $sm->generar();
                break;
            case 'actualizar-sitemap':
                $sm = new sitemap($this->principal);
                $sm->actualizar();
                break;
            case 'comprar':
            case 'compra':
                // $this->plnIncluir('paginas/comprar', 'interna');
                redirigir(RaizPanel . 'e-commerce');
                break;
            case 'e-commerce':
                switch (IDIOMA) {
                    case 'esp':
                    case 'es':
                        redirigir('https://reservas.tangoporteno.com.ar/?preferido=es');
                        break;
                    case 'por':
                    case 'pt':
                        redirigir('https://reservas.tangoporteno.com.ar/?preferido=pt');
                        break;
                    case 'ing':
                    case 'en':
                        redirigir('https://reservas.tangoporteno.com.ar/?preferido=en');
                        break;
                    case 'chi':
                    case 'zh':
                        redirigir('https://reservas.tangoporteno.com.ar/?preferido=zh');
                        break;
                    default:
                        redirigir('https://reservas.tangoporteno.com.ar/?preferido=es');
                        break;
                }
                return;
                break;
            case 'contacto':
                $this->plnIncluir('paginas/contacto', 'interna');
                $titleAdicional = ' | {txtcontactoTituloNNL}';
                break;
            case 'tarifas':
                $this->plnIncluir('paginas/tarifas', 'interna', ['idioma2' => ucfirst(IDIOMA)]);
                $obj = new tarifas($this->principal);
                $reg = $obj->getFront();
                $this->plnPonerBloque($reg, 'SliderHero,SliderHero2');
                $this->plnPonerBloque(slides(3), 'ClaseInfo');
                $this->plnPonerBloque(slides(4), 'Info');
                $titleAdicional = ' | {txttarifasTituloNNL}';
                $obj = new tarifasHero($this->principal);
                $reg = $obj->getFront();
                $this->plnPonerBloque($reg, 'TarifasHero');
                break;
            case 'eventos':
                $this->plnIncluir('paginas/eventos', 'interna');
                $this->plnPonerBloque(carrusear(slides(4), 1, 'Imagenes'), 'SliderHero');
                $this->plnPonerBloque(slides(4), 'Pastillas');
                $this->plnPonerBloque(slides(4), 'SlidesInternaE1,SlidesInternaE2');
                $this->plnPonerBloque(true, 'Formulario');
                $titleAdicional = ' | {txteventosTituloNNL}';
                break;
            case 'gastronomia':
                $this->plnIncluir('paginas/gastronomia', 'interna');
                $this->plnPonerBloque(slides(3), 'Menus');
                $this->plnPonerBloque(slides(3), 'SlidesInternaG1,SlidesInternaG2');
                $this->plnPonerBloque(carrusear(slides(4), 1, 'Imagenes'), 'SliderStaff');
                $titleAdicional = ' | {txtgastronomiaTituloNNL}';
                break;
            case 'prensa':
                redirigir(RaizPanel . 'blog');
                // $this->plnIncluir('paginas/prensa', 'interna');
                // $obj = new prensa($this->principal);
                // $reg = $obj->lista();
                // $this->plnPonerBloque($reg['data'], 'Prensa');
                break;
            case 'blog':
                require_once BITDIX_DIR . 'particular/controladores/blog.php';
                $obj = new blog($this->principal);
                switch ($subPlantilla) {
                    case 'post':
                        $this->plnIncluir('paginas/blog-post', 'interna');
                        $reg = $obj->detalle();
                        $this->plnPonerBloque($reg['data'], 'BlogPost');
                        break;
                    case '':
                        $this->plnIncluir('paginas/blog', 'interna');
                        $this->plnPonerBloque(true, 'Formulario');
                        break;
                    default:
                        redirigir(RaizPanel . 'blog');
                }
                $titleAdicional = ' | {txtprensaTituloNNL}';
                break;
            case 'nuestro-show':
                $this->plnIncluir('paginas/nuestro-show', 'interna');
                $menuNombre = 'NuestroShow';
                $this->plnPonerBloque(slides(4), 'Pastillas');
                $sliderNS = true;
                $titleAdicional = ' | {txtnsTituloNNL}';
                break;
            case 'nuestra-casa':
                $this->plnIncluir('paginas/nuestra-casa', 'interna');
                $menuNombre = 'NuestraCasa';
                $this->plnPonerBloque(slides(2), 'Pastillas');
                $titleAdicional = ' | {txtncTituloNNL}';
                break;
            case 'home-test':
                $this->plnIncluir('paginas/home-test', 'interna');
            case '':
                $plantilla = 'home';
                $this->plnIncluir('paginas/home', 'interna');
                $this->popup();
                $this->gastroSlider();
                $sliderNS = true;
                $titleAdicional = ' | {txthomeDistinguidaNNL}';
                $this->plnPonerBloque(carrusear(slides(6), 1, 'Imagenes'), 'SliderHero');
                break;
            default:
                header("HTTP/1.0 404 Not Found");
                $this->plnIncluir('comunes/error-404', 'interna');
                $titleAdicional = ' | Not found';
                break;
        }
        if (!DEBUGEAR) {
            $this->plnIncluir('comunes/mapa', 'mapa');
        }
        $this->plnIncluir('comunes/ctaNS', 'ctaNS');
        $this->plnIncluir('comunes/ctaG', 'ctaG');
        if ($sliderNS) {
            $this->plnIncluir('comunes/sliderNS', 'sliderNS');
            $obj = new nsslider($this->principal);
            $reg = $obj->getFront();
            $this->plnPonerBloque($reg, 'SlidesNS1');
        }
        $this->plnPonerArray(array(
            'activoMenu' . $menuNombre => 'active',
            'activeLang' . ucfirst(IDIOMA) => 'active',
            'titleAdicional' => $titleAdicional ?? ''
        ));
        $this->ponerCanonicals();
        $this->plnPonerBloque(DEBUGEAR, 'Cliengo');
    }

    function ponerCanonicals()
    {
        $htmlLangs = [
            'es' => 'es-AR',
            'pt' => 'pt-BR',
            'en' => 'en-US',
            'zh' => 'zh-CN'
        ];
        $httpHost = Raiz;
        $httpHost = str_replace('www.', '', $httpHost);
        if (!DEBUGEAR) {
            $httpHost = str_replace('//', '//www.', $httpHost);
        }
        $request = trim($_SERVER['REQUEST_URI'], '/');
        $partes = explode('/', $request);
        $idiomas = [
            'antes' => ['esp', 'por', 'ing', 'chi'],
            'despues' => ['es', 'pt', 'en', 'zh']
        ];
        if (count($partes) == 0) {
            $partes = array_slice($idiomas['despues'], 0, 1);
        }
        $idioma = $partes[0];
        $dentro = false;
        foreach ($idiomas as $cuando => $opciones) {
            if (in_array($idioma, $opciones)) {
                $dentro = true;
            }
        }
        if (!$dentro) {
            array_unshift($partes, idiomaDefecto);
        }
        $idioma = $partes[0];
        $alternates = [];
        $idiomaIso2ok = $idioma;
        foreach ($idiomas as $cuando => $opciones) {
            if (in_array($idioma, $opciones)) {
                foreach ($opciones as $i => $idi) {
                    $cosas = $partes;
                    if ($idi == $idioma) {
                        $idiomaIso2ok = $idiomas['despues'][$i];
                        $cosas[0] = $idiomas['despues'][$i];
                        if ($cosas[0] == idiomaDefecto) {
                            array_shift($cosas);
                        }
                        $alternates[] = [
                            'idiomaIso2' => $idiomas['despues'][$i],
                            'hrefLang' => $htmlLangs[$idiomas['despues'][$i]],
                            'alternate' => $httpHost . implode('/', $cosas)
                        ];
                    } else {
                        $cosas[0] = $idiomas['despues'][$i];
                        if ($cosas[0] == idiomaDefecto) {
                            array_shift($cosas);
                        }
                        $alternates[] = [
                            'idiomaIso2' => $idiomas['despues'][$i],
                            'hrefLang' => $htmlLangs[$idiomas['despues'][$i]],
                            'alternate' => $httpHost . implode('/', $cosas)
                        ];
                    }
                }
                break;
            }
        }
        $alts = [];
        foreach ($alternates as $i => $alt) {
            $alts['linkAlternate' . ucfirst($alt['idiomaIso2'])] = $alt['alternate'];
        }
        $this->plnPonerBloque($alternates, 'Alternates');
        $this->plnPonerArray($alts + [
            'canonical' => $httpHost . $request,
            'xdefault' => $httpHost,
            'comprarAhoraCTA' => 'https://reservas.tangoporteno.com.ar/?preferido=' . $idiomaIso2ok,
            'htmlLang' => $htmlLangs[$idiomaIso2ok] ?? 'es-AR',
            'idiomaActual' => ucfirst($idiomaIso2ok),
        ]);
    }

    function gastroSlider()
    {
        // homeGSlide1
        // ImagenesGastronomiaSlider
        $obj = new nsslider($this->principal);
        $reg = $obj->getFrontGastro();
        $this->plnPonerBloque($reg, 'ImagenesGastronomiaSlider');
    }


    function popup()
    {
        $ok = @include_once(BITDIX_DIR . '../archivos/popups.php');
        if ($ok === false) {
            return;
        }
        $alternativas = [
            'es' => 'esp',
            'pt' => 'por',
            'en' => 'ing',
            'zh' => 'chi'
        ];
        $imagen = $popups['img_' . IDIOMA] ?? ($popups['img_' . $alternativas[IDIOMA]] ?? '');
        if ($imagen == '') {
            return;
        }
        $date = date('Y-m-d');
        if ($date >= $popups['desde'] && $date <= $popups['hasta']) {
            $registro = [
                'imagenPopup' => $imagen,
            ];
            $botones = [];
            for ($i = 1; $i <= 2; $i++) {
                if ($popups['link' . $i . '_visible'] == 1) {
                    $texto = "{txt{$popups['link' .$i . '_texto']}}";
                    $link = $popups['link' . $i . '_url'];
                    if (substr($link, 0, 4) != 'http') {
                        $link = RaizPanel . trim($link, '/');
                    }
                    $botones[] = [
                        'link_url' => $link,
                        'link_texto' => $texto,
                    ];
                }
            }
            $registro['ponerBloques'] = [
                'bloqueConBotonesPopup' => [count($botones) > 0, 'ConBotonesPopup'],
                'bloqueBotonesPopup' => [$botones, 'BotonesPopup']
            ];
            $this->plnPonerBloque([$registro], 'Popup');
        }
    }
}
