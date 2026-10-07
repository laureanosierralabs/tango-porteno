"use strict";
$(function () {
    let t, a, n;
    n = (isDarkStyle ? ((t = config.colors_dark.borderColor), (a = config.colors_dark.bodyBg), config.colors_dark) : ((t = config.colors.borderColor), (a = config.colors.bodyBg), config.colors)).headingColor;
    var e,
        s = $(".datatables-users"),
        o = $(".select2"),
        r = window.PathsDinamicos.raizPanel + "colaborador",
        l = { 0: { clase: 'bg-label-dark' }, 1: { clase: 'bg-label-warning' }, 2: { clase: 'bg-label-success' }, 3: { clase: 'bg-label-danger' } };
    o.length && (o = o).wrap('<div class="position-relative"></div>').select2({ placeholder: "Select Country", dropdownParent: o.parent() }),
        s.length &&
        (e = s.DataTable({
            ajax: window.PathsDinamicos.empleadosJson,
            columns: [{ data: "" }, { data: "full_name" }, { data: "role" }, { data: "current_plan" }, { data: "billing" }, { data: "aprom" }, { data: "dai" }, { data: "btos" }, { data: "estado" }, { data: "action" }],
            columnDefs: [
                {
                    className: "control",
                    searchable: !1,
                    orderable: !1,
                    responsivePriority: 2,
                    targets: 0,
                    render: function (e, t, a, n) {
                        return "";
                    },
                },
                {
                    targets: 1,
                    responsivePriority: 4,
                    render: function (e, t, a, n) {
                        var s = a.full_name,
                            o = a.username,
                            l = a.avatar,
                            id = a.id;
                        return (
                            '<div class="d-flex justify-content-start align-items-center user-name"><div class="avatar-wrapper"><div class="avatar avatar-sm me-3">' +
                            (l
                                ? '<img src="' + assetsPath + "img/avatars/" + l + '" alt="Avatar" class="rounded-circle">'
                                : '<span class="avatar-initial rounded-circle bg-label-' +
                                ["success", "danger", "warning", "info", "dark", "primary", "secondary"][Math.floor(6 * Math.random())] +
                                '">' +
                                (l = (((l = (s = a.full_name).match(/\b\w/g) || []).shift() || "") + (l.pop() || "")).toUpperCase()) +
                                "</span>") +
                            '</div></div><div class="d-flex flex-column"><a href="' +
                            r + '/' + id +
                            '" class="text-body text-truncate"><span class="fw-semibold">' +
                            s +
                            '</span></a><small class="text-muted">' +
                            o +
                            "</small></div></div>"
                        );
                    },
                },
                {
                    targets: 2,
                    render: function (e, t, a, n) {
                        a = a.role;
                        return (
                            "<span class='text-truncate d-flex align-items-center'>" +
                            {
                                'Técnico': '<span class="badge badge-center rounded-pill bg-label-warning w-px-30 h-px-30 me-2"><i class="bx bx-user bx-xs"></i></span>',
                                'Técnicos': '<span class="badge badge-center rounded-pill bg-label-warning w-px-30 h-px-30 me-2"><i class="bx bx-user bx-xs"></i></span>',
                                'Operador': '<span class="badge badge-center rounded-pill bg-label-success w-px-30 h-px-30 me-2"><i class="bx bx-cog bx-xs"></i></span>',
                            }[a] +
                            a +
                            "</span>"
                        );
                    },
                },
                {
                    targets: 3,
                    render: function (e, t, a, n) {
                        return '<span class="fw-semibold">' + a.current_plan + "</span>";
                    },
                },
                {
                    targets: 8,
                    render: function (e, t, a, n) {
                        return '<span class="badge ' + l[a.status].clase + ' text-uppercase">' + a.estado + "</span>";
                    },
                },
                {
                    targets: -1,
                    title: "Acciones",
                    searchable: !1,
                    orderable: !1,
                    render: function (e, t, a, n) {
                        return (
                            '<div class="d-inline-block text-nowrap"><!-- <button class="btn btn-sm btn-icon"><i class="bx bx-edit"></i></button><button class="btn btn-sm btn-icon delete-record"><i class="bx bx-trash"></i></button>--><button class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="bx bx-dots-vertical-rounded"></i></button><div class="dropdown-menu dropdown-menu-end m-0"><a href="' +
                            r + '/' + a.id +
                            '" class="dropdown-item">Ver</a><!--<a href="javascript:;" class="dropdown-item">Suspender</a>--></div></div>'
                        );
                    },
                },
            ],
            order: [[1, "desc"]],
            dom:
                '<"row mx-2"<"col-md-2"<"me-3"l>><"col-md-10"<"dt-action-buttons text-xl-end text-lg-start text-md-end text-start d-flex align-items-center justify-content-end flex-md-row flex-column mb-3 mb-md-0"fB>>>t<"row mx-2"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
            language: {
                url: '/assets/sneat/vendor/libs/datatables-bs5/es-ES.json',
            },
            buttons: [
                {
                    extend: "collection",
                    className: "btn btn-outline-secondary dropdown-toggle mx-3",
                    text: '<i class="bx bx-export me-1"></i>Exportar',
                    buttons: [
                        {
                            extend: "print",
                            text: '<i class="bx bx-printer me-2" ></i>Imprimir',
                            className: "dropdown-item",
                            exportOptions: {
                                columns: [1, 2, 3, 4, 7, 8],
                                format: {
                                    body: function (e, t, a) {
                                        var n;
                                        return e.length <= 0
                                            ? e
                                            : ((e = $.parseHTML(e)),
                                                (n = ""),
                                                $.each(e, function (e, t) {
                                                    void 0 !== t.classList && t.classList.contains("user-name") ? (n += t.lastChild.firstChild.textContent) : void 0 === t.innerText ? (n += t.textContent) : (n += t.innerText);
                                                }),
                                                n);
                                    },
                                },
                            },
                            customize: function (e) {
                                $(e.document.body).css("color", n).css("border-color", t).css("background-color", a),
                                    $(e.document.body).find("table").addClass("compact").css("color", "inherit").css("border-color", "inherit").css("background-color", "inherit");
                            },
                        },
                        {
                            extend: "csv",
                            text: '<i class="bx bx-file me-2" ></i>CSV',
                            className: "dropdown-item",
                            exportOptions: {
                                columns: [1, 2, 3, 4, 7, 8],
                                format: {
                                    body: function (e, t, a) {
                                        var n;
                                        return e.length <= 0
                                            ? e
                                            : ((e = $.parseHTML(e)),
                                                (n = ""),
                                                $.each(e, function (e, t) {
                                                    void 0 !== t.classList && t.classList.contains("user-name") ? (n += t.lastChild.firstChild.textContent) : void 0 === t.innerText ? (n += t.textContent) : (n += t.innerText);
                                                }),
                                                n);
                                    },
                                },
                            },
                        },
                        {
                            extend: "excel",
                            text: '<i class="bx bxs-file-export me-2"></i>Excel',
                            className: "dropdown-item",
                            exportOptions: {
                                columns: [1, 2, 3, 4, 7, 8],
                                format: {
                                    body: function (e, t, a) {
                                        var n;
                                        return e.length <= 0
                                            ? e
                                            : ((e = $.parseHTML(e)),
                                                (n = ""),
                                                $.each(e, function (e, t) {
                                                    void 0 !== t.classList && t.classList.contains("user-name") ? (n += t.lastChild.firstChild.textContent) : void 0 === t.innerText ? (n += t.textContent) : (n += t.innerText);
                                                }),
                                                n);
                                    },
                                },
                            },
                        },
                        {
                            extend: "pdf",
                            text: '<i class="bx bxs-file-pdf me-2"></i>PDF',
                            className: "dropdown-item",
                            exportOptions: {
                                columns: [1, 2, 3, 4, 7, 8],
                                format: {
                                    body: function (e, t, a) {
                                        var n;
                                        return e.length <= 0
                                            ? e
                                            : ((e = $.parseHTML(e)),
                                                (n = ""),
                                                $.each(e, function (e, t) {
                                                    void 0 !== t.classList && t.classList.contains("user-name") ? (n += t.lastChild.firstChild.textContent) : void 0 === t.innerText ? (n += t.textContent) : (n += t.innerText);
                                                }),
                                                n);
                                    },
                                },
                            },
                        },
                        {
                            extend: "copy",
                            text: '<i class="bx bx-copy me-2" ></i>Copiar',
                            className: "dropdown-item",
                            exportOptions: {
                                columns: [1, 2, 3, 4, 7, 8],
                                format: {
                                    body: function (e, t, a) {
                                        var n;
                                        return e.length <= 0
                                            ? e
                                            : ((e = $.parseHTML(e)),
                                                (n = ""),
                                                $.each(e, function (e, t) {
                                                    void 0 !== t.classList && t.classList.contains("user-name") ? (n += t.lastChild.firstChild.textContent) : void 0 === t.innerText ? (n += t.textContent) : (n += t.innerText);
                                                }),
                                                n);
                                    },
                                },
                            },
                        },
                    ],
                },
                /*
                {
                    text: '<i class="bx bx-plus me-0 me-sm-1"></i><span class="d-none d-sm-inline-block">Agregar nuevo usuario</span>',
                    className: "add-new btn btn-primary",
                    attr: { "data-bs-toggle": "offcanvas", "data-bs-target": "#offcanvasAddUser" },
                },
                */
            ],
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
            initComplete: function () {
                var filtros = [
                    { indice: 2, nombre: 'rol', target: '.user_role', id: 'UserRol' },
                    { indice: 3, nombre: 'área crítica', target: '.user_plan', id: 'UserPlan' },
                    { indice: 4, nombre: 'grupo', target: '.user_grupo', id: 'UserGrupo' },
                    { indice: 8, nombre: 'estado', target: '.user_status', id: 'FilterTransaction' },
                    { indice: 7, nombre: 'aceptación del documento', target: '.user_tos', id: 'UserTos' },
                ];
                for (var ff in filtros) {
                    this.api()
                        .columns(filtros[ff].indice)
                        .every(function () {
                            var t = this,
                                a = $('<select id="' + filtros[ff].id + '" class="form-select"><option value=""> Seleccionar ' + filtros[ff].nombre + ' </option></select>')
                                    .appendTo(filtros[ff].target)
                                    .on("change", function () {
                                        var e = $.fn.dataTable.util.escapeRegex($(this).val());
                                        t.search(e ? "^" + e + "$" : "", !0, !1).draw();
                                    });
                            t.data()
                                .unique()
                                .sort()
                                .each(function (e, t) {
                                    a.append('<option value="' + e + '">' + e + "</option>");
                                });
                        });
                }
            },
        })),
        $(".datatables-users tbody").on("click", ".delete-record", function () {
            e.row($(this).parents("tr")).remove().draw();
        }),
        setTimeout(() => {
            $(".dataTables_filter .form-control").removeClass("form-control-sm"), $(".dataTables_length .form-select").removeClass("form-select-sm");
        }, 300);
});
