$(function () {
    if (typeof window['initSeccion'] == 'function') {
        window.initSeccion();
    }
    $modalPopup = $('#modalPopup');
    if ($modalPopup.length > 0) {
        $modalPopup.modal('show');
    }
});
function oldlPushForm(e, j) {
    if (j.error == 0) {
        dataLayer.push({ 'event': 'form_eventos' });
        console.log("Formulario exitoso");
    }
}
document.querySelectorAll('.bgVaridad').forEach(el => {
    el.style.setProperty('--bg-sm', `url(${el.dataset.bgSm})`);
    el.style.setProperty('--bg-lg', `url(${el.dataset.bgLg})`);
});

document.querySelectorAll('.bg-variable').forEach(el => {
    el.style.setProperty('--bg-sm', `url(${el.dataset.bgSm})`);
    el.style.setProperty('--bg-lg', `url(${el.dataset.bgLg})`);
});