$(document).ready(function () {
  const usuarioSistema = $("#usuario_sistema").val();

  if (!usuarioSistema || usuarioSistema.trim().length === 0) {
    console.warn("No se encontró el usuario autenticado.");

    return;
  }
});

$(document).on(
  "click",
  "#sec_hoja_vida_brigadista, #btn_hoja_vida_brigadista",
  function (event) {
    event.preventDefault();

    /*
     * El controlador del submódulo se creará
     * en una etapa posterior.
     */
    location.href = "../CONTROLLERS/HOJA-VIDA-BRIGADISTA.php";
  },
);
