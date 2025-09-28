 <?php

    use Illuminate\Foundation\Application;
    use Illuminate\Foundation\Configuration\Exceptions;
    use Illuminate\Foundation\Configuration\Middleware;
    use App\Http\Middleware\VerifyCsrfToken; // ← CORRECTO, tu clase personalizada
    use Illuminate\Session\Middleware\StartSession; // ← Importá el middleware de sesión
    
    return Application::configure(basePath: dirname(__DIR__))
        ->withRouting(
            web: __DIR__.'/../routes/web.php',
            api: __DIR__.'/../routes/api.php',
            commands: __DIR__.'/../routes/console.php',
            health: '/up',
        )
        ->withMiddleware(function (Middleware $middleware) {
            // Habilita sesión para las rutas web
            $middleware->web([
                StartSession::class,
                VerifyCsrfToken::class, // si querés tu excepción de CSRF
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
    