<?php
/**
 * CQRS — Command Query Responsibility Segregation — Ejercicio completo
 *
 * Se implementa:
 *   1. CommandBus genérico con register/dispatch y excepción si falta handler.
 *   2. CreateProductCommand + CreateProductHandler (del ejemplo base).
 *   3. UpdateProductCommand + UpdateProductHandler (nuevo del ejercicio).
 *   4. GetProductsQuery + GetProductsHandler (query side).
 *   5. Demo completa probando ambos commands y la query.
 */

// ══════════════════════════════════════════════════════════════
//  ENTIDADES
// ══════════════════════════════════════════════════════════════

class Product
{
    public function __construct(
        public readonly string $id,
        public string          $name,
        public float           $price
    ) {}
}

// ══════════════════════════════════════════════════════════════
//  ALMACENAMIENTO SIMULADO (Write DB y Read DB en memoria)
//  En producción serían dos bases de datos físicas distintas.
// ══════════════════════════════════════════════════════════════

class InMemoryWriteDb
{
    /** @var array<string, Product> */
    private array $store = [];

    public function save(Product $p): void { $this->store[$p->id] = $p; }
    public function findById(string $id): ?Product { return $this->store[$id] ?? null; }
    /** @return Product[] */
    public function all(): array { return array_values($this->store); }
}

class InMemoryReadDb
{
    /** Vista desnormalizada (podría ser una tabla de solo lectura, Elasticsearch, etc.) */
    private array $view = [];

    public function upsert(array $row): void { $this->view[$row['id']] = $row; }
    public function delete(string $id): void { unset($this->view[$id]); }
    public function query(int $limit = 20): array
    {
        return array_slice(array_values($this->view), 0, $limit);
    }
}

// ──────────────────────────────────────────────────────────
//  Instancias compartidas (simula inyección de dependencias)
// ──────────────────────────────────────────────────────────
$writeDb = new InMemoryWriteDb();
$readDb  = new InMemoryReadDb();

// ══════════════════════════════════════════════════════════════
//  COMMAND BUS GENÉRICO
// ══════════════════════════════════════════════════════════════

class CommandBus
{
    /** @var array<class-string, callable> */
    private array $handlers = [];

    /**
     * Registra un handler para una clase de comando.
     *
     * @param string   $commandClass FQCN del comando, p.ej. CreateProductCommand::class
     * @param callable $handler      Función/objeto que procesa el comando
     */
    public function register(string $commandClass, callable $handler): void
    {
        $this->handlers[$commandClass] = $handler;
    }

    /**
     * Despacha un comando al handler correspondiente.
     *
     * @throws LogicException si no hay handler registrado para el comando.
     * @return mixed           lo que devuelva el handler
     */
    public function dispatch(object $command): mixed
    {
        $class = get_class($command);

        if (!isset($this->handlers[$class])) {
            throw new LogicException(
                "No hay handler registrado para el comando '{$class}'."
            );
        }

        return ($this->handlers[$class])($command);
    }
}

// ══════════════════════════════════════════════════════════════
//  COMMAND SIDE — Comandos y Handlers
// ══════════════════════════════════════════════════════════════

// ── CreateProductCommand ──────────────────────────────────────

class CreateProductCommand
{
    public function __construct(
        public readonly string $name,
        public readonly float  $price
    ) {}
}

class CreateProductHandler
{
    public function __construct(
        private InMemoryWriteDb $writeDb,
        private InMemoryReadDb  $readDb
    ) {}

    public function handle(CreateProductCommand $cmd): Product
    {
        if (trim($cmd->name) === '') {
            throw new InvalidArgumentException('El nombre no puede estar vacío.');
        }
        if ($cmd->price <= 0) {
            throw new InvalidArgumentException('El precio debe ser mayor a 0.');
        }

        $product = new Product(uniqid('prod_'), $cmd->name, $cmd->price);
        $this->writeDb->save($product);

        // Sincronización en la Read DB (en prod sería async via evento)
        $this->readDb->upsert([
            'id'    => $product->id,
            'name'  => $product->name,
            'price' => $product->price,
        ]);

        echo "  [CreateProductHandler] Creado: id={$product->id}, {$product->name}\n";
        return $product;
    }
}

// ── UpdateProductCommand ──────────────────────────────────────

