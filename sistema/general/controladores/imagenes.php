<?php
require_once BITDIX_DIR . 'general/controladores/objetos.php';

function hexColorAllocate($im, $hex)
{
    $hex = ltrim($hex, '#');
    $a = hexdec(substr($hex, 0, 2));
    $b = hexdec(substr($hex, 2, 2));
    $c = hexdec(substr($hex, 4, 2));
    return imagecolorallocate($im, $a, $b, $c);
}

function autoRotateImage($image)
{
    $orientation = $image->getImageOrientation();

    switch ($orientation) {
        case imagick::ORIENTATION_BOTTOMRIGHT:
            $image->rotateimage("#000", 180); // rotate 180 degrees
            break;

        case imagick::ORIENTATION_RIGHTTOP:
            $image->rotateimage("#000", 90); // rotate 90 degrees CW
            break;

        case imagick::ORIENTATION_LEFTBOTTOM:
            $image->rotateimage("#000", -90); // rotate 90 degrees CCW
            break;
    }

    // Now that it's auto-rotated, make sure the EXIF data is correct in case the EXIF gets saved with the image!
    $image->setImageOrientation(imagick::ORIENTATION_TOPLEFT);
    return $image;
}

class imagenes
{

    use Objetos {
        guardar as objGuardar;
    }

    /** Anchos válidos para imagenes/r/{ancho}/: limita los archivos que se pueden generar. */
    const ANCHOS_RESPONSIVOS = array(480, 640, 800, 960, 1280, 1600, 1920);

    function __construct(Principal $principal)
    {
        $this->inciar($principal, false);
    }

