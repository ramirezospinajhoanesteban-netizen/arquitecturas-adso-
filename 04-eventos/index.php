<?php
/**
 * ARQUITECTURA ORIENTADA A EVENTOS (EDA) — Ejercicio completo
 *
 * Extensiones sobre el EventBus base:
 *   1. Evento 'user.registered' con tres listeners.
 *   2. Método unsubscribe($event, $handler) para eliminar listeners.
 *   3. Método subscribeOnce($event, $handler) para listeners de una sola vez.
 */

// ══════════════════════════════════════════════════════════════
//  EVENT BUS EXTENDIDO
// ══════════════════════════════════════════════════════════════

class EventBus
{
    /** @var array<string, array<int, callable>> */
    private array $listeners = [];

    /** @var array<string, array<int, callable>> Listeners de un solo uso */
    private array $onceListeners = [];

    // ──────────────────────────────────────────────────────────
    //  Suscripción permanente
    // ──────────────────────────────────────────────────────────

    public function subscribe(string $event, callable $handler): void
    {
        $this->listeners[$event][] = $handler;
    }

    // ──────────────────────────────────────────────────────────
    //  Desuscripción
    //  Compara por identidad de objeto (closure o array callable).
    // ──────────────────────────────────────────────────────────

    public function unsubscribe(string $event, callable $handler): bool
    {
        if (!isset($this->listeners[$event])) {
            return false;
        }

        foreach ($this->listeners[$event] as $key => $registered) {
            if ($registered === $handler) {
                unset($this->listeners[$event][$key]);
                $this->listeners[$event] = array_values($this->listeners[$event]);
                return true;
            }
        }
        return false;
    }

    // ──────────────────────────────────────────────────────────
    //  Suscripción de un solo uso
    //  El handler se ejecuta solo la primera vez que ocurre el evento.
    // ──────────────────────────────────────────────────────────

    public function subscribeOnce(string $event, callable $handler): void
    {
        $this->onceListeners[$event][] = $handler;
    }

    // ──────────────────────────────────────────────────────────
    //  Publicación
    // ──────────────────────────────────────────────────────────

    public function publish(string $event, array $payload): void
    {
        // Ejecutar listeners permanentes
        foreach ($this->listeners[$event] ?? [] as $handler) {
            $handler($payload);
        }

        // Ejecutar listeners de un solo uso y vaciarlos
        $onceHandlers = $this->onceListeners[$event] ?? [];
        unset($this->onceListeners[$event]);        // se eliminan antes de llamar (safe re-entrancy)
        foreach ($onceHandlers as $handler) {
            $handler($payload);
        }
    }

    /** Número de listeners activos para un evento (útil para tests). */
    public function listenerCount(string $event): int
    {
        return count($this->listeners[$event] ?? []) +
               count($this->onceListeners[$event] ?? []);
    }
}

// ══════════════════════════════════════════════════════════════
//  LISTENERS — 'order.created' (del ejemplo base)
// ══════════════════════════════════════════════════════════════

$bus = new EventBus();

$bus->subscribe('order.created', function (array $order) {
    echo "  💳 Pagos: procesando orden {$order['id']} — total \${$order['total']}\n";
});

$bus->subscribe('order.created', function (array $order) {
    echo "  📧 Email: enviando confirmación a {$order['user_email']}\n";
});

// ══════════════════════════════════════════════════════════════
//  LISTENERS — 'user.registered' (nuevos del ejercicio)
// ══════════════════════════════════════════════════════════════

// 1. Enviar email de bienvenida
$welcomeEmail = function (array $user): void {
    echo "  📨 Email bienvenida → {$user['email']} | Hola, {$user['name']}!\n";
};

// 2. Crear perfil en la DB
$createProfile = function (array $user): void {
    echo "  🗄️  DB: creando perfil para user_id={$user['id']} ({$user['name']})\n";
};

// 3. Registrar en analytics
$analyticsTrack = function (array $user): void {
    echo "  📊 Analytics: nuevo usuario registrado id={$user['id']}\n";
};

$bus->subscribe('user.registered', $welcomeEmail);
$bus->subscribe('user.registered', $createProfile);
$bus->subscribe('user.registered', $analyticsTrack);

// ══════════════════════════════════════════════════════════════
//  DEMO
// ══════════════════════════════════════════════════════════════

echo "=== Publicar 'order.created' ===\n";
$bus->publish('order.created', [
    'id'         => 'order_abc',
    'user_email' => 'jhoan@example.com',
    'total'      => 99.90,
]);

echo "\n=== Publicar 'user.registered' (3 listeners) ===\n";
$bus->publish('user.registered', [
    'id'    => 42,
    'email' => 'nuevo@example.com',
    'name'  => 'Carlos Pérez',
]);

// ──────────────────────────────────────────────────────────
//  unsubscribe — quitar el listener de analytics
// ──────────────────────────────────────────────────────────

echo "\n=== Desuscribir analytics de 'user.registered' ===\n";
$removed = $bus->unsubscribe('user.registered', $analyticsTrack);
echo "  Listener eliminado: " . ($removed ? 'sí' : 'no') . "\n";
echo "  Listeners restantes en 'user.registered': " . $bus->listenerCount('user.registered') . "\n";

echo "\n=== Publicar 'user.registered' de nuevo (sin analytics) ===\n";
$bus->publish('user.registered', [
    'id'    => 43,
    'email' => 'otro@example.com',
    'name'  => 'María García',
]);

// ──────────────────────────────────────────────────────────
//  subscribeOnce — notificación especial de primer acceso
// ──────────────────────────────────────────────────────────

echo "\n=== subscribeOnce en 'order.created' ===\n";
$bus->subscribeOnce('order.created', function (array $order) {
    echo "  🎉 ¡Primera orden del sistema! id={$order['id']} (solo se ejecuta una vez)\n";
});

echo "  Publicando primera vez (once listener debe ejecutarse):\n";
$bus->publish('order.created', [
    'id'         => 'order_001',
    'user_email' => 'jhoan@example.com',
    'total'      => 150.00,
]);

echo "  Publicando segunda vez (once listener NO debe ejecutarse):\n";
$bus->publish('order.created', [
    'id'         => 'order_002',
    'user_email' => 'jhoan@example.com',
    'total'      => 75.00,
]);

echo "\nFin del ejercicio 4 — Arquitectura Orientada a Eventos.\n";
