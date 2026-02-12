<?php
session_start();

/* ===== DATABASE CONNECTION ===== */
$conn = mysqli_connect("localhost", "root", "", "bank_syst");
if (!$conn) {
    die("Database connection failed");
}

/* ===== LOGIN ===== */
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    if (mysqli_num_rows($check) == 1) {
        $_SESSION['user'] = $username;
        $user_data = mysqli_fetch_assoc($check);
        $_SESSION['user_id'] = $user_data['id'];
    } else {
        $error = "Invalid login details";
    }
}

/* ===== LOGOUT ===== */
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

/* ===== ADD CUSTOMER ===== */
if (isset($_POST['add_customer'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $account_type = $_POST['account_type'];

    mysqli_query($conn, "INSERT INTO customers (full_name, phone, email, address)
                         VALUES ('$name','$phone','$email','$address')");

    $customer_id = mysqli_insert_id($conn);
    $account_number = "AC" . rand(100000,999999);

    mysqli_query($conn, "INSERT INTO accounts (customer_id, account_number, account_type, balance)
                         VALUES ('$customer_id','$account_number','$account_type',0)");

    $success = "Customer created successfully. Account Number: $account_number";
}

/* ===== DEPOSIT ===== */
if (isset($_POST['deposit'])) {
    $account_number = $_POST['account_number'];
    $amount = $_POST['amount'];

    $acc = mysqli_query($conn, "SELECT * FROM accounts WHERE account_number='$account_number'");
    if (mysqli_num_rows($acc) == 1) {
        $row = mysqli_fetch_assoc($acc);
        $new_balance = $row['balance'] + $amount;

        mysqli_query($conn, "UPDATE accounts SET balance='$new_balance' WHERE account_id=".$row['account_id']);
        mysqli_query($conn, "INSERT INTO transactions (account_id, transaction_type, amount)
                             VALUES (".$row['account_id'].", 'Deposit', '$amount')");
        $success = "Deposit successful";
    } else {
        $error = "Account not found";
    }
}

/* ===== WITHDRAW ===== */
if (isset($_POST['withdraw'])) {
    $account_number = $_POST['account_number'];
    $amount = $_POST['amount'];

    $acc = mysqli_query($conn, "SELECT * FROM accounts WHERE account_number='$account_number'");
    if (mysqli_num_rows($acc) == 1) {
        $row = mysqli_fetch_assoc($acc);

        if ($row['balance'] >= $amount) {
            $new_balance = $row['balance'] - $amount;
            mysqli_query($conn, "UPDATE accounts SET balance='$new_balance' WHERE account_id=".$row['account_id']);
            mysqli_query($conn, "INSERT INTO transactions (account_id, transaction_type, amount)
                                 VALUES (".$row['account_id'].", 'Withdraw', '$amount')");
            $success = "Withdrawal successful";
        } else {
            $error = "Insufficient balance";
        }
    } else {
        $error = "Account not found";
    }
}

/* ===== FETCH DASHBOARD DATA ===== */
if (isset($_SESSION['user'])) {
    // Total Customers
    $customers_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM customers");
    $customers_data = mysqli_fetch_assoc($customers_result);
    $total_customers = $customers_data['total'];
    
    // Total Accounts
    $accounts_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM accounts");
    $accounts_data = mysqli_fetch_assoc($accounts_result);
    $total_accounts = $accounts_data['total'];
    
    // Total Balance
    $balance_result = mysqli_query($conn, "SELECT SUM(balance) as total FROM accounts");
    $balance_data = mysqli_fetch_assoc($balance_result);
    $total_balance = $balance_data['total'] ?: 0;
    
    // Recent Transactions (last 5)
    $transactions_result = mysqli_query($conn, 
        "SELECT t.*, a.account_number, c.full_name 
         FROM transactions t 
         JOIN accounts a ON t.account_id = a.account_id 
         JOIN customers c ON a.customer_id = c.customer_id 
         ORDER BY t.transaction_date DESC 
         LIMIT 5");
    
    // Recent Customers (last 5)
    $recent_customers_result = mysqli_query($conn, 
        "SELECT c.*, a.account_number 
         FROM customers c 
         LEFT JOIN accounts a ON c.customer_id = a.customer_id 
         ORDER BY c.created_at DESC 
         LIMIT 5");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Bank System</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* ===== MODERN RESET ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            min-height: 100vh;
            padding: 20px;
            color: #1e293b;
            line-height: 1.6;
        }

        /* ===== MAIN CONTAINER ===== */
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* ===== HEADER ===== */
        .main-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 25px 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .brand h1 {
            font-size: 28px;
            font-weight: 700;
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .brand-icon {
            font-size: 32px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .welcome-text {
            color: #334155;
            font-weight: 600;
            font-size: 16px;
        }

        .logout-btn {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 10px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(220, 38, 38, 0.3);
        }

        /* ===== NAVIGATION ===== */
        .nav-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            background: rgba(255, 255, 255, 0.95);
            padding: 15px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .nav-tab {
            padding: 12px 24px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .nav-tab:hover {
            border-color: #3b82f6;
            color: #3b82f6;
            transform: translateY(-2px);
        }

        .nav-tab.active {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            border-color: #3b82f6;
        }

        /* ===== CONTENT AREA ===== */
        .content-area {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 992px) {
            .content-area {
                grid-template-columns: 1fr;
            }
        }

        /* ===== DASHBOARD CARDS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            font-size: 32px;
            margin-bottom: 15px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }

        /* ===== TABLES ===== */
        .table-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .table-header h3 {
            color: #334155;
            font-size: 18px;
            font-weight: 600;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: #f8fafc;
            padding: 12px 15px;
            text-align: left;
            color: #64748b;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid #e2e8f0;
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid #f1f5f9;
            color: #475569;
        }

        .table tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-success {
            background: #dcfce7;
            color: #16a34a;
        }

        .status-pending {
            background: #fef3c7;
            color: #d97706;
        }

        /* ===== FORMS ===== */
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .form-header {
            margin-bottom: 25px;
        }

        .form-header h3 {
            color: #334155;
            font-size: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-size: 14px;
            font-weight: 500;
        }

        input, textarea, select {
            width: 100%;
            padding: 14px 16px;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            font-size: 15px;
            color: #1e293b;
            background: white;
            transition: all 0.3s ease;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        /* ===== BUTTONS ===== */
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #64748b 0%, #475569 100%);
        }

        /* ===== ALERTS ===== */
        .alert {
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .alert::before {
            font-size: 18px;
        }

        .alert-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }

        .alert-error::before {
            content: "⚠️";
        }

        .alert-success {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }

        .alert-success::before {
            content: "✅";
        }

        /* ===== LOGIN PAGE ===== */
        .login-container {
            max-width: 400px;
            margin: 100px auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* ===== UTILITY CLASSES ===== */
        .hidden {
            display: none;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .mb-4 {
            margin-bottom: 25px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .main-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
                padding: 20px;
            }
            
            .nav-tabs {
                flex-wrap: wrap;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .table-card {
                padding: 15px;
            }
            
            .table {
                font-size: 14px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .nav-tab {
                flex: 1;
                text-align: center;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!isset($_SESSION['user'])) { ?>
            <!-- ===== LOGIN PAGE ===== -->
            <div class="login-container">
                <div class="brand" style="justify-content: center; margin-bottom: 30px;">
                    <span class="brand-icon">🏦</span>
                    <h1>Bank System</h1>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="form-card" style="box-shadow: none; padding: 0;">
                    <form method="POST">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" placeholder="Enter your username" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" placeholder="Enter your password" required>
                        </div>
                        <button type="submit" name="login" class="btn">Login to Dashboard</button>
                    </form>
                </div>
            </div>
        <?php } else { ?>
            <!-- ===== DASHBOARD PAGE ===== -->
            <header class="main-header">
                <div class="brand">
                    <span class="brand-icon">🏦</span>
                    <h1>Bank Dashboard</h1>
                </div>
                <div class="user-info">
                    <div class="welcome-text">
                        Welcome, <b><?php echo $_SESSION['user']; ?></b>
                    </div>
                    <a href="?logout=1" class="logout-btn">Logout</a>
                </div>
            </header>

            <!-- Navigation Tabs -->
            <div class="nav-tabs">
                <a href="#dashboard" class="nav-tab active" onclick="showTab('dashboard')">📊 Dashboard</a>
                <a href="#add-customer" class="nav-tab" onclick="showTab('add-customer')">👤 Add Customer</a>
                <a href="#deposit" class="nav-tab" onclick="showTab('deposit')">💰 Deposit</a>
                <a href="#withdraw" class="nav-tab" onclick="showTab('withdraw')">💳 Withdraw</a>
            </div>

            <!-- Alerts -->
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- ===== DASHBOARD TAB ===== -->
            <div id="dashboard" class="tab-content">
                <!-- Stats Cards -->
                <div class="stats-grid mb-4">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-value"><?php echo $total_customers; ?></div>
                        <div class="stat-label">Total Customers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">🏦</div>
                        <div class="stat-value"><?php echo $total_accounts; ?></div>
                        <div class="stat-label">Total Accounts</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-value">$<?php echo number_format($total_balance, 2); ?></div>
                        <div class="stat-label">Total Balance</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">📈</div>
                        <div class="stat-value"><?php echo mysqli_num_rows($transactions_result); ?></div>
                        <div class="stat-label">Recent Transactions</div>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="table-card">
                    <div class="table-header">
                        <h3>📋 Recent Transactions</h3>
                        <span class="text-muted">Last 5 transactions</span>
                    </div>
                    <?php if (mysqli_num_rows($transactions_result) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Account</th>
                                    <th>Customer</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($transaction = mysqli_fetch_assoc($transactions_result)): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($transaction['transaction_date'])); ?></td>
                                        <td><?php echo $transaction['account_number']; ?></td>
                                        <td><?php echo $transaction['full_name']; ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $transaction['transaction_type'] == 'Deposit' ? 'status-success' : 'status-pending'; ?>">
                                                <?php echo $transaction['transaction_type']; ?>
                                            </span>
                                        </td>
                                        <td><strong>$<?php echo number_format($transaction['amount'], 2); ?></strong></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="text-center" style="padding: 40px; color: #64748b;">
                            <p>No transactions found</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Customers -->
                <div class="table-card">
                    <div class="table-header">
                        <h3>👥 Recent Customers</h3>
                        <span class="text-muted">Last 5 customers</span>
                    </div>
                    <?php if (mysqli_num_rows($recent_customers_result) > 0): ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Account No.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($customer = mysqli_fetch_assoc($recent_customers_result)): ?>
                                    <tr>
                                        <td><strong><?php echo $customer['full_name']; ?></strong></td>
                                        <td><?php echo $customer['phone']; ?></td>
                                        <td><?php echo $customer['email']; ?></td>
                                        <td><?php echo $customer['account_number']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="text-center" style="padding: 40px; color: #64748b;">
                            <p>No customers found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ===== ADD CUSTOMER TAB ===== -->
            <div id="add-customer" class="tab-content hidden">
                <div class="form-card">
                    <div class="form-header">
                        <h3>👤 Add New Customer</h3>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" placeholder="John Doe" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" placeholder="+1234567890" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" placeholder="john@example.com">
                        </div>
                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" placeholder="Enter full address"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Account Type</label>
                            <select name="account_type">
                                <option>Savings</option>
                                <option>Current</option>
                            </select>
                        </div>
                        <button type="submit" name="add_customer" class="btn">Create Account</button>
                    </form>
                </div>
            </div>

            <!-- ===== DEPOSIT TAB ===== -->
            <div id="deposit" class="tab-content hidden">
                <div class="form-card">
                    <div class="form-header">
                        <h3>💰 Deposit Funds</h3>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label>Account Number</label>
                            <input type="text" name="account_number" placeholder="AC123456" required>
                        </div>
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" name="amount" placeholder="0.00" min="0" step="0.01" required>
                        </div>
                        <button type="submit" name="deposit" class="btn">Deposit Now</button>
                    </form>
                </div>
            </div>

            <!-- ===== WITHDRAW TAB ===== -->
            <div id="withdraw" class="tab-content hidden">
                <div class="form-card">
                    <div class="form-header">
                        <h3>💳 Withdraw Funds</h3>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label>Account Number</label>
                            <input type="text" name="account_number" placeholder="AC123456" required>
                        </div>
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" name="amount" placeholder="0.00" min="0" step="0.01" required>
                        </div>
                        <button type="submit" name="withdraw" class="btn">Withdraw Now</button>
                    </form>
                </div>
            </div>
        <?php } ?>
    </div>

    <script>
        // Tab Navigation
        function showTab(tabId) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.add('hidden');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.nav-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabId).classList.remove('hidden');
            
            // Add active class to clicked tab
            event.target.classList.add('active');
            
            // Prevent default link behavior
            event.preventDefault();
        }

        // Set default tab to dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // Only run if user is logged in
            if (document.querySelector('.nav-tabs')) {
                showTab('dashboard');
            }
        });
    </script>
</body>
</html>