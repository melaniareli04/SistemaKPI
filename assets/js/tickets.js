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
