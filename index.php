<?php
require_once 'config/conexion.php';
include 'includes/header.php';

// Diccionario de precios reales aproximados en Costa Rica (Canasta Básica / Feria del Agricultor en Colones ₡)
$precios_cr = [
    'aguacate' => 850,
    'pollo' => 1650,
    'pechuga' => 1650,
    'atun' => 1250,
    'atún' => 1250,
    'salmon' => 3200,
    'salmón' => 3200,
    'huevo' => 350,
    'huevos' => 700,
    'quinoa' => 1400,
    'avena' => 650,
    'espinaca' => 750,
    'lechuga' => 600,
    'tomate' => 500,
    'pepino' => 450,
    'zanahoria' => 400,
    'brocoli' => 800,
    'brócoli' => 800,
    'queso' => 1100,
    'yogurt' => 950,
    'fresas' => 1200,
    'banano' => 300,
    'manzana' => 550,
    'limon' => 250,
    'limón' => 250,
    'aceite de oliva' => 900,
    'almendras' => 1100,
    'chia' => 800,
    'chía' => 800,
    'pan integral' => 1350,
    'tortilla' => 600,
    'frijoles' => 750,
    'arroz' => 700,
    'maiz' => 550,
    'maíz' => 550,
    'cebolla' => 350,
    'chile dulce' => 400,
    'culantro' => 300
];

function obtenerPrecioCR($ingrediente, $catalogo_precios) {
    $texto = mb_strtolower(trim($ingrediente), 'UTF-8');
    foreach ($catalogo_precios as $clave => $precio) {
        if (mb_strpos($texto, $clave) !== false) {
            return $precio;
        }
    }
    return 650;
}

// Cargar catálogo de platillos para el selector
$catalogo_sql = "SELECT * FROM catalogo_platillos ORDER BY FIELD(categoria, 'Desayuno', 'Almuerzo', 'Cena', 'Snack'), nombre";
$catalogo_res = $conn->query($catalogo_sql);

// Filtros de búsqueda
$filtro_dia = $_GET['dia'] ?? '';
$filtro_categoria = $_GET['categoria'] ?? '';

$sql = "SELECT * FROM menu WHERE 1=1";
if (!empty($filtro_dia)) {
    $sql .= " AND dia = '" . $conn->real_escape_string($filtro_dia) . "'";
}
if (!empty($filtro_categoria)) {
    $sql .= " AND categoria = '" . $conn->real_escape_string($filtro_categoria) . "'";
}
$sql .= " ORDER BY FIELD(dia, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), FIELD(categoria, 'Desayuno', 'Almuerzo', 'Cena', 'Snack')";
$resultado = $conn->query($sql);

// Procesar filas, calcular calorías, extraer ingredientes y calcular presupuesto en Colones
$platillos_menu = [];
$total_calorias = 0;
$lista_ingredientes = [];
$presupuesto_total_cr = 0;
$dias_activos = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $platillos_menu[] = $row;
        $total_calorias += intval($row['calorias']);
        $dias_activos[$row['dia']] = true;
        
        $partes = explode(',', $row['ingredientes']);
        foreach ($partes as $item) {
            $limpio = mb_convert_case(trim($item), MB_CASE_TITLE, "UTF-8");
            if (!empty($limpio)) {
                $precio_item = obtenerPrecioCR($limpio, $precios_cr);
                if (!isset($lista_ingredientes[$limpio])) {
                    $lista_ingredientes[$limpio] = [
                        'cantidad' => 0,
                        'precio_unitario' => $precio_item,
                        'subtotal' => 0
                    ];
                }
                $lista_ingredientes[$limpio]['cantidad'] += 1;
                $lista_ingredientes[$limpio]['subtotal'] += $precio_item;
                $presupuesto_total_cr += $precio_item;
            }
        }
    }
}
ksort($lista_ingredientes);

$cantidad_platillos = count($platillos_menu);
$promedio_calorias = $cantidad_platillos > 0 ? round($total_calorias / $cantidad_platillos) : 0;

// Cálculo de meta diaria (2,000 kcal por día planificado)
$num_dias = max(1, count($dias_activos));
$meta_calorica_referencia = $num_dias * 2000;
$porcentaje_meta = min(100, round(($total_calorias / $meta_calorica_referencia) * 100));

// Consejos nutricionales rotativos y diagnóstico automático
$consejos_healthy = [
    "💧 Toma al menos 2 litros de agua al día; muchas veces confundimos la sed con ansiedad por comer.",
    "🥗 Incluye vegetales de hoja verde en almuerzo y cena para mejorar la digestión y aportar fibra.",
    "🥑 Prioriza grasas saludables como aguacate, aceite de oliva extra virgen y semillas naturales.",
    "⏱️ Mantén horarios regulares de comida para estabilizar tus niveles de energía durante el día.",
    "🍓 Prefiere frutas enteras en lugar de jugos procesados para conservar toda su fibra natural."
];
$consejo_del_dia = $consejos_healthy[date('z') % count($consejos_healthy)];

