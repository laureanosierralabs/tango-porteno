<?php

/**
 * Front del rediseño 2026 (vista tango26).
 *
 * Las páginas ya migradas se resuelven acá. Las que todavía no se rediseñaron
 * devuelven false y usrUsuarios las sigue mostrando con la vista tango24, así
 * staging puede navegarse completo mientras se avanza página por página.
 *
 * Textos: tabla traducciones del CMS ({txtclave}).
 * Imágenes: tabla imagenes_variables del CMS ({imgDclave} / {imgMclave}),
 * servidas en varios anchos por imagenes::generar() (ruta imagenes/r/{ancho}/).
 */
trait Front26
{

    /** Anchos permitidos para imagenes/r/{ancho}/ (ver imagenes::ANCHOS_RESPONSIVOS). */
    private $anchos26 = array(480, 640, 800, 960, 1280, 1600, 1920);

    function mostrar26($plantilla = '', $subPlantilla = '')
    {
        switch ($plantilla) {
            case '':
                $this->plnIncluir('paginas/home', 'interna');
                $this->inicio26();
                $menuActivo = 'Inicio';
                break;
            default:
                return false;
        }
        $this->comunes26($menuActivo);
        return true;
    }

    /**
     * Datos compartidos por todas las páginas del rediseño: header, footer,
     * idiomas, enlaces y medición.
     */
    private function comunes26($menuActivo = '')
    {
        $this->ponerCanonicals();
        $produccion = AMBIENTE === 'Produccion' && INSTANCIA === 'arriba';
        // Staging y local no se indexan; la medición solo corre en producción.
        $this->plnPonerBloque($produccion, 'Medicion,Medicion2,Medicion3');
        // Tanguito (Cliengo) siempre activo: lo pidió el cliente y es el canal de dudas.
        $this->plnPonerBloque(true, 'Tanguito');

        $textos = traerIdioma();
        $isos = array('es' => 'Es', 'esp' => 'Es', 'pt' => 'Pt', 'por' => 'Pt', 'en' => 'En', 'ing' => 'En', 'zh' => 'Zh', 'chi' => 'Zh');
        $this->plnPonerArray(array(
            'metaRobots' => $produccion ? 'index, follow, max-image-preview:large' : 'noindex, nofollow',
            'activo26' . $menuActivo => 'aria-current="page"',
            'idiomaActivo26' . ($isos[IDIOMA] ?? 'Es') => 'aria-current="true"',
            'telefono26' => preg_replace('/[^\d+]/', '', strip_tags($textos['txtpieTelefono'] ?? '')),
            'version26' => $this->version26(),
        ) + $this->enlaces26());
    }

    /**
     * URLs internas en un solo lugar. Las páginas nuevas (Tu visita, Términos)
     * usan el slug propuesto: la estructura definitiva de URLs se valida con
     * Laureano antes de publicar (mapa de 301).
     */
    private function enlaces26()
    {
        $base = RaizPanel;
        return array(
            'urlInicio' => $base,
            'urlShow' => $base . 'nuestro-show',
            'urlGastronomia' => $base . 'gastronomia',
            'urlPrecios' => $base . 'tarifas',
            'urlTuVisita' => $base . 'tu-visita',
            'urlDudas' => $base . 'tu-visita#preguntas-frecuentes',
            'urlEmpresas' => $base . 'eventos',
            'urlBlog' => $base . 'blog',
            'urlContacto' => $base . 'contacto',
            'urlTerminos' => $base . 'terminos-y-condiciones',
        );
    }

