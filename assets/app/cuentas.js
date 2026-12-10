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
