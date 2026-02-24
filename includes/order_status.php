<?php
// Advances order statuses based on how long they've been in their current status.
function advanceOrderStatuses(PDO $pdo): void
{
    // PAID -> PROCESSING after 2 minutes in PAID.
    $stmt = $pdo->prepare("UPDATE orders SET status = 'PROCESSING' WHERE status = 'PAID' AND TIMESTAMPDIFF(SECOND, status_updated_at, NOW()) >= 120");
    $stmt->execute();

    // PROCESSING -> SHIPPED after 2 minutes in PROCESSING.
    $stmt = $pdo->prepare("UPDATE orders SET status = 'SHIPPED' WHERE status = 'PROCESSING' AND TIMESTAMPDIFF(SECOND, status_updated_at, NOW()) >= 120");
    $stmt->execute();
}