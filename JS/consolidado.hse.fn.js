let filtrosConsolidadoValidos = null;

$(document).ready(function () {

    const usuarioSistema = $('#usuario_sistema').val();

    if (!usuarioSistema) {
        console.warn(
            'No se encontró el usuario autenticado.'
        );

        return;
    }

    cargarAniosConsolidado();
    cargarMesesConsolidado();
    cargarProyectosConsolidado();

    limpiarVistaPreviaConsolidado();
});

// Funcion para cargar los años en el select del consolidado por victor Alvarez 
function cargarAniosConsolidado() {

    const campoAnio = $('#fil_anio_consolidado');
    const anioActual = new Date().getFullYear();
    const anioInicial = 2024;

    campoAnio.empty();

    campoAnio.append(`
    <option value="">
      SELECCIONE EL AÑO
    </option>
  `);

    for (
        let anio = anioActual;
        anio >= anioInicial;
        anio--
    ) {
        campoAnio.append(`
      <option value="${anio}">
        ${anio}
      </option>
    `);
    }
}

// Funcion para cargar los meses en el select del consolidado por Victor Alvarez
function cargarMesesConsolidado() {

    $.ajax({
        url: '../DATABASE/cbx_mes_res_p.php',
        type: 'POST',

        success: function (response) {

            let json;

            try {
                json = typeof response === 'string'
                    ? JSON.parse(response)
                    : response;
            } catch (error) {
                console.error(
                    'Respuesta inválida al cargar meses:',
                    response
                );

                mensajeConsolidado(
                    'No fue posible cargar los meses.',
                    'error'
                );

                return;
            }

            const campoMes = $('#fil_mes_consolidado');

            campoMes.empty();

            campoMes.append(`
                <option value="">
                    SELECCIONE EL MES
                </option>
            `);

            campoMes.append(`
                <option value="0">
                    TODO EL AÑO
                </option>
            `);

            if (json.err) {
                mensajeConsolidado(
                    json.mensaje || 'No fue posible cargar los meses.',
                    'warning'
                );

                return;
            }

            $.each(json, function (indice, item) {

                if (indice === 'err') {
                    return;
                }

                campoMes.append(`
          <option value="${item.PK_mes}">
            ${item.mes_res}
          </option>
        `);
            });
        },

        error: function (xhr, status, error) {
            console.error(
                'Error al cargar los meses:',
                error
            );

            console.error(
                'Respuesta del servidor:',
                xhr.responseText
            );

            mensajeConsolidado(
                'No fue posible cargar los meses.',
                'error'
            );
        }
    });
}

//Funcion para cargar los proyectos en el select del consolidado por Victor Alvarez
function cargarProyectosConsolidado() {

    $.ajax({
        url: '../DATABASE/cg_agencia_cbx.php',
        type: 'POST',

        success: function (response) {

            let json;

            try {
                json = typeof response === 'string'
                    ? JSON.parse(response)
                    : response;
            } catch (error) {
                console.error(
                    'Respuesta inválida al cargar proyectos:',
                    response
                );

                mensajeConsolidado(
                    'No fue posible cargar los proyectos.',
                    'error'
                );

                return;
            }

            const campoProyecto = $(
                '#fil_proyecto_consolidado'
            );

            campoProyecto.empty();

            campoProyecto.append(`
        <option value="">
          TODOS LOS PROYECTOS
        </option>
      `);

            if (json.err) {
                mensajeConsolidado(
                    json.mensaje ||
                    'No fue posible cargar los proyectos.',
                    'warning'
                );

                return;
            }

            $.each(json, function (indice, item) {

                if (indice === 'err') {
                    return;
                }

                campoProyecto.append(`
          <option value="${item.PK_pro}">
            ${item.proyecto}
          </option>
        `);
            });
        },

        error: function (xhr, status, error) {
            console.error(
                'Error al cargar los proyectos:',
                error
            );

            console.error(
                'Respuesta del servidor:',
                xhr.responseText
            );

            mensajeConsolidado(
                'No fue posible cargar los proyectos.',
                'error'
            );
        }
    });
}

//Funcion para limpiar la vista previa del consolidado por Victor Alvarez
function limpiarVistaPreviaConsolidado() {

    filtrosConsolidadoValidos = null;

    $('#contenedor_vista_previa').addClass('d-none');

    $('#mensaje_inicial_consolidado')
        .removeClass('d-none');

    $('#btn_excel_consolidado')
        .prop('disabled', true);

    $('#descripcion_filtros_consolidado').text(
        'Período consultado'
    );

    $('#cantidad_total_registros').text(
        '0 registros'
    );

    $('#resumen_totales_consolidado').empty();

    $('#tabla_resumen_consolidado').html(`
    <div class="text-center text-muted py-5">
      No se ha realizado ninguna consulta.
    </div>
  `);

    const contenedores = [
        '#tabla_residuos_peligrosos',
        '#tabla_residuos_no_peligrosos',
        '#tabla_agua_sedes',
        '#tabla_agua_pozos',
        '#tabla_energia',
        '#tabla_aditivos',
        '#tabla_combustible'
    ];

    contenedores.forEach(function (selector) {
        $(selector).empty();
    });
}


$(document).on(
    'change',
    '#fil_anio_consolidado, ' +
    '#fil_mes_consolidado, ' +
    '#fil_proyecto_consolidado',
    function () {

        limpiarVistaPreviaConsolidado();
    }
);


$(document).on(
    'click',
    '#btn_consultar_consolidado',
    function () {

        const anio = $('#fil_anio_consolidado').val();
        const mes = $('#fil_mes_consolidado').val();
        const proyecto = $('#fil_proyecto_consolidado').val();

        if (!anio) {
            mensajeConsolidado(
                'Selecciona el año del consolidado.',
                'warning'
            );

            return;
        }

        if (!mes) {
            mensajeConsolidado(
                'Selecciona el mes del consolidado.',
                'warning'
            );

            return;
        }

        consultarConsolidadoHse({
            anio,
            mes,
            proyecto
        });
    }
);


