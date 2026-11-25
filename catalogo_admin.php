<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once 'config/conexion.php';
$alerta = "";

// Agregar nuevo platillo al catálogo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $categoria = trim($_POST['categoria']);
    $ingredientes = trim($_POST['ingredientes']);
    $calorias = intval($_POST['calorias']);
    $imagen = trim($_POST['imagen']);

    if (!empty($nombre) && !empty($categoria) && !empty($ingredientes) && $calorias > 0) {
        $stmt = $conn->prepare("INSERT INTO catalogo_platillos (nombre, categoria, ingredientes, calorias, imagen) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssis", $nombre, $categoria, $ingredientes, $calorias, $imagen);
        if ($stmt->execute()) {
            $alerta = '<div class="alert alert-success py-2 small rounded-4">¡Nueva receta añadida al catálogo disponible!</div>';
        }
    }
}

// Eliminar platillo del catálogo
if (isset($_GET['eliminar_cat'])) {
    $id_cat = intval($_GET['eliminar_cat']);
    $stmt_del = $conn->prepare("DELETE FROM catalogo_platillos WHERE id = ?");
    $stmt_del->bind_param("i", $id_cat);
    $stmt_del->execute();
    header("Location: catalogo_admin.php");
    exit;
}

$catalogo = $conn->query("SELECT * FROM catalogo_platillos ORDER BY FIELD(categoria, 'Desayuno', 'Almuerzo', 'Cena', 'Snack'), nombre");
include 'includes/header.php';
?>

<div class="main-card my-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-success mb-1"><i class="bi bi-journal-plus me-2"></i>Catálogo de Recetas Healthy</h4>
            <span class="text-muted small">Agrega nuevas opciones nutricionales al selector público</span>
        </div>
        <a href="admin.php" class="btn btn-outline-secondary rounded-pill px-3 btn-sm"><i class="bi bi-arrow-left me-1"></i> Volver al Panel</a>
    </div>

    <?= $alerta ?>

    <form method="POST" class="bg-white p-4 rounded-4 shadow-sm border mb-4">
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label fw-semibold text-secondary small">Nombre del Platillo</label>
                <input type="text" name="nombre" class="form-control bg-light" placeholder="Ej. Bowl de Quinoa y Aguacate" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold text-secondary small">Categoría</label>
                <select name="categoria" class="form-select bg-light" required>
                    <option value="Desayuno">Desayuno</option>
                    <option value="Almuerzo">Almuerzo</option>
                    <option value="Cena">Cena</option>
                    <option value="Snack">Snack</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold text-secondary small">Calorías (kcal)</label>
                <input type="number" name="calorias" class="form-control bg-light" placeholder="380" required>
            </div>
            <div class="col-md-7">
                <label class="form-label fw-semibold text-secondary small">Ingredientes Principales</label>
                <input type="text" name="ingredientes" class="form-control bg-light" placeholder="Quinoa, aguacate, tomate cherry, limón..." required>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold text-secondary small">URL de Imagen (Opcional)</label>
                <input type="url" name="imagen" class="form-control bg-light" placeholder="https://...">
            </div>
            <div class="col-12 text-end">
                <button type="submit" class="btn btn-add px-4"><i class="bi bi-plus-lg me-1"></i> Guardar en Catálogo</button>
            </div>
        </div>
    </form>

    <div class="bg-white p-3 rounded-4 shadow-sm border">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Categoría</th>
                        <th>Platillo</th>
                        <th>Ingredientes</th>
                        <th class="text-center">Calorías</th>
                        <th class="text-center">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($c = $catalogo->fetch_assoc()): ?>
                        <tr>
                            <td><span class="badge bg-success-subtle text-success rounded-pill"><?= $c['categoria'] ?></span></td>
                            <td class="fw-bold"><?= htmlspecialchars($c['nombre']) ?></td>
                            <td class="small text-muted"><?= htmlspecialchars($c['ingredientes']) ?></td>
                            <td class="text-center"><span class="badge bg-warning-subtle text-dark"><?= $c['calorias'] ?> kcal</span></td>
                            <td class="text-center">
                                <a href="catalogo_admin.php?eliminar_cat=<?= $c['id'] ?>" class="btn btn-outline-danger btn-sm rounded-pill" onclick="return confirm('¿Eliminar esta receta del catálogo?');">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>