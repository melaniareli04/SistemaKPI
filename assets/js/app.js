function mostrarCierre()
{
    const formulario =
        document.getElementById(
            "formCierre"
        );

    if (formulario) {

        formulario.style.display =
            "block";

        formulario.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });

        const textarea =
            document.getElementById(
                "comentario_cierre"
            );

        if (textarea) {
            textarea.focus();
        }
    }
}


function ocultarCierre()
{
    const formulario =
        document.getElementById(
            "formCierre"
        );

    if (formulario) {

        formulario.style.display =
            "none";
    }
}

document.addEventListener("DOMContentLoaded", function () {

    const rol =
        document.getElementById("rol");

    const campoTipoAcceso =
        document.getElementById("campoTipoAcceso");

    const tipoAcceso =
        document.getElementById("tipoAcceso");

    const campoIngeniero =
        document.getElementById("campoIngeniero");

    const idIngeniero =
        document.getElementById("idIngeniero");


    if (
        !rol ||
        !campoTipoAcceso ||
        !tipoAcceso ||
        !campoIngeniero ||
        !idIngeniero
    ) {
        return;
    }


    function actualizarFormulario() {

        if (rol.value === "Ingeniero") {

            campoTipoAcceso.classList.remove("oculto");

            campoIngeniero.classList.remove("oculto");

            tipoAcceso.required = true;

            idIngeniero.required = true;

        } else if (rol.value === "Administrador") {

            campoTipoAcceso.classList.add("oculto");

            campoIngeniero.classList.add("oculto");

            tipoAcceso.required = false;

            idIngeniero.required = false;

            tipoAcceso.value = "";

            idIngeniero.value = "";

        } else {

            campoTipoAcceso.classList.add("oculto");

            campoIngeniero.classList.add("oculto");

            tipoAcceso.required = false;

            idIngeniero.required = false;

            tipoAcceso.value = "";

            idIngeniero.value = "";
        }
    }


    rol.addEventListener(
        "change",
        actualizarFormulario
    );


    actualizarFormulario();

});

document.addEventListener("DOMContentLoaded", function () {

    const estado =
        document.getElementById("estadoSincronizacion");

    if (!estado) {
        return;
    }

    const clave =
        "ultimaSincronizacionKPI";

    const intervalo =
        5 * 60 * 1000;

    let sincronizando = false;


    function sincronizarAutomaticamente()
    {
        if (document.hidden || sincronizando) {
            return;
        }

        const ultimaSincronizacion =
            parseInt(
                localStorage.getItem(clave) || "0",
                10
            );

        const ahora =
            Date.now();

        if (
            ahora - ultimaSincronizacion <
            intervalo
        ) {
            estado.textContent =
                "La información está actualizada.";

            estado.style.color =
                "#247A3B";

            return;
        }

        sincronizando = true;

        estado.textContent =
            "Verificando actualización automática...";

        estado.style.color =
            "#667788";

        fetch("importar.php?automatico=1", {
            method: "GET",
            cache: "no-store",
            headers: {
                "Accept": "application/json"
            }
        })

        .then(function (respuesta) {

            if (!respuesta.ok) {
                throw new Error(
                    "Error HTTP " + respuesta.status
                );
            }

            return respuesta.json();
        })

        .then(function (datos) {

            if (datos.ok) {

                localStorage.setItem(
                    clave,
                    Date.now().toString()
                );

                estado.textContent =
                    datos.mensaje ||
                    "Información sincronizada automáticamente.";

                estado.style.color =
                    "#075DA6";

            } else {

                estado.textContent =
                    datos.mensaje ||
                    "No se pudo realizar la actualización automática.";

                estado.style.color =
                    "#D32F2F";
            }
        })

        .catch(function (error) {

            console.error(
                "Error de sincronización:",
                error
            );

            estado.textContent =
                "No fue posible realizar la actualización automática.";

            estado.style.color =
                "#D32F2F";
        })

        .finally(function () {

            sincronizando = false;
        });
    }


    sincronizarAutomaticamente();


    setInterval(function () {

        sincronizarAutomaticamente();

    }, intervalo);


    document.addEventListener(
        "visibilitychange",
        function () {

            if (!document.hidden) {
                sincronizarAutomaticamente();
            }
        }
    );

});

document.addEventListener("DOMContentLoaded", function () {

    const buscador =
        document.getElementById("buscarUsuario");

    const selectorEstado =
        document.getElementById("selectorEstado");

    const filas =
        document.querySelectorAll(".fila-ticket");

    const filaSinResultados =
        document.getElementById("filaSinResultados");


    if (
        !buscador ||
        !selectorEstado ||
        !filaSinResultados
    ) {
        return;
    }


    function filtrarTickets()
    {
        const textoBusqueda =
            buscador.value
                .trim()
                .toLowerCase();

        const estadoSeleccionado =
            selectorEstado.value;

        let encontrados = 0;


        filas.forEach(function (fila) {

            const nombre =
                fila.dataset.nombre || "";

            const estado =
                parseInt(
                    fila.dataset.estado,
                    10
                );


            const coincideNombre =
                textoBusqueda === "" ||
                nombre.startsWith(
                    textoBusqueda
                );


            let coincideEstado = false;


            if (
                estadoSeleccionado ===
                "todos"
            ) {

                coincideEstado =
                    estado === 1 ||
                    estado === 2 ||
                    estado === 3;

            }
            else if (
                estadoSeleccionado ===
                "abiertos"
            ) {

                coincideEstado =
                    estado === 1 ||
                    estado === 3;

            }
            else if (
                estadoSeleccionado ===
                "cerrados"
            ) {

                coincideEstado =
                    estado === 2;
            }


            if (
                coincideNombre &&
                coincideEstado
            ) {

                fila.style.display = "";

                encontrados++;

            }
            else {

                fila.style.display =
                    "none";
            }
        });


        if (encontrados === 0) {

            filaSinResultados.style.display =
                "";

        }
        else {

            filaSinResultados.style.display =
                "none";
        }
    }


    buscador.addEventListener(
        "input",
        filtrarTickets
    );

    selectorEstado.addEventListener(
        "change",
        filtrarTickets
    );

    filtrarTickets();

});