//Funcion para consultar el consolidado por Victor Alvarez
function consultarConsolidadoHse(filtros) {

    const botonConsultar = $('#btn_consultar_consolidado');
    const botonExcel = $('#btn_excel_consolidado');

    $.ajax({
        url: '../DATABASE/consolidado_hse.php',
        type: 'POST',
        dataType: 'json',
        data: filtros,

        beforeSend: function () {

            botonConsultar.prop('disabled', true);

            botonConsultar.html(`
        <span
          class="spinner-border spinner-border-sm me-1"
          role="status"
          aria-hidden="true"
        ></span>
        Consultando...
      `);

            botonExcel.prop('disabled', true);
        },

        success: function (json) {

            console.log(
                'Resumen del consolidado:',
                {
                    filtros: json.filtros,
                    total_registros: json.total_registros,
                    agua_sedes:
                        json.indicadores?.agua_sedes?.cantidad || 0,
                    agua_pozos:
                        json.indicadores?.agua_pozos?.cantidad || 0,
                    energia:
                        json.indicadores?.energia?.cantidad || 0,
                    Total_energia_kwh:
                        json.indicadores?.energia?.totales?.kwh || 0,
                    aditivos:
                        json.indicadores?.aditivos?.cantidad || 0,

                    total_aditivos_kg:
                        json.indicadores?.aditivos?.totales
                            ?.kilogramos || 0,

                    total_aditivos_litros:
                        json.indicadores?.aditivos?.totales
                            ?.litros || 0,
                    combustible:
                        json.indicadores?.combustible
                            ?.cantidad || 0,

                    total_combustible_galones:
                        json.indicadores?.combustible
                            ?.totales?.galones || 0,

                    total_combustible_litros:
                        json.indicadores?.combustible
                            ?.totales?.litros || 0,
                    residuos_peligrosos:
                        json.indicadores?.residuos_peligrosos
                            ?.cantidad || 0,

                    total_residuos_peligrosos_kg:
                        json.indicadores?.residuos_peligrosos
                            ?.totales?.kilogramos || 0,

                    total_residuos_peligrosos_ton:
                        json.indicadores?.residuos_peligrosos
                            ?.totales?.toneladas || 0,

                    total_residuos_peligrosos_litros:
                        json.indicadores?.residuos_peligrosos
                            ?.totales?.litros || 0,

                    total_residuos_peligrosos_galones:
                        json.indicadores?.residuos_peligrosos
                            ?.totales?.galones || 0,
                    residuos_no_peligrosos:
                        json.indicadores?.residuos_no_peligrosos
                            ?.cantidad || 0,

                    total_residuos_no_peligrosos_kg:
                        json.indicadores?.residuos_no_peligrosos
                            ?.totales?.kilogramos || 0,

                    total_residuos_no_peligrosos_ton:
                        json.indicadores?.residuos_no_peligrosos
                            ?.totales?.toneladas || 0,

                    total_residuos_no_peligrosos_litros:
                        json.indicadores?.residuos_no_peligrosos
                            ?.totales?.litros || 0,

                    total_residuos_no_peligrosos_galones:
                        json.indicadores?.residuos_no_peligrosos
                            ?.totales?.galones || 0

                }
            );

            if (json.err) {
                limpiarVistaPreviaConsolidado();

                mensajeConsolidado(
                    json.mensaje ||
                    'No fue posible validar los filtros.',
                    json.status || 'warning'
                );

                return;
            }

            mostrarVistaPreviaInicial(json);
        },

        error: function (xhr, status, error) {

            console.error(
                'Error al consultar el consolidado:',
                error
            );

            console.error(
                'Respuesta del servidor:',
                xhr.responseText
            );

            limpiarVistaPreviaConsolidado();

            mensajeConsolidado(
                'No fue posible consultar el consolidado.',
                'error'
            );
        },

        complete: function () {

            botonConsultar.prop('disabled', false);

            botonConsultar.html(`
        <i class="fas fa-search me-1"></i>
        Consultar
      `);
        }
    });
}

//Funcion para mostrar la vista previa inicial del consolidado por Victor Alvarez
function mostrarVistaPreviaInicial(json) {

    const filtros = json.filtros || {};
    filtrosConsolidadoValidos = {
        anio: filtros.anio,
        mes: filtros.mes,
        proyecto:
            filtros.proyecto === null
                ? ''
                : filtros.proyecto
    };
    const totalRegistros = Number(
        json.total_registros || 0
    );

    const indicadores = json.indicadores || {};

    const aguaSedes = indicadores.agua_sedes || {
        cantidad: 0,
        totales: {
            metros_cubicos: 0,
            litros: 0
        },
        registros: []
    };

    const aguaPozos = indicadores.agua_pozos || {
        cantidad: 0,
        totales: {
            metros_cubicos: 0,
            litros: 0
        },
        registros: []
    };

    const energia = indicadores.energia || {
        cantidad: 0,
        totales: {
            kwh: 0
        },
        registros: []
    };

    const aditivos = indicadores.aditivos || {
        cantidad: 0,
        totales: {
            kilogramos: 0,
            litros: 0
        },
        registros: []
    };

    const combustible = indicadores.combustible || {
        cantidad: 0,
        totales: {
            galones: 0,
            litros: 0
        },
        registros: []
    };

    const residuosPeligrosos = indicadores.residuos_peligrosos || {
        cantidad: 0,
        totales: {
            kilogramos: 0,
            toneladas: 0,
            litros: 0,
            galones: 0
        },
        registros: []
    };

    const residuosNoPeligrosos = indicadores.residuos_no_peligrosos || {
        cantidad: 0,
        totales: {
            kilogramos: 0,
            toneladas: 0,
            litros: 0,
            galones: 0
        },
        registros: []
    };

    $('#mensaje_inicial_consolidado')
        .addClass('d-none');

    $('#contenedor_vista_previa')
        .removeClass('d-none');

    $('#descripcion_filtros_consolidado').text(
        `${filtros.nombre_mes || ''} ${filtros.anio || ''}` +
        ` | ${filtros.nombre_proyecto || 'TODOS LOS PROYECTOS'}`
    );

    $('#cantidad_total_registros').text(
        `${totalRegistros} registro${totalRegistros === 1 ? '' : 's'
        }`
    );

    mostrarTarjetasIniciales(indicadores);
    mostrarResumenGeneral(
        filtros,
        indicadores,
        totalRegistros
    );

    mostrarTablaResiduosPeligrosos(residuosPeligrosos);

    mostrarTablaResiduosNoPeligrosos(residuosNoPeligrosos);

    mostrarTablaAguaSedes(aguaSedes);

    mostrarTablaAguaPozos(aguaPozos);

    mostrarTablaEnergia(energia);

    mostrarTablaAditivos(aditivos);

    mostrarTablaCombustible(combustible);

    $('#btn_excel_consolidado')
        .prop('disabled', false);

    mensajeConsolidado(
        'Filtros validados correctamente.',
        'success'
    );
}

