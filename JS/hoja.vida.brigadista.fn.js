$(document).ready(function () {
  const usuarioSistema = $("#usuario_sistema").val();

  if (!usuarioSistema || usuarioSistema.trim().length === 0) {
    console.warn("No se encontró el usuario autenticado.");

    return;
  }

  cargarCatalogosBrigadistas();
  cargarBrigadistas();
});

function cargarCatalogosBrigadistas() {
  $.ajax({
    url: "../DATABASE/brigadistas_catalogos.php",
    type: "GET",
    dataType: "json",

    success: function (respuesta) {
      if (respuesta.err) {
        console.error(respuesta.mensaje);

        mostrarErrorCatalogos(respuesta.mensaje);

        return;
      }

      cargarAreasBrigadistas(respuesta.areas);

      cargarEstadosExpediente(respuesta.estados_expediente);

      cargarEstadosParticipacion(respuesta.estados_participacion);

      cargarGruposSanguineos(respuesta.grupos_sanguineos);

      cargarRolesBrigada(respuesta.roles_brigada);

      cargarAreasExperiencia(respuesta.areas_experiencia);

      cargarTiposFormacion(respuesta.tipos_formacion);
    },

    error: function (xhr) {
      let mensaje = "No fue posible cargar los catálogos.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error("Error al cargar catálogos:", xhr.status, mensaje);

      mostrarErrorCatalogos(mensaje);
    },
  });
}

function cargarAreasBrigadistas(areas) {
  const selector = $("#fil_brigadista_area");

  const selectorFormulario = $("#form_area_trabajo");

  selectorFormulario.empty();

  selectorFormulario.append(
    '<option value="">' + "Seleccione un área" + "</option>",
  );

  $.each(areas, function (indice, area) {
    selectorFormulario.append(
      $("<option>", {
        value: area.id,
        text: area.nombre,
      }),
    );
  });

  selector.empty();

  selector.append('<option value="">' + "TODAS LAS ÁREAS" + "</option>");

  $.each(areas, function (indice, area) {
    selector.append(
      $("<option>", {
        value: area.id,
        text: area.nombre,
      }),
    );
  });
}

function cargarEstadosExpediente(estados) {
  const selector = $("#fil_brigadista_expediente");

  selector.empty();

  selector.append('<option value="">' + "ESTADO DEL EXPEDIENTE" + "</option>");

  $.each(estados, function (indice, estado) {
    const nombreEstado = String(estado.nombre || "")
      .trim()
      .toUpperCase();

    if (!["BORRADOR", "EN REVISION", "CERRADO"].includes(nombreEstado)) {
      return;
    }

    selector.append(
      $("<option>", {
        value: estado.id,
        text: estado.nombre,
      }),
    );
  });
}

function cargarEstadosParticipacion(estados) {
  const selector = $("#fil_brigadista_participacion");

  selector.empty();

  selector.append(
    '<option value="">' + "ESTADO DE PARTICIPACIÓN" + "</option>",
  );

  $.each(estados, function (indice, estado) {
    selector.append(
      $("<option>", {
        value: estado.id,
        text: estado.nombre,
      }),
    );
  });

  const selectorFormulario = $("#form_estado_participacion");

  selectorFormulario.empty();

  selectorFormulario.append(
    '<option value="">' + "Seleccione un estado" + "</option>",
  );

  $.each(estados, function (indice, estado) {
    selectorFormulario.append(
      $("<option>", {
        value: estado.id,
        text: estado.nombre,
      }),
    );
  });

  /*
   * Estado inicial:
   * 3 = Pendiente.
   */
  selectorFormulario.val("3");
}

function cargarGruposSanguineos(grupos) {
  window.catalogoGruposSanguineos = Array.isArray(grupos) ? grupos : [];

  const selector = $("#form_grupo_sanguineo");

  selector.empty();

  selector.append(
    '<option value="">' + "Seleccione el grupo sanguíneo" + "</option>",
  );

  $.each(window.catalogoGruposSanguineos, function (indice, grupo) {
    selector.append(
      $("<option>", {
        value: grupo.id,
        text: grupo.nombre,
      }),
    );
  });
}

function cargarRolesBrigada(roles) {
  window.catalogoRolesBrigada = Array.isArray(roles) ? roles : [];

  const selector = $("#form_rol_brigada");

  selector.empty();

  selector.append('<option value="">' + "Seleccione un rol" + "</option>");

  $.each(window.catalogoRolesBrigada, function (indice, rol) {
    selector.append(
      $("<option>", {
        value: rol.id,
        text: rol.nombre,
      }),
    );
  });

  const selectorFiltro = $("#fil_brigadista_rol");

  selectorFiltro.empty();

  selectorFiltro.append(
    $("<option>", {
      value: "",
      text: "TODOS LOS ROLES",
    }),
  );

  $.each(window.catalogoRolesBrigada, function (indice, rol) {
    selectorFiltro.append(
      $("<option>", {
        value: rol.id,
        text: rol.nombre,
      }),
    );
  });
}

function cargarAreasExperiencia(areas) {
  window.catalogoAreasExperiencia = Array.isArray(areas) ? areas : [];

  const contenedor = $("#contenedor_areas_experiencia");

  contenedor.empty();

  $.each(window.catalogoAreasExperiencia, function (indice, area) {
    const idArea = Number(area.id);

    const nombreArea = escaparHtml(area.nombre);

    const textoNormalizado = String(area.nombre || "")
      .trim()
      .toUpperCase();

    const esOtra = textoNormalizado === "OTRA";

    const opcion = `
                <div class="col-12 col-md-6 col-xl-4">

                    <div class="form-check">

                        <input
                            class="form-check-input
                                   chk_area_experiencia"
                            type="checkbox"
                            name="areas_experiencia[]"
                            id="form_area_experiencia_${idArea}"
                            value="${idArea}"
                            data-otra="${esOtra ? "1" : "0"}"
                        >

                        <label
                            class="form-check-label"
                            for="form_area_experiencia_${idArea}"
                        >
                            ${nombreArea}
                        </label>

                    </div>

                </div>
            `;

    contenedor.append(opcion);
  });
}

function cargarTiposFormacion(formaciones) {
  window.catalogoTiposFormacion = Array.isArray(formaciones) ? formaciones : [];

  const contenedor = $("#contenedor_tipos_formacion");

  contenedor.empty();

  $.each(window.catalogoTiposFormacion, function (indice, formacion) {
    const idFormacion = Number(formacion.id);

    const nombreFormacion = escaparHtml(formacion.nombre);

    const textoNormalizado = String(formacion.nombre || "")
      .trim()
      .toUpperCase();

    const esNinguna = textoNormalizado === "NINGUNA";

    const esOtra = textoNormalizado === "OTRA";

    const opcion = `
                <div class="col-12 col-md-6 col-xl-4">

                    <div class="form-check">

                        <input
                            class="form-check-input
                                   chk_tipo_formacion"
                            type="checkbox"
                            name="tipos_formacion[]"
                            id="form_tipo_formacion_${idFormacion}"
                            value="${idFormacion}"
                            data-ninguna="${esNinguna ? "1" : "0"}"
                            data-otra="${esOtra ? "1" : "0"}"
                        >

                        <label
                            class="form-check-label"
                            for="form_tipo_formacion_${idFormacion}"
                        >
                            ${nombreFormacion}
                        </label>

                    </div>

                </div>
            `;

    contenedor.append(opcion);
  });
}

function mostrarErrorCatalogos(mensaje) {
  const alerta = `
        <div
            class="alert alert-danger
                   alert-dismissible fade show"
            role="alert"
            id="alerta_catalogos_brigadistas"
        >
            <i class="fas fa-exclamation-circle me-1"></i>

            ${$("<div>").text(mensaje).html()}

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Cerrar"
            ></button>
        </div>
    `;

  $("#alerta_catalogos_brigadistas").remove();

  $("#tabla_brigadistas").closest(".card").before(alerta);
}

function cargarBrigadistas() {
  const filtros = {
    busqueda: String($("#fil_brigadista_busqueda").val() || "").trim(),
    area: String($("#fil_brigadista_area").val() || ""),
    rol: String($("#fil_brigadista_rol").val() || ""),
    expediente: String($("#fil_brigadista_expediente").val() || ""),
    participacion: String($("#fil_brigadista_participacion").val() || ""),
    operativo: String($("#fil_brigadista_operativo").val() || ""),
  };

  $.ajax({
    url: "../DATABASE/brigadistas_listar.php",
    type: "GET",
    dataType: "json",
    data: filtros,

    success: function (respuesta) {
      if (respuesta.err) {
        mostrarErrorBrigadistas(respuesta.mensaje);

        return;
      }

      actualizarResumenBrigadistas(respuesta.resumen);

      mostrarTablaBrigadistas(respuesta.registros);
    },

    error: function (xhr) {
      let mensaje = "No fue posible consultar los expedientes.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error("Error al listar brigadistas:", xhr.status, mensaje);

      mostrarErrorBrigadistas(mensaje);
    },
  });
}

function actualizarResumenBrigadistas(resumen) {
  const total = Number(resumen.total || 0);

  const pendientes = Number(resumen.pendientes || 0);

  const aprobados = Number(resumen.aprobados || 0);

  const noAprobados = Number(resumen.no_aprobados || 0);

  $("#total_brigadistas").text(total);

  $("#total_brigadistas_pendientes").text(pendientes);

  $("#total_brigadistas_aprobados").text(aprobados);

  $("#total_brigadistas_no_aprobados").text(noAprobados);

  $("#badge_total_brigadistas").text(
    total === 1 ? "1 registro" : total + " registros",
  );
}

function mostrarTablaBrigadistas(registros) {
  const contenido = $("#contenido_tabla_brigadistas");

  contenido.empty();

  if (!Array.isArray(registros) || registros.length === 0) {
    contenido.append(`
            <tr>
                <td
                    colspan="10"
                    class="text-center text-muted py-5"
                >
                    <i
                        class="fas fa-inbox fa-2x mb-3"
                    ></i>

                    <div class="fw-semibold">
                        No existen expedientes registrados
                    </div>

                    <small>
                        Utilice el botón Nuevo registro
                        para crear la primera hoja de vida.
                    </small>
                </td>
            </tr>
        `);

    return;
  }

  $.each(registros, function (indice, registro) {
    const numero = indice + 1;

    const identificacion = escaparHtml(registro.identificacion);

    const colaborador = escaparHtml(registro.nombres_completos);

    const area = escaparHtml(registro.area_trabajo);

    const rol = escaparHtml(registro.nombre_rol);

    const version = Number(registro.numero_version ?? 0);

    const estadoExpediente = escaparHtml(registro.estado_expediente);

    const estadoParticipacion = escaparHtml(registro.estado_participacion);

    const fecha = escaparHtml(registro.fecha_creacion);

    const claseExpediente = obtenerClaseEstadoExpediente(
      registro.estado_expediente,
    );

    const claseParticipacion = obtenerClaseParticipacion(
      registro.estado_participacion,
    );

    const estadoOperativo = String(
      registro.estado_operativo || "",
    ).toUpperCase();

    const puedeCambiarEstadoOperativo =
      registro.puede_cambiar_estado_operativo === true;

    let botonEstadoOperativo = "";

    let botonHistorial = "";

    let botonPdf = "";

    if (Number(registro.id || 0) > 0) {
      botonHistorial = `
    <button
      type="button"
      class="btn btn-sm btn-outline-secondary
             rounded-circle
             btn_historial_brigadista"
      data-id="${Number(registro.id)}"
      title="Ver historiales"
    >
      <i class="fas fa-clock-rotate-left"></i>
    </button>
  `;
    }

    if (Number(registro.id || 0) > 0) {
      botonPdf = `
    <button
      type="button"
      class="btn btn-sm rounded-circle
             btn_pdf_brigadista"
      data-id="${Number(registro.id)}"
      title="Previsualizar PDF"
      style="
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 32px;
        color: #e87924;
        border-color: #e87924;
        background-color: transparent;
      "

    >
      <i class="fas fa-file-pdf"></i>
    </button>
  `;
    }

    if (
      puedeCambiarEstadoOperativo &&
      ["ACTIVO", "PASIVO"].includes(estadoOperativo)
    ) {
      const esActivo = estadoOperativo === "ACTIVO";

      const claseEstadoOperativo = esActivo ? "btn-success" : "btn-secondary";

      const estadoSolicitado = esActivo ? "PASIVO" : "ACTIVO";

      const tituloEstadoOperativo = esActivo
        ? "Pasar brigadista a pasivo"
        : "Reactivar brigadista";

      botonEstadoOperativo = `
    <button
      type="button"
      class="btn btn-sm ${claseEstadoOperativo}
             rounded-pill px-3
             btn_estado_operativo_tabla"
      data-id="${Number(registro.id)}"
      data-estado-actual="${estadoOperativo}"
      data-estado-solicitado="${estadoSolicitado}"
      title="${tituloEstadoOperativo}"
    >
      <i
        class="fas ${esActivo ? "fa-user-check" : "fa-user-slash"} me-1"
      ></i>
      ${estadoOperativo}
    </button>
  `;
    }

    contenido.append(`
                <tr>
                    <td class="px-3">
                        ${numero}
                    </td>

                    <td class="px-3">
                        ${identificacion}
                    </td>

                    <td class="px-3 fw-semibold">
                        ${colaborador}
                    </td>

                    <td class="px-3">
                        ${area}
                    </td>

                    <td class="px-3">
                        ${rol}
                    </td>

                    <td class="px-3 text-center">
                        <span
                            class="badge bg-secondary"
                        >
                            V${version}
                        </span>
                    </td>

                    <td class="px-3">
                        <span
                            class="badge ${claseExpediente}"
                        >
                            ${estadoExpediente}
                        </span>
                    </td>

                    <td class="px-3">
                        <span
                            class="badge ${claseParticipacion}"
                        >
                            ${estadoParticipacion}
                        </span>
                    </td>

                    <td class="px-3">
                        ${fecha}
                    </td>

                    <td class="px-3 text-center" style="min-width: 235px;">
                      <div
                        class="d-flex flex-nowrap justify-content-center align-items-center gap-2"
                      >
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary
                              rounded-circle
                              btn_ver_brigadista"
                            data-id="${Number(registro.id)}"
                            title="Ver expediente"
                        >
                            <i class="fas fa-eye"></i>
                        </button>

                        ${botonEstadoOperativo}
                        ${botonHistorial}
                        ${botonPdf}
                      </div>
                    </td>
                </tr>
            `);
  });
}

