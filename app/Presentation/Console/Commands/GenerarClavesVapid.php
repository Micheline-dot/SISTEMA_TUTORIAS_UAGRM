<?php

namespace App\Presentation\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * (+) CU19 Avisos push: genera el par de claves VAPID y lo escribe en el .env.
 * La clave privada nunca se muestra en pantalla.
 */
final class GenerarClavesVapid extends Command
{
    protected $signature = 'tutorias:vapid {--forzar : Reemplaza las claves existentes (los dispositivos tendrán que volver a activar los avisos)}';

    protected $description = 'Genera las claves VAPID de los avisos push y las guarda en el .env';

    public function handle(): int
    {
        $ruta = app()->environmentFilePath();
        if (! is_file($ruta) || ! is_writable($ruta)) {
            $this->error('No se encontró el archivo .env o no se puede escribir.');

            return self::FAILURE;
        }

        $env = (string) file_get_contents($ruta);
        $existe = preg_match('/^VAPID_PRIVATE_KEY=\S+/m', $env) === 1;
        if ($existe && ! $this->option('forzar')) {
            $this->warn('Ya hay claves VAPID en el .env. No se cambiaron (usa --forzar para reemplazarlas).');

            return self::SUCCESS;
        }

        try {
            $claves = VAPID::createVapidKeys();
        } catch (\Throwable $e) {
            $this->error('No se pudieron generar las claves: '.$e->getMessage());
            $this->line('En Windows, define OPENSSL_CONF con la ruta de openssl.cnf de tu PHP. En el servidor Linux no hace falta.');

            return self::FAILURE;
        }
        foreach (['VAPID_PUBLIC_KEY' => $claves['publicKey'], 'VAPID_PRIVATE_KEY' => $claves['privateKey']] as $nombre => $valor) {
            $linea = $nombre.'='.$valor;
            $env = preg_match("/^{$nombre}=.*$/m", $env) === 1
                ? (string) preg_replace("/^{$nombre}=.*$/m", $linea, $env)
                : rtrim($env, "\n")."\n".$linea."\n";
        }
        file_put_contents($ruta, $env);

        $this->info('Claves VAPID guardadas en el .env (la privada no se muestra).');
        $this->line('Clave pública: '.$claves['publicKey']);
        $this->line('Si usas caché de configuración, ejecuta: php artisan config:cache');

        return self::SUCCESS;
    }
}
