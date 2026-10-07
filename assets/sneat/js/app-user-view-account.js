$(function () {
    "use strict";
    var e = $(".datatable-project"),
        t = $(".datatable-invoice");
    e.length &&
        e.DataTable({
            ajax: window.PathsDinamicos.cursosColaborador + window.colaborador_idp,
            columns: [{ data: "cursoNombre" }, { data: "fechaLegible" }, { data: "calificacion" }],
            columnDefs: [
                {
                    targets: 2,
                    render: function (e, t, a, s) {
                        var n,
                            l = a.calificacion,
                            p = parseFloat(a.calificacion), w=(p*10)+'%';
                        switch (!0) {
                            case p < 6:
                                n = "bg-danger";
                                break;
                            case p < 8:
                                n = "bg-warning";
                                break;
                            case p <= 10:
                                n = "bg-success";
                        }
                        return (
                            '<div class="d-flex flex-column"><small class="mb-1">' +
                            l +
                            '</small><div class="progress w-100 me-3" style="height: 6px;"><div class="progress-bar ' +
                            n +
                            '" style="width: ' +
                            w +
                            '" aria-valuenow="' +
                            w +
                            '" aria-valuemin="0" aria-valuemax="100"></div></div></div>'
                        );
                    },
                }
            ],
            order: [[1, "desc"]],
            dom:
                '<"d-flex justify-content-between align-items-center flex-column flex-sm-row mx-4 row"<"col-sm-4 col-12 d-flex align-items-center justify-content-sm-start justify-content-center"l><"col-sm-8 col-12 d-flex align-items-center justify-content-sm-end justify-content-center"f>>t<"d-flex justify-content-between mx-4 row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
            displayLength: 7,
            lengthMenu: [7, 10, 25, 50, 75, 100],
            language: {
                url: '/assets/sneat/vendor/libs/datatables-bs5/es-ES.json',
            },
            responsive: {
                details: {
                    display: $.fn.dataTable.Responsive.display.modal({
                        header: function (e) {
                            return "Details of " + e.data().full_name;
                        },
                    }),
                    type: "column",
                    renderer: function (e, t, a) {
                        a = $.map(a, function (e, t) {
                            return "" !== e.title ? '<tr data-dt-row="' + e.rowIndex + '" data-dt-column="' + e.columnIndex + '"><td>' + e.title + ":</td> <td>" + e.data + "</td></tr>" : "";
                        }).join("");
                        return !!a && $('<table class="table"/><tbody />').append(a);
                    },
                },
            },
        }),

        setTimeout(() => {
            $(".dataTables_filter .form-control").removeClass("form-control-sm"), $(".dataTables_length .form-select").removeClass("form-select-sm");
        }, 300);
});
