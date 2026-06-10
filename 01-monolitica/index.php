<?php
/**
 * ARQUITECTURA MONOLÍTICA — Ejercicio completo
 * 
 * Todo el sistema (UI, lógica de negocio, acceso a datos) vive en un
 * único artefacto. Se extiende el ejemplo base con createPost,
 * deletePost y validación centralizada.
 *
 * REFLEXIÓN: La validación está en BlogApp. Si otro módulo (p.ej. una
 * API REST dentro del mismo monolito) necesita la misma regla, tiene
 * dos opciones:
 *   1. Duplicar el código → inconsistencia garantizada en el futuro.
 *   2. Llamar a BlogApp desde otro módulo → acoplamiento fuerte.
 * Esto ilustra la principal limitación del monolito: la reutilización
 * cruzada de lógica es costosa sin refactorizaciones mayores.
 */

class BlogApp
{
    private PDO $db;

    public function __construct()
    {
        // En el ejercicio usamos SQLite en memoria para que sea portable.
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->initSchema();
    }

    // ──────────────────────────────────────────────────────────
    //  INFRAESTRUCTURA (esquema y seed de datos)
    // ──────────────────────────────────────────────────────────

    private function initSchema(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS posts (
                id     INTEGER PRIMARY KEY AUTOINCREMENT,
                title  TEXT    NOT NULL,
                body   TEXT    NOT NULL,
                status TEXT    NOT NULL DEFAULT 'draft'
            )
        ");

        // Datos de prueba
        $this->db->exec("
            INSERT INTO posts (title, body, status) VALUES
                ('Primer post publicado', 'Contenido del primer post.', 'published'),
                ('Borrador pendiente',   'Todavía en borrador.',        'draft'),
                ('Segundo publicado',    'Más contenido aquí.',         'published')
        ");
    }

    // ──────────────────────────────────────────────────────────
    //  VALIDACIÓN (lógica de negocio compartida dentro del monolito)
    //
    //  REFLEXIÓN: si un segundo módulo necesita esta misma regla
    //  debe llamar a validateTitle() directamente en BlogApp,
    //  creando acoplamiento, o duplicar la función.
    // ──────────────────────────────────────────────────────────

    private function validateTitle(string $title): void
    {
        if (trim($title) === '') {
            throw new InvalidArgumentException('El título no puede estar vacío.');
        }
        if (strlen($title) >= 100) {
            throw new InvalidArgumentException(
                'El título debe tener menos de 100 caracteres (tiene ' . strlen($title) . ').'
            );
        }
    }

    // ──────────────────────────────────────────────────────────
    //  ACCESO A DATOS
    // ──────────────────────────────────────────────────────────

    private function fetchFromDb(): array
    {
        return $this->db->query('SELECT * FROM posts')->fetchAll(PDO::FETCH_ASSOC);
    }

    // ──────────────────────────────────────────────────────────
    //  LÓGICA DE NEGOCIO
    // ──────────────────────────────────────────────────────────

    public function getPublishedPosts(): array
    {
        $posts = $this->fetchFromDb();
        return array_filter($posts, fn($p) => $p['status'] === 'published');
    }

    /**
     * Crea un nuevo post en estado 'published'.
     * Valida que el título no esté vacío y tenga < 100 caracteres.
     */
    public function createPost(string $title, string $body): int
    {
        $this->validateTitle($title);   // ← misma validación reutilizada

        $stmt = $this->db->prepare(
            "INSERT INTO posts (title, body, status) VALUES (:title, :body, 'published')"
        );
        $stmt->execute([':title' => $title, ':body' => $body]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Elimina un post por su ID.
     * Lanza una excepción si el post no existe.
     */
    public function deletePost(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) {
            throw new RuntimeException("No existe un post con id={$id}.");
        }
    }

    // ──────────────────────────────────────────────────────────
    //  UI / RENDERIZADO
    // ──────────────────────────────────────────────────────────

    public function render(array $posts): void
    {
        if (empty($posts)) {
            echo "  (sin posts publicados)\n";
            return;
        }
        foreach ($posts as $post) {
            echo "  [{$post['id']}] {$post['title']}\n";
        }
    }
}

// ══════════════════════════════════════════════════════════════
//  DEMO
// ══════════════════════════════════════════════════════════════

$app = new BlogApp();

echo "=== Posts publicados (inicial) ===\n";
$app->render($app->getPublishedPosts());

echo "\n=== Creando nuevo post ===\n";
$newId = $app->createPost('Mi nuevo post desde el ejercicio', 'Cuerpo del post.');
echo "  Post creado con id={$newId}\n";

echo "\n=== Posts publicados (después de crear) ===\n";
$app->render($app->getPublishedPosts());

echo "\n=== Eliminando post id={$newId} ===\n";
$app->deletePost($newId);
echo "  Post eliminado.\n";

echo "\n=== Posts publicados (después de eliminar) ===\n";
$app->render($app->getPublishedPosts());

// ──────────────────────────────────────────────────────────
//  Prueba de validaciones
// ──────────────────────────────────────────────────────────
echo "\n=== Prueba de validaciones ===\n";

try {
    $app->createPost('', 'Cuerpo sin título.');
} catch (InvalidArgumentException $e) {
    echo "  Error esperado (título vacío): {$e->getMessage()}\n";
}

try {
    $app->createPost(str_repeat('a', 100), 'Cuerpo con título demasiado largo.');
} catch (InvalidArgumentException $e) {
    echo "  Error esperado (título largo): {$e->getMessage()}\n";
}

try {
    $app->deletePost(9999);
} catch (RuntimeException $e) {
    echo "  Error esperado (post inexistente): {$e->getMessage()}\n";
}

echo "\nFin del ejercicio 1 — Arquitectura Monolítica.\n";
