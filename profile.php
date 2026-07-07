<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user's currency preference
$currency_stmt = $pdo->prepare("SELECT currency FROM users WHERE id = ?");
$currency_stmt->execute([$user_id]);
$user_currency = $currency_stmt->fetchColumn() ?: 'USD';

$currency_symbols = [
    'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥',
    'INR' => '₹', 'CAD' => 'C$', 'AUD' => 'A$', 'CNY' => '¥'
];
$currency_symbol = $currency_symbols[$user_currency] ?? '$';

// Handle profile update
if (isset($_POST['update_profile'])) {
    $email = trim($_POST['email']);
    
    $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
    if($stmt->execute([$email, $user_id])) {
        $message = "Email updated successfully!";
        $message_type = "success";
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if(password_verify($current, $user['password'])) {
        if($new === $confirm) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if($stmt->execute([$hash, $user_id])) {
                $message = "Password changed successfully!";
                $message_type = "success";
            }
        } else {
            $message = "New passwords do not match!";
            $message_type = "error";
        }
    } else {
        $message = "Current password is incorrect!";
        $message_type = "error";
    }
}

// Handle add category
if (isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $color = $_POST['color'];
    
    $stmt = $pdo->prepare("INSERT INTO categories (user_id, name, type, color) VALUES (?, ?, ?, ?)");
    if($stmt->execute([$user_id, $name, $type, $color])) {
        $message = "Category added successfully!";
        $message_type = "success";
    }
}

// Handle edit category
if (isset($_POST['edit_category'])) {
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $color = $_POST['color'];
    $cat_id = $_POST['category_id'];
    
    $stmt = $pdo->prepare("UPDATE categories SET name = ?, type = ?, color = ? WHERE id = ? AND user_id = ?");
    if($stmt->execute([$name, $type, $color, $cat_id, $user_id])) {
        $message = "Category updated successfully!";
        $message_type = "success";
    }
}

// Handle delete category
if (isset($_GET['delete_category'])) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['delete_category'], $user_id]);
    header("Location: profile.php?deleted=1");
    exit();
}

// Get all categories
$cat_stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY type, name");
$cat_stmt->execute([$user_id]);
$categories = $cat_stmt->fetchAll();

// Get category statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_categories,
        SUM(CASE WHEN type = 'income' THEN 1 ELSE 0 END) as income_cats,
        SUM(CASE WHEN type = 'expense' THEN 1 ELSE 0 END) as expense_cats
    FROM categories 
    WHERE user_id = ?
");
$stats_stmt->execute([$user_id]);
$cat_stats = $stats_stmt->fetch();