function obtenerClaseEstadoExpediente(estado) {
  const valor = String(estado || "").toUpperCase();

  const clases = {
    BORRADOR: "bg-secondary",
    "EN REVISION": "bg-warning text-dark",
    CERRADO: "bg-success",
    REEMPLAZADO: "bg-info text-dark",
    ANULADO: "bg-danger",
  };

  return clases[valor] || "bg-secondary";
}

function obtenerClaseParticipacion(estado) {
  const valor = String(estado || "").toUpperCase();

  const clases = {
    PENDIENTE: "bg-warning text-dark",
    APROBADO: "bg-success",
    "NO APROBADO": "bg-danger",
  };

  return clases[valor] || "bg-warning text-dark";
}

function escaparHtml(valor) {
  return $("<div>")
    .text(valor === null || valor === undefined ? "" : String(valor))
    .html();
}

function mostrarErrorBrigadistas(mensaje) {
  const mensajeSeguro = escaparHtml(mensaje);

  const alerta = `
        <div
            class="alert alert-danger
                   alert-dismissible fade show"
            role="alert"
            id="alerta_listado_brigadistas"
        >
            <i
                class="fas fa-exclamation-circle me-1"
            ></i>

            ${mensajeSeguro}

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Cerrar"
            ></button>
        </div>
    `;

  $("#alerta_listado_brigadistas").remove();

  $("#tabla_brigadistas").closest(".card").before(alerta);
}

function limpiarBusquedaColaborador() {
  $("#buscar_colaborador_identificacion").val("");

  $("#buscar_referencia_persona").val("");

  $("#buscar_tiene_firma").val("0");

  $("#buscar_resultado_identificacion").val("");

  $("#buscar_resultado_nombres").val("");

  $("#buscar_resultado_cargo").val("");

  $("#buscar_resultado_telefono").val("");

  $("#mensaje_busqueda_colaborador")
    .addClass("d-none")
    .removeClass("alert alert-success alert-danger alert-warning")
    .empty();

  $("#resultado_busqueda_colaborador").addClass("d-none");

  $("#mensaje_expediente_actual").addClass("d-none").empty();

  $("#btn_continuar_nuevo_brigadista").addClass("d-none");

  $("#btn_abrir_expediente_actual").addClass("d-none").removeData("id");

  $("#badge_firma_colaborador")
    .removeClass("bg-success bg-warning text-dark")
    .empty();
}

function buscarColaboradorRoles() {
  const identificacion = String(
    $("#buscar_colaborador_identificacion").val() || "",
  ).trim();

  if (!/^[0-9]{10}$/.test(identificacion)) {
    mostrarMensajeBusquedaColaborador(
      "Ingrese una identificación válida de 10 dígitos.",
      "danger",
    );

    $("#buscar_colaborador_identificacion").trigger("focus");

    return;
  }

  const botonBuscar = $("#btn_buscar_colaborador_roles");

  botonBuscar.prop("disabled", true).html(`
            <span
                class="spinner-border spinner-border-sm me-1"
                role="status"
                aria-hidden="true"
            ></span>
            Buscando...
        `);

  $("#resultado_busqueda_colaborador").addClass("d-none");

  $("#btn_continuar_nuevo_brigadista").addClass("d-none");

  $("#btn_abrir_expediente_actual").addClass("d-none").removeData("id");

  $.ajax({
    url: "../DATABASE/roles_buscar_colaborador.php",
    type: "POST",
    dataType: "json",
    data: {
      identificacion: identificacion,
    },

    success: function (respuesta) {
      if (respuesta.err) {
        mostrarMensajeBusquedaColaborador(respuesta.mensaje, "danger");

        return;
      }

      mostrarResultadoColaborador(respuesta.datos);
    },

    error: function (xhr) {
      let mensaje = "No fue posible consultar al colaborador.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error("Error al buscar colaborador:", xhr.status, mensaje);

      mostrarMensajeBusquedaColaborador(mensaje, "danger");
    },

    complete: function () {
      botonBuscar.prop("disabled", false).html(`
                    <i class="fas fa-search me-1"></i>
                    Buscar
                `);
    },
  });
}

function mostrarResultadoColaborador(datos) {
  if (!datos || !datos.colaborador) {
    mostrarMensajeBusquedaColaborador(
      "La respuesta del colaborador no es válida.",
      "danger",
    );

    return;
  }

  const colaborador = datos.colaborador;

  $("#buscar_referencia_persona").val(colaborador.referencia_persona || "");

  $("#buscar_resultado_identificacion").val(colaborador.identificacion || "");

  $("#buscar_resultado_nombres").val(colaborador.nombres_completos || "");

  $("#buscar_resultado_cargo").val(colaborador.cargo || "");

  $("#buscar_resultado_telefono").val(colaborador.telefono || "");

  const tieneFirma = colaborador.tiene_firma === true;

  $("#buscar_tiene_firma").val(tieneFirma ? "1" : "0");

  actualizarEstadoFirma(tieneFirma);

  $("#resultado_busqueda_colaborador").removeClass("d-none");

  /*
   * status_p se muestra únicamente como referencia.
   * Todavía no bloqueamos al colaborador por este valor.
   */
  if (Number(colaborador.estado_roles) === 0) {
    mostrarMensajeBusquedaColaborador(
      "El colaborador fue encontrado, pero presenta estado 0 en Roles. Verifique su estado antes de continuar.",
      "warning",
    );
  } else {
    mostrarMensajeBusquedaColaborador(
      "Colaborador encontrado correctamente.",
      "success",
    );
  }

  if (datos.tiene_expediente_actual) {
    mostrarExpedienteActual(datos.expediente_actual);

    return;
  }

  $("#mensaje_expediente_actual").addClass("d-none").empty();

  $("#btn_abrir_expediente_actual").addClass("d-none").removeData("id");

  $("#btn_continuar_nuevo_brigadista").removeClass("d-none");
}

function actualizarEstadoFirma(tieneFirma) {
  const badge = $("#badge_firma_colaborador");

  badge.removeClass("bg-success bg-warning text-dark");

  if (tieneFirma) {
    badge.addClass("bg-success").html(`
                <i class="fas fa-check-circle me-1"></i>
                Firma disponible
            `);

    return;
  }

  badge.addClass("bg-warning text-dark").html(`
            <i class="fas fa-exclamation-triangle me-1"></i>
            Sin firma disponible
        `);
}

function mostrarExpedienteActual(expediente) {
  if (!expediente) {
    return;
  }

  const idExpediente = Number(expediente.id || 0);

  const numeroVersion = Number(expediente.numero_version ?? 0);

  const estado = escaparHtml(expediente.estado || "");

  $("#mensaje_expediente_actual").removeClass("d-none").html(`
            <i class="fas fa-info-circle me-1"></i>

            El colaborador ya tiene un expediente actual:

            <strong>
                Versión ${numeroVersion}
            </strong>

            con estado

            <strong>
                ${estado}
            </strong>.
        `);

  $("#btn_continuar_nuevo_brigadista").addClass("d-none");

  $("#btn_abrir_expediente_actual")
    .removeClass("d-none")
    .data("id", idExpediente);
}

function mostrarMensajeBusquedaColaborador(mensaje, tipo) {
  const tiposPermitidos = ["success", "danger", "warning", "info"];

  const tipoSeguro = tiposPermitidos.includes(tipo) ? tipo : "info";

  const mensajeSeguro = escaparHtml(mensaje);

  $("#mensaje_busqueda_colaborador")
    .removeClass(
      "d-none alert-success alert-danger " + "alert-warning alert-info",
    )
    .addClass("alert alert-" + tipoSeguro).html(`
            <i class="fas fa-info-circle me-1"></i>
            ${mensajeSeguro}
        `);
}

function limpiarFormularioBrigadista() {
  const formulario = document.getElementById("form_hoja_vida_brigadista");

  if (formulario) {
    formulario.reset();
  }

  $("#form_modo").val("CREAR");
  $("#form_expediente_editable").val("1");
  $("#form_id_brigadista").val("");
  $("#form_numero_version").val("0");

  $("#titulo_modal_formulario_brigadista").text("Hoja de Vida del Brigadista");

  $("#btn_siguiente_formulario_brigadista").prop("disabled", false);

  $("#btn_guardar_borrador_brigadista")
    .addClass("d-none")
    .prop("disabled", false);

  $("#form_hoja_vida_brigadista")
    .find("input, select, textarea")
    .prop("disabled", false);

  $("#form_nombres_completos").prop("readonly", true);

  $("#form_identificacion").prop("readonly", true);

  $("#form_cargo_actual").prop("readonly", true);

  $("#form_telefono_contacto").prop("readonly", false);

  $("#form_firma_nombre_trabajador").prop("readonly", true);

  $("#form_responsable_hse").prop("readonly", true);

  $("#form_referencia_persona").val("");
  $("#form_tiene_firma").val("0");

  $("#form_nombres_completos").val("");
  $("#form_identificacion").val("");
  $("#form_cargo_actual").val("");
  $("#form_telefono_contacto").val("");

  $("#form_area_trabajo").val("");

  $("#form_estado_firma")
    .removeClass("alert-success alert-warning alert-danger")
    .empty();

  $("#form_grupo_sanguineo").val("");

  $('input[name="tiene_experiencia"]').prop("checked", false);

  $("#contenedor_experiencia_previa").addClass("d-none");

  $("#form_exp_organizacion").val("");

  $(".chk_area_experiencia").prop("checked", false);

  $("#contenedor_exp_otra").addClass("d-none");

  $("#form_exp_areas_otra").val("").prop("required", false);

  $("#error_areas_experiencia").addClass("d-none");

  $("#form_rol_brigada").val("");

  $("#contenedor_lider_ha_liderado").addClass("d-none");

  $('input[name="lider_ha_liderado"]')
    .prop("checked", false)
    .prop("required", false);
  $(".chk_tipo_formacion").prop("checked", false);

  $("#contenedor_formacion_otra").addClass("d-none");

  $("#form_form_recibida_otra").val("").prop("required", false);

  $("#error_tipos_formacion").addClass("d-none");
  $("#form_acepta_proteccion_datos").prop("checked", false);

  $("#form_acepta_declaracion").prop("checked", false);

  $("#mensaje_validacion_formulario")
    .addClass("d-none")
    .removeClass("alert-success alert-danger alert-warning")
    .empty();

  $("#form_firma_nombre_trabajador").val("");

  $("#form_firma_trabajador_disponible").val("0");

  actualizarFirmaTrabajadorFormulario(false);

  $("#form_estado_participacion").val("3").prop("disabled", true);

  actualizarBotonDecisionHse();

  $("#form_responsable_hse").val("");

  $("#form_observacion_hse")
    .val("")
    .prop("disabled", true)
    .prop("required", false);

  $("#form_firma_hse_disponible").val("0");
  $("#form_puede_validar_hse").val("0");
  $("#form_acceso_tecnico_hse").val("0");

  actualizarFirmaHseFormulario(false);

  $("#btn_guardar_borrador_brigadista")
    .addClass("d-none")
    .prop("disabled", false);

  $("#btn_crear_nueva_version_brigadista")
    .addClass("d-none")
    .prop("disabled", false)
    .removeData("id");

  $("#btn_anular_expediente_brigadista")
    .addClass("d-none")
    .prop("disabled", false)
    .removeData("id");
}

