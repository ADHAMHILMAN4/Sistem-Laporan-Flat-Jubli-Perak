<?php
include('db.php');

session_start();
if (!isset($_SESSION['role'])) {
    header("Location: no_permission.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get the current page, default to page 1
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$itemsPerPage = 5; // Set the number of items per page
$offset = ($page - 1) * $itemsPerPage;

// Search functionality
$searchQuery = isset($_GET['search']) ? "%" . $_GET['search'] . "%" : "%";

// Filter by month and year
$monthFilter = isset($_GET['monthFilter']) ? $_GET['monthFilter'] : "";
$yearFilter = isset($_GET['yearFilter']) ? $_GET['yearFilter'] : "";

$filterConditions = "";
$filterParams = [];

if ($monthFilter) {
    $filterConditions .= " AND MONTH(complaints.created_at) = ?";
    $filterParams[] = $monthFilter;
}

if ($yearFilter) {
    $filterConditions .= " AND YEAR(complaints.created_at) = ?";
    $filterParams[] = $yearFilter;
}

// Fetch complaints with search, filter, and pagination
$sql = "
    SELECT 
        complaints.complaint_id, 
        complaints.title, 
        complaints.description, 
        complaints.complaint_type, 
        complaints.status, 
        complaints.created_at, 
        complaints.explanation, 
        users.name AS maintenance_staff_name
    FROM complaints
    LEFT JOIN users ON complaints.maintenance_staff = users.user_id
    WHERE complaints.user_id = ? AND (complaints.title LIKE ? OR complaints.description LIKE ?)
    $filterConditions
    ORDER BY complaints.created_at DESC
    LIMIT ?, ?";

$stmt = $conn->prepare($sql);

$params = array_merge([$user_id, $searchQuery, $searchQuery], $filterParams, [$offset, $itemsPerPage]);
$stmt->bind_param(str_repeat('s', count($params) - 2) . 'ii', ...$params);
$stmt->execute();
$stmt->bind_result($complaint_id, $title, $description, $complaint_type, $status, $created_at, $explanation, $maintenance_staff_name);

$complaints = [];
while ($stmt->fetch()) {
    $complaints[] = [
        'complaint_id' => $complaint_id,
        'title' => $title,
        'description' => $description,
        'complaint_type' => $complaint_type,
        'status' => $status,
        'created_at' => $created_at,
        'explanation' => $explanation,
        'maintenance_staff_name' => $maintenance_staff_name
    ];
}

// Get total complaint count for pagination
$totalComplaintsSql = "
    SELECT COUNT(*) 
    FROM complaints 
    WHERE user_id = ? AND (title LIKE ? OR description LIKE ?)
    $filterConditions";
$totalStmt = $conn->prepare($totalComplaintsSql);
$totalStmt->bind_param(str_repeat('s', count($params) - 2), ...array_merge([$user_id, $searchQuery, $searchQuery], $filterParams));
$totalStmt->execute();
$totalStmt->bind_result($totalComplaints);
$totalStmt->fetch();
$totalStmt->close();
$totalPages = ceil($totalComplaints / $itemsPerPage);

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image">
    <title>Complaint Page</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script defer src="js/sidebar.js"></script>
    <script defer src="js/complaint_main.js"></script>
    <style>
        /* Global Styling */
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #eef1f6;
        }

               .hero {
            background-image: url('newsheader.svg');
            background-size: cover;
            background-position: center;
            height: 200px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: whitesmoke;
            text-align: center;
            padding: 0 20px;
            position: relative;
        }

        .hero:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4); 
        }

        .hero h2 {
            font-size: 48px;
            font-weight: bold;
            margin: 0;
            z-index: 2;
            position: relative;
        }

header {
    text-align: center;
}