    public function construir($archivo = null, $tamanio = null)
    {
        $return = ! is_null($tamanio);
        $etiqueta = aURL(is_null($tamanio) ? @$_GET['tamanio'] : $tamanio);
        $etiqueta = str_replace('X', 'x', strtoupper($etiqueta));
        $nombre = aURL((is_null($archivo) ? @$_GET['archivo'] : $archivo), '-', false);
        $carpeta = 'archivos/';
        $originales = $carpeta . 'originales/';
        $partesNombre = explode('-', $nombre);
        $origen = $originales . $nombre;
        if (! class_exists('Imagick')) {
            redirigir(Raiz . $origen);
            exit();
            if (defined('ImagickRemoto')) {
                if ($nombre == '')
                    $nombre = 'generico.png';
                $origen = $originales . $nombre;
                $carpetaDesitno = 'mini/' . $etiqueta . '/';
                if (! file_exists($carpetaDesitno))
                    mkdir($carpetaDesitno, 0755, true);
                $nuevo = $carpetaDesitno . $nombre;
                if (file_exists($nuevo)) {
                    redirigir(Raiz . $nuevo);
                }
                $datos = array(
                    'archivo' => base64_encode(file_get_contents($origen)),
                    'nombre' => $nombre,
                    'etiqueta' => $etiqueta
                );
                $contenido = curlPost(ImagickRemoto . 'api/imagenes/replicar', $datos);
                $ok = file_put_contents($nuevo, base64_decode($contenido));
                chmod($nuevo, 0755);
                redirigir(Raiz . $nuevo);
            } else {
                redirigir(Raiz . $origen);
            }
        }
        switch ($partesNombre[0]) {
            case 'v':
                if (file_exists($origen))
                    break;
                $this->qr($origen, $partesNombre, $archivo);
                break;
            case 'youtube':
            case 'siglas':
            case 'rol':
            case 'tabla':
                if (file_exists($origen))
                    break;
                $this->{$partesNombre[0]}($origen, $partesNombre, $archivo);
                break;
            default:
                break;
        }
        if ($nombre == '') {
            $nombre = 'generico.png';
        }
        if (! file_exists($origen)) {
            $nombre = 'generico.png';
            if (! file_exists($originales)) {
                mkdir($originales, 0755, true);
            }
            if (! file_exists($originales . $nombre)) {
                copy('general/configuracion/generico.png', $originales . $nombre);
                chmod($originales . $nombre, 0755);
            }
            if (! file_exists($originales . $nombre)) {
                // $okc = copy("http://sitiodesa2019.undav.edu.ar/archivos/originales/$nombre", $origen);
                // if (! $okc) {
                // $nombre = 'generico.png';
                // copy('general/configuracion/generico.png', $originales . $nombre);
                // chmod($originales . $nombre, 0755);
                // }
            }
            if (defined('ImgDefecto') && ImgDefecto != '' && file_exists($originales . ImgDefecto) && $nombre == 'generico.png') {
                $nombre = ImgDefecto;
            }
        }
        $origen = $originales . $nombre;
        $carpetaDesitno = 'mini/' . $etiqueta . '/';
        if (! file_exists($carpetaDesitno)) {
            mkdir($carpetaDesitno, 0755, true);
        }
        $nuevo = $carpetaDesitno . $nombre;
        if (file_exists($nuevo)) {
            if ($return) {
                return file_get_contents($nuevo);
            }
            redirigir(Raiz . $nuevo);
        }
        $si = new \Imagick($origen);
        $calidad = 85;
        switch ($etiqueta[0]) {
            case 'S':
                $partes = explode('x', $etiqueta);
                $ancho = intval($partes[1]);
                $alto = intval($partes[2]);
                $si->resizeImage($ancho, $alto, imagick::FILTER_LANCZOS, 0.9, true);
                $fondo = new \Imagick();
                $color = $si->getImagePixelColor(1, 1);
                $fondo->newImage($ancho, $alto, $color);
                $fondo->setImageFormat('png');
                $fondo->compositeimage($si, imagick::COMPOSITE_DEFAULT, (($fondo->getimagewidth() - $si->getimagewidth()) / 2), (($fondo->getimageheight() - $si->getimageheight()) / 2));
                $si = $fondo;
                break;
            case 'H':
                $tam = str_replace($etiqueta[0], '', $etiqueta);
                $si->scaleimage($tam, 0);
                break;
            case 'H':
                $tam = str_replace($etiqueta[0], '', $etiqueta);
                $si->scaleimage(0, $tam);
                break;
            default:
                if (strpos($etiqueta, 'x') > 0) {
                    $partes = explode('x', $etiqueta);
                    switch (@$partes[2]) {
                        case 'CO':
                            $calidad = 85;
                            $si->setSamplingFactors(array(
                                '2x2',
                                '1x1',
                                '1x1'
                            ));
                            $si->scaleimage(intval($partes[0]), intval($partes[1]), true);
                            $si->setImageFormat('jpg');
                            $si->setCompression(Imagick::COMPRESSION_JPEG);
                            $si->setInterlaceScheme(Imagick::INTERLACE_PLANE);
                            $si->setcompressionquality($calidad);
                            $si->stripImage();
                            header("Content-Type: image/jpg");
                            echo $si->getimageblob();
                            exit();
                            break;
                        case 'T':
                        case 'R':
                        case 'B':
                            $ancho = intval($partes[0]);
                            $alto = intval($partes[1]);
                            $front = new \Imagick($origen);
                            autoRotateImage($front);
                            $front->resizeImage($ancho, $alto, imagick::FILTER_LANCZOS, 0.9, true);
                            $fondo = new \Imagick($origen);
                            autoRotateImage($fondo);
                            $fw = $fondo->getimagewidth();
                            $fh = $fondo->getimageheight();
                            $fr = $fw / $fh;
                            if ($ancho > $fw || $alto > $fh) {
                                if ($ancho > $fw && $alto > $fh) {
                                    if (($ancho / $fw) > ($alto / $fh)) {
                                        $fondo->scaleimage($ancho, $ancho / $fr, true);
                                    } else {
                                        $fondo->scaleimage($alto * $fr, $alto, true);
                                    }
                                } else if ($ancho > $fw) {
                                    $fondo->scaleimage($ancho, $ancho / $fr, true);
                                } else { // $alto>$fh
                                    $fondo->scaleimage($alto * $fr, $alto, true);
                                }
                            }
                            $fondo->cropimage($ancho, $alto, ($fondo->getimagewidth() - $ancho) / 2, ($fondo->getimageheight() - $alto) / 2);
                            if ($partes[2] == 'R' || $partes[2] == 'B') {
                                $fondo->gaussianBlurImage(14, 13, 7);
                            } else if ($partes[2] == 'T') {
                                $fondo = new Imagick();
                                $fondo->newImage($ancho, $alto, new ImagickPixel('transparent'));
                                $fondo->setImageFormat('png');
                            }
                            if ($partes[2] != 'B') {
                                $fondo->compositeimage($front, imagick::COMPOSITE_DEFAULT, (($fondo->getimagewidth() - $front->getimagewidth()) / 2), (($fondo->getimageheight() - $front->getimageheight()) / 2));
                            }
                            $si = $fondo;
                            break;
                        case 'C':
                            break;
                        case 'B':
                            $ancho = intval($partes[0]);
                            $alto = intval($partes[1]);
                            $si->scaleimage($ancho, $alto, true);
                            break;
                        case 'S':
                            $ancho = intval($partes[0]);
                            $alto = intval($partes[1]);
                            autoRotateImage($si);
                            $fw = $si->getimagewidth();
                            $fh = $si->getimageheight();
                            $fr = $fw / $fh;
                            $nr = $ancho / $alto;
                            $masApaisada = $fr > $nr; // más apaisada que la nueva
                            $esRetrato = $fr < 1;
                            $seraRetrato = $nr < 1;
                            if ($masApaisada) {
                                if ($esRetrato) {
                                    if ($seraRetrato) {
                                    } else {
                                        $si->scaleimage($ancho, $ancho / $fr, true);
                                    }
                                } else {
                                    if ($seraRetrato) {
                                    } else {
                                        $si->scaleimage($alto * $fr, $alto, true);
                                    }
                                }
                            } else {
                                if ($esRetrato) {
                                    if ($seraRetrato) {
                                    } else {
                                        $si->scaleimage($ancho, $ancho / $fr, true);
                                    }
                                } else {
                                    if ($seraRetrato) {
                                    } else {
                                        $si->scaleimage($ancho, $ancho / $fr, true);
                                    }
                                }
                            }
                            $si->cropimage($ancho, $alto, ($si->getimagewidth() - $ancho) / 2, ($si->getimageheight() - $alto) / 2);
                            break;
                        case 'D':
                            if (strtolower($si->getImageFormat()) != 'png') {
                                $nuevo .= '.png';
                                if (file_exists($nuevo))
                                    redirigir(Raiz . $nuevo);
                            }
                            $ancho = intval($partes[0]);
                            $alto = intval($partes[1]);
                            $fondo = new \Imagick();
                            $fondo->newImage($ancho, $alto, new ImagickPixel('transparent'));
                            $fondo->setImageFormat('png');
                            $si->setImageFormat('png');
                            $si->scaleimage($ancho, $alto, true);
                            $fondo->compositeimage($si, imagick::COMPOSITE_DEFAULT, (($fondo->getimagewidth() - $si->getimagewidth()) / 2), (($fondo->getimageheight() - $si->getimageheight()) / 2));
                            $si = $fondo;
                            // if (! DEBUGEAR) {
                            $si->writeimage($nuevo);
                            chmod($nuevo, 0755);
                            // }
                            header("Content-Type: image/png");
                            echo $si->getimageblob();
                            exit();
                            break;
                        default:
                            $si->scaleimage(intval($partes[0]), intval($partes[1]), true);
                            break;
                    }
                }
                break;
        }
        $si->setSamplingFactors(array(
            '2x2',
            '1x1',
            '1x1'
        ));
        $si->setInterlaceScheme(Imagick::INTERLACE_PLANE);
        $si->setcompressionquality($calidad);
        $si->stripImage();
        switch ($si->getimagemimetype()) {
            case 'image/jpeg':
            case 'image/jpg':
                $si->setImageFormat('jpg');
                $si->setCompression(Imagick::COMPRESSION_JPEG);
                break;
        }
        // if (! DEBUGEAR) {
        $si->writeimage($nuevo);
        chmod($nuevo, 0755);
        // }
        header("Content-Type: " . $si->getimagemimetype());
        echo $si->getimageblob();
        exit();
    }

