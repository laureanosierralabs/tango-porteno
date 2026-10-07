var quilljss = {};

function abrirEditorQuill() {
    if (quilljss) {
        quilljss = {};
    }

    $('[data-bd="quill"]').each(function () {
        var id = $(this).attr('id');

        const container = document.getElementById(id);
        container.innerHTML = '<div id="editorQuill-' + id + '"></div>';

        quilljss[id] = new Quill('#editorQuill-' + id, { theme: 'snow' });

        var popu = $(this).attr('data-bd-popular');
        var popuEl = $('[name="' + popu + '"]');

        // Guardar cambios
        quilljss[id].on('text-change', (delta, oldDelta, source) => {
            if (source === 'user') {
                popuEl.val(quilljss[id].root.innerHTML);
            }
        });

        // Cargar contenido inicial desde BD con formato
        if (popuEl.length > 0) {
            quilljss[id].clipboard.dangerouslyPasteHTML(popuEl.val());
        }
        
        // Forzar que todo pegado del usuario sea texto plano
        quilljss[id].clipboard.addMatcher(Node.ELEMENT_NODE, function (node, delta) {
            // Sobrescribe todo para que solo sea texto sin atributos
            delta.ops = delta.ops.map(op => ({ insert: op.insert }));
            return delta;
        });

    });
}
