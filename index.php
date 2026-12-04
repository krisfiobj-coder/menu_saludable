<?php
require_once 'config/conexion.php';

$check_cat = $conn->query("SELECT COUNT(*) AS total FROM catalogo_platillos");
if ($check_cat && $check_cat->fetch_assoc()['total'] == 0) {
    $conn->query("INSERT INTO catalogo_platillos (nombre, categoria, ingredientes, calorias, imagen) VALUES
    ('Bowl de Yogurt Griego y Granola', 'Desayuno', 'Yogurt griego natural, granola artesanal, miel y semillas de chia', 290, 'https://images.unsplash.com/photo-1488477181946-6428a0291777?w=300'),
    ('Omelette de Espinaca y Queso Feta', 'Desayuno', '2 huevos, espinaca fresca, tomates cherry, queso feta y tostada integral', 350, 'https://images.unsplash.com/photo-1510693206972-df098062cb71?w=300'),
    ('Pancakes de Avena y Banano', 'Desayuno', 'Avena en hojuelas, banano maduro, huevo, canela y miel de abeja', 320, 'https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?w=300'),
    ('Smoothie Bowl Verde Energetico', 'Desayuno', 'Espinaca baby, banano, aguacate, leche de almendras y semillas de chia', 280, 'https://images.unsplash.com/photo-1590301157890-4810ed352733?w=300'),
    ('Tostadas de Aguacate y Huevo Poche', 'Desayuno', 'Pan integral de masa madre, aguacate triturado, huevo poche y semillas', 360, 'https://images.unsplash.com/photo-1525351484163-7529414344d8?w=300'),
    ('Waffles Integrales de Fruta', 'Desayuno', 'Avena integral, fresas frescas, arandanos y miel pura', 340, 'https://images.unsplash.com/photo-1562376552-0d160a2f238d?w=300'),
    ('Bowl Citrico de Langostinos', 'Almuerzo', 'Langostinos a la parrilla, mix de verdes, gajos de naranja, aguacate y semillas', 380, 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=300'),
    ('Bowl Tex-Mex Saludable', 'Almuerzo', 'Mezcla de verdes, pollo en cubos, frijoles negros, maiz dulce y aguacate', 450, 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=300'),
    ('Ensalada Mediterranea con Pollo', 'Almuerzo', 'Pechuga de pollo, lechuga romana, tomate cherry, pepino, queso y aceite de oliva', 420, 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=300'),
    ('Ensalada Proteica de Atun y Huevo', 'Almuerzo', 'Lechuga romana, atun en agua, huevo duro, tomates cherry y maiz', 390, 'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=300'),
    ('Parrillada de Vegetales y Pollo', 'Almuerzo', 'Pechuga a las hierbas, calabacin, pimientos asados y papas rusticas', 450, 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?w=300'),
    ('Tacos Saludables de Salmon', 'Almuerzo', 'Tortillas de maiz, salmon al sarten, pico de gallo y salsa de yogurt', 420, 'https://images.unsplash.com/photo-1565299585323-38d6b0865b47?w=300'),
    ('Bowl de Quinoa y Aguacate', 'Cena', 'Quinoa cocida, espinaca baby, aguacate, semillas de girasol y pepino', 360, 'https://images.unsplash.com/photo-1511690656952-34342bb7c2f2?w=300'),
    ('Bowl Verde de Quinoa y Brotes', 'Cena', 'Vegetales de estacion, brotes, pepino, aguacate y vinagreta de limon', 340, 'https://images.unsplash.com/photo-1505253716362-afaea1d3d1af?w=300'),
    ('Ensalada Antiinflamatoria de Salmon', 'Cena', 'Salmon a la plancha, espinaca, aguacate, pepino y aceite de oliva', 480, 'https://images.unsplash.com/photo-1467003909585-2f8a72700288?w=300'),
    ('Snack Crujiente de Manzana y Almendras', 'Snack', 'Lajas de manzana verde, mantequilla de almendras y semillas de calabaza', 200, 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=300')");
}

if (isset($_GET['reiniciar_menu']) && $_GET['reiniciar_menu'] === '1') {
    $conn->query("TRUNCATE TABLE menu");
    header("Location: index.php?msg=reiniciado");
    exit;
}

if (isset($_GET['eliminar_id'])) {
    $id_eliminar = intval($_GET['eliminar_id']);
    if ($id_eliminar > 0) {
        $conn->query("DELETE FROM menu WHERE id = $id_eliminar");
    }
    header("Location: index.php?msg=eliminado");
    exit;
}

include 'includes/header.php';

$precios_cr = [
    'aguacate' => 850, 'pollo' => 1650, 'pechuga' => 1650, 'atun' => 1250,
    'salmon' => 3200, 'huevo' => 350, 'quinoa' => 1400, 'avena' => 650,
    'espinaca' => 750, 'lechuga' => 600, 'tomate' => 500, 'pepino' => 450,
    'queso' => 1100, 'yogurt' => 950, 'fresas' => 1200, 'banano' => 300,
    'manzana' => 550, 'limon' => 250, 'aceite' => 900, 'almendras' => 1100,
    'chia' => 800, 'pan' => 1350, 'tortilla' => 600, 'frijoles' => 750,
    'arroz' => 700, 'maiz' => 550
];

function obtenerPrecioCR($ingrediente, $catalogo_precios) {
    $texto = strtolower(trim($ingrediente));
    foreach ($catalogo_precios as $clave => $precio) {
        if (strpos($texto, $clave) !== false) return $precio;
    }
    return 650;
}

$catalogo_res = $conn->query("SELECT * FROM catalogo_platillos ORDER BY FIELD(categoria, 'Desayuno', 'Almuerzo', 'Cena', 'Snack'), nombre");
$res_global = $conn->query("SELECT * FROM menu");

$total_calorias = 0;
$cantidad_total_global = 0;
$lista_ingredientes = [];
$presupuesto_total_cr = 0;
$dias_activos = [];

if ($res_global) {
    while ($g = $res_global->fetch_assoc()) {
        $cantidad_total_global++;
        $total_calorias += intval($g['calorias']);
        $dias_activos[$g['dia']] = true;
        foreach (explode(',', $g['ingredientes']) as $item) {
            $limpio = ucwords(strtolower(trim($item)));
            if ($limpio !== '') {
                $precio_item = obtenerPrecioCR($limpio, $precios_cr);
                if (!isset($lista_ingredientes[$limpio])) {
                    $lista_ingredientes[$limpio] = ['cantidad' => 0, 'precio_unitario' => $precio_item, 'subtotal' => 0];
                }
                $lista_ingredientes[$limpio]['cantidad']++;
                $lista_ingredientes[$limpio]['subtotal'] += $precio_item;
                $presupuesto_total_cr += $precio_item;
            }
        }
    }
}
ksort($lista_ingredientes);

$promedio_calorias = $cantidad_total_global > 0 ? round($total_calorias / $cantidad_total_global) : 0;
$meta_calorica_referencia = max(1, count($dias_activos)) * 2000;
$porcentaje_meta = $total_calorias > 0 ? min(100, round(($total_calorias / $meta_calorica_referencia) * 100)) : 0;

$filtro_dia = $_GET['dia'] ?? '';
$filtro_categoria = $_GET['categoria'] ?? '';

$sql = "SELECT * FROM menu WHERE 1=1";
if ($filtro_dia !== '') $sql .= " AND dia = '" . $conn->real_escape_string($filtro_dia) . "'";
if ($filtro_categoria !== '') $sql .= " AND categoria = '" . $conn->real_escape_string($filtro_categoria) . "'";
$sql .= " ORDER BY FIELD(dia, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), FIELD(categoria, 'Desayuno', 'Almuerzo', 'Cena', 'Snack')";
$resultado = $conn->query($sql);

$platillos_menu = [];
if ($resultado) {
    while ($row = $resultado->fetch_assoc()) $platillos_menu[] = $row;
}
?>

<div class="main-card">
    <div class="bg-white p-4 rounded-4 shadow-sm border mb-4">
        <div class="row align-items-center">
            <div class="col-md-7 mb-3 mb-md-0">
                <span class="badge bg-success-subtle text-success fw-bold px-3 py-2 rounded-pill mb-2">Nutricion Activa & Bienestar CR</span>
                <h1 class="fw-bold text-success mb-2" style="font-family: 'Playfair Display', serif; font-size: 2.2rem;">Planifica Tu Alimentacion Semanal</h1>
                <p class="text-muted mb-3">Estructura tu menu diario, controla tus calorias y calcula el presupuesto real segun la Canasta Basica de Costa Rica.</p>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalCompras">
                    <i class="bi bi-cart-check me-1"></i> Lista de Compras (<?= count($lista_ingredientes) ?>)
                </button>
            </div>
            <div class="col-md-5 text-center">
                <img src="https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=600" class="img-fluid rounded-4 shadow-sm border" alt="Ensalada">
            </div>
        </div>
    </div>

    <div class="alert bg-white border-start border-4 border-success shadow-sm rounded-4 p-3 mb-4">
        <div class="d-flex justify-content-between small text-muted mb-1">
            <span>Progreso calorico semanal (2,000 kcal/dia)</span>
            <span class="fw-bold text-success"><?= $porcentaje_meta ?>% (<?= number_format($total_calorias) ?> / <?= number_format($meta_calorica_referencia) ?> kcal)</span>
        </div>
        <div class="progress" style="height: 8px; border-radius: 10px;">
            <div class="progress-bar bg-success" style="width: <?= $porcentaje_meta ?>%;"></div>
        </div>
    </div>

    <div class="row g-3 mb-4 text-center">
        <div class="col-md-3 col-6"><div class="bg-white p-3 rounded-4 border shadow-sm"><span class="text-muted small d-block">TOTAL CALORICO</span><span class="fs-4 fw-bold text-success"><?= number_format($total_calorias) ?> kcal</span></div></div>
        <div class="col-md-3 col-6"><div class="bg-white p-3 rounded-4 border shadow-sm"><span class="text-muted small d-block">COMIDAS ACTIVAS</span><span class="fs-4 fw-bold text-dark"><?= $cantidad_total_global ?> platos</span></div></div>
        <div class="col-md-3 col-6"><div class="bg-white p-3 rounded-4 border shadow-sm"><span class="text-muted small d-block">PROMEDIO / PLATO</span><span class="fs-4 fw-bold text-warning"><?= number_format($promedio_calorias) ?> kcal</span></div></div>
        <div class="col-md-3 col-6"><div class="bg-white p-3 rounded-4 border shadow-sm"><span class="text-muted small d-block">PRESUPUESTO CR</span><span class="fs-4 fw-bold text-primary">₡<?= number_format($presupuesto_total_cr, 0, ',', '.') ?></span></div></div>
    </div>

    <div class="bg-white p-3 rounded-4 mb-4 border shadow-sm">
        <form action="guardar_platillo.php" method="POST" class="row g-2 align-items-center">
            <div class="col-md-3">
                <select name="dia" class="form-select border-0 bg-light" required>
                    <option value="Lunes">Dia: Lunes</option>
                    <option value="Martes">Dia: Martes</option>
                    <option value="Miércoles">Dia: Miercoles</option>
                    <option value="Jueves">Dia: Jueves</option>
                    <option value="Viernes">Dia: Viernes</option>
                    <option value="Sábado">Dia: Sabado</option>
                    <option value="Domingo">Dia: Domingo</option>
                </select>
            </div>
            <div class="col-md-7">
                <select name="platillo_id" class="form-select border-0 bg-light" required>
                    <option value="">-- Selecciona Desayuno, Almuerzo o Cena --</option>
                    <?php if ($catalogo_res): while ($p = $catalogo_res->fetch_assoc()): ?>
                        <option value="<?= $p['id'] ?>">[<?= strtoupper($p['categoria']) ?>] <?= $p['nombre'] ?> (<?= $p['calorias'] ?> kcal)</option>
                    <?php endwhile; endif; ?>
                </select>
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-add w-100">+ Anadir</button></div>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3 px-2 flex-wrap gap-2">
        <span class="fw-bold text-success text-uppercase small">Comidas Planificadas</span>
        <form method="GET" class="d-flex gap-2">
            <select name="dia" class="form-select form-select-sm border-0 bg-white shadow-sm" onchange="this.form.submit()">
                <option value="">Todos los dias</option>
                <?php foreach (['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'] as $d): ?>
                    <option value="<?= $d ?>" <?= $filtro_dia == $d ? 'selected' : '' ?>><?= $d ?></option>
                <?php endforeach; ?>
            </select>
            <select name="categoria" class="form-select form-select-sm border-0 bg-white shadow-sm" onchange="this.form.submit()">
                <option value="">Todas las comidas</option>
                <?php foreach (['Desayuno','Almuerzo','Cena','Snack'] as $c): ?>
                    <option value="<?= $c ?>" <?= $filtro_categoria == $c ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="menu-list">
        <?php if (count($platillos_menu) > 0): foreach ($platillos_menu as $row): ?>
            <?php
                $img = !empty($row['imagen']) ? $row['imagen'] : 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=300';
                $costo_platillo = 0;
                foreach (explode(',', $row['ingredientes']) as $ing) {
                    if (trim($ing) !== '') $costo_platillo += obtenerPrecioCR($ing, $precios_cr);
                }
            ?>
            <div class="menu-item">
                <div class="row align-items-center">
                    <div class="col-auto"><img src="<?= htmlspecialchars($img) ?>" class="food-img" alt=""></div>
                    <div class="col">
                        <div class="d-flex gap-2 mb-1 flex-wrap">
                            <span class="badge bg-success rounded-pill"><?= htmlspecialchars($row['dia']) ?></span>
                            <span class="badge bg-warning-subtle text-dark rounded-pill"><?= strtoupper(htmlspecialchars($row['categoria'])) ?></span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill">₡<?= number_format($costo_platillo, 0, ',', '.') ?></span>
                        </div>
                        <h5 class="item-title mb-1"><?= htmlspecialchars($row['platillo']) ?></h5>
                        <p class="item-ingredients mb-0"><?= htmlspecialchars($row['ingredientes']) ?></p>
                    </div>
                    <div class="col-auto d-flex align-items-center gap-3">
                        <div class="item-value"><?= $row['calorias'] ?> kcal</div>
                        <a href="index.php?eliminar_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger rounded-circle" onclick="return confirm('Quitar comida?');"><i class="bi bi-trash"></i></a>
                    </div>
                </div>
            </div>
        <?php endforeach; else: ?>
            <p class="text-center text-muted py-5">No hay comidas agregadas. Selecciona un dia y un platillo arriba.</p>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="modalCompras" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">Lista de Compras Canasta Basica CR</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <table class="table align-middle">
                    <thead><tr><th>Ingrediente</th><th class="text-center">Cant.</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                        <?php foreach ($lista_ingredientes as $ing => $datos): ?>
                            <tr><td><?= htmlspecialchars($ing) ?></td><td class="text-center">x<?= $datos['cantidad'] ?></td><td class="text-end fw-bold">₡<?= number_format($datos['subtotal'], 0, ',', '.') ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><td colspan="2" class="text-end fw-bold">TOTAL:</td><td class="text-end fw-bold text-success">₡<?= number_format($presupuesto_total_cr, 0, ',', '.') ?></td></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>