function mostrarFirmaEnFormulario(tieneFirma) {
  const alerta = $("#form_estado_firma");

  alerta.removeClass("alert-success alert-warning alert-danger");

  if (tieneFirma) {
    alerta.addClass("alert-success").html(`
                <i class="fas fa-check-circle me-1"></i>
                El colaborador tiene una firma disponible
                en la base de Roles.
            `);

    return;
  }

  alerta.addClass("alert-warning").html(`
            <i class="fas fa-exclamation-triangle me-1"></i>
            El colaborador no tiene una firma disponible.
            El expediente no podrá enviarse a revisión
            hasta regularizar la firma.
        `);
}

function actualizarCampoOtraFormacion() {
  const otraSeleccionada = $('.chk_tipo_formacion[data-otra="1"]').is(
    ":checked",
  );

  if (otraSeleccionada) {
    $("#contenedor_formacion_otra").removeClass("d-none");

    $("#form_form_recibida_otra").prop("required", true);

    return;
  }

  $("#contenedor_formacion_otra").addClass("d-none");

  $("#form_form_recibida_otra").val("").prop("required", false);
}

function mostrarMensajeValidacionFormulario(mensaje, tipo) {
  const tiposPermitidos = ["success", "danger", "warning", "info"];

  const tipoSeguro = tiposPermitidos.includes(tipo) ? tipo : "info";

  $("#mensaje_validacion_formulario")
    .removeClass(
      "d-none alert-success alert-danger " + "alert-warning alert-info",
    )
    .addClass("alert alert-" + tipoSeguro).html(`
            <i class="fas fa-circle-info me-1"></i>
            ${escaparHtml(mensaje)}
        `);
}

function actualizarFirmaTrabajadorFormulario(tieneFirma) {
  const contenedor = $("#contenedor_firma_trabajador");

  const texto = $("#texto_firma_trabajador");

  const detalle = $("#detalle_firma_trabajador");

  contenedor.removeClass(
    "border-success border-warning " + "bg-success-subtle bg-warning-subtle",
  );

  if (tieneFirma) {
    contenedor.addClass("border-success bg-success-subtle");

    texto
      .removeClass("text-warning")
      .addClass("text-success")
      .text("Firma disponible");

    detalle.text("El servidor validará y copiará la firma al guardar.");

    return;
  }

  contenedor.addClass("border-warning bg-warning-subtle");

  texto
    .removeClass("text-success")
    .addClass("text-warning")
    .text("Firma no disponible");

  detalle.text(
    "El expediente podrá permanecer en borrador, " +
      "pero no podrá enviarse a revisión.",
  );
}

function obtenerDatosFormularioBrigadista() {
  const areasExperiencia = [];

  $(".chk_area_experiencia:checked").each(function () {
    const idArea = Number($(this).val());

    if (Number.isInteger(idArea) && idArea > 0) {
      areasExperiencia.push(idArea);
    }
  });

  const tiposFormacion = [];

  $(".chk_tipo_formacion:checked").each(function () {
    const idFormacion = Number($(this).val());

    if (Number.isInteger(idFormacion) && idFormacion > 0) {
      tiposFormacion.push(idFormacion);
    }
  });

  const tieneExperiencia =
    $('input[name="tiene_experiencia"]:checked').val() === "1";

  const idRolBrigada = Number($("#form_rol_brigada").val() || 0);

  let liderHaLiderado = null;

  if (idRolBrigada === 2) {
    const valorLider = $('input[name="lider_ha_liderado"]:checked').val();

    if (valorLider === "1" || valorLider === "0") {
      liderHaLiderado = valorLider === "1" ? 1 : 0;
    }
  }

  return {
    modo: String($("#form_modo").val() || "CREAR").trim(),

    id_brigadista: Number($("#form_id_brigadista").val() || 0),

    numero_version: Number($("#form_numero_version").val() ?? 0),

    referencia_persona: String(
      $("#form_referencia_persona").val() || "",
    ).trim(),

    identificacion: String($("#form_identificacion").val() || "").trim(),

    FK_area_trabajo: Number($("#form_area_trabajo").val() || 0),

    fecha_ingreso_brigada: String(
      $("#form_fecha_ingreso_brigada").val() || "",
    ).trim(),

    antiguedad_empresa: String(
      $("#form_antiguedad_empresa").val() || "",
    ).trim(),

    telefono_contacto: String($("#form_telefono_contacto").val() || "").trim(),

    contacto_emergencia: {
      nombre: String($("#form_em_nombre_contacto").val() || "").trim(),

      parentesco: String($("#form_em_parentesco").val() || "").trim(),

      telefono: String($("#form_em_telefono").val() || "").trim(),
    },

    FK_grupo_sanguineo: Number($("#form_grupo_sanguineo").val() || 0),

    tiene_experiencia: tieneExperiencia ? 1 : 0,

    exp_organizacion: tieneExperiencia
      ? String($("#form_exp_organizacion").val() || "").trim()
      : null,

    areas_experiencia: tieneExperiencia ? areasExperiencia : [],

    exp_areas_otra: tieneExperiencia
      ? String($("#form_exp_areas_otra").val() || "").trim() || null
      : null,

    FK_rol_brigada: idRolBrigada,

    lider_ha_liderado: liderHaLiderado,

    tipos_formacion: tiposFormacion,

    form_recibida_otra:
      String($("#form_form_recibida_otra").val() || "").trim() || null,

    acepta_proteccion_datos: $("#form_acepta_proteccion_datos").is(":checked")
      ? 1
      : 0,

    acepta_declaracion: $("#form_acepta_declaracion").is(":checked") ? 1 : 0,

    firma_disponible:
      $("#form_firma_trabajador_disponible").val() === "1" ? 1 : 0,

    FK_estado_participacion: Number($("#form_estado_participacion").val() || 3),

    observacion_hse:
      String($("#form_observacion_hse").val() || "").trim() || null,

    firma_hse_disponible: $("#form_firma_hse_disponible").val() === "1" ? 1 : 0,

    puede_validar_hse: $("#form_puede_validar_hse").val() === "1" ? 1 : 0,
  };
}

function probarGuardadoBrigadista(datosFormulario) {
  const boton = $("#btn_siguiente_formulario_brigadista");

  const contenidoOriginal = boton.html();

  boton.prop("disabled", true).html(`
            <span
                class="spinner-border spinner-border-sm me-1"
                role="status"
                aria-hidden="true"
            ></span>
            Probando transacción...
        `);

  const datosPrueba = {
    ...datosFormulario,
    modo_prueba: 1,
  };

  $.ajax({
    url: "../DATABASE/brigadistas_guardar.php",
    type: "POST",
    dataType: "json",
    contentType: "application/json; charset=utf-8",

    data: JSON.stringify(datosPrueba),

    success: function (respuesta) {
      if (respuesta.err) {
        mostrarMensajeValidacionFormulario(respuesta.mensaje, "danger");

        return;
      }

      if (!respuesta.datos || respuesta.datos.modo_prueba !== true) {
        mostrarMensajeValidacionFormulario(
          "La respuesta de la prueba transaccional no es válida.",
          "danger",
        );

        return;
      }

      $("#btn_guardar_borrador_brigadista")
        .removeClass("d-none")
        .prop("disabled", false);

      mostrarMensajeValidacionFormulario(respuesta.mensaje, "success");

      console.info("Resultado de la prueba transaccional:", respuesta);

      const mensajeValidacion = document.getElementById(
        "mensaje_validacion_formulario",
      );

      if (mensajeValidacion) {
        mensajeValidacion.scrollIntoView({
          behavior: "smooth",
          block: "center",
        });
      }
    },

    error: function (xhr) {
      let mensaje = "No fue posible ejecutar la prueba transaccional.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error(
        "Error en prueba transaccional:",
        xhr.status,
        xhr.responseText,
      );

      mostrarMensajeValidacionFormulario(mensaje, "danger");
    },

    complete: function () {
      boton.prop("disabled", false).html(contenidoOriginal);
    },
  });
}

function guardarBorradorBrigadista(datosFormulario) {
  const boton = $("#btn_guardar_borrador_brigadista");

  const contenidoOriginal = boton.html();

  boton.prop("disabled", true).html(`
            <span
                class="spinner-border spinner-border-sm me-1"
                role="status"
                aria-hidden="true"
            ></span>
            Guardando...
        `);

  /*
   * No se incluye modo_prueba.
   * El servidor ejecutará COMMIT.
   */

  const esEdicion = datosFormulario.modo === "EDITAR";

  const urlServicio = esEdicion
    ? "../DATABASE/brigadistas_actualizar.php"
    : "../DATABASE/brigadistas_guardar.php";

  $.ajax({
    url: urlServicio,
    type: "POST",
    dataType: "json",
    contentType: "application/json; charset=utf-8",

    data: JSON.stringify(datosFormulario),

    success: function (respuesta) {
      if (respuesta.err) {
        mostrarMensajeValidacionFormulario(respuesta.mensaje, "danger");

        return;
      }

      const idBrigadista = Number(
        respuesta.datos && respuesta.datos.id_brigadista
          ? respuesta.datos.id_brigadista
          : 0,
      );

      if (!Number.isInteger(idBrigadista) || idBrigadista <= 0) {
        mostrarMensajeValidacionFormulario(
          "El servidor no devolvió un expediente válido.",
          "danger",
        );

        return;
      }

      const modalElemento = document.getElementById(
        "modal_formulario_brigadista",
      );

      const modal = bootstrap.Modal.getInstance(modalElemento);

      if (modal) {
        modal.hide();
      }

      limpiarFormularioBrigadista();

      cargarBrigadistas();

      let tituloResultado = "Expediente guardado";

      if (
        respuesta.datos &&
        Number(respuesta.datos.estado_participacion) === 1
      ) {
        tituloResultado = "Expediente aprobado";
      }

      if (
        respuesta.datos &&
        Number(respuesta.datos.estado_participacion) === 2
      ) {
        tituloResultado = "Expediente no aprobado";
      }

      if (
        respuesta.datos &&
        Number(respuesta.datos.estado_participacion) === 3
      ) {
        tituloResultado = "Expediente pendiente";
      }

      Swal.fire({
        icon: "success",
        title: tituloResultado,
        text: respuesta.mensaje,
        confirmButtonText: "Aceptar",
        allowOutsideClick: false,
      });

      console.info("Expediente guardado:", respuesta.datos);
    },

    error: function (xhr) {
      let mensaje = "No fue posible guardar el expediente.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error("Error al guardar borrador:", xhr.status, xhr.responseText);

      mostrarMensajeValidacionFormulario(mensaje, "danger");

      const mensajeElemento = document.getElementById(
        "mensaje_validacion_formulario",
      );

      if (mensajeElemento) {
        mensajeElemento.scrollIntoView({
          behavior: "smooth",
          block: "center",
        });
      }
    },

    complete: function () {
      boton.prop("disabled", false).html(contenidoOriginal);
    },
  });
}

function actualizarFirmaHseFormulario(tieneFirma) {
  const contenedor = $("#contenedor_firma_hse");

  const texto = $("#texto_firma_hse");

  const detalle = $("#detalle_firma_hse");

  contenedor.removeClass(
    "border-success border-warning " + "bg-success-subtle bg-warning-subtle",
  );

  texto.removeClass("text-success text-warning");

  if (tieneFirma) {
    contenedor.addClass("border-success bg-success-subtle");

    texto.addClass("text-success").text("Firma HSE disponible");

    detalle.text("La firma se obtendrá automáticamente desde Roles.");

    return;
  }

  contenedor.addClass("border-warning bg-warning-subtle");

  texto.addClass("text-warning").text("Firma HSE no disponible");

  detalle.text(
    "No será posible aprobar o marcar como " +
      "no aprobado hasta regularizar la firma.",
  );
}

