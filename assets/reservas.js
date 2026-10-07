
function initSeccion() {
    $('[data-bd-target]').click(function (e) {
        e.preventDefault();
        mostrarTab($(this).attr('data-bd-target'));
    });
    mostrarTab('0');
    iniciarPaso0();
    iniciarPaso1();
    iniciarPaso2();
    iniciarPaso3();
}
function mostrarTab(indice) {
    $('[data-bd-paso][data-bd-paso!="' + indice + '"]').addClass('d-none');
    $('[data-bd-paso="' + indice + '"]').removeClass('d-none');
    resumir();
}
function iniciarPaso0() {
    $('[data-bd-click]').click(function (e) {
        e.preventDefault();
        var key = $(this).attr('data-bd-click').split('-');
        cambiarCantidad(key[0], key[1] == 'plus');
    });
}
function cambiarCantidad(que, plus) {
    var ele = $('[name="' + que + '"]');
    var val = parseInt(ele.val());
    if (plus) {
        val++;
    }
    else {
        val--;
    }
    if (val < 0) {
        val = 0;
    }
    ele.val(val);
    $('[data-bd-texto="' + que + '"]').text(val);
    resumir();
}
function iniciarPaso2() {
    $('[data-bd-quiero]').click(function (e) {
        e.preventDefault();
        $('[name="turno"]').val($(this).attr('data-bd-quiero'));
        $('[name="producto"] option').remove();
        var turno = window.fechasShow[$('[name="fecha"]').val()][$('[name="turno"]').val()];
        for (p in turno) {
            $('[name="producto"]').append('<option>' + turno[p] + '</option>');
        }
        mostrarTab(3);
    });
}
function addStyle(styleString) {
    //console.log(styleString);
    const style = document.createElement('style');
    style.textContent = styleString;
    document.head.append(style);
}
function iniciarPaso1() {
    for (x in window.fechasShow) {
        var d = new Date(x);
        for (q in window.fechasShow[x]) {
            switch (q) {
                case 'almuerzo':
                    addStyle(`[data-date="` + d.getTime() + `"]:before {
                        position: absolute; 
                        top: 1px;
                        left: 1px;
                        content: url('/assets/img/icon_almuerzo_show-sm.png');
                    }`);
                    break;
                case 'cena':
                    addStyle(`[data-date="` + d.getTime() + `"]:after {
                        position: absolute; 
                        top: 1px;
                        right: 1px;
                        content: url('/assets/img/icon_cena_show-sm.png');
                    }`);
                    break;
            }
        }
    }
    $("#datepicker").datepicker({
        format: 'yyyy-mm-dd',
        language: "es"
    })
        .on('changeDate', function (e) {
            var fecha = e.date.toISOString().split('T')[0];
            $('[data-bd-hay]').addClass('d-none');
            $('[name="turno"]').val('');
            if (window.fechasShow[fecha] != undefined) {
                for (q in window.fechasShow[fecha]) {
                    $('[data-bd-hay="' + q + '"]').removeClass('d-none');
                }
                $('[name="fecha"]').val(fecha);
            }
            else {
                $('[name="fecha"]').val('');
            }
            resumir();
        });
}
function iniciarPaso3() {
    $('[name="producto"]').change(function () {
        mostrarTab('4');
    });
}
function resumir() {
    $('[data-bd-target][data-bd="goon"]').addClass('disabled');
    $('[data-bd="goon"]').filter('[data-bd-target="5"],[data-bd-target="6"],[data-bd-target="7"],[data-bd-target="0"]').removeClass('disabled');
    console.log($('#formReserva').serialize());
    var adultos = $('[name="adultos"]').val();
    var ninios = $('[name="ninios"]').val();
    var bebes = $('[name="bebes"]').val();
    var personas = '';
    if (adultos > 0 && (ninios > 0 || bebes > 0)) {
        personas = (parseInt(adultos) + parseInt(ninios) + parseInt(bebes)) + ' personas';
        $('[data-bd-target="1"]').removeClass('disabled');
    }
    else if (adultos > 0) {
        personas = (adultos) + ' adultos';
        $('[data-bd-target="1"]').removeClass('disabled');
    }
    else if (ninios > 0 || bebes > 0) {
        personas = (parseInt(ninios) + parseInt(bebes)) + ' niños';
        $('[data-bd-target="1"]').removeClass('disabled');
    }
    $('[data-bd-resumen="personas"]').text(personas);
    var fechaE = $('[name="fecha"]').val();
    if (fechaE != '') {
        $('[data-bd-target="2"]').removeClass('disabled');
    }
    var fecha = new Date(fechaE);
    var dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    $('[data-bd-resumen="fecha"]').text(dias[fecha.getDay()] + ' ' + fecha.getDate());
    $('[data-bd-resumen="turno"]').text($('[name="turno"]').val());
}