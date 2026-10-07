"use strict";
!(function () {
    var n = document.querySelector(".suspend-user"),
        n =
            (n &&
                (n.onclick = function () {
                    Swal.fire({
                        title: "¿Está segundo?",
                        text: "No podrá revertir ese cambio",
                        icon: "warning",
                        showCancelButton: !0,
                        confirmButtonText: "Sí, suspender usuario",
                        customClass: { confirmButton: "btn btn-primary me-2", cancelButton: "btn btn-label-secondary" },
                        buttonsStyling: !1,
                    }).then(function (n) {
                        n.value
                            ? Swal.fire({ icon: "success", title: "¡Listo!", text: "El usuario ha sido suspendido", customClass: { confirmButton: "btn btn-success" } })
                            : n.dismiss === Swal.DismissReason.cancel && Swal.fire({ title: "Cancelado", text: "Suspensión cancelada", icon: "error", customClass: { confirmButton: "btn btn-success" } });
                    });
                }),
                document.querySelectorAll(".cancel-subscription"));
    n &&
        n.forEach((n) => {
            n.onclick = function () {
                Swal.fire({
                    text: "Are you sure you would like to cancel your subscription?",
                    icon: "warning",
                    showCancelButton: !0,
                    confirmButtonText: "Yes",
                    customClass: { confirmButton: "btn btn-primary me-2", cancelButton: "btn btn-label-secondary" },
                    buttonsStyling: !1,
                }).then(function (n) {
                    n.value
                        ? Swal.fire({ icon: "success", title: "Unsubscribed!", text: "Your subscription cancelled successfully.", customClass: { confirmButton: "btn btn-success" } })
                        : n.dismiss === Swal.DismissReason.cancel && Swal.fire({ title: "Cancelled", text: "Unsubscription Cancelled!!", icon: "error", customClass: { confirmButton: "btn btn-success" } });
                });
            };
        });
})();
