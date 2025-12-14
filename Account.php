<?php
require_once 'conn.php';

// Handle account creation
if(isset($_GET["txt_accno"]) && isset($_GET["txt_name"])) {
    $accno = mysqli_real_escape_string($conn, $_GET["txt_accno"]);
    $name = mysqli_real_escape_string($conn, $_GET["txt_name"]);
    
    $check = mysqli_query($conn, "SELECT fldaccno FROM tblaccount WHERE fldaccno = '$accno'");
    
    if(mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO tblaccount (fldaccno, fldname) VALUES ('$accno', '$name')");
        mysqli_query($conn, "INSERT INTO ledger (fldaccno, flddesc, flddate, flddebit, fldcredit, fldbal) VALUES ('$accno', 'new account', NOW(), 0, 0, 0)");
        header("location: Account.php");
        exit();
    } else {
        $error = "Account number already exists!";
    }
}

// Handle account deletion
if(isset($_GET["delcode"])) {
    $delcode = mysqli_real_escape_string($conn, $_GET["delcode"]);
    mysqli_query($conn, "DELETE FROM ledger WHERE fldaccno = '$delcode'");
    mysqli_query($conn, "DELETE FROM tblaccount WHERE fldaccno = '$delcode'");
    header("location: Account.php");
    exit();
}

// Calculate statistics
$totalAccounts = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tblaccount"));

// Get sum of all latest balances
$totalBalance = 0;
$balanceQuery = "SELECT a.fldaccno, 
                 COALESCE((SELECT l.fldbal FROM ledger l WHERE l.fldaccno = a.fldaccno ORDER BY l.flddate DESC, l.id DESC LIMIT 1), 0) as latest_balance
                 FROM tblaccount a";
$balanceResult = mysqli_query($conn, $balanceQuery);
while($row = mysqli_fetch_assoc($balanceResult)) {
    $totalBalance += $row['latest_balance'];
}

