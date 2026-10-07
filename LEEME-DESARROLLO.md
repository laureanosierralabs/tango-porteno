# Tango Porteño — desarrollo del rediseño 2026

Base: copia del sitio en producción (framework PHP propio "Bitdix", carpeta `web/` del servidor), sin el `ambiente.php` con credenciales, sin adminer, sin phpinfo y sin backups viejos.

El rediseño es una **vista nueva, `tango26`**, que convive con la actual (`tango24`). Las páginas que todavía no se rediseñaron se siguen mostrando con `tango24`, así staging se puede navegar completo mientras se avanza.

## Levantar en local

```powershell
# una sola vez
Copy-Item sistema\particular\configuracion\ambiente.ejemplo.php sistema\particular\configuracion\ambiente.php
php migraciones\2026-10-inicio-tango26\aplicar.php local

# cada vez
powershell -ExecutionPolicy Bypass -File dev\servidor.ps1      # http://localhost:8080
```

- `dev/router.php` emula el `.htaccess` (archivo existente → estático; el resto → `index.php`). En staging y producción manda Apache.
- Para ver el sitio actual: `$env:BITDIX_FRONT='tango24'` antes de levantar.
- La Home nueva no necesita base de datos. Las páginas viejas sí (en local muestran error de base, es esperable).

## Dónde está cada cosa

| Qué | Dónde |
| --- | --- |
| Layout (head, header, footer) | `sistema/particular/vistas/tango26/comunes/universal.pln` |
| Home | `sistema/particular/vistas/tango26/paginas/home.pln` |
| Controlador del rediseño | `sistema/particular/controladores/front26.php` (trait usado por `usrUsuarios`) |
| CSS / JS / tipografías / logo | `assets/tango26/` |
| Contenido nuevo para el CMS | `migraciones/2026-10-inicio-tango26/datos.php` |

## Contenido: nada fijo en el template

- **Textos:** tabla `traducciones` del CMS → `{txtclave}`. Copy de "Textos propuestos" de Wonder. Los textos marcados `[dev]` en `datos.php` (alt de imágenes, meta de Google, etiquetas de botones) no están en el copy y hay que validarlos.
- **Imágenes:** tabla `imagenes_variables` → versiones desktop y mobile. Separadas en `datos.php` las que muestran elenco (rotan) de las ambientales.
- **Video del hero:** el CMS hoy no acepta subir video (`subir.php` solo permite imagen y PDF). La ruta del archivo es un texto editable (`inicioHeroVideoDesktop` / `inicioHeroVideoMobile`) y el archivo se sube por FTP a `archivos/video/`. Si se quiere que el cliente lo suba solo, hay que habilitar `video/mp4` en `subir.php` (cambio de CMS a validar).
- **Huecos del copy** (reseñas reales, reconocimiento): todo texto con algo entre `[corchetes]` se ve marcado como pendiente en local/staging y **no se publica en producción**.
- **Carrusel de "Un recorrido por la historia del tango":** imágenes `inicioHistoria1` a `inicioHistoria6`. Se muestran las que tengan foto cargada (con una sola queda fija). Cambia cada 7 s, solo con la sección en pantalla; con "reducir movimiento" queda en la primera.

## Tanguito (bot)

El bot es Cliengo. El botón es propio (`universal.pln`, `.tanguito` en el CSS, `iniciarTanguito()` en el JS) y abre el chat real con `Cliengo.open()`; la barra genérica de Cliengo se oculta con `Cliengo.hideLauncher()`.
Cliengo se descarga después de que carga la página. Si se toca el botón antes, se carga y se abre solo; si no responde en 8 s, abre WhatsApp. El botón "Consultanos" del cierre también abre a Tanguito.
Ojo: corre en todos los ambientes, así que un mensaje de prueba en local o staging llega a la cuenta real de Cliengo del cliente.

## Lo que no está en el repositorio

- `sistema/particular/configuracion/ambiente.php`: credenciales, vive solo en el servidor (para local, copiar `ambiente.ejemplo.php`).
- `archivos/` e `imagenes/`: contenido que carga el cliente por CMS y caché de imágenes. Para tenerlos en local se bajan del servidor por FTP; lo de la Home nueva lo genera `aplicar.php local`.
- `assets/*.mp4` y `assets/videos/`: videos del sitio actual (dos pasan los 100 MB que acepta GitHub). Están en el servidor; `assets/videos/` tiene el video del dron.
- `Tango - Recursos-Interno/`: brief, propuesta, textos y recursos de marca. Se comparten por fuera del repositorio.

## Imágenes responsive

Nueva ruta en `imagenes::generar()`: `imagenes/r/{ancho}/{archivo}.webp`, con anchos permitidos 480–1920. Cada tamaño se cachea en su propio archivo y Apache lo sirve estático.
Motivo: la ruta existente (`imagenes/{archivo}.webp?tipo=...`) cachea un único archivo por imagen e ignora `tipo`, así que la primera versión generada se sirve para todos los tamaños.

## Publicar en staging

1. Subir por FTP: `assets/tango26/`, `sistema/particular/vistas/tango26/`, `sistema/particular/controladores/front26.php`, `usrUsuarios.php`, `sistema/general/controladores/imagenes.php`.
2. Subir `migraciones/2026-10-inicio-tango26/medios/*.jpg` a `archivos/originales/` y los `.mp4` a `archivos/video/`. Si ya había versiones generadas, borrar `imagenes/r/` para que se regeneren con la calidad nueva.
3. Generar y correr el SQL: `php migraciones/2026-10-inicio-tango26/aplicar.php sql` → `inicio-tango26.sql` (no pisa claves existentes).
4. Desde el panel, guardar cualquier traducción y cualquier imagen variable para regenerar `archivos/traducciones.php` e `imagenes.php`.
5. En el `ambiente.php` del servidor, caso `pruebas.tangoporteno.com.ar`: `define('front', 'tango26');`.

En staging la vista nueva sale con `noindex, nofollow` y sin GTM/Analytics. La medición solo se activa en producción (`INSTANCIA === 'arriba'`).

## Pendiente de validar con Laureano

- Slugs nuevos `tu-visita` y `terminos-y-condiciones` (hoy dan 404 hasta que existan las páginas). Show, Gastronomía, Precios y Empresas apuntan a las URLs actuales hasta la migración SEO.
- Habilitar subida de video en el CMS.
- Video del hero y carrusel sin botón de pausa (decisión de diseño): las pautas WCAG 2.2.2 piden poder pausar lo que se mueve solo por más de 5 s. Hoy se respeta "reducir movimiento" del sistema.