    function comprimir()
    {
        return;
        set_time_limit(3600);
        $carpeta = 'archivos/';
        $originales = $carpeta . 'originales/';
        $img = $this->dbSelectQuery($this->sqlSelect('visitas_imgs'));
        foreach ($img as $i) {
            $nuevo = $originales . $i['imagen'];
            try {
                $this->comprimirEsta($nuevo);
            } catch (Exception $e) {
            }
        }
        $img = $this->dbSelectQuery($this->sqlSelect('visitas'));
        foreach ($img as $i) {
            $nuevo = $originales . $i['foto'];
            $this->comprimirEsta($nuevo);
        }
    }

    function comprimirEsta($nuevo = '')
    {
        if (! file_exists($nuevo) || is_dir($nuevo)) {
            return;
        }
        $si = new \Imagick($nuevo);
        $si->setSamplingFactors(array(
            '2x2',
            '1x1',
            '1x1'
        ));
        $si->setInterlaceScheme(Imagick::INTERLACE_PLANE);
        $si->setcompressionquality(85);
        $si->stripImage();
        $si->setImageFormat('jpg');
        $si->setCompression(Imagick::COMPRESSION_JPEG);
        $si->writeimage($nuevo);
        chmod($nuevo, 0755);
    }

    function cropear()
    {
        $carpeta = 'archivos/';
        $originales = $carpeta . 'originales/';
        $si = new \Imagick($originales . $_POST['imagen']);
        $x = intval($_POST['detalle']['x']);
        $y = intval($_POST['detalle']['y']);
        $w = intval($_POST['detalle']['width']);
        $h = intval($_POST['detalle']['height']);
        $alto = intval($_POST['alto']);
        $si->adaptiveresizeimage(0, $alto);
        $si->cropimage($w, $h, $x, $y);
        do {
            $nombre = md5(date('YmdHis') . rand(0, 999)) . '.png';
            $nuevo = $originales . $nombre;
        } while (file_exists($nuevo));
        $si->writeimage($nuevo);
        chmod($nuevo, 0755);
        return array(
            'error' => 0,
            'imagen' => $nombre
        );
    }

