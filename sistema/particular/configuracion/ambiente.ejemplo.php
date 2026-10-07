<?php
// Ambiente de DESARROLLO LOCAL. Copiar como ambiente.php (ignorado por git).
// El ambiente.php real de staging/producción vive solo en el servidor y tiene
// credenciales: nunca se versiona ni se pisa con este archivo.

define('ANONIMO', true);
define('NAVEGACION_SEGURA', false);
define('SIN_WWW', false);
define('LlevaIdioma', true);
define('ForzarIdioma', false);
define('idiomaDefecto', 'es');
define('GoogleRecaptchaPublic', '');
define('GoogleRecaptchaSecret', '');

define('NGINX', false);
// HTTP_HOST conserva el puerto (localhost:8080); SERVER_NAME lo pierde.
define('SERVER_SVR_NAME', 'HTTP_HOST');

define('ImagickRemoto', '');
define('DEBUGEAR', true);
define('DEBUGEAR_MAILS', 0);
define('AMBIENTE', 'Desarrollo');
define('DBPREF', 'tg_');
define('DBNAME', 'tango');
define('DBUSER', 'root');
define('DBPASS', '');
define('DBPORT', 3306);
define('DBHOST', '127.0.0.1');
define('MAIL_NOTIFICAR', '');
define('SUBCARPETA', '');
define('DOMINIO', $_SERVER[SERVER_SVR_NAME]);
define('JStiempos', 50);
define('INSTANCIA', 'local');
// Vista del front: tango26 es el rediseño, tango24 el sitio actual.
define('front', getenv('BITDIX_FRONT') ?: 'tango26');

define('marca', 'generica');
define('EP_webpushes', array(
    'public' => '',
    'private' => ''
));
define('CLIENTE', 'Tango Porteño');
define('CLIENTE_2D', 'TP');
define('GoogleClientID', '');
define('GoogleAPI', '');
define('FacebookAPIKey', '');
define('FacebookAPIVersion', 'v2.10');
define('BITDIX_PLUGINS_DIR', getcwd() . '/comunes/');

define('MAILHOST', '');
define('MAILPORT', 465);
define('MAILUSER', '');
define('MAILPASS', '');
define('MAILPROT', 'ssl');
define('MAILFROM', '');
define('MAILNAME', CLIENTE);
define('MAILRAIZ', '');
define('Webpush_Public', EP_webpushes['public']);
define('Webpush_Private', EP_webpushes['private']);
define('CODENAME', 'local');

define('CORS_ORIGEN', $_SERVER[SERVER_SVR_NAME]);
define('ZONA_DEFAULT', 'America/Argentina/Buenos_Aires');
define('ZONA', 'America/Argentina/Buenos_Aires');
define('ZONA_DESDE_UTC', getUTCOffset(ZONA));

$paneles = array(
    'logins' => array(
        'urlAdicional' => '',
        'puestos' => false,
        'admin' => false,
        'vista' => front,
        'color' => 'primary',
        'sesion' => 'usuarios',
        'tabla' => 'usuarios',
        'tipo' => 'usuarios',
        'nombre' => 'Usuario',
        'clasesPublicas' => array(
            'usuarios' => array('login'),
            'contacto' => array('enviarLog', 'consulta'),
            'webpushb' => array('gestionar'),
            'externos' => array('firma'),
            'googl' => array('leerData', 'getCursos')
        ),
        'permisos' => array()
    ),
    'administradores' => array(
        'urlAdicional' => 'administradores/',
        'puestos' => array(1),
        'admin' => true,
        'vista' => 'sneat',
        'color' => 'info',
        'sesion' => 'administradores',
        'tabla' => 'logins',
        'tipo' => 'administradores',
        'nombre' => 'Administrador',
        'clasesPublicas' => array(
            'logins' => array('intento')
        ),
        'permisos' => array(
            array(
                'nombre' => 'Usuarios',
                'link' => 'usrs',
                'icono' => 'fa fa-users'
            ),
        )
    ),
);
