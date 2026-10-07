<?php

define('CABECERA_ANIOMES', dechex(intval(date('Y') - 2020)) . dechex(date('m')) . '.');

define('BITDIX_BINARIOS', array(
    0 => 'No',
    1 => 'Sí'
));
define('BITDIX_GENEROS', array(
    0 => 'Femenino',
    1 => 'Masculino'
));
define('BITDIX_TARGETS', array(
    0 => '_none',
    1 => '_self',
    2 => '_blank'
));
define('BITDIX_TARGETS_DESCRIPTOS', array(
    0 => 'Sin link',
    1 => 'Con link a la misma pestaña',
    2 => 'Con link a una nueva pestaña'
));
define('CLAVE', 'Maradona');
$bearer = getBearerToken();
if (!is_null($bearer)) {
    unset($_COOKIE['PHPSESSID']);
    $partes = explode('-', $bearer);
    if (count($partes) == 5) {
        $hash = array_shift($partes);
        $implode = implode('-', $partes);
        if (encriptadoValido($implode, $hash)) {
            $sessionOriginal = array_shift($partes);
            define('BITDIX_SET_SESSION', $partes[0]);
            session_id(implode('-', $partes));
        }
    }
}
session_start();
// die(date('Y.m.d H:i:s'));
define('MESES_ESP', array(
    '',
    "Enero",
    "Febrero",
    "Marzo",
    "Abril",
    "Mayo",
    "Junio",
    "Julio",
    "Agosto",
    "Septiembre",
    "Octubre",
    "Noviembre",
    "Diciembre"
));
define('DIAS_ESP', array(
    'Domingo',
    'Lunes',
    'Martes',
    'Miércoles',
    'Jueves',
    'Viernes',
    'Sábado'
));

function getUTCOffset($timezone)
{
    $current = timezone_open($timezone);
    $utcTime = new \DateTime('now', new \DateTimeZone('UTC'));
    $offsetInSecs = timezone_offset_get($current, $utcTime);
    $hoursAndSec = gmdate('H:i', abs($offsetInSecs));
    return stripos($offsetInSecs, '-') === false ? "+{$hoursAndSec}" : "-{$hoursAndSec}";
}

function cambiarZona($momento)
{
    $ingreso = new DateTime($momento, new DateTimeZone(ZONA_DEFAULT));
    $ingreso->setTimezone(new DateTimeZone(ZONA));
    return $ingreso->format('Y-m-d H:i:s');
}

function formatearRut($r)
{
    $letras = str_split($r);
    $final = array_pop($letras);
    $letras = array_reverse($letras);
    $partes = array_chunk($letras, 3);
    $partes = array_reverse($partes);
    foreach ($partes as &$p)
        $p = implode('', array_reverse($p));
    $numeros = implode('.', $partes);
    return $numeros . '-' . $final;
}

function getToast($heading = null, $text = null, $icon = null, $hideAfter = null, $position = null, $loader = null)
{
    $ret = array(
        'heading' => 'Atención',
        'text' => 'Modificado correctamente',
        'icon' => 'success',
        'loader' => true,
        'hideAfter' => 3000,
        'position' => 'top-center'
    );
    foreach ($ret as $k => $r) {
        $var = @$$k;
        if (!is_null($var))
            $ret[$k] = $var;
    }
    return $ret;
}

function getAuthorizationHeader()
{
    $headers = null;
    if (isset($_SERVER['Authorization'])) {
        $headers = trim($_SERVER["Authorization"]);
    } else if (isset($_SERVER['HTTP_AUTHORIZATION'])) { // Nginx or fast CGI
        $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        // Server-side fix for bug in old Android versions (a nice side-effect of this fix means we don't care about capitalization for Authorization)
        $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
        // print_r($requestHeaders);
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        }
    }
    return $headers;
}

/**
 * get access token from header
 */
function getBearerToken($palabra = 'Bearer')
{
    $headers = getAuthorizationHeader();
    // HEADER: Get the access token from the header
    if (!empty($headers)) {
        if (preg_match('/' . $palabra . '\s(\S+)/', $headers, $matches)) {
            return $matches[1];
        }
    }
    return null;
}

function isIphone($user_agent = NULL)
{
    if (!isset($user_agent)) {
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    }
    return (strpos($user_agent, 'iPhone') !== FALSE);
}

function get_browser_name($user_agent)
{
    if (strpos($user_agent, 'Opera') || strpos($user_agent, 'OPR/'))
        return 'Opera';
    elseif (strpos($user_agent, 'Edge'))
        return 'Edge';
    elseif (strpos($user_agent, 'Chrome'))
        return 'Chrome';
    elseif (strpos($user_agent, 'Safari'))
        return 'Safari';
    elseif (strpos($user_agent, 'Firefox'))
        return 'Firefox';
    elseif (strpos($user_agent, 'MSIE') || strpos($user_agent, 'Trident/7'))
        return 'Internet Explorer';

    return 'Other';
}

class FacebookDebugger
{

    /*
     * https://developers.facebook.com/docs/opengraph/using-objects
     *
     * Updating Objects
     *
     * When an action is published, or a Like button pointing to the object clicked,
     * Facebook will 'scrape' the HTML page of the object and read the meta tags.
     * The object scrape also occurs when:
     *
     * - Every 7 days after the first scrape
     *
     * - The object URL is input in the Object Debugger
     * http://developers.facebook.com/tools/debug
     *
     * - When an app triggers a scrape using an API endpoint
     * This Graph API endpoint is simply a call to:
     *
     * POST /?id={object-instance-id or object-url}&scrape=true
     */
    public function reload($url)
    {
        $graph = 'https://graph.facebook.com/';
        $post = 'id=' . urlencode($url) . '&scrape=true&access_token=493688124473738|fKktVFZo8loO7LdrJ4FXtKQAFLY';
        return $this->send_post($graph, $post);
    }