    function camara()
    {
        $carpeta = 'archivos/';
        $originales = $carpeta . 'originales/';
        do {
            $nombre = random(8);
            $nombrejpg = 'cc_' . $nombre . '.jpg';
            $nuevo = $originales . $nombrejpg;
        } while (file_exists($nuevo));
        $data = base64_decode(explode(",", $_POST['contenido'])[1]);
        $si = new \Imagick();
        $si->readimageblob($data);
        $si->setSamplingFactors(array(
            '2x2',
            '1x1',
            '1x1'
        ));
        $si->setInterlaceScheme(Imagick::INTERLACE_PLANE);
        $si->setcompressionquality(85);
        $si->stripImage();
        $si->setImageFormat('jpg');
        $si->setCompression(Imagick::COMPRESSION_JPEG);
        $si->writeimage($nuevo);
        chmod($nuevo, 0755);
        return array(
            'error' => 0,
            'imagen' => $nombrejpg
            // 'base64' => $_POST['contenido']
        );
    }

    function siglas($origen, $partesNombre, $archivo)
    {
        $pNombres = $partesNombre;
        $ultimo = array_pop($pNombres);
        $pNom = explode('.', $ultimo);
        $ultimo = strtoupper(aURL($pNom[0]));

        /* Establecer el tipo de letra para el objeto */
        $fuente = 'plugins/bitdix/DejaVuSans.ttf';

        /* Crear algunos objetos */
        $imagen = new Imagick();
        $dibujo = new ImagickDraw();
        $color = '#' . aURL($partesNombre[1]);
        $pixel = new ImagickPixel($color);

        /* Nueva imagen */
        $tAncho = 400;
        $imagen->newImage($tAncho, $tAncho, $pixel);

        /* Texto negro */
        $dibujo->setfillcolor('white');

        /* Propiedades de la fuente */
        $dibujo->setFont($fuente);
        switch (strlen($ultimo)) {
            case 3:
                $txAlto = $tAncho * 0.35;
                break;
            case 2:
                $txAlto = $tAncho * 0.55;
                break;
            default:
                $txAlto = $tAncho * 0.7;
                break;
        }
        $dibujo->setFontSize($txAlto);
        // $dibujo->setFontSize(36);

        /* Crear texto */
        $dibujo->setTextAlignment(\Imagick::ALIGN_CENTER);
        $dibujo->annotation($tAncho / 2, ($tAncho - (($tAncho - $txAlto) / 2)) * 0.90, $ultimo);

        /* Dar a la imagen un formato */
        $imagen->setImageFormat('png');
        $imagen->drawImage($dibujo);

        // header("Content-Type: image/png");
        // echo $imagen->getimageblob();
        // exit();
        $imagen->writeimage($origen);
        chmod($origen, 0755);
    }

