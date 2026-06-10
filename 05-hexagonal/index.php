<?php
/**
 * ARQUITECTURA HEXAGONAL (Ports & Adapters) — Ejercicio completo
 *
 * Puerto:  NotificationPort (interfaz del dominio)
 * Adaptadores:
 *   - EmailNotification  → simula envío por email
 *   - SmsNotification    → simula envío por SMS
 *   - NullNotification   → no hace nada (ideal en tests unitarios)
 *
 * Use Case: SendWelcomeUseCase
 *   Solo conoce el puerto; NO sabe qué adaptador se usará.
 *   Esto permite intercambiar canales de notificación sin cambiar el dominio.
 */

// ══════════════════════════════════════════════════════════════
//  DOMINIO — Entidad
// ══════════════════════════════════════════════════════════════

class User
{
    public function __construct(
        public readonly int    $id,
        public readonly string $email,
        public readonly string $name,
        public readonly string $phone = ''
    ) {}
}

// ══════════════════════════════════════════════════════════════
//  PUERTO (interfaz del dominio)
//  El dominio define QUÉ necesita; los adaptadores deciden CÓMO.
// ══════════════════════════════════════════════════════════════

interface NotificationPort
{
    /**
     * Envía un mensaje al destinatario indicado.
     *
     * @param string $to      Dirección destino (email, teléfono, etc.)
     * @param string $message Contenido del mensaje
     */
    public function send(string $to, string $message): void;
}

// ══════════════════════════════════════════════════════════════
//  ADAPTADOR 1 — Email
// ══════════════════════════════════════════════════════════════

class EmailNotification implements NotificationPort
{
    public function send(string $to, string $message): void
    {
        // En producción: mail() o un cliente SMTP/SendGrid
        echo "  📧 [EMAIL] Para: {$to}\n";
        echo "     Mensaje: {$message}\n";
    }
}

// ══════════════════════════════════════════════════════════════
//  ADAPTADOR 2 — SMS
// ══════════════════════════════════════════════════════════════

class SmsNotification implements NotificationPort
{
    public function send(string $to, string $message): void
    {
        // En producción: Twilio u otro proveedor SMS
        echo "  📱 [SMS] Para: {$to}\n";
        echo "     Mensaje: " . substr($message, 0, 160) . "\n"; // SMS max 160 chars
    }
}

// ══════════════════════════════════════════════════════════════
//  ADAPTADOR 3 — Null (para tests y entornos donde no se envía)
// ══════════════════════════════════════════════════════════════

class NullNotification implements NotificationPort
{
    /** @var array<array{to:string,message:string}> Registro de mensajes "enviados" */
    private array $sent = [];

    public function send(string $to, string $message): void
    {
        // No hace nada visible, pero guarda el registro para aserciones en tests
        $this->sent[] = ['to' => $to, 'message' => $message];
    }

    public function getSent(): array { return $this->sent; }
    public function wasSentTo(string $to): bool
    {
        foreach ($this->sent as $entry) {
            if ($entry['to'] === $to) return true;
        }
        return false;
    }
}

// ══════════════════════════════════════════════════════════════
//  USE CASE DEL DOMINIO
//  Solo depende de NotificationPort, nunca de un adaptador concreto.
// ══════════════════════════════════════════════════════════════

class SendWelcomeUseCase
{
    public function __construct(private NotificationPort $notifier) {}

    public function execute(User $user): void
    {
        if (trim($user->email) === '' && trim($user->phone) === '') {
            throw new InvalidArgumentException(
                "El usuario id={$user->id} no tiene email ni teléfono para notificar."
            );
        }

        $message = "¡Bienvenido/a, {$user->name}! Tu cuenta ha sido creada exitosamente.";

        // Destino: email si existe, teléfono si no
        $destination = $user->email !== '' ? $user->email : $user->phone;
        $this->notifier->send($destination, $message);
    }
}

// ══════════════════════════════════════════════════════════════
//  DEMO — mismo use case, tres adaptadores
// ══════════════════════════════════════════════════════════════

$user = new User(1, 'jhoan@sena.edu.co', 'Jhoan', '+573001234567');

echo "=== Adaptador: EmailNotification ===\n";
(new SendWelcomeUseCase(new EmailNotification()))->execute($user);

echo "\n=== Adaptador: SmsNotification ===\n";
// Usamos teléfono como destino para este adaptador
$userPhone = new User(1, '', 'Jhoan', '+573001234567');
(new SendWelcomeUseCase(new SmsNotification()))->execute($userPhone);

echo "\n=== Adaptador: NullNotification (sin output visible) ===\n";
$null = new NullNotification();
(new SendWelcomeUseCase($null))->execute($user);
echo "  Mensajes capturados por NullNotification: " . count($null->getSent()) . "\n";
echo "  ¿Se notificó a {$user->email}? " . ($null->wasSentTo($user->email) ? 'Sí' : 'No') . "\n";

echo "\n=== Validación: usuario sin contacto ===\n";
try {
    (new SendWelcomeUseCase(new EmailNotification()))
        ->execute(new User(99, '', 'Sin Datos'));
} catch (InvalidArgumentException $e) {
    echo "  Error esperado: {$e->getMessage()}\n";
}

echo "\nFin del ejercicio 5 — Arquitectura Hexagonal.\n";