    private function send_post($url, $post)
    {
        $r = curl_init();
        curl_setopt($r, CURLOPT_URL, $url);
        curl_setopt($r, CURLOPT_POST, 1);
        curl_setopt($r, CURLOPT_POSTFIELDS, $post);
        curl_setopt($r, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($r, CURLOPT_CONNECTTIMEOUT, 5);
        $data = curl_exec($r);
        curl_close($r);
        return $data;
    }
}

function curlPost($url = '', $datos = array())
{
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_ENCODING => "",
        CURLOPT_POSTFIELDS => ($datos),
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1
    ));
    $resp = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);
    if ($err) {
        tirarError(51, $err);
    } else {
        return $resp;
    }
}

function curlTeletica($paso, $url, $datos, $token = null)
{
    $curl = curl_init();
    $postman = '80595918-f168-4c4b-8acb-7ed6018a772f';
    switch ($paso) {
        case 0:
            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $datos,
                CURLOPT_HTTPHEADER => array(
                    "Cache-Control: no-cache",
                    "Content-Type: application/json",
                    "Postman-Token: " . $postman
                )
            ));
            break;
        case 1:
            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $datos,
                CURLOPT_HTTPHEADER => array(
                    "Authorization: Bearer $token",
                    "Cache-Control: no-cache",
                    "Content-Type: application/json",
                    "Postman-Token: $postman"
                )
            ));
            break;
    }
    $response = curl_exec($curl);
    $err = curl_error($curl);

    curl_close($curl);

    if ($err) {
        tirarError(55, 'Error de cURL: ' . $err);
    } else {
        return json_decode($response, true);
    }
}

function getHorarioPorMinutos($m)
{
    $horas = floor($m / 60);
    $minut = $m % 60;
    return str_pad($horas, 2, '0', STR_PAD_LEFT) . ':' . str_pad($minut, 2, '0', STR_PAD_LEFT);
}

function get_string_between($string, $start, $end)
{
    $string = ' ' . $string;
    $ini = strpos($string, $start);
    if ($ini == 0)
        return '';
    $ini += strlen($start);
    $len = strpos($string, $end, $ini) - $ini;
    return substr($string, $ini, $len);
}

function isJson($string)
{
    json_decode($string);
    return (json_last_error() == JSON_ERROR_NONE);
}

function aURL($string, $cambio = '-', $toMin = true)
{
    $dict = array(
        "I'm" => "I am",
        "thier" => "their"
    );
    $preg = (preg_replace(
        array(
            '#[\\s-]+#',
            '#[^A-Za-z0-9\. -]+#'
        ),
        array(
            $cambio,
            $cambio
        ),
        // the full cleanString() can be download from http://www.unexpectedit.com/php/php-clean-string-of-utf8-chars-convert-to-similar-ascii-char
        cleanString($string)
    ));
    if ($toMin) {
        return strtolower($preg);
    } else {
        return $preg;
    }
}

function aURL2($string, $cambio = '-')
{
    $dict = array(
        "I'm" => "I am",
        "thier" => "their"
    );
    return strtolower(preg_replace(
        array(
            '#[\\s-]+#',
            '#[^A-Za-z0-9\. -_]+#'
        ),
        array(
            $cambio,
            $cambio
        ),
        // the full cleanString() can be download from http://www.unexpectedit.com/php/php-clean-string-of-utf8-chars-convert-to-similar-ascii-char
        cleanString($string)
    ));
}

function aURL3($string)
{
    return strtolower(preg_replace(
        array(
            '#[^A-Za-z0-9]+#'
        ),
        array(
            ''
        ),
        // the full cleanString() can be download from http://www.unexpectedit.com/php/php-clean-string-of-utf8-chars-convert-to-similar-ascii-char
        cleanString($string)
    ));
}

function validarPasaporte($texto)
{
    $nuevo = str_replace(array(
        '+',
        '/',
        ':'
    ), '', aURL3($texto));
    $nuevo = strtoupper($nuevo);
    if ($nuevo != strtoupper($texto)) {
        tirarError(2, 'Por favor, ingresá un pasarporte válido, solo números y letras');
    }
    return $nuevo;
}

function getRango($min, $max, $id, $suma = true)
{
    $rango = array();
    $min = intval($min);
    if ($suma)
        for ($i = $min; $i <= $max; $i++)
            $rango[] = array(
                $id => strval($i)
            );
    else
        for ($i = $min; $i >= $max; $i--)
            $rango[] = array(
                $id => strval($i)
            );
    return $rango;
}

function cleanString($text)
{
    $utf8 = array(
        '/[áàâãªä]/u' => 'a',
        '/[ÁÀÂÃÄ]/u' => 'A',
        '/[ÍÌÎÏ]/u' => 'I',
        '/[íìîï]/u' => 'i',
        '/[éèêë]/u' => 'e',
        '/[ÉÈÊË]/u' => 'E',
        '/[óòôõºö]/u' => 'o',
        '/[ÓÒÔÕÖ]/u' => 'O',
        '/[úùûü]/u' => 'u',
        '/[ÚÙÛÜ]/u' => 'U',
        '/ç/' => 'c',
        '/Ç/' => 'C',
        '/ñ/' => 'n',
        '/Ñ/' => 'N',
        '/–/' => '-', // UTF-8 hyphen to "normal" hyphen
        '/[’‘‹›‚]/u' => '', // Literally a single quote
        '/[“”«»„]/u' => '', // Double quote
        '/ /' => ' ' // nonbreaking space (equiv. to 0x160)
    );
    $ret = preg_replace(array_keys($utf8), array_values($utf8), $text);
    return $ret;
}

