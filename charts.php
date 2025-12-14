<?php
require_once 'conn.php';

// Handle chart creation
if(isset($_GET["txt_name"]) && isset($_GET["slct_type"]) && !isset($_GET["edit_id"])) {
    $name = $conn->real_escape_string($_GET["txt_name"]);
    $type = $conn->real_escape_string($_GET["slct_type"]);
    
    $stmt = $conn->prepare("INSERT INTO tblchart (fldname, fldtype) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $type);
    $stmt->execute();
    $stmt->close();
    
    header("location: charts.php");
    exit();
}

// Handle chart update
if(isset($_GET["edit_id"]) && isset($_GET["txt_name"]) && isset($_GET["slct_type"])) {
    $id = $conn->real_escape_string($_GET["edit_id"]);
    $name = $conn->real_escape_string($_GET["txt_name"]);
    $type = $conn->real_escape_string($_GET["slct_type"]);
    
    $stmt = $conn->prepare("UPDATE tblchart SET fldname = ?, fldtype = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $type, $id);
    $stmt->execute();
    $stmt->close();
    
    header("location: charts.php");
    exit();
}

// Handle chart deletion
if(isset($_GET["delcode"])) {
    $delcode = $conn->real_escape_string($_GET["delcode"]);
    
    $stmt = $conn->prepare("DELETE FROM tblchart WHERE id = ?");
    $stmt->bind_param("i", $delcode);
    $stmt->execute();
    $stmt->close();
    
    header("location: charts.php");
    exit();
}

// Calculate statistics
$totalCharts = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tblchart"));
$assetCount = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tblchart WHERE fldtype = 'Asset'"));
$liabilityCount = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tblchart WHERE fldtype = 'Liability'"));
$equityCount = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM tblchart WHERE fldtype = 'Equity'"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chart of Accounts</title>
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
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s ease-in;
        }
        
        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            animation: slideUp 0.3s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="container mx-auto px-4 py-8 max-w-7xl">
        <!-- Header -->
        <div class="flex justify-between items-center mb-8 fade-in">
            <div>
                <h1 class="text-4xl font-bold text-white mb-2 flex items-center">
                    <i class="fas fa-chart-pie mr-4"></i>
                    Chart of Accounts
                </h1>
                <p class="text-white text-opacity-80">Manage your account classifications</p>
            </div>
            <a href="Account.php" class="btn-primary text-white px-6 py-3 rounded-xl hover:bg-indigo-700 transition flex items-center font-semibold">
                <i class="fas fa-users mr-2"></i>Accounts
            </a>
        </div>

        <!-- Stats Overview -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8 fade-in">
            <div class="glass-card rounded-2xl p-6 stats-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white-500 text-sm font-medium uppercase">Total Charts</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?php echo $totalCharts; ?></h3>
                    </div>
                    <div class="bg-gradient-to-br from-purple-500 to-indigo-600 w-16 h-16 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-layer-group text-white text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 stats-card" style="animation-delay: 0.1s; border-left-color: #3b82f6;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white-500 text-sm font-medium uppercase">Assets</p>
                        <h3 class="text-3xl font-bold text-blue-600 mt-2"><?php echo $assetCount; ?></h3>
                    </div>
                    <div class="bg-gradient-to-br from-blue-500 to-cyan-600 w-16 h-16 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-coins text-white text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 stats-card" style="animation-delay: 0.2s; border-left-color: #f59e0b;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white-500 text-sm font-medium uppercase">Liabilities</p>
                        <h3 class="text-3xl font-bold text-yellow-600 mt-2"><?php echo $liabilityCount; ?></h3>
                    </div>
                    <div class="bg-gradient-to-br from-yellow-500 to-orange-600 w-16 h-16 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-file-invoice-dollar text-white text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 stats-card" style="animation-delay: 0.3s; border-left-color: #10b981;">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white-500 text-sm font-medium uppercase">Equity</p>
                        <h3 class="text-3xl font-bold text-green-600 mt-2"><?php echo $equityCount; ?></h3>
                    </div>
                    <div class="bg-gradient-to-br from-green-500 to-emerald-600 w-16 h-16 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-balance-scale text-white text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Chart Form -->
        <div class="glass-card rounded-2xl p-8 mb-8 fade-in" style="animation-delay: 0.4s;">
            <div class="flex items-center mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-purple-600 w-12 h-12 rounded-xl flex items-center justify-center mr-4">
                    <i class="fas fa-plus text-white text-xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800">Add New Chart Account</h2>
            </div>
            
            <form action="charts.php" method="get" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Chart Name</label>
                    <input type="text" name="txt_name" required 
                           class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none"
                           placeholder="Enter chart name">
                </div>
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Type</label>
                    <select name="slct_type" required 
                            class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none">
                        <option value="">Select Type</option>
                        <option value="Asset">Asset</option>
                        <option value="Liability">Liability</option>
                        <option value="Equity">Equity</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="btn-success text-white px-8 py-3 rounded-xl transition flex items-center font-semibold">
                        <i class="fas fa-plus-circle mr-2"></i>Create Chart
                    </button>
                </div>
            </form>
        </div>

        <!-- Charts Table -->
        <div class="glass-card rounded-2xl overflow-hidden fade-in" style="animation-delay: 0.5s;">
            <div class="bg-gradient-to-r from-blue-500 to-purple-600 px-8 py-6">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-list-alt mr-3"></i>
                    Chart Directory
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="bg-gray-50 border-b-2 border-gray-200">
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Actions</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Type</th>
                            <th class="px-8 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Name</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <?php
                        $result = $conn->query("SELECT * FROM tblchart ORDER BY fldtype, fldname");
                        while($row = $result->fetch_assoc()){
                            $typeColor = $row['fldtype'] == 'Asset' ? 'bg-blue-100 text-blue-800 border-blue-300' : 
                                         ($row['fldtype'] == 'Liability' ? 'bg-yellow-100 text-yellow-800 border-yellow-300' : 
                                         'bg-green-100 text-green-800 border-green-300');
                            
                            $typeIcon = $row['fldtype'] == 'Asset' ? 'fa-coins' : 
                                        ($row['fldtype'] == 'Liability' ? 'fa-file-invoice-dollar' : 'fa-balance-scale');
                            
                            echo "
                            <tr class=\"table-row border-b border-gray-100\">
                                <td class=\"px-8 py-5 whitespace-nowrap\">
                                    <button onclick=\"openEditModal(".$row['id'].", '".addslashes($row['fldname'])."', '".$row['fldtype']."')\" 
                                       class=\"icon-button text-blue-500 hover:text-blue-700 mr-4 text-lg\">
                                        <i class=\"fas fa-edit\"></i>
                                    </button>
                                    <a href=\"charts.php?delcode=".$row['id']."\" 
                                       onclick=\"return confirm('Are you sure you want to delete this chart?')\" 
                                       class=\"icon-button text-red-500 hover:text-red-700 mr-4 text-lg\">
                                        <i class=\"fas fa-trash-alt\"></i>
                                    </a>
                                    <a href=\"chartledger.php?chartname=".urlencode($row['fldname'])."\" 
                                       class=\"icon-button text-purple-500 hover:text-purple-700 text-lg\">
                                        <i class=\"fas fa-book-open\"></i>
                                    </a>
                                </td>
                                <td class=\"px-8 py-5 whitespace-nowrap\">
                                    <span class=\"px-4 py-2 inline-flex items-center text-sm leading-5 font-semibold rounded-xl border-2 $typeColor\">
                                        <i class=\"fas $typeIcon mr-2\"></i>
                                        ".$row['fldtype']."
                                    </span>
                                </td>
                                <td class=\"px-8 py-5 whitespace-nowrap text-gray-700 font-medium text-base\">".htmlspecialchars($row['fldname'])."</td>
                            </tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content glass-card rounded-2xl p-8 max-w-2xl mx-4">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center">
                    <div class="bg-gradient-to-br from-blue-500 to-purple-600 w-12 h-12 rounded-xl flex items-center justify-center mr-4">
                        <i class="fas fa-edit text-white text-xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Edit Chart Account</h2>
                </div>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form action="charts.php" method="get" class="grid grid-cols-1 gap-6">
                <input type="hidden" name="edit_id" id="edit_id">
                
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Chart Name</label>
                    <input type="text" name="txt_name" id="edit_name" required 
                           class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none"
                           placeholder="Enter chart name">
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2 font-semibold">Type</label>
                    <select name="slct_type" id="edit_type" required 
                            class="input-field w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none">
                        <option value="">Select Type</option>
                        <option value="Asset">Asset</option>
                        <option value="Liability">Liability</option>
                        <option value="Equity">Equity</option>
                    </select>
                </div>
                
                <div class="flex gap-4">
                    <button type="submit" class="btn-success text-white px-8 py-3 rounded-xl transition flex items-center font-semibold flex-1">
                        <i class="fas fa-save mr-2"></i>Save Changes
                    </button>
                    <button type="button" onclick="closeEditModal()" class="bg-gray-500 hover:bg-gray-600 text-white px-8 py-3 rounded-xl transition flex items-center font-semibold">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, name, type) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_type').value = type;
            document.getElementById('editModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        // Close modal when clicking outside
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeEditModal();
            }
        });
    </script>
</body>
</html>