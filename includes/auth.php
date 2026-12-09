<?php

function verificarSesion()
{
    if (
        !isset($_SESSION["idCuenta"]) ||
        !isset($_SESSION["rol"]) ||
        !isset($_SESSION["tipoAcceso"])
    ) {
        header("Location: ../CSRF/index.php");
        exit;
    }
}

function esAdministrador()
{
    return
        isset($_SESSION["rol"], $_SESSION["tipoAcceso"]) &&
        $_SESSION["rol"] === "Administrador" &&
        $_SESSION["tipoAcceso"] === "Administrador";
}

function esIngenieroGestion()
{
    return
        isset($_SESSION["rol"], $_SESSION["tipoAcceso"]) &&
        $_SESSION["rol"] === "Ingeniero" &&
        $_SESSION["tipoAcceso"] === "Gestion";
}

function esIngenieroKPI()
{
    return
        isset($_SESSION["rol"], $_SESSION["tipoAcceso"]) &&
        $_SESSION["rol"] === "Ingeniero" &&
        $_SESSION["tipoAcceso"] === "KPI";
}

function esIngeniero()
{
    return
        isset($_SESSION["rol"]) &&
        $_SESSION["rol"] === "Ingeniero";
}

function requerirAdministrador()
{
    verificarSesion();

    if (!esAdministrador()) {
        header("Location: ../CSRF/index.php");
        exit;
    }
}

function requerirGestion()
{
    verificarSesion();

    if (!esIngenieroGestion()) {
        header("Location: ../CSRF/index.php");
        exit;
    }
}

function requerirKPI()
{
    verificarSesion();

    if (!esIngenieroKPI()) {
        header("Location: ../CSRF/index.php");
        exit;
    }
}

function requerirIngeniero()
{
    verificarSesion();

    if (!esIngeniero()) {
        header("Location: ../CSRF/index.php");
        exit;
    }
}

function requerirAccesoOperativo()
{
    verificarSesion();

    $accesoValido =
        esAdministrador() ||
        esIngenieroGestion() ||
        esIngenieroKPI();

    if (!$accesoValido) {
        header("Location: ../CSRF/index.php");
        exit;
    }
}

function requerirAdministradorOKPI()
{
    verificarSesion();

    if (!esAdministrador() && !esIngenieroKPI()) {
        header("Location: ../CSRF/index.php");
        exit;
    }
}
