<?php
/**
 * StockSync API - Stock Audits
 *
 * This implements "Perform Stock Audit" exactly as the proposal's
 * use case scenario describes it:
 *
 *   1. Store Manager starts an audit
 *   2. The system lists every product with its database count
 *   3. The manager enters the physical count for each item
 *   4. The system compares the two and works out the discrepancy
 *   5. The manager reviews and saves the audit log
 *   6. The system produces the report and updates the inventory
 *
 * Actions: list, get, start, save_counts, complete, cancel, delete
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List audits ----------------------------------------
    case 'list':
        api_require_manager();

        $stmt = $conn->prepare(
            "SELECT a.*, u.name AS performed_by_name
             FROM stock_audits a
             LEFT JOIN users u ON u.id = a.performed_by
             ORDER BY a.id DESC"
        );
        $stmt->execute();
        $result = $stmt->get_result();

        $audits = [];
        while ($row = $result->fetch_assoc()) {
            $audits[] = $row;
        }
        $stmt->close();

        json_ok($audits);
        break;

    // ---- One audit with every counted line ------------------
    case 'get':
        api_require_manager();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare(
            "SELECT a.*, u.name AS performed_by_name
             FROM stock_audits a
             LEFT JOIN users u ON u.id = a.performed_by
             WHERE a.id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $audit = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$audit) {
            json_error('Audit not found.', 404);
        }

        $stmt = $conn->prepare(
            "SELECT ai.*, p.code AS product_code, p.warehouse
             FROM stock_audit_items ai
             LEFT JOIN products p ON p.id = ai.product_id
             WHERE ai.audit_id = ?
             ORDER BY ai.id ASC"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();

        $audit['items'] = $items;

        json_ok($audit);
        break;

    // ---- Start a new audit ----------------------------------
