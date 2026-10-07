// view_item
// add_to_cart
// begin_checkout
// purchase

$(function () {
    $('[data-bd-target="5"]').click(function () {
        verProducto();
    });
    $('[data-bd-target="6"]').click(function () {
        agregarAlCarrito();
    });
    demorarFormulario();
    // TODO: agregar en la confirmación de la compra
    // confirmarCompra('{agregar_transaction_id}');
});
function verProducto() {
    let ev = getEcommerce('view_item');
    tp1lgtmPush(ev);
}
function agregarAlCarrito() {
    let ev = getEcommerce('add_to_cart');
    tp1lgtmPush(ev);
}
function iniciarCompra() {
    let ev = getEcommerce('begin_checkout');
    tp1lgtmPush(ev);
}
function confirmarCompra(trax) {
    let ecom = getEcommerce('purchase');
    ecom.ecommerce.transaction_id = trax;
    tp1lgtmPush(ecom);
    localStorage.removeItem("tp-1l-ecom");
}
function tp1lgtmPush(ev) {
    if (window.dataLayer) {
        window.dataLayer.push(ev);
    }
    else {
        console.log('GTM', ev);
    }
}
function demorarFormulario() {
    $('form#formReserva').submit(function (event) {
        event.preventDefault();
        var form = this;
        iniciarCompra();
        setTimeout(function () {
            form.submit();
        }, 500);
    });
}
function getEcommerce(que) {
    let ecom = localStorage.getItem("tp-1l-ecom");
    if (ecom) {
        return {
            event: que,
            ecommerce: JSON.parse(ecom)
        };
    }
    let personas = $('[data-bd-paso="4"] [data-bd-resumen="personas"]').text();
    let fecha = $('[data-bd-paso="4"] [data-bd-resumen="fecha"]').text();
    let precioFloat = parseFloat($('[data-bd-paso="4"] [data-bd-resumen="precio"]').text().replace('$', ''));
    let id = $('[name="id_producto"]').val();
    let nombreShow = $('[name="nom_producto"]').val();
    ecom = {
        currency: "ARS",
        value: precioFloat,
        items: [
            {
                item_name: nombreShow,
                item_id: id,
                price: precioFloat,
                item_category: "Fecha " + fecha,
                item_variant: personas,
                item_brand: "Tango Porteño"
            }
        ]
    };
    localStorage.setItem("tp-1l-ecom", JSON.stringify(ecom));
    return {
        event: que,
        ecommerce: ecom
    };
}