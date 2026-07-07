<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's currency preference
$currency_stmt = $pdo->prepare("SELECT currency FROM users WHERE id = ?");
$currency_stmt->execute([$user_id]);
$user_currency = $currency_stmt->fetchColumn() ?: 'USD';

$currency_symbols = [
    'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥',
    'INR' => '₹', 'CAD' => 'C$', 'AUD' => 'A$', 'CNY' => '¥'
];
$currency_symbol = $currency_symbols[$user_currency] ?? '$';

// Get report parameters
$report_type = $_GET['type'] ?? 'monthly';
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Set date range based on report type
switch($report_type) {
    case 'monthly':
        $start_date = "$year-$month-01";
        $end_date = date('Y-m-t', strtotime($start_date));
        $period_label = date('F Y', strtotime($start_date));
        break;
    case 'yearly':
        $start_date = "$year-01-01";
        $end_date = "$year-12-31";
        $period_label = "Year $year";
        break;
    case 'custom':
        // Use custom dates from form
        $period_label = "$start_date to $end_date";
        break;
}

// Get summary data
$summary_stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense,
        COUNT(*) as transaction_count
    FROM transactions
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
");
$summary_stmt->execute([$user_id, $start_date, $end_date]);
$summary = $summary_stmt->fetch();

$balance = $summary['total_income'] - $summary['total_expense'];
$savings_rate = $summary['total_income'] > 0 ? round(($balance / $summary['total_income']) * 100, 1) : 0;

