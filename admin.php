<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id']) && !isset($_SESSION['admin']) && !isset($_SESSION['rol'])) {
    // Si tu login usa otro nombre de sesion, comenta estas 2 lineas:
    // header("Location: login.php");
    // exit;
}

$mensaje = "";

// 1. ACCION A: ANADIR AL MENU DESDE LAS OPCIONES AUTOMATICAS DEL CATALOGO
if (isset($_POST['accion']) && $_POST['accion'] === 'usar_catalogo') {
    $dia = $conn->real_escape_string($_POST['dia']);
    $platillo_id = intval($_POST['platillo_id']);

    $res_p = $conn->query("SELECT * FROM catalogo_platillos WHERE id = $platillo_id");
    if ($res_p && $p = $res_p->fetch_assoc()) {
        $nombre = $conn->real_escape_string($p['nombre']);
        $categoria = $conn->real_escape_string($p['categoria']);
        $ingredientes = $conn->real_escape_string($p['ingredientes']);
        $calorias = intval($p['calorias']);
        $imagen = $conn->real_escape_string($p['imagen']);

        $conn->query("INSERT INTO menu (dia, platillo, categoria, ingredientes, calorias, imagen) 
                      VALUES ('$dia', '$nombre', '$categoria', '$ingredientes', $calorias, '$imagen')");
        $mensaje = "<div class='alert alert-success rounded-4'>Platillo del catalogo anadido al menu del $dia.</div>";
    }
}

// 2. ACCION B: CREAR MENU PROPIO CON IMAGEN DESDE EL ESCRITORIO DE LA COMPU
if (isset($_POST['accion']) && $_POST['accion'] === 'crear_propio') {
    $dia = $conn->real_escape_string($_POST['dia']);
    $nombre = $conn->real_escape_string(trim($_POST['nombre']));
    $categoria = $conn->real_escape_string($_POST['categoria']);
    $ingredientes = $conn->real_escape_string(trim($_POST['ingredientes']));
    $calorias = intval($_POST['calorias']);
    $ruta_imagen = "https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=300";

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        $ext = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
        $nombre_archivo = "platillo_" . time() . "_" . rand(100, 999) . "." . $ext;
        $destino = "uploads/" . $nombre_archivo;

        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $destino)) {
            $ruta_imagen = $destino;
        }
    }

    // Se guarda en el catalogo para futuras ocasiones y tambien directo en el menu semanal
    $conn->query("INSERT INTO catalogo_platillos (nombre, categoria, ingredientes, calorias, imagen) 
                  VALUES ('$nombre', '$categoria', '$ingredientes', $calorias, '$ruta_imagen')");

    $conn->query("INSERT INTO menu (dia, platillo, categoria, ingredientes, calorias, imagen) 
                  VALUES ('$dia', '$nombre', '$categoria', '$ingredientes', $calorias, '$ruta_imagen')");

    $mensaje = "<div class='alert alert-success rounded-4'>Tu platillo propio '$nombre' se creo con su imagen y se anadio al $dia.</div>";
}

// 3. ELIMINAR PLATILLO DEL MENU O DEL CATALOGO
if (isset($_GET['borrar_menu'])) {
    $id_m = intval($_GET['borrar_menu']);
    $conn->query("DELETE FROM menu WHERE id = $id_m");
    header("Location: admin.php");
    exit;
}

if (isset($_GET['borrar_cat'])) {
    $id_c = intval($_GET['borrar_cat']);
    $conn->query("DELETE FROM catalogo_platillos WHERE id = $id_c");
    header("Location: admin.php");
    exit;
}

include 'includes/header.php';

$catalogo_res = $conn->query("SELECT * FROM catalogo_platillos ORDER BY FIELD(categoria, 'Desayuno', 'Almuerzo', 'Cena', 'Snack'), nombre");
$menu_res = $conn->query("SELECT * FROM menu ORDER BY FIELD(dia, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), id DESC");
?>

<div class="main-card">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <span class="badge bg-success-subtle text-success fw-bold px-3 py-2 rounded-pill mb-1">Administracion Healthy Living</span>
            <h2 class="fw-bold text-success mb-0" style="font-family: 'Playfair Display', serif;">Panel de Control del Menu</h2>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?reiniciar_menu=1" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="return confirm('Dejar el menu semanal en 0?');">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Reiniciar Menu a 0
            </a>
            <a href="index.php" class="btn btn-success btn-sm rounded-pill px-3">
                <i class="bi bi-eye me-1"></i> Ver Menu Publico
            </a>
        </div>
    </div>

    <?= $mensaje ?>

    <div class="row g-4 mb-4">
        <!-- COLUMNA 1: ELEGIR DE LAS OPCIONES AUTOMATICAS DEL CATALOGO -->
        <div class="col-md-5">
            <div class="bg-white p-4 rounded-4 border shadow-sm h-100">
                <h5 class="fw-bold text-success mb-3"><i class="bi bi-list-check me-2"></i>1. Elegir del Catalogo Automatico</h5>
                <p class="text-muted small">Selecciona un platillo ya cargado y asignalo rapidamente a un dia de la semana.</p>
                <form method="POST">
                    <input type="hidden" name="accion" value="usar_catalogo">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Dia de la semana</label>
                        <select name="dia" class="form-select bg-light border-0" required>
                            <option value="Lunes">Lunes</option>
                            <option value="Martes">Martes</option>
                            <option value="Miércoles">Miercoles</option>
                            <option value="Jueves">Jueves</option>
                            <option value="Viernes">Viernes</option>
                            <option value="Sábado">Sabado</option>
                            <option value="Domingo">Domingo</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Opcion del catalogo</label>
                        <select name="platillo_id" class="form-select bg-light border-0" required>
                            <option value="">-- Selecciona una opcion --</option>
                            <?php if ($catalogo_res): while ($c = $catalogo_res->fetch_assoc()): ?>
                                <option value="<?= $c['id'] ?>">[<?= $c['categoria'] ?>] <?= $c['nombre'] ?> (<?= $c['calorias'] ?> kcal)</option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success w-100 rounded-pill fw-semibold">
                        <i class="bi bi-plus-circle me-1"></i> Anadir Opcion al Menu
                    </button>
                </form>
            </div>
        </div>

        <!-- COLUMNA 2: CREAR MENU PROPIO + ELEGIR IMAGEN DESDE EL ESCRITORIO -->
        <div class="col-md-7">
            <div class="bg-white p-4 rounded-4 border shadow-sm h-100">
                <h5 class="fw-bold text-primary mb-3"><i class="bi bi-camera me-2"></i>2. Crear Menu Propio (Con Foto de la Compu)</h5>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="crear_propio">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Dia</label>
                            <select name="dia" class="form-select bg-light border-0" required>
                                <option value="Lunes">Lunes</option>
                                <option value="Martes">Martes</option>
                                <option value="Miércoles">Miercoles</option>
                                <option value="Jueves">Jueves</option>
                                <option value="Viernes">Viernes</option>
                                <option value="Sábado">Sabado</option>
                                <option value="Domingo">Domingo</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tiempo de comida</label>
                            <select name="categoria" class="form-select bg-light border-0" required>
                                <option value="Desayuno">Desayuno</option>
                                <option value="Almuerzo">Almuerzo</option>
                                <option value="Cena">Cena</option>
                                <option value="Snack">Snack</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Nombre del platillo</label>
                            <input type="text" name="nombre" class="form-control bg-light border-0" placeholder="Ej: Casado saludable con pollo" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Calorias (kcal)</label>
                            <input type="number" name="calorias" class="form-control bg-light border-0" placeholder="420" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Ingredientes (separados por coma para calcular precio CR)</label>
                        <input type="text" name="ingredientes" class="form-control bg-light border-0" placeholder="Ej: Pollo, arroz, frijoles, aguacate, tomate" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Elegir imagen desde la compu (Escritorio / Descargas)</label>
                        <input type="file" name="imagen" class="form-control bg-light border-0" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold">
                        <i class="bi bi-cloud-upload me-1"></i> Guardar Platillo Propio y Anadir
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- TABLA DE PLATILLOS ACTIVOS EN EL MENU -->
    <div class="bg-white p-4 rounded-4 border shadow-sm">
        <h5 class="fw-bold text-dark mb-3">Comidas Actualmente en el Menu Semanal</h5>
        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Foto</th>
                        <th>Dia</th>
                        <th>Platillo</th>
                        <th>Categoria</th>
                        <th>Calorias</th>
                        <th class="text-end">Accion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($menu_res && $menu_res->num_rows > 0): while ($m = $menu_res->fetch_assoc()): ?>
                        <tr>
                            <td><img src="<?= htmlspecialchars($m['imagen']) ?>" style="width:48px; height:48px; object-fit:cover; border-radius:10px;" alt=""></td>
                            <td><span class="badge bg-success"><?= htmlspecialchars($m['dia']) ?></span></td>
                            <td class="fw-semibold"><?= htmlspecialchars($m['platillo']) ?></td>
                            <td><?= htmlspecialchars($m['categoria']) ?></td>
                            <td><?= $m['calorias'] ?> kcal</td>
                            <td class="text-end">
                                <a href="admin.php?borrar_menu=<?= $m['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill" onclick="return confirm('Eliminar del menu?');">Quitar</a>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">El menu esta vacio. Usa cualquiera de las dos opciones arriba para agregar comidas.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>