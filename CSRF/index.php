<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | Sistema KPI</title>

    <style>

        :root{
            --azul:#369DF7;
            --azul-oscuro:#075DA6;
            --azul-claro:#8EC8FA;
            --azul-suave:#BADDFC;
            --azul-profundo:#032645;
            --fondo:#E7F3FE;
            --blanco:#FFFFFF;
            --texto:#253B50;
            --gris:#667085;
            --borde:#DCEEFF;
        }

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        body{
            min-height:100vh;
            padding:28px 5%;
            font-family:"Segoe UI",Arial,Helvetica,sans-serif;
            color:var(--texto);
            background:
                radial-gradient(
                    circle at top right,
                    rgba(54,157,247,.14),
                    transparent 30%
                ),
                linear-gradient(
                    135deg,
                    #E7F3FE 0%,
                    #F8FBFF 52%,
                    #E7F3FE 100%
                );
        }

        /* =========================
           ENCABEZADO
        ========================= */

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

        /* =========================
           CONTENEDOR PRINCIPAL
        ========================= */

        .contenedor{
            display:grid;
            grid-template-columns:minmax(0,1fr) minmax(390px,.88fr);
            max-width:1250px;
            min-height:610px;
            margin:0 auto;
            overflow:hidden;
            border:1px solid rgba(186,221,252,.8);
            border-radius:20px;
            background:var(--blanco);
            box-shadow:0 15px 40px rgba(3,38,69,.12);
        }

        /* =========================
           BIENVENIDA
        ========================= */

        .bienvenida{
            position:relative;
            display:flex;
            flex-direction:column;
            justify-content:space-between;
            min-width:0;
            padding:40px 42px 25px;
            overflow:hidden;
            background:
                linear-gradient(
                    145deg,
                    #E7F3FE 0%,
                    #BADDFC 54%,
                    #8EC8FA 100%
                );
        }

        .bienvenida::before,
        .bienvenida::after{
            content:"";
            position:absolute;
            border-radius:50%;
            background:rgba(255,255,255,.30);
            pointer-events:none;
        }

        .bienvenida::before{
            width:240px;
            height:240px;
            top:135px;
            right:-110px;
        }

        .bienvenida::after{
            width:190px;
            height:190px;
            bottom:-85px;
            left:-85px;
        }

        .texto-bienvenida,
        .ilustracion,
        .frase{
            position:relative;
            z-index:1;
        }

        .texto-bienvenida h2{
            margin-bottom:12px;
            color:var(--azul-oscuro);
            font-family:Georgia,serif;
            font-size:clamp(38px,4vw,54px);
            font-weight:normal;
            line-height:1.1;
        }

        .texto-bienvenida p{
            max-width:460px;
            color:#294761;
            font-size:17px;
            line-height:1.65;
        }

        /* =========================
           ILUSTRACION
        ========================= */

        .ilustracion{
            display:flex;
            align-items:center;
            justify-content:center;
            min-height:290px;
        }

        .escritorio{
            position:relative;
            width:min(100%,420px);
            height:260px;
            border-bottom:12px solid var(--azul-oscuro);
            border-radius:5px;
        }

        .laptop{
            position:absolute;
            top:4px;
            left:12%;
            width:76%;
            height:198px;
            padding:7px;
            border-radius:12px 12px 5px 5px;
            background:var(--azul-profundo);
            box-shadow:0 12px 22px rgba(3,38,69,.20);
            transform:rotate(-2deg);
        }

        .pantalla{
            height:100%;
            padding:11px;
            border-radius:4px;
            background:#FFFFFF;
        }

        .barra{
            width:100%;
            height:12px;
            margin-bottom:11px;
            border-radius:4px;
            background:var(--azul-suave);
        }

        .paneles{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:9px;
        }

        .mini-panel{
            height:40px;
            border:1px solid var(--azul-suave);
            border-radius:5px;
            background:var(--fondo);
        }

        .grafica{
            display:flex;
            align-items:end;
            justify-content:space-around;
            gap:7px;
            height:82px;
            margin-top:9px;
            padding:8px;
            border-radius:5px;
            background:var(--fondo);
        }

        .grafica span{
            width:17%;
            border-radius:3px 3px 0 0;
            background:var(--azul);
        }

        .grafica span:nth-child(1){height:35%;}
        .grafica span:nth-child(2){height:55%;}
        .grafica span:nth-child(3){height:45%;}
        .grafica span:nth-child(4){height:75%;}
        .grafica span:nth-child(5){height:100%;}

        .base-laptop{
            position:absolute;
            bottom:-17px;
            left:-5%;
            width:110%;
            height:12px;
            border-radius:3px 3px 10px 10px;
            background:#9DA0A3;
        }

        .planta{
            position:absolute;
            bottom:16px;
            left:0;
            font-size:54px;
        }

        .libreta{
            position:absolute;
            right:0;
            bottom:16px;
            font-size:45px;
            transform:rotate(-10deg);
        }

        .frase{
            padding-top:8px;
            color:var(--azul-profundo);
            font-size:13px;
            font-style:italic;
            font-weight:600;
            letter-spacing:1.4px;
            text-align:center;
        }

        /* =========================
           LOGIN
        ========================= */

        .login{
            display:flex;
            flex-direction:column;
            justify-content:center;
            padding:42px clamp(30px,5vw,65px);
            background:#FFFFFF;
        }

        .login h2{
            margin-bottom:7px;
            color:var(--azul-profundo);
            font-size:clamp(28px,3vw,37px);
            line-height:1.15;
        }

        .subtitulo{
            margin-bottom:27px;
            color:var(--gris);
            font-size:15px;
        }

        .campo{
            margin-bottom:18px;
        }

        .campo label{
            display:block;
            margin-bottom:8px;
            color:var(--azul-profundo);
            font-size:14px;
            font-weight:600;
        }

        .entrada{
            display:flex;
            align-items:center;
            height:54px;
            padding:0 13px;
            border:1px solid #D2DFEA;
            border-radius:10px;
            background:#FFFFFF;
            transition:.2s ease;
        }

        .entrada:hover{
            border-color:var(--azul-claro);
        }

        .entrada:focus-within{
            border-color:var(--azul);
            box-shadow:0 0 0 3px rgba(54,157,247,.13);
        }

        .icono{
            width:27px;
            margin-right:10px;
            color:var(--azul-oscuro);
            font-size:21px;
            text-align:center;
        }

        .entrada input{
            width:100%;
            min-width:0;
            border:none;
            outline:none;
            background:transparent;
            color:var(--texto);
            font-size:15px;
        }

        .entrada input::placeholder{
            color:var(--gris);
        }

        .ver-password{
            border:none;
            padding:5px;
            color:var(--azul-oscuro);
            background:transparent;
            cursor:pointer;
            font-size:19px;
            line-height:1;
        }

        .ver-password:hover{
            color:var(--azul);
        }

        /* =========================
           MODULOS
        ========================= */

        .titulo-modulo{
            margin:3px 0 11px;
            color:var(--azul-profundo);
            font-size:14px;
            font-weight:600;
        }

        .modulos{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:11px;
            margin-bottom:21px;
        }

        .modulo{
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            gap:7px;
            min-height:96px;
            border:1px solid var(--azul-suave);
            border-radius:11px;
            color:var(--azul-profundo);
            background:#F8FBFF;
            font-size:14px;
            font-weight:600;
            cursor:pointer;
            transition:.2s ease;
        }

        .icono-modulo{
            color:var(--azul-oscuro);
            font-size:27px;
        }

        .modulo:hover{
            border-color:var(--azul-claro);
            background:var(--fondo);
            transform:translateY(-1px);
            box-shadow:0 5px 12px rgba(7,93,166,.09);
        }

        .modulo.seleccionado{
            border:2px solid var(--azul-oscuro);
            background:var(--azul-suave);
            box-shadow:0 0 0 3px rgba(54,157,247,.10);
        }

        .modulo:focus-visible,
        .boton:focus-visible,
        .ver-password:focus-visible{
            outline:3px solid var(--azul);
            outline-offset:3px;
        }

        /* =========================
           BOTON
        ========================= */

        .boton{
            width:100%;
            min-height:54px;
            border:1px solid var(--azul-oscuro);
            border-radius:10px;
            color:#FFFFFF;
            background:
                linear-gradient(
                    110deg,
                    #075DA6,
                    #032645
                );
            box-shadow:0 5px 13px rgba(7,93,166,.16);
            font-size:16px;
            font-weight:600;
            cursor:pointer;
            transition:.2s ease;
        }

        .boton:hover{
            background:
                linear-gradient(
                    110deg,
                    #032645,
                    #075DA6
                );
            transform:translateY(-1px);
            box-shadow:0 7px 16px rgba(7,93,166,.20);
        }

        .mensaje{
            min-height:20px;
            margin-top:12px;
            color:var(--azul-oscuro);
            font-size:13px;
            line-height:1.45;
            text-align:center;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media(max-width:950px){
            body{
                padding:22px 4%;
            }

            .encabezado{
                margin-bottom:20px;
            }

            .contenedor{
                grid-template-columns:1fr;
            }

            .bienvenida{
                min-height:500px;
                padding:35px 30px 24px;
            }

            .login{
                padding:38px 30px 42px;
            }
        }

        @media(max-width:600px){
            body{
                padding:15px 3%;
            }

            .encabezado{
                align-items:flex-start;
                padding:15px 17px;
            }

            .encabezado-marca{
                gap:11px;
            }

            .logo{
                width:48px;
                height:48px;
                padding:7px;
            }

            .logo-empresa{
                width:85px;
                max-height:50px;
            }

            .encabezado h1{
                font-size:20px;
            }

            .encabezado p{
                font-size:10.5px;
            }

            .bienvenida{
                min-height:430px;
                padding:30px 22px 22px;
            }

            .texto-bienvenida h2{
                font-size:39px;
            }

            .texto-bienvenida p{
                font-size:15px;
            }

            .ilustracion{
                min-height:215px;
            }

            .escritorio{
                transform:scale(.80);
            }

            .login{
                padding:32px 20px 35px;
            }

            .login h2{
                font-size:29px;
            }

            .modulos{
                gap:8px;
            }

            .modulo{
                min-height:88px;
                font-size:13px;
            }
        }

        @media(max-width:420px){
            .encabezado{
                flex-direction:column;
                align-items:stretch;
            }

            .logo-empresa{
                align-self:flex-end;
                width:90px;
            }

            .contenedor{
                border-radius:15px;
            }

            .bienvenida{
                min-height:400px;
            }

            .escritorio{
                transform:scale(.68);
            }

            .modulos{
                grid-template-columns:1fr;
            }

            .modulo{
                min-height:76px;
                flex-direction:row;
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
                Gestión de Solicitudes de Atención y Obtención de KPI's
            </p>
        </div>

    </div>
    <img
        src="../assets/img/logocar.png"
        alt="Logo de Cartonera Plástica"
        class="logo-empresa"
    >

</header>


<main class="contenedor">

    <section class="bienvenida">

        <div class="texto-bienvenida">

            <h2>¡Bienvenido!</h2>

            <p>
                Inicia sesión para acceder al sistema
                y consultar la información de atención
                y seguimiento de solicitudes.
            </p>

        </div>


        <div class="ilustracion" aria-hidden="true">

            <div class="escritorio">

                <div class="planta">&#x1FAB4;</div>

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

                <div class="libreta">&#x1F4D8;</div>

            </div>

        </div>


        <p class="frase">
            CARTONERA PLASTICA
        </p>

    </section>


    <section class="login">

        <h2>Iniciar sesión</h2>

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
                    Contraseña
                </label>

                <div class="entrada">

                    <span class="icono" aria-hidden="true"></span>

                    <input
                        type="password"
                        id="contrasena"
                        name="contrasena"
                        placeholder="Ingresa tu contraseña"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="ver-password"
                        id="verPassword"
                        aria-label="Mostrar contraseña"
                        aria-pressed="false"
                    >
                        ◉
                    </button>

                </div>

            </div>


            <p class="titulo-modulo">
                Selecciona tu módulo:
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
                Iniciar sesión &nbsp; →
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




    <script src="../assets/app/login.js"></script>
</body>
</html>
