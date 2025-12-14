<?php
require_once 'conn.php';

$accno = "";
$accname = "";
$currentBalance = 0;

// Get account information
if(isset($_GET["accno"])){
    $accno_param = $conn->real_escape_string($_GET["accno"]);
    
    $stmt = $conn->prepare("SELECT fldaccno, fldname FROM tblaccount WHERE fldaccno = ?");
    $stmt->bind_param("s", $accno_param);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $accno = $row["fldaccno"];
        $accname = $row["fldname"];
        
        // Get current balance
        $balanceStmt = $conn->prepare("SELECT fldbal FROM ledger WHERE fldaccno = ? ORDER BY flddate DESC, id DESC LIMIT 1");
        $balanceStmt->bind_param("s", $accno_param);
        $balanceStmt->execute();
        $balanceResult = $balanceStmt->get_result();
        
        if($balanceResult->num_rows > 0) {
            $balanceRow = $balanceResult->fetch_assoc();
            $currentBalance = $balanceRow["fldbal"];
        }
        $balanceStmt->close();
    }
    $stmt->close();
}

// Handle transaction insertion
if(isset($_GET["txt_amount"]) && isset($_GET["slct_type"]) && !empty($_GET["slct_type"])) {
    $accno_param = $conn->real_escape_string($_GET["txt_accno"]);
    $amount = floatval($_GET["txt_amount"]);
    $date = $conn->real_escape_string($_GET["txt_date"]);
    $slctvalue = explode(",", $_GET["slct_type"]);
    $slcttype = $conn->real_escape_string($slctvalue[0]);
    $slctname = $conn->real_escape_string($slctvalue[1]);

    // Get recent balance
    $stmt = $conn->prepare("SELECT fldbal FROM ledger WHERE fldaccno = ? AND flddesc != 'new account' ORDER BY flddate DESC, id DESC LIMIT 1");
    $stmt->bind_param("s", $accno_param);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $recentbalance = 0;
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $recentbalance = $row["fldbal"];
    }
    $stmt->close();

    // Calculate new balance
    $newbalance = ($slcttype == "Liability") ? $recentbalance - $amount : $recentbalance + $amount;
    
    // Insert transaction
    $stmt = $conn->prepare("INSERT INTO ledger (fldaccno, flddate, flddesc, flddebit, fldcredit, fldbal) 
                           VALUES (?, ?, ?, ?, ?, ?)");
    $debit = ($slcttype == "Liability") ? 0 : $amount;
    $credit = ($slcttype == "Liability") ? $amount : 0;
    $stmt->bind_param("sssddd", $accno_param, $date, $slctname, $debit, $credit, $newbalance);
    $stmt->execute();
    $stmt->close();
    
    header("location: ledger.php?accno=".$accno_param);
    exit();
}

// Calculate totals for this account
$totalDebits = 0;
$totalCredits = 0;
$transactionCount = 0;