    function youtube($origen, $partesNombre, $archivo)
    {
        if (! file_exists($origen)) {
            array_shift($partesNombre);
            $video = str_replace('.jpg', '', implode('-', $partesNombre));
            $okc = copy("https://img.youtube.com/vi/$video/maxresdefault.jpg", $origen);
            if (! $okc)
                $okc = copy("https://img.youtube.com/vi/$video/hqdefault.jpg", $origen);
        }
    }

    function qr($origen, $partesNombre, $archivo)
    {
        require_once BITDIX_PLUGINS_DIR . 'php/phpqrcode/phpqrcode.php';
        if (! file_exists($origen)) {
            array_shift($partesNombre);
            $idp = str_replace('.png', '', implode('-', $partesNombre));
            $png = 'v-' . INSTANCIA . '-' . $idp . '.png';
            $archivo22 = 'archivos/originales/' . $png;
            QRcode::png($idp . random(70), $archivo22, 'Q', 10, 1);
            chmod($archivo, 0755);
        }
    }

    function estandarizar()
    {
        set_time_limit(3600);
        $originales = 'archivos/originales/';
        $nuevos = 'archivos/nuevos/';
        if (! file_exists($nuevos)) {
            mkdir($nuevos, 0777);
        }
        $reg = scandir($originales);
        $fw = 480;
        $fh = 480;
        $id = $this->getId();
        foreach ($reg as $r) {
            if (! is_dir($originales . $r)) {
                if ($id != '' && $id != $r) {
                    continue;
                } elseif ($id == '' && file_exists($nuevos . $r)) {
                    continue;
                }
                $er = mime_content_type($originales . $r);
                if (strpos($er, 'image') === false) {
                    copy($originales . $r, $nuevos . $r);
                    chmod($nuevos . $r, 0755);
                    continue;
                }
                $si = new \Imagick($originales . $r);
                $si = autoRotateImage($si);
                $si->setSamplingFactors(array(
                    '2x2',
                    '1x1',
                    '1x1'
                ));
                $si->setInterlaceScheme(Imagick::INTERLACE_PLANE);
                $si->setcompressionquality(85);
                $ancho = $si->getimagewidth();
                $alto = $si->getimageheight();
                $fr = $fw / $fh;
                if ($ancho > $fw || $alto > $fh) {
                    if ($ancho > $fw && $alto > $fh) {
                        if (($ancho / $fw) > ($alto / $fh)) {
                            $si->scaleimage($fw, $fw / $fr, true);
                        } else {
                            $si->scaleimage($fh * $fr, $fh, true);
                        }
                    } else if ($ancho > $fw) {
                        $si->scaleimage($fw, $fw / $fr, true);
                    } else { // $alto>$fh
                        $si->scaleimage($fh * $fr, $fh, true);
                    }
                }
                switch ($si->getimagemimetype()) {
                    case 'image/jpeg':
                    case 'image/jpg':
                        $si->stripImage();
                        $si->setImageFormat('jpg');
                        $si->setCompression(Imagick::COMPRESSION_JPEG);
                        break;
                }
                $si->writeimage($nuevos . $r);
                chmod($nuevos . $r, 0755);
                $si->clear();
                $si->destroy();
            }
        }
    }

