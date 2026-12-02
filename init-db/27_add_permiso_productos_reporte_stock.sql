-- Permiso para el reporte de stock (Productos::reporteStock): todos los productos
-- con su stock disponible, vencido y valor a precio de compra. Asignado a Admin.
INSERT INTO `permisos` (`controller`, `action`, `descripcion`, `created`, `modified`)
SELECT 'Productos', 'reporteStock', 'Reporte de stock de productos', NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `permisos` WHERE `controller` = 'Productos' AND `action` = 'reporteStock'
);

INSERT INTO `roles_permisos` (`rol_id`, `permiso_id`)
SELECT 1, p.id
FROM `permisos` p
WHERE p.`controller` = 'Productos' AND p.`action` = 'reporteStock'
  AND NOT EXISTS (
      SELECT 1 FROM `roles_permisos` rp
      WHERE rp.`rol_id` = 1 AND rp.`permiso_id` = p.id
  );
