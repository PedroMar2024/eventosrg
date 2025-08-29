 <?php

    use Illuminate\Foundation\Application;
    use Illuminate\Foundation\Configuration\Exceptions;
    use Illuminate\Foundation\Configuration\Middleware;
    
    return Application::configure(basePath: dirname(__DIR__))
        ->withRouting(
            web: __DIR__.'/../routes/web.php',
            commands: __DIR__.'/../routes/console.php',
            health: '/up',
        )
        ->withMiddleware(function (Middleware $middleware) {
            // middlewares globales si los necesitás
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
        ])
        ->create();
    