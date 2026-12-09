<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesiÃ³n | Sistema KPI</title>

    <style>

        :root {
            --azul: #369DF7;
            --azul-oscuro: #075DA6;
            --azul-claro: #8EC8FA;
            --azul-suave: #BADDFC;
            --gris: #9DA0A3;
            --azul-profundo: #032645;
            --fondo: #E7F3FE;
            --blanco: #FFFFFF;
            --texto: #253B50;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            padding: 30px 5%;
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--texto);
            background:
                radial-gradient(
                    circle at top right,
                    var(--azul-suave),
                    transparent 35%
                ),
                var(--fondo);
        }
        .encabezado {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1250px;
            margin: 0 auto 30px;
            color: var(--azul-profundo);
        }

        .encabezado-marca {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .logo {
            width: 75px;
            height: 75px;
            flex-shrink: 0;
        }
        .logo-empresa {
            width: 150px;
            height: auto;
            max-height: 80px;
            object-fit: contain;
            margin-left: 30px;
        }

        .encabezado h1 {
            font-size: clamp(23px, 3vw, 36px);
            line-height: 1.2;
        }

        .encabezado p {
            margin-top: 6px;
            font-size: clamp(13px, 1.5vw, 18px);
            color: var(--azul-oscuro);
        }

        .contenedor {
            display: grid;
            grid-template-columns: 1fr 1fr;
            max-width: 1250px;
            min-height: 650px;
            margin: auto;
            overflow: hidden;
            border-radius: 20px;
            background: var(--blanco);
            box-shadow: 0 15px 45px #03264515;
        }

        .bienvenida {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 50px 40px 30px;
            position: relative;
            overflow: hidden;

            background: linear-gradient(
                145deg,
                #E7F3FE,
                #BADDFC,
                #8EC8FA
            );
        }

        .bienvenida::before,
        .bienvenida::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: #FFFFFF50;
        }

        .bienvenida::before {
            width: 220px;
            height: 220px;
            top: 180px;
            right: -100px;
        }

        .bienvenida::after {
            width: 180px;
            height: 180px;
            bottom: 30px;
            left: -100px;
        }

        .texto-bienvenida,
        .ilustracion,
        .frase {
            position: relative;
            z-index: 1;
        }

        .texto-bienvenida h2 {
            font-family: Georgia, serif;
            font-size: clamp(38px, 4vw, 58px);
            font-weight: normal;
            color: var(--azul-oscuro);
            margin-bottom: 15px;
        }

        .texto-bienvenida p {
            font-size: 18px;
            line-height: 1.8;
            max-width: 430px;
        }

        .ilustracion {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 300px;
        }

        .escritorio {
            position: relative;
            width: min(100%, 420px);
            height: 270px;
            border-bottom: 13px solid #075DA6;
            border-radius: 5px;
        }

        .laptop {
            position: absolute;
            width: 76%;
            height: 205px;
            top: 5px;
            left: 12%;
            padding: 7px;
            background: var(--azul-profundo);
            border-radius: 12px 12px 5px 5px;
            box-shadow: 0 10px 20px #03264525;
            transform: rotate(-2deg);
        }

        .pantalla {
            height: 100%;
            padding: 12px;
            background: #FFFFFF;
            border-radius: 4px;
        }

        .barra {
            width: 100%;
            height: 13px;
            margin-bottom: 12px;
            border-radius: 4px;
            background: var(--azul-suave);
        }

        .paneles {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .mini-panel {
            height: 42px;
            background: var(--fondo);
            border-radius: 5px;
            border: 1px solid var(--azul-suave);
        }

        .grafica {
            display: flex;
            align-items: end;
            justify-content: space-around;
            gap: 8px;
            height: 85px;
            margin-top: 10px;
            padding: 8px;
            background: var(--fondo);
            border-radius: 5px;
        }

        .grafica span {
            width: 17%;
            background: var(--azul);
            border-radius: 3px 3px 0 0;
        }

        .grafica span:nth-child(1) {
            height: 35%;
        }

        .grafica span:nth-child(2) {
            height: 55%;
        }

        .grafica span:nth-child(3) {
            height: 45%;
        }

        .grafica span:nth-child(4) {
            height: 75%;
        }

        .grafica span:nth-child(5) {
            height: 100%;
        }

        .base-laptop {
            position: absolute;
            bottom: -17px;
            left: -5%;
            width: 110%;
            height: 12px;
            background: #9DA0A3;
            border-radius: 3px 3px 10px 10px;
        }

        .planta {
            position: absolute;
            bottom: 20px;
            left: 0;
            font-size: 58px;
        }

        .libreta {
            position: absolute;
            right: 0;
            bottom: 20px;
            font-size: 48px;
            transform: rotate(-10deg);
        }

        .frase {
            text-align: center;
            padding-top: 10px;
            color: var(--azul-profundo);
            font-style: italic;
            font-size: 15px;
        }

        .login {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 50px clamp(25px, 5vw, 70px);
        }

        .login h2 {
            font-size: clamp(29px, 3vw, 39px);
            color: var(--azul-profundo);
            margin-bottom: 10px;
        }

        .subtitulo {
            color: #667788;
            font-size: 16px;
            margin-bottom: 32px;
        }

        .campo {
            margin-bottom: 22px;
        }

        .campo label {
            display: block;
            margin-bottom: 9px;
            font-size: 15px;
            font-weight: 600;
            color: var(--azul-profundo);
        }

        .entrada {
            display: flex;
            align-items: center;
            height: 58px;
            padding: 0 15px;
            border: 1px solid #D2DFEA;
            border-radius: 10px;
            background: var(--blanco);
            transition: .2s;
        }

        .entrada:focus-within {
            border-color: var(--azul);
            box-shadow: 0 0 0 3px #369DF720;
        }

        .icono {
            width: 27px;
            margin-right: 12px;
            text-align: center;
            font-size: 22px;
            color: var(--azul-oscuro);
        }

        .entrada input {
            width: 100%;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            color: var(--texto);
            font-size: 16px;
        }

        .entrada input::placeholder {
            color: var(--gris);
        }

        .ver-password {
            border: none;
            background: transparent;
            color: var(--azul-oscuro);
            cursor: pointer;
            padding: 5px;
            font-size: 20px;
        }

        .titulo-modulo {
            margin: 5px 0 14px;
            font-size: 16px;
            font-weight: 600;
            color: var(--azul-profundo);
        }

        .modulos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 25px;
        }

        .modulo {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 105px;
            border: 1px solid var(--azul-claro);
            border-radius: 12px;
            background: #F8FBFF;
            color: var(--azul-profundo);
            font-size: 16px;
            cursor: pointer;
            transition: .2s;
        }

        .icono-modulo {
            font-size: 30px;
            color: var(--azul-oscuro);
        }

        .modulo:hover {
            background: var(--fondo);
            transform: translateY(-2px);
        }

        .modulo.seleccionado {
            border: 2px solid var(--azul-oscuro);
            background: var(--azul-suave);
            box-shadow: 0 0 0 3px #369DF715;
        }

        .modulo:focus-visible,
        .boton:focus-visible {
            outline: 3px solid var(--azul);
            outline-offset: 3px;
        }

        .boton {
            width: 100%;
            min-height: 58px;
            border: none;
            border-radius: 10px;

            background: linear-gradient(
                100deg,
                var(--azul),
                var(--azul-oscuro)
            );

            color: var(--blanco);
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        .boton:hover {
            background: var(--azul-profundo);
            transform: translateY(-1px);
        }

        .mensaje {
            margin-top: 15px;
            color: var(--azul-oscuro);
            text-align: center;
            font-size: 14px;
            line-height: 1.5;
        }

        @media (max-width: 850px) {

            body {
                padding: 22px 4%;
            }

            .encabezado {
                margin-bottom: 25px;
            }

            .logo-empresa {
                width: 120px;
            }

            .contenedor {
                grid-template-columns: 1fr;
            }

            .bienvenida {
                padding: 35px 30px 25px;
            }

            .ilustracion {
                min-height: 260px;
            }

            .login {
                padding: 40px 30px;
            }
        }

        @media (max-width: 480px) {

            body {
                padding: 18px 4%;
            }

            .encabezado {
                align-items: flex-start;
            }

            .encabezado-marca {
                gap: 12px;
            }

            .logo {
                width: 55px;
                height: 55px;
            }

            .logo-empresa {
                width: 85px;
                max-height: 60px;
                margin-left: 10px;
            }

            .encabezado h1 {
                font-size: 23px;
            }

            .encabezado p {
                font-size: 12px;
            }

            .texto-bienvenida p {
                font-size: 16px;
            }

            .ilustracion {
                min-height: 220px;
            }

            .escritorio {
                transform: scale(.85);
            }

            .modulos {
                gap: 9px;
            }

            .modulo {
                min-height: 90px;
                font-size: 14px;
            }

            .login {
                padding: 35px 20px;
            }
        }

    </style>
</head>

<body>
<!-- ENCABEZADO  -->
 
<header class="encabezado">

    <div class="encabezado-marca">

        <svg class="logo" viewBox="0 0 100 100"
             fill="none"
             stroke="#032645"
             stroke-width="4"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">

            <rect x="7" y="10" width="86" height="60" rx="5"/>
            <path d="M7 55 H93"/>
            <path d="M35 90 H65 M43 70 V90 M57 70 V90"/>
            <circle cx="50" cy="34" r="12"/>
            <path d="M50 17 V22 M50 46 V51 M33 34 H38 M62 34 H67"/>

        </svg>

        <div>
            <h1>Sistema KPI</h1>
            <p>
                GestiÃ³n de Solicitudes de AtenciÃ³n y ObtenciÃ³n de KPI's
            </p>
        </div>

    </div>
    <img
        src="assets/img/logocar.png"
        alt="Logo de Cartonera PlÃ¡stica"
        class="logo-empresa"
    >

</header>


<main class="contenedor">

    <section class="bienvenida">

        <div class="texto-bienvenida">

            <h2>Â¡Bienvenido!</h2>

            <p>
                Inicia sesiÃ³n para acceder al sistema
                y consultar la informaciÃ³n de atenciÃ³n
                y seguimiento de solicitudes.
            </p>

        </div>


        <div class="ilustracion" aria-hidden="true">

            <div class="escritorio">

                <div class="planta">ðŸª´</div>

                <div class="laptop">

                    <div class="pantalla">

                        <div class="barra"></div>

                        <div class="paneles">

                            <div class="mini-panel"></div>
                            <div class="mini-panel"></div>

                        </div>

                        <div class="grafica">

                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>
                            <span></span>

                        </div>

                    </div>

                    <div class="base-laptop"></div>

                </div>

                <div class="libreta">ðŸ“˜</div>

            </div>

        </div>


        <p class="frase">
            CARTONERA PLASTICA
        </p>

    </section>


    <section class="login">

        <h2>Iniciar sesiÃ³n</h2>

        <p class="subtitulo">
            Ingresa tus credenciales para continuar
        </p>


        <form id="formLogin" action="login.php" method="POST">


            <div class="campo">

                <label for="usuario">
                    Usuario
                </label>

                <div class="entrada">

                    <span class="icono" aria-hidden="true"></span>

                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        placeholder="Ingresa tu usuario"
                        autocomplete="username"
                        required
                    >

                </div>

            </div>


            <div class="campo">

                <label for="contrasena">
                    ContraseÃ±a
                </label>

                <div class="entrada">

                    <span class="icono" aria-hidden="true"></span>

                    <input
                        type="password"
                        id="contrasena"
                        name="contrasena"
                        placeholder="Ingresa tu contraseÃ±a"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="ver-password"
                        id="verPassword"
                        aria-label="Mostrar contraseÃ±a"
                        aria-pressed="false"
                    >
                        â—‰
                    </button>

                </div>

            </div>


            <p class="titulo-modulo">
                Selecciona tu mÃ³dulo:
            </p>


            <input
                type="hidden"
                id="rol"
                name="rol"
                value=""
            >


            <div class="modulos">

                <button
                    type="button"
                    class="modulo"
                    data-rol="Ingeniero"
                    aria-pressed="false"
                >
                    <span class="icono-modulo"></span>
                    <span>Ingeniero</span>
                </button>


                <button
                    type="button"
                    class="modulo"
                    data-rol="Administrador"
                    aria-pressed="false"
                >
                    <span class="icono-modulo"></span>
                    <span>Administrador</span>
                </button>

            </div>


            <button type="submit" class="boton">
                Iniciar sesiÃ³n &nbsp; â†’
            </button>


            <p
                class="mensaje"
                id="mensaje"
                role="status"
                aria-live="polite"
            ></p>

        </form>

    </section>

</main>


<script>

    const modulos =
        document.querySelectorAll(".modulo");

    const campoRol =
        document.getElementById("rol");

    const formulario =
        document.getElementById("formLogin");

    const mensaje =
        document.getElementById("mensaje");

    modulos.forEach(function(modulo) {

        modulo.addEventListener("click", function() {

            modulos.forEach(function(item) {

                item.classList.remove("seleccionado");

                item.setAttribute(
                    "aria-pressed",
                    "false"
                );

            });
            modulo.classList.add("seleccionado");

            modulo.setAttribute(
                "aria-pressed",
                "true"
            );
            campoRol.value =
                modulo.dataset.rol;
            mensaje.textContent = "";

        });

    });

    document
        .getElementById("verPassword")
        .addEventListener("click", function() {

            const contrasena =
                document.getElementById("contrasena");

            const mostrar =
                contrasena.type === "password";
            contrasena.type =
                mostrar ? "text" : "password";
            this.setAttribute(
                "aria-pressed",
                String(mostrar)
            );
            this.setAttribute(
                "aria-label",
                mostrar
                    ? "Ocultar contraseÃ±a"
                    : "Mostrar contraseÃ±a"
            );
            this.textContent =
                mostrar ? "â—Ž" : "â—‰";
        });

    formulario.addEventListener(
        "submit",
        function(event) {

            if (!campoRol.value) {

                event.preventDefault();

                mensaje.textContent =
                    "Selecciona el mÃ³dulo al que deseas ingresar.";

                return;
            }

        }
    );

</script>

</body>
</html>
