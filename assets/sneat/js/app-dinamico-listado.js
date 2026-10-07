"use strict";
$(function () {
    var e, s = $(".datatables-dinamico");
    configurarDatatable();
    s.length &&
    (window.datatable1 = s.DataTable(window.dataTableConfig))
});
