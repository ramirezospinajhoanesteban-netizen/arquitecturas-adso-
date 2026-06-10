<?php
/**
 * PATRÓN MVC — Ejercicio completo
 *
 * Modelo: TaskModel  (tareas con id, title, done)
 * Vistas: TaskListView, TaskFormView
 * Controlador: TaskController  (index, store, update, destroy)
 *
 * Flujo MVC:
 *   1. El controlador recibe la petición.
 *   2. Valida los datos ANTES de llamar al modelo.
 *   3. Consulta/modifica el modelo.
 *   4. Pasa los datos a la vista para renderizar.
 */

// ══════════════════════════════════════════════════════════════
//  MODEL
// ══════════════════════════════════════════════════════════════

class TaskModel
{
    /** @var array<int,array{id:int,title:string,done:bool}> */
    private array $tasks  = [];
    private int   $nextId = 1;

    public function __construct()
    {
        // Datos iniciales para la demo
        $this->tasks[1] = ['id' => 1, 'title' => 'Leer la guía de arquitectura', 'done' => true];
        $this->tasks[2] = ['id' => 2, 'title' => 'Resolver los ejercicios',       'done' => false];
        $this->tasks[3] = ['id' => 3, 'title' => 'Subir al repositorio',           'done' => false];
        $this->nextId   = 4;
    }

    public function all(): array
    {
        return array_values($this->tasks);
    }

    public function find(int $id): ?array
    {
        return $this->tasks[$id] ?? null;
    }

    public function create(string $title): array
    {
        $task = ['id' => $this->nextId++, 'title' => $title, 'done' => false];
        $this->tasks[$task['id']] = $task;
        return $task;
    }

    public function update(int $id, array $data): array
    {
        if (!isset($this->tasks[$id])) {
            throw new RuntimeException("Tarea id={$id} no encontrada.");
        }
        if (isset($data['title'])) $this->tasks[$id]['title'] = $data['title'];
        if (isset($data['done']))  $this->tasks[$id]['done']  = (bool) $data['done'];
        return $this->tasks[$id];
    }

    public function delete(int $id): void
    {
        if (!isset($this->tasks[$id])) {
            throw new RuntimeException("Tarea id={$id} no encontrada.");
        }
        unset($this->tasks[$id]);
    }
}

// ══════════════════════════════════════════════════════════════
//  VIEWS
// ══════════════════════════════════════════════════════════════

class TaskListView
{
    /**
     * Renderiza la lista de tareas.
     * ✓ = completada, ✗ = pendiente
     */
    public function render(array $tasks): string
    {
        if (empty($tasks)) {
            return "  (no hay tareas)\n";
        }

        $output = "  ID  Estado  Título\n";
        $output .= "  " . str_repeat('─', 40) . "\n";

        foreach ($tasks as $task) {
            $mark = $task['done'] ? '✓' : '✗';
            $output .= "  [{$task['id']}]  {$mark}       {$task['title']}\n";
        }

        return $output;
    }
}

class TaskFormView
{
    /** Renderiza un formulario de creación de tarea (HTML simulado). */
    public function renderCreateForm(): string
    {
        return <<<HTML
  --- Formulario: Nueva Tarea ---
  <form method="POST" action="/tasks">
    <label>Título: <input type="text" name="title" required maxlength="200" /></label>
    <button type="submit">Crear tarea</button>
  </form>
  --------------------------------

HTML;
    }
}

// ══════════════════════════════════════════════════════════════
//  CONTROLLER
// ══════════════════════════════════════════════════════════════

class TaskController
{
    private TaskModel    $model;
    private TaskListView $listView;
    private TaskFormView $formView;

    public function __construct()
    {
        $this->model    = new TaskModel();
        $this->listView = new TaskListView();
        $this->formView = new TaskFormView();
    }

    /** GET /tasks — lista todas las tareas */
    public function index(): string
    {
        $tasks = $this->model->all();
        return $this->listView->render($tasks);
    }

    /** GET /tasks/create — muestra el formulario */
    public function create(): string
    {
        return $this->formView->renderCreateForm();
    }

    /**
     * POST /tasks — valida y persiste una nueva tarea
     * El controlador valida; el modelo persiste.
     */
    public function store(array $data): array
    {
        $title = trim($data['title'] ?? '');

        if ($title === '') {
            return ['status' => 'error', 'message' => 'El título no puede estar vacío.'];
        }
        if (strlen($title) > 200) {
            return ['status' => 'error', 'message' => 'El título no puede superar 200 caracteres.'];
        }

        $task = $this->model->create($title);
        return ['status' => 'created', 'task' => $task];
    }

    /**
     * PUT /tasks/{id} — actualiza título y/o estado
     */
    public function update(int $id, array $data): array
    {
        if (isset($data['title']) && trim($data['title']) === '') {
            return ['status' => 'error', 'message' => 'El título no puede estar vacío.'];
        }

        try {
            $task = $this->model->update($id, $data);
            return ['status' => 'updated', 'task' => $task];
        } catch (RuntimeException $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * DELETE /tasks/{id} — elimina una tarea
     */
    public function destroy(int $id): array
    {
        try {
            $this->model->delete($id);
            return ['status' => 'deleted', 'id' => $id];
        } catch (RuntimeException $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}

// ══════════════════════════════════════════════════════════════
//  DEMO
// ══════════════════════════════════════════════════════════════

$ctrl = new TaskController();

echo "=== Lista inicial ===\n";
echo $ctrl->index();

echo "\n=== Formulario de creación ===\n";
echo $ctrl->create();

echo "=== Crear tarea válida ===\n";
$r = $ctrl->store(['title' => 'Documentar con Javadoc']);
echo "  Resultado: {$r['status']} → id={$r['task']['id']}\n";

echo "\n=== Lista actualizada ===\n";
echo $ctrl->index();

echo "\n=== Marcar tarea 2 como completada ===\n";
$r = $ctrl->update(2, ['done' => true]);
echo "  Resultado: {$r['status']} → done=" . ($r['task']['done'] ? 'true' : 'false') . "\n";

echo "\n=== Eliminar tarea 3 ===\n";
$r = $ctrl->destroy(3);
echo "  Resultado: {$r['status']} → id={$r['id']}\n";

echo "\n=== Lista final ===\n";
echo $ctrl->index();

echo "\n=== Validaciones ===\n";
$r = $ctrl->store(['title' => '']);
echo "  Error título vacío: {$r['message']}\n";

$r = $ctrl->store(['title' => str_repeat('x', 201)]);
echo "  Error título largo: {$r['message']}\n";

$r = $ctrl->destroy(999);
echo "  Error ID inexistente: {$r['message']}\n";

echo "\nFin del ejercicio 6 — Patrón MVC.\n";
