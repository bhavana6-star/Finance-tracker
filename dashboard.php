<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get user's currency preference (default USD)
$currency_stmt = $pdo->prepare("SELECT currency FROM users WHERE id = ?");
$currency_stmt->execute([$user_id]);
$user_currency = $currency_stmt->fetchColumn();
if (!$user_currency) {
    $user_currency = 'USD';
}

// Currency symbols array
$currency_symbols = [
    'USD' => '$',
    'EUR' => '€',
    'GBP' => '£',
    'JPY' => '¥',
    'INR' => '₹',
    'CAD' => 'C$',
    'AUD' => 'A$',
    'CNY' => '¥'
];
$currency_symbol = $currency_symbols[$user_currency] ?? '$';

// Update currency preference if changed
if (isset($_POST['update_currency'])) {
    $new_currency = $_POST['currency'];
    $stmt = $pdo->prepare("UPDATE users SET currency = ? WHERE id = ?");
    $stmt->execute([$new_currency, $user_id]);
    header("Location: dashboard.php");
    exit();
}

// Get total balance
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as total_income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_expense
    FROM transactions 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$totals = $stmt->fetch();
$balance = $totals['total_income'] - $totals['total_expense'];

// Get monthly expense data for bar graph (last 6 months)
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(transaction_date, '%M') as month_name,
        DATE_FORMAT(transaction_date, '%m') as month_num,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income
    FROM transactions
    WHERE user_id = ? 
        AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY YEAR(transaction_date), MONTH(transaction_date)
    ORDER BY transaction_date ASC
");
$stmt->execute([$user_id]);
$monthly_data = $stmt->fetchAll();

// Format data for JavaScript
$months = [];
$expenses = [];
$incomes = [];

foreach ($monthly_data as $data) {
    $months[] = $data['month_name'];
    $expenses[] = $data['total_expense'];
    $incomes[] = $data['total_income'];
}

