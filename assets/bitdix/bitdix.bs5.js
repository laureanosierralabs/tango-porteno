function programarSubida(e) {
	e
		.find('input[type="file"]')
		.each(
			function () {
				var base = $('[data-base]').attr('data-base');
				if (base == undefined)
					base = '/';
				var t = $(this);
				if (!t.parent().hasClass('fileinput-button')) {
					t.parent().addClass('fileinput-button');
				}
				var c = t.closest('.card');
				var boton = t.parent();
				boton
					.after('<div class="progress attach-progress-wrapper" style="display:none">'
						+ '<div class="attach-bar-progress progress-bar progress-bar-success progress-bar progress-bar-striped progress-bar-animated" style="width:0%;"></div>'
						+ '</div>' + '<div class="attach-msj attach-fail adjunto" style="display: none">' + '<div class="attach-msj-field">'
						+ 'El archivo excede el tamaÃ±o permitido' + '</div>' + '</div>');
				var laImagen = c.find('img');
				if (laImagen.length == 0) {
					laImagen = c.find('img[data-imagen="' + t.attr('data-campo') + '"]');
				}
				laImagen.after('<div class="cargandoSubida"><i class="fas fa-spinner fa-spin"></i></div>');
				var elementos = {
					input: c.find('input[type="hidden"]'),
					imagen: laImagen,
					miniatura: laImagen.next('.cargandoSubida'),
					link: boton.closest('.card').find('a[data-raiz]'),
					tipo: t.attr('data-tipo'),
					callback: t.attr('data-callback'),
					contenedorProgreso: boton.siblings('.progress'),
					barraProgreso: boton.siblings('.progress').children('.progress-bar'),
					contenedorError: boton.siblings('.attach-fail'),
					errorTexto: boton.siblings('.attach-fail').children('div'),
					multiple: t.attr('data-multiple') == '1',
					preview: t.attr('data-preview'),
					agregados: boton.siblings('ul.agregados'),
					imagenes: t.find('[data-imagenes]'),
					boton: boton,
					limpiar: c.find('[data-adjunto-limpiar="' + t.attr('data-campo') + '"]'),
					cropear: c.find('[data-cropper="' + t.attr('data-campo') + '"]'),
					camara: c.find('[data-camara="' + t.attr('data-campo') + '"]'),
					bloque: boton.closest('[data-tipo]'),
				};
				if (elementos.multiple && elementos.agregados.length == 0)
					elementos.agregados = boton.closest('ul.agregados');
				if (elementos.bloque.find('[data-imagenes]').length > 0) {
					elementos.agregados = elementos.bloque.find('[data-imagenes]');
					elementos.modelo = elementos.agregados.find('.d-none');
				}
				elementos.agregados.on('click', 'a:has(i.fa-times)', function (et) {
					et.preventDefault();
					$(this).closest('li').remove();
					if (elementos.modelo != undefined)
						$(this).closest('.card').parent().remove();
				});
				elementos.limpiar.on('click', function (et) {
					et.preventDefault();
					elementos.input.val('');
					elementos.imagen.attr('src', '');
				});
				elementos.camara.on('click', function (et) {
					et.preventDefault();
					$('#modalCamara').modal('show');
					iniciarCamara();
				});
				if (elementos.cropear.length > 0 && $.fn.cropper) {
					elementos.cropear.on('click', function (et) {
						et.preventDefault();
						window.imagenCropeada = {};
						var campo = $(this).attr('data-cropper');
						var alto = $(this).attr('data-cropper-alto');
						$('#modalCropper').modal('show');
						cargar(true);
						var orig = $('img[data-id="imageCropper"]');
						orig.siblings().remove();
						var clon = orig.clone();
						clon.attr('id', orig.attr('data-id')).show().removeAttr('data-id');
						clon.attr('src', clon.attr('data-minisize') + $('[name="' + campo + '"]').val());
						orig.after(clon);
						setTimeout(function () {
							var $image = $('#imageCropper');
							$image.cropper({
								aspectRatio: 4 / 3,
								crop: function (event) {
									window.imagenCropeada = {
										campo: campo,
										alto: alto,
										detalle: event.detail,
										imagen: $('[name="' + campo + '"]').val()
									}
								}
							});
							var cropper = $image.data('cropper');
							cargar(false);
						}, 500)
					});
				}
				'use strict';
				t
					.fileupload(
						{
							url: base + 'api/subir/' + elementos.tipo,
							dataType: 'json',
							limitMultiFileUploadSize: 2000000,
							done: function (e, data) {
								if (data.result.subida.name) {
									if (elementos.callback != '') {
										if (typeof window[elementos.callback] == 'function')
											window[elementos.callback](data.result);
									}
									if (elementos.multiple) {
										if (elementos.preview == 'img') {
											var clone = elementos.modelo.clone();
											clone.removeClass('d-none');
											clone.find('img').attr('src', clone.find('img').attr('data-src') + data.result.subida.name);
											clone.find('input').val(data.result.subida.name).attr('name',
												clone.find('input').attr('data-nombre'));
											if (elementos.bloque.closest('.subform').length > 0) {
												var name = clone.find('input').attr('data-nombre');
												if (name.indexOf('hijo-') < 0)
													clone.find('input').attr(
														'name',
														name.replace('[][]', '['
															+ (elementos.bloque.closest('.subform').siblings().not(
																':has([name*="hijo-"])').length - 2) + '][]'));
												else
													clone.find('input').attr('name', name);
											}
											elementos.agregados.append(clone);
										} else {
											elementos.agregados
												.append('<li><a href="#"><i class="fa fa-times"></i></a>&nbsp;<a target="_blank" href="'
													+ data.result.link + '">' + data.result.subida.original + '</a></li>');
										}
										elementos.agregados.children('li:last').append(
											elementos.input.clone().attr('name', elementos.input.attr('data-nombre')).val(data.result.aid));
									} else {
										console.log(elementos.input.length);
										elementos.input.val(data.result.subida.name);
										if (elementos.imagen[0] != undefined)
											elementos.imagen[0].onload = function () {
												elementos.miniatura.fadeOut();
											}
										else {
											elementos.link.attr('href', elementos.link.attr('data-raiz') + data.result.subida.name);
										}
										elementos.miniatura.fadeIn(function () {

											elementos.imagen.attr('src', base + 'mini/' + elementos.imagen.attr('data-etiqueta') + '/'
												+ data.result.subida.name);

											elementos.link.attr('href', elementos.link.attr('data-raiz') + data.result.subida.name);
										});
									}
								}
								elementos.contenedorProgreso.hide();
								elementos.boton.show();
								elementos.barraProgreso.css('width', '0%');
							},
							progressall: function (e, data) {
								var progress = parseInt(data.loaded / data.total * 100, 10);
								elementos.barraProgreso.css('width', progress + '%');
							},
							add: function (e, data) {
								elementos.contenedorError.hide();
								if (data.files[0].size > 16 * 1024 * 1024) {
									elementos.errorTexto
										.text('El archivo excede el mÃ¡ximo permitido de 16MB. Intenta subir un archivo mÃ¡s liviano.');
									elementos.contenedorError.show();
									return;
								}
								var nombre = data.files[0].name.split('.');
								switch (t.attr('data-tipo')) {
									case 'imagen':
										if (nombre[nombre.length - 1] != 'jpg' && nombre[nombre.length - 1] != 'jpeg'
											&& nombre[nombre.length - 1] != 'png') {
											elementos.errorTexto.text('El tipo de archivo no estÃ¡ permitido');
											elementos.contenedorError.show();
											return;
										}
										break;
									case 'texto':
										if (nombre[nombre.length - 1] != 'doc' && nombre[nombre.length - 1] != 'docx'
											&& nombre[nombre.length - 1] != 'pdf') {
											elementos.errorTexto.text('El tipo de archivo no estÃ¡ permitido');
											elementos.contenedorError.show();
											return;
										}
										break;
								}
								elementos.boton.hide();
								data.submit();
								elementos.barraProgreso.css('width', '0%');
								elementos.contenedorProgreso.show();
							}
						}).prop('disabled', !$.support.fileInput).parent().addClass($.support.fileInput ? undefined : 'disabled');
			});
}
function uploadImage(image, elemento) {
	cargar(true);
	var data = new FormData();
	data.append("files[]", image);
	$.ajax({
		url: '/api/subir/adjunto',
		cache: false,
		contentType: false,
		processData: false,
		data: data,
		type: "post",
		success: function (json) {
			cargar(false);
			if (json.tipo == 'imagen') {
				var image = $('<img>').attr('src', json.link);
				$('#' + elemento).summernote("insertNode", image[0]);
			} else {
				var image = $('<a>').attr('href', json.link).text(json.subida.original);
				$('#' + elemento).summernote("insertNode", image[0]);
			}
		},
		error: function (data) {
			console.log(data);
			cargar(false);
		}
	});
}
(function ($) {
	$.fn.bitdix = function (accion, opciones) {
		$(this)
			.each(
				function () {
					switch (accion) {
						case 'formulario':
							var e = $(this);
							var opcions = $.extend({
								url: e.is('[data-bd-url]') ? e.attr('data-bd-url') : e.attr('action'),
								boton: e.find('[type="submit"]'),
								dataType: 'json',
								type: 'post',
								exito: function (e, json) {
								},
								error: function (mensaje) {
								},
								preparar: function (e) {
									return true;
								},
								cargar: true,
								cargarLocal: null,
								reset: false,
								submitOnChangeAll: false,
								onChangeEachInmediato: function (e, t) {
								},
								onChangeEach: function (e, t) {
								},
								cerrarManual: false,
								bearer: null,
								dataAdicional: null
							}, opciones);
							if (!opcions.cargar) {
								opcions.boton.after('<i class="fa fas fa-spinner fa-spin sombra"></i>');
								opcions.cargarLocal = opcions.boton.siblings('.fa-spin');
								opcions.cargarLocal.hide();
							}
							if (e.attr('data-bd-form-reset')=='true') {
								opcions.reset=true;
							}
							e.submit(function (ev) {
								ev.preventDefault();
								if (estaCargando() || opcions.boton.hasClass('disabled'))
									return;
								if ($.fn.validate) {
									e.validate();
								}
								if (opcions.cargar) {
									cargar(true);
								}
								opcions.boton.fadeOut(function () {
									if (opcions.cargar) {
										postearForm(e, opcions);
									} else {
										opcions.cargarLocal.fadeIn(function () {
											postearForm(e, opcions);
										});
									}
								});
							});
							if (!opcions.boton.is('[type="submit"]') || !e.find(opcions.boton).length > 0) {
								opcions.boton.click(function (ev) {
									ev.preventDefault();
									e.submit();
								});
							}
							e.on('keydown', 'textarea[data-tipo="simple"],input,select', function (ev) {
								if (ev.which == 13) {
									ev.preventDefault();
									e.submit();
								}
							});
							window.uploadCargado = false;
							if (window.uploadCargado === false && $('input[type="file"]').length > 0) {
								var base = $('[data-base]').attr('data-base');
								if (base == undefined)
									base = '/';
								$("head").append(
									"<link rel='stylesheet' type='text/css' href='" + base + "plugins/bitdix/subir.css?v=" + (new Date().getTime())
									+ "' />");
								$.getScript("" + base + "plugins/bitdix/subir.js?v=" + (new Date().getTime())).done(function (script, textStatus) {
									window.uploadCargado = true;
									programarSubida(e);
								});
							}
							if (opcions.submitOnChangeAll) {
								e.attr('data-autosubmit', 0);
								e.on('change', 'textarea,input,select', function (ev) {
									clearTimeout(window.bitdixAutoSubmit);
									window.bitdixAutoSubmit = setTimeout(function () {
										e.attr('data-autosubmit', 1);
										e.submit();
									}, 500);
								});
							}
							e.on('change', 'textarea,input,select', function (ev) {
								clearTimeout(window.bitdixAutoChangeAll);
								var t = $(this);
								window.bitdixAutoChangeAll = setTimeout(function () {
									opcions.onChangeEach(e, t);
								}, 500);
								opcions.onChangeEachInmediato(e, t);
							});
							break;
						case 'ajaxLink':
							accion.preventDefault();
							var a = $(this);
							if (a.is('[disabled]')) {
								return;
							}
							cargar(true);
							var delay = 0;
							if ($(this).attr('data-delay') != '') {
								delay = parseInt($(this).attr('data-delay'));
							}
							setTimeout(function () {
								$.ajax({
									url: a.attr('href'),
									dataType: 'json',
								}).done(function (json) {
									revisarJson(a, json);
									if (json.refrescarTabla) {
										$('#tabla').bitdix('tablaAjax');
									}
									var callback = a.attr('data-callback');
									if (typeof window[callback] == 'function')
										window[callback](a, json);
								}).always(function () {
									cargar(false);
								});
							}, delay);
							break;
					}
				});
		return this;
	};
}(jQuery));
function guidGenerator() {
	var S4 = function () {
		return (((1 + Math.random()) * 0x10000) | 0).toString(16).substring(1);
	};
	var nuevo = '';
	do {
		nuevo = (S4() + S4() + "-" + S4() + "-" + S4() + "-" + S4() + "-" + S4() + S4() + S4());
	} while ($('#' + nuevo).length > 0);
	return nuevo;
}
function scrollQuien(selector) {
	var e = $(selector);
	if (e.length == 0) {
		return;
	}
	var offset = e.offset();
	$("html, body").animate({
		scrollTop: offset.top + "px"
	});
}
window.cargando = false;
function estaCargando() {
	return window.cargando === true;
}
function cargar(que) {
	if ($('#cargando').length == 0) {
		return;
	}
	if (que === true) {
		$('#cargando').fadeIn();
		window.cargando = true;
	} else {
		if (window.quitarModal) {
			$('#cargando').fadeOut(function () {
				window.cargando = false;
			});
		}
	}
}
function eliminarErrores(form, callback) {
	if (!$('#modalMensaje').is('.modal')) {
		$('#modalMensaje').addClass('d-none');
	}
	form.find('.is-invalid').removeClass('is-invalid');
	if (form.find('.invalid-feedback').length == 0) {
		callback();
		return;
	}
	form.find('.invalid-feedback').fadeOut(function () {
		$(this).remove();
		if (form.find('.invalid-feedback').length == 0) {
			callback();
		}
	});
}
function eliminarError(form, name) {
	form.find('[name="' + name + '"]').removeClass('is-invalid').next('.invalid-feedback').fadeOut(function () {
		$(this).remove();
	}).closest('form-group').removeClass('has-error');
}
function agregarErrores(form, json) {
	var k = 0;
	for (x in json.errores) {
		if (k == 0 && !form.find('[name="' + x + '"]').parent().isInViewport()) {
			scrollQuien('[name="' + x + '"]');
			k++;
		}
		if ((typeof json.errores[x]) == 'object') {
			for (y in json.errores[x]) {
				for (z in json.errores[x][y]) {
					var s = '[name="' + x + '[' + z + '][]"]:eq(' + y + ')';
					agregarError(form, s, json.errores[x][y][z], json);
				}
			}
		}
		else {
			var s = '[name="' + x + '"]';
			agregarError(form, s, json.errores[x], json);
		}
	}
}
function agregarError(form, selector, elMensaje) {
	var feele = form.find(selector).addClass('is-invalid');
	if (feele.parent().hasClass('input-group')) {
		feele = feele.parent();
	}
	feele.after('<div class="invalid-feedback">' + elMensaje + '</div>').next('.invalid-feedback').fadeIn();
}
function mensaje(texto, callback, icono) {
	if ((typeof texto) == 'object') {
		if (texto['icono'] != undefined) {
			icono = texto.icono;
		}
		texto = texto.mensaje;
	}
	icono = icono || 'fa-check';
	callback = callback || function () {
	};
	if ($('#modalMensaje').length == 0) {
		$('body').append(
			'<div class="modal fade" id="modalMensaje" tabindex="-1" role="dialog" aria-labelledby="modalMensaje" aria-hidden="true">'
			+ '<div class="modal-dialog"><div class="modal-content">'
			+ '<div class="modal-header"><h5 class="modal-title" id="modalBasesLabel">&nbsp;</h5>'
			+ '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>'
			+ '<div class="modal-body text-center"><i class="fa fas fa-nico fa-3x"></i><br /><h3 class="mt-3"></h3></div></div></div></div>');
	}
	if ($('#modalMensaje').is('.modal')) {
		$('#modalMensaje .fa-nico').addClass(icono);
		$('#modalMensaje h3').text(texto);
		$('#modalMensaje').on('hidden.bs.modal', function (e) {
			$('#modalMensaje .fa-nico').removeClass(icono);
		})
		$('#modalMensaje').modal('show');
	} else {
		$('#modalMensajeTexto').text(texto);
		$('#modalMensaje').removeClass('d-none');
	}
}
function revisarJson(elemento, json) {
	window.quitarModal = true;
	if (json == null || json == undefined)
		return;
	if (typeof json.sql != 'undefined') {
		console.log(json.sql)
	}
	if (json.errores) {
		agregarErrores(elemento, json);
	}
	if (json.debug) {
		console.log(json.mensaje);
		console.log(json);
	}
	if (json.redireccion) {
		window.quitarModal = false;
	}
	if (json.errMensaje) {
		if (json.icono)
			window.icono = json.icono;
		mensaje(json.errMensaje, function () {
		}, json.icono);
	}
	if (json.toast) {
		$.toast(json.toast);
	}
	if (json.redireccion) {
		setTimeout(function () {
			window.location = json.redireccion
		}, 1000);
	}
	if (json.error == 0) {
		// if (elemento.is('form'))
		// elemento.reset();
		return true;
	}
}
function postearForm(e, opcions) {
	opcions.boton.addClass('disabled');
	if (opcions.bearer != null) {
		var bearer = opcions.bearer;
		if (typeof opcions.bearer == 'function') {
			bearer = opcions.bearer();
		}
		opcions.headers = {
			"Authorization": "Bearer " + bearer,
			"cache-control": "no-cache"
		};
	}
	eliminarErrores(e, function () {
		var ok = opcions.preparar(e);
		if (!ok) {
			opcions.boton.removeClass('disabled');
			if (!opcions.cargar) {
				opcions.cargarLocal.hide();
			} else {
				cargar(false);
			}
			opcions.boton.fadeIn();
			return;
		}
		setTimeout(function () {
			opcions.data = e.serialize();
			if (opcions.dataAdicional != null)
				opcions.data = opcions.data + '&adicional=' + encodeURIComponent(JSON.stringify(window[opcions.dataAdicional]));
			$.ajax(opcions).done(
				function (json) {
					if (!opcions.cargar) {
						if (json.error == 0) {
							delete json.mensaje;
							opcions.cargarLocal.toggleClass('fa-spinner').toggleClass('fa-spin').toggleClass((json.error == 0) ? 'fa-check' : 'fa-times');
						}
					}
					revisarJson(e, json);
					if (json.error == 0 && opcions.reset) {
						e[0].reset();
						e.find('img[data-etiqueta]').each(function () {
							$(this).attr('src', $(this).attr('data-base') + 'mini/' + $(this).attr('data-etiqueta') + '/');
						});
					}
					opcions.exito(e, json);
					if (opcions.submitOnChangeAll) {
						if (e.attr('data-autosubmit') == 1) {

						}
						e.attr('data-autosubmit', 0);
					}
					var callback = e.attr('data-callback');
					if (typeof window[callback] == 'function')
						window[callback](e, json);
				}).fail(function (xhr, status, errorThrown) {
				}).always(function (xhr, status) {
					opcions.boton.removeClass('disabled');
					if (!(xhr.redireccion)) {
						if (opcions.cargar) {
							cargar(false);
							opcions.boton.fadeIn();
						} else {
							setTimeout(function () {
								opcions.cargarLocal.fadeOut(function () {
									opcions.cargarLocal.toggleClass('fa-spinner').toggleClass('fa-spin').toggleClass((xhr.error == 0) ? 'fa-check' : 'fa-times');
									opcions.boton.fadeIn();
								});
							}, 500);
						}
					}
				});
		}, window.tiempos);
	});
}
$.fn.isInViewport = function () {
	var element = $(this);
	if (element.length == 0) {
		return;
	}
	var elementTop = element.offset().top;
	var elementBottom = elementTop + $(this).outerHeight();

	var viewportTop = $(window).scrollTop();
	var viewportBottom = viewportTop + $(window).height();

	return elementBottom > viewportTop && elementTop < viewportBottom;
};
$(function () {
	$('form[data-bitdix="formulario"]').each(function () {
		$(this).bitdix('formulario');
	});
	$('body').on('click', '[data-bitdix="ajaxLink"]', function (e) {
		e.preventDefault();
		var a = $(this);
		cargar(true);
		$.ajax({
			url: a.attr('href'),
			dataType: 'json',
		}).done(function (json) {
			revisarJson(a, json);
			if (json.refrescarTabla) {
				$('#tabla').bitdix('tablaAjax');
			}
			var callback = a.attr('data-callback');
			if (typeof window[callback] == 'function')
				window[callback](a, json);
		}).always(function () {
			cargar(false);
		});
	});
});
