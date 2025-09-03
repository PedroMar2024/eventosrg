 <?php

    use Illuminate\Foundation\Application;
    use Illuminate\Foundation\Configuration\Exceptions;
    use Illuminate\Foundation\Configuration\Middleware;
    use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
    
    return Application::configure(basePath: dirname(__DIR__))
        ->withRouting(
            web: __DIR__.'/../routes/web.php',
            commands: __DIR__.'/../routes/console.php',
            health: '/up',
        )
        ->withMiddleware(function (Middleware $middleware) {
            // Agrega el middleware CSRF y su exclusión manualmente
            $middleware->append([
                new class extends VerifyCsrfToken {
                    protected $except = [
                        'payments/mercadopago/webhook', // ← aquí excluyes tu webhook
                    ];
                }
            ]);
        })
        ->withExceptions(function (Exceptions $exceptions) {
            // manejo de excepciones si lo necesitás
        })
        // 👇 AÑADÍ ESTE BLOQUE PARA REGISTRAR TUS PROVIDERS
        ->withProviders([
            App\Providers\AppServiceProvider::class,
            //App\Providers\AuthServiceProvider::class,
            App\Providers\EventServiceProvider::class,     // ← importante para OrderPaid → Listener
            App\Providers\PaymentsServiceProvider::class,  // ← tu binding PaymentGatewayInterface
            App\Providers\MercadoPagoServiceProvider::class, // <-- ESTA LÍNEA FALTA
            Illuminate\Filesystem\FilesystemServiceProvider::class, // <-- AGREGÁ ESTA LÍNEA
            App\Providers\TelescopeServiceProvider::class,
            App\Providers\AuthServiceProvider::class,          // tu provider custom si existe
            Illuminate\Auth\AuthServiceProvider::class,         // provider base
            Illuminate\Cache\CacheServiceProvider::class,
            Illuminate\Database\DatabaseServiceProvider::class,    // <-- AGREGÁ ESTE
    Illuminate\Filesystem\FilesystemServiceProvider::class, // por si falta files
    Illuminate\Queue\QueueServiceProvider::class,          // <-- EL QUE FALTA
    Illuminate\Broadcasting\BroadcastServiceProvider::class,
    Illuminate\Bus\BusServiceProvider::class,
    Illuminate\Cache\CacheServiceProvider::class,
    Illuminate\Foundation\Providers\ConsoleSupportServiceProvider::class,
    Illuminate\Cookie\CookieServiceProvider::class,
    Illuminate\Database\DatabaseServiceProvider::class,
    Illuminate\Encryption\EncryptionServiceProvider::class,
    Illuminate\Filesystem\FilesystemServiceProvider::class,
    Illuminate\Foundation\Providers\FoundationServiceProvider::class,
    Illuminate\Hashing\HashServiceProvider::class,
    Illuminate\Mail\MailServiceProvider::class,
    Illuminate\Notifications\NotificationServiceProvider::class,
    Illuminate\Pagination\PaginationServiceProvider::class,
    Illuminate\Pipeline\PipelineServiceProvider::class,
    Illuminate\Queue\QueueServiceProvider::class,
    Illuminate\Redis\RedisServiceProvider::class,
    Illuminate\Auth\Passwords\PasswordResetServiceProvider::class,
    Illuminate\Session\SessionServiceProvider::class,
    Illuminate\Translation\TranslationServiceProvider::class,
    Illuminate\Validation\ValidationServiceProvider::class,
    Illuminate\View\ViewServiceProvider::class,
        ])
        ->create();
    