// Get daily data for line chart
$daily_stmt = $pdo->prepare("
    SELECT 
        transaction_date,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
    FROM transactions
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
    GROUP BY transaction_date
    ORDER BY transaction_date
");
$daily_stmt->execute([$user_id, $start_date, $end_date]);
$daily_data = $daily_stmt->fetchAll();

// Get category breakdown
$category_stmt = $pdo->prepare("
    SELECT 
        c.name,
        c.color,
        SUM(t.amount) as total,
        COUNT(*) as count
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.type = 'expense' AND t.transaction_date BETWEEN ? AND ?
    GROUP BY c.id
    ORDER BY total DESC
");
$category_stmt->execute([$user_id, $start_date, $end_date]);
$category_data = $category_stmt->fetchAll();

// Get monthly comparison (for yearly view)
$monthly_stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(transaction_date, '%M') as month_name,
        MONTH(transaction_date) as month_num,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
    FROM transactions
    WHERE user_id = ? AND YEAR(transaction_date) = ?
    GROUP BY MONTH(transaction_date)
    ORDER BY month_num
");
$monthly_stmt->execute([$user_id, $year]);
$monthly_comparison = $monthly_stmt->fetchAll();

// Get top transactions
$top_stmt = $pdo->prepare("
    SELECT t.*, c.name as category_name, c.color
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.transaction_date BETWEEN ? AND ?
    ORDER BY t.amount DESC
    LIMIT 10
");
$top_stmt->execute([$user_id, $start_date, $end_date]);
$top_transactions = $top_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Expense Tracker</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', system-ui, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1rem 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-links {
            display: flex;
            gap: 1rem;
        }

        .nav-links a {
            text-decoration: none;
            padding: 0.7rem 1.5rem;
            border-radius: 50px;
            transition: all 0.3s ease;
            font-weight: 500;
            color: #4a5568;
        }

        .nav-links a:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-2px);
        }

        .nav-links a.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .nav-links a:last-child {
            background: #f56565;
            color: white;
        }

        /* Report Controls */
        .report-controls {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .report-header h2 {
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .report-type-selector {
            display: flex;
            gap: 0.5rem;
        }

        .type-btn {
            padding: 0.7rem 1.5rem;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #e2e8f0;
            color: #4a5568;
        }

        .type-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .filter-group {
            position: relative;
        }

        .filter-group label {
            display: block;
            color: #4a5568;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
            font-weight: 500;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .apply-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            height: fit-content;
        }

        .apply-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        /* Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .summary-card:hover {
            transform: translateY(-5px);
        }

        .summary-card.income { border-left: 5px solid #48bb78; }
        .summary-card.expense { border-left: 5px solid #f56565; }
        .summary-card.balance { border-left: 5px solid #667eea; }
        .summary-card.rate { border-left: 5px solid #ed8936; }

        .summary-label {
            color: #718096;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .summary-value {
            font-size: 2rem;
            font-weight: 700;
        }

        .summary-value.income { color: #48bb78; }
        .summary-value.expense { color: #f56565; }
        .summary-value.balance { color: #667eea; }
        .summary-value.rate { color: #ed8936; }

        .summary-sub {
            color: #718096;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .chart-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .chart-card h3 {
            color: #2d3748;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* Monthly Comparison */
        .comparison-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .comparison-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .comparison-table th {
            text-align: left;
            padding: 1rem 0.5rem;
            color: #4a5568;
            border-bottom: 2px solid #e2e8f0;
        }

        .comparison-table td {
            padding: 0.8rem 0.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px;
        }

        /* Top Transactions */
        .transactions-list {
            margin-top: 1rem;
        }

        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 12px;
            margin-bottom: 0.5rem;
        }

        .transaction-info h4 {
            color: #2d3748;
            margin-bottom: 0.3rem;
        }

        .transaction-info small {
            color: #718096;
        }

        .transaction-amount {
            font-weight: 700;
        }

        .transaction-amount.income { color: #48bb78; }
        .transaction-amount.expense { color: #f56565; }

        /* Export Buttons */
        .export-section {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }

        .export-btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .export-btn.pdf {
            background: #f56565;
            color: white;
        }

        .export-btn.csv {
            background: #48bb78;
            color: white;
        }

        .export-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        @media (max-width: 1024px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 1rem;
            }
            
            .report-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .summary-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Navigation -->
        <nav class="navbar">
            <div class="logo">💰 ExpenseTracker</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="transactions.php">Transactions</a>
                <a href="reports.php" class="active">Reports</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>

        <!-- Report Controls -->
        <div class="report-controls">
            <div class="report-header">
                <h2><i class="fas fa-chart-pie"></i> Financial Reports - <?php echo $period_label; ?></h2>
                <div class="report-type-selector">
                    <button class="type-btn <?php echo $report_type == 'monthly' ? 'active' : ''; ?>" onclick="changeReportType('monthly')">Monthly</button>
                    <button class="type-btn <?php echo $report_type == 'yearly' ? 'active' : ''; ?>" onclick="changeReportType('yearly')">Yearly</button>
                    <button class="type-btn <?php echo $report_type == 'custom' ? 'active' : ''; ?>" onclick="changeReportType('custom')">Custom Range</button>
                </div>
            </div>

            <form method="GET" class="filter-form" id="reportForm">
                <input type="hidden" name="type" id="reportType" value="<?php echo $report_type; ?>">
                
                <div id="monthlyFields" style="display: <?php echo $report_type == 'monthly' ? 'block' : 'none'; ?>;">
                    <div class="filter-group">
                        <label>Month</label>
                        <input type="month" name="month" value="<?php echo "$year-$month"; ?>">
                    </div>
                </div>

                <div id="yearlyFields" style="display: <?php echo $report_type == 'yearly' ? 'block' : 'none'; ?>;">
                    <div class="filter-group">
                        <label>Year</label>
                        <select name="year">
                            <?php for($y = date('Y'); $y >= 2020; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div id="customFields" style="display: <?php echo $report_type == 'custom' ? 'block' : 'none'; ?>;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="filter-group">
                            <label>Start Date</label>
                            <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="filter-group">
                            <label>End Date</label>
                            <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" class="apply-btn">Generate Report</button>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="summary-grid">
            <div class="summary-card income">
                <div class="summary-label">Total Income</div>
                <div class="summary-value income"><?php echo $currency_symbol; ?><?php echo number_format($summary['total_income'], 2); ?></div>
                <div class="summary-sub">For selected period</div>
            </div>
            <div class="summary-card expense">
                <div class="summary-label">Total Expenses</div>
                <div class="summary-value expense"><?php echo $currency_symbol; ?><?php echo number_format($summary['total_expense'], 2); ?></div>
                <div class="summary-sub">For selected period</div>
            </div>
            <div class="summary-card balance">
                <div class="summary-label">Net Balance</div>
                <div class="summary-value balance"><?php echo $currency_symbol; ?><?php echo number_format($balance, 2); ?></div>
                <div class="summary-sub">Income - Expenses</div>
            </div>
            <div class="summary-card rate">
                <div class="summary-label">Savings Rate</div>
                <div class="summary-value rate"><?php echo $savings_rate; ?>%</div>
                <div class="summary-sub">Of income saved</div>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-grid">
            <!-- Daily/Period Chart -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-line"></i> Daily Overview</h3>
                <div class="chart-container">
                    <canvas id="dailyChart"></canvas>
                </div>
            </div>

            <!-- Category Pie Chart -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie"></i> Spending by Category</h3>
                <div class="chart-container">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Monthly Comparison (for yearly view) -->
        <?php if($report_type == 'yearly'): ?>
        <div class="comparison-card">
            <h3><i class="fas fa-chart-bar"></i> Monthly Comparison - <?php echo $year; ?></h3>
            <table class="comparison-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Income</th>
                        <th>Expenses</th>
                        <th>Net</th>
                        <th>Savings Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    for($i = 1; $i <= 12; $i++): 
                        $found = false;
                        foreach($monthly_comparison as $m):
                            if($m['month_num'] == $i):
                                $found = true;
                                $month_net = $m['income'] - $m['expense'];
                                $month_rate = $m['income'] > 0 ? round(($month_net / $m['income']) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td><strong><?php echo $month_names[$i-1]; ?></strong></td>
                            <td><?php echo $currency_symbol; ?><?php echo number_format($m['income'], 2); ?></td>
                            <td><?php echo $currency_symbol; ?><?php echo number_format($m['expense'], 2); ?></td>
                            <td style="color: <?php echo $month_net >= 0 ? '#48bb78' : '#f56565'; ?>">
                                <?php echo $currency_symbol; ?><?php echo number_format($month_net, 2); ?>
                            </td>
                            <td>
                                <?php echo $month_rate; ?>%
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $month_rate; ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                    <?php 
                            endif;
                        endforeach;
                        if(!$found):
                    ?>
                        <tr>
                            <td><strong><?php echo $month_names[$i-1]; ?></strong></td>
                            <td colspan="4" style="color: #a0aec0; text-align: center;">No data for this month</td>
                        </tr>
                    <?php 
                        endif;
                    endfor; 
                    ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Top Transactions -->
        <div class="comparison-card">
            <h3><i class="fas fa-star"></i> Top Transactions</h3>
            <div class="transactions-list">
                <?php foreach($top_transactions as $t): ?>
                    <div class="transaction-item">
                        <div class="transaction-info">
                            <h4><?php echo htmlspecialchars($t['description'] ?: $t['category_name']); ?></h4>
                            <small>
                                <?php echo date('M d, Y', strtotime($t['transaction_date'])); ?>
                                <?php if($t['category_name']): ?>
                                    • <span style="color: <?php echo $t['color']; ?>;"><?php echo $t['category_name']; ?></span>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div class="transaction-amount <?php echo $t['type']; ?>">
                            <?php echo $t['type'] == 'income' ? '+' : '-'; ?><?php echo $currency_symbol; ?><?php echo number_format($t['amount'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Export Buttons -->
            <div class="export-section">
                <button class="export-btn pdf" onclick="exportReport('pdf')">
                    <i class="fas fa-file-pdf"></i> Export as PDF
                </button>
                <button class="export-btn csv" onclick="exportReport('csv')">
                    <i class="fas fa-file-csv"></i> Export as CSV
                </button>
            </div>
        </div>
    </div>

    <script>
        // Change report type
        function changeReportType(type) {
            document.getElementById('reportType').value = type;
            
            // Update active buttons
            document.querySelectorAll('.type-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Show/hide fields
            document.getElementById('monthlyFields').style.display = type === 'monthly' ? 'block' : 'none';
            document.getElementById('yearlyFields').style.display = type === 'yearly' ? 'block' : 'none';
            document.getElementById('customFields').style.display = type === 'custom' ? 'block' : 'none';
        }

        // Daily Chart
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        const dailyData = <?php echo json_encode($daily_data); ?>;
        
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: dailyData.map(d => d.transaction_date),
                datasets: [
                    {
                        label: 'Income',
                        data: dailyData.map(d => d.income),
                        borderColor: '#48bb78',
                        backgroundColor: 'rgba(72, 187, 120, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Expenses',
                        data: dailyData.map(d => d.expense),
                        borderColor: '#f56565',
                        backgroundColor: 'rgba(245, 101, 101, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => '<?php echo $currency_symbol; ?>' + value
                        }
                    }
                }
            }
        });

        // Category Pie Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryData = <?php echo json_encode($category_data); ?>;
        
        if (categoryData.length > 0) {
            new Chart(categoryCtx, {
                type: 'doughnut',
                data: {
                    labels: categoryData.map(d => d.name),
                    datasets: [{
                        data: categoryData.map(d => d.total),
                        backgroundColor: categoryData.map(d => d.color),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    let value = context.raw || 0;
                                    let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    let percentage = ((value / total) * 100).toFixed(1);
                                    return `${label}: <?php echo $currency_symbol; ?>${value.toFixed(2)} (${percentage}%)`;
                                }
                            }
                        }
                    },
                    cutout: '60%'
                }
            });
        } else {
            categoryCtx.font = '14px Arial';
            categoryCtx.fillStyle = '#a0aec0';
            categoryCtx.textAlign = 'center';
            categoryCtx.fillText('No expense data for this period', 150, 150);
        }

        // Export functions
        function exportReport(format) {
            const type = document.getElementById('reportType').value;
            let params = new URLSearchParams(window.location.search);
            
            if (format === 'pdf') {
                window.location.href = 'export_pdf.php?' + params.toString();
            } else if (format === 'csv') {
                window.location.href = 'export_csv.php?' + params.toString();
            }
        }
    </script>
</body>
</html>