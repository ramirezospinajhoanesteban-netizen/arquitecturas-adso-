# Arquitecturas de Software — Ejercicios ADSO SENA

Repositorio con los siete ejercicios de la guía de arquitecturas de software, resueltos en **PHP 8.3**.  
Cada carpeta contiene un `index.php` ejecutable y una imagen con la explicación escrita a mano.

---

## Estructura del repositorio

```
arquitecturas/
├── 01-monolitica/
│   ├── index.php          ← Ejercicio resuelto
│   └── explicacion.jpg    ← Explicación manuscrita
├── 02-capas/
│   ├── index.php
│   └── explicacion.jpg
├── 03-microservicios/
│   ├── index.php
│   └── explicacion.jpg
├── 04-eventos/
│   ├── index.php
│   └── explicacion.jpg
├── 05-hexagonal/
│   ├── index.php
│   └── explicacion.jpg
├── 06-mvc/
│   ├── index.php
│   └── explicacion.jpg
└── 07-cqrs/
    ├── index.php
    └── explicacion.jpg
```

---

## Cómo ejecutar

**Requisitos:** PHP 8.3+ con extensión `pdo_sqlite`

```bash
# Clonar el repositorio
git clone https://github.com/TU_USUARIO/arquitecturas-adso.git
cd arquitecturas-adso

# Ejecutar cualquier ejercicio
php 01-monolitica/index.php
php 02-capas/index.php
# ... etc.
```

---

## Resumen de cada arquitectura y ejercicio

### 1. Monolítica — `01-monolitica/`

**Concepto:** UI, lógica de negocio y acceso a datos en un solo artefacto/proceso.

**Ejercicio resuelto:**
- `createPost(string $title, string $body)` → inserta en SQLite.
- `deletePost(int $id)` → elimina por ID con validación de existencia.
- Validación: título no vacío y < 100 caracteres.
- **Reflexión:** La validación vive en `BlogApp`. Si otro módulo necesita la misma regla, debe llamar a `BlogApp` directamente (acoplamiento) o duplicar el código (inconsistencia). Esta es la limitación central del monolito sin separación de responsabilidades.

---

### 2. En Capas (N-Tier) — `02-capas/`

**Concepto:** Código organizado en capas horizontales (Presentación → Aplicación → Dominio → Infraestructura).

**Ejercicio resuelto:**
- Entidad `Product` con `id`, `name`, `price`.
- `ProductRepository` con `findAll()` y `save(Product)` (en memoria).
- `CreateProductUseCase` valida que `price > 0`.
- `ProductController::store(array $data)` delega al use case.
- **Respuesta a la pregunta:** Si se necesita guardar en archivo en lugar de DB, solo se crea `FileProductRepository` implementando los mismos métodos. Las capas de dominio y aplicación no se modifican.

---

### 3. Microservicios — `03-microservicios/`

**Concepto:** Sistema dividido en servicios independientes con sus propias bases de datos.

**Ejercicio resuelto:**
- `ApiGateway` enruta según el campo `service` (`users`, `orders`, `payments`).
- Timeout configurable (3 s por defecto); devuelve HTTP 504 si se supera.
- Log de cada petición: método, servicio, tiempo de respuesta, status.
- `FakeHttpClient` simula los servicios reales (sin necesidad de servidores levantados).

---

### 4. Orientada a Eventos (EDA) — `04-eventos/`

**Concepto:** Componentes desacoplados que se comunican emitiendo y escuchando eventos.

**Ejercicio resuelto:**
- Evento `user.registered` con payload `{id, email, name}`.
- Tres listeners: email de bienvenida, crear perfil en DB, registrar en analytics.
- `unsubscribe($event, $handler)` elimina un listener por identidad.
- `subscribeOnce($event, $handler)` ejecuta el handler solo la primera vez.

---

### 5. Hexagonal (Ports & Adapters) — `05-hexagonal/`

**Concepto:** Dominio en el centro; adaptadores intercambiables en el exterior.

**Ejercicio resuelto:**
- Interfaz `NotificationPort` con método `send(string $to, string $message)`.
- Adaptador `EmailNotification` (simula con `echo`).
- Adaptador `SmsNotification` (simula con `echo`, limita a 160 chars).
- Adaptador `NullNotification` (no produce output; guarda log interno para tests).
- `SendWelcomeUseCase` usa solo el puerto — mismo use case, tres adaptadores.

---

### 6. MVC — `06-mvc/`

**Concepto:** Modelo gestiona datos, Vista renderiza UI, Controlador orquesta.

**Ejercicio resuelto:**
- `TaskModel` con `id`, `title`, `done`.
- `TaskController` con `index()`, `store($data)`, `update($id, $data)`, `destroy($id)`.
- `TaskListView`: ✓ para completadas, ✗ para pendientes.
- `TaskFormView`: formulario HTML de creación.
- Validación en el controlador: `title` no vacío antes de llamar al modelo.

---

### 7. CQRS — `07-cqrs/`

**Concepto:** Escrituras (Commands) y lecturas (Queries) con modelos separados.

**Ejercicio resuelto:**
- `CommandBus` genérico: `register(class, handler)` y `dispatch(command)`.
- Lanza `LogicException` si no hay handler para el comando.
- `CreateProductCommand` + `CreateProductHandler` (sincroniza Write y Read DB).
- `UpdateProductCommand` + `UpdateProductHandler` (actualiza nombre y/o precio).
- `GetProductsQuery` + `GetProductsHandler` (lee de la Read DB optimizada).

---

## Tecnologías

| Tecnología | Uso |
|------------|-----|
| PHP 8.3    | Lenguaje principal |
| SQLite (PDO) | Persistencia en ejercicio 1 |
| Arrays en memoria | Persistencia simulada en ejercicios 2–7 |

---

*Guía original: https://velamds.github.io/ADSO/guia-arquitectura.html*