class UpdateProductCommand
{
    public function __construct(
        public readonly string  $id,
        public readonly ?string $name  = null,
        public readonly ?float  $price = null
    ) {}
}

class UpdateProductHandler
{
    public function __construct(
        private InMemoryWriteDb $writeDb,
        private InMemoryReadDb  $readDb
    ) {}

    public function handle(UpdateProductCommand $cmd): Product
    {
        $product = $this->writeDb->findById($cmd->id);
        if (!$product) {
            throw new RuntimeException("Producto id={$cmd->id} no encontrado.");
        }

        if ($cmd->name !== null) {
            if (trim($cmd->name) === '') {
                throw new InvalidArgumentException('El nombre no puede estar vacío.');
            }
            $product->name = $cmd->name;
        }
        if ($cmd->price !== null) {
            if ($cmd->price <= 0) {
                throw new InvalidArgumentException('El precio debe ser mayor a 0.');
            }
            $product->price = $cmd->price;
        }

        $this->writeDb->save($product);

        // Actualizar vista de lectura
        $this->readDb->upsert([
            'id'    => $product->id,
            'name'  => $product->name,
            'price' => $product->price,
        ]);

        echo "  [UpdateProductHandler] Actualizado: id={$product->id}, {$product->name}, \${$product->price}\n";
        return $product;
    }
}

// ══════════════════════════════════════════════════════════════
//  QUERY SIDE
// ══════════════════════════════════════════════════════════════

class GetProductsQuery
{
    public function __construct(public readonly int $limit = 20) {}
}

class GetProductsHandler
{
    public function __construct(private InMemoryReadDb $readDb) {}

    public function handle(GetProductsQuery $query): array
    {
        return $this->readDb->query($query->limit);
    }
}

// ══════════════════════════════════════════════════════════════
//  DEMO — Configurar y usar el CommandBus
// ══════════════════════════════════════════════════════════════

$bus = new CommandBus();

// Handlers de escritura
$createHandler = new CreateProductHandler($writeDb, $readDb);
$updateHandler = new UpdateProductHandler($writeDb, $readDb);
$queryHandler  = new GetProductsHandler($readDb);

$bus->register(CreateProductCommand::class, fn($cmd) => $createHandler->handle($cmd));
$bus->register(UpdateProductCommand::class, fn($cmd) => $updateHandler->handle($cmd));

echo "=== Crear productos ===\n";
$p1 = $bus->dispatch(new CreateProductCommand('Teclado mecánico', 85.00));
$p2 = $bus->dispatch(new CreateProductCommand('Mouse inalámbrico', 35.50));
$p3 = $bus->dispatch(new CreateProductCommand('Monitor 24\"', 299.00));

echo "\n=== Actualizar precio del teclado ===\n";
$bus->dispatch(new UpdateProductCommand($p1->id, price: 79.99));

echo "\n=== Actualizar nombre y precio del mouse ===\n";
$bus->dispatch(new UpdateProductCommand($p2->id, name: 'Mouse gaming RGB', price: 49.99));

echo "\n=== Query: listar productos (Read DB) ===\n";
$products = $queryHandler->handle(new GetProductsQuery(10));
foreach ($products as $p) {
    echo "  [{$p['id']}] {$p['name']} — \${$p['price']}\n";
}

echo "\n=== Error: comando sin handler ===\n";
class DeleteProductCommand { public function __construct(public string $id) {} }
try {
    $bus->dispatch(new DeleteProductCommand($p3->id));
} catch (LogicException $e) {
    echo "  Error esperado: {$e->getMessage()}\n";
}

echo "\n=== Validaciones ===\n";
try {
    $bus->dispatch(new CreateProductCommand('', 10.0));
} catch (InvalidArgumentException $e) {
    echo "  Error nombre vacío: {$e->getMessage()}\n";
}
try {
    $bus->dispatch(new CreateProductCommand('Producto', -5.0));
} catch (InvalidArgumentException $e) {
    echo "  Error precio negativo: {$e->getMessage()}\n";
}
try {
    $bus->dispatch(new UpdateProductCommand('id_inexistente', name: 'X'));
} catch (RuntimeException $e) {
    echo "  Error producto no encontrado: {$e->getMessage()}\n";
}

echo "\nFin del ejercicio 7 — CQRS.\n";