function mostrarErrorResponsableHse(mensajeError) {
  $("#mensaje_acceso_validacion_hse")
    .removeClass("alert-secondary alert-success " + "alert-warning alert-info")
    .addClass("alert-danger").html(`
            <i class="fas fa-circle-exclamation me-1"></i>
            ${escaparHtml(mensajeError)}
        `);

  $("#form_estado_participacion").val("3").prop("disabled", true);

  $("#form_observacion_hse")
    .val("")
    .prop("disabled", true)
    .prop("required", false);
}

function cargarResponsableHseAutenticado() {
  const mensaje = $("#mensaje_acceso_validacion_hse");

  mensaje
    .removeClass("alert-success alert-warning " + "alert-danger alert-info")
    .addClass("alert-secondary").html(`
            <i class="fas fa-spinner fa-spin me-1"></i>
            Verificando al responsable autenticado...
        `);

  $("#form_estado_participacion").val("3").prop("disabled", true);

  $("#form_observacion_hse")
    .val("")
    .prop("disabled", true)
    .prop("required", false);

  $("#form_responsable_hse").val("");

  $("#form_firma_hse_disponible").val("0");
  $("#form_puede_validar_hse").val("0");
  $("#form_acceso_tecnico_hse").val("0");

  actualizarFirmaHseFormulario(false);

  $.ajax({
    url: "../DATABASE/brigadistas_responsable_hse.php",
    type: "GET",
    dataType: "json",

    success: function (respuesta) {
      if (respuesta.err || !respuesta.datos) {
        mostrarErrorResponsableHse(
          respuesta.mensaje || "No fue posible identificar al responsable HSE.",
        );

        return;
      }

      const datos = respuesta.datos;

      $("#form_responsable_hse").val(datos.responsable || "");

      const tieneFirma = datos.tiene_firma === true;

      const puedeValidar = datos.puede_validar === true;

      const accesoTecnico = datos.acceso_tecnico === true;

      $("#form_firma_hse_disponible").val(tieneFirma ? "1" : "0");

      $("#form_puede_validar_hse").val(puedeValidar ? "1" : "0");

      $("#form_acceso_tecnico_hse").val(accesoTecnico ? "1" : "0");

      actualizarFirmaHseFormulario(tieneFirma);

      if (puedeValidar) {
        const expedienteEditable = $("#form_expediente_editable").val() === "1";

        if (!expedienteEditable) {
          $("#form_estado_participacion").prop("disabled", true);

          $("#form_observacion_hse")
            .prop("disabled", true)
            .prop("required", false);

          mensaje
            .removeClass(
              "alert-secondary alert-success " + "alert-warning alert-danger",
            )
            .addClass("alert-info").html(`
      <i class="fas fa-lock me-1"></i>
      Expediente cerrado.
      La validación HSE se muestra solo para consulta.
    `);

          return;
        }
        const estadoActualFormulario =
          $("#form_estado_participacion").val() || "3";

        $("#form_estado_participacion")
          .val(estadoActualFormulario)
          .prop("disabled", false);

        actualizarBotonDecisionHse();

        $("#form_observacion_hse").prop("disabled", false);

        mensaje
          .removeClass(
            "alert-secondary alert-warning " + "alert-danger alert-info",
          )
          .addClass("alert-success").html(`
                        <i class="fas fa-circle-check me-1"></i>
                        Usuario autorizado.
                        Puede seleccionar Pendiente,
                        Aprobado o No aprobado.
                    `);

        return;
      }

      if (accesoTecnico) {
        mensaje
          .removeClass(
            "alert-secondary alert-success " + "alert-danger alert-info",
          )
          .addClass("alert-warning").html(`
                        <i class="fas fa-screwdriver-wrench me-1"></i>
                        Acceso técnico habilitado.
                        Esta cuenta no puede emitir
                        la decisión HSE.
                    `);

        return;
      }

      mostrarErrorResponsableHse(
        "El usuario autenticado no está autorizado " +
          "para realizar la validación HSE.",
      );
    },

    error: function (xhr) {
      let mensajeError = "No fue posible identificar al responsable HSE.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensajeError = xhr.responseJSON.mensaje;
      }

      mostrarErrorResponsableHse(mensajeError);
    },
  });
}

function actualizarBotonDecisionHse() {
  const idEstado = Number($("#form_estado_participacion").val() || 3);

  const boton = $("#btn_guardar_borrador_brigadista");

  boton.removeClass("btn-success btn-danger btn-warning text-dark");

  if (idEstado === 1) {
    boton.addClass("btn-success").html(`
        <i class="fas fa-circle-check me-1"></i>
        Aprobar y cerrar
      `);

    return;
  }

  if (idEstado === 2) {
    boton.addClass("btn-danger").html(`
        <i class="fas fa-circle-xmark me-1"></i>
        No aprobar y cerrar
      `);

    return;
  }

  boton.addClass("btn-warning text-dark").html(`
      <i class="fas fa-floppy-disk me-1"></i>
      Guardar pendiente
    `);
}

function marcarOpcionesPorValor(selector, valores) {
  const valoresValidos = Array.isArray(valores)
    ? valores.map(function (valor) {
        return String(valor);
      })
    : [];

  $(selector).each(function () {
    const estaSeleccionado = valoresValidos.includes(String($(this).val()));

    $(this).prop("checked", estaSeleccionado);
  });
}

function cargarDatosExpedienteEnFormulario(datos) {
  const expediente = datos.expediente || {};

  const expedienteEditable = datos.editable === true;

  const puedeCrearVersion = datos.puede_crear_version === true;

  const puedeAnular = datos.puede_anular === true;

  const contacto = datos.contacto_emergencia || {};

  const validacion = datos.validacion_hse || {};

  limpiarFormularioBrigadista();

  $("#form_modo").val("EDITAR");

  $("#form_id_brigadista").val(expediente.id_brigadista || "");

  $("#form_numero_version").val(expediente.numero_version ?? 0);

  $("#form_referencia_persona").val(expediente.referencia_persona || "");

  $("#form_nombres_completos").val(expediente.nombres_completos || "");

  $("#form_identificacion").val(expediente.identificacion || "");

  $("#form_area_trabajo").val(String(expediente.FK_area_trabajo || ""));

  $("#form_cargo_actual").val(expediente.cargo_actual || "");

  $("#form_fecha_ingreso_brigada").val(expediente.fecha_ingreso_brigada || "");

  $("#form_antiguedad_empresa").val(expediente.antiguedad_empresa || "");

  $("#form_telefono_contacto").val(expediente.telefono_contacto || "");

  $("#form_em_nombre_contacto").val(contacto.nombre || "");

  $("#form_em_parentesco").val(contacto.parentesco || "");

  $("#form_em_telefono").val(contacto.telefono || "");

  $("#form_grupo_sanguineo").val(String(expediente.FK_grupo_sanguineo || ""));

  const tieneExperiencia = Number(expediente.tiene_experiencia || 0) === 1;

  $(
    tieneExperiencia
      ? "#form_tiene_experiencia_si"
      : "#form_tiene_experiencia_no",
  ).prop("checked", true);

  if (tieneExperiencia) {
    $("#contenedor_experiencia_previa").removeClass("d-none");
  } else {
    $("#contenedor_experiencia_previa").addClass("d-none");
  }

  $("#form_exp_organizacion").val(expediente.exp_organizacion || "");

  marcarOpcionesPorValor(".chk_area_experiencia", expediente.areas_experiencia);

  $("#form_exp_areas_otra").val(expediente.exp_areas_otra || "");

  const seleccionoOtraExperiencia = $(
    ".chk_area_experiencia[data-otra='1']",
  ).is(":checked");

  $("#contenedor_exp_otra").toggleClass("d-none", !seleccionoOtraExperiencia);

  $("#form_exp_areas_otra").prop("required", seleccionoOtraExperiencia);

  $("#form_rol_brigada").val(String(expediente.FK_rol_brigada || ""));

  const esLider = Number(expediente.FK_rol_brigada || 0) === 2;

  $("#contenedor_lider_ha_liderado").toggleClass("d-none", !esLider);

  $('input[name="lider_ha_liderado"]')
    .prop("checked", false)
    .prop("required", esLider);

  if (esLider && expediente.lider_ha_liderado !== null) {
    $(
      'input[name="lider_ha_liderado"]' +
        '[value="' +
        String(expediente.lider_ha_liderado) +
        '"]',
    ).prop("checked", true);
  }

  marcarOpcionesPorValor(".chk_tipo_formacion", expediente.tipos_formacion);

  $("#form_form_recibida_otra").val(expediente.form_recibida_otra || "");

  actualizarCampoOtraFormacion();

  $("#form_acepta_proteccion_datos").prop(
    "checked",
    Number(expediente.acepta_proteccion_datos || 0) === 1,
  );

  $("#form_acepta_declaracion").prop(
    "checked",
    Number(expediente.acepta_declaracion || 0) === 1,
  );

  const firmaTrabajadorDisponible =
    Number(expediente.firma_trabajador_disponible || 0) === 1;

  $("#form_tiene_firma").val(firmaTrabajadorDisponible ? "1" : "0");

  $("#form_firma_trabajador_disponible").val(
    firmaTrabajadorDisponible ? "1" : "0",
  );

  $("#form_firma_nombre_trabajador").val(expediente.nombres_completos || "");

  actualizarFirmaTrabajadorFormulario(firmaTrabajadorDisponible);

  $("#form_estado_participacion").val(
    String(validacion.FK_estado_participacion || 3),
  );

  $("#form_observacion_hse").val(validacion.observacion_hse || "");

  cargarResponsableHseAutenticado();

  const accionTitulo = expedienteEditable ? "Editar" : "Consultar";

  $("#titulo_modal_formulario_brigadista").text(
    accionTitulo +
      " Hoja de Vida del Brigadista - V" +
      String(expediente.numero_version ?? 0),
  );

  actualizarBotonDecisionHse();

  aplicarModoExpediente(expedienteEditable);

  const botonNuevaVersion = $("#btn_crear_nueva_version_brigadista");

  if (puedeCrearVersion) {
    botonNuevaVersion
      .removeClass("d-none")
      .prop("disabled", false)
      .data("id", Number(expediente.id_brigadista || 0));
  } else {
    botonNuevaVersion
      .addClass("d-none")
      .prop("disabled", true)
      .removeData("id");
  }

  const idEstadoParticipacion = Number(validacion.FK_estado_participacion || 3);

  if (idEstadoParticipacion === 1) {
    $("#btn_guardar_borrador_brigadista").html(`
        <i class="fas fa-circle-check me-1"></i>
        Aprobar y cerrar
      `);
  } else if (idEstadoParticipacion === 2) {
    $("#btn_guardar_borrador_brigadista").html(`
        <i class="fas fa-circle-xmark me-1"></i>
        No aprobar y cerrar
      `);
  } else {
    $("#btn_guardar_borrador_brigadista").html(`
        <i class="fas fa-floppy-disk me-1"></i>
        Guardar cambios
      `);
  }

  const botonAnular = $("#btn_anular_expediente_brigadista");

  if (puedeAnular) {
    botonAnular
      .removeClass("d-none")
      .prop("disabled", false)
      .data("id", Number(expediente.id_brigadista || 0));
  } else {
    botonAnular.addClass("d-none").prop("disabled", true).removeData("id");
  }
}

function consultarExpedienteBrigadista(idBrigadista) {
  if (!Number.isInteger(idBrigadista) || idBrigadista <= 0) {
    return;
  }

  Swal.fire({
    title: "Consultando expediente",
    text: "Espere un momento...",
    allowOutsideClick: false,
    didOpen: function () {
      Swal.showLoading();
    },
  });

  $.ajax({
    url: "../DATABASE/brigadistas_consultar.php",
    type: "GET",
    dataType: "json",
    data: {
      id: idBrigadista,
    },

    success: function (respuesta) {
      Swal.close();

      if (respuesta.err || !respuesta.datos) {
        Swal.fire({
          icon: "error",
          title: "No fue posible abrir",
          text: respuesta.mensaje || "No fue posible consultar el expediente.",
        });

        return;
      }

      cargarDatosExpedienteEnFormulario(respuesta.datos);

      const modalBusquedaElemento = document.getElementById(
        "modal_buscar_colaborador",
      );

      const modalBusqueda = bootstrap.Modal.getInstance(modalBusquedaElemento);

      if (modalBusqueda) {
        modalBusqueda.hide();
      }

      setTimeout(function () {
        const modalElemento = document.getElementById(
          "modal_formulario_brigadista",
        );

        const modalFormulario =
          bootstrap.Modal.getOrCreateInstance(modalElemento);

        modalFormulario.show();
      }, 300);
    },

    error: function (xhr) {
      let mensaje = "No fue posible consultar el expediente.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      Swal.fire({
        icon: "error",
        title: "Error al consultar",
        text: mensaje,
      });
    },
  });
}