if ($total_calorias == 0) {
    $estado_nutricional = "Aún no has añadido comidas. Comienza agregando tu desayuno saludable arriba.";
    $color_estado = "secondary";
} elseif ($promedio_calorias <= 450) {
    $estado_nutricional = "Plan ligero y balanceado: ideal para mantener energía estable sin pesadez.";
    $color_estado = "success";
} else {
    $estado_nutricional = "Plan de alto aporte energético: acompáñalo con buena hidratación y actividad física.";
    $color_estado = "warning";
}
?>

<div class="main-card">
    <!-- ALERTAS DE RETROALIMENTACIÓN -->
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'agregado'): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><strong>¡Platillo añadido!</strong> Se actualizó tu menú, las calorías y el presupuesto en colones.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'duplicado'): ?>
        <div class="alert alert-warning alert-dismissible fade show rounded-4 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>Este platillo ya se encuentra planificado para ese mismo día.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- BANNER HEALTHY LIVING -->
    <div class="bg-white p-4 rounded-4 shadow-sm border mb-4">
        <div class="row align-items-center">
            <div class="col-md-7 mb-3 mb-md-0">
                <span class="badge bg-success-subtle text-success fw-bold px-3 py-2 rounded-pill mb-2">
                    <i class="bi bi-activity me-1"></i> Nutrición Activa & Bienestar CR
                </span>
                <h1 class="fw-bold text-success mb-2" style="font-family: 'Playfair Display', serif; font-size: 2.2rem;">
                    Planifica Tu Alimentación Semanal
                </h1>
                <p class="text-muted leading-relaxed mb-3">
                    El secreto de una vida plena es la organización. Con <strong class="text-success">Healthy Living</strong> puedes estructurar tu menú diario, controlar tus calorías y estimar el presupuesto real de tus ingredientes según la Canasta Básica de Costa Rica.
                </p>
                <div class="d-flex gap-3 flex-wrap align-items-center">
                    <span class="small fw-semibold text-secondary"><i class="bi bi-check-circle-fill text-success me-1"></i> Control Calórico</span>
                    <span class="small fw-semibold text-secondary"><i class="bi bi-check-circle-fill text-success me-1"></i> Precios Canasta Básica CR</span>
                    <button type="button" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCompras">
                        <i class="bi bi-cart-check me-1"></i> Lista de Compras y Precios (<?= count($lista_ingredientes) ?>)
                    </button>
                </div>
            </div>
            <div class="col-md-5 text-center">
                <img src="https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&q=80&w=600" class="img-fluid rounded-4 shadow-sm border" alt="Meal prep de ensaladas saludables">
            </div>
        </div>
    </div>

    <!-- CONSEJO NUTRICIONAL DEL DÍA Y META CALÓRICA VISUAL -->
    <div class="alert bg-white border-start border-4 border-success shadow-sm rounded-4 p-3 mb-4">
        <div class="d-flex align-items-start gap-3">
            <div class="bg-success-subtle text-success rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; flex-shrink: 0;">
                <i class="bi bi-lightbulb-fill fs-5"></i>
            </div>
            <div class="w-100">
                <h6 class="fw-bold text-success mb-1">Consejo Healthy del Día</h6>
                <p class="mb-2 text-dark small"><?= $consejo_del_dia ?></p>
                <span class="badge bg-<?= $color_estado ?>-subtle text-dark border small mb-2">
                    <i class="bi bi-heart-pulse me-1"></i> <?= $estado_nutricional ?>
                </span>
                <div class="mt-2">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Progreso respecto a meta saludable (2,000 kcal/día)</span>
                        <span class="fw-bold text-success"><?= $porcentaje_meta ?>% (<?= number_format($total_calorias) ?> / <?= number_format($meta_calorica_referencia) ?> kcal)</span>
                    </div>
                    <div class="progress" style="height: 8px; border-radius: 10px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $porcentaje_meta ?>%;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RESUMEN NUTRICIONAL Y PRESUPUESTO CANASTA BÁSICA CR -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="bg-white p-3 rounded-4 border shadow-sm text-center h-100">
                <span class="text-muted small text-uppercase fw-semibold d-block">Total Calórico</span>
                <span class="fs-4 fw-bold text-success"><?= number_format($total_calorias) ?> <small class="fs-6 text-muted">kcal</small></span>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="bg-white p-3 rounded-4 border shadow-sm text-center h-100">
                <span class="text-muted small text-uppercase fw-semibold d-block">Comidas Activas</span>
                <span class="fs-4 fw-bold text-dark"><?= $cantidad_platillos ?> <small class="fs-6 text-muted">platos</small></span>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="bg-white p-3 rounded-4 border shadow-sm text-center h-100">
                <span class="text-muted small text-uppercase fw-semibold d-block">Promedio / Plato</span>
                <span class="fs-4 fw-bold text-warning"><?= number_format($promedio_calorias) ?> <small class="fs-6 text-muted">kcal</small></span>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="bg-white p-3 rounded-4 border shadow-sm text-center h-100">
                <span class="text-muted small text-uppercase fw-semibold d-block">Presupuesto CR</span>
                <span class="fs-4 fw-bold text-primary">₡<?= number_format($presupuesto_total_cr, 0, ',', '.') ?></span>
            </div>
        </div>
    </div>

    <!-- ENCABEZADO PRINCIPAL -->
    <div class="header-banner mb-4">
        <div class="subtitle mb-1">ORGANIZÁ TUS COMIDAS</div>
        <h1>Menú Saludable de la Semana</h1>
    </div>

    <!-- FORMULARIO DE REGISTRO CON TODOS LOS DÍAS -->
    <div class="bg-white p-3 rounded-4 mb-4 border shadow-sm">
        <form action="guardar_platillo.php" method="POST" class="row g-2 align-items-center">
            <div class="col-md-3">
                <select name="dia" class="form-select border-0 bg-light" required>
                    <option value="Lunes">Día: Lunes</option>
                    <option value="Martes">Día: Martes</option>
                    <option value="Miércoles">Día: Miércoles</option>
                    <option value="Jueves">Día: Jueves</option>
                    <option value="Viernes">Día: Viernes</option>
                    <option value="Sábado">Día: Sábado</option>
                    <option value="Domingo">Día: Domingo</option>
                </select>
            </div>
            <div class="col-md-7">
                <select name="platillo_id" class="form-select border-0 bg-light" required>
                    <option value="">-- Selecciona Desayuno, Almuerzo o Cena --</option>
                    <?php if ($catalogo_res->num_rows > 0): ?>
                        <?php while ($platillo = $catalogo_res->fetch_assoc()): ?>
                            <option value="<?= $platillo['id'] ?>">
                                [<?= strtoupper($platillo['categoria']) ?>] <?= $platillo['nombre'] ?> (<?= $platillo['calorias'] ?> kcal)
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-add w-100">+ Añadir</button>
            </div>
        </form>
    </div>

    <!-- FILTROS COMPLETOS (DÍAS + COMIDAS) -->
    <div class="d-flex justify-content-between align-items-center mb-3 px-2 flex-wrap gap-2">
        <span class="fw-bold text-success text-uppercase small"><i class="bi bi-funnel me-1"></i> Comidas Planificadas</span>
        <form method="GET" class="d-flex gap-2">
            <select name="dia" class="form-select form-select-sm border-0 bg-white shadow-sm" onchange="this.form.submit()">
                <option value="">Todos los días</option>
                <option value="Lunes" <?= $filtro_dia == 'Lunes' ? 'selected' : '' ?>>Lunes</option>
                <option value="Martes" <?= $filtro_dia == 'Martes' ? 'selected' : '' ?>>Martes</option>
                <option value="Miércoles" <?= $filtro_dia == 'Miércoles' ? 'selected' : '' ?>>Miércoles</option>
                <option value="Jueves" <?= $filtro_dia == 'Jueves' ? 'selected' : '' ?>>Jueves</option>
                <option value="Viernes" <?= $filtro_dia == 'Viernes' ? 'selected' : '' ?>>Viernes</option>
                <option value="Sábado" <?= $filtro_dia == 'Sábado' ? 'selected' : '' ?>>Sábado</option>
                <option value="Domingo" <?= $filtro_dia == 'Domingo' ? 'selected' : '' ?>>Domingo</option>
            </select>
            <select name="categoria" class="form-select form-select-sm border-0 bg-white shadow-sm" onchange="this.form.submit()">
                <option value="">Todas las comidas</option>
                <option value="Desayuno" <?= $filtro_categoria == 'Desayuno' ? 'selected' : '' ?>>Desayuno</option>
                <option value="Almuerzo" <?= $filtro_categoria == 'Almuerzo' ? 'selected' : '' ?>>Almuerzo</option>
                <option value="Cena" <?= $filtro_categoria == 'Cena' ? 'selected' : '' ?>>Cena</option>
            </select>
        </form>
    </div>

    <!-- LISTADO DE PLATILLOS -->
    <div class="menu-list">
        <?php if ($cantidad_platillos > 0): ?>
            <?php foreach ($platillos_menu as $row): ?>
                <?php 
                    $img = !empty($row['imagen']) ? $row['imagen'] : 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=300&auto=format&fit=crop';
                    $costo_platillo = 0;
                    foreach (explode(',', $row['ingredientes']) as $ing) {
                        if (!empty(trim($ing))) {
                            $costo_platillo += obtenerPrecioCR($ing, $precios_cr);
                        }
                    }
                ?>
                <div class="menu-item">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <img src="<?= $img ?>" class="food-img" alt="<?= $row['platillo'] ?>">
                        </div>
                        <div class="col">
                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                <span class="badge bg-success text-white fw-bold px-2 py-1 rounded-pill" style="font-size: 0.75rem;"><?= $row['dia'] ?></span>
                                <span class="badge bg-warning-subtle text-dark fw-bold px-2 py-1 rounded-pill" style="font-size: 0.75rem; border: 1px solid #ffe082;">
                                    ☀️ <?= strtoupper($row['categoria']) ?>
                                </span>
                                <span class="badge bg-primary-subtle text-primary fw-bold px-2 py-1 rounded-pill" style="font-size: 0.75rem;">
                                    Costo est.: ₡<?= number_format($costo_platillo, 0, ',', '.') ?>
                                </span>
                            </div>
                            <h5 class="item-title mb-1"><?= $row['platillo'] ?></h5>
                            <p class="item-ingredients mb-0"><?= $row['ingredientes'] ?></p>
                        </div>
                        <div class="col-auto text-end">
                            <div class="item-value"><?= $row['calorias'] ?> <span class="fs-6 fw-normal text-muted">kcal</span></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-journal-x fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted">No hay comidas agregadas. Selecciona un día y una opción arriba para comenzar.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL AUTOMÁTICO DE LISTA DE COMPRAS CON PRECIOS CANASTA BÁSICA CR -->