    private function inicio26()
    {
        // Imágenes del CMS. D = desktop, M = mobile (si no hay mobile, el CMS repite la desktop).
        $hero = $this->imagen26('inicioHero', array(960, 1280, 1600, 1920), array(480, 800));
        $this->plnPonerArray(array_merge(
            $hero,
            $this->imagen26('inicioCenaShow', array(480, 800, 1280)),
            $this->imagen26('inicioSoloShow', array(480, 800, 1280)),
            $this->imagen26('inicioClase', array(480, 800, 1280)),
            $this->imagen26('inicioCocina', array(800, 1280, 1600)),
            $this->imagen26('inicioCierre', array(960, 1600, 1920), array(800, 1280))
        ));
        $this->historia26();

        // La imagen fija del hero es el LCP: se precarga la versión que corresponde
        // a cada pantalla antes de que el navegador llegue al <picture>.
        $this->plnPonerArray(array(
            'tituloPagina26' => '{txtinicioMetaTituloNNL}',
            'descripcionPagina26' => '{txtinicioMetaDescripcionNNL}',
            'imagenSocial26' => $hero['srcDinicioHero'],
            'cabeceraSolida26' => '',
            'precargas26' => '<link rel="preload" as="image" media="(max-width: 767px)" imagesrcset="' . $hero['srcsetMinicioHero'] . '" imagesizes="100vw" fetchpriority="high">'
                . PHP_EOL . '    <link rel="preload" as="image" media="(min-width: 768px)" imagesrcset="' . $hero['srcsetDinicioHero'] . '" imagesizes="100vw" fetchpriority="high">',
        ));

        // Reseñas y reconocimiento: mientras el texto tenga algo entre [corchetes] es
        // un hueco del copy. Se ve marcado en local/staging y no sale en producción.
        $textos = traerIdioma();
        $mostrarPendientes = INSTANCIA !== 'arriba';
        $resenas = array();
        for ($i = 1; $i <= 3; $i++) {
            $texto = $textos["txtinicioResena{$i}Texto"] ?? '';
            $pendiente = $this->esPendiente26($texto);
            if ($texto === '' || ($pendiente && !$mostrarPendientes)) {
                continue;
            }
            $resenas[] = array(
                'numero' => strval($i),
                'pendiente26' => $pendiente ? 'es-pendiente' : '',
            );
        }
        $this->plnPonerBloque(count($resenas) > 0, 'Resenas');
        $this->plnPonerBloque($resenas, 'Resena');

        $reconocimiento = $textos['txtinicioReconocimiento'] ?? '';
        $reconocimientoPendiente = $this->esPendiente26($reconocimiento);
        $this->plnPonerBloque($reconocimiento !== '' && (!$reconocimientoPendiente || $mostrarPendientes), 'Reconocimiento');
        $this->plnPoner($reconocimientoPendiente ? 'es-pendiente' : '', 'reconocimientoPendiente26');

        // Video del hero: hoy el CMS no acepta subir video (subir.php solo permite
        // imágenes y PDF), así que la ruta del archivo vive en un texto editable.
        $this->plnPonerArray(array(
            'videoHeroD' => $this->rutaMedio26($textos['txtinicioHeroVideoDesktopNNL'] ?? ''),
            'videoHeroM' => $this->rutaMedio26($textos['txtinicioHeroVideoMobileNNL'] ?? ''),
        ));
    }

    /**
     * Carrusel de fondo de "Un recorrido por la historia del tango": un cuadro del
     * show por foto, en el orden de las claves inicioHistoria1..6 del CMS. Se usan
     * las que tengan imagen cargada; con una sola queda como foto fija.
     * Solo la primera trae srcset: el resto lo carga el JS justo antes de mostrarla.
     */
    private function historia26()
    {
        $fotos = array();
        for ($i = 1; $i <= 6; $i++) {
            $img = $this->imagen26("inicioHistoria$i", array(960, 1280, 1920), array(800, 1280, 1920));
            if ($img["srcDinicioHistoria$i"] === '') {
                continue;
            }
            $primera = count($fotos) === 0;
            $fotos[] = array(
                'indice' => strval(count($fotos)),
                'numero' => strval(count($fotos) + 1),
                'claseFoto26' => $primera ? 'es-activa' : '',
                'ariaFoto26' => $primera ? '' : 'aria-hidden="true"',
                'atributoSrc26' => $primera ? 'src' : 'data-src',
                'atributoSrcset26' => $primera ? 'srcset' : 'data-srcset',
                'srcD26' => $img["srcDinicioHistoria$i"],
                'srcsetD26' => $img["srcsetDinicioHistoria$i"],
                'srcsetM26' => $img["srcsetMinicioHistoria$i"],
                'clave26' => strval($i),
            );
        }
        $this->plnPonerBloque($fotos, 'HistoriaFoto');
    }

    /**
     * Arma src/srcset de una imagen variable del CMS para sus versiones desktop y mobile.
     * Devuelve placeholders {srcDclave}, {srcsetDclave}, {srcMclave}, {srcsetMclave}.
     */
    private function imagen26($clave, $anchosD, $anchosM = null)
    {
        static $imagenes = null;
        if (is_null($imagenes)) {
            $imagenes = array();
            if (file_exists('archivos/imagenes.php')) {
                include 'archivos/imagenes.php';
            }
        }
        $ret = array();
        foreach (array('D' => $anchosD, 'M' => $anchosM ?? $anchosD) as $version => $anchos) {
            $original = basename(strval($imagenes['img' . $version . $clave] ?? ''));
            $srcset = array();
            foreach ($anchos as $ancho) {
                if (in_array($ancho, $this->anchos26)) {
                    $srcset[] = Raiz . "imagenes/r/$ancho/$original.webp {$ancho}w";
                }
            }
            $medio = $anchos[intval(floor((count($anchos) - 1) / 2))];
            $ret['src' . $version . $clave] = $original === '' ? '' : Raiz . "imagenes/r/$medio/$original.webp";
            $ret['srcset' . $version . $clave] = $original === '' ? '' : implode(', ', $srcset);
        }
        return $ret;
    }

    private function rutaMedio26($ruta)
    {
        $ruta = trim(strip_tags($ruta));
        if ($ruta === '') {
            return '';
        }
        return preg_match('#^https?://#', $ruta) ? $ruta : Raiz . ltrim($ruta, '/');
    }

    private function esPendiente26($texto)
    {
        return strpos(strip_tags($texto), '[') !== false;
    }

    /** Versión de CSS/JS para romper caché: fecha de modificación de los archivos. */
    private function version26()
    {
        $css = @filemtime('assets/tango26/css/tango26.css');
        $js = @filemtime('assets/tango26/js/tango26.js');
        return strval(max(intval($css), intval($js)));
    }
}