function probarActualizacionBrigadista(datosFormulario) {
  const boton = $("#btn_siguiente_formulario_brigadista");

  const contenidoOriginal = boton.html();

  boton.prop("disabled", true).html(`
      <span
        class="spinner-border spinner-border-sm me-1"
        role="status"
        aria-hidden="true"
      ></span>
      Probando edición...
    `);

  const datosPrueba = {
    ...datosFormulario,
    modo_prueba: 1,
  };

  $.ajax({
    url: "../DATABASE/brigadistas_actualizar.php",
    type: "POST",
    dataType: "json",
    contentType: "application/json; charset=utf-8",

    data: JSON.stringify(datosPrueba),

    success: function (respuesta) {
      if (respuesta.err || !respuesta.datos) {
        mostrarMensajeValidacionFormulario(
          respuesta.mensaje || "No fue posible validar la actualización.",
          "danger",
        );

        return;
      }

      const idRespuesta = Number(respuesta.datos.id_brigadista || 0);

      if (idRespuesta !== Number(datosFormulario.id_brigadista)) {
        mostrarMensajeValidacionFormulario(
          "El expediente validado no coincide con el expediente abierto.",
          "danger",
        );

        return;
      }

      mostrarMensajeValidacionFormulario(respuesta.mensaje, "success");

      $("#btn_guardar_borrador_brigadista")
        .removeClass("d-none")
        .prop("disabled", false);

      const mensajeValidacion = document.getElementById(
        "mensaje_validacion_formulario",
      );

      if (mensajeValidacion) {
        mensajeValidacion.scrollIntoView({
          behavior: "smooth",
          block: "center",
        });
      }

      console.info("Resultado de la prueba de edición:", respuesta);
    },

    error: function (xhr) {
      let mensaje = "No fue posible ejecutar la prueba de edición.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error(
        "Error en prueba de edición:",
        xhr.status,
        xhr.responseText,
      );

      mostrarMensajeValidacionFormulario(mensaje, "danger");
    },

    complete: function () {
      boton.prop("disabled", false).html(contenidoOriginal);
    },
  });
}

function aplicarModoExpediente(editable) {
  const formulario = $("#form_hoja_vida_brigadista");

  const botonValidar = $("#btn_siguiente_formulario_brigadista");

  const botonGuardar = $("#btn_guardar_borrador_brigadista");

  $("#form_expediente_editable").val(editable ? "1" : "0");

  formulario
    .find("input, select, textarea")
    .not(
      "#form_modo, " +
        "#form_id_brigadista, " +
        "#form_numero_version, " +
        "#form_expediente_editable",
    )
    .prop("disabled", !editable);

  $("#form_nombres_completos").prop("readonly", true);

  $("#form_identificacion").prop("readonly", true);

  $("#form_cargo_actual").prop("readonly", true);

  $("#form_telefono_contacto").prop("readonly", !editable);

  $("#form_firma_nombre_trabajador").prop("readonly", true);

  $("#form_responsable_hse").prop("readonly", true);

  if (editable) {
    botonValidar.removeClass("d-none").prop("disabled", false);

    return;
  }

  botonValidar.addClass("d-none").prop("disabled", true);

  botonGuardar.addClass("d-none").prop("disabled", true);

  $("#mensaje_validacion_formulario")
    .removeClass(
      "d-none alert-success alert-danger " + "alert-warning alert-info",
    )
    .addClass("alert alert-info").html(`
      <i class="fas fa-lock me-1"></i>
      Este expediente está cerrado y se muestra
      únicamente para consulta.
    `);
}

function crearNuevaVersionReal(idBrigadista) {
  Swal.fire({
    title: "Creando nueva versión",
    text: "No cierre la ventana mientras se completa la operación.",
    allowOutsideClick: false,
    didOpen: function () {
      Swal.showLoading();
    },
  });

  $.ajax({
    url: "../DATABASE/" + "brigadistas_nueva_version.php",
    type: "POST",
    dataType: "json",
    contentType: "application/json; charset=utf-8",

    data: JSON.stringify({
      id_brigadista: idBrigadista,
    }),

    success: function (respuesta) {
      if (respuesta.err || !respuesta.datos) {
        Swal.fire({
          icon: "error",
          title: "No fue posible crear la versión",
          text: respuesta.mensaje || "No fue posible completar la operación.",
        });

        return;
      }

      const idNuevaVersion = Number(respuesta.datos.id_nueva_version || 0);

      Swal.fire({
        icon: "success",
        title: "Nueva versión creada",
        text: respuesta.mensaje,
        confirmButtonText:
          "Abrir V" + String(respuesta.datos.nueva_version || ""),
        allowOutsideClick: false,
      }).then(function () {
        cargarBrigadistas();

        const modalActualElemento = document.getElementById(
          "modal_formulario_brigadista",
        );

        const modalActual = bootstrap.Modal.getInstance(modalActualElemento);

        if (modalActual) {
          modalActual.hide();
        }

        setTimeout(function () {
          consultarExpedienteBrigadista(idNuevaVersion);
        }, 400);
      });

      console.info("Nueva versión creada:", respuesta.datos);
    },

    error: function (xhr) {
      let mensaje = "No fue posible crear la nueva versión.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error(
        "Error al crear nueva versión:",
        xhr.status,
        xhr.responseText,
      );

      Swal.fire({
        icon: "error",
        title: "Error al crear la versión",
        text: mensaje,
      });
    },
  });
}

function obtenerClaseVersionExpediente(estado) {
  const estadoNormalizado = String(estado || "").toUpperCase();

  const clases = {
    BORRADOR: "bg-secondary",
    "EN REVISION": "bg-warning text-dark",
    CERRADO: "bg-success",
    REEMPLAZADO: "bg-info text-dark",
    ANULADO: "bg-danger",
  };

  return clases[estadoNormalizado] || "bg-secondary";
}

function obtenerClaseParticipacionVersion(participacion) {
  const valor = String(participacion || "").toLowerCase();

  if (valor === "aprobado") {
    return "bg-success";
  }

  if (valor === "no aprobado") {
    return "bg-danger";
  }

  return "bg-warning text-dark";
}

function abrirHistorialBrigadista(idBrigadista) {
  if (!Number.isInteger(idBrigadista) || idBrigadista <= 0) {
    Swal.fire({
      icon: "error",
      title: "Expediente no válido",
      text: "No fue posible consultar el historial.",
    });

    return;
  }

  Swal.fire({
    title: "Consultando historial",
    text: "Espere un momento...",
    allowOutsideClick: false,

    didOpen: function () {
      Swal.showLoading();
    },
  });

  $.ajax({
    url: "../DATABASE/" + "brigadistas_consultar.php",

    type: "GET",

    dataType: "json",

    data: {
      id: idBrigadista,
    },

    success: function (respuesta) {
      Swal.close();

      if (respuesta.err || !respuesta.datos) {
        Swal.fire({
          icon: "error",
          title: "No fue posible abrir el historial",
          text: respuesta.mensaje || "La respuesta del servidor no es válida.",
        });

        return;
      }

      const datos = respuesta.datos;

      const expediente = datos.expediente || {};

      const versiones = Array.isArray(datos.historial_versiones)
        ? datos.historial_versiones
        : [];

      const operativo = Array.isArray(datos.historial_operativo)
        ? datos.historial_operativo
        : [];

      $("#titulo_modal_historial_brigadista").text("Historial del brigadista");

      $("#subtitulo_modal_historial_brigadista").text(
        String(expediente.nombres_completos || "Expediente") +
          " | Versión actual V" +
          String(expediente.numero_version ?? 0),
      );

      $("#total_historial_versiones_modal").text(versiones.length);

      $("#total_historial_operativo_modal").text(operativo.length);

      const listaVersiones = $("#lista_versiones_modal");

      const listaOperativo = $("#lista_operativo_modal");

      listaVersiones.empty();
      listaOperativo.empty();

      if (versiones.length === 0) {
        listaVersiones.html(`
          <div
            class="text-center text-muted py-4"
          >
            No existe historial de versiones.
          </div>
        `);
      }

      versiones.forEach(function (version) {
        const numeroVersion = Number(version.numero_version || 0);

        const estadoExpediente = String(version.estado_expediente || "");

        const participacion = String(
          version.estado_participacion || "Pendiente",
        );

        const esActual = Number(version.es_version_actual || 0) === 1;

        listaVersiones.append(`
            <div
              class="list-group-item px-0 py-3"
            >
              <div
                class="d-flex flex-wrap
                       justify-content-between
                       align-items-start gap-2"
              >
                <div>
                  <div class="fw-semibold">
                    Versión ${numeroVersion}

                    ${
                      esActual
                        ? `
                          <span
                            class="badge bg-primary ms-1"
                          >
                            Actual
                          </span>
                        `
                        : ""
                    }
                  </div>

                  <div class="mt-2">
                    <span
                      class="badge ${obtenerClaseVersionExpediente(
                        estadoExpediente,
                      )}"
                    >
                      ${escaparHtml(estadoExpediente)}
                    </span>

                    <span
                      class="badge ${obtenerClaseParticipacionVersion(
                        participacion,
                      )} ms-1"
                    >
                      ${escaparHtml(participacion)}
                    </span>
                  </div>

                  <small
                    class="text-muted d-block mt-2"
                  >
                    Actualizado:
                    ${escaparHtml(
                      version.fecha_actualizacion ||
                        version.fecha_creacion ||
                        "",
                    )}
                  </small>
                </div>

                <button
                  type="button"
                  class="btn btn-sm
                         btn-outline-primary
                         btn_ver_version_desde_modal"
                  data-id="${Number(version.id_brigadista || 0)}"
                >
                  <i class="fas fa-eye me-1"></i>
                  Ver
                </button>
              </div>
            </div>
          `);
      });

      if (operativo.length === 0) {
        listaOperativo.html(`
          <div
            class="text-center text-muted py-4"
          >
            No existe historial operativo.
          </div>
        `);
      }

      operativo.forEach(function (registro) {
        const codigo = String(registro.codigo || "").toUpperCase();

        const esActual = Number(registro.es_actual || 0) === 1;

        const claseEstado = codigo === "ACTIVO" ? "bg-success" : "bg-secondary";

        listaOperativo.append(`
            <div
              class="list-group-item px-0 py-3"
            >
              <div
                class="d-flex flex-wrap
                       justify-content-between
                       align-items-start gap-2"
              >
                <div>
                  <span
                    class="badge ${claseEstado}"
                  >
                    ${escaparHtml(codigo)}
                  </span>

                  ${
                    esActual
                      ? `
                        <span
                          class="badge bg-primary ms-1"
                        >
                          Actual
                        </span>
                      `
                      : ""
                  }

                  <div class="small mt-2">
                    ${escaparHtml(registro.motivo || "")}
                  </div>

                  <small
                    class="text-muted d-block mt-2"
                  >
                    Desde:
                    ${escaparHtml(registro.fecha_inicio || "")}

                    ${
                      registro.fecha_fin
                        ? " | Hasta: " + escaparHtml(registro.fecha_fin)
                        : ""
                    }
                  </small>
                </div>

                <small class="text-muted">
                  ${escaparHtml(registro.usuario_accion || "")}
                </small>
              </div>
            </div>
          `);
      });

      const tabVersiones = document.getElementById("tab_versiones_brigadista");

      if (tabVersiones) {
        bootstrap.Tab.getOrCreateInstance(tabVersiones).show();
      }

      const modalElemento = document.getElementById(
        "modal_historial_brigadista",
      );

      if (!modalElemento) {
        Swal.fire({
          icon: "error",
          title: "Modal de historial no disponible",
          text: "No fue posible mostrar el historial.",
        });

        return;
      }

      const modal = bootstrap.Modal.getOrCreateInstance(modalElemento);

      modal.show();
    },

    error: function (xhr) {
      let mensaje = "No fue posible consultar el historial.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      Swal.fire({
        icon: "error",
        title: "Error al consultar el historial",
        text: mensaje,
      });
    },
  });
}

