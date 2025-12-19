<?php
require_once '../config.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$conn = getConnection();

// Get summary statistics
$stmt = $conn->query("SELECT COUNT(*) as total FROM orders");
$total_orders = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status = 'Completed'");
$total_revenue = $stmt->fetch()['total'] ?? 0;

$stmt = $conn->query("SELECT COUNT(*) as total FROM products");
$total_products = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'buyer'");
$total_customers = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MCC Store</title>
    <link rel="stylesheet" href="../assets/style.css">
    <!-- Integrating Chart.js v4.4.1 - Third-party data visualization library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        /* Additional styles for chart containers */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        
        .chart-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 2rem;
        }
        
        .chart-title {
            font-size: 1.25rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            letter-spacing: -0.01em;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
        }
        
        .full-width-chart {
            grid-column: 1 / -1;
        }
        
        @media (max-width: 768px) {
            .chart-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="nav">
                <a href="../index.php" class="logo">MCC Store</a>
                <div class="nav-links">
                    <a href="../shop.php" class="nav-link">Shop</a>
                    <a href="dashboard.php" class="nav-link active">Dashboard</a>
                    <a href="../sell.php" class="nav-link">Add Product</a>
                    <a href="../admin_orders.php" class="nav-link">All Orders</a>
                    <a href="../logout.php" class="btn-secondary">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="section-title" style="margin-bottom: 2rem;">Analytics Dashboard</h1>
            
            <!-- Summary Statistics -->
            <div class="dashboard-grid">
                <div class="stat-card">
                    <div class="stat-value">$<?php echo number_format($total_revenue, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_orders; ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_products; ?></div>
                    <div class="stat-label">Products</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_customers; ?></div>
                    <div class="stat-label">Customers</div>
                </div>
            </div>

            <!-- Chart.js Data Visualization Components -->
            <div class="chart-grid">
                <!-- Sales Over Time Line Chart -->
                <div class="chart-card full-width-chart">
                    <h2 class="chart-title">📈 Sales Trend (Last 30 Days)</h2>
                    <div class="chart-container">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>

                <!-- Order Status Doughnut Chart -->
                <div class="chart-card">
                    <h2 class="chart-title">📊 Order Status Distribution</h2>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

                <!-- Top Products Bar Chart -->
                <div class="chart-card">
                    <h2 class="chart-title">🏆 Top Selling Products</h2>
                    <div class="chart-container">
                        <canvas id="productsChart"></canvas>
                    </div>
                </div>

                <!-- Monthly Revenue Bar Chart -->
                <div class="chart-card">
                    <h2 class="chart-title">💰 Monthly Revenue (This Year)</h2>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <!-- Payment Methods Pie Chart -->
                <div class="chart-card">
                    <h2 class="chart-title">💳 Payment Methods</h2>
                    <div class="chart-container">
                        <canvas id="paymentChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <div class="footer-bottom">
                <p>&copy; 2025 MCC Store. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        
        // Dark theme color palette
        const chartColors = {
            primary: '#ffffff',
            secondary: '#a1a1a1',
            success: '#22c55e',
            warning: '#eab308',
            info: '#3b82f6',
            purple: '#a855f7',
            red: '#ef4444',
            orange: '#f97316',
            teal: '#14b8a6',
            pink: '#ec4899'
        };

        // Global Chart.js defaults for dark theme
        Chart.defaults.color = chartColors.secondary;
        Chart.defaults.borderColor = '#2a2a2a';
        Chart.defaults.font.family = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto';

        // Component 1: Sales Over Time Line Chart
        async function initSalesChart() {
            const response = await fetch('analytics_api.php?action=sales_over_time');
            const data = await response.json();
            
            const labels = data.map(item => {
                const date = new Date(item.date);
                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            });
            const values = data.map(item => parseFloat(item.total));

            const ctx = document.getElementById('salesChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Daily Sales',
                        data: values,
                        borderColor: chartColors.success,
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: chartColors.success,
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            labels: { color: chartColors.primary }
                        },
                        tooltip: {
                            callbacks: {
                                label: (context) => `Sales: $${context.parsed.y.toFixed(2)}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (value) => '$' + value
                            },
                            grid: { color: 'rgba(42, 42, 42, 0.5)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // Component 2: Order Status Doughnut Chart
        async function initStatusChart() {
            const response = await fetch('analytics_api.php?action=order_status');
            const data = await response.json();
            
            const labels = data.map(item => item.status);
            const values = data.map(item => parseInt(item.count));
            const colors = {
                'Pending': chartColors.warning,
                'Approved': chartColors.info,
                'Shipped': chartColors.purple,
                'Completed': chartColors.success
            };

            const ctx = document.getElementById('statusChart').getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        backgroundColor: labels.map(label => colors[label]),
                        borderWidth: 2,
                        borderColor: '#1a1a1a'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: chartColors.primary, padding: 15 }
                        }
                    }
                }
            });
        }

        // Component 3: Top Products Bar Chart
        async function initProductsChart() {
            const response = await fetch('analytics_api.php?action=top_products');
            const data = await response.json();
            
            const labels = data.map(item => item.name);
            const values = data.map(item => parseInt(item.total_sold));

            const ctx = document.getElementById('productsChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Units Sold',
                        data: values,
                        backgroundColor: chartColors.info,
                        borderColor: chartColors.info,
                        borderWidth: 0,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 },
                            grid: { color: 'rgba(42, 42, 42, 0.5)' }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                maxRotation: 45,
                                minRotation: 45
                            }
                        }
                    }
                }
            });
        }

        // Component 4: Monthly Revenue Bar Chart
        async function initRevenueChart() {
            const response = await fetch('analytics_api.php?action=revenue_by_month');
            const data = await response.json();
            
            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                               'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const labels = data.map(item => monthNames[item.month - 1]);
            const values = data.map(item => parseFloat(item.revenue));

            const ctx = document.getElementById('revenueChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Revenue',
                        data: values,
                        backgroundColor: chartColors.teal,
                        borderColor: chartColors.teal,
                        borderWidth: 0,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (context) => `Revenue: $${context.parsed.y.toFixed(2)}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (value) => '$' + value
                            },
                            grid: { color: 'rgba(42, 42, 42, 0.5)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // Component 5: Payment Methods Pie Chart
        async function initPaymentChart() {
            const response = await fetch('analytics_api.php?action=payment_methods');
            const data = await response.json();
            
            const labels = data.map(item => item.payment_method);
            const values = data.map(item => parseInt(item.count));

            const ctx = document.getElementById('paymentChart').getContext('2d');
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        backgroundColor: [chartColors.pink, chartColors.orange],
                        borderWidth: 2,
                        borderColor: '#1a1a1a'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: chartColors.primary, padding: 15 }
                        }
                    }
                }
            });
        }

        // Initialize all charts when page loads
        document.addEventListener('DOMContentLoaded', () => {
            initSalesChart();
            initStatusChart();
            initProductsChart();
            initRevenueChart();
            initPaymentChart();
        });
    </script>
</body>
</html>