    function generar()
    {
        $tipo = $_GET['tipo'] ?? null;
        $w = isset($_GET['w']) ? intval($_GET['w']) : null;
        $h = isset($_GET['h']) ? intval($_GET['h']) : null;
        [$arw, $arh] = explode(':', $_GET['ar'] ?? '1:1');
        $ar = isset($_GET['ar']) ? (intval($arw) / intval($arh)) : null;

        $dirDestino = BITDIX_DIR . '../imagenes/';
        $nombreOriginal = $_GET['subver'];
        $calidad = 90;
        switch ($_GET['subver'] ?? '') {
            case 'posteos':
                $dirDestino .= 'posteos/';
                $nombreOriginal =  $_GET['resto'][0] ?? '';
                break;
            case 'r':
                // imagenes/r/{ancho}/{original}.webp: el ancho va en la ruta para que cada
                // tamaño quede cacheado en su propio archivo y Apache lo sirva estático.
                $w = intval($_GET['resto'][0] ?? 0);
                $nombreOriginal = $_GET['resto'][1] ?? '';
                if (!in_array($w, self::ANCHOS_RESPONSIVOS, true) || !is_file(BITDIX_DIR . '../archivos/originales/' . basename(str_replace('.webp', '', $nombreOriginal)))) {
                    header('HTTP/1.0 404 Not Found');
                    exit();
                }
                $dirDestino .= "r/$w/";
                $tipo = 'responsivo';
                $calidad = 86;
                break;
            default:
                break;
        }
        // Crear carpeta si no existe
        if (!is_dir($dirDestino)) {
            mkdir($dirDestino, 0755, true);
        }
        $filename = BITDIX_DIR . '../archivos/originales/' . str_replace('.webp', '', $nombreOriginal);
        $info = getimagesize($filename);

        switch ($info['mime']) {
            case 'image/jpeg':
                $source = imagecreatefromjpeg($filename);
                break;
            case 'image/png':
                $source = imagecreatefrompng($filename);
                break;
            case 'image/webp':
                $source = imagecreatefromwebp($filename);
                break;
            default:
                die('Formato no soportado');
        }

        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);
        $srcAr = $srcWidth / $srcHeight;

