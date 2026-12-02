<?php
declare(strict_types=1);

namespace App\Controller;

class ProductosController extends AppController
{
    public function index()
    {
        $stockFiltro = (string) $this->request->getQuery('stock', 'todos');
        $searchTerm = trim((string) $this->request->getQuery('search', ''));
        $estadoFiltro = (string) $this->request->getQuery('estado', 'activos');

        $query = $this->Productos->find()
            ->contain(['CategoriasProductos', 'Proveedores'])
            ->order(['Productos.id' => 'DESC']);

        if ($estadoFiltro === 'activos') {
            $query->where(['Productos.estado' => 1]);
        } elseif ($estadoFiltro === 'inactivos') {
            $query->where(['Productos.estado' => 0]);
        }
        // 'todos' no aplica filtro

        if ($stockFiltro === 'agotado') {
            $query->where(['Productos.stock <=' => 0]);
        } elseif ($stockFiltro === 'bajo') {
            $query->where($this->stockBajoConditions('Productos'));
        } elseif ($stockFiltro === 'normal') {
            // Normal: hay stock y, o no tiene mínimo configurado, o el stock
            // actual todavía está por encima de ese mínimo.
            $query->where(['Productos.stock >' => 0])
                ->andWhere(function ($exp) {
                    return $exp->or([
                        'Productos.stock_minimo' => 0,
                        'Productos.stock >' => new \Cake\Database\Expression\IdentifierExpression('Productos.stock_minimo'),
                    ]);
                });
        }

        if ($searchTerm !== '') {
            $query->andWhere(function ($exp) use ($searchTerm) {
                return $exp->or([
                    'LOWER(Productos.nombre) LIKE' => '%' . strtolower($searchTerm) . '%',
                    'LOWER(Productos.codigo) LIKE' => '%' . strtolower($searchTerm) . '%',
                ]);
            });
        }

        $productos = $this->paginate($query);

        $stockCounts = [
            'agotado' => $this->Productos->find()->where(['stock <=' => 0])->count(),
            'bajo' => $this->Productos->find()->where($this->stockBajoConditions('Productos'))->count(),
        ];
        $stockCounts['normal'] = $this->Productos->find()->count() - $stockCounts['agotado'] - $stockCounts['bajo'];

        $this->set(compact('productos', 'stockFiltro', 'stockCounts', 'searchTerm', 'estadoFiltro'));
    }

    /**
     * Condiciones SQL para "stock bajo": tiene stock, tiene un mínimo
     * configurado (> 0) y el stock actual ya llegó a ese mínimo o menos.
     */
    private function stockBajoConditions(string $alias): array
    {
        return [
            $alias . '.stock >' => 0,
            $alias . '.stock_minimo >' => 0,
            $alias . '.stock <=' => new \Cake\Database\Expression\IdentifierExpression($alias . '.stock_minimo'),
        ];
    }

    public function add()
    {
        $producto = $this->Productos->newEmptyEntity();

        $categoriaProductoId = $this->request->getQuery('categoria_producto_id');

        if ($this->request->is('post')) {
            // El stock no se carga a mano: todo stock vive en un lote, y los lotes
            // se crean con Ingresos de Mercadería o movimientos de stock.
            $producto = $this->Productos->patchEntity($producto, $this->request->getData(), [
                'accessibleFields' => ['stock' => false],
            ]);
            $producto->stock = 0;

            if ($this->Productos->save($producto)) {
                $this->Flash->success('El producto fue guardado correctamente.');

                if (!empty($producto->categoria_producto_id)) {
                    return $this->redirect([
                        'controller' => 'CategoriasProductos',
                        'action' => 'view',
                        $producto->categoria_producto_id,
                    ]);
                }

                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error('No se pudo guardar el producto.');
        } elseif ($categoriaProductoId) {
            $producto->categoria_producto_id = (int)$categoriaProductoId;
        }

        $categorias = $this->Productos->CategoriasProductos
            ->find('list', keyField: 'id', valueField: 'nombre')
            ->where(['estado' => 1])
            ->order(['nombre' => 'ASC'])
            ->toArray();

        $proveedores = $this->Productos->Proveedores
            ->find('list', keyField: 'id', valueField: 'nombre')
            ->where(['activo' => 1])
            ->order(['nombre' => 'ASC'])
            ->toArray();

        $this->set(compact('producto', 'categorias', 'proveedores'));
         // Usar un layout diferenciado para solicitudes normales o AJAX
        if ($this->request->is('ajax')) {
            $this->viewBuilder()->setLayout('ajax');
        } else {
            $this->viewBuilder()->setLayout('default');
        }
    }

    public function edit($id = null)
    {
        $producto = $this->Productos->get($id);

        if ($this->request->is(['patch', 'post', 'put'])) {
            // El stock no se edita a mano: solo cambia por ingresos de mercadería,
            // ventas y movimientos de stock (ingreso/egreso), que dejan registro.
            $producto = $this->Productos->patchEntity($producto, $this->request->getData(), [
                'accessibleFields' => ['stock' => false],
            ]);

            if ($this->Productos->save($producto)) {
                $this->Flash->success('El producto fue actualizado correctamente.');

                if (!empty($producto->categoria_producto_id)) {
                    return $this->redirect([
                        'controller' => 'CategoriasProductos',
                        'action' => 'view',
                        $producto->categoria_producto_id,
                    ]);
                }

                return $this->redirect(['action' => 'index']);
            }

            $this->Flash->error('No se pudo actualizar el producto.');
        }

        $categorias = $this->Productos->CategoriasProductos
            ->find('list', keyField: 'id', valueField: 'nombre')
            ->where(['estado' => 1])
            ->order(['nombre' => 'ASC'])
            ->toArray();

        // Proveedores activos, más el que el producto ya tiene aunque esté desactivado,
        // para que al guardar no se pierda.
        $proveedores = $this->Productos->Proveedores
            ->find('list', keyField: 'id', valueField: 'nombre')
            ->where(['OR' => [
                'activo' => 1,
                'id' => (int)$producto->getOriginal('proveedor_id'),
            ]])
            ->order(['nombre' => 'ASC'])
            ->toArray();

        $this->set(compact('producto', 'categorias', 'proveedores'));
         // Usar un layout diferenciado para solicitudes normales o AJAX
        if ($this->request->is('ajax')) {
            $this->viewBuilder()->setLayout('ajax');
        } else {
            $this->viewBuilder()->setLayout('default');
        }
    }

    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);