function encodearUTF8($var, $encode = true, $nivel = 0)
{
    $nivel++;
    if (is_array($var)) {
        $ret = array();
        foreach ($var as $kv => $v) {
            $ret[$kv] = encodearUTF8($v, $encode, $nivel);
        }
    } else {
        $ret = $encode ? utf8_encode($var) : utf8_decode($var);
    }
    return $ret;
}

function limpiarVariable($var, $conexion = false, $nivel = 0)
{
    $nivel++;
    if (is_array($var)) {
        $ret = array();
        foreach ($var as $kv => $v) {
            $key = $kv;
            if ($nivel == 0 && strlen($kv) != 8)
                $key = strtolower($kv);
            $ret[$key] = limpiarVariable($v, $conexion, $nivel);
        }
    } else {
        if ($conexion === false) {
            $ret = trim(addslashes($var));
        } else {
            $ret = trim(mysqli_real_escape_string($conexion, $var ?? ''));
        }
    }
    return $ret;
}

function v($var, $exit = true)
{
    if (is_null($var))
        exit();
    if (defined('VIA_VISTA') && VIA_VISTA) {
        echo '<pre>';
        print_r($var);
        echo '</pre>';
    } else {
        echoJson($var);
    }
    if ($exit) {
        exit();
    } else
        echo PHP_EOL;
}

function random_color($inicio = 0, $fin = 127)
{
    $str = '';
    for ($i = 0; $i < 3; $i++) {
        $str .= str_pad(dechex(mt_rand(0, 127)), 2, '0', STR_PAD_LEFT);
    }
    return $str;
}

function d($var, $exit = true)
{
    if (!DEBUGEAR) {
        return;
    }
    if (is_null($var))
        exit();
    if (defined('VIA_VISTA') && VIA_VISTA) {
        echo '<pre>';
        print_r($var);
        echo '</pre>';
    } else {
        echoJson($var);
    }
    if ($exit) {
        exit();
    } else
        echo PHP_EOL;
}

function validarUrl($url)
{
    $nuevo = aURL($url);
    $nuevo = str_replace('+', '-', $nuevo);
    if ($nuevo === $url)
        return $nuevo;
    tirarError(1005, 'Por favor, ingresa una ruta válida');
}

function validarCoordenadas($coor = '')
{
    $coor = str_replace(array(
        '(',
        ')',
        ' ',
        ';'
    ), '', $coor);
    $partes = explode(',', $coor);
    if (count($partes) != 2)
        tirarError(1005, 'Ingresar solo DOS valores separador por UNA COMA');
    $partesX = explode('.', $partes[0]);
    $partesY = explode('.', $partes[1]);
    if (count($partesX) != 2 || count($partesY) != 2)
        tirarError(1005, 'Separar los enteros de los decimales de cada valor con UN PUNTO');
    $x = floatval($partes[0]);
    $y = floatval($partes[1]);
    if ($x != $partes[0] || $y != $partes[1])
        tirarError(1005, 'Solo se aceptan números, una coma, un punto para cada valor decimal y el signo "-" para los negativos.');
    return strval($x) . ',' . strval($y);
}

function validarUrl2($url)
{
    $nuevo = aURL($url);
    $nuevo = str_replace(array(
        '+',
        '.'
    ), '-', $nuevo);
    $nuevo = trim($nuevo, '-');
    if ($nuevo === $url)
        return $nuevo;
    tirarError(1005, 'Por favor, ingresa una ruta válida, sin puntos, sin espacios y sin símbolos. Debe comenzar y terminar con una letra o un número.');
}

function validarRut($rut)
{
    $rut = preg_replace('/[^k0-9]/i', '', $rut);
    $dv = substr($rut, -1);
    $numero = substr($rut, 0, strlen($rut) - 1);
    $i = 2;
    $suma = 0;
    foreach (array_reverse(str_split($numero)) as $v) {
        if ($i == 8)
            $i = 2;
        $suma += $v * $i;
        ++$i;
    }
    $dvr = 11 - ($suma % 11);
    if ($dvr == 11)
        $dvr = 0;
    if ($dvr == 10)
        $dvr = 'K';
    if (!($dvr == strtoupper($dv)) || strlen($rut) < 8)
        tirarError(1005, 'Por favor, ingresa un RUT válido');
    return $rut;
}

function validarIguala($dato1, $dato2)
{
    if ($dato1 != $dato2) {
        tirarError(70, (IDIOMA == 'ing') ? 'Passwords must match' : 'Las contraseñas deben ser iguales');
    }
    return $dato1;
}

function getIguala($dato1, $dato2)
{
    if ($dato1 != $dato2) {
        tirarError(70, (IDIOMA == 'ing') ? 'Passwords must match' : 'Las contraseñas deben ser iguales');
    }
    return $dato1;
}

function validarCaracteresMinimos($texto, $minimos = 3)
{
    $texto = trim($texto);
    if (strlen($texto) < $minimos)
        tirarError(73, "Debe haber al menos " . strval($minimos) . " letras o números");
    return $texto;
}

function validarNumerosMinimos($texto, $minimos = 10)
{
    $texto = trim($texto);
    if (strlen($texto) < $minimos)
        tirarError(73, "Debe haber al menos " . strval($minimos) . " números");
    return $texto;
}

function validarCaracteresMaximos($texto, $maximos = 2000)
{
    $texto = trim($texto);
    if (strlen($texto) > $maximos)
        tirarError(74, "Debe haber máximo " . strval($maximos) . " letras o números");
    return $texto;
}

