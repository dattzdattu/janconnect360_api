<?php
// ============================================================================
// Routes: Audit Events (Read-only, Procedural Core PHP)
// ============================================================================

function handle_list_audit_events()
{
    $auth = require_auth();
    require_permission($auth, 'audit.read');

    $pdo = get_db();
    $limit = get_limit_param();
    $scope_hash = hash('sha256', 'audit|' . $auth['workspace_id']);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT a.*, u.display_name AS actor_name
            FROM audit_events a
            LEFT JOIN users u ON u.workspace_id = a.workspace_id AND u.id = a.actor_user_id
            WHERE a.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if ($cursor !== null) {
        $sql .= " AND (a.created_at < ? OR (a.created_at = ? AND a.id < ?))";
        $params[] = $cursor['created_at'];
        $params[] = $cursor['created_at'];
        $params[] = $cursor['id'];
    }
    $sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT " . ($limit + 1);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $next_cursor = null;
    if (count($rows) > $limit) {
        $last = $rows[$limit - 1];
        $next_cursor = encode_cursor($last['created_at'], $last['id'], $scope_hash);
        $rows = array_slice($rows, 0, $limit);
    }

    $items = array();
    foreach ($rows as $r) {
        $items[] = array(
            'id' => $r['id'],
            'actor_user_id' => $r['actor_user_id'],
            'actor_name' => $r['actor_name'],
            'action' => $r['action'],
            'resource_type' => $r['resource_type'],
            'resource_id' => $r['resource_id'],
            'outcome' => $r['outcome'],
            'correlation_id' => $r['correlation_id'],
            'detail' => json_decode($r['detail'], true),
            'created_at' => to_iso_utc($r['created_at']),
        );
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}