if(!empty($accno)) {
    $debitStmt = $conn->prepare("SELECT COALESCE(SUM(flddebit), 0) as total_debits FROM ledger WHERE fldaccno = ? AND flddesc != 'new account'");
    $debitStmt->bind_param("s", $accno);
    $debitStmt->execute();
    $debitResult = $debitStmt->get_result();
    if($debitResult->num_rows > 0) {
        $debitRow = $debitResult->fetch_assoc();
        $totalDebits = $debitRow["total_debits"];
    }
    $debitStmt->close();
    
    $creditStmt = $conn->prepare("SELECT COALESCE(SUM(fldcredit), 0) as total_credits FROM ledger WHERE fldaccno = ? AND flddesc != 'new account'");
    $creditStmt->bind_param("s", $accno);
    $creditStmt->execute();
    $creditResult = $creditStmt->get_result();
    if($creditResult->num_rows > 0) {
        $creditRow = $creditResult->fetch_assoc();
        $totalCredits = $creditRow["total_credits"];
    }
    $creditStmt->close();
    
    $countStmt = $conn->prepare("SELECT COUNT(*) as count FROM ledger WHERE fldaccno = ? AND flddesc != 'new account'");
    $countStmt->bind_param("s", $accno);
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    if($countResult->num_rows > 0) {
        $countRow = $countResult->fetch_assoc();
        $transactionCount = $countRow["count"];
    }
    $countStmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Ledger</title>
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
        
        .debit { 
            color: #10b981;
            font-weight: 600;
        }
        
        .credit { 
            color: #3b82f6;
            font-weight: 600;
        }
        
        .balance-positive { 
            color: #10b981;
            font-weight: 700;
        }
        
        .balance-negative { 
            color: #ef4444;
            font-weight: 700;
        }
        
        .table-row {
            transition: all 0.3s ease;
        }
        
        .table-row:hover {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            transform: scale(1.005);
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
        
        .balance-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
                    <i class="fas fa-book-open mr-4"></i>
                    Account Ledger
                </h1>
                <p class="text-white text-opacity-80"><?php echo htmlspecialchars($accname); ?></p>
            </div>
            <a href="Account.php" class="btn-primary text-white px-6 py-3 rounded-xl transition flex items-center font-semibold">
                <i class="fas fa-arrow-left mr-2"></i>Back to Accounts
            </a>
        </div>

        <!-- Account Info Card -->
        <div class="glass-card rounded-2xl p-8 mb-8 fade-in" style="animation-delay: 0.1s;">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-gray-600 mb-2 font-semibold text-sm uppercase">Account Number</label>
                    <div class="bg-gray-50 px-6 py-4 rounded-xl border-2 border-gray-200">
                        <p class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($accno); ?></p>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-600 mb-2 font-semibold text-sm uppercase">Account Name</label>
                    <div class="bg-gray-50 px-6 py-4 rounded-xl border-2 border-gray-200">
                        <p class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($accname); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Balance Overview -->
        <div class="balance-card rounded-2xl shadow-2xl p-8 mb-8 text-white fade-in" style="animation-delay: 0.2s;">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-xl font-semibold mb-2 opacity-90">Current Balance</h3>
                    <p class="text-5xl font-bold">
                        <?php 
                        $balanceClass = $currentBalance >= 0 ? 'text-green-300' : 'text-red-300';
                        echo '<span class="' . $balanceClass . '">₱ ' . number_format($currentBalance, 2) . '</span>';
                        ?>
                    </p>
                </div>
                <div class="bg-white bg-opacity-20 p-6 rounded-2xl">
                    <i class="fas fa-wallet text-6xl"></i>
                </div>
            </div>
            
            <!-- Balance Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-8">
                <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-xl p-5 border border-white border-opacity-30">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-semibold opacity-90 uppercase">Total Debits</span>
                        <i class="fas fa-arrow-down text-green-300 text-xl"></i>
                    </div>
                    <p class="text-3xl font-bold text-green-200">₱ <?php echo number_format($totalDebits, 2); ?></p>
                </div>
                
                <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-xl p-5 border border-white border-opacity-30">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-semibold opacity-90 uppercase">Total Credits</span>
                        <i class="fas fa-arrow-up text-blue-300 text-xl"></i>
                    </div>
                    <p class="text-3xl font-bold text-blue-200">₱ <?php echo number_format($totalCredits, 2); ?></p>
                </div>
                
                <div class="bg-white bg-opacity-20 backdrop-blur-sm rounded-xl p-5 border border-white border-opacity-30">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm font-semibold opacity-90 uppercase">Transactions</span>
                        <i class="fas fa-exchange-alt text-yellow-300 text-xl"></i>
                    </div>
                    <p class="text-3xl font-bold text-yellow-200"><?php echo $transactionCount; ?></p>
                </div>
            </div>
        </div>

        <!-- Transaction Form -->
        <div class="glass-card rounded-2xl p-8 mb-8 fade-in" style="animation-delay: 0.3s;">
            <div class="flex items-center mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-purple-600 w-12 h-12 rounded-xl flex items-center justify-center mr-4">
                    <i class="fas fa-plus text-white text-xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800">Add Transaction</h2>
            </div>
            
            <form action="ledger.php" method="get" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Date</label>
                    <input type="date" name="txt_date" required 
                           class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none"
                           value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Description</label>
                    <select name="slct_type" required 
                            class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none">
                        <option value="">Select Transaction Type</option>
                        <?php
                        $result = $conn->query("SELECT fldtype, fldname FROM tblchart ORDER BY fldtype, fldname");
                        while ($row = $result->fetch_assoc()){
                            echo "<option value='".$row['fldtype'].",".$row['fldname']."'>".$row['fldname']." (".$row['fldtype'].")</option>";
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Amount</label>
                    <input type="number" name="txt_amount" step="0.01" required 
                           class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none"
                           placeholder="0.00">
                </div>
                <input type="hidden" name="txt_accno" value="<?php echo htmlspecialchars($accno); ?>">
                <div class="md:col-span-3">
                    <button type="submit" class="btn-success text-white px-8 py-3 rounded-xl transition flex items-center font-semibold">
                        <i class="fas fa-plus-circle mr-2"></i>Add Transaction
                    </button>
                </div>
            </form>
        </div>

        <!-- Ledger Table -->
        <div class="glass-card rounded-2xl overflow-hidden fade-in" style="animation-delay: 0.4s;">
            <div class="bg-gradient-to-r from-blue-500 to-purple-600 px-8 py-6">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-history mr-3"></i>
                    Transaction History
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-gray-50 border-b-2 border-gray-200">
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Date</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Description</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Debit</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Credit</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <?php 
                        if(!empty($accno)) {
                            $stmt = $conn->prepare("SELECT * FROM ledger WHERE fldaccno = ? AND flddesc != 'new account' ORDER BY flddate ASC, id ASC");
                            $stmt->bind_param("s", $accno);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    $debitClass = $row["flddebit"] > 0 ? 'debit' : 'text-gray-400';
                                    $creditClass = $row["fldcredit"] > 0 ? 'credit' : 'text-gray-400';
                                    $balanceClass = $row["fldbal"] >= 0 ? 'balance-positive' : 'balance-negative';
                                    
                                    echo "
                                    <tr class=\"table-row border-b border-gray-100\">
                                        <td class=\"px-8 py-5 whitespace-nowrap text-sm text-gray-600 font-medium\">".date('M d, Y', strtotime($row['flddate']))."</td>
                                        <td class=\"px-8 py-5 text-sm text-gray-700 font-medium\">".htmlspecialchars($row['flddesc'])."</td>
                                        <td class=\"px-8 py-5 text-base font-semibold $debitClass\">".($row['flddebit'] > 0 ? '₱ ' . number_format($row['flddebit'], 2) : '-').'</td>
                                        <td class=\"px-8 py-5 text-base font-semibold $creditClass\">'.($row['fldcredit'] > 0 ? '₱ ' . number_format($row['fldcredit'], 2) : '-').'</td>
                                        <td class=\"px-8 py-5 text-lg font-bold $balanceClass\">₱ '.number_format($row['fldbal'], 2).'</td>
                                    </tr>';
                                }
                            } else {
                                echo "<tr><td colspan='5' class='px-8 py-12 text-center text-gray-500 text-lg'>
                                        <i class='fas fa-inbox text-4xl mb-4 block text-gray-300'></i>
                                        No transactions found for this account
                                      </td></tr>";
                            }
                            $stmt->close();
                        } else {
                            echo "<tr><td colspan='5' class='px-8 py-12 text-center text-gray-500 text-lg'>
                                    <i class='fas fa-search text-4xl mb-4 block text-gray-300'></i>
                                    Select an account to view transactions
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>