// Count active accounts (accounts with transactions beyond 'new account')
$activeAccountsQuery = "SELECT COUNT(DISTINCT fldaccno) as active FROM ledger WHERE flddesc != 'new account'";
$activeResult = mysqli_query($conn, $activeAccountsQuery);
$activeRow = mysqli_fetch_assoc($activeResult);
$activeAccounts = $activeRow['active'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        .balance-positive { 
            color: #10b981;
            font-weight: 600;
        }
        
        .balance-negative { 
            color: #ef4444;
            font-weight: 600;
        }
        
        .table-row {
            transition: all 0.3s ease;
        }
        
        .table-row:hover {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            transform: scale(1.01);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
        }
        
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.6);
        }
        
        .input-field {
            transition: all 0.3s ease;
        }
        
        .input-field:focus {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }
        
        .icon-button {
            transition: all 0.2s ease;
        }
        
        .icon-button:hover {
            transform: scale(1.2);
        }
        
        .stats-card {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            border-left: 4px solid #667eea;
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container mx-auto px-4 py-8 max-w-7xl">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8 fade-in">
            <div>
                <h1 class="text-4xl font-bold text-white mb-2 flex items-center">
                    <i class="fas fa-university mr-4"></i>
                    Account Management
                </h1>
                <p class="text-white text-opacity-80">Manage your financial accounts</p>
            </div>
            <a href="charts.php" class="btn-primary text-white px-6 py-3 rounded-xl hover:bg-indigo-700 transition flex items-center font-semibold">
                <i class="fas fa-chart-pie mr-2"></i>Charts
            </a>
        </div>

        <!-- Stats Overview -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 fade-in">
            <div class="glass-card rounded-2xl p-6 stats-card fade-in">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white-500 text-sm font-medium uppercase">Total Accounts</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?php echo $totalAccounts; ?></h3>
                    </div>
                    <div class="bg-gradient-to-br from-blue-500 to-purple-600 w-16 h-16 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-users text-white text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 stats-card fade-in" style="animation-delay: 0.1s; border-left-color: #10b981;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white-500 text-sm font-medium uppercase">Total Balance</p>
                        <h3 class="text-3xl font-bold <?php echo $totalBalance >= 0 ? 'text-white-600' : 'text-red-600'; ?> mt-2">
                            <?php echo number_format($totalBalance, 2); ?>
                        </h3>
                    </div>
                    <div class="bg-gradient-to-br from-green-500 to-emerald-600 w-16 h-16 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-wallet text-white text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 stats-card fade-in" style="animation-delay: 0.2s; border-left-color: #f59e0b;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white-500 text-sm font-medium uppercase">Active Accounts</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?php echo $activeAccounts; ?></h3>
                    </div>
                    <div class="bg-gradient-to-br from-yellow-500 to-orange-600 w-16 h-16 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-chart-line text-white text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Account Form -->
        <div class="glass-card rounded-2xl p-8 mb-8 fade-in" style="animation-delay: 0.3s;">
            <div class="flex items-center mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-purple-600 w-12 h-12 rounded-xl flex items-center justify-center mr-4">
                    <i class="fas fa-plus text-white text-xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800">Add New Account</h2>
            </div>
            
            <?php if(isset($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                        <p class="text-red-700 font-medium"><?php echo $error; ?></p>
                    </div>
                </div>
            <?php endif; ?>
            
            <form action="Account.php" method="get" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Account Number</label>
                    <input type="text" name="txt_accno" required 
                           class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none"
                           placeholder="Enter account number">
                </div>
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Account Name</label>
                    <input type="text" name="txt_name" required 
                           class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none"
                           placeholder="Enter account name">
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="btn-success text-white px-8 py-3 rounded-xl transition flex items-center font-semibold">
                        <i class="fas fa-plus-circle mr-2"></i>Create Account
                    </button>
                </div>
            </form>
        </div>

        <!-- Accounts Table -->
        <div class="glass-card rounded-2xl overflow-hidden fade-in" style="animation-delay: 0.4s;">
            <div class="bg-gradient-to-r from-blue-500 to-purple-600 px-8 py-6">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-list mr-3"></i>
                    Accounts Directory
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-gray-50 border-b-2 border-gray-200">
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Actions</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Account No.</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Name</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <?php 
                        $result = mysqli_query($conn, "SELECT a.fldaccno, a.fldname, 
                                                      COALESCE((SELECT l.fldbal FROM ledger l WHERE l.fldaccno = a.fldaccno ORDER BY l.flddate DESC, l.id DESC LIMIT 1), 0) as balance 
                                                      FROM tblaccount a ORDER BY a.fldaccno");
                        
                        while($row = mysqli_fetch_assoc($result)){
                            $balance = $row['balance'];
                            $balanceClass = $balance >= 0 ? 'balance-positive' : 'balance-negative';
                            
                            echo "
                            <tr class=\"table-row border-b border-gray-100\">
                                <td class=\"px-8 py-5 whitespace-nowrap\">
                                    <a href=\"Account.php?delcode=".htmlspecialchars($row['fldaccno'])."\" 
                                       onclick=\"return confirm('Are you sure you want to delete this account?')\" 
                                       class=\"icon-button text-red-500 hover:text-red-700 mr-4 text-lg\">
                                        <i class=\"fas fa-trash-alt\"></i>
                                    </a>
                                    <a href=\"ledger.php?accno=".htmlspecialchars($row['fldaccno'])."\" 
                                       class=\"icon-button text-blue-500 hover:text-blue-700 text-lg\">
                                        <i class=\"fas fa-book-open\"></i>
                                    </a>
                                </td>
                                <td class=\"px-8 py-5 whitespace-nowrap\">
                                    <span class=\"px-4 py-2 bg-gray-100 rounded-lg text-sm font-bold text-gray-700\">
                                        ".htmlspecialchars($row['fldaccno'])."
                                    </span>
                                </td>
                                <td class=\"px-8 py-5 whitespace-nowrap text-gray-700 font-medium\">".htmlspecialchars($row['fldname'])."</td>
                                <td class=\"px-8 py-5 whitespace-nowrap\">
                                    <span class=\"text-lg $balanceClass\">₱ ".number_format($balance, 2)."</span>
                                </td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>