// Get category breakdown for pie chart
$stmt = $pdo->prepare("
    SELECT 
        c.name,
        c.color,
        SUM(t.amount) as total
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.type = 'expense'
    GROUP BY c.id
    ORDER BY total DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$category_data = $stmt->fetchAll();

// Get recent transactions
$stmt = $pdo->prepare("
    SELECT t.*, c.name as category_name, c.color 
    FROM transactions t
    LEFT JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.created_at DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$recent_transactions = $stmt->fetchAll();

// Get categories for dropdown
$cat_stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY type, name");
$cat_stmt->execute([$user_id]);
$categories = $cat_stmt->fetchAll();

// Handle quick add transaction
if (isset($_POST['quick_add'])) {
    $stmt = $pdo->prepare("
        INSERT INTO transactions (user_id, category_id, amount, description, transaction_date, type)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $user_id,
        $_POST['category_id'] ?: null,
        $_POST['amount'],
        $_POST['description'],
        $_POST['transaction_date'],
        $_POST['type']
    ]);
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Expense Tracker</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        /* Main container with glass morphism */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo span {
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
        }

        .nav-links {
            display: flex;
            gap: 1rem;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 0.7rem 1.5rem;
            border-radius: 50px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-links a:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .nav-links a:last-child {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* Main content */
        .content {
            padding: 2rem;
        }

        /* Welcome section with currency selector */
        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 1.5rem;
            border-radius: 20px;
        }

        .welcome-text h1 {
            font-size: 2rem;
            color: #2d3748;
            margin-bottom: 0.5rem;
        }

        .welcome-text p {
            color: #4a5568;
            font-size: 1.1rem;
        }

        .currency-selector {
            background: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .currency-selector select {
            border: none;
            font-size: 1.1rem;
            font-weight: 600;
            color: #4a5568;
            outline: none;
            cursor: pointer;
            padding: 0.5rem 2rem 0.5rem 1rem;
            background: transparent;
        }

        /* Stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1.8rem;
            border-radius: 20px;
            color: white;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card:nth-child(2) {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-card:nth-child(3) {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stat-card:nth-child(4) {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-trend {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Charts grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .chart-card h3 {
            color: #2d3748;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-card h3 i {
            color: #667eea;
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* Quick add and transactions */
        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 1.5rem;
        }

        .quick-add-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .quick-add-card h3 {
            color: #2d3748;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            color: #4a5568;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f7fafc;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .btn-add {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        /* Transactions list */
        .transactions-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .transactions-card h3 {
            color: #2d3748;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .transaction-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .transaction-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.3s ease;
        }

        .transaction-item:hover {
            background: #f7fafc;
        }

        .transaction-info {
            flex: 1;
        }

        .transaction-info h4 {
            font-size: 1rem;
            margin-bottom: 0.3rem;
            color: #2d3748;
        }

        .transaction-info small {
            color: #718096;
            font-size: 0.8rem;
        }

        .category-badge {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-size: 0.7rem;
            margin-left: 0.5rem;
            color: white;
        }

        .transaction-amount {
            font-size: 1.2rem;
            font-weight: 700;
        }

        .income {
            color: #48bb78;
        }

        .expense {
            color: #f56565;
        }

        .empty-state {
            text-align: center;
            color: #a0aec0;
            padding: 3rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .bottom-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 1rem;
            }
            
            .welcome-section {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Navigation -->
        <nav class="navbar">
            <div class="logo">
                📊 ExpenseTracker
                <span></span>
            </div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="transactions.php">Transactions</a>
                <a href="reports.php">Reports</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>

        <div class="content">
            <!-- Welcome Section with Currency -->
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($username); ?>! 👋</h1>
                    <p>Here's what's happening with your finances today.</p>
                </div>
                <div class="currency-selector">
                    <form method="POST">
                        <select name="currency" onchange="this.form.submit()">
                            <option value="USD" <?php echo $user_currency == 'USD' ? 'selected' : ''; ?>>USD ($)</option>
                            <option value="EUR" <?php echo $user_currency == 'EUR' ? 'selected' : ''; ?>>EUR (€)</option>
                            <option value="GBP" <?php echo $user_currency == 'GBP' ? 'selected' : ''; ?>>GBP (£)</option>
                            <option value="INR" <?php echo $user_currency == 'INR' ? 'selected' : ''; ?>>INR (₹)</option>
                            <option value="JPY" <?php echo $user_currency == 'JPY' ? 'selected' : ''; ?>>JPY (¥)</option>
                            <option value="CAD" <?php echo $user_currency == 'CAD' ? 'selected' : ''; ?>>CAD (C$)</option>
                            <option value="AUD" <?php echo $user_currency == 'AUD' ? 'selected' : ''; ?>>AUD (A$)</option>
                            <option value="CNY" <?php echo $user_currency == 'CNY' ? 'selected' : ''; ?>>CNY (¥)</option>
                        </select>
                        <input type="hidden" name="update_currency" value="1">
                    </form>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Balance</div>
                    <div class="stat-value"><?php echo $currency_symbol; ?><?php echo number_format($balance, 2); ?></div>
                    <div class="stat-trend">Current balance</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Income</div>
                    <div class="stat-value"><?php echo $currency_symbol; ?><?php echo number_format($totals['total_income'], 2); ?></div>
                    <div class="stat-trend">↑ Lifetime earnings</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Expenses</div>
                    <div class="stat-value"><?php echo $currency_symbol; ?><?php echo number_format($totals['total_expense'], 2); ?></div>
                    <div class="stat-trend">↓ Total spent</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Savings Rate</div>
                    <div class="stat-value">
                        <?php 
                        $savings_rate = $totals['total_income'] > 0 ? 
                            round(($balance / $totals['total_income']) * 100, 1) : 0;
                        echo $savings_rate; ?>%
                    </div>
                    <div class="stat-trend">of income saved</div>
                </div>
            </div>

            <!-- Charts -->
            <div class="charts-grid">
                <!-- Bar Graph -->
                <div class="chart-card">
                    <h3>
                        <span>📊 Monthly Expenses & Income</span>
                    </h3>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>

                <!-- Pie Chart -->
                <div class="chart-card">
                    <h3>
                        <span>🥧 Spending by Category</span>
                    </h3>
                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Bottom Section -->
            <div class="bottom-grid">
                <!-- Quick Add Form -->
                <div class="quick-add-card">
                    <h3>➕ Quick Add Transaction</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Amount (<?php echo $currency_symbol; ?>)</label>
                            <input type="number" step="0.01" name="amount" placeholder="0.00" required>
                        </div>

                        <div class="form-group">
                            <label>Type</label>
                            <select name="type" id="typeSelect" required>
                                <option value="expense">Expense</option>
                                <option value="income">Income</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Category</label>
                            <select name="category_id" id="categorySelect" required>
                                <option value="">Select Category</option>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" data-type="<?php echo $cat['type']; ?>">
                                        <?php echo $cat['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <input type="text" name="description" placeholder="What was this for?">
                        </div>

                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="transaction_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <button type="submit" name="quick_add" class="btn-add">Add Transaction</button>
                    </form>
                </div>

                <!-- Recent Transactions -->
                <div class="transactions-card">
                    <h3>📋 Recent Transactions</h3>
                    <div class="transaction-list">
                        <?php if(empty($recent_transactions)): ?>
                            <div class="empty-state">
                                No transactions yet.<br>
                                Add your first transaction using the form.
                            </div>
                        <?php else: ?>
                            <?php foreach($recent_transactions as $t): ?>
                                <div class="transaction-item">
                                    <div class="transaction-info">
                                        <h4>
                                            <?php echo htmlspecialchars($t['description'] ?: $t['category_name']); ?>
                                            <?php if($t['category_name']): ?>
                                                <span class="category-badge" style="background: <?php echo $t['color']; ?>">
                                                    <?php echo $t['category_name']; ?>
                                                </span>
                                            <?php endif; ?>
                                        </h4>
                                        <small><?php echo date('M d, Y', strtotime($t['transaction_date'])); ?></small>
                                    </div>
                                    <div class="transaction-amount <?php echo $t['type']; ?>">
                                        <?php echo $t['type'] == 'income' ? '+' : '-'; ?><?php echo $currency_symbol; ?><?php echo number_format($t['amount'], 2); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Filter categories based on transaction type
        document.getElementById('typeSelect').addEventListener('change', function() {
            let type = this.value;
            let options = document.getElementById('categorySelect').options;
            
            for(let i = 0; i < options.length; i++) {
                if(options[i].value === '') continue;
                let optionType = options[i].getAttribute('data-type');
                options[i].style.display = (optionType === type) ? '' : 'none';
            }
        });

        // Monthly Bar Chart
        const ctx1 = document.getElementById('monthlyChart').getContext('2d');
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($months ?: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun']); ?>,
                datasets: [
                    {
                        label: 'Income',
                        data: <?php echo json_encode($incomes ?: [0, 0, 0, 0, 0, 0]); ?>,
                        backgroundColor: 'rgba(72, 187, 120, 0.7)',
                        borderColor: '#48bb78',
                        borderWidth: 2,
                        borderRadius: 8,
                    },
                    {
                        label: 'Expenses',
                        data: <?php echo json_encode($expenses ?: [0, 0, 0, 0, 0, 0]); ?>,
                        backgroundColor: 'rgba(245, 101, 101, 0.7)',
                        borderColor: '#f56565',
                        borderWidth: 2,
                        borderRadius: 8,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: { size: 12 }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '<?php echo $currency_symbol; ?>' + value;
                            }
                        }
                    }
                }
            }
        });

        // Category Pie Chart
        const ctx2 = document.getElementById('categoryChart').getContext('2d');
        const categoryData = <?php echo json_encode($category_data ?: []); ?>;
        
        if (categoryData.length > 0) {
            new Chart(ctx2, {
                type: 'doughnut',
                data: {
                    labels: categoryData.map(d => d.name),
                    datasets: [{
                        data: categoryData.map(d => d.total),
                        backgroundColor: categoryData.map(d => d.color),
                        borderWidth: 0,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                font: { size: 11 }
                            }
                        },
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
            ctx2.font = '14px Arial';
            ctx2.fillStyle = '#a0aec0';
            ctx2.textAlign = 'center';
            ctx2.fillText('No expense data available', 150, 150);
        }

        // Trigger change on page load
        window.onload = function() {
            document.getElementById('typeSelect').dispatchEvent(new Event('change'));
        }
    </script>
</body>
</html>