<!doctype html>
<html>
<head>
    <title>Pago MercadoPago</title>
    <script src="https://sdk.mercadopago.com/js/v2"></script>
</head>
<body>
    <h1>Checkout MercadoPago</h1>

    <p>Serás redirigido al gateway de MercadoPago...</p>

    <script>
        // Redirige automáticamente al checkout de MercadoPago
        window.location.href = "{{ $init_point }}";
    </script>
</body>
</html>