<?php
/**
 * ARQUITECTURA EN CAPAS (N-Tier) — Ejercicio completo
 *
 * Capas:
 *   Presentación  → ProductController
 *   Aplicación    → CreateProductUseCase
 *   Dominio       → Product (entidad)
 *   Infraestructura → ProductRepository (InMemory)
 *
 * PREGUNTA DEL EJERCICIO:
 * ¿Qué cambiaría si necesitas guardar en un archivo en vez de una DB?
 *
 * RESPUESTA: Solo hay que crear un nuevo adaptador de infraestructura,
 * por ejemplo FileProductRepository, que implemente el mismo contrato
 * que ProductRepository (los métodos findAll y save). La capa de
 * aplicación (CreateProductUseCase) y la de dominio (Product) no se
 * tocan en absoluto porque no dependen de la tecnología de persistencia.
 * Esto demuestra la principal ventaja de la arquitectura en capas:
 * el cambio tecnológico queda confinado a la capa de infraestructura.
 */

// ══════════════════════════════════════════════════════════════
//  CAPA DE DOMINIO — Entidad
// ══════════════════════════════════════════════════════════════

class Product
{
    public function __construct(
        public readonly int    $id,
        public readonly string $name,
        public readonly float  $price
    ) {}
}

// ══════════════════════════════════════════════════════════════
//  CAPA DE INFRAESTRUCTURA — Repositorio en memoria
//  (cambiar por FileProductRepository o MySQLProductRepository
//   sin tocar ninguna otra capa)
// ══════════════════════════════════════════════════════════════

class ProductRepository
{
    /** @var Product[] */
    private array $store = [];
    private int $nextId  = 1;

    public function findAll(): array
    {
        return array_values($this->store);
    }

    public function save(Product $product): Product
    {
        // Si el id es 0 asignamos uno autoincremental
        if ($product->id === 0) {
            $product = new Product($this->nextId++, $product->name, $product->price);
        }
        $this->store[$product->id] = $product;
        return $product;
    }
}

// ══════════════════════════════════════════════════════════════
//  CAPA DE APLICACIÓN — Use Case
// ══════════════════════════════════════════════════════════════

class CreateProductUseCase
{
    public function __construct(private ProductRepository $repo) {}

    /**
     * @throws InvalidArgumentException si el precio es ≤ 0
     */
    public function execute(string $name, float $price): Product
    {
        if ($price <= 0) {
            throw new InvalidArgumentException(
                "El precio debe ser mayor a 0 (recibido: {$price})."
            );
        }
        if (trim($name) === '') {
            throw new InvalidArgumentException('El nombre del producto no puede estar vacío.');
        }

        // id 0 → el repositorio asignará el id definitivo
        $product = new Product(0, $name, $price);
        return $this->repo->save($product);
    }
}

// ══════════════════════════════════════════════════════════════
//  CAPA DE PRESENTACIÓN — Controlador
// ══════════════════════════════════════════════════════════════

class ProductController
{
    private ProductRepository   $repo;
    private CreateProductUseCase $createUseCase;

    public function __construct()
    {
        $this->repo          = new ProductRepository();
        $this->createUseCase = new CreateProductUseCase($this->repo);
    }

    /**
     * Recibe un array con 'name' y 'price' y delega al use case.
     * El controlador NO valida; eso es responsabilidad del use case.
     */
    public function store(array $data): array
    {
        $product = $this->createUseCase->execute(
            $data['name']  ?? '',
            (float)($data['price'] ?? 0)
        );

        return [
            'status'  => 'created',
            'product' => [
                'id'    => $product->id,
                'name'  => $product->name,
                'price' => $product->price,
            ],
        ];
    }

    /** Lista todos los productos. */
    public function index(): array
    {
        return array_map(
            fn($p) => ['id' => $p->id, 'name' => $p->name, 'price' => $p->price],
            $this->repo->findAll()
        );
    }
}

// ══════════════════════════════════════════════════════════════
//  DEMO
// ══════════════════════════════════════════════════════════════

$ctrl = new ProductController();

echo "=== Creando productos ===\n";
$r1 = $ctrl->store(['name' => 'Teclado mecánico', 'price' => 85.00]);
echo "  OK → id={$r1['product']['id']}, {$r1['product']['name']} \${$r1['product']['price']}\n";

$r2 = $ctrl->store(['name' => 'Mouse inalámbrico', 'price' => 35.50]);
echo "  OK → id={$r2['product']['id']}, {$r2['product']['name']} \${$r2['product']['price']}\n";

echo "\n=== Listado actual ===\n";
foreach ($ctrl->index() as $p) {
    echo "  [{$p['id']}] {$p['name']} — \${$p['price']}\n";
}

echo "\n=== Validaciones ===\n";

try {
    $ctrl->store(['name' => 'Gratis', 'price' => 0]);
} catch (InvalidArgumentException $e) {
    echo "  Error precio ≤ 0: {$e->getMessage()}\n";
}

try {
    $ctrl->store(['name' => '', 'price' => 10]);
} catch (InvalidArgumentException $e) {
    echo "  Error nombre vacío: {$e->getMessage()}\n";
}

try {
    $ctrl->store(['name' => 'Negativo', 'price' => -5]);
} catch (InvalidArgumentException $e) {
    echo "  Error precio negativo: {$e->getMessage()}\n";
}

echo "\nFin del ejercicio 2 — Arquitectura en Capas.\n";