function validarAlfanumerico($texto)
{
    $texto2 = preg_replace("/[^a-zA-Z0-9]+/", "", $texto);
    if (!($texto === $texto2)) {
        tirarError(14);
    }
    return strtolower($texto2);
}

function validarLargo10($texto)
{
    if (strlen($texto) != 10) {
        tirarError(14);
    }
    return $texto;
}

function validarEmail($texto = '')
{
    $partes = explode('@', $texto);
    if (count($partes) != 2)
        tirarError(2);
    foreach ($partes as &$p) {
        $p = str_replace(array(
            '+',
            '/',
            ':'
        ), '', aURL2($p));
    }
    $nuevo = implode('@', $partes);
    if ($nuevo != strtolower($texto)) {
        tirarError(2);
    }
    return $nuevo;
}

function validarNumeroEntero($texto = '')
{
    $textoNuevo = strval(intval($texto));
    if ($textoNuevo != $texto) {
        tirarError(9);
    }
    return $texto;
}

function validarNumeroFlotante($texto = '')
{
    $texto = str_replace(',', '.', $texto);
    $textoNuevo = floatval($texto);
    if ($textoNuevo != $texto || !is_numeric($texto)) {
        tirarError(15);
    }
    return $textoNuevo;
}

function validarMayorCero($texto)
{
    if (!(intval($texto) > 0)) {
        tirarError(1004, 'Por favor, ingresa un número mayor a cero');
    }
    return $texto;
}

function validarTos($texto)
{
    if (!(intval($texto) > 0)) {
        tirarError(1009, 'Es necesario aceptar');
    }
    return $texto;
}

function validarCheckbox($texto)
{
    if (!(intval($texto) > 0)) {
        tirarError(1004, 'Por favor, verifica esta casilla');
    }
    return $texto;
}

function validarTexto($texto = '', $numeroError = 0)
{
    if ($texto == '') {
        tirarError($numeroError);
    }
    return $texto;
}

function validarFechaValida($texto = '')
{
    $texto = str_replace(array(
        '/'
    ), '-', $texto);
    $date = new DateTime($texto, new DateTimeZone(ZONA));
    $ymd = $date->format('Y-m-d');
    if ($ymd != $texto && $date->format('d-m-Y') != $texto) {
        tirarError(6);
    } else {
        return $ymd;
    }
}

function validarTime($texto = '')
{
    $time = explode(':', $texto);
    $tiempo = @mktime(@$time[0], @$time[1], 0, 0, 0, 0);
    $nuevo = date('H:i', $tiempo);
    if ($texto === $nuevo) {
        return $nuevo;
    } else {
        tirarError(6);
    }
}

function validarTimeMayor($mayor = '23:59', $menor = '00:00')
{
    $may = intval(str_replace(':', '', $mayor));
    $men = intval(str_replace(':', '', $menor));
    if ($may <= $men) {
        tirarError(312, 'El horario de finalización debe ser posterior al de inicio');
    } else {
        return $mayor;
    }
}

function validarRangoFechas() {}

function validarfechaSistema($texto = '')
{
    $texto = str_replace('/', '-', $texto);
    $fecha = explode(' ', $texto);
    $fechas = explode('-', @$fecha[0]);
    $horas = explode(':', @$fecha[1]);
    $tiempo = mktime(@$horas[0] | 0, @$horas[1] | 0, 0, @$fechas[1] | 0, @$fechas[2] | 0, @$fechas[0] | 0);
    $nuevo = date('Y-m-d', $tiempo);
    if ($texto === $nuevo)
        return date('Y-m-d', $tiempo);
    else {
        tirarError(6);
    }
}

function validarFechaMayor18($tiempo)
{
    $edad = getEdad('y', $tiempo, date('Y-m-d'), true);
    if ($edad >= 18)
        return $tiempo;
    else {
        tirarError(1018, 'Debes ser mayor de 18 años para poder participar');
    }
}

function validarFechaHoraValida($texto = '')
{
    $texto = str_replace('-', '/', $texto);
    $fecha = explode(' ', $texto);
    $fechas = explode('/', @$fecha[0]);
    $horas = explode(':', @$fecha[1]);
    $tiempo = mktime(@$horas[0] | 0, @$horas[1] | 0, 0, @$fechas[1] | 0, @$fechas[0] | 0, @$fechas[2] | 0);
    $nuevo = date('d/m/Y H:i', $tiempo);
    if ($texto !== $nuevo) {
        tirarError(6, 'Por favor, ingrese un fecha y hora válidas');
    }
    return date('Y-m-d H:i:s', $tiempo);
}

function validarCuit($texto = '', $numeroError = 0)
{
    if (!preg_match('/^[0-9]{0,11}$/', $texto) || (strlen($texto) < 10)) {
        tirarError(12);
    }
    return $texto;
}

function validarDni($texto = '', $numeroError = 0)
{
    if (!preg_match('/^[0-9]{0,8}$/', $texto) || (strlen($texto) < 7)) {
        tirarError(13);
    }
    return $texto;
}

function getFechaTZ($fecha = null)
{
    if (is_null($fecha)) {
        $schedule_date = new DateTime();
    } else {
        $schedule_date = new DateTime($fecha, new DateTimeZone(ZONA_DEFAULT));
    }
    $schedule_date->setTimeZone(new DateTimeZone(ZONA));
    return $schedule_date->format('Y-m-d H:i:s');
}

