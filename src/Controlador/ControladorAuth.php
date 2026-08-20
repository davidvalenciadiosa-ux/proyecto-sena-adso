<?php

declare(strict_types=1);

namespace Trazo\Controlador;

use Trazo\Nucleo\Csrf;
use Trazo\Nucleo\Enrutador;
use Trazo\Nucleo\Sesion;
use Trazo\Nucleo\Vista;
use Trazo\Repositorio\RepositorioUsuarios;

/**
 * Registro, entrada y salida.
 */
final class ControladorAuth
{
    private const LARGO_MINIMO_PASSWORD = 8;

    public function __construct(
        private readonly RepositorioUsuarios $usuarios = new RepositorioUsuarios(),
    ) {
    }

    public function entrar(): void
    {
        if (Sesion::hayUsuario()) {
            Enrutador::redirigir('panel');
        }

        if (!Enrutador::esPost()) {
            Vista::render('auth/entrar', ['formulario' => Sesion::tomarFormulario()], 'Entrar · TRAZO');

            return;
        }

        Csrf::exigir();

        $email    = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $usuario = $this->usuarios->verificar($email, $password);

        if ($usuario === null) {
            // Un solo mensaje para los dos casos: decir «ese correo no
            // existe» le confirmaría a un atacante qué correos están
            // registrados.
            Sesion::mensaje('Correo o contraseña incorrectos.', 'error');
            Sesion::recordarFormulario(['email' => $email]);
            Enrutador::redirigir('entrar');
        }

        $marca = $this->usuarios->marcaDe((int) $usuario['id']);

        if ($marca === null) {
            Sesion::mensaje('Tu cuenta no tiene una marca asociada. Contacta al administrador.', 'error');
            Enrutador::redirigir('entrar');
        }

        Sesion::autenticar((int) $usuario['id'], (int) $marca['id'], (string) $usuario['nombre']);
        Sesion::mensaje('Hola, ' . $usuario['nombre'] . '.');
        Enrutador::redirigir('panel');
    }

    public function registro(): void
    {
        if (Sesion::hayUsuario()) {
            Enrutador::redirigir('panel');
        }

        if (!Enrutador::esPost()) {
            Vista::render('auth/registro', ['formulario' => Sesion::tomarFormulario()], 'Crear cuenta · TRAZO');

            return;
        }

        Csrf::exigir();

        $nombre      = trim((string) ($_POST['nombre'] ?? ''));
        $marca       = trim((string) ($_POST['marca'] ?? ''));
        $email       = trim((string) ($_POST['email'] ?? ''));
        $password    = (string) ($_POST['password'] ?? '');
        $repeticion  = (string) ($_POST['password2'] ?? '');

        $errores = [];

        if ($nombre === '') {
            $errores[] = 'Escribe tu nombre.';
        }

        if ($marca === '') {
            $errores[] = 'Escribe el nombre de tu marca.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El correo no tiene un formato válido.';
        } elseif ($this->usuarios->existeEmail($email)) {
            $errores[] = 'Ya hay una cuenta con ese correo.';
        }

        if (mb_strlen($password) < self::LARGO_MINIMO_PASSWORD) {
            $errores[] = 'La contraseña debe tener al menos ' . self::LARGO_MINIMO_PASSWORD . ' caracteres.';
        }

        if ($password !== $repeticion) {
            $errores[] = 'Las dos contraseñas no coinciden.';
        }

        if ($errores !== []) {
            foreach ($errores as $error) {
                Sesion::mensaje($error, 'error');
            }

            Sesion::recordarFormulario(['nombre' => $nombre, 'marca' => $marca, 'email' => $email]);
            Enrutador::redirigir('registro');
        }

        [$usuarioId, $marcaId] = $this->usuarios->registrar($nombre, $email, $password, $marca);

        Sesion::autenticar($usuarioId, $marcaId, $nombre);
        Sesion::mensaje('Cuenta creada. Empieza por crear tu primera referencia.');
        Enrutador::redirigir('panel');
    }

    public function salir(): void
    {
        Csrf::exigir();
        Sesion::cerrar();
        Enrutador::redirigir('entrar');
    }

    /**
     * Puerta de entrada del sitio.
     *
     * Quien ya tiene cuenta va a sus referencias. Quien no, va al
     * disenador publico: puede armar una camiseta y ver cuanto
     * costaria sin registrarse ni entender una sola palabra tecnica.
     * Pedirle que se registre antes de ensenarle nada es la forma mas
     * rapida de que cierre la pestana.
     */
    public function inicio(): void
    {
        Enrutador::redirigir(Sesion::hayUsuario() ? 'panel' : 'disenar');
    }
}
