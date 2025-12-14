<?php
require_once 'conn.php';

// Get chart name from URL parameter
$chartname = "";
if(isset($_GET["chartname"])) {
    $chartname = $conn->real_escape_string($_GET["chartname"]);
}

// Calculate statistics for this chart
$totalDebits = 0;
$totalCredits = 0;
$transactionCount = 0;
$chartType = "";

if(!empty($chartname)) {
    // Get chart type
    $typeStmt = $conn->prepare("SELECT fldtype FROM tblchart WHERE fldname = ?");
    $typeStmt->bind_param("s", $chartname);
    $typeStmt->execute();
    $typeResult = $typeStmt->get_result();
    if($typeResult->num_rows > 0) {
        $typeRow = $typeResult->fetch_assoc();
        $chartType = $typeRow["fldtype"];
    }
    $typeStmt->close();
    
    $debitStmt = $conn->prepare("SELECT COALESCE(SUM(flddebit), 0) as total_debits FROM ledger WHERE flddesc = ?");
    $debitStmt->bind_param("s", $chartname);
    $debitStmt->execute();
    $debitResult = $debitStmt->get_result();
    if($debitResult->num_rows > 0) {
        $debitRow = $debitResult->fetch_assoc();
        $totalDebits = $debitRow["total_debits"];
    }
    $debitStmt->close();
    
    $creditStmt = $conn->prepare("SELECT COALESCE(SUM(fldcredit), 0) as total_credits FROM ledger WHERE flddesc = ?");
    $creditStmt->bind_param("s", $chartname);
    $creditStmt->execute();
    $creditResult = $creditStmt->get_result();
    if($creditResult->num_rows > 0) {
        $creditRow = $creditResult->fetch_assoc();
        $totalCredits = $creditRow["total_credits"];
    }
    $creditStmt->close();
    
    $countStmt = $conn->prepare("SELECT COUNT(*) as count FROM ledger WHERE flddesc = ?");
    $countStmt->bind_param("s", $chartname);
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
    <title>Chart Ledger - <?php echo htmlspecialchars($chartname ?: 'View'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: #0f172a;
            min-height: 100vh;
        }
        
        .bg-mesh {
            background-image: 
                radial-gradient(at 40% 20%, hsla(228,80%,55%,0.3) 0px, transparent 50%),
                radial-gradient(at 80% 0%, hsla(265,80%,50%,0.25) 0px, transparent 50%),
                radial-gradient(at 0% 50%, hsla(228,80%,55%,0.2) 0px, transparent 50%),
                radial-gradient(at 80% 50%, hsla(265,80%,50%,0.15) 0px, transparent 50%),
                radial-gradient(at 0% 100%, hsla(228,80%,55%,0.2) 0px, transparent 50%);
        }
        
        .glass-card {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(148, 163, 184, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        
        .glass-card-light {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(148, 163, 184, 0.1);
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.9) 0%, rgba(30, 41, 59, 0.6) 100%);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(148, 163, 184, 0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.05), transparent);
            transition: left 0.5s ease;
        }
        
        .stat-card:hover::before {
            left: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            border-color: rgba(148, 163, 184, 0.3);
            box-shadow: 0 25px 50px -15px rgba(0, 0, 0, 0.6);
        }
        
        .stat-card.debit-card {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(30, 41, 59, 0.8) 100%);
            border-color: rgba(16, 185, 129, 0.2);
        }
        
        .stat-card.debit-card:hover {
            border-color: rgba(16, 185, 129, 0.5);
            box-shadow: 0 25px 50px -15px rgba(16, 185, 129, 0.2);
        }
        
        .stat-card.credit-card {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(30, 41, 59, 0.8) 100%);
            border-color: rgba(59, 130, 246, 0.2);
        }
        
        .stat-card.credit-card:hover {
            border-color: rgba(59, 130, 246, 0.5);
            box-shadow: 0 25px 50px -15px rgba(59, 130, 246, 0.2);
        }
        
        .stat-card.balance-card {
            background: linear-gradient(135deg, rgba(168, 85, 247, 0.1) 0%, rgba(30, 41, 59, 0.8) 100%);
            border-color: rgba(168, 85, 247, 0.2);
        }
        
        .stat-card.balance-card:hover {
            border-color: rgba(168, 85, 247, 0.5);
            box-shadow: 0 25px 50px -15px rgba(168, 85, 247, 0.2);
        }
        
        .stat-card.count-card {
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.1) 0%, rgba(30, 41, 59, 0.8) 100%);
            border-color: rgba(251, 191, 36, 0.2);
        }
        
        .stat-card.count-card:hover {
            border-color: rgba(251, 191, 36, 0.5);
            box-shadow: 0 25px 50px -15px rgba(251, 191, 36, 0.2);
        }
        
        .icon-box {
            transition: all 0.3s ease;
        }
        
        .stat-card:hover .icon-box {
            transform: scale(1.1) rotate(5deg);
        }
        
        .debit { 
            color: #34d399;
            font-weight: 600;
        }
        
        .credit { 
            color: #60a5fa;
            font-weight: 600;
        }
        
        .table-row {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .table-row:hover {
            background: rgba(99, 102, 241, 0.08);
        }
        
        .table-row:hover td {
            color: #f1f5f9;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.5);
        }
        
        .btn-secondary {
            background: rgba(51, 65, 85, 0.8);
            border: 1px solid rgba(148, 163, 184, 0.2);
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: rgba(71, 85, 105, 0.8);
            border-color: rgba(148, 163, 184, 0.3);
        }
        
        .icon-box {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
        }
        
        .icon-box.green { background: rgba(16, 185, 129, 0.15); color: #34d399; }
        .icon-box.blue { background: rgba(59, 130, 246, 0.15); color: #60a5fa; }
        .icon-box.purple { background: rgba(168, 85, 247, 0.15); color: #c084fc; }
        .icon-box.yellow { background: rgba(251, 191, 36, 0.15); color: #fbbf24; }
        
        .badge {
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        .badge-type {
            background: rgba(99, 102, 241, 0.15);
            color: #a5b4fc;
            border: 1px solid rgba(99, 102, 241, 0.3);
        }
        
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeIn 0.8s ease-out forwards;
        }
        
        .fade-in-1 { animation-delay: 0s; }
        .fade-in-2 { animation-delay: 0.15s; }
        .fade-in-3 { animation-delay: 0.3s; }
        .fade-in-4 { animation-delay: 0.45s; }
        
        @keyframes fadeIn {
            0% { 
                opacity: 0; 
                transform: translateY(30px) scale(0.95); 
            }
            100% { 
                opacity: 1; 
                transform: translateY(0) scale(1); 
            }
        }
        
        .slide-in-left {
            opacity: 0;
            transform: translateX(-30px);
            animation: slideInLeft 0.6s ease-out forwards;
        }
        
        @keyframes slideInLeft {
            0% { opacity: 0; transform: translateX(-30px); }
            100% { opacity: 1; transform: translateX(0); }
        }
        
        .scale-in {
            opacity: 0;
            transform: scale(0.9);
            animation: scaleIn 0.5s ease-out forwards;
        }
        
        @keyframes scaleIn {
            0% { opacity: 0; transform: scale(0.9); }
            100% { opacity: 1; transform: scale(1); }
        }
        
        .pulse-dot {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(30, 41, 59, 0.5);
        }
        
        ::-webkit-scrollbar-thumb {
            background: rgba(99, 102, 241, 0.5);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(99, 102, 241, 0.7);
        }
        
        /* Table alternating rows */
        tbody tr:nth-child(even) {
            background: rgba(30, 41, 59, 0.3);
        }
    </style>
</head>
<body class="bg-mesh">
    <div class="container mx-auto px-4 py-8 max-w-7xl">
        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-4 fade-in fade-in-1">
            <div>
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-lg shadow-indigo-500/30">
                        <i class="fas fa-file-invoice text-white text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-white">Chart Ledger</h1>
                        <p class="text-slate-400 text-sm">View transaction history</p>
                    </div>
                </div>
                <?php if(!empty($chartname)): ?>
                    <div class="flex items-center gap-3 mt-4 ml-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 pulse-dot"></span>
                        <p class="text-slate-300 text-lg font-medium">
                            <?php echo htmlspecialchars($chartname); ?>
                        </p>
                        <?php if(!empty($chartType)): ?>
                            <span class="badge badge-type">
                                <?php echo htmlspecialchars($chartType); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="flex gap-3">
                <a href="charts.php" class="btn-secondary text-slate-300 px-5 py-3 rounded-xl transition flex items-center font-medium">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Charts
                </a>
            </div>
        </div>

        <!-- Statistics Overview -->
        <?php if(!empty($chartname)): ?>
        <?php $netBalance = $totalDebits - $totalCredits; ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="stat-card debit-card rounded-2xl p-6 fade-in fade-in-1">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-slate-400 text-sm font-medium">Total Debits</span>
                    <div class="icon-box green">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                </div>
                <p class="text-3xl font-bold text-emerald-400">₱<?php echo number_format($totalDebits, 2); ?></p>
                <p class="text-slate-500 text-xs mt-2">Incoming funds</p>
            </div>
            
            <div class="stat-card credit-card rounded-2xl p-6 fade-in fade-in-2">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-slate-400 text-sm font-medium">Total Credits</span>
                    <div class="icon-box blue">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                </div>
                <p class="text-3xl font-bold text-blue-400">₱<?php echo number_format($totalCredits, 2); ?></p>
                <p class="text-slate-500 text-xs mt-2">Outgoing funds</p>
            </div>
            
            <div class="stat-card balance-card rounded-2xl p-6 fade-in fade-in-3">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-slate-400 text-sm font-medium">Net Balance</span>
                    <div class="icon-box purple">
                        <i class="fas fa-scale-balanced"></i>
                    </div>
                </div>
                <p class="text-3xl font-bold <?php echo $netBalance >= 0 ? 'text-purple-400' : 'text-red-400'; ?>">
                    <?php echo $netBalance >= 0 ? '₱' : '-₱'; ?><?php echo number_format(abs($netBalance), 2); ?>
                </p>
                <p class="text-slate-500 text-xs mt-2"><?php echo $netBalance >= 0 ? 'Positive balance' : 'Negative balance'; ?></p>
            </div>
            
            <div class="stat-card count-card rounded-2xl p-6 fade-in fade-in-4">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-slate-400 text-sm font-medium">Transactions</span>
                    <div class="icon-box yellow">
                        <i class="fas fa-receipt"></i>
                    </div>
                </div>
                <p class="text-3xl font-bold text-amber-400"><?php echo $transactionCount; ?></p>
                <p class="text-slate-500 text-xs mt-2">Total entries</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Ledger Table -->
        <div class="glass-card rounded-2xl overflow-hidden fade-in fade-in-3">
            <div class="px-8 py-6 border-b border-slate-700/50">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-indigo-500/20 to-purple-500/20 flex items-center justify-center border border-indigo-500/30">
                            <i class="fas fa-list-ul text-indigo-400"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-white">Transaction Details</h2>
                            <p class="text-slate-500 text-sm">Complete history of all transactions</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-slate-700/50">
                            <th class="px-8 py-4 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Date</th>
                            <th class="px-8 py-4 text-left text-xs font-semibold text-slate-400 uppercase tracking-wider">Account</th>
                            <th class="px-8 py-4 text-right text-xs font-semibold text-slate-400 uppercase tracking-wider">Debit</th>
                            <th class="px-8 py-4 text-right text-xs font-semibold text-slate-400 uppercase tracking-wider">Credit</th>
                            <th class="px-8 py-4 text-right text-xs font-semibold text-slate-400 uppercase tracking-wider">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(!empty($chartname)) {
                            $stmt = $conn->prepare("SELECT l.*, a.fldname FROM ledger l 
                                                   LEFT JOIN tblaccount a ON l.fldaccno = a.fldaccno 
                                                   WHERE l.flddesc = ? 
                                                   ORDER BY l.flddate ASC, l.id ASC");
                            $stmt->bind_param("s", $chartname);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    $debitDisplay = $row["flddebit"] > 0 ? '₱' . number_format($row['flddebit'], 2) : '<span class="text-slate-600">—</span>';
                                    $creditDisplay = $row["fldcredit"] > 0 ? '₱' . number_format($row['fldcredit'], 2) : '<span class="text-slate-600">—</span>';
                                    $debitClass = $row["flddebit"] > 0 ? 'text-emerald-400 font-semibold' : '';
                                    $creditClass = $row["fldcredit"] > 0 ? 'text-blue-400 font-semibold' : '';
                                    $balanceClass = $row["fldbal"] >= 0 ? 'text-purple-400' : 'text-red-400';
                                    
                                    echo "
                                    <tr class=\"table-row border-b border-slate-700/30\">
                                        <td class=\"px-8 py-5 whitespace-nowrap\">
                                            <div class=\"text-sm text-slate-300 font-medium\">".date('M d, Y', strtotime($row['flddate']))."</div>
                                            <div class=\"text-xs text-slate-500\">".date('l', strtotime($row['flddate']))."</div>
                                        </td>
                                        <td class=\"px-8 py-5 whitespace-nowrap\">
                                            <div class=\"text-sm font-semibold text-slate-200\">".htmlspecialchars($row['fldaccno'])."</div>
                                            <div class=\"text-xs text-slate-500\">".htmlspecialchars($row['fldname'] ?? 'N/A')."</div>
                                        </td>
                                        <td class=\"px-8 py-5 text-right text-sm $debitClass\">$debitDisplay</td>
                                        <td class=\"px-8 py-5 text-right text-sm $creditClass\">$creditDisplay</td>
                                        <td class=\"px-8 py-5 text-right\">
                                            <span class=\"text-base font-bold $balanceClass\">₱".number_format($row['fldbal'], 2)."</span>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='px-8 py-16 text-center'>
                                        <div class='flex flex-col items-center'>
                                            <div class='w-16 h-16 rounded-full bg-slate-800 flex items-center justify-center mb-4'>
                                                <i class='fas fa-inbox text-3xl text-slate-600'></i>
                                            </div>
                                            <p class='text-slate-400 text-lg font-medium'>No transactions found</p>
                                            <p class='text-slate-600 text-sm mt-1'>This chart has no recorded transactions yet</p>
                                        </div>
                                      </td></tr>";
                            }
                            $stmt->close();
                        } else {
                            echo "<tr><td colspan='5' class='px-8 py-16 text-center'>
                                    <div class='flex flex-col items-center'>
                                        <div class='w-16 h-16 rounded-full bg-slate-800 flex items-center justify-center mb-4'>
                                            <i class='fas fa-search text-3xl text-slate-600'></i>
                                        </div>
                                        <p class='text-slate-400 text-lg font-medium'>Select a chart</p>
                                        <p class='text-slate-600 text-sm mt-1'>Choose a chart from the list to view its transactions</p>
                                    </div>
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Table Footer -->
            <?php if(!empty($chartname) && $transactionCount > 0): ?>
            <div class="px-8 py-4 border-t border-slate-700/50 bg-slate-800/30">
                <div class="flex flex-col sm:flex-row justify-between items-center gap-3">
                    <p class="text-slate-500 text-sm">
                        Showing <span class="text-slate-300 font-medium"><?php echo $transactionCount; ?></span> transaction<?php echo $transactionCount !== 1 ? 's' : ''; ?>
                    </p>
                    <div class="flex items-center gap-2 text-sm text-slate-500">
                        <i class="fas fa-clock"></i>
                        <span>Last updated: <?php echo date('M d, Y h:i A'); ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="mt-8 text-center fade-in fade-in-4">
            <p class="text-slate-600 text-sm">© <?php echo date('Y'); ?> Chart Ledger System</p>
        </div>
    </div>
</body>
</html>