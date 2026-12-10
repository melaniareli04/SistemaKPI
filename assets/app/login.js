document.addEventListener("DOMContentLoaded", function () {

    const password = document.getElementById("contrasena");
    const verPassword = document.getElementById("verPassword");
    const rol = document.getElementById("rol");
    const modulos = document.querySelectorAll(".modulo");
    const formLogin = document.getElementById("formLogin");
    const mensaje = document.getElementById("mensaje");

    if (verPassword && password) {
        verPassword.addEventListener("click", function () {
            const mostrar = password.type === "password";

            password.type = mostrar ? "text" : "password";
            verPassword.setAttribute("aria-pressed", mostrar ? "true" : "false");
            verPassword.setAttribute(
                "aria-label",
                mostrar ? "Ocultar contraseña" : "Mostrar contraseña"
            );
        });
    }

    modulos.forEach(function (modulo) {
        modulo.addEventListener("click", function () {

            modulos.forEach(function (item) {
                item.classList.remove("seleccionado");
                item.setAttribute("aria-pressed", "false");
            });

            modulo.classList.add("seleccionado");
            modulo.setAttribute("aria-pressed", "true");

            rol.value = modulo.dataset.rol;
        });
    });

    if (formLogin) {
        formLogin.addEventListener("submit", function (event) {

            if (!rol.value) {
                event.preventDefault();

                if (mensaje) {
                    mensaje.textContent = "Selecciona un módulo para continuar.";
                }

                return;
            }

            if (mensaje) {
                mensaje.textContent = "";
            }
        });
    }

});