function anularExpedienteReal(idBrigadista, motivo) {
  Swal.fire({
    title: "Anulando expediente",
    text: "No cierre la ventana mientras se completa la operación.",
    allowOutsideClick: false,
    returnFocus: false,

    didOpen: function () {
      Swal.showLoading();
    },
  });

  $.ajax({
    url: "../DATABASE/" + "brigadistas_anular.php",

    type: "POST",

    dataType: "json",

    contentType: "application/json; charset=utf-8",

    data: JSON.stringify({
      id_brigadista: idBrigadista,
      motivo: motivo,
    }),

    success: function (respuesta) {
      if (respuesta.err || !respuesta.datos) {
        Swal.fire({
          icon: "error",
          title: "No fue posible anular",
          text: respuesta.mensaje || "No fue posible completar la anulación.",
          returnFocus: false,
        });

        return;
      }

      const idVersionRestaurada = Number(
        respuesta.datos.id_version_restaurada || 0,
      );

      Swal.fire({
        icon: "success",
        title: "Expediente anulado",
        text: respuesta.mensaje,
        confirmButtonText: "Abrir versión restaurada",
        allowOutsideClick: false,
        returnFocus: false,
      }).then(function () {
        cargarBrigadistas();

        const modalElemento = document.getElementById(
          "modal_formulario_brigadista",
        );

        const modalFormulario = bootstrap.Modal.getInstance(modalElemento);

        if (modalFormulario) {
          modalFormulario.hide();
        }

        setTimeout(function () {
          consultarExpedienteBrigadista(idVersionRestaurada);
        }, 400);
      });

      console.info("Anulación completada:", respuesta.datos);
    },

    error: function (xhr) {
      let mensaje = "No fue posible anular el expediente.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error(
        "Error al anular expediente:",
        xhr.status,
        xhr.responseText,
      );

      Swal.fire({
        icon: "error",
        title: "Error al anular expediente",
        text: mensaje,
        returnFocus: false,
      });
    },
  });
}

function abrirPdfBrigadista(idBrigadista) {
  if (!Number.isInteger(idBrigadista) || idBrigadista <= 0) {
    Swal.fire({
      icon: "error",
      title: "Expediente no válido",
      text: "No fue posible identificar el expediente.",
    });

    return;
  }

  const modalElemento = document.getElementById("modal_pdf_brigadista");

  const visorPdf = document.getElementById("visor_pdf_brigadista");

  const mensajeCarga = document.getElementById("mensaje_carga_pdf_brigadista");

  const botonDescarga = document.getElementById("btn_descargar_pdf_brigadista");

  if (!modalElemento || !visorPdf || !mensajeCarga || !botonDescarga) {
    Swal.fire({
      icon: "error",
      title: "Visor no disponible",
      text: "No fue posible abrir la vista previa del PDF.",
    });

    return;
  }

  const urlBase =
    "../PDF/brigadistas_hoja_vida.php?id=" + encodeURIComponent(idBrigadista);

  const urlVista = urlBase + "&modo=ver&ts=" + Date.now();

  const urlDescarga = urlBase + "&modo=descargar";

  $("#subtitulo_modal_pdf_brigadista").text(
    "Vista previa del expediente " + idBrigadista,
  );

  mensajeCarga.classList.remove("d-none");

  mensajeCarga.innerHTML =
    '<i class="fas fa-spinner fa-spin me-1"></i>' +
    "Preparando la vista previa del documento...";

  botonDescarga.setAttribute("href", urlDescarga);

  visorPdf.onload = function () {
    mensajeCarga.classList.add("d-none");
  };

  visorPdf.src = urlVista;

  const modalPdf = bootstrap.Modal.getOrCreateInstance(modalElemento);

  modalPdf.show();
}

$(document).on("input", "#form_telefono_contacto", function () {
  const valorLimpio = String($(this).val() || "")
    .replace(/[^0-9]/g, "")
    .slice(0, 15);

  $(this).val(valorLimpio);
});

$(document).on("input", "#form_em_telefono", function () {
  const valorLimpio = String($(this).val() || "")
    .replace(/[^0-9]/g, "")
    .slice(0, 15);

  $(this).val(valorLimpio);
});

$(document).on(
  "click",
  "#btn_siguiente_formulario_brigadista",
  function (event) {
    event.preventDefault();

    const telefonoContacto = String(
      $("#form_telefono_contacto").val() || "",
    ).trim();

    if (!/^[0-9]{7,15}$/.test(telefonoContacto)) {
      mostrarMensajeValidacionFormulario(
        "Ingrese un teléfono de contacto válido de 7 a 15 dígitos.",
        "danger",
      );

      $("#form_telefono_contacto").trigger("focus");

      return;
    }

    const formulario = document.getElementById("form_hoja_vida_brigadista");

    $("#mensaje_validacion_formulario").addClass("d-none").empty();

    /*
     * Validaciones HTML:
     * área, fecha, antigüedad, contacto,
     * grupo sanguíneo, experiencia, rol,
     * liderazgo, campos "Otra" y aceptaciones.
     */
    if (formulario && !formulario.checkValidity()) {
      formulario.reportValidity();

      mostrarMensajeValidacionFormulario(
        "Complete todos los campos obligatorios del formulario.",
        "danger",
      );

      return;
    }

    /*
     * Validar áreas de experiencia.
     */
    const tieneExperiencia =
      $('input[name="tiene_experiencia"]:checked').val() === "1";

    if (tieneExperiencia) {
      const totalAreasExperiencia = $(".chk_area_experiencia:checked").length;

      if (totalAreasExperiencia === 0) {
        $("#error_areas_experiencia").removeClass("d-none");

        mostrarMensajeValidacionFormulario(
          "Seleccione al menos un área de experiencia.",
          "danger",
        );

        const contenedorExperiencia = document.getElementById(
          "contenedor_areas_experiencia",
        );

        if (contenedorExperiencia) {
          contenedorExperiencia.scrollIntoView({
            behavior: "smooth",
            block: "center",
          });
        }

        return;
      }
    }

    $("#error_areas_experiencia").addClass("d-none");

    /*
     * Validar formación recibida.
     */
    const totalFormaciones = $(".chk_tipo_formacion:checked").length;

    if (totalFormaciones === 0) {
      $("#error_tipos_formacion").removeClass("d-none");

      mostrarMensajeValidacionFormulario(
        "Seleccione al menos una opción de formación.",
        "danger",
      );

      const contenedorFormacion = document.getElementById(
        "contenedor_tipos_formacion",
      );

      if (contenedorFormacion) {
        contenedorFormacion.scrollIntoView({
          behavior: "smooth",
          block: "center",
        });
      }

      return;
    }

    $("#error_tipos_formacion").addClass("d-none");

    /*
     * Confirmar aceptaciones.
     */
    const aceptaDatos = $("#form_acepta_proteccion_datos").is(":checked");

    const aceptaDeclaracion = $("#form_acepta_declaracion").is(":checked");

    if (!aceptaDatos || !aceptaDeclaracion) {
      mostrarMensajeValidacionFormulario(
        "Debe aceptar la protección de datos y la declaración del brigadista.",
        "danger",
      );

      return;
    }

    /*
     * Validar la decisión HSE.
     */
    const puedeValidarHse = $("#form_puede_validar_hse").val() === "1";

    if (!puedeValidarHse) {
      mostrarMensajeValidacionFormulario(
        "No fue posible autorizar al responsable de la decisión HSE.",
        "danger",
      );

      return;
    }

    const idEstadoParticipacion = Number(
      $("#form_estado_participacion").val() || 0,
    );

    const estadosParticipacionValidos = [1, 2, 3];

    if (!estadosParticipacionValidos.includes(idEstadoParticipacion)) {
      mostrarMensajeValidacionFormulario(
        "Seleccione un estado de participación válido.",
        "danger",
      );

      return;
    }

    const observacionHse = String(
      $("#form_observacion_hse").val() || "",
    ).trim();

    /*
     * 2 = No aprobado.
     */
    if (idEstadoParticipacion === 2 && observacionHse === "") {
      mostrarMensajeValidacionFormulario(
        "Ingrese obligatoriamente el motivo de la no aprobación.",
        "danger",
      );

      $("#form_observacion_hse").trigger("focus");

      return;
    }

    const firmaHseDisponible = $("#form_firma_hse_disponible").val() === "1";

    /*
     * Aprobado o No aprobado requieren firma HSE.
     * Pendiente puede continuar sin firma HSE.
     */
    if (
      (idEstadoParticipacion === 1 || idEstadoParticipacion === 2) &&
      !firmaHseDisponible
    ) {
      mostrarMensajeValidacionFormulario(
        "La firma del responsable es obligatoria para aprobar o marcar como no aprobado.",
        "danger",
      );

      return;
    }

    /*
     * Comprobar disponibilidad de la firma del trabajador.
     *
     * La falta de firma no impide validar el formulario
     * como borrador, pero impide enviarlo a revisión.
     */
    const firmaDisponible =
      $("#form_firma_trabajador_disponible").val() === "1";

    if (!firmaDisponible) {
      mostrarMensajeValidacionFormulario(
        "El formulario está completo, pero el colaborador " +
          "no tiene firma disponible. Podrá guardarse como " +
          "borrador, pero no enviarse a revisión.",
        "warning",
      );

      const mensajeValidacion = document.getElementById(
        "mensaje_validacion_formulario",
      );

      if (mensajeValidacion) {
        mensajeValidacion.scrollIntoView({
          behavior: "smooth",
          block: "center",
        });
      }

      console.info(
        "Formulario completo, pero sin firma disponible. Sin guardado.",
      );

      return;
    }

    /*
     * Validación completada.
     * Todavía no se envía información al servidor.
     */

    const datosFormulario = obtenerDatosFormularioBrigadista();

    console.info("Datos preparados para el guardado:", datosFormulario);

    if (datosFormulario.modo === "EDITAR") {
      probarActualizacionBrigadista(datosFormulario);

      return;
    }

    probarGuardadoBrigadista(datosFormulario);

    return;

    mostrarMensajeValidacionFormulario(
      "El formulario está completo y pasó todas las validaciones. Todavía no se ha guardado información.",
      "success",
    );

    const mensajeValidacion = document.getElementById(
      "mensaje_validacion_formulario",
    );

    if (mensajeValidacion) {
      mensajeValidacion.scrollIntoView({
        behavior: "smooth",
        block: "center",
      });
    }

    console.info("Formulario completo validado. Sin guardado.");
  },
);

$(document).on("click", "#btn_buscar_colaborador_roles", function (event) {
  event.preventDefault();

  buscarColaboradorRoles();
});

$(document).on(
  "keydown",
  "#buscar_colaborador_identificacion",
  function (event) {
    if (event.key !== "Enter") {
      return;
    }

    event.preventDefault();

    buscarColaboradorRoles();
  },
);

$(document).on("input", "#buscar_colaborador_identificacion", function () {
  const valorLimpio = String($(this).val() || "")
    .replace(/[^0-9]/g, "")
    .slice(0, 10);

  $(this).val(valorLimpio);
});

$(document).on("click", "#btn_abrir_expediente_actual", function (event) {
  event.preventDefault();

  const idExpediente = Number($(this).data("id"));

  consultarExpedienteBrigadista(idExpediente);
});

$(document).on("click", "#btn_continuar_nuevo_brigadista", function (event) {
  event.preventDefault();

  const referenciaPersona = String(
    $("#buscar_referencia_persona").val() || "",
  ).trim();

  const identificacion = String(
    $("#buscar_resultado_identificacion").val() || "",
  ).trim();

  const nombres = String($("#buscar_resultado_nombres").val() || "").trim();

  const cargo = String($("#buscar_resultado_cargo").val() || "").trim();

  const telefono = String($("#buscar_resultado_telefono").val() || "").trim();

  const tieneFirma = $("#buscar_tiene_firma").val() === "1";

  if (
    referenciaPersona === "" ||
    !/^[0-9]{10}$/.test(identificacion) ||
    nombres === ""
  ) {
    mostrarMensajeBusquedaColaborador(
      "Primero busque y seleccione un colaborador.",
      "danger",
    );

    return;
  }

  limpiarFormularioBrigadista();

  $("#form_referencia_persona").val(referenciaPersona);

  $("#form_identificacion").val(identificacion);

  $("#form_nombres_completos").val(nombres);

  $("#form_firma_nombre_trabajador").val(nombres);

  $("#form_cargo_actual").val(cargo);

  const telefonoRolesValido = /^[0-9]{7,15}$/.test(telefono);

  $("#form_telefono_contacto").val(telefonoRolesValido ? telefono : "");

  $("#form_tiene_firma").val(tieneFirma ? "1" : "0");

  $("#form_firma_trabajador_disponible").val(tieneFirma ? "1" : "0");

  actualizarFirmaTrabajadorFormulario(tieneFirma);

  cargarResponsableHseAutenticado();

  mostrarFirmaEnFormulario(tieneFirma);

  const modalBusquedaElemento = document.getElementById(
    "modal_buscar_colaborador",
  );

  const modalBusqueda = bootstrap.Modal.getInstance(modalBusquedaElemento);

  if (modalBusqueda) {
    modalBusqueda.hide();
  }

  setTimeout(function () {
    const modalFormularioElemento = document.getElementById(
      "modal_formulario_brigadista",
    );

    const modalFormulario = bootstrap.Modal.getOrCreateInstance(
      modalFormularioElemento,
    );

    modalFormulario.show();
  }, 300);
});