//Funcion para mostrar las tarjetas iniciales del consolidado por Victor Alvarez
function mostrarTarjetasIniciales(indicadores) {

    const aguaSedes = indicadores.agua_sedes || {
        cantidad: 0,
        totales: {
            metros_cubicos: 0,
            litros: 0
        }
    };

    const aguaPozos = indicadores.agua_pozos || {
        cantidad: 0,
        totales: {
            metros_cubicos: 0,
            litros: 0
        }
    };

    const energia = indicadores.energia || {
        cantidad: 0,
        totales: {
            kwh: 0
        }
    };

    const totalEnergiaKwh = Number(
        energia.totales?.kwh || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const aditivos = indicadores.aditivos || {
        cantidad: 0,
        totales: {
            kilogramos: 0,
            litros: 0
        }
    };

    const totalAditivosKg = Number(
        aditivos.totales?.kilogramos || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalAditivosLitros = Number(
        aditivos.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const combustible = indicadores.combustible || {
        cantidad: 0,
        totales: {
            galones: 0,
            litros: 0
        }
    };

    const totalCombustibleGalones = Number(
        combustible.totales?.galones || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalCombustibleLitros = Number(
        combustible.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const residuosPeligrosos =
        indicadores.residuos_peligrosos || {
            cantidad: 0,
            totales: {
                kilogramos: 0,
                toneladas: 0,
                litros: 0,
                galones: 0
            }
        };

    const totalResiduosPeligrososKg = Number(
        residuosPeligrosos.totales?.kilogramos || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalResiduosPeligrososTon = Number(
        residuosPeligrosos.totales?.toneladas || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalResiduosPeligrososLitros = Number(
        residuosPeligrosos.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalResiduosPeligrososGalones = Number(
        residuosPeligrosos.totales?.galones || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );


    const residuosNoPeligrosos = indicadores.residuos_no_peligrosos || {
        cantidad: 0,
        totales: {
            kilogramos: 0,
            toneladas: 0,
            litros: 0,
            galones: 0
        }
    };

    const totalResiduosNoPeligrososKg = Number(
        residuosNoPeligrosos.totales?.kilogramos || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalResiduosNoPeligrososTon = Number(
        residuosNoPeligrosos.totales?.toneladas || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalResiduosNoPeligrososLitros = Number(
        residuosNoPeligrosos.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalResiduosNoPeligrososGalones = Number(
        residuosNoPeligrosos.totales?.galones || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalMetrosCubicosPozos = Number(
        aguaPozos.totales?.metros_cubicos || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalLitrosPozos = Number(
        aguaPozos.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalMetrosCubicos = Number(
        aguaSedes.totales?.metros_cubicos || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalLitros = Number(
        aguaSedes.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const tarjetas = [
        {
            titulo: 'Residuos peligrosos',
            icono: 'fa-dumpster-fire',
            color: 'danger',
            cantidad: Number(
                residuosPeligrosos.cantidad || 0
            ),
            detalle:
                `${totalResiduosPeligrososKg} kg | ` +
                `${totalResiduosPeligrososTon} ton | ` +
                `${totalResiduosPeligrososLitros} L | ` +
                `${totalResiduosPeligrososGalones} gal`
        },
        {
            titulo: 'Residuos no peligrosos',
            icono: 'fa-recycle',
            color: 'success',
            cantidad: Number(
                residuosNoPeligrosos.cantidad || 0
            ),
            detalle:
                `${totalResiduosNoPeligrososKg} kg | ` +
                `${totalResiduosNoPeligrososTon} ton | ` +
                `${totalResiduosNoPeligrososLitros} L | ` +
                `${totalResiduosNoPeligrososGalones} gal`
        },
        {
            titulo: 'Agua sedes',
            icono: 'fa-tint',
            color: 'primary',
            cantidad: Number(aguaSedes.cantidad || 0),
            detalle:
                `${totalMetrosCubicos} m³ | ` +
                `${totalLitros} L`
        },
        {
            titulo: 'Agua perforación',
            icono: 'fa-shower',
            color: 'info',
            cantidad: Number(aguaPozos.cantidad || 0),
            detalle:
                `${totalMetrosCubicosPozos} m³ | ` +
                `${totalLitrosPozos} L`
        },
        {
            titulo: 'Energía',
            icono: 'fa-charging-station',
            color: 'warning',
            cantidad: Number(energia.cantidad || 0),
            detalle: `${totalEnergiaKwh} kWh`
        },
        {
            titulo: 'Aditivos',
            icono: 'fa-vial',
            color: 'secondary',
            cantidad: Number(aditivos.cantidad || 0),
            detalle:
                `${totalAditivosKg} kg | ` +
                `${totalAditivosLitros} L`
        },
        {
            titulo: 'Combustible',
            icono: 'fa-gas-pump',
            color: 'dark',
            cantidad: Number(
                combustible.cantidad || 0
            ),
            detalle:
                `${totalCombustibleGalones} gal | ` +
                `${totalCombustibleLitros} L`
        }
    ];

    const contenido = tarjetas.map(function (tarjeta) {

        const textoRegistros =
            `${tarjeta.cantidad} registro` +
            `${tarjeta.cantidad === 1 ? '' : 's'} `;

        return `
        <div class="col-12 col-sm-6 col-xl-3" >

            <div class="border rounded-4 p-3 h-100 bg-white">

                <div class="d-flex align-items-start gap-3">

                    <div
                        class="text-${tarjeta.color}"
                        style="font-size: 1.4rem;"
                    >
                        <i class="fas ${tarjeta.icono}"></i>
                    </div>

                    <div class="flex-grow-1">

                        <small class="text-muted d-block">
                            ${tarjeta.titulo}
                        </small>

                        <span class="fw-bold d-block">
                            ${textoRegistros}
                        </span>

                        <small
                            class="text-${tarjeta.color} fw-semibold"
                        >
                            ${tarjeta.detalle}
                        </small>

                    </div>

                </div>

            </div>

          </div>
        `;
    }).join('');

    $('#resumen_totales_consolidado')
        .html(contenido);
}

//Funcion para mostrar el resumen general del consolidado por Victor Alvarez
function mostrarResumenGeneral(
    filtros,
    indicadores,
    totalRegistros
) {

    const formatoNumero = function (valor) {

        return Number(valor || 0).toLocaleString(
            'es-EC',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    };

    const obtenerCantidad = function (indicador) {

        return Number(
            indicador?.cantidad || 0
        );
    };

    const crearEstado = function (cantidad) {

        if (cantidad > 0) {
            return `
              <span
                class="badge bg-success rounded-pill"
              >
                Con información
              </span>
            `;
        }

        return `
          <span
            class="badge bg-secondary rounded-pill"
          >
            Sin registros
          </span>
        `;
    };

    const residuosPeligrosos =
        indicadores.residuos_peligrosos || {};

    const residuosNoPeligrosos =
        indicadores.residuos_no_peligrosos || {};

    const aguaSedes =
        indicadores.agua_sedes || {};

    const aguaPozos =
        indicadores.agua_pozos || {};

    const energia =
        indicadores.energia || {};

    const aditivos =
        indicadores.aditivos || {};

    const combustible =
        indicadores.combustible || {};

    const filasResumen = [
        {
            indicador: 'Residuos peligrosos',
            icono: 'fa-dumpster-fire',
            color: 'danger',
            cantidad: obtenerCantidad(
                residuosPeligrosos
            ),
            totales:
                `${formatoNumero(
                    residuosPeligrosos.totales
                        ?.kilogramos
                )} kg | ` +
                `${formatoNumero(
                    residuosPeligrosos.totales
                        ?.toneladas
                )} ton | ` +
                `${formatoNumero(
                    residuosPeligrosos.totales
                        ?.litros
                )} L | ` +
                `${formatoNumero(
                    residuosPeligrosos.totales
                        ?.galones
                )} gal`
        },
        {
            indicador: 'Residuos no peligrosos',
            icono: 'fa-recycle',
            color: 'success',
            cantidad: obtenerCantidad(
                residuosNoPeligrosos
            ),
            totales:
                `${formatoNumero(
                    residuosNoPeligrosos.totales
                        ?.kilogramos
                )} kg | ` +
                `${formatoNumero(
                    residuosNoPeligrosos.totales
                        ?.toneladas
                )} ton | ` +
                `${formatoNumero(
                    residuosNoPeligrosos.totales
                        ?.litros
                )} L | ` +
                `${formatoNumero(
                    residuosNoPeligrosos.totales
                        ?.galones
                )} gal`
        },
        {
            indicador: 'Agua Sedes',
            icono: 'fa-tint',
            color: 'primary',
            cantidad: obtenerCantidad(
                aguaSedes
            ),
            totales:
                `${formatoNumero(
                    aguaSedes.totales
                        ?.metros_cubicos
                )} m³ | ` +
                `${formatoNumero(
                    aguaSedes.totales
                        ?.litros
                )} L`
        },
        {
            indicador: 'Agua Perforación',
            icono: 'fa-shower',
            color: 'info',
            cantidad: obtenerCantidad(
                aguaPozos
            ),
            totales:
                `${formatoNumero(
                    aguaPozos.totales
                        ?.metros_cubicos
                )} m³ | ` +
                `${formatoNumero(
                    aguaPozos.totales
                        ?.litros
                )} L`
        },
        {
            indicador: 'Energía',
            icono: 'fa-charging-station',
            color: 'warning',
            cantidad: obtenerCantidad(
                energia
            ),
            totales:
                `${formatoNumero(
                    energia.totales?.kwh
                )} kWh`
        },
        {
            indicador: 'Aditivos',
            icono: 'fa-vial',
            color: 'secondary',
            cantidad: obtenerCantidad(
                aditivos
            ),
            totales:
                `${formatoNumero(
                    aditivos.totales
                        ?.kilogramos
                )} kg | ` +
                `${formatoNumero(
                    aditivos.totales
                        ?.litros
                )} L`
        },
        {
            indicador: 'Combustible',
            icono: 'fa-gas-pump',
            color: 'dark',
            cantidad: obtenerCantidad(
                combustible
            ),
            totales:
                `${formatoNumero(
                    combustible.totales
                        ?.galones
                )} gal | ` +
                `${formatoNumero(
                    combustible.totales
                        ?.litros
                )} L`
        }
    ];

    const filasHtml = filasResumen.map(
        function (fila) {

            const textoRegistros =
                `${fila.cantidad} registro` +
                `${fila.cantidad === 1 ? '' : 's'}`;

            return `
              <tr>

                <td>
                  <div
                    class="d-flex align-items-center gap-2"
                  >
                    <span class="text-${fila.color}">
                      <i class="fas ${fila.icono}"></i>
                    </span>

                    <span class="fw-semibold">
                      ${fila.indicador}
                    </span>
                  </div>
                </td>

                <td class="text-center">
                  ${textoRegistros}
                </td>

                <td>
                  ${fila.totales}
                </td>

                <td class="text-center">
                  ${crearEstado(fila.cantidad)}
                </td>

              </tr>
            `;
        }
    ).join('');

    const indicadoresConDatos =
        filasResumen.filter(
            function (fila) {
                return fila.cantidad > 0;
            }
        ).length;

    $('#tabla_resumen_consolidado').html(`
      <div class="mb-3">

        <div class="row g-3">

          <div class="col-12 col-md-4">
            <div
              class="border rounded-4 p-3 h-100 bg-light"
            >
              <small class="text-muted d-block">
                Período consultado
              </small>

              <span class="fw-bold">
                ${filtros.nombre_mes || ''}
                ${filtros.anio || ''}
              </span>
            </div>
          </div>

          <div class="col-12 col-md-4">
            <div
              class="border rounded-4 p-3 h-100 bg-light"
            >
              <small class="text-muted d-block">
                Proyecto
              </small>

              <span class="fw-bold">
                ${filtros.nombre_proyecto ||
        'TODOS LOS PROYECTOS'
        }
              </span>
            </div>
          </div>

          <div class="col-12 col-md-4">
            <div
              class="border rounded-4 p-3 h-100 bg-light"
            >
              <small class="text-muted d-block">
                Cobertura
              </small>

              <span class="fw-bold">
                ${indicadoresConDatos} de 7 indicadores
              </span>
            </div>
          </div>

        </div>

      </div>

      <div class="table-responsive rounded-3">

        <table
          class="table table-hover align-middle mb-0"
        >

          <thead class="table-dark">
            <tr>
              <th>Indicador</th>
              <th class="text-center">
                Registros
              </th>
              <th>Totales por unidad</th>
              <th class="text-center">
                Estado
              </th>
            </tr>
          </thead>

          <tbody>
            ${filasHtml}
          </tbody>

          <tfoot>
            <tr class="fw-bold table-primary">
              <td>
                TOTAL GENERAL DE REGISTROS
              </td>

              <td class="text-center">
                ${totalRegistros}
              </td>

              <td colspan="2">
                Las cantidades se mantienen separadas
                según su unidad de medida.
              </td>
            </tr>
          </tfoot>

        </table>

      </div>
    `);
}

//Funcion para mostrar la tabla de Agua Sedes en el consolidado por Victor Alvarez
function mostrarTablaAguaSedes(aguaSedes) {

    const registros = Array.isArray(
        aguaSedes.registros
    )
        ? aguaSedes.registros
        : [];

    if (registros.length === 0) {
        $('#tabla_agua_sedes').html(`
        <div class="text-center text-muted py-5" >

            <i class="fas fa-inbox fa-2x mb-3"></i>

            <div class="fw-semibold">
              Sin registros de Agua Sedes
            </div>

            <small>
              No existen datos para los filtros seleccionados.
            </small>

          </div>
        `);

        return;
    }

    const filas = registros.map(
        function (registro, indice) {

            const metrosCubicos = Number(
                registro.metros_cubicos || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            const litros = Number(
                registro.litros || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            return `
        <tr>
                <td>${indice + 1}</td>
                <td>${registro.mes || ''}</td>
                <td>${metrosCubicos}</td>
                <td>${litros}</td>
                <td>${registro.fecha_inicio || ''}</td>
                <td>${registro.fecha_corte || ''}</td>
                <td>${registro.proyecto || ''}</td>
                <td>${registro.responsable || ''}</td>
              </tr>
        `;
        }
    ).join('');

    const totalMetrosCubicos = Number(
        aguaSedes.totales?.metros_cubicos || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalLitros = Number(
        aguaSedes.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    $('#tabla_agua_sedes').html(`
        <div class="table-responsive rounded-3" >

        <div
          class="d-flex justify-content-between align-items-center
                 flex-wrap gap-2 mb-3"
        >
          <div>
            <h6 class="fw-bold mb-1">
              Consumo de Agua Sedes
            </h6>

            <small class="text-muted">
              Vista previa de todos los registros encontrados
            </small>
          </div>

          <span class="badge bg-primary rounded-pill px-3 py-2">
            ${registros.length} registro${registros.length === 1 ? '' : 's'
        }
          </span>
        </div>

        <table
          class="table table-hover align-middle
                 text-nowrap mb-0"
        >

          <thead class="table-dark">
            <tr>
              <th>N°</th>
              <th>Mes</th>
              <th>Consumo (m³)</th>
              <th>Consumo (L)</th>
              <th>Fecha inicio</th>
              <th>Fecha corte</th>
              <th>Sede / Proyecto</th>
              <th>Responsable</th>
            </tr>
          </thead>

          <tbody>
            ${filas}
          </tbody>

          <tfoot>
            <tr class="fw-bold table-primary">
              <td colspan="2">
                TOTAL
              </td>

              <td>
                ${totalMetrosCubicos}
              </td>

              <td>
                ${totalLitros}
              </td>

              <td colspan="4">
                REGISTROS: ${registros.length}
              </td>
            </tr>
          </tfoot>

        </table>

      </div>
        `);
}

//Funcion para mostrar la tabla de Agua Pozos en el consolidado por Victor Alvarez
function mostrarTablaAguaPozos(aguaPozos) {

    const registros = Array.isArray(
        aguaPozos.registros
    )
        ? aguaPozos.registros
        : [];

    if (registros.length === 0) {
        $('#tabla_agua_pozos').html(`
        <div class="text-center text-muted py-5" >

            <i class="fas fa-inbox fa-2x mb-3"></i>

            <div class="fw-semibold">
              Sin registros de Agua Perforación
            </div>

            <small>
              No existen datos para los filtros seleccionados.
            </small>

          </div>
        `);

        return;
    }

    const limiteVistaPrevia = 50;
    const registrosVisibles = registros.slice(
        0,
        limiteVistaPrevia
    );

    const filas = registrosVisibles.map(
        function (registro, indice) {

            const metrosCubicos = Number(
                registro.metros_cubicos || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            const litros = Number(
                registro.litros || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            const diaInicial = Number(
                registro.dia_inicial || 0
            ).toLocaleString('es-EC');

            const diaFinal = Number(
                registro.dia_final || 0
            ).toLocaleString('es-EC');

            const nocheInicial = Number(
                registro.noche_inicial || 0
            ).toLocaleString('es-EC');

            const nocheFinal = Number(
                registro.noche_final || 0
            ).toLocaleString('es-EC');

            return `
        <tr>
                <td>${indice + 1}</td>
                <td>${registro.fecha_inicio || ''}</td>
                <td>${registro.fecha_final || ''}</td>
                <td>${registro.mes || ''}</td>
                <td>${registro.maquina || ''}</td>
                <td>${registro.plataforma || ''}</td>
                <td>${registro.pozo || ''}</td>
                <td>${diaInicial}</td>
                <td>${diaFinal}</td>
                <td>${nocheInicial}</td>
                <td>${nocheFinal}</td>
                <td>${metrosCubicos}</td>
                <td>${litros}</td>
                <td>${registro.proyecto || ''}</td>
                <td>${registro.responsable || ''}</td>
                <td>${registro.comentario || ''}</td>
              </tr>
        `;
        }
    ).join('');

    const totalMetrosCubicos = Number(
        aguaPozos.totales?.metros_cubicos || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalLitros = Number(
        aguaPozos.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const mensajeLimite =
        registros.length > limiteVistaPrevia
            ? `
        <div class="alert alert-info py-2 mt-3 mb-0" >
            <i class="fas fa-info-circle me-2"></i>
                Se muestran los primeros
                ${limiteVistaPrevia} de
                ${registros.length} registros.
                El Excel incluirá todos los registros.
              </div>
        `
            : '';

    $('#tabla_agua_pozos').html(`
        <div>

        <div
          class="d-flex justify-content-between
                 align-items-center flex-wrap gap-2 mb-3"
        >
          <div>
            <h6 class="fw-bold mb-1">
              Consumo de Agua por Pozos
            </h6>

            <small class="text-muted">
              Vista previa de los registros encontrados
            </small>
          </div>

          <span class="badge bg-info text-dark rounded-pill px-3 py-2">
            ${registros.length} registro${registros.length === 1 ? '' : 's'
        }
          </span>
        </div>

        <div class="table-responsive rounded-3">

          <table
            class="table table-hover align-middle
                   text-nowrap mb-0"
          >

            <thead class="table-dark">
              <tr>
                <th>N°</th>
                <th>Fecha inicio</th>
                <th>Fecha final</th>
                <th>Mes</th>
                <th>Máquina</th>
                <th>Plataforma</th>
                <th>Pozo</th>
                <th>Día inicial</th>
                <th>Día final</th>
                <th>Noche inicial</th>
                <th>Noche final</th>
                <th>Consumo (m³)</th>
                <th>Consumo (L)</th>
                <th>Proyecto</th>
                <th>Responsable</th>
                <th>Comentario</th>
              </tr>
            </thead>

            <tbody>
              ${filas}
            </tbody>

            <tfoot>
              <tr class="fw-bold table-info">
                <td colspan="11">
                  TOTAL
                </td>

                <td>
                  ${totalMetrosCubicos}
                </td>

                <td>
                  ${totalLitros}
                </td>

                <td colspan="3">
                  REGISTROS: ${registros.length}
                </td>
              </tr>
            </tfoot>

          </table>

        </div>

        ${mensajeLimite}

      </div>
        `);
}

//Funcion para mostrar tabala de energia en el consolidado por Victor Alvarez
function mostrarTablaEnergia(energia) {

    const registros = Array.isArray(
        energia.registros
    )
        ? energia.registros
        : [];

    if (registros.length === 0) {
        $('#tabla_energia').html(`
        <div class="text-center text-muted py-5" >

            <i class="fas fa-inbox fa-2x mb-3"></i>

            <div class="fw-semibold">
              Sin registros de Energía
            </div>

            <small>
              No existen datos para los filtros seleccionados.
            </small>

          </div>
        `);

        return;
    }

    const limiteVistaPrevia = 50;

    const registrosVisibles = registros.slice(
        0,
        limiteVistaPrevia
    );

    const filas = registrosVisibles.map(
        function (registro, indice) {

            const consumoKwh = Number(
                registro.consumo_kwh || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            return `
        <tr>
                <td>${indice + 1}</td>
                <td>${registro.fecha_inicio || ''}</td>
                <td>${registro.fecha_corte || ''}</td>
                <td>${registro.mes || ''}</td>
                <td>${consumoKwh}</td>
                <td>${registro.proyecto || ''}</td>
                <td>${registro.responsable || ''}</td>
              </tr>
        `;
        }
    ).join('');

    const totalKwh = Number(
        energia.totales?.kwh || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const mensajeLimite =
        registros.length > limiteVistaPrevia
            ? `
        <div class="alert alert-info py-2 mt-3 mb-0" >
            <i class="fas fa-info-circle me-2"></i>
                Se muestran los primeros
                ${limiteVistaPrevia} de
                ${registros.length} registros.
                El Excel incluirá todos los registros.
              </div>
        `
            : '';

    $('#tabla_energia').html(`
        <div>

        <div
          class="d-flex justify-content-between
                 align-items-center flex-wrap gap-2 mb-3"
        >
          <div>
            <h6 class="fw-bold mb-1">
              Consumo de Energía Eléctrica
            </h6>

            <small class="text-muted">
              Vista previa de los registros encontrados
            </small>
          </div>

          <span
            class="badge bg-warning text-dark
                   rounded-pill px-3 py-2"
          >
            ${registros.length} registro${registros.length === 1 ? '' : 's'
        }
          </span>
        </div>

        <div class="table-responsive rounded-3">

          <table
            class="table table-hover align-middle
                   text-nowrap mb-0"
          >

            <thead class="table-dark">
              <tr>
                <th>N°</th>
                <th>Fecha de inicio</th>
                <th>Fecha de corte mensual</th>
                <th>Mes</th>
                <th>Consumo (kWh)</th>
                <th>Agencia / Proyecto</th>
                <th>Responsable</th>
              </tr>
            </thead>

            <tbody>
              ${filas}
            </tbody>

            <tfoot>
              <tr class="fw-bold table-warning">
                <td colspan="4">
                  TOTAL
                </td>

                <td>
                  ${totalKwh}
                </td>

                <td colspan="2">
                  REGISTROS: ${registros.length}
                </td>
              </tr>
            </tfoot>

          </table>

        </div>

        ${mensajeLimite}

      </div>
        `);
}

//Funcion para mostrar aditivos por Victor Alvarez
function mostrarTablaAditivos(aditivos) {

    const registros = Array.isArray(
        aditivos.registros
    )
        ? aditivos.registros
        : [];

    if (registros.length === 0) {
        $('#tabla_aditivos').html(`
        <div class="text-center text-muted py-5" >

            <i class="fas fa-inbox fa-2x mb-3"></i>

            <div class="fw-semibold">
              Sin registros de Aditivos
            </div>

            <small>
              No existen datos para los filtros seleccionados.
            </small>

          </div>
        `);

        return;
    }

    const limiteVistaPrevia = 50;

    const registrosVisibles = registros.slice(
        0,
        limiteVistaPrevia
    );

    const filas = registrosVisibles.map(
        function (registro, indice) {

            const kilogramos = Number(
                registro.kilogramos || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            const litros = Number(
                registro.litros || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            return `
        <tr>
                <td>${indice + 1}</td>
                <td>${registro.fecha || ''}</td>
                <td>${registro.mes || ''}</td>
                <td>${registro.maquina || ''}</td>
                <td>${registro.pozo || ''}</td>
                <td>${registro.aditivo || ''}</td>
                <td>${kilogramos}</td>
                <td>${litros}</td>
                <td>${registro.proyecto || ''}</td>
                <td>${registro.responsable || ''}</td>
              </tr>
        `;
        }
    ).join('');

    const totalKilogramos = Number(
        aditivos.totales?.kilogramos || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalLitros = Number(
        aditivos.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const mensajeLimite =
        registros.length > limiteVistaPrevia
            ? `
        <div class="alert alert-info py-2 mt-3 mb-0" >
            <i class="fas fa-info-circle me-2"></i>
                Se muestran los primeros
                ${limiteVistaPrevia} de
                ${registros.length} registros.
                El Excel incluirá todos los registros.
              </div>
        `
            : '';

    $('#tabla_aditivos').html(`
        <div>

        <div
          class="d-flex justify-content-between
                 align-items-center flex-wrap gap-2 mb-3"
        >
          <div>
            <h6 class="fw-bold mb-1">
              Consumo de Aditivos
            </h6>

            <small class="text-muted">
              Vista previa de los registros encontrados
            </small>
          </div>

          <span
            class="badge bg-secondary
                   rounded-pill px-3 py-2"
          >
            ${registros.length} registro${registros.length === 1 ? '' : 's'
        }
          </span>
        </div>

        <div class="table-responsive rounded-3">

          <table
            class="table table-hover align-middle
                   text-nowrap mb-0"
          >

            <thead class="table-dark">
              <tr>
                <th>N°</th>
                <th>Fecha</th>
                <th>Mes</th>
                <th>Máquina</th>
                <th>Pozo</th>
                <th>Aditivo</th>
                <th>KG</th>
                <th>LT</th>
                <th>Proyecto</th>
                <th>Responsable</th>
              </tr>
            </thead>

            <tbody>
              ${filas}
            </tbody>

            <tfoot>
              <tr class="fw-bold table-secondary">
                <td colspan="6">
                  TOTAL
                </td>

                <td>
                  ${totalKilogramos}
                </td>

                <td>
                  ${totalLitros}
                </td>

                <td colspan="2">
                  REGISTROS: ${registros.length}
                </td>
              </tr>
            </tfoot>

          </table>

        </div>

        ${mensajeLimite}

      </div>
        `);
}


//Funcion para mostrar combustible por Victor Alvarez
function mostrarTablaCombustible(combustible) {

    const registros = Array.isArray(
        combustible.registros
    )
        ? combustible.registros
        : [];

    if (registros.length === 0) {
        $('#tabla_combustible').html(`
        <div class="text-center text-muted py-5" >

            <i class="fas fa-inbox fa-2x mb-3"></i>

            <div class="fw-semibold">
              Sin registros de Combustible
            </div>

            <small>
              No existen datos para los filtros seleccionados.
            </small>

          </div>
        `);

        return;
    }

    const limiteVistaPrevia = 50;

    const registrosVisibles = registros.slice(
        0,
        limiteVistaPrevia
    );

    const filas = registrosVisibles.map(
        function (registro, indice) {

            const galones = Number(
                registro.galones || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            const litros = Number(
                registro.litros || 0
            ).toLocaleString(
                'es-EC',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );

            const clasificacionRhomb =
                registro.clasificacion_rhomb ||
                'SIN REGISTRAR';

            return `
        <tr>
                <td>${indice + 1}</td>
                <td>${registro.fecha || ''}</td>
                <td>${registro.mes || ''}</td>
                <td>${registro.fuente_consumo || ''}</td>
                <td>${clasificacionRhomb}</td>
                <td>${registro.identificacion || ''}</td>
                <td>${registro.vehiculo || ''}</td>
                <td>${registro.tipo_combustible || ''}</td>
                <td>${galones}</td>
                <td>${litros}</td>
                <td>${registro.proyecto || ''}</td>
                <td>${registro.responsable || ''}</td>
              </tr>
        `;
        }
    ).join('');

    const totalGalones = Number(
        combustible.totales?.galones || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const totalLitros = Number(
        combustible.totales?.litros || 0
    ).toLocaleString(
        'es-EC',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    const mensajeLimite =
        registros.length > limiteVistaPrevia
            ? `
        <div class="alert alert-info py-2 mt-3 mb-0" >
            <i class="fas fa-info-circle me-2"></i>
                Se muestran los primeros
                ${limiteVistaPrevia} de
                ${registros.length} registros.
                El Excel incluirá todos los registros.
              </div>
        `
            : '';

    $('#tabla_combustible').html(`
        <div>

        <div
          class="d-flex justify-content-between
                 align-items-center flex-wrap gap-2 mb-3"
        >
          <div>
            <h6 class="fw-bold mb-1">
              Consumo de Combustible
            </h6>

            <small class="text-muted">
              Vista previa de los registros encontrados
            </small>
          </div>

          <span
            class="badge bg-dark
                   rounded-pill px-3 py-2"
          >
            ${registros.length} registro${registros.length === 1 ? '' : 's'
        }
          </span>
        </div>

        <div class="table-responsive rounded-3">

          <table
            class="table table-hover align-middle
                   text-nowrap mb-0"
          >

            <thead class="table-dark">
              <tr>
                <th>N°</th>
                <th>Fecha de registro</th>
                <th>Mes</th>
                <th>Fuente de consumo</th>
                <th>Clasificación RHOMB</th>
                <th>N° identificación</th>
                <th>Vehículo / Máquina</th>
                <th>Tipo de combustible</th>
                <th>Cantidad (gal)</th>
                <th>Cantidad (L)</th>
                <th>Proyecto</th>
                <th>Responsable</th>
              </tr>
            </thead>

            <tbody>
              ${filas}
            </tbody>

            <tfoot>
              <tr class="fw-bold table-secondary">
                <td colspan="8">
                  TOTAL
                </td>

                <td>
                  ${totalGalones}
                </td>

                <td>
                  ${totalLitros}
                </td>

                <td colspan="2">
                  REGISTROS: ${registros.length}
                </td>
              </tr>
            </tfoot>

          </table>

        </div>

        ${mensajeLimite}

      </div>
        `);
}

//Funcion para mostrar residuos peligrosos
function mostrarTablaResiduosPeligrosos(residuosPeligrosos) {

    const registros = Array.isArray(
        residuosPeligrosos.registros
    )
        ? residuosPeligrosos.registros
        : [];

    if (registros.length === 0) {
        $('#tabla_residuos_peligrosos').html(`
          <div class="text-center text-muted py-5">

            <i class="fas fa-inbox fa-2x mb-3"></i>

            <div class="fw-semibold">
              Sin registros de Residuos Peligrosos
            </div>

            <small>
              No existen datos para los filtros seleccionados.
            </small>

          </div>
        `);

        return;
    }

    const limiteVistaPrevia = 50;

    const registrosVisibles = registros.slice(
        0,
        limiteVistaPrevia
    );

    const formatearCantidad = function (valor) {
        return Number(valor || 0).toLocaleString(
            'es-EC',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    };

    const filas = registrosVisibles.map(
        function (registro, indice) {

            return `
              <tr>
                <td>${indice + 1}</td>
                <td>${registro.fecha_entrega || ''}</td>
                <td>${registro.mes || ''}</td>
                <td>${registro.codigo || ''}</td>
                <td>${registro.tipo_residuo || ''}</td>
                <td>
                  ${registro.descripcion_residuo || ''}
                </td>
                <td>
                  ${formatearCantidad(
                registro.kilogramos
            )}
                </td>
                <td>
                  ${formatearCantidad(
                registro.toneladas
            )}
                </td>
                <td>
                  ${formatearCantidad(
                registro.litros
            )}
                </td>
                <td>
                  ${formatearCantidad(
                registro.galones
            )}
                </td>
                <td>${registro.plataforma || ''}</td>
                <td>${registro.maquina || ''}</td>
                <td>${registro.cretib || ''}</td>
                <td>
                  ${registro.clasificacion_rhomb ||
                'SIN REGISTRAR'
                }
                </td>
                <td>${registro.gestor || ''}</td>
                <td>${registro.manifiesto || ''}</td>
                <td>${registro.responsable || ''}</td>
                <td>${registro.proyecto || ''}</td>
              </tr>
            `;
        }
    ).join('');

    const totales =
        residuosPeligrosos.totales || {};

    const mensajeLimite =
        registros.length > limiteVistaPrevia
            ? `
              <div class="alert alert-info py-2 mt-3 mb-0">
                <i class="fas fa-info-circle me-2"></i>
                Se muestran los primeros
                ${limiteVistaPrevia} de
                ${registros.length} registros.
                El Excel incluirá todos los registros.
              </div>
            `
            : '';

    $('#tabla_residuos_peligrosos').html(`
      <div>

        <div
          class="d-flex justify-content-between
                 align-items-center flex-wrap gap-2 mb-3"
        >
          <div>
            <h6 class="fw-bold mb-1">
              Residuos Peligrosos y/o Especiales
            </h6>

            <small class="text-muted">
              Vista previa de los registros encontrados
            </small>
          </div>

          <span
            class="badge bg-danger
                   rounded-pill px-3 py-2"
          >
            ${registros.length} registro${registros.length === 1 ? '' : 's'
        }
          </span>
        </div>

        <div class="table-responsive rounded-3">

          <table
            class="table table-hover align-middle
                   text-nowrap mb-0"
          >

            <thead class="table-dark">
              <tr>
                <th>N°</th>
                <th>Fecha de entrega</th>
                <th>Mes</th>
                <th>Código AM 142</th>
                <th>Tipo de residuo</th>
                <th>Descripción</th>
                <th>Cantidad (kg)</th>
                <th>Cantidad (ton)</th>
                <th>Cantidad (L)</th>
                <th>Cantidad (gal)</th>
                <th>Plataforma</th>
                <th>Máquina</th>
                <th>CRETIB</th>
                <th>Clasificación RHOMB</th>
                <th>Empresa gestora</th>
                <th>N° manifiesto</th>
                <th>Entregado por</th>
                <th>Proyecto</th>
              </tr>
            </thead>

            <tbody>
              ${filas}
            </tbody>

            <tfoot>
              <tr class="fw-bold table-danger">
                <td colspan="6">
                  TOTAL
                </td>

                <td>
                  ${formatearCantidad(
            totales.kilogramos
        )}
                </td>

                <td>
                  ${formatearCantidad(
            totales.toneladas
        )}
                </td>

                <td>
                  ${formatearCantidad(
            totales.litros
        )}
                </td>

                <td>
                  ${formatearCantidad(
            totales.galones
        )}
                </td>

                <td colspan="8">
                  REGISTROS: ${registros.length}
                </td>
              </tr>
            </tfoot>

          </table>

        </div>

        ${mensajeLimite}

      </div>
    `);
}

//Funcion para mostrar residuos no peligrosos por victor Alvarez
function mostrarTablaResiduosNoPeligrosos(
    residuosNoPeligrosos
) {

    const registros = Array.isArray(
        residuosNoPeligrosos.registros
    )
        ? residuosNoPeligrosos.registros
        : [];

    if (registros.length === 0) {
        $('#tabla_residuos_no_peligrosos').html(`
          <div class="text-center text-muted py-5">

            <i class="fas fa-inbox fa-2x mb-3"></i>

            <div class="fw-semibold">
              Sin registros de Residuos No Peligrosos
            </div>

            <small>
              No existen datos para los filtros seleccionados.
            </small>

          </div>
        `);

        return;
    }

    const limiteVistaPrevia = 50;

    const registrosVisibles = registros.slice(
        0,
        limiteVistaPrevia
    );

    const formatearCantidad = function (valor) {
        return Number(valor || 0).toLocaleString(
            'es-EC',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    };

    const filas = registrosVisibles.map(
        function (registro, indice) {

            return `
              <tr>
                <td>${indice + 1}</td>
                <td>${registro.fecha_entrega || ''}</td>
                <td>${registro.mes || ''}</td>
                <td>${registro.codigo || ''}</td>
                <td>${registro.tipo_residuo || ''}</td>

                <td>
                  ${registro.descripcion_residuo || ''}
                </td>

                <td>
                  ${formatearCantidad(
                registro.kilogramos
            )}
                </td>

                <td>
                  ${formatearCantidad(
                registro.toneladas
            )}
                </td>

                <td>
                  ${formatearCantidad(
                registro.litros
            )}
                </td>

                <td>
                  ${formatearCantidad(
                registro.galones
            )}
                </td>

                <td>${registro.plataforma || ''}</td>
                <td>${registro.maquina || ''}</td>
                <td>${registro.cretib || 'NO APLICA'}</td>

                <td>
                  ${registro.clasificacion_rhomb ||
                'SIN REGISTRAR'
                }
                </td>

                <td>${registro.gestor || ''}</td>
                <td>${registro.manifiesto || ''}</td>
                <td>${registro.responsable || ''}</td>
                <td>${registro.proyecto || ''}</td>
              </tr>
            `;
        }
    ).join('');

    const totales =
        residuosNoPeligrosos.totales || {};

    const mensajeLimite =
        registros.length > limiteVistaPrevia
            ? `
              <div class="alert alert-info py-2 mt-3 mb-0">
                <i class="fas fa-info-circle me-2"></i>
                Se muestran los primeros
                ${limiteVistaPrevia} de
                ${registros.length} registros.
                El Excel incluirá todos los registros.
              </div>
            `
            : '';

    $('#tabla_residuos_no_peligrosos').html(`
      <div>

        <div
          class="d-flex justify-content-between
                 align-items-center flex-wrap gap-2 mb-3"
        >
          <div>
            <h6 class="fw-bold mb-1">
              Residuos No Peligrosos
            </h6>

            <small class="text-muted">
              Vista previa de los registros encontrados
            </small>
          </div>

          <span
            class="badge bg-success
                   rounded-pill px-3 py-2"
          >
            ${registros.length} registro${registros.length === 1 ? '' : 's'
        }
          </span>
        </div>

        <div class="table-responsive rounded-3">

          <table
            class="table table-hover align-middle
                   text-nowrap mb-0"
          >

            <thead class="table-dark">
              <tr>
                <th>N°</th>
                <th>Fecha de entrega</th>
                <th>Mes</th>
                <th>Código AM 142</th>
                <th>Tipo de residuo</th>
                <th>Descripción</th>
                <th>Cantidad (kg)</th>
                <th>Cantidad (ton)</th>
                <th>Cantidad (L)</th>
                <th>Cantidad (gal)</th>
                <th>Plataforma</th>
                <th>Máquina</th>
                <th>CRETIB</th>
                <th>Clasificación RHOMB</th>
                <th>Empresa gestora</th>
                <th>N° manifiesto</th>
                <th>Entregado por</th>
                <th>Proyecto</th>
              </tr>
            </thead>

            <tbody>
              ${filas}
            </tbody>

            <tfoot>
              <tr class="fw-bold table-success">
                <td colspan="6">
                  TOTAL
                </td>

                <td>
                  ${formatearCantidad(
            totales.kilogramos
        )}
                </td>

                <td>
                  ${formatearCantidad(
            totales.toneladas
        )}
                </td>

                <td>
                  ${formatearCantidad(
            totales.litros
        )}
                </td>

                <td>
                  ${formatearCantidad(
            totales.galones
        )}
                </td>

                <td colspan="8">
                  REGISTROS: ${registros.length}
                </td>
              </tr>
            </tfoot>

          </table>

        </div>

        ${mensajeLimite}

      </div>
    `);
}


//Funcion para mostrar el mensaje de sin registros en el consolidado por Victor Alvarez
function mostrarSinRegistros(selector) {

    $(selector).html(`
        <div class="text-center text-muted py-5" >

      <i class="fas fa-inbox fa-2x mb-3"></i>

      <div class="fw-semibold">
        Sin registros cargados
      </div>

      <small>
        Este indicador se conectará en el siguiente paso.
      </small>

    </div>
        `);
}

$(document).on(
    'click',
    '#btn_excel_consolidado',
    function () {

        if (!filtrosConsolidadoValidos) {
            mensajeConsolidado(
                'Primero genera la vista previa del consolidado.',
                'warning'
            );

            return;
        }

        const formulario = $('<form>', {
            method: 'POST',
            action: '../EXCEL/CONSOLIDADO_HSE.php',
            target: '_blank'
        });

        formulario.append(
            $('<input>', {
                type: 'hidden',
                name: 'anio',
                value:
                    filtrosConsolidadoValidos.anio
            })
        );

        formulario.append(
            $('<input>', {
                type: 'hidden',
                name: 'mes',
                value:
                    filtrosConsolidadoValidos.mes
            })
        );

        formulario.append(
            $('<input>', {
                type: 'hidden',
                name: 'proyecto',
                value:
                    filtrosConsolidadoValidos.proyecto
            })
        );

        formulario.appendTo('body');
        formulario.trigger('submit');
        formulario.remove();
    }
);
//Funcion para mostrar mensajes de alerta en el consolidado por Victor Alvarez
function mensajeConsolidado(mensaje, icono) {

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icono,
        title: mensaje,
        showConfirmButton: false,
        timer: 2800,
        timerProgressBar: true
    });
}