<?php

declare(strict_types=1);

namespace DLCore\Config;

use Override;

/**
 * DBConection
 *
 * Proporciona un punto de acceso único a la administración de conexiones
 * de bases de datos mediante el patrón Singleton.
 *
 * Incorpora las funcionalidades de DatabaseManager, inicializando
 * automáticamente la conexión PDO durante la creación de la instancia.
 *
 * Mantiene una instancia compartida durante el ciclo de vida de la petición,
 * permitiendo reutilizar la misma conexión desde los distintos componentes
 * de la aplicación.
 *
 * La instancia se obtiene mediante el método estático from().
 *
 * @package DLCore\Config
 *
 * @version v0.0.1
 *
 * @license AGPL-3.0-or-later
 *
 * @author David E Luna M <info@dlunire.dev>
 *
 * @copyright Copyright (c) 2026 David E Luna M
 */
final class DBConection extends DatabaseManager {

    /**
     * Instancia única de la clase.
     *
     * Se utiliza para conservar y reutilizar la conexión PDO durante
     * el ciclo de vida de la petición.
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Constructor privado.
     *
     * Restringe la creación directa de instancias e inicializa
     * la conexión PDO mediante DatabaseManager.
     *
     * @param string $timezone Zona horaria utilizada para configurar
     *                         la conexión. Por defecto, '+00:00'.
     *
     * @return void
     */
    private function __construct(string $timezone) {
        $this->load_pdo(
            timezone: $timezone
        );
    }

    /**
     * Obtiene la instancia compartida de la clase.
     *
     * Si todavía no existe una instancia, crea una nueva, inicializa
     * la conexión PDO y la almacena para su reutilización durante
     * el ciclo de vida de la petición.
     *
     * En caso contrario, devuelve la instancia previamente creada.
     *
     * @param string $timezone Zona horaria utilizada durante la inicialización
     *                         de la conexión. Por defecto, '+00:00'.
     *
     * @return static Instancia compartida de la clase.
     */
    public static function from(string $timezone = '+00:00'): static {
        if (!(self::$instance instanceof static)) {
            self::$instance = new static(
                timezone: $timezone
            );
        }

        return self::$instance;
    }
}