        $fullAnchoDesktop = 1440;
        $fullAnchoMobile = 420;
        switch ($tipo) {
            case 'heroD':
                $img = $this->generarWAR($fullAnchoDesktop, 720 / 263, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'heroM':
                $img = $this->generarWAR($fullAnchoMobile, 13 / 18, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'slideRecuadroD':
                $img = $this->generarWAR(624, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'slideRecuadroM':
                $img = $this->generarWAR(254, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'slideRecuadroDT':
                $img = $this->generarWAR(425, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'slideRecuadroMT':
                $img = $this->generarWAR(696, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'anchoD':
                $img = $this->generarWAR($fullAnchoDesktop, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'anchoM':
                $img = $this->generarWAR($fullAnchoMobile, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'ctaM':
                $img = $this->generarWAR(364, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'ctaD':
                $img = $this->generarWAR(416, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'icono30':
                $img = $this->generarWAR(30, 1, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'miniPost':
                $img = $this->generarWAR(624, 16 / 9, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'post':
                $img = $this->generarWAR(848, 16 / 9, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'eventoM':
                $img = $this->generarWAR($fullAnchoMobile, 750 / 350, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'eventoD':
                $img = $this->generarWAR($fullAnchoDesktop, 1920 / 690, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'eventoMC':
                $img = $this->generarWAR(352, 1400 / 840, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'eventoDC':
                $img = $this->generarWAR(1260, 1400 / 840, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'gastronomiaMC':
                $img = $this->generarWAR(352, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'gastronomiaDC':
                $img = $this->generarWAR(1260, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'tarifasM':
                $img = $this->generarWAR(454, 454 / 118, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'tarifasD':
                $img = $this->generarWAR(1136, 568 / 147, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'popup':
                $img = $this->generarWAR(498, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'webp':
                $img = $this->generarWAR($srcWidth, $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                break;
            case 'responsivo':
                // Mantiene la proporción original y nunca agranda.
                $img = $this->generarWAR(min($w, $srcWidth), $srcAr, $srcAr, $srcWidth, $srcHeight, $source);
                // Al achicar una foto el remuestreo la ablanda: enfoque suave para
                // recuperar nitidez. Solo fotos (JPEG), para no tocar bordes con transparencia.
                if ($info['mime'] === 'image/jpeg' && $w < $srcWidth * 0.9) {
                    imageconvolution($img, array(array(-1, -1, -1), array(-1, 20, -1), array(-1, -1, -1)), 12, 0);
                }
                break;
            default:
                if (! is_null($w) && ! is_null($ar) && $w > 0 && $ar > 0) {
                    $img = $this->generarWAR($w, $ar, $srcAr, $srcWidth, $srcHeight, $source);
                } else if (! is_null($h) && ! is_null($ar) && $h > 0 && $ar > 0) {
                    $img = $this->generarHAR($h, $ar, $srcAr, $srcWidth, $srcHeight, $source);
                } else {
                    redirigir(Raiz . 'archivos/originales/' . str_replace('.webp', '', $nombreOriginal));
                }
                break;
        }

        // Ruta de salida
        $destino = $dirDestino . pathinfo($nombreOriginal, PATHINFO_FILENAME) . '.webp';

        // Guardar en disco
        imagewebp($img, $destino, $calidad);
        chmod($dirDestino, 0755);

        // Devolver también al navegador. Los headers de caché van antes de la imagen:
        // enviados después no tienen efecto.
        header('Content-Type: image/webp');
        header("Cache-Control: public, max-age=3600"); // 1 hora
        header("Expires: " . gmdate("D, d M Y H:i:s", time() + 3600) . " GMT");
        header_remove('Pragma');
        imagewebp($img, null, $calidad);

        imagedestroy($img);
        imagedestroy($source);
        exit();
    }

    function generarWAR($w, $ar, $srcAr = null, $srcWidth = null, $srcHeight = null, $source = null)
    {
        $h = round($w / $ar);
        $img = imagecreatetruecolor($w, $h);

        // Preserve transparency for PNG images
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 255, 255, 255, 127);
        imagefilledrectangle($img, 0, 0, $w, $h, $transparent);

        if ($srcAr > $ar) {
            $newHeight = $h;
            $newWidth = round($srcWidth * ($h / $srcHeight));
            $x = round(($newWidth - $w) / 2);
            $y = 0;
        } else {
            $newWidth = $w;
            $newHeight = round($srcHeight * ($w / $srcWidth));
            $x = 0;
            $y = round(($newHeight - $h) / 2);
        }

        imagecopyresampled($img, $source, -$x, -$y, 0, 0, $newWidth, $newHeight, $srcWidth, $srcHeight);

        return $img;
    }

    function generarHAR($h, $ar, $srcAr = null, $srcWidth = null, $srcHeight = null, $source = null, $dirDestino = null)
    {
        $w = round($h * $ar);
        $img = imagecreatetruecolor($w, $h);

        if ($srcAr > $ar) {
            $newHeight = $h;
            $newWidth = round($srcWidth * ($h / $srcHeight));
            $x = round(($newWidth - $w) / 2);
            $y = 0;
        } else {
            $newWidth = $w;
            $newHeight = round($srcHeight * ($w / $srcWidth));
            $x = 0;
            $y = round(($newHeight - $h) / 2);
        }

        imagecopyresampled($img, $source, -$x, -$y, 0, 0, $newWidth, $newHeight, $srcWidth, $srcHeight);

        return $img;
    }
}
