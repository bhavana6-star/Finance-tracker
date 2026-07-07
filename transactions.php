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

// Handle Add Transaction
if (isset($_POST['add_transaction'])) {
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
    header("Location: transactions.php");
    exit();
}

// Handle Edit Transaction
if (isset($_POST['edit_transaction'])) {
    $stmt = $pdo->prepare("
        UPDATE transactions 
        SET category_id = ?, amount = ?, description = ?, transaction_date = ?, type = ?
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([
        $_POST['category_id'] ?: null,
        $_POST['amount'],
        $_POST['description'],
        $_POST['transaction_date'],
        $_POST['type'],
        $_POST['transaction_id'],
        $user_id
    ]);
    header("Location: transactions.php");
    exit();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete'], $user_id]);
    header("Location: transactions.php");
    exit();
}

// Get filter parameters
$month = $_GET['month'] ?? date('Y-m');
$type = $_GET['type'] ?? 'all';
$category = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT t.*, c.name as category_name, c.color 
          FROM transactions t
          LEFT JOIN categories c ON t.category_id = c.id
          WHERE t.user_id = ? AND DATE_FORMAT(t.transaction_date, '%Y-%m') = ?";
$params = [$user_id, $month];

if ($type != 'all') {
    $query .= " AND t.type = ?";
    $params[] = $type;
}

if ($category != 'all') {
    $query .= " AND t.category_id = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $query .= " AND (t.description LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY t.transaction_date DESC, t.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Calculate totals
$total_income = 0;
$total_expense = 0;
foreach ($transactions as $t) {
    if ($t['type'] == 'income') {
        $total_income += $t['amount'];
    } else {
        $total_expense += $t['amount'];
    }
}
$net_total = $total_income - $total_expense;

// Get categories for dropdown
$cat_stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY type, name");
$cat_stmt->execute([$user_id]);
$categories = $cat_stmt->fetchAll();

// Get all months with transactions for timeline
$timeline_stmt = $pdo->prepare("
    SELECT DISTINCT DATE_FORMAT(transaction_date, '%Y-%m') as month
    FROM transactions
    WHERE user_id = ?
    ORDER BY month DESC
");
$timeline_stmt->execute([$user_id]);
$available_months = $timeline_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - Expense Tracker</title>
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

        /* Glass morphism navbar */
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

        .nav-links a:last-child:hover {
            background: #c53030;
        }

        /* Welcome section */
        .welcome-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-text h1 {
            font-size: 2rem;
            color: #2d3748;
            margin-bottom: 0.5rem;
        }

        .welcome-text p {
            color: #4a5568;
        }

        .add-btn {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(72, 187, 120, 0.4);
        }

        /* Stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .stat-card.income {
            border-left: 5px solid #48bb78;
        }

        .stat-card.expense {
            border-left: 5px solid #f56565;
        }

        .stat-card.net {
            border-left: 5px solid #667eea;
        }

        .stat-label {
            color: #718096;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
        }

        .stat-value.income { color: #48bb78; }
        .stat-value.expense { color: #f56565; }
        .stat-value.net { color: #667eea; }

        /* Filters section */
        .filters-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .filter-header h3 {
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .clear-filters {
            color: #667eea;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .filter-group {
            position: relative;
        }

        .filter-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .filter-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Transactions table */
        .transactions-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            overflow: hidden;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 1rem 0.5rem;
            color: #4a5568;
            font-weight: 600;
            border-bottom: 2px solid #e2e8f0;
        }

        td {
            padding: 1rem 0.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .category-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            color: white;
            font-size: 0.9rem;
        }

        .type-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
        }

        .type-income {
            background: rgba(72, 187, 120, 0.1);
            color: #48bb78;
        }

        .type-expense {
            background: rgba(245, 101, 101, 0.1);
            color: #f56565;
        }

        .amount-income {
            color: #48bb78;
            font-weight: 600;
        }

        .amount-expense {
            color: #f56565;
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .edit-btn, .delete-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .edit-btn {
            background: #667eea;
            color: white;
        }

        .edit-btn:hover {
            background: #5a67d8;
            transform: translateY(-2px);
        }

        .delete-btn {
            background: #f56565;
            color: white;
        }

        .delete-btn:hover {
            background: #c53030;
            transform: translateY(-2px);
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-header h3 {
            color: #2d3748;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #a0aec0;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            color: #4a5568;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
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
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .modal-footer {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .modal-footer button {
            flex: 1;
            padding: 0.8rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .save-btn {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
        }

        .cancel-btn {
            background: #e2e8f0;
            color: #4a5568;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #a0aec0;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .navbar {
                flex-direction: column;
                gap: 1rem;
            }
            
            .welcome-section {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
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
                <a href="transactions.php" class="active">Transactions</a>
                <a href="reports.php">Reports</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>

        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-text">
                <h1>📋 Transaction Management</h1>
                <p>Track and manage all your financial activities</p>
            </div>
            <button class="add-btn pulse" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Add New Transaction
            </button>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card income">
                <div class="stat-label">Total Income</div>
                <div class="stat-value income"><?php echo $currency_symbol; ?><?php echo number_format($total_income, 2); ?></div>
            </div>
            <div class="stat-card expense">
                <div class="stat-label">Total Expenses</div>
                <div class="stat-value expense"><?php echo $currency_symbol; ?><?php echo number_format($total_expense, 2); ?></div>
            </div>
            <div class="stat-card net">
                <div class="stat-label">Net Balance</div>
                <div class="stat-value net"><?php echo $currency_symbol; ?><?php echo number_format($net_total, 2); ?></div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-section">
            <div class="filter-header">
                <h3><i class="fas fa-filter"></i> Filter Transactions</h3>
                <a href="transactions.php" class="clear-filters">Clear all filters</a>
            </div>
            <form method="GET" class="filter-grid">
                <div class="filter-group">
                    <i class="fas fa-calendar"></i>
                    <select name="month">
                        <?php foreach($available_months as $m): ?>
                            <option value="<?php echo $m['month']; ?>" <?php echo $month == $m['month'] ? 'selected' : ''; ?>>
                                <?php echo date('F Y', strtotime($m['month'].'-01')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <i class="fas fa-tag"></i>
                    <select name="type">
                        <option value="all" <?php echo $type == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="income" <?php echo $type == 'income' ? 'selected' : ''; ?>>Income Only</option>
                        <option value="expense" <?php echo $type == 'expense' ? 'selected' : ''; ?>>Expenses Only</option>
                    </select>
                </div>
                <div class="filter-group">
                    <i class="fas fa-layer-group"></i>
                    <select name="category">
                        <option value="all">All Categories</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo $cat['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <button type="submit" class="filter-btn">Apply Filters</button>
            </form>
        </div>

        <!-- Transactions Table -->
        <div class="transactions-card">
            <?php if(empty($transactions)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox fa-4x"></i>
                    <h3>No transactions found</h3>
                    <p>Add your first transaction to get started</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($transactions as $t): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($t['transaction_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($t['description'] ?: '-'); ?></td>
                                    <td>
                                        <?php if($t['category_name']): ?>
                                            <span class="category-badge" style="background: <?php echo $t['color']; ?>">
                                                <?php echo $t['category_name']; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="category-badge" style="background: #a0aec0;">Uncategorized</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="type-badge <?php echo $t['type'] == 'income' ? 'type-income' : 'type-expense'; ?>">
                                            <?php echo ucfirst($t['type']); ?>
                                        </span>
                                    </td>
                                    <td class="<?php echo $t['type'] == 'income' ? 'amount-income' : 'amount-expense'; ?>">
                                        <?php echo $t['type'] == 'income' ? '+' : '-'; ?><?php echo $currency_symbol; ?><?php echo number_format($t['amount'], 2); ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="edit-btn" onclick="openEditModal(<?php echo $t['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?delete=<?php echo $t['id']; ?>&month=<?php echo $month; ?>&type=<?php echo $type; ?>&category=<?php echo $category; ?>&search=<?php echo $search; ?>" 
                                               class="delete-btn" 
                                               onclick="return confirm('Delete this transaction?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Transaction Modal -->
    <div class="modal" id="addModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> Add Transaction</h3>
                <button class="close-btn" onclick="closeAddModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Amount (<?php echo $currency_symbol; ?>)</label>
                    <input type="number" step="0.01" name="amount" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" id="addType" required>
                        <option value="expense">Expense</option>
                        <option value="income">Income</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" id="addCategory" required>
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
                <div class="modal-footer">
                    <button type="submit" name="add_transaction" class="save-btn">Save Transaction</button>
                    <button type="button" class="cancel-btn" onclick="closeAddModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Transaction Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Transaction</h3>
                <button class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST" id="editForm">
                <input type="hidden" name="transaction_id" id="edit_id">
                <div class="form-group">
                    <label>Amount (<?php echo $currency_symbol; ?>)</label>
                    <input type="number" step="0.01" name="amount" id="edit_amount" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" id="edit_type" required>
                        <option value="expense">Expense</option>
                        <option value="income">Income</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" id="edit_category" required>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" data-type="<?php echo $cat['type']; ?>">
                                <?php echo $cat['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" id="edit_description">
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="transaction_date" id="edit_date" required>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="edit_transaction" class="save-btn">Update</button>
                    <button type="button" class="cancel-btn" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Filter categories based on type in add modal
        document.getElementById('addType')?.addEventListener('change', function() {
            let type = this.value;
            let options = document.getElementById('addCategory').options;
            
            for(let i = 0; i < options.length; i++) {
                if(options[i].value === '') continue;
                let optionType = options[i].getAttribute('data-type');
                options[i].style.display = (optionType === type) ? '' : 'none';
            }
        });

        // Filter categories based on type in edit modal
        document.getElementById('edit_type')?.addEventListener('change', function() {
            let type = this.value;
            let options = document.getElementById('edit_category').options;
            
            for(let i = 0; i < options.length; i++) {
                let optionType = options[i].getAttribute('data-type');
                options[i].style.display = (optionType === type) ? '' : 'none';
            }
        });

        // Modal functions
        function openAddModal() {
            document.getElementById('addModal').classList.add('active');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function openEditModal(id) {
            // Fetch transaction data via AJAX
            fetch('get_transaction.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_id').value = data.id;
                    document.getElementById('edit_amount').value = data.amount;
                    document.getElementById('edit_type').value = data.type;
                    document.getElementById('edit_category').value = data.category_id || '';
                    document.getElementById('edit_description').value = data.description || '';
                    document.getElementById('edit_date').value = data.transaction_date;
                    
                    // Trigger change to filter categories
                    document.getElementById('edit_type').dispatchEvent(new Event('change'));
                    
                    document.getElementById('editModal').classList.add('active');
                });
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>