function getFechaLegible($texto = '', $separador = '/')
{
    if ($texto == '' || is_null($texto) || $texto == '0000-00-00')
        return '';
    $texto2 = str_replace('-', '/', $texto);
    $partes = explode('/', $texto2);
    if (strlen($partes[2]) == 4)
        return $texto;
    $date = date_create($texto);
    $nuevo = $date->format("d{$separador}m{$separador}Y");
    return $nuevo;
}

function getFechaTexto($texto, $formato = 0)
{
    if ($texto == '' || is_null($texto) || $texto == '0000-00-00')
        return '';
    $dia = array(
        'Domingo',
        'Lunes',
        'Martes',
        'Miércoles',
        'Jueves',
        'Viernes',
        'Sábado'
    );
    $mes = array(
        '',
        "Enero",
        "Febrero",
        "Marzo",
        "Abril",
        "Mayo",
        "Junio",
        "Julio",
        "Agosto",
        "Septiembre",
        "Octubre",
        "Noviembre",
        "Diciembre"
    );
    $date = date_create($texto);
    $formatos = array(
        '*w* d \d\e /n/',
        'd \d\e /n/ \d\e Y'
    );
    $nuevo = $date->format($formatos[$formato]);
    switch ($formato) {
        case 0:
            $partes = explode('*', $nuevo);
            $partes[1] = $dia[intval(@$partes[1])];
            $nuevo = implode('', $partes);
            break;
    }
    $partes = explode('/', $nuevo);
    $partes[1] = $mes[intval($partes[1])];
    $nuevo = implode('', $partes);
    return $nuevo;
}

function getMoneda($texto, $signo1 = '$', $signo2 = '', $decimales = 0)
{
    $texto = number_format(floatval($texto), $decimales, ',', '.');
    $texto = $signo1 . '' . strval($texto) . ' ' . $signo2;
    return trim($texto);
}

function getFechaHoraLegible($texto = '', $lista = false)
{
    $fecha = explode(' ', $texto);
    $fechas = explode('-', @$fecha[0]);
    $horas = explode(':', @$fecha[1]);
    $tiempo = @mktime(@$horas[0], @$horas[1], @$horas[2], @$fechas[1], @$fechas[2], @$fechas[0]);
    $nuevo = date('d/m/Y H:i', $tiempo);
    return $nuevo;
}

function getImagenFront($src, $tamanio = 'chat')
{
    return "<a data-toggle='modal' data-target='#modalImagen' href='" . Raiz . "mini/720x480xS/$src' ><img class='rounded-circle' src='" . Raiz . "mini/{$tamanio}/{$src}' /></a>";
}

function getFechaHoraCodigo($texto = '')
{
    $fecha = explode(' ', $texto);
    $fechas = explode('/', @$fecha[0]);
    $horas = explode(':', @$fecha[1]);
    $tiempo = mktime(@$horas[0] | 0, @$horas[1] | 0, @$horas[2] | 0, @$fechas[1], @$fechas[0], @$fechas[2]);
    $nuevo = date('Y-m-d H:i:s', $tiempo);
    return $nuevo;
}

function getFechaCodigo($texto = '')
{
    $texto = str_replace('-', '/', $texto);
    $fecha = explode(' ', $texto);
    $fechas = explode('/', @$fecha[0]);
    $horas = @explode(':', @$fecha[1]);
    $tiempo = @mktime(@$horas[0] | 0, @$horas[1] | 0, @$horas[2] | 0, @$fechas[1], @$fechas[0], @$fechas[2]);
    $nuevo = date('Y-m-d', $tiempo);
    return $nuevo;
}

function echoJson($json)
{
    header('Content-type: text/json; charset=utf-8');
    echo json_encode($json, JSON_PRETTY_PRINT);
}

