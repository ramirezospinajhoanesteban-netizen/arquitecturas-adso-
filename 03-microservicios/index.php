<?php
/**
 * ARQUITECTURA DE MICROSERVICIOS — Ejercicio completo
 *
 * Se implementa un ApiGateway simulado que:
 *   1. Enruta peticiones según el campo 'service'.
 *   2. Simula un timeout configurable (3 s por defecto).
 *   3. Registra cada petición en un log (método, servicio, tiempo).
 *   4. Retorna un error estándar si el servicio no responde.
 *
 * En un entorno real usaríamos curl/Guzzle con CURLOPT_TIMEOUT.
 * Aquí se simula con un HttpClient falso para poder correr sin
 * servidores reales levantados.
 */

// ══════════════════════════════════════════════════════════════
//  Contratos / Tipos auxiliares
// ══════════════════════════════════════════════════════════════

class GatewayRequest
{
    public function __construct(
        public readonly string $service,  // 'users' | 'orders' | 'payments'
        public readonly string $method,   // 'GET' | 'POST' | ...
        public readonly string $path,     // e.g. '/api/users/1'
        public readonly array  $body = []
    ) {}
}

class GatewayResponse
{
    public function __construct(
        public readonly int   $status,
        public readonly array $data,
        public readonly float $elapsed   // segundos
    ) {}
}

// ══════════════════════════════════════════════════════════════
//  Simulador de cliente HTTP
//  (reemplazar por Guzzle u otro cliente real en producción)
// ══════════════════════════════════════════════════════════════

class FakeHttpClient
{
    /**
     * Simula una llamada HTTP.
     * Si $simulateTimeout=true el servicio de pagos "no responde".
     */
    public static function request(
        string $method,
        string $url,
        array  $body            = [],
        int    $timeoutSeconds  = 3,
        bool   $simulateTimeout = false
    ): array {
        if ($simulateTimeout) {
            // Simula que el servicio tardó más de $timeoutSeconds
            sleep($timeoutSeconds + 1);
        }

        // Respuestas simuladas por URL
        return match (true) {
            str_contains($url, 'user-service')    => ['id' => 1, 'name' => 'Jhoan', 'active' => true],
            str_contains($url, 'order-service')   => ['id' => 'order_001', 'total' => 120.00, 'status' => 'pending'],
            str_contains($url, 'payment-service') => ['id' => 'pay_abc', 'status' => 'approved'],
            default                               => ['error' => 'unknown service'],
        };
    }
}

// ══════════════════════════════════════════════════════════════
//  API GATEWAY
// ══════════════════════════════════════════════════════════════

class ApiGateway
{
    /** Mapa de servicios → URL base */
    private array $routes = [
        'users'    => 'http://user-service/api',
        'orders'   => 'http://order-service/api',
        'payments' => 'http://payment-service/api',
    ];

    private int $timeoutSeconds;

    /** @var array<array{timestamp:string, method:string, service:string, elapsed:float, status:int}> */
    private array $log = [];

    public function __construct(int $timeoutSeconds = 3)
    {
        $this->timeoutSeconds = $timeoutSeconds;
    }

    // ──────────────────────────────────────────────────────────
    //  Punto de entrada
    // ──────────────────────────────────────────────────────────

    public function handle(GatewayRequest $request, bool $simulateTimeout = false): GatewayResponse
    {
        $baseUrl = $this->route($request->service);
        $fullUrl = $baseUrl . $request->path;

        $start = microtime(true);

        try {
            $data    = FakeHttpClient::request(
                $request->method,
                $fullUrl,
                $request->body,
                $this->timeoutSeconds,
                $simulateTimeout
            );
            $elapsed = microtime(true) - $start;

            // Detecta timeout post-facto (en un cliente real lo lanzaría el cliente)
            if ($elapsed > $this->timeoutSeconds) {
                throw new RuntimeException("Timeout: el servicio '{$request->service}' no respondió en {$this->timeoutSeconds}s.");
            }

            $response = new GatewayResponse(200, $data, $elapsed);

        } catch (RuntimeException $e) {
            $elapsed  = microtime(true) - $start;
            $response = new GatewayResponse(504, ['error' => $e->getMessage()], $elapsed);
        }

        $this->logRequest($request, $response);
        return $response;
    }

    // ──────────────────────────────────────────────────────────
    //  Enrutamiento
    // ──────────────────────────────────────────────────────────

    private function route(string $service): string
    {
        if (!isset($this->routes[$service])) {
            throw new InvalidArgumentException("Servicio desconocido: '{$service}'.");
        }
        return $this->routes[$service];
    }

    // ──────────────────────────────────────────────────────────
    //  Log
    // ──────────────────────────────────────────────────────────

    private function logRequest(GatewayRequest $req, GatewayResponse $res): void
    {
        $entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method'    => $req->method,
            'service'   => $req->service,
            'path'      => $req->path,
            'status'    => $res->status,
            'elapsed'   => round($res->elapsed * 1000, 2) . ' ms',
        ];
        $this->log[] = $entry;

        // Salida en consola (en prod iría a un archivo/Elasticsearch/etc.)
        echo sprintf(
            "  [LOG] %s | %-7s | %-8s | %s | %s\n",
            $entry['timestamp'],
            $entry['method'],
            $entry['service'],
            $entry['status'],
            $entry['elapsed']
        );
    }

    public function getLog(): array { return $this->log; }
}

// ══════════════════════════════════════════════════════════════
//  DEMO
// ══════════════════════════════════════════════════════════════

$gateway = new ApiGateway(timeoutSeconds: 3);

echo "=== Peticiones normales ===\n";

$res = $gateway->handle(new GatewayRequest('users', 'GET', '/users/1'));
echo "  Respuesta usuarios: " . json_encode($res->data) . "\n\n";

$res = $gateway->handle(new GatewayRequest('orders', 'GET', '/orders/order_001'));
echo "  Respuesta pedidos: " . json_encode($res->data) . "\n\n";

$res = $gateway->handle(new GatewayRequest('payments', 'POST', '/payments', ['amount' => 120]));
echo "  Respuesta pagos: " . json_encode($res->data) . "\n\n";

echo "=== Servicio inexistente ===\n";
try {
    $gateway->handle(new GatewayRequest('inventory', 'GET', '/items'));
} catch (InvalidArgumentException $e) {
    echo "  Error: {$e->getMessage()}\n\n";
}

echo "=== Simulando timeout en pagos ===\n";
// Usamos un gateway con timeout 1 s para acelerar la demo
$gatewayFast = new ApiGateway(timeoutSeconds: 1);
$res = $gatewayFast->handle(new GatewayRequest('payments', 'POST', '/payments'), simulateTimeout: true);
echo "  HTTP status: {$res->status}\n";
echo "  Error devuelto: {$res->data['error']}\n";

echo "\n=== Entradas de log totales: " . count($gateway->getLog()) . " (gateway normal) ===\n";
echo "Fin del ejercicio 3 — Arquitectura de Microservicios.\n";