        $producto = $this->Productos->get($id);
        $categoriaProductoId = $producto->categoria_producto_id;

        // Desactivación manual y directa: si el producto había sido
        // reactivado o estaba marcado por una cascada previa, esa marca ya
        // no aplica — este apagado es decisión propia del usuario, no debe
        // revivir automáticamente si luego se reactiva la categoría.
        if ($this->Productos->save(
            $this->Productos->patchEntity($producto, ['estado' => 0, 'desactivado_por_categoria' => 0])
        )) {
            $this->Flash->success('El producto fue desactivado correctamente.');
        } else {
            $this->Flash->error('No se pudo desactivar el producto.');
        }

        // Si se llegó desde la vista de una categoría, volver ahí en vez del
        // índice general, para que el usuario vea el resultado en el mismo lugar.
        $referer = $this->request->referer();
        if ($referer && str_contains($referer, '/categorias-productos/view/')) {
            return $this->redirect([
                'controller' => 'CategoriasProductos',
                'action' => 'view',
                $categoriaProductoId,
            ]);
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Reactiva un producto previamente desactivado.
     */
    public function reactivar($id = null)
    {
        $this->request->allowMethod(['post']);

        $producto = $this->Productos->get($id);
        $categoriaProductoId = $producto->categoria_producto_id;

        if ($this->Productos->save(
            $this->Productos->patchEntity($producto, ['estado' => 1, 'desactivado_por_categoria' => 0])
        )) {
            $this->Flash->success('El producto fue reactivado correctamente.');
        } else {
            $this->Flash->error('No se pudo reactivar el producto.');
        }

        $referer = $this->request->referer();
        if ($referer && str_contains($referer, '/categorias-productos/view/')) {
            return $this->redirect([
                'controller' => 'CategoriasProductos',
                'action' => 'view',
                $categoriaProductoId,
            ]);
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Reporte de stock: todos los productos con lo que aún queda disponible
     * (stock de lotes no vencidos), lo vencido y su valor a precio de compra.
     * Filtros: categoría, situación del stock, estado del producto y nombre.
     */
    public function reporteStock()
    {
        $categoriaId = (int) $this->request->getQuery('categoria_id', 0);
        $situacion = (string) $this->request->getQuery('situacion', 'todos');
        $estado = (string) $this->request->getQuery('estado', 'activos');
        $busqueda = trim((string) $this->request->getQuery('q', ''));

        $query = $this->Productos->find()
            ->contain(['CategoriasProductos'])
            ->orderBy(['CategoriasProductos.nombre' => 'ASC', 'Productos.nombre' => 'ASC']);

        if ($estado === 'activos') {
            $query->where(['Productos.estado' => 1]);
        } elseif ($estado === 'inactivos') {
            $query->where(['Productos.estado' => 0]);
        }
        if ($categoriaId > 0) {
            $query->where(['Productos.categoria_producto_id' => $categoriaId]);
        }
        if ($busqueda !== '') {
            $like = '%' . mb_strtolower($busqueda) . '%';
            $query->where(['OR' => [
                'LOWER(Productos.nombre) LIKE' => $like,
                'LOWER(Productos.codigo) LIKE' => $like,
            ]]);
        }

        $productos = $query->all()->toList();
        $vigentes = $this->fetchTable('ProductoLotes')->stockVigentePorProducto(
            array_map(fn($p) => (int) $p->id, $productos)
        );

        $filas = [];
        $totales = ['productos' => 0, 'disponible' => 0.0, 'vencido' => 0.0, 'valor' => 0.0, 'agotados' => 0, 'bajos' => 0];

        foreach ($productos as $p) {
            $disponible = $vigentes[$p->id] ?? 0.0;
            $vencido = max(0.0, round((float) $p->stock - $disponible, 2));
            $minimo = (float) $p->stock_minimo;

            if ($disponible <= 0) {
                $sit = 'agotado';
            } elseif ($minimo > 0 && $disponible <= $minimo) {
                $sit = 'bajo';
            } else {
                $sit = 'disponible';
            }

            if ($situacion !== 'todos' && $situacion !== $sit) {
                continue;
            }

            $valor = round($disponible * (float) $p->precio_compra, 2);
            $filas[] = [
                'id' => $p->id,
                'codigo' => $p->codigo,
                'nombre' => $p->nombre,
                'categoria' => $p->categorias_producto->nombre ?? '-',
                'unidad' => $p->unidad,
                'disponible' => $disponible,
                'vencido' => $vencido,
                'minimo' => $minimo,
                'precio_compra' => (float) $p->precio_compra,
                'precio' => (float) $p->precio,
                'valor' => $valor,
                'situacion' => $sit,
                'activo' => (bool) $p->estado,
            ];

            $totales['productos']++;
            $totales['disponible'] += $disponible;
            $totales['vencido'] += $vencido;
            $totales['valor'] += $valor;
            $totales['agotados'] += $sit === 'agotado' ? 1 : 0;
            $totales['bajos'] += $sit === 'bajo' ? 1 : 0;
        }

        if ($this->request->getQuery('export') === 'excel') {
            return $this->exportarReporteStockExcel($filas, $totales);
        }

        $categorias = $this->Productos->CategoriasProductos
            ->find('list', keyField: 'id', valueField: 'nombre')
            ->orderBy(['nombre' => 'ASC'])
            ->toArray();

        $this->set(compact('filas', 'totales', 'categorias', 'categoriaId', 'situacion', 'estado', 'busqueda'));
    }

    private function exportarReporteStockExcel(array $filas, array $totales)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Stock');

        $sheet->setCellValue('A1', 'Reporte de stock de productos - ' . date('d/m/Y H:i'));
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $headers = ['Código', 'Producto', 'Categoría', 'Unidad', 'Stock disponible', 'Stock vencido', 'Stock mínimo',
            'Situación', 'P. compra', 'P. venta', 'Valor (a P. compra)', 'Estado'];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:L3')->getFont()->setBold(true);
        $sheet->getStyle('A3:L3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF0DCAF0');

        $situaciones = ['disponible' => 'Disponible', 'bajo' => 'Stock bajo', 'agotado' => 'Agotado'];
        $row = 4;
        foreach ($filas as $f) {
            $sheet->fromArray([
                $f['codigo'] ?: '-', $f['nombre'], $f['categoria'], $f['unidad'],
                $f['disponible'], $f['vencido'], $f['minimo'], $situaciones[$f['situacion']],
                $f['precio_compra'], $f['precio'], $f['valor'], $f['activo'] ? 'Activo' : 'Inactivo',
            ], null, "A{$row}");
            $row++;
        }

        $sheet->fromArray(['', 'TOTAL', $totales['productos'] . ' productos', '', round($totales['disponible'], 2),
            round($totales['vencido'], 2), '', '', '', '', round($totales['valor'], 2), ''], null, "A{$row}");
        $sheet->getStyle("A{$row}:L{$row}")->getFont()->setBold(true);

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer->save($tmpFile);

        return $this->response->withFile($tmpFile, [
            'download' => true,
            'name' => 'Stock_productos_' . date('Y-m-d') . '.xlsx',
            'delete' => true,
        ])->withType('xlsx');
    }

    public function buscar()
{
    $this->request->allowMethod(['get']);

    $q = $this->request->getQuery('q');

    if (!$q) {
        return $this->response->withType('application/json')
            ->withStringBody(json_encode([]));
    }

    $productos = $this->Productos->find()
        ->where([
            'nombre LIKE' => '%' . $q . '%',
            'estado' => 1,
        ])
        ->limit(10)
        ->all();

    $data = [];

    // Para vender solo cuenta el stock de lotes no vencidos.
    $vigentes = $this->fetchTable('ProductoLotes')->stockVigentePorProducto(
        collection($productos)->extract('id')->toList()
    );

    foreach ($productos as $p) {
        $vigente = $vigentes[$p->id] ?? 0.0;
        $data[] = [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'precio' => (float)$p->precio,
            'stock' => $vigente,
            'vencido' => round((float)$p->stock - $vigente, 2),
        ];
    }

    return $this->response->withType('application/json')
        ->withStringBody(json_encode($data));
}
}