function random($largo = 8, $alphabet = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890')
{
    $pass = array(); // remember to declare $pass as an array
    $alphaLength = strlen($alphabet) - 1; // put the length -1 in cache
    for ($i = 0; $i < $largo; $i++) {
        $n = rand(0, $alphaLength);
        $pass[] = $alphabet[$n];
    }
    return implode($pass); // turn the array into a string
}

function redirigir($url = '')
{
    header("Location: $url", true, 301);
    exit();
}

function habilitarRequest($clasesPublicas)
{
    global $_GET;
    if (!is_array($clasesPublicas)) {
        $clasesPublicas = array();
    }
    $clasesPublicas['home'] = array(
        'home'
    );
    $clasesPublicas['backup'] = array(
        'backup'
    );
    $clasesPublicas['subir'] = array(
        'imagen',
        'adjunto'
    );
    $clasesPublicas['imagenes'] = array(
        'construir'
    );
    $key = (@$_GET['vista'] == 1) ? 'ver' : 'clase';
    $subkey = (@$_GET['vista'] == 1) ? 'subver' : 'metodo';
    $existeClase = array_key_exists(@$_GET[$key], @$clasesPublicas);
    $clase = @$_GET[$key];
    $existeKey = is_array(@$clasesPublicas[$clase]) && @in_array(@$_GET[$subkey], @$clasesPublicas[$clase]);
    return ($existeClase && $existeKey) || @$_GET['clase'] == 'img' || (ANONIMO && !PANEL_ADMIN);
}

function tirarError($id = null, $texto = '')
{
    if (!is_null($id)) {
        $texto2 = traerError($id);
        throw new Exception(($texto == '') ? $texto2 : $texto, $id + 1000);
    }
}

function traerError($id = null)
{
    global $textos;
    $ret = @$textos[$id]['esp'];
    if (isset($textos[$id][IDIOMA]))
        $ret = @$textos[$id][IDIOMA];
    return $ret;
}

function sqlArmarArrays($arr)
{
    $datos = array();
    foreach ($arr as $k => $c) {
        if (is_array($c)) {
            $datos[] = $c[key($c)];
        } else {
            $datos[] = "$k='$c'";
        }
    }
    return $datos;
}

function exportar($datos, $nombre)
{
    $nombres = explode('.csv', $nombre);
    if (count($nombres) > 1)
        array_pop($nombres);
    $nombre = implode('.csv', $nombres);
    header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
    header("Content-Disposition: attachment; filename={$nombre}.xls");
    header("Expires: 0");
    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
    header('Content-Description: File Transfer');
    header("Pragma: public");
    if (count($datos) == 0) {
        $cabeceras = 'Sin datos';
        $campos = '';
    } else {
        $cabeceras = implode('</th><th>', array_keys($datos[0]));
        $cams = array();
        foreach ($datos as $d) {
            $cams[] = "<tr><td>" . implode('</td><td>', array_values($d)) . "</td></tr>";
        }
        $campos = implode('', $cams);
    }
    $out = "<!DOCTYPE html>
<html class=\"no-js\" lang=\"es-ES\" >
   <head>
      <meta charset=\"utf-8\"/>
   </head>
   <body>
      <table>
      <thead>
         <tr>
            <th>$cabeceras</th>
         </tr>
      </thead>
      <tbody>
        $campos
      </tbody>
   </table>
</body>";
    echo $out;
    exit();
}

function encriptar($texto)
{
    return strval(md5(CLAVE . trim(strval($texto))));
}

function encriptadoValido($texto, $hash)
{
    return strval(encriptar($texto)) === trim(strval($hash));
}

function getEdadInteligente($dt_menor, $dt_maior = null, $relative = false)
{
    $opciones = array(
        'y' => ' años',
        'm' => ' meses',
        'd' => ' días',
        'h' => ' horas',
        'i' => ' minutos',
        's' => ' segundos'
    );
    foreach ($opciones as $k => $v) {
        $edad = getEdad($k, $dt_menor, $dt_maior, $relative);
        if (floor($edad) > 0) {
            return floor($edad) . ' ' . $v;
            break;
        }
    }
    return floor($edad) . ' ' . $v;
}

function getEdad($str_interval, $dt_menor, $dt_maior = null, $relative = false)
{
    if (is_string($dt_menor)) {
        $dt_menor = date_create($dt_menor, new DateTimeZone(ZONA));
    }
    if (is_string($dt_maior) || is_null($dt_maior)) {
        $dt_maior = date_create($dt_maior, new DateTimeZone(ZONA));
    }
    $diff = date_diff($dt_menor, $dt_maior, !$relative);
    switch ($str_interval) {
        case "y":
            $total = $diff->y + $diff->m / 12 + $diff->d / 365.25;
            break;
        case "m":
            $total = $diff->y * 12 + $diff->m + $diff->d / 30 + $diff->h / 24;
            break;
        case "d":
            $total = $diff->y * 365.25 + $diff->m * 30 + $diff->d + $diff->h / 24 + $diff->i / 60;
            break;
        case "h":
            $total = ($diff->y * 365.25 + $diff->m * 30 + $diff->d) * 24 + $diff->h + $diff->i / 60;
            break;
        case "i":
            $total = (($diff->y * 365.25 + $diff->m * 30 + $diff->d) * 24 + $diff->h) * 60 + $diff->i + $diff->s / 60;
            break;
        case "s":
            $total = ((($diff->y * 365.25 + $diff->m * 30 + $diff->d) * 24 + $diff->h) * 60 + $diff->i) * 60 + $diff->s;
            break;
    }
    if ($diff->invert)
        return -1 * $total;
    else
        return $total;
}

function calcularPaginas($total, $porPagina, $actual)
{
    $paginas = ceil($total / $porPagina);
    $desde = $actual - TABLA_RANGO_PAGINAS;
    $hasta = $actual + TABLA_RANGO_PAGINAS;
    if ($desde < 0)
        $desde = 0;
    if ($hasta > ($paginas - 1))
        $hasta = $paginas - 1;
    $retorno = array();
    for ($i = $desde; $i <= $hasta; $i++)
        $retorno[] = array(
            'pagina' => $i + 1,
            'etiqueta' => $i + 1
        );
    if (count($retorno) == 0)
        $retorno[] = array(
            'pagina' => 1,
            'etiqueta' => 1
        );
    if ($retorno[count($retorno) - 1]['pagina'] < $paginas)
        $retorno[] = array(
            'pagina' => $paginas,
            'etiqueta' => 'Última'
        );
    if ($retorno[0]['pagina'] > 1)
        array_unshift($retorno, array(
            'pagina' => 1,
            'etiqueta' => 'Primera'
        ));
    return $retorno;
}

function numero2letras($numero = 0)
{
    require_once BITDIX_PLUGINS_DIR . 'php/NumberToLetterConverter.php';
    $numero = str_replace('$', '', $numero);
    $numero = str_replace('%', '', $numero);
    $numero = str_replace(' ', '', $numero);
    $con = new NumberToLetterConverter();
    $letras = $con->to_word($numero);
    $letras = trim(strtolower($letras));
    return $letras;
}

function constatar($variable, $datos, $archivo)
{
    $data = "<?php " . PHP_EOL . "$$variable=" . var_export($datos, true) . ";";
    file_put_contents($archivo . '.php', $data);
    @chmod($archivo . '.php', 0755);
}

function traerIdioma($idioma = null)
{
    if (is_null($idioma)) {
        $idioma = IDIOMA;
    }
    include 'archivos/traducciones.php';
    $alternativas = array(
        'es' => 'esp',
        'en' => 'ing',
        'pt' => 'por',
        'zh' => 'chi',
        'fr' => 'fra'
    );
    $ret = $traducciones[$idioma] ?? ($traducciones[$alternativas[$idioma]] ?? []);
    $link = $_SERVER['REQUEST_URI'];
    $otros = [
        'esp' => 'Es',
        'ing' => 'En',
        'por' => 'Pt',
        'chi' => 'Ch',
        'fra' => 'Fr'
    ];
    // $ret['linkEsp'] = Raiz . str_replace('/' . $idioma . '/', 'esp/', $link);
    foreach ($otros as $ko => $o) {
        $ret['link' . ucfirst($ko)] = Raiz . str_replace('/' . $idioma . '/', $ko . '/', $link);
    }
    $idiomas = $otros;
    $ret['idioma2'] = @$idiomas[$idioma];
    $img = 'archivos/imagenes.php';
    if (file_exists($img)) {
        $imgs = include $img;
        foreach ($imagenes as $ki => $vi) {
            $imagenes[$ki] = str_replace('/archivos/originales', 'imagenes', $vi . '.webp');
        }
        $ret = array_merge($ret, $imagenes);
    }
    return $ret;
}

function validarRecaptcha($response = '')
{
    if (DEBUGEAR)
        return true;
    $publickey = GoogleRecaptchaPublic;
    $privatekey = GoogleRecaptchaSecret;
    $response = @$_POST['g-recaptcha-response'];
    if ($response == '') {
        tirarError(5005, 'Por favor, verifique el reCAPTCHA');
    }
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $fields = array(
        'secret' => urlencode($privatekey),
        'response' => urlencode($response)
    );
    // url-ify the data for the POST
    $fields_string = '';
    foreach ($fields as $key => $value) {
        $fields_string .= $key . '=' . $value . '&';
    }
    rtrim($fields_string, '&');
    // open connection
    $ch = curl_init();
    // set the url, number of POST vars, POST data
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, count($fields));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    // execute post
    $result = curl_exec($ch);
    $er = json_decode($result, true);
    curl_close($ch);
    if ($er['success'] === false) {
        $arr = array(
            'missing-input-secret' => 'Falta el dato secreto',
            'invalid-input-secret' => 'Dato secreto inválido',
            'missing-input-response' => 'Falta el dato de respuesta',
            'invalid-input-response' => 'Dato de respuesta inválido'
        );
        tirarError(5006, $arr[$er['error-codes'][0]]);
    }
    // close connection
    return true;
}

