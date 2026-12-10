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
