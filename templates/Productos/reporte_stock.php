<?php
/**
 * @var \App\View\AppView $this
 * @var array $filas
 * @var array $totales
 * @var array $categorias
 * @var int $categoriaId
 * @var string $situacion
 * @var string $estado
 * @var string $busqueda
 */
$qs = array_filter([
    'categoria_id' => $categoriaId ?: null,
    'situacion' => $situacion !== 'todos' ? $situacion : null,
    'estado' => $estado !== 'activos' ? $estado : null,
    'q' => $busqueda ?: null,
]);
$situaciones = [
    'disponible' => ['Disponible', 'badge-success'],
    'bajo' => ['Stock bajo', 'badge-warning'],
    'agotado' => ['Agotado', 'badge-danger'],
];
$num = fn(float $n) => rtrim(rtrim(number_format($n, 2), '0'), '.');
?>
<?php $this->assign('title', 'Reporte de Stock'); ?>

<style>
    .reporte-stock .kpi { border-radius: .5rem; padding: .8rem 1rem; height: 100%; background: #fff; border: 1px solid #e9ecef; }
    .reporte-stock .kpi .kpi-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; }
    .reporte-stock .kpi .kpi-valor { font-size: 1.35rem; font-weight: 700; line-height: 1.2; white-space: nowrap; }
    .reporte-stock .tabla-stock th { font-size: .75rem; text-transform: uppercase; color: #6c757d; white-space: nowrap; }
    .reporte-stock .tabla-stock td { vertical-align: middle; }
    .reporte-stock .stock-num { font-size: 1.05rem; font-weight: 700; }
    @media print {
        .no-print, .main-sidebar, .main-header, .main-footer { display: none !important; }
        .content-wrapper { margin-left: 0 !important; }
        .reporte-stock .card { box-shadow: none !important; }
    }
</style>

<div class="container-fluid mt-4 mb-4 reporte-stock">
    <?= $this->Flash->render() ?>

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
        <div class="mb-2">
            <h3 class="text-info mb-0"><i class="fas fa-boxes"></i> Reporte de Stock</h3>
            <small class="text-muted">Generado el <?= date('d/m/Y H:i') ?></small>
        </div>
        <div class="no-print mb-2">
            <?= $this->Html->link('<i class="fas fa-list"></i> Productos', ['action' => 'index'], ['escape' => false, 'class' => 'btn btn-outline-secondary btn-sm']) ?>
            <button type="button" class="btn btn-outline-dark btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
            <?= $this->Html->link(
                '<i class="fas fa-file-excel"></i> Exportar Excel',
                ['action' => 'reporteStock', '?' => $qs + ['export' => 'excel']],
                ['escape' => false, 'class' => 'btn btn-success btn-sm']
            ) ?>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card mb-3 no-print">
        <div class="card-body py-2">
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'form-row align-items-end']) ?>
                <div class="col-md-3 mb-2">
                    <label class="small mb-0">Buscar</label>
                    <input type="search" name="q" value="<?= h($busqueda) ?>" class="form-control form-control-sm" placeholder="Nombre o código...">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="small mb-0">Categoría</label>
                    <select name="categoria_id" class="form-control form-control-sm">
                        <option value="">-- Todas --</option>
                        <?php foreach ($categorias as $id => $nombre): ?>
                            <option value="<?= (int) $id ?>" <?= $categoriaId === (int) $id ? 'selected' : '' ?>><?= h($nombre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small mb-0">Situación</label>
                    <select name="situacion" class="form-control form-control-sm">
                        <option value="todos" <?= $situacion === 'todos' ? 'selected' : '' ?>>Todas</option>
                        <option value="disponible" <?= $situacion === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                        <option value="bajo" <?= $situacion === 'bajo' ? 'selected' : '' ?>>Stock bajo</option>
                        <option value="agotado" <?= $situacion === 'agotado' ? 'selected' : '' ?>>Agotado</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="small mb-0">Productos</label>
                    <select name="estado" class="form-control form-control-sm">
                        <option value="activos" <?= $estado === 'activos' ? 'selected' : '' ?>>Activos</option>
                        <option value="inactivos" <?= $estado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
                        <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filtrar</button>
                    <?php if (!empty($qs)): ?>
                        <?= $this->Html->link('Limpiar', ['action' => 'reporteStock'], ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                    <?php endif; ?>
                </div>
            <?= $this->Form->end() ?>
        </div>
    </div>

    <!-- Resumen -->
    <div class="row mb-3">
        <div class="col-6 col-md mb-2">
            <div class="kpi" style="border-left: 4px solid #17a2b8;">
                <div class="kpi-label">Productos</div>
                <div class="kpi-valor"><?= (int) $totales['productos'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md mb-2">
            <div class="kpi" style="border-left: 4px solid #28a745;">
                <div class="kpi-label">Unidades disponibles</div>
                <div class="kpi-valor text-success"><?= $num($totales['disponible']) ?></div>
            </div>
        </div>
        <div class="col-6 col-md mb-2">
            <div class="kpi" style="border-left: 4px solid #ffc107;">
                <div class="kpi-label">Stock bajo</div>
                <div class="kpi-valor"><?= (int) $totales['bajos'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md mb-2">
            <div class="kpi" style="border-left: 4px solid #dc3545;">
                <div class="kpi-label">Agotados</div>
                <div class="kpi-valor text-danger"><?= (int) $totales['agotados'] ?></div>
            </div>
        </div>
        <div class="col-12 col-md mb-2">
            <div class="kpi" style="border-left: 4px solid #007bff; background: #f4f9ff;">
                <div class="kpi-label">Valor del inventario <small class="text-lowercase">(a precio de compra)</small></div>
                <div class="kpi-valor text-primary">S/ <?= number_format($totales['valor'], 2) ?></div>
            </div>
        </div>
    </div>

    <!-- Tabla -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 tabla-stock">
                    <thead class="thead-light">
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th class="text-right">Disponible</th>
                            <th class="text-right">Vencido</th>
                            <th class="text-right">Mínimo</th>
                            <th class="text-center">Situación</th>
                            <th class="text-right">P. compra</th>
                            <th class="text-right">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filas as $f): ?>
                            <?php [$textoSit, $claseSit] = $situaciones[$f['situacion']]; ?>
                            <tr class="<?= $f['situacion'] === 'agotado' ? 'table-danger' : '' ?>">
                                <td class="text-muted small text-nowrap"><?= h($f['codigo'] ?: '-') ?></td>
                                <td>
                                    <?= h($f['nombre']) ?>
                                    <?php if (!$f['activo']): ?>
                                        <span class="badge badge-secondary ml-1">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small"><?= h($f['categoria']) ?></td>
                                <td class="text-right text-nowrap">
                                    <span class="stock-num"><?= $num($f['disponible']) ?></span>
                                    <small class="text-muted"><?= h($f['unidad']) ?></small>
                                </td>
                                <td class="text-right <?= $f['vencido'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                    <?= $f['vencido'] > 0 ? $num($f['vencido']) : '—' ?>
                                </td>
                                <td class="text-right text-muted"><?= $f['minimo'] > 0 ? $num($f['minimo']) : '—' ?></td>
                                <td class="text-center"><span class="badge <?= $claseSit ?>"><?= $textoSit ?></span></td>
                                <td class="text-right text-nowrap">S/ <?= number_format($f['precio_compra'], 2) ?></td>
                                <td class="text-right text-nowrap font-weight-bold">S/ <?= number_format($f['valor'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($filas)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">No hay productos con estos filtros.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($filas)): ?>
                        <tfoot>
                            <tr class="font-weight-bold table-light">
                                <td colspan="3">TOTAL (<?= (int) $totales['productos'] ?> productos)</td>
                                <td class="text-right"><?= $num($totales['disponible']) ?></td>
                                <td class="text-right text-danger"><?= $totales['vencido'] > 0 ? $num($totales['vencido']) : '—' ?></td>
                                <td colspan="3"></td>
                                <td class="text-right text-nowrap">S/ <?= number_format($totales['valor'], 2) ?></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
        <div class="card-footer small text-muted">
            <strong>Disponible:</strong> stock en lotes no vencidos (lo que se puede vender).
            <strong>Vencido:</strong> unidades en lotes con fecha de vencimiento pasada.
            <strong>Valor:</strong> disponible × precio de compra.
        </div>
    </div>
</div>
