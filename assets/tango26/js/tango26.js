/* Tango Porteño — rediseño 2026 (vista tango26). Sin dependencias. */
(function () {
    'use strict';

    var reducirMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)');

    /* Cabecera: transparente sobre el hero, sólida al bajar */
    function iniciarCabecera() {
        var cabecera = document.querySelector('[data-cabecera]');
        if (!cabecera) return;
        var actualizar = function () {
            cabecera.classList.toggle('es-solida', window.scrollY > 40);
        };
        actualizar();
        window.addEventListener('scroll', actualizar, { passive: true });
    }

    /* Menú mobile */
    function iniciarMenu() {
        var boton = document.querySelector('[data-menu-boton]');
        var menu = document.querySelector('[data-menu]');
        if (!boton || !menu) return;
        var etiqueta = boton.querySelector('[data-menu-etiqueta]');

        var cambiar = function (abrir) {
            boton.setAttribute('aria-expanded', abrir ? 'true' : 'false');
            menu.hidden = !abrir;
            document.body.classList.toggle('menu-abierto', abrir);
            if (etiqueta) etiqueta.textContent = abrir ? etiqueta.dataset.cerrar : etiqueta.dataset.abrir;
            if (abrir) {
                var primero = menu.querySelector('a');
                if (primero) primero.focus();
            }
        };

        boton.addEventListener('click', function () {
            cambiar(boton.getAttribute('aria-expanded') !== 'true');
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !menu.hidden) {
                cambiar(false);
                boton.focus();
            }
        });
        window.matchMedia('(min-width: 1200px)').addEventListener('change', function (e) {
            if (e.matches) cambiar(false);
        });
    }

    /* Selector de idioma: cerrar al hacer clic afuera o con Escape */
    function iniciarIdioma() {
        var idioma = document.querySelector('[data-idioma]');
        if (!idioma) return;
        document.addEventListener('click', function (e) {
            if (idioma.open && !idioma.contains(e.target)) idioma.open = false;
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && idioma.open) {
                idioma.open = false;
                idioma.querySelector('summary').focus();
            }
        });
    }

    /* Video del hero: se carga después del LCP, nunca con ahorro de datos,
       conexión lenta o movimiento reducido. Se pausa solo cuando sale de pantalla. */
    function iniciarVideo() {
        var hero = document.querySelector('[data-hero]');
        var video = hero && hero.querySelector('video');
        if (!video) return;

        var conexion = navigator.connection || {};
        if (reducirMovimiento.matches || conexion.saveData || /(^|-)2g$/.test(conexion.effectiveType || '')) return;

        var movil = window.matchMedia('(max-width: 767px)').matches;
        var fuente = movil ? video.dataset.videoM : video.dataset.videoD;
        if (!fuente) return;

        var reproducir = function () {
            var promesa = video.play();
            if (promesa && promesa.catch) promesa.catch(function () { });
        };

        video.addEventListener('playing', function () {
            hero.classList.add('con-video');
        });

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entradas) {
                if (entradas[0].isIntersecting) reproducir();
                else video.pause();
            }, { threshold: 0.15 }).observe(hero);
        }

        video.src = fuente;
        reproducir();
    }

    /* Carrusel de fondo de "Un recorrido por la historia del tango".
       Cada foto se descarga recién antes de mostrarse. Avanza solo cuando la
       sección está en pantalla y la pestaña visible; con movimiento reducido
       queda fija en la primera foto. */
    function iniciarCarrusel() {
        var contenedor = document.querySelector('[data-carrusel]');
        var seccion = contenedor && contenedor.closest('section');
        var fotos = contenedor ? contenedor.querySelectorAll('.historia__foto') : [];
        if (fotos.length < 2 || reducirMovimiento.matches) return;

        var intervalo = parseFloat(getComputedStyle(seccion).getPropertyValue('--intervalo')) * 1000 || 7000;
        var actual = 0;
        var visible = false;
        var reloj = null;

        var cargar = function (i) {
            var foto = fotos[i];
            foto.querySelectorAll('[data-srcset]').forEach(function (el) {
                el.setAttribute('srcset', el.getAttribute('data-srcset'));
                el.removeAttribute('data-srcset');
            });
            var img = foto.querySelector('img');
            if (img.hasAttribute('data-src')) {
                img.setAttribute('src', img.getAttribute('data-src'));
                img.removeAttribute('data-src');
            }
            return img;
        };

        var programar = function () {
            clearTimeout(reloj);
            if (!visible || document.hidden) return;
            reloj = setTimeout(function () { mostrar((actual + 1) % fotos.length); }, intervalo);
        };

        var mostrar = function (i) {
            var img = cargar(i);
            var cambiar = function () {
                var saliente = fotos[actual];
                saliente.classList.remove('es-activa');
                saliente.classList.add('es-saliente');
                saliente.setAttribute('aria-hidden', 'true');
                setTimeout(function () { saliente.classList.remove('es-saliente'); }, 1900);
                fotos[i].classList.add('es-activa');
                fotos[i].removeAttribute('aria-hidden');
                actual = i;
                cargar((i + 1) % fotos.length);
                programar();
            };
            if (img.complete && img.naturalWidth) cambiar();
            else {
                img.addEventListener('load', cambiar, { once: true });
                img.addEventListener('error', cambiar, { once: true });
            }
        };

        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entradas) {
                visible = entradas[0].isIntersecting;
                if (visible) cargar((actual + 1) % fotos.length);
                programar();
            }, { threshold: 0.25 }).observe(seccion);
        } else {
            visible = true;
            programar();
        }

        document.addEventListener('visibilitychange', programar);
    }

    /* Tanguito: botón propio que abre el chat de Cliengo.
       - Cliengo se descarga después de que carga la página (no frena la Home).
       - Al estar listo se oculta su barra genérica: el único acceso es este botón.
       - Si se toca antes de que esté listo, se carga en el momento y se abre solo.
       - Si Cliengo no responde, el enlace sigue llevando a WhatsApp.
       - Globo de bienvenida una vez por sesión, como el saludo que tenía el bot. */
    function iniciarTanguito() {
        var raiz = document.querySelector('[data-tanguito]');
        if (!raiz) return;
        var globo = raiz.querySelector('[data-tanguito-globo]');
        var cargado = false;
        var abrirAlEstarListo = false;
        var respaldo = null;

        var listo = function () {
            return !!(window.Cliengo && typeof window.Cliengo.isReady === 'function' && window.Cliengo.isReady());
        };

        var alEstarListo = function () {
            try { window.Cliengo.hideLauncher(); } catch (e) { }
            document.body.classList.add('tanguito-listo');
            raiz.classList.remove('esta-cargando');
            if (abrirAlEstarListo) {
                abrirAlEstarListo = false;
                clearTimeout(respaldo);
                window.Cliengo.open();
            }
        };

        var cargar = function () {
            if (cargado) return;
            cargado = true;
            var script = document.createElement('script');
            script.src = raiz.dataset.src;
            script.async = true;
            document.body.appendChild(script);
            var intentos = 0;
            var espera = setInterval(function () {
                intentos++;
                if (listo()) {
                    clearInterval(espera);
                    alEstarListo();
                } else if (intentos > 200) {
                    clearInterval(espera);
                }
            }, 150);
        };

        var ocultarGlobo = function () {
            if (globo) globo.hidden = true;
            try { sessionStorage.setItem('tanguito-globo', '1'); } catch (e) { }
        };

        document.querySelectorAll('[data-abrir-tanguito]').forEach(function (disparador) {
            disparador.addEventListener('click', function (e) {
                ocultarGlobo();
                if (listo()) {
                    e.preventDefault();
                    window.Cliengo.open();
                    return;
                }
                // Todavía no cargó: se abre apenas esté. Si en 8 s no responde, WhatsApp.
                var enlace = disparador.getAttribute('href') || raiz.querySelector('a[href]').getAttribute('href');
                e.preventDefault();
                abrirAlEstarListo = true;
                raiz.classList.add('esta-cargando');
                cargar();
                clearTimeout(respaldo);
                respaldo = setTimeout(function () {
                    if (!abrirAlEstarListo) return;
                    abrirAlEstarListo = false;
                    raiz.classList.remove('esta-cargando');
                    window.open(enlace, '_blank', 'noopener');
                }, 8000);
            });
        });

        var cerrarGlobo = raiz.querySelector('[data-tanguito-cerrar-globo]');
        if (cerrarGlobo) cerrarGlobo.addEventListener('click', ocultarGlobo);

        alCargar(function () {
            var iniciar = function () { cargar(); };
            if ('requestIdleCallback' in window) requestIdleCallback(iniciar, { timeout: 3000 });
            else setTimeout(iniciar, 2000);

            // El globo aparece a los 9 s, pero recién cuando ya se bajó más allá del
            // hero: así nunca tapa el botón principal de compra.
            var yaVisto = false;
            try { yaVisto = sessionStorage.getItem('tanguito-globo') === '1'; } catch (e) { }
            if (globo && !yaVisto) {
                var mostrarGlobo = function () {
                    if (window.scrollY < window.innerHeight * 0.6) return false;
                    if (document.body.classList.contains('menu-abierto')) return false;
                    window.removeEventListener('scroll', alBajar);
                    globo.hidden = false;
                    setTimeout(ocultarGlobo, 12000);
                    return true;
                };
                var alBajar = function () { mostrarGlobo(); };
                setTimeout(function () {
                    if (!mostrarGlobo()) window.addEventListener('scroll', alBajar, { passive: true });
                }, 9000);
            }
        });
    }

    /* Aparición de bloques al hacer scroll */
    function iniciarRevelado() {
        var elementos = document.querySelectorAll('[data-revelar]');
        if (!elementos.length) return;
        if (reducirMovimiento.matches || !('IntersectionObserver' in window)) {
            elementos.forEach(function (el) { el.classList.add('es-visible'); });
            return;
        }
        var observador = new IntersectionObserver(function (entradas) {
            entradas.forEach(function (entrada) {
                if (entrada.isIntersecting) {
                    entrada.target.classList.add('es-visible');
                    observador.unobserve(entrada.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
        elementos.forEach(function (el) { observador.observe(el); });
    }

    /* Telón: la caída del paño recogido depende de la proporción del hero, así
       que el abanico de cada pliegue (--t arriba, --b abajo) se calcula con las
       medidas reales. Al terminar se marca el hero para liberar las capas de GPU. */
    function iniciarTelon() {
        var hero = document.querySelector('[data-hero]');
        var ultimo = hero && hero.querySelector('.telon-principal .pliegue');
        if (!ultimo) return;

        var medir = function () {
            var caja = hero.getBoundingClientRect();
            if (!caja.width || !caja.height) return;
            var pliegue = caja.width * 0.505 / 12;
            hero.style.setProperty('--t', (0.55 * pliegue / (0.58 * caja.height)).toFixed(4));
            hero.style.setProperty('--b', (0.35 * pliegue / (0.42 * caja.height)).toFixed(4));
        };
        medir();
        var espera;
        window.addEventListener('resize', function () {
            clearTimeout(espera);
            espera = setTimeout(medir, 150);
        });

        var abrir = function () { hero.classList.add('telon-abierto'); };
        ultimo.addEventListener('animationend', function (e) {
            if (e.animationName === 'recoger') abrir();
        });
        // Respaldo por si el navegador no dispara animationend (pestaña en segundo plano)
        setTimeout(abrir, 6000);
    }

    function alCargar(fn) {
        if (document.readyState === 'complete') setTimeout(fn, 200);
        else window.addEventListener('load', function () { setTimeout(fn, 200); });
    }

    iniciarCabecera();
    iniciarTelon();
    iniciarMenu();
    iniciarIdioma();
    iniciarRevelado();
    iniciarCarrusel();
    iniciarTanguito();
    alCargar(iniciarVideo);
})();
