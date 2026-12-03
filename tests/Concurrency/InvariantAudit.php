<?php

namespace Tests\Concurrency;

use PDO;

final class InvariantAudit
{
    public static function counts(PDO $pdo): array
    {
        $checks = [
            'material_balance' => "SELECT COUNT(*) FROM materials m WHERE m.current_stock < 0 OR m.current_stock <> COALESCE((SELECT SUM(IF(s.type='in',s.quantity,-s.quantity)) FROM stock_movements s WHERE s.material_id=m.id),0)",
            'movement_arithmetic' => "SELECT COUNT(*) FROM stock_movements WHERE stock_before < 0 OR stock_after < 0 OR quantity <= 0 OR stock_after <> stock_before + IF(type='in',quantity,-quantity)",
            'movement_continuity' => 'SELECT COUNT(*) FROM (SELECT stock_before, LAG(stock_after) OVER (PARTITION BY material_id ORDER BY id) previous_after FROM stock_movements) s WHERE stock_before <> COALESCE(previous_after,0)',
            'correction_reference' => 'SELECT COUNT(*) FROM stock_movements s JOIN stock_movements original ON original.id=s.reverses_id WHERE s.order_id IS NOT NULL OR original.order_id IS NOT NULL OR original.reverses_id IS NOT NULL OR s.material_id<>original.material_id OR s.type=original.type OR s.quantity<>original.quantity',
            'issue_matches_requirement' => "SELECT COUNT(*) FROM stock_movements s LEFT JOIN order_materials r ON r.order_id=s.order_id AND r.material_id=s.material_id WHERE s.order_id IS NOT NULL AND (s.type<>'out' OR s.reverses_id IS NOT NULL OR r.id IS NULL OR s.quantity<>r.quantity OR s.idempotency_key<>CONCAT('order:',s.order_id,':',s.material_id))",
            'no_premature_issue' => "SELECT COUNT(*) FROM stock_movements s JOIN orders o ON o.id=s.order_id WHERE o.status NOT IN ('ready_production','in_production','completed')",
            'production_prerequisites' => "SELECT COUNT(*) FROM orders o WHERE o.status IN ('ready_production','in_production','completed') AND ((SELECT approval_status FROM design_revisions d WHERE d.order_id=o.id ORDER BY version DESC LIMIT 1) IS NULL OR (SELECT approval_status FROM design_revisions d WHERE d.order_id=o.id ORDER BY version DESC LIMIT 1)<>'approved' OR NOT EXISTS (SELECT 1 FROM order_materials r WHERE r.order_id=o.id) OR EXISTS (SELECT 1 FROM order_materials r WHERE r.order_id=o.id AND NOT EXISTS (SELECT 1 FROM stock_movements s WHERE s.order_id=o.id AND s.material_id=r.material_id)))",
            'initial_queue' => "SELECT COUNT(*) FROM orders o WHERE ((o.status IN ('ready_production','in_production','completed')) <> EXISTS (SELECT 1 FROM production_histories h WHERE h.order_id=o.id AND h.status='waiting_queue')) OR EXISTS (SELECT 1 FROM production_histories h JOIN stock_movements s ON s.order_id=h.order_id WHERE h.order_id=o.id AND h.status='waiting_queue' AND h.user_id<>s.user_id)",
            'production_sequence' => "SELECT COUNT(*) FROM (SELECT h.status, ROW_NUMBER() OVER (PARTITION BY h.order_id ORDER BY h.id) step FROM production_histories h) p WHERE p.step<>FIELD(p.status,'waiting_queue','printing','finishing','completed')",
            'production_latest_status' => "SELECT COUNT(*) FROM orders o JOIN production_histories h ON h.id=(SELECT MAX(h2.id) FROM production_histories h2 WHERE h2.order_id=o.id) WHERE o.status<>CASE h.status WHEN 'waiting_queue' THEN 'ready_production' WHEN 'printing' THEN 'in_production' WHEN 'finishing' THEN 'in_production' WHEN 'completed' THEN 'completed' END",
            'design_versions' => 'SELECT COUNT(*) FROM (SELECT order_id FROM design_revisions GROUP BY order_id HAVING MIN(version)<>1 OR MAX(version)<>COUNT(*)) d',
            'archived_customers' => "SELECT COUNT(*) FROM customers c JOIN orders o ON o.customer_id=c.id WHERE c.deleted_at IS NOT NULL AND o.deleted_at IS NULL AND o.status NOT IN ('completed','cancelled')",
            'archived_materials' => "SELECT COUNT(*) FROM materials m WHERE m.deleted_at IS NOT NULL AND (m.current_stock<>0 OR EXISTS (SELECT 1 FROM order_materials r JOIN orders o ON o.id=r.order_id WHERE r.material_id=m.id AND o.deleted_at IS NULL AND o.status NOT IN ('completed','cancelled')))",
            'archived_orders' => "SELECT COUNT(*) FROM orders WHERE deleted_at IS NOT NULL AND status NOT IN ('completed','cancelled')",
        ];

        return array_map(static fn (string $sql): int => (int) $pdo->query($sql)->fetchColumn(), $checks);
    }
}
