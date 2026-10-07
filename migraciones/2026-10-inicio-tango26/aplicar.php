<?php
// Migración de contenido de la Home tango26.
//
//   php migraciones/2026-10-inicio-tango26/aplicar.php sql
//       Genera inicio-tango26.sql para correr en la base de staging/producción.
//       No pisa claves que ya existan (el cliente puede haberlas editado).
//
//   php migraciones/2026-10-inicio-tango26/aplicar.php local
//       Desarrollo sin base de datos: agrega las claves a los archivos compilados
//       archivos/traducciones.php y archivos/imagenes.php, y copia los medios.
//
// Se corre desde la raíz del sitio.

$modo = $argv[1] ?? '';
$dir = __DIR__;
$datos = require $dir . '/datos.php';

switch ($modo) {
    case 'sql':
        generarSql($datos, $dir . '/inicio-tango26.sql');
        break;
    case 'local':
        aplicarLocal($datos, $dir);
        break;
    default:
        fwrite(STDERR, "Uso: php aplicar.php sql|local\n");
        exit(1);
}

function idPublico($clave)
{
    return substr(md5('tango26-' . $clave), 0, 8);
}

function sqlTexto($valor)
{
    return "'" . str_replace(array('\\', "'"), array('\\\\', "\\'"), $valor) . "'";
}

function generarSql($datos, $salida)
{
    $lineas = array(
        '-- Home tango26: textos e imágenes nuevas del CMS.',
        '-- Generado por migraciones/2026-10-inicio-tango26/aplicar.php — no editar a mano.',
        '-- Después de correrlo, guardar cualquier traducción y cualquier imagen variable',
        '-- desde el panel para que se regeneren archivos/traducciones.php e imagenes.php.',
        'SET NAMES utf8;',
        '',
    );
    foreach ($datos['textos'] as $clave => $esp) {
        $lineas[] = sprintf(
            "INSERT INTO tg_traducciones (idpublico, activo, publicado, creado, nombre, esp, ing, por, chi) SELECT %s, 1, 1, NOW(), %s, %s, '', '', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tg_traducciones WHERE nombre = %s AND activo = 1);",
            sqlTexto(idPublico($clave)),
            sqlTexto($clave),
            sqlTexto($esp),
            sqlTexto($clave)
        );
    }
    $lineas[] = '';
    foreach ($datos['imagenes'] as $clave => $archivos) {
        $lineas[] = sprintf(
            "INSERT INTO tg_imagenes_variables (idpublico, activo, publicado, creado, nombre, desktop, mobile) SELECT %s, 1, 1, NOW(), %s, %s, %s FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tg_imagenes_variables WHERE nombre = %s AND activo = 1);",
            sqlTexto(idPublico('img-' . $clave)),
            sqlTexto($clave),
            sqlTexto($archivos[0]),
            sqlTexto($archivos[1]),
            sqlTexto($clave)
        );
    }
    file_put_contents($salida, implode(PHP_EOL, $lineas) . PHP_EOL);
    echo "SQL generado: $salida\n";
}

function aplicarLocal($datos, $dir)
{
    if (!is_dir('archivos')) {
        fwrite(STDERR, "Correr desde la raíz del sitio.\n");
        exit(1);
    }
    // Textos: mismo formato que traducciones::despuesDeTodo().
    include 'archivos/traducciones.php';
    foreach ($datos['textos'] as $clave => $esp) {
        foreach (array('esp', 'ing', 'por', 'chi') as $idioma) {
            $traducciones[$idioma]['txt' . $clave] = nl2br($esp);
            $traducciones[$idioma]['txt' . $clave . 'NNL'] = $idioma === 'esp' ? strip_tags($esp) : nl2br($esp);
        }
    }
    file_put_contents('archivos/traducciones.php', "<?php " . PHP_EOL . '$traducciones=' . var_export($traducciones, true) . ';');

    // Imágenes: mismo formato que imagenes_variables::despuesDeTodo().
    include 'archivos/imagenes.php';
    foreach ($datos['imagenes'] as $clave => $archivos) {
        $imagenes['imgD' . $clave] = '/archivos/originales/' . $archivos[0];
        $imagenes['imgM' . $clave] = '/archivos/originales/' . ($archivos[1] !== '' ? $archivos[1] : $archivos[0]);
    }
    file_put_contents('archivos/imagenes.php', "<?php " . PHP_EOL . '$imagenes=' . var_export($imagenes, true) . ';');

    // Medios.
    @mkdir('archivos/video', 0755, true);
    foreach ($datos['imagenes'] as $archivos) {
        foreach ($archivos as $archivo) {
            if ($archivo !== '') {
                copy("$dir/medios/$archivo", "archivos/originales/$archivo");
            }
        }
    }
    foreach ($datos['videos'] as $video) {
        copy("$dir/medios/$video", "archivos/video/$video");
    }
    echo count($datos['textos']) . " textos y " . count($datos['imagenes']) . " imágenes aplicados en local.\n";
}
