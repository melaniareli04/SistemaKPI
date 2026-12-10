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

        fetch("../sincronizacion/importar.php?automatico=1", {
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
