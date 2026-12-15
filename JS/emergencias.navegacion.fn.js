$(document).on(
  "click",
  ".btn_submodulo_emergencias_construccion",
  function (event) {
    event.preventDefault();

    const nombreSubmodulo = String(
      $(this).data("submodulo") || "Submódulo",
    ).trim();

    const offcanvasElemento = document.getElementById("offcanvasDarkNavbar");

    const offcanvasNavegacion = offcanvasElemento
      ? bootstrap.Offcanvas.getInstance(offcanvasElemento)
      : null;

    if (offcanvasNavegacion) {
      offcanvasNavegacion.hide();
    }

    setTimeout(function () {
      Swal.fire({
        icon: "info",
        title: nombreSubmodulo,
        html:
          "Este submódulo de " +
          "<strong>Gestión de Respuesta ante Emergencias</strong> " +
          "se encuentra en construcción y estará disponible " +
          "próximamente.",
        confirmButtonText: "Entendido",
        confirmButtonColor: "#e87924",
      });
    }, 250);
  },
);