<div class="modal fade" id="modalCompras" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-success text-white rounded-top-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-cart4 me-2"></i>Lista de Compras y Precios Canasta Básica CR</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <?php if (!empty($lista_ingredientes)): ?>
                    <p class="text-muted small mb-3">
                        Desglose automático de ingredientes con precios de referencia en colones (₡) según la Canasta Básica y Ferias del Agricultor en Costa Rica:
                    </p>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tablaComprasCR">
                            <thead class="table-light">
                                <tr>
                                    <th>Listo</th>
                                    <th>Ingrediente</th>
                                    <th class="text-center">Porciones</th>
                                    <th class="text-end">Precio Unit.</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lista_ingredientes as $ingrediente => $datos): ?>
                                    <tr>
                                        <td style="width: 40px;">
                                            <input class="form-check-input" type="checkbox">
                                        </td>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($ingrediente) ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-success-subtle text-success rounded-pill">x<?= $datos['cantidad'] ?></span>
                                        </td>
                                        <td class="text-end text-muted small">₡<?= number_format($datos['precio_unitario'], 0, ',', '.') ?></td>
                                        <td class="text-end fw-bold text-dark">₡<?= number_format($datos['subtotal'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="4" class="text-end fw-bold text-uppercase">Presupuesto Total Estimado (CR):</td>
                                    <td class="text-end fw-bold fs-5 text-success">₡<?= number_format($presupuesto_total_cr, 0, ',', '.') ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted my-3">Agrega platillos a tu menú semanal para generar automáticamente los ingredientes y su presupuesto en colones.</p>
                <?php endif; ?>
            </div>
            <div class="modal-footer border-0 d-flex justify-content-between">
                <?php if (!empty($lista_ingredientes)): ?>
                    <button type="button" class="btn btn-success rounded-pill px-4" onclick="copiarListaWhatsApp()">
                        <i class="bi bi-whatsapp me-1"></i> Copiar para WhatsApp
                    </button>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
function copiarListaWhatsApp() {
    let texto = "🥗 *Lista de Compras Healthy Living (CR)*\n\n";
    <?php foreach ($lista_ingredientes as $ingrediente => $datos): ?>
        texto += "• <?= addslashes($ingrediente) ?> (x<?= $datos['cantidad'] ?>): ₡<?= number_format($datos['subtotal'], 0, ',', '.') ?>\n";
    <?php endforeach; ?>
    texto += "\n💰 *Presupuesto Total Estimado:* ₡<?= number_format($presupuesto_total_cr, 0, ',', '.') ?>";
    
    navigator.clipboard.writeText(texto).then(() => {
        alert("¡Lista de compras copiada! Ya puedes pegarla en WhatsApp o en tus notas.");
    });
}
</script>

<?php include 'includes/footer.php'; ?>