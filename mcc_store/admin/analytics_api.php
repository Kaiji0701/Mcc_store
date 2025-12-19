<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$conn = getConnection();
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'sales_over_time':
            // Get daily sales for the last 30 days
            $stmt = $conn->prepare("
                SELECT DATE(created_at) as date, SUM(total_amount) as total
                FROM orders
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC
            ");
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($data);
            break;

        case 'order_status':
            // Get order count by status
            $stmt = $conn->prepare("
                SELECT status, COUNT(*) as count
                FROM orders
                GROUP BY status
            ");
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($data);
            break;

        case 'top_products':
            // Get top 5 selling products
            $stmt = $conn->prepare("
                SELECT p.name, SUM(oi.quantity) as total_sold
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                GROUP BY p.id, p.name
                ORDER BY total_sold DESC
                LIMIT 5
            ");
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($data);
            break;

        case 'revenue_by_month':
            // Get monthly revenue for current year
            $stmt = $conn->prepare("
                SELECT 
                    MONTH(created_at) as month,
                    SUM(total_amount) as revenue
                FROM orders
                WHERE YEAR(created_at) = YEAR(NOW())
                GROUP BY MONTH(created_at)
                ORDER BY month ASC
            ");
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($data);
            break;

        case 'payment_methods':
            // Get order count by payment method
            $stmt = $conn->prepare("
                SELECT payment_method, COUNT(*) as count
                FROM orders
                WHERE payment_method IS NOT NULL
                GROUP BY payment_method
            ");
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($data);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