// Get transaction count
$trans_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transactions WHERE user_id = ?");
$trans_stmt->execute([$user_id]);
$trans_count = $trans_stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Expense Tracker</title>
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

        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        /* Stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #667eea;
        }

        .stat-label {
            color: #718096;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2d3748;
        }

        /* Message alert */
        .alert {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s ease;
        }

        .alert.success {
            border-left: 4px solid #48bb78;
            color: #48bb78;
        }

        .alert.error {
            border-left: 4px solid #f56565;
            color: #f56565;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Main grid */
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .card-header h3 {
            color: #2d3748;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header i {
            color: #667eea;
        }

        .info-item {
            margin-bottom: 1.2rem;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 12px;
        }

        .info-item label {
            display: block;
            color: #718096;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .info-item .value {
            font-size: 1.2rem;
            color: #2d3748;
            font-weight: 500;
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

        .btn {
            width: 100%;
            padding: 0.8rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(72, 187, 120, 0.4);
        }

        /* Categories section */
        .categories-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .categories-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .categories-header h3 {
            color: #2d3748;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .add-category-btn {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .add-category-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(72, 187, 120, 0.4);
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
        }

        .category-item {
            background: #f7fafc;
            border-radius: 12px;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }

        .category-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .category-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .category-color {
            width: 30px;
            height: 30px;
            border-radius: 8px;
        }

        .category-details h4 {
            color: #2d3748;
            margin-bottom: 0.2rem;
        }

        .category-type {
            font-size: 0.8rem;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
        }

        .type-income {
            background: rgba(72, 187, 120, 0.1);
            color: #48bb78;
        }

        .type-expense {
            background: rgba(245, 101, 101, 0.1);
            color: #f56565;
        }

        .category-actions {
            display: flex;
            gap: 0.5rem;
        }

        .edit-cat-btn, .delete-cat-btn {
            padding: 0.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .edit-cat-btn {
            background: #667eea;
            color: white;
        }

        .edit-cat-btn:hover {
            background: #5a67d8;
        }

        .delete-cat-btn {
            background: #f56565;
            color: white;
        }

        .delete-cat-btn:hover {
            background: #c53030;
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

        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .profile-grid {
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
    <div class="main-container">
        <!-- Navigation -->
        <nav class="navbar">
            <div class="logo">💰 ExpenseTracker</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="transactions.php">Transactions</a>
                <a href="reports.php">Reports</a>
                <a href="profile.php" class="active">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </nav>

        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-text">
                <h1>👤 Profile Settings</h1>
                <p>Manage your account and categories</p>
            </div>
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
        </div>

        <!-- Message Alert -->
        <?php if($message): ?>
            <div class="alert <?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['deleted'])): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                Category deleted successfully!
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                <div class="stat-label">Member Since</div>
                <div class="stat-value"><?php echo date('M Y', strtotime($user['created_at'])); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-tags"></i></div>
                <div class="stat-label">Total Categories</div>
                <div class="stat-value"><?php echo $cat_stats['total_categories']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-label">Income Categories</div>
                <div class="stat-value"><?php echo $cat_stats['income_cats']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-chart-bar"></i></div>
                <div class="stat-label">Expense Categories</div>
                <div class="stat-value"><?php echo $cat_stats['expense_cats']; ?></div>
            </div>
        </div>

        <!-- Profile Info Grid -->
        <div class="profile-grid">
            <!-- Account Information -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> Account Information</h3>
                </div>
                <div class="info-item">
                    <label>Username</label>
                    <div class="value"><?php echo htmlspecialchars($user['username']); ?></div>
                </div>
                <div class="info-item">
                    <label>Email</label>
                    <div class="value"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                <div class="info-item">
                    <label>Currency Preference</label>
                    <div class="value"><?php echo $user_currency; ?> (<?php echo $currency_symbol; ?>)</div>
                </div>
                <div class="info-item">
                    <label>Total Transactions</label>
                    <div class="value"><?php echo $trans_count; ?></div>
                </div>
            </div>

            <!-- Update Email -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-envelope"></i> Update Email</h3>
                </div>
                <form method="POST">
                    <div class="form-group">
                        <label>New Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Email
                    </button>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card" style="margin-bottom: 1.5rem;">
            <div class="card-header">
                <h3><i class="fas fa-lock"></i> Change Password</h3>
            </div>
            <form method="POST">
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </form>
        </div>

        <!-- Categories Section -->
        <div class="categories-section">
            <div class="categories-header">
                <h3><i class="fas fa-tags"></i> Your Categories</h3>
                <button class="add-category-btn" onclick="openAddCategoryModal()">
                    <i class="fas fa-plus"></i> Add Category
                </button>
            </div>

            <div class="categories-grid">
                <?php foreach($categories as $cat): ?>
                    <div class="category-item">
                        <div class="category-info">
                            <div class="category-color" style="background: <?php echo $cat['color']; ?>;"></div>
                            <div class="category-details">
                                <h4><?php echo htmlspecialchars($cat['name']); ?></h4>
                                <span class="category-type <?php echo $cat['type'] == 'income' ? 'type-income' : 'type-expense'; ?>">
                                    <?php echo ucfirst($cat['type']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="category-actions">
                            <button class="edit-cat-btn" onclick="openEditCategoryModal(<?php echo $cat['id']; ?>, '<?php echo $cat['name']; ?>', '<?php echo $cat['type']; ?>', '<?php echo $cat['color']; ?>')">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete_category=<?php echo $cat['id']; ?>" class="delete-cat-btn" onclick="return confirm('Delete this category? Existing transactions will become uncategorized.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div class="modal" id="addCategoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> Add New Category</h3>
                <button class="close-btn" onclick="closeAddCategoryModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="name" placeholder="e.g., Groceries" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" required>
                        <option value="expense">Expense</option>
                        <option value="income">Income</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Color</label>
                    <input type="color" name="color" value="#667eea" style="height: 50px;">
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add_category" class="save-btn">Add Category</button>
                    <button type="button" class="cancel-btn" onclick="closeAddCategoryModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal" id="editCategoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Category</h3>
                <button class="close-btn" onclick="closeEditCategoryModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="category_id" id="edit_cat_id">
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="name" id="edit_cat_name" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" id="edit_cat_type" required>
                        <option value="expense">Expense</option>
                        <option value="income">Income</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Color</label>
                    <input type="color" name="color" id="edit_cat_color" style="height: 50px;">
                </div>
                <div class="modal-footer">
                    <button type="submit" name="edit_category" class="save-btn">Update Category</button>
                    <button type="button" class="cancel-btn" onclick="closeEditCategoryModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
        function openAddCategoryModal() {
            document.getElementById('addCategoryModal').classList.add('active');
        }

        function closeAddCategoryModal() {
            document.getElementById('addCategoryModal').classList.remove('active');
        }

        function openEditCategoryModal(id, name, type, color) {
            document.getElementById('edit_cat_id').value = id;
            document.getElementById('edit_cat_name').value = name;
            document.getElementById('edit_cat_type').value = type;
            document.getElementById('edit_cat_color').value = color;
            document.getElementById('editCategoryModal').classList.add('active');
        }

        function closeEditCategoryModal() {
            document.getElementById('editCategoryModal').classList.remove('active');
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