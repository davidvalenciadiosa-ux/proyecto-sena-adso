<?php
/**
 * TRAZO — Plantilla de configuración.
 *
 * Copiar este archivo como config.php y ajustar las credenciales.
 * config.php NO se versiona (está en .gitignore) porque contiene
 * credenciales de la base de datos.
 */

return [
    // ---------------------------------------------------------------
    // Base de datos
    // XAMPP distribuye MariaDB, no MySQL 8. El driver es el mismo.
    // Por defecto XAMPP trae el usuario root sin contraseña.
    // ---------------------------------------------------------------
    'bd' => [
        'host'     => '127.0.0.1',
        'puerto'   => 3306,
        'nombre'   => 'trazo',
        'usuario'  => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],

    // ---------------------------------------------------------------
    // Aplicación
    // ---------------------------------------------------------------
    'app' => [
        // Si es true se muestran los errores en pantalla. En producción: false.
        'depurar'  => true,

        // Raíz pública. Se usa para armar el enlace público de la ficha.
        'url_base' => 'http://localhost/trazo/publico',

        'zona_horaria' => 'America/Bogota',
    ],
];