function getArchivoEdad($archivo, $edad = 10)
{
    $archivo = "archivos/generados/$archivo.json";
    if (!file_exists($archivo))
        return false;
    $edadReal = getEdad('i', date('Y-m-d H:i:s', filemtime($archivo)), date('Y-m-d H:i:s'), true);
    if ($edadReal >= $edad)
        return false;
    return json_decode(file_get_contents($archivo), true);
}

function putArchivo($archivo, $data)
{
    $archivo = "archivos/generados/$archivo.json";
    file_put_contents($archivo, json_encode($data));
}

function carrusear($items, $tamanio = 4, $bloque = 'Imagenes', $rellenar = false)
{
    if ($rellenar) {
        do {
            $sobrantes = count($items) % $tamanio;
            if ($sobrantes > 0) {
                for ($i = 0; $i < $sobrantes; $i++) {
                    $nuevo = $items[$i];
                    $nuevo['active'] = '';
                    $items[] = $items[$i];
                }
            }
        } while ($sobrantes > 0);
    }
    $slides = array_chunk($items, $tamanio);
    foreach ($slides as $k => &$slide) {
        $slide = array(
            'indice' => strval($k),
            'active' => $k > 0 ? '' : 'active',
            'ponerBloques' => array(
                array(
                    $slide,
                    $bloque
                )
            )
        );
    }
    return $slides;
}

function parsearRegistrosDatatable($registros, $reducir = false)
{
    $columnas = null;
    $columnasListadas = null;
    $columnasUnidas = array();
    $reducidos = array();
    foreach ($registros as $idp => &$r) {
        if (is_null($columnas)) {
            $columnas = array_keys($r);
            foreach ($columnas as $k => $c) {
                $enc = explode('*', $c);
                foreach ($enc as $ec) {
                    switch ($ec) {
                        case 'L':
                            $columnasListadas[$k] = array(
                                'nombre' => $enc[count($enc) - 1],
                                'url' => aURL($enc[count($enc) - 1])
                            );
                            $columnasUnidas[] = $enc[count($enc) - 1];
                            break;
                    }
                }
            }
        }
        $datos = array();
        $datosReducidos = array();
        $datos_pre = array_values($r);
        foreach ($datos_pre as $ka => &$a)
            if (isset($columnasListadas[$ka])) {
                $enc = explode('*', $columnas[$ka]);
                foreach ($enc as $ec) {
                    switch ($ec) {
                        case 'F':
                            $a = getFechaLegible($a);
                            break;
                        case 'B':
                            $a = BITDIX_BINARIOS[$a];
                            break;
                        case 'C':
                            $a = "<i class='fa fa-circle' style='color: #$a;'></i>";
                            break;
                        case 'G':
                            $a = BITDIX_GENEROS[$a];
                            break;
                        case 'M':
                            $a = getMoneda($a);
                            break;
                    }
                }
                $datos[] = array(
                    'dato' => $a,
                    'url' => aURL($a)
                );
                $datosReducidos[$columnas[$ka]] = $a;
            }

        if ($reducir) {
            $reducidos[$idp] = $datosReducidos;
        } else
            $r['ponerBloques'][] = array(
                $datos,
                'Datos'
            );
    }
    if (!$reducir)
        $reducidos = $registros;
    return array(
        'registros' => $reducidos,
        'columnasListadas' => $columnasListadas,
        'columnasUnidas' => implode('!*!*!', $columnasUnidas)
    );
}