$(document).on("click", "#btn_nuevo_brigadista", function (event) {
  event.preventDefault();

  limpiarBusquedaColaborador();

  const modalElemento = document.getElementById("modal_buscar_colaborador");

  const modal = bootstrap.Modal.getOrCreateInstance(modalElemento);

  modal.show();

  setTimeout(function () {
    $("#buscar_colaborador_identificacion").trigger("focus");
  }, 300);
});

$(document).on("click", "#btn_filtrar_brigadistas", function (event) {
  event.preventDefault();

  cargarBrigadistas();
});

$(document).on("click", "#btn_limpiar_filtros_brigadistas", function (event) {
  event.preventDefault();

  $("#fil_brigadista_busqueda").val("");
  $("#fil_brigadista_area").val("");
  $("#fil_brigadista_rol").val("");
  $("#fil_brigadista_expediente").val("");
  $("#fil_brigadista_participacion").val("");
  $("#fil_brigadista_operativo").val("");

  cargarBrigadistas();
});

$(document).on("click", ".btn_ver_brigadista", function (event) {
  event.preventDefault();

  const idBrigadista = Number($(this).data("id") || 0);

  if (!Number.isInteger(idBrigadista) || idBrigadista <= 0) {
    Swal.fire({
      icon: "error",
      title: "Expediente no válido",
      text: "No fue posible identificar el expediente.",
    });

    return;
  }

  consultarExpedienteBrigadista(idBrigadista);
});

$(document).on("click", ".btn_ver_version_historial", function (event) {
  event.preventDefault();

  const idVersion = Number($(this).data("id") || 0);

  if (!Number.isInteger(idVersion) || idVersion <= 0) {
    Swal.fire({
      icon: "error",
      title: "Versión no válida",
      text: "No fue posible identificar la versión seleccionada.",
    });

    return;
  }

  consultarExpedienteBrigadista(idVersion);
});

$(document).on("change", 'input[name="tiene_experiencia"]', function () {
  const tieneExperiencia = $(this).val() === "1";

  if (tieneExperiencia) {
    $("#contenedor_experiencia_previa").removeClass("d-none");

    return;
  }

  $("#contenedor_experiencia_previa").addClass("d-none");

  $("#form_exp_organizacion").val("");

  $(".chk_area_experiencia").prop("checked", false);

  $("#contenedor_exp_otra").addClass("d-none");

  $("#form_exp_areas_otra").val("").prop("required", false);

  $("#error_areas_experiencia").addClass("d-none");
});

$(document).on("change", ".chk_area_experiencia", function () {
  const otraSeleccionada = $('.chk_area_experiencia[data-otra="1"]').is(
    ":checked",
  );

  if (otraSeleccionada) {
    $("#contenedor_exp_otra").removeClass("d-none");

    $("#form_exp_areas_otra").prop("required", true);

    return;
  }

  $("#contenedor_exp_otra").addClass("d-none");

  $("#form_exp_areas_otra").val("").prop("required", false);
});

$(document).on("change", "#form_rol_brigada", function () {
  const idRol = Number($(this).val() || 0);

  /*
   * Según el catálogo:
   * 1 = Brigadista Integral
   * 2 = Líder de Brigada de Emergencia Integral
   */
  const esLider = idRol === 2;

  if (esLider) {
    $("#contenedor_lider_ha_liderado").removeClass("d-none");

    $('input[name="lider_ha_liderado"]').prop("required", true);

    return;
  }

  $("#contenedor_lider_ha_liderado").addClass("d-none");

  $('input[name="lider_ha_liderado"]')
    .prop("checked", false)
    .prop("required", false);
});

$(document).on("change", ".chk_tipo_formacion", function () {
  const opcionActual = $(this);

  const esNinguna =
    opcionActual.data("ninguna") === 1 || opcionActual.data("ninguna") === "1";

  if (esNinguna && opcionActual.is(":checked")) {
    $(".chk_tipo_formacion").not(opcionActual).prop("checked", false);

    $("#contenedor_formacion_otra").addClass("d-none");

    $("#form_form_recibida_otra").val("").prop("required", false);
  }

  if (!esNinguna && opcionActual.is(":checked")) {
    $('.chk_tipo_formacion[data-ninguna="1"]').prop("checked", false);
  }

  actualizarCampoOtraFormacion();

  if ($(".chk_tipo_formacion:checked").length > 0) {
    $("#error_tipos_formacion").addClass("d-none");
  }
});

$(document).on(
  "input change",
  "#form_hoja_vida_brigadista " +
    "input, " +
    "#form_hoja_vida_brigadista " +
    "select, " +
    "#form_hoja_vida_brigadista " +
    "textarea",
  function () {
    $("#btn_guardar_borrador_brigadista").addClass("d-none");
  },
);

$(document).on("click", "#btn_guardar_borrador_brigadista", function (event) {
  event.preventDefault();

  const formulario = document.getElementById("form_hoja_vida_brigadista");

  if (formulario && !formulario.checkValidity()) {
    formulario.reportValidity();

    $("#btn_guardar_borrador_brigadista").addClass("d-none");

    mostrarMensajeValidacionFormulario(
      "El formulario cambió. Valídelo nuevamente antes de guardar.",
      "warning",
    );

    return;
  }

  const datosFormulario = obtenerDatosFormularioBrigadista();

  const idEstadoParticipacion = Number(
    datosFormulario.FK_estado_participacion || 3,
  );

  let tituloConfirmacion = "Guardar expediente pendiente";

  let textoConfirmacion =
    "El expediente se guardará como BORRADOR y podrá continuar editándose.";

  let textoBotonConfirmacion = "Sí, guardar pendiente";

  let iconoConfirmacion = "question";

  if (idEstadoParticipacion === 1) {
    tituloConfirmacion = "Aprobar y cerrar expediente";

    textoConfirmacion =
      "El expediente quedará CERRADO con participación Aprobada. Esta decisión no podrá editarse como borrador.";

    textoBotonConfirmacion = "Sí, aprobar y cerrar";

    iconoConfirmacion = "warning";
  }

  if (idEstadoParticipacion === 2) {
    tituloConfirmacion = "No aprobar y cerrar expediente";

    textoConfirmacion =
      "El expediente quedará CERRADO como No aprobado y conservará la observación registrada.";

    textoBotonConfirmacion = "Sí, no aprobar y cerrar";

    iconoConfirmacion = "warning";
  }

  Swal.fire({
    icon: iconoConfirmacion,
    title: tituloConfirmacion,
    text: textoConfirmacion,
    showCancelButton: true,
    confirmButtonText: textoBotonConfirmacion,
    cancelButtonText: "Cancelar",
    reverseButtons: true,
    allowOutsideClick: false,
  }).then(function (resultado) {
    if (!resultado.isConfirmed) {
      return;
    }

    guardarBorradorBrigadista(datosFormulario);
  });
});

$(document).on("change", "#form_estado_participacion", function () {
  const idEstado = Number($(this).val() || 0);

  const puedeValidar = $("#form_puede_validar_hse").val() === "1";

  if (!puedeValidar) {
    $(this).val("3");
    return;
  }

  actualizarBotonDecisionHse();

  const esNoAprobado = idEstado === 2;

  $("#form_observacion_hse").prop("required", esNoAprobado);

  if (esNoAprobado) {
    $("#form_observacion_hse")
      .attr(
        "placeholder",
        "Explique obligatoriamente el motivo de la no aprobación",
      )
      .trigger("focus");

    return;
  }

  $("#form_observacion_hse").attr("placeholder", "Ingrese una observación");
});

$(document).on(
  "click",
  "#btn_crear_nueva_version_brigadista",
  function (event) {
    event.preventDefault();

    const idBrigadista = Number($(this).data("id") || 0);

    if (!Number.isInteger(idBrigadista) || idBrigadista <= 0) {
      Swal.fire({
        icon: "error",
        title: "Expediente no válido",
        text: "No fue posible identificar el expediente base.",
      });

      return;
    }

    Swal.fire({
      icon: "question",
      title: "Crear nueva versión",
      text:
        "Se comprobará que el expediente pueda generar " +
        "una nueva versión. Esta prueba no realizará cambios.",
      showCancelButton: true,
      confirmButtonText: "Comprobar",
      cancelButtonText: "Cancelar",
      reverseButtons: true,
      allowOutsideClick: false,
    }).then(function (resultado) {
      if (!resultado.isConfirmed) {
        return;
      }

      Swal.fire({
        title: "Comprobando expediente",
        text: "Espere un momento...",
        allowOutsideClick: false,
        didOpen: function () {
          Swal.showLoading();
        },
      });

      $.ajax({
        url: "../DATABASE/" + "brigadistas_nueva_version.php",
        type: "POST",
        dataType: "json",
        contentType: "application/json; charset=utf-8",

        data: JSON.stringify({
          id_brigadista: idBrigadista,
          modo_prueba: 1,
        }),

        success: function (respuesta) {
          if (respuesta.err || !respuesta.datos) {
            Swal.fire({
              icon: "error",
              title: "No fue posible continuar",
              text:
                respuesta.mensaje || "No fue posible comprobar el expediente.",
            });

            return;
          }

          const numeroNuevaVersion = Number(respuesta.datos.nueva_version || 0);

          Swal.fire({
            icon: "warning",
            title: "Crear versión " + String(numeroNuevaVersion),
            html:
              "La prueba terminó correctamente.<br><br>" +
              "La versión actual quedará como " +
              "<strong>REEMPLAZADA</strong> y se creará " +
              "la versión " +
              "<strong>V" +
              String(numeroNuevaVersion) +
              "</strong> como BORRADOR/Pendiente.<br><br>" +
              "La versión anterior conservará su información, " +
              "firmas y auditoría.",
            showCancelButton: true,
            confirmButtonText: "Sí, crear nueva versión",
            cancelButtonText: "Cancelar",
            reverseButtons: true,
            allowOutsideClick: false,
          }).then(function (confirmacion) {
            if (!confirmacion.isConfirmed) {
              return;
            }

            crearNuevaVersionReal(idBrigadista);
          });

          console.info("Prueba de nueva versión:", respuesta);
        },

        error: function (xhr) {
          let mensaje = "No fue posible comprobar el expediente.";

          if (xhr.responseJSON && xhr.responseJSON.mensaje) {
            mensaje = xhr.responseJSON.mensaje;
          }

          console.error(
            "Error al comprobar nueva versión:",
            xhr.status,
            xhr.responseText,
          );

          Swal.fire({
            icon: "error",
            title: "Error de validación",
            text: mensaje,
          });
        },
      });
    });
  },
);

