<?php
require_once '../config/database.php';
checkAuth('admin');

$page_title = 'Reports & Analytics';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Reports']
];

// Get date range filters
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Today
$report_type = $_GET['report_type'] ?? 'overview';

try {
    // Overall statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_tickets,
            SUM(CASE WHEN status IN ('submitted', 'pending') THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN status = 'on_hold' THEN 1 ELSE 0 END) as on_hold,
            SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent,
            SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high
        FROM tickets 
        WHERE created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $overview = $stmt->fetch();
    
    // Category breakdown
    $stmt = $conn->prepare("
        SELECT 
            category,
            COUNT(*) as total,
            SUM(CASE WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed,
            AVG(CASE WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') THEN TIMESTAMPDIFF(HOUR, created_at, updated_at) ELSE NULL END) as avg_resolution_hours
        FROM tickets 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY category 
        ORDER BY total DESC
    ");
    $stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $categories = $stmt->fetchAll();
    
    // Staff performance
    $stmt = $conn->prepare("
        SELECT 
            u.name as staff_name,
            COUNT(t.id) as total_assigned,
            SUM(CASE WHEN t.status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN t.status IN ('assigned', 'in_progress') THEN 1 ELSE 0 END) as active,
            AVG(CASE WHEN t.status IN ('resolved', 'completed', 'confirmed', 'closed') THEN TIMESTAMPDIFF(HOUR, t.created_at, t.updated_at) ELSE NULL END) as avg_resolution_hours
        FROM users u
        LEFT JOIN tickets t ON u.id = t.assigned_to AND t.created_at BETWEEN ? AND ?
        WHERE u.role = 'staff' AND u.status = 'active'
        GROUP BY u.id, u.name
        ORDER BY total_assigned DESC
    ");
    $stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
    $staff_performance = $stmt->fetchAll();
    
    // Daily ticket trends (last 30 days)
    $stmt = $conn->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as tickets_created,
            SUM(CASE WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as tickets_completed
        FROM tickets 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date DESC
        LIMIT 30
    ");
    $stmt->execute();
    $daily_trends = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Error loading report data";
}

include '../includes/header.php';
?>

<style>
    .report-filters {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        align-items: end;
    }

    .form-group label {
        color: var(--color-text);
        font-weight: 500;
        margin-bottom: 0.5rem;
        display: block;
    }

    .form-control, .form-select {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        color: var(--color-text);
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
    }

    .form-control:focus, .form-select:focus {
        outline: none;
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }

    .stats-overview {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
    }

    .stat-card.primary::before { background: var(--color-primary); }
    .stat-card.warning::before { background: var(--color-warning); }
    .stat-card.success::before { background: var(--color-success); }
    .stat-card.info::before { background: var(--color-primary); }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-lg);
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .stat-number.primary { color: var(--color-primary); }
    .stat-number.warning { color: var(--color-warning); }
    .stat-number.success { color: var(--color-success); }
    .stat-number.info { color: var(--color-primary); }

    .stat-label {
        color: var(--color-text-muted);
        font-weight: 500;
        font-size: 0.9rem;
    }

    .report-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        margin-bottom: 2rem;
    }

    .report-header {
        padding: 1.5rem 2rem 1rem;
        border-bottom: 1px solid var(--color-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .report-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--color-text);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .export-btn {
        background: var(--color-success);
        color: white;
        border: none;
        border-radius: 8px;
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .export-btn:hover {
        background: #059669;
        transform: translateY(-1px);
    }

    .report-body {
        padding: 2rem;
    }

    .table {
        margin: 0;
    }

    .table th {
        background: var(--color-bg);
        border: none;
        padding: 1rem;
        font-weight: 600;
        color: var(--color-text);
        font-size: 0.9rem;
    }

    .table td {
        border: none;
        padding: 1rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--color-border);
    }

    .table tbody tr:hover {
        background: var(--color-bg);
    }

    .progress-bar-container {
        background: var(--color-border);
        border-radius: 10px;
        height: 8px;
        overflow: hidden;
        margin: 0.25rem 0;
    }

    .progress-bar {
        height: 100%;
        background: linear-gradient(90deg, var(--color-primary), var(--color-accent));
        border-radius: 10px;
        transition: width 0.3s ease;
    }

    .chart-container {
        height: 300px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--color-bg);
        border-radius: 12px;
        color: var(--color-text-muted);
        margin: 1rem 0;
    }

    @media (max-width: 768px) {
        .filter-grid {
            grid-template-columns: 1fr;
        }

        .stats-overview {
            grid-template-columns: repeat(2, 1fr);
        }

        .report-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }

        .report-body {
            padding: 1rem;
        }

        .table th, .table td {
            padding: 0.75rem 0.5rem;
            font-size: 0.85rem;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Reports & Analytics</h1>
        <p class="text-muted mb-0">System performance insights and detailed reports</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-tachometer-alt me-2"></i>
        Dashboard
    </a>
</div>

<!-- Report Filters -->
<div class="report-filters">
    <form method="GET" class="filter-grid">
        <div class="form-group">
            <label for="start_date">Start Date</label>
            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
        </div>
        
        <div class="form-group">
            <label for="end_date">End Date</label>
            <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
        </div>
        
        <div class="form-group">
            <label for="report_type">Report Type</label>
            <select class="form-select" id="report_type" name="report_type">
                <option value="overview" <?php echo $report_type === 'overview' ? 'selected' : ''; ?>>Overview</option>
                <option value="detailed" <?php echo $report_type === 'detailed' ? 'selected' : ''; ?>>Detailed</option>
                <option value="performance" <?php echo $report_type === 'performance' ? 'selected' : ''; ?>>Performance</option>
            </select>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary w-100">
                <i class="fas fa-chart-line me-2"></i>
                Generate Report
            </button>
        </div>
    </form>
</div>

<!-- Overview Statistics -->
<div class="stats-overview">
    <div class="stat-card primary">
        <div class="stat-number primary"><?php echo $overview['total_tickets']; ?></div>
        <div class="stat-label">Total Tickets</div>
    </div>
    <div class="stat-card success">
        <div class="stat-number success"><?php echo $overview['completed']; ?></div>
        <div class="stat-label">Completed</div>
    </div>
    <div class="stat-card warning">
        <div class="stat-number warning"><?php echo $overview['pending'] + $overview['assigned']; ?></div>
        <div class="stat-label">Pending/New</div>
    </div>
    <div class="stat-card info">
        <div class="stat-number info"><?php echo $overview['in_progress']; ?></div>
        <div class="stat-label">In Progress</div>
    </div>
    <div class="stat-card">
        <div class="stat-number primary"><?php echo $overview['urgent'] + $overview['high']; ?></div>
        <div class="stat-label">High Priority</div>
    </div>
    <div class="stat-card">
        <div class="stat-number success">
            <?php echo $overview['total_tickets'] > 0 ? round(($overview['completed'] / $overview['total_tickets']) * 100, 1) : 0; ?>%
        </div>
        <div class="stat-label">Resolution Rate</div>
    </div>
</div>

<!-- Category Performance -->
<div class="report-card">
    <div class="report-header">
        <h3 class="report-title">
            <i class="fas fa-chart-pie"></i>
            Category Performance
        </h3>
        <button class="export-btn" onclick="exportReport('categories')">
            <i class="fas fa-download me-1"></i>
            Export
        </button>
    </div>
    <div class="report-body">
        <?php if (empty($categories)): ?>
            <div class="text-center py-4 text-muted">
                <i class="fas fa-chart-pie fa-3x mb-3"></i>
                <p>No data available for the selected period</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Total Tickets</th>
                            <th>Completed</th>
                            <th>Success Rate</th>
                            <th>Avg Resolution Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($category['category']); ?></strong>
                                </td>
                                <td><?php echo $category['total']; ?></td>
                                <td><?php echo $category['completed']; ?></td>
                                <td>
                                    <?php 
                                    $success_rate = $category['total'] > 0 ? ($category['completed'] / $category['total']) * 100 : 0;
                                    ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <span><?php echo round($success_rate, 1); ?>%</span>
                                        <div class="progress-bar-container flex-grow-1">
                                            <div class="progress-bar" style="width: <?php echo $success_rate; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    if ($category['avg_resolution_hours']) {
                                        $hours = round($category['avg_resolution_hours'], 1);
                                        if ($hours < 24) {
                                            echo $hours . ' hours';
                                        } else {
                                            echo round($hours / 24, 1) . ' days';
                                        }
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Staff Performance -->
<div class="report-card">
    <div class="report-header">
        <h3 class="report-title">
            <i class="fas fa-users"></i>
            Staff Performance
        </h3>
        <button class="export-btn" onclick="exportReport('staff')">
            <i class="fas fa-download me-1"></i>
            Export
        </button>
    </div>
    <div class="report-body">
        <?php if (empty($staff_performance)): ?>
            <div class="text-center py-4 text-muted">
                <i class="fas fa-users fa-3x mb-3"></i>
                <p>No staff performance data available</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Staff Member</th>
                            <th>Assigned</th>
                            <th>Completed</th>
                            <th>Active</th>
                            <th>Completion Rate</th>
                            <th>Avg Resolution</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_performance as $staff): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($staff['staff_name']); ?></strong>
                                </td>
                                <td><?php echo $staff['total_assigned']; ?></td>
                                <td>
                                    <span class="badge bg-success"><?php echo $staff['completed']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-warning"><?php echo $staff['active']; ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $completion_rate = $staff['total_assigned'] > 0 ? ($staff['completed'] / $staff['total_assigned']) * 100 : 0;
                                    ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <span><?php echo round($completion_rate, 1); ?>%</span>
                                        <div class="progress-bar-container flex-grow-1">
                                            <div class="progress-bar" style="width: <?php echo $completion_rate; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    if ($staff['avg_resolution_hours']) {
                                        $hours = round($staff['avg_resolution_hours'], 1);
                                        if ($hours < 24) {
                                            echo $hours . ' hours';
                                        } else {
                                            echo round($hours / 24, 1) . ' days';
                                        }
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Daily Trends -->
<div class="report-card">
    <div class="report-header">
        <h3 class="report-title">
            <i class="fas fa-chart-line"></i>
            Daily Trends (Last 30 Days)
        </h3>
        <button class="export-btn" onclick="exportReport('trends')">
            <i class="fas fa-download me-1"></i>
            Export
        </button>
    </div>
    <div class="report-body">
        <?php if (empty($daily_trends)): ?>
            <div class="text-center py-4 text-muted">
                <i class="fas fa-chart-line fa-3x mb-3"></i>
                <p>No trend data available</p>
            </div>
        <?php else: ?>
            <div class="chart-container">
                <i class="fas fa-chart-line fa-3x"></i>
                <div class="ms-3">
                    <h5>Chart Visualization</h5>
                    <p class="mb-0">Chart integration can be added with Chart.js or similar library</p>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Tickets Created</th>
                            <th>Tickets Completed</th>
                            <th>Net Change</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($daily_trends, 0, 10) as $trend): ?>
                            <tr>
                                <td><?php echo date('M j, Y', strtotime($trend['date'])); ?></td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $trend['tickets_created']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?php echo $trend['tickets_completed']; ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $net = $trend['tickets_created'] - $trend['tickets_completed'];
                                    $badge_class = $net > 0 ? 'bg-warning' : ($net < 0 ? 'bg-success' : 'bg-secondary');
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $net > 0 ? '+' : ''; ?><?php echo $net; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function exportReport(type) {
        const startDate = document.getElementById('start_date').value;
        const endDate = document.getElementById('end_date').value;
        
        const url = `export-report.php?type=${type}&start_date=${startDate}&end_date=${endDate}`;
        window.open(url, '_blank');
    }

    // Auto-submit form when dates change
    document.getElementById('start_date').addEventListener('change', function() {
        if (this.value && document.getElementById('end_date').value) {
            this.form.submit();
        }
    });

    document.getElementById('end_date').addEventListener('change', function() {
        if (this.value && document.getElementById('start_date').value) {
            this.form.submit();
        }
    });
</script>

<?php include '../includes/footer.php'; ?> 