function parsearRegistrosDatatableUnAjax($registros)
{
    foreach ($registros as &$r) {
        $keys = array_keys($r);
        foreach ($keys as $key) {
            $enc = explode('*', $key);
            foreach ($enc as $ec) {
                switch ($ec) {
                    case 'F':
                        $r[$key] = getFechaLegible($r[$key]);
                        break;
                    case 'B':
                        $r[$key] = @BITDIX_BINARIOS[@$r[@$key]];
                        break;
                    case 'C':
                        $r[$key] = "<i class='fa fa-circle' style='color: #{$r[$key]};'></i> <span class='badge badge-light'>#{$r[$key]}</span>";
                        break;
                    case 'G':
                        $r[$key] = BITDIX_GENEROS[$r[$key]];
                        break;
                    case 'M':
                        $r[$key] = getMoneda($r[$key]);
                        break;
                }
            }
        }
    }
    return $registros;
}

function validarSoloNumeros($texto)
{
    if (!ctype_digit($texto)) {
        tirarError(1231, 'Ingresá solo números, por favor');
    }
    return $texto;
}

function encriptarReal($texto = '')
{
    return openssl_encrypt($texto, "AES-128-ECB", CODENAME);
}

function desencriptarReal($texto = '')
{
    return openssl_decrypt($texto, "AES-128-ECB", CODENAME);
}

function rellenarTexto($texto = '', $limite = 78)
{
    $corte = $limite - strlen($texto);
    return $texto . random($corte);
}

function hashear($texto = '', $largo = 2, $key = CODENAME)
{
    return $texto . substr(md5($texto . $key), 0, $largo);
}

function mintoh($min)
{
    $h = intval($min / 60);
    $min = $min - $h * 60;
    $h = str_pad($h, 2, "0", STR_PAD_LEFT);
    $min = str_pad($min, 2, "0", STR_PAD_LEFT);
    return $h . ':' . $min;
}

function generarTokenCSRF()
{
    $_SESSION['token'] = md5(uniqid(mt_rand(), true));
    return $_SESSION['token'];
}
require_once BITDIX_DIR . 'general/controladores/sesion.php';
require_once BITDIX_DIR . 'particular/controladores/consultas.php';
require_once BITDIX_DIR . 'general/controladores/basededatos.php';
require_once BITDIX_DIR . 'general/controladores/plantillas.php';
include_once BITDIX_DIR . 'general/controladores/objetos.php';
include_once BITDIX_DIR . 'general/configuracion/textos.php';


function slides($max = 4)
{
    $slides = array_fill(0, $max, ['numero' => '0']);
    foreach ($slides as $k => &$s) {
        $s['numero'] = strval($k + 1);
    }
    return $slides;
}

function resizeAndCropToWebP($srcPath, $destPath, $targetWidth, $targetHeight, $quality = 90)
{
    // Obtener información de la imagen
    list($srcWidth, $srcHeight, $type) = getimagesize($srcPath);

    // Crear recurso de imagen según tipo
    switch ($type) {
        case IMAGETYPE_JPEG:
            $srcImg = imagecreatefromjpeg($srcPath);
            $hasAlpha = false;
            break;
        case IMAGETYPE_PNG:
            $srcImg = imagecreatefrompng($srcPath);
            $hasAlpha = true;
            break;
        case IMAGETYPE_GIF:
            $srcImg = imagecreatefromgif($srcPath);
            $hasAlpha = true;
            break;
        case IMAGETYPE_WEBP:
            $srcImg = imagecreatefromwebp($srcPath);
            $hasAlpha = true; // WebP puede tener transparencia
            break;
        default:
            throw new Exception("Tipo de imagen no soportado.");
    }

    // Calcular escalado necesario (cover)
    $srcRatio = $srcWidth / $srcHeight;
    $targetRatio = $targetWidth / $targetHeight;

    if ($srcRatio > $targetRatio) {
        $newHeight = $targetHeight;
        $newWidth  = (int)($targetHeight * $srcRatio);
    } else {
        $newWidth  = $targetWidth;
        $newHeight = (int)($targetWidth / $srcRatio);
    }

    // Redimensionar
    $tmpImg = imagecreatetruecolor($newWidth, $newHeight);

    if ($hasAlpha) {
        imagealphablending($tmpImg, false);
        imagesavealpha($tmpImg, true);
        $transparent = imagecolorallocatealpha($tmpImg, 0, 0, 0, 127);
        imagefill($tmpImg, 0, 0, $transparent);
    }

    imagecopyresampled($tmpImg, $srcImg, 0, 0, 0, 0, $newWidth, $newHeight, $srcWidth, $srcHeight);

    // Recortar al centro
    $x0 = (int)(($newWidth - $targetWidth) / 2);
    $y0 = (int)(($newHeight - $targetHeight) / 2);

    $finalImg = imagecreatetruecolor($targetWidth, $targetHeight);

    if ($hasAlpha) {
        imagealphablending($finalImg, false);
        imagesavealpha($finalImg, true);
        $transparent = imagecolorallocatealpha($finalImg, 0, 0, 0, 127);
        imagefill($finalImg, 0, 0, $transparent);
    }

    imagecopy($finalImg, $tmpImg, 0, 0, $x0, $y0, $targetWidth, $targetHeight);

    // Guardar como WebP
    imagewebp($finalImg, $destPath, $quality);

    // Liberar memoria
    imagedestroy($srcImg);
    imagedestroy($tmpImg);
    imagedestroy($finalImg);
}