header h2 {
    margin-top: 20px;
    font-size: 24px;
    font-weight: bold;
    color: #333;
}

        .main-content {
            margin-left: 0;
            padding: 16px;
            transition: margin-left 0.3s ease;
        }

        .main-content.active {
            margin-left: 250px; /* Show content offset */
        }

        .dashboard-welcome-section {
            margin-bottom: 20px;
        }

        .welcome-section h2 {
            font-size: 36px;
            margin: 0;
        }

    /* Table Styling */
    .complaints-table-container {
        margin-top: 20px;
        background-color: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .complaints-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 16px;
        margin-bottom: 20px;
    }

    .complaints-table th, .complaints-table td {
        padding: 16px;
        border: 1px solid #ddd;
        text-align: center;
    }

    .complaints-table th {
        background-color: #0a0a5b;
        color: white;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .complaints-table td {
        background-color: #fff;
        color: #555;
        font-weight: 500;
    }

    .complaints-table tr:nth-child(even) {
        background-color: #f9f9f9;
    }

    .complaints-table tr:hover {
        background-color: #f1f1f1;
    }

    .complaints-table tr:first-child {
        border-top: none; /* Remove top border for the first row */
    }

    .complaints-table td, .complaints-table th {
        border-left: none; /* Remove left border for better visual flow */
    }

    .complaints-table td:last-child, .complaints-table th:last-child {
        border-right: none; /* Remove right border */
    }

    /* Status Styling */
    .status {
        font-weight: bold;
        text-transform: uppercase;
    }

    .status.pending { color: orange; }
    .status.in_progress { color: blue; }
    .status.awaiting_approval { color: purple; }
    .status.rejected { color: red; }
    .status.completed { color: green; }

    /* Floating Action Button */
    .fab {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 56px;
        height: 56px;
        background-color: #5C6BC0;
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        color: white;
        font-size: 24px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        cursor: pointer;
    }

    /* Modal Styling */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.4);
    }

    .modal-content {
        background-color: #fff;
        margin: 10% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 50%;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .close:hover,
    .close:focus {
        color: #000;
        text-decoration: none;
    }    /* Table Styling */
    .complaints-table-container {
        margin-top: 20px;
        background-color: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .complaints-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 16px;
        margin-bottom: 20px;
    }

    .complaints-table th, .complaints-table td {
        padding: 16px;
        border: 1px solid #ddd;
        text-align: center;
    }

    .complaints-table th {
        background-color: #0a0a5b;
        color: white;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .complaints-table td {
        background-color: #fff;
        color: #555;
        font-weight: 500;
    }

    .complaints-table tr:nth-child(even) {
        background-color: #f9f9f9;
    }

    .complaints-table tr:hover {
        background-color: #f1f1f1;
    }

    .complaints-table tr:first-child {
        border-top: none; /* Remove top border for the first row */
    }

    .complaints-table td, .complaints-table th {
        border-left: none; /* Remove left border for better visual flow */
    }

    .complaints-table td:last-child, .complaints-table th:last-child {
        border-right: none; /* Remove right border */
    }

    /* Status Styling */
    .status {
        font-weight: bold;
        text-transform: uppercase;
    }

    .status.pending { color: orange; }
    .status.in_progress { color: blue; }
    .status.resolved { color: green; }

    /* Floating Action Button */
    .fab {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 56px;
        height: 56px;
        background-color: #5C6BC0;
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        color: white;
        font-size: 24px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        cursor: pointer;
    }

    /* Modal Styling */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.4);
    }

    .modal-content {
        background-color: #fff;
        margin: 10% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 50%;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .close:hover,
    .close:focus {
        color: #000;
        text-decoration: none;
    }

.filter-container {
    margin: 20px 0;
    display: flex;
    flex-wrap: wrap; /* Allows filters to wrap on smaller screens */
    align-items: center;
    gap: 15px; /* Adds spacing between filter items */
}

.filter-container label {
    font-size: 14px;
    font-weight: bold;
    color: #333;
}

.filter-container select {
    padding: 8px 12px;
    font-size: 14px;
    border: 1px solid #ccc;
    border-radius: 4px;
    background-color: #f9f9f9;
    color: #333;
    cursor: pointer;
    transition: border-color 0.3s ease;
}

.filter-container select:focus {
    border-color: #0a0a5b;
    outline: none;
}

.filter-container button {
    padding: 8px 15px;
    font-size: 14px;
    background-color: #0a0a5b;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

.filter-container button:hover {
    background-color: #333;
}
/* Search Bar */
.search-bar-container form {
    display: flex;
    gap: 10px;
}

.search-bar-container input {
    padding: 8px 12px;
    font-size: 14px;
    border: 1px solid #ccc;
    border-radius: 4px;
}

.search-bar-container button {
    padding: 8px 12px;
    font-size: 14px;
    background-color: #0a0a5b;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.search-bar-container button:hover {
    background-color: #333;
}

.pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .custom-divider {
            border-top: 1px solid #ccc;
            margin: 30px 0;
        }
        .pagination {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }
        .pagination a {
            margin: 0 5px;
            padding: 8px 12px;
            background-color: #4a90e2;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .pagination a.active {
            background-color: #2c5f9e;
        }
        .pagination a:hover {
            background-color: #3c77ba;
        }
    </style>
</head>
<body>
<?php include('header.php'); ?>
<?php include('sidebar.php'); ?>

<div class="hero">
    <h2>Complaint Status Page</h2>
</div>
<div class="main-content">
    <header>
        <h2>Complaint Status</h2>
    </header>

    <div class="filter-container">
        <label for="monthFilter">Filter by Month:</label>
        <select id="monthFilter">
            <option value="">All Months</option>
            <option value="01">January</option>
            <option value="02">February</option>
            <option value="03">March</option>
            <option value="04">April</option>
            <option value="05">May</option>
            <option value="06">June</option>
            <option value="07">July</option>
            <option value="08">August</option>
            <option value="09">September</option>
            <option value="10">October</option>
            <option value="11">November</option>
            <option value="12">December</option>
        </select>

        <label for="yearFilter">Filter by Year:</label>
        <select id="yearFilter">
            <option value="">All Years</option>
            <?php
            // Dynamically populate years based on the complaint records
            $years = [];
            foreach ($complaints as $complaint) {
                $year = date('Y', strtotime($complaint['created_at']));
                if (!in_array($year, $years)) {
                    $years[] = $year;
                }
            }
            sort($years);
            foreach ($years as $year) {
                echo "<option value=\"$year\">$year</option>";
            }
            ?>
        </select>

        <button onclick="applyFilters()">Apply Filters</button>

        <button onclick="clearFilters()">Clear Filters</button>
    </div>

    <div class="search-bar-container">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Search complaint title..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <input type="hidden" name="monthFilter" value="<?= htmlspecialchars($monthFilter) ?>">
            <input type="hidden" name="yearFilter" value="<?= htmlspecialchars($yearFilter) ?>">
            <button type="submit">Search</button>
        </form>
    </div>

    <div class="complaints-table-container">
    <table class="complaints-table" id="complaints-table" style="display: <?php echo empty($complaints) ? 'none' : 'table'; ?>;">
        <colgroup>
            <col style="width: 5%;">
            <col style="width: 20%;">
            <col style="width: 30%;">
            <col style="width: 10%;">
            <col style="width: 10%;">
            <col style="width: 10%;">
        </colgroup>
        <thead>
            <tr>
                <th>No</th>
                <th>Title</th>
                <th>Description</th>
                <th>Type</th>
                <th>Date</th>
                <th>Status</th>
                <th>Maintenance Staff</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($complaints as $index => $complaint): ?>
                <tr>
                    <td><?php echo $index + 1; ?></td>
                    <td><?php echo htmlspecialchars($complaint['title']); ?></td>
                    <td><?php echo htmlspecialchars($complaint['description']); ?></td>
                    <td><?php echo htmlspecialchars($complaint['complaint_type']); ?></td>
                    <td><?php echo date('Y-m-d', strtotime($complaint['created_at'])); ?></td>
                    <td class="status <?php echo strtolower(str_replace(' ', '_', $complaint['status'])); ?>">
                        <?php echo htmlspecialchars(str_replace('_', ' ', $complaint['status'])); ?>
                    </td>
                    <td><?php echo htmlspecialchars($complaint['maintenance_staff_name'] ?? '-'); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>&search=<?= urlencode($_GET['search'] ?? '') ?>&monthFilter=<?= urlencode($monthFilter) ?>&yearFilter=<?= urlencode($yearFilter) ?>"
               <?= $i === $page ? "class='active'" : "" ?>>
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
</div>

<script>
function applyFilters() {
    const month = document.getElementById('monthFilter').value;
    const year = document.getElementById('yearFilter').value;
    const search = "<?= htmlspecialchars($_GET['search'] ?? '') ?>";

    const url = `?search=${encodeURIComponent(search)}&monthFilter=${encodeURIComponent(month)}&yearFilter=${encodeURIComponent(year)}`;
    window.location.href = url;
}


function clearFilters() {
    const url = `?search=<?= htmlspecialchars($_GET['search'] ?? '') ?>`;
    window.location.href = url;
}
</script>

</body>
</html>