$(document).on("click", "#btn_anular_expediente_brigadista", function (event) {
  event.preventDefault();

  const idBrigadista = Number($(this).data("id") || 0);

  if (!Number.isInteger(idBrigadista) || idBrigadista <= 0) {
    Swal.fire({
      icon: "error",
      title: "Expediente no válido",
      text: "No fue posible identificar el expediente.",
    });

    return;
  }

  const modalFormulario = document.getElementById(
    "modal_formulario_brigadista",
  );

  Swal.fire({
    target: modalFormulario || document.body,

    icon: "warning",
    title: "Probar anulación",

    input: "textarea",

    inputLabel: "Motivo de la anulación",

    inputPlaceholder: "Explique por qué debe anularse esta versión...",

    inputAttributes: {
      maxlength: "500",
      rows: "4",
      autocomplete: "off",
    },

    showCancelButton: true,

    confirmButtonText: "Comprobar anulación",

    cancelButtonText: "Cancelar",

    reverseButtons: true,

    allowOutsideClick: false,

    returnFocus: false,

    didOpen: function () {
      const campoMotivo = Swal.getInput();

      if (!campoMotivo) {
        return;
      }

      campoMotivo.removeAttribute("readonly");

      campoMotivo.removeAttribute("disabled");

      setTimeout(function () {
        campoMotivo.focus();
      }, 100);
    },

    inputValidator: function (valor) {
      const motivo = String(valor || "").trim();

      if (motivo.length < 10) {
        return "Ingrese un motivo de al menos " + "10 caracteres.";
      }

      if (motivo.length > 500) {
        return "El motivo no puede superar " + "los 500 caracteres.";
      }

      return undefined;
    },
  }).then(function (resultado) {
    if (!resultado.isConfirmed) {
      return;
    }

    const motivo = String(resultado.value || "").trim();

    Swal.fire({
      target: modalFormulario || document.body,

      title: "Comprobando anulación",

      text: "La prueba no realizará cambios permanentes.",

      allowOutsideClick: false,

      returnFocus: false,

      didOpen: function () {
        Swal.showLoading();
      },
    });

    $.ajax({
      url: "../DATABASE/" + "brigadistas_anular.php",

      type: "POST",

      dataType: "json",

      contentType: "application/json; charset=utf-8",

      data: JSON.stringify({
        id_brigadista: idBrigadista,
        motivo: motivo,
        modo_prueba: 1,
      }),

      success: function (respuesta) {
        if (respuesta.err || !respuesta.datos) {
          Swal.fire({
            target: modalFormulario || document.body,

            icon: "error",

            title: "No fue posible anular",

            text: respuesta.mensaje || "No fue posible probar la anulación.",

            returnFocus: false,
          });

          return;
        }

        Swal.fire({
          target: modalFormulario || document.body,

          icon: "warning",

          title: "Confirmar anulación",

          html:
            "La prueba terminó correctamente.<br><br>" +
            "La versión V" +
            String(respuesta.datos.numero_version_anulada) +
            " quedará como " +
            "<strong>ANULADA</strong>.<br><br>" +
            "La versión V" +
            String(respuesta.datos.numero_version_restaurada) +
            " volverá a quedar como " +
            "<strong>CERRADA y actual</strong>.<br><br>" +
            "Esta acción conservará los datos, " +
            "firmas y auditorías de ambas versiones.",

          showCancelButton: true,

          confirmButtonText: "Sí, anular y restaurar",

          cancelButtonText: "Cancelar",

          reverseButtons: true,

          allowOutsideClick: false,

          returnFocus: false,
        }).then(function (confirmacion) {
          if (!confirmacion.isConfirmed) {
            return;
          }

          anularExpedienteReal(idBrigadista, motivo);
        });

        console.info("Prueba de anulación:", respuesta);
      },

      error: function (xhr) {
        let mensaje = "No fue posible probar la anulación.";

        if (xhr.responseJSON && xhr.responseJSON.mensaje) {
          mensaje = xhr.responseJSON.mensaje;
        }

        console.error(
          "Error en prueba de anulación:",
          xhr.status,
          xhr.responseText,
        );

        Swal.fire({
          target: modalFormulario || document.body,

          icon: "error",

          title: "Error de anulación",

          text: mensaje,

          returnFocus: false,
        });
      },
    });
  });
});

function cambiarEstadoOperativoReal(
  idBrigadista,
  estadoSolicitado,
  motivo,
  modalDestino = null,
) {
  const destinoSweetAlert = modalDestino || document.body;

  Swal.fire({
    target: destinoSweetAlert,

    title: "Actualizando estado operativo",

    text: "No cierre la ventana mientras se completa la operación.",

    allowOutsideClick: false,

    returnFocus: false,

    didOpen: function () {
      Swal.showLoading();
    },
  });

  $.ajax({
    url: "../DATABASE/" + "brigadistas_estado_operativo.php",

    type: "POST",

    dataType: "json",

    contentType: "application/json; charset=utf-8",

    data: JSON.stringify({
      id_brigadista: idBrigadista,

      estado_operativo: estadoSolicitado,

      motivo: motivo,
    }),

    success: function (respuesta) {
      if (respuesta.err || !respuesta.datos) {
        Swal.fire({
          target: destinoSweetAlert,

          icon: "error",

          title: "No fue posible cambiar el estado",

          text: respuesta.mensaje || "No fue posible completar la operación.",

          returnFocus: false,
        });

        return;
      }

      Swal.fire({
        target: destinoSweetAlert,

        icon: "success",

        title: "Estado operativo actualizado",

        text: respuesta.mensaje,

        confirmButtonText: "Aceptar",

        allowOutsideClick: false,

        returnFocus: false,
      }).then(function () {
        cargarBrigadistas();

        const modalElemento = document.getElementById(
          "modal_formulario_brigadista",
        );

        const modalFormulario = modalElemento
          ? bootstrap.Modal.getInstance(modalElemento)
          : null;

        if (modalFormulario && modalElemento.classList.contains("show")) {
          consultarExpedienteBrigadista(idBrigadista);
        }
      });

      console.info("Estado operativo actualizado:", respuesta.datos);
    },

    error: function (xhr) {
      let mensaje = "No fue posible cambiar el estado operativo.";

      if (xhr.responseJSON && xhr.responseJSON.mensaje) {
        mensaje = xhr.responseJSON.mensaje;
      }

      console.error(
        "Error al cambiar estado operativo:",
        xhr.status,
        xhr.responseText,
      );

      Swal.fire({
        target: destinoSweetAlert,

        icon: "error",

        title: "Error de estado operativo",

        text: mensaje,

        returnFocus: false,
      });
    },
  });
}

function probarCambioEstadoOperativo(
  idBrigadista,
  estadoActual,
  estadoSolicitado,
  modalDestino = null,
) {
  const idValido = Number.isInteger(idBrigadista) && idBrigadista > 0;

  const estadoActualNormalizado = String(estadoActual || "").toUpperCase();

  const estadoSolicitadoNormalizado = String(
    estadoSolicitado || "",
  ).toUpperCase();

  const estadosValidos = ["ACTIVO", "PASIVO"];

  if (
    !idValido ||
    !estadosValidos.includes(estadoActualNormalizado) ||
    !estadosValidos.includes(estadoSolicitadoNormalizado) ||
    estadoActualNormalizado === estadoSolicitadoNormalizado
  ) {
    Swal.fire({
      icon: "error",
      title: "Estado no válido",
      text: "No fue posible preparar el cambio operativo.",
    });

    return;
  }

  const destinoSweetAlert = modalDestino || document.body;

  const titulo =
    estadoSolicitadoNormalizado === "PASIVO"
      ? "Pasar brigadista a pasivo"
      : "Reactivar brigadista";

  const placeholder =
    estadoSolicitadoNormalizado === "PASIVO"
      ? "Ejemplo: Salida de la empresa."
      : "Ejemplo: Reingreso a la empresa.";

  Swal.fire({
    target: destinoSweetAlert,

    icon: "warning",

    title: titulo,

    input: "textarea",

    inputLabel: "Motivo del cambio de estado",

    inputPlaceholder: placeholder,

    inputAttributes: {
      maxlength: "500",
      rows: "4",
      autocomplete: "off",
    },

    showCancelButton: true,

    confirmButtonText: "Comprobar cambio",

    cancelButtonText: "Cancelar",

    reverseButtons: true,

    allowOutsideClick: false,

    returnFocus: false,

    didOpen: function () {
      const campo = Swal.getInput();

      if (!campo) {
        return;
      }

      campo.removeAttribute("readonly");

      campo.removeAttribute("disabled");

      setTimeout(function () {
        campo.focus();
      }, 100);
    },

    inputValidator: function (valor) {
      const motivo = String(valor || "").trim();

      if (motivo.length < 10) {
        return "Ingrese un motivo de al menos " + "10 caracteres.";
      }

      if (motivo.length > 500) {
        return "El motivo no puede superar " + "los 500 caracteres.";
      }

      return undefined;
    },
  }).then(function (resultado) {
    if (!resultado.isConfirmed) {
      return;
    }

    const motivo = String(resultado.value || "").trim();

    Swal.fire({
      target: destinoSweetAlert,

      title: "Comprobando estado operativo",

      text: "La prueba no realizará cambios permanentes.",

      allowOutsideClick: false,

      returnFocus: false,

      didOpen: function () {
        Swal.showLoading();
      },
    });

    $.ajax({
      url: "../DATABASE/" + "brigadistas_estado_operativo.php",

      type: "POST",

      dataType: "json",

      contentType: "application/json; charset=utf-8",

      data: JSON.stringify({
        id_brigadista: idBrigadista,

        estado_operativo: estadoSolicitadoNormalizado,

        motivo: motivo,

        modo_prueba: 1,
      }),

      success: function (respuesta) {
        if (respuesta.err || !respuesta.datos) {
          Swal.fire({
            target: destinoSweetAlert,

            icon: "error",

            title: "No fue posible continuar",

            text: respuesta.mensaje || "No fue posible probar el cambio.",

            returnFocus: false,
          });

          return;
        }

        const textoAccion =
          estadoSolicitadoNormalizado === "PASIVO"
            ? "pasar a PASIVO"
            : "reactivar como ACTIVO";

        Swal.fire({
          target: destinoSweetAlert,

          icon: "warning",

          title: "Confirmar cambio operativo",

          html:
            "La prueba terminó correctamente." +
            "<br><br>" +
            "El brigadista cambiará de " +
            "<strong>" +
            escaparHtml(estadoActualNormalizado) +
            "</strong> a " +
            "<strong>" +
            escaparHtml(estadoSolicitadoNormalizado) +
            "</strong>." +
            "<br><br>" +
            "El estado anterior quedará en el historial " +
            "con su fecha de finalización.",

          showCancelButton: true,

          confirmButtonText: "Sí, " + textoAccion,

          cancelButtonText: "Cancelar",

          reverseButtons: true,

          allowOutsideClick: false,

          returnFocus: false,
        }).then(function (confirmacion) {
          if (!confirmacion.isConfirmed) {
            return;
          }

          cambiarEstadoOperativoReal(
            idBrigadista,
            estadoSolicitadoNormalizado,
            motivo,
            modalDestino,
          );
        });

        console.info("Prueba de estado operativo:", respuesta);
      },

      error: function (xhr) {
        let mensaje = "No fue posible probar el cambio.";

        if (xhr.responseJSON && xhr.responseJSON.mensaje) {
          mensaje = xhr.responseJSON.mensaje;
        }

        console.error(
          "Error al probar estado operativo:",
          xhr.status,
          xhr.responseText,
        );

        Swal.fire({
          target: destinoSweetAlert,

          icon: "error",

          title: "Error de estado operativo",

          text: mensaje,

          returnFocus: false,
        });
      },
    });
  });
}

$(document).on("click", ".btn_estado_operativo_tabla", function (event) {
  event.preventDefault();

  const boton = $(this);

  const idBrigadista = Number(boton.data("id") || 0);

  const estadoActual = String(boton.data("estado-actual") || "").toUpperCase();

  const estadoSolicitado = String(
    boton.data("estado-solicitado") || "",
  ).toUpperCase();

  probarCambioEstadoOperativo(
    idBrigadista,
    estadoActual,
    estadoSolicitado,
    document.body,
  );
});

$(document).on("click", ".btn_historial_brigadista", function (event) {
  event.preventDefault();

  const idBrigadista = Number($(this).data("id") || 0);

  abrirHistorialBrigadista(idBrigadista);
});

$(document).on("click", ".btn_pdf_brigadista", function (event) {
  event.preventDefault();

  const idBrigadista = Number($(this).data("id") || 0);

  abrirPdfBrigadista(idBrigadista);
});

$("#modal_pdf_brigadista").on("hidden.bs.modal", function () {
  const visorPdf = document.getElementById("visor_pdf_brigadista");

  const botonDescarga = document.getElementById("btn_descargar_pdf_brigadista");

  const mensajeCarga = document.getElementById("mensaje_carga_pdf_brigadista");

  if (visorPdf) {
    visorPdf.onload = null;
    visorPdf.src = "about:blank";
  }

  if (botonDescarga) {
    botonDescarga.setAttribute("href", "#");
  }

  if (mensajeCarga) {
    mensajeCarga.classList.remove("d-none");

    mensajeCarga.innerHTML =
      '<i class="fas fa-spinner fa-spin me-1"></i>' +
      "Preparando la vista previa del documento...";
  }
});

$(document).on("click", ".btn_ver_version_desde_modal", function (event) {
  event.preventDefault();

  const idVersion = Number($(this).data("id") || 0);

  if (!Number.isInteger(idVersion) || idVersion <= 0) {
    Swal.fire({
      icon: "error",
      title: "Versión no válida",
      text: "No fue posible identificar la versión.",
    });

    return;
  }

  const modalElemento = document.getElementById("modal_historial_brigadista");

  const modalHistorial = modalElemento
    ? bootstrap.Modal.getInstance(modalElemento)
    : null;

  if (modalHistorial) {
    modalHistorial.hide();
  }

  setTimeout(function () {
    consultarExpedienteBrigadista(idVersion);
  }, 300);
});
