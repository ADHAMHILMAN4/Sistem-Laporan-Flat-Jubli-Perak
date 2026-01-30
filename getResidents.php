<?php
include('db.php');
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: no_permission.php");
    exit();
}

// Fetch block filter for grid
$blockFilterGrid = $_GET['block'] ?? '01';

// Fetch block filter for table
$blockFilterTable = $_GET['block_table'] ?? '';

// Get search term from the query string or set default
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Get the current page or set default to 1
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 5; // Number of entries per page
$offset = ($page - 1) * $limit;

// Fetch registered units for grid
$unitQuery = "SELECT unit FROM resident_details WHERE LEFT(unit, LOCATE('-', unit) - 1) = ?";
$stmt = $conn->prepare($unitQuery);
$stmt->bind_param("s", $blockFilterGrid);
$stmt->execute();
$result = $stmt->get_result();

$registeredUnits = [];
while ($row = $result->fetch_assoc()) {
    $registeredUnits[] = $row['unit'];
}

// Fetch residents for the table based on block_table filter, search, and pagination
if ($blockFilterTable == '') {
    $sql = "SELECT u.user_id, u.name, u.email, r.phone_number, r.unit, 
                   IFNULL(r.profile_picture, 'No Picture') AS profile_picture
            FROM users u
            LEFT JOIN resident_details r ON u.user_id = r.user_id
            WHERE u.role = 'resident' 
            AND (u.name LIKE ? OR u.email LIKE ?)
            LIMIT ? OFFSET ?";
} else {
    $sql = "SELECT u.user_id, u.name, u.email, r.phone_number, r.unit, 
                   IFNULL(r.profile_picture, 'No Picture') AS profile_picture
            FROM users u
            LEFT JOIN resident_details r ON u.user_id = r.user_id
            WHERE u.role = 'resident' 
            AND LEFT(r.unit, LOCATE('-', r.unit) - 1) = ? 
            AND (u.name LIKE ? OR u.email LIKE ?)
            LIMIT ? OFFSET ?";
}

$stmt = $conn->prepare($sql);
$searchTerm = "%$search%";
if ($blockFilterTable == '') {
    $stmt->bind_param("ssii", $searchTerm, $searchTerm, $limit, $offset);
} else {
    $stmt->bind_param("sssii", $blockFilterTable, $searchTerm, $searchTerm, $limit, $offset);
}
$stmt->execute();
$result = $stmt->get_result();
$residents = $result->fetch_all(MYSQLI_ASSOC);

// Query to count total records for pagination
if ($blockFilterTable == '') {
    $total_query = "SELECT COUNT(*) as total FROM users u
                    LEFT JOIN resident_details r ON u.user_id = r.user_id
                    WHERE u.role = 'resident' 
                    AND (u.name LIKE ? OR u.email LIKE ?)";
    $stmt = $conn->prepare($total_query);
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
} else {
    $total_query = "SELECT COUNT(*) as total FROM users u
                    LEFT JOIN resident_details r ON u.user_id = r.user_id
                    WHERE u.role = 'resident' 
                    AND LEFT(r.unit, LOCATE('-', r.unit) - 1) = ?
                    AND (u.name LIKE ? OR u.email LIKE ?)";
    $stmt = $conn->prepare($total_query);
    $stmt->bind_param("sss", $blockFilterTable, $searchTerm, $searchTerm);
}
$stmt->execute();
$total_result = $stmt->get_result();
$total = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="logojubli2.svg" type="image/svg+xml">
    <title>Admin Dashboard - Manage Resident</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/sidebar.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
    <script defer src="js/sidebar.js"></script>
    <style>
        /* Additional CSS styles for your table and modal functionality */
        .grid { display: grid; grid-template-columns: repeat(9, 1fr); grid-gap: 10px; }
        .grid div { padding: 10px; border: 1px solid #ccc; text-align: center; }
        .registered { background-color: green; color: white; }
        .not-registered { background-color: red; color: white; }
    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <?php include('sidebar.php'); ?>

    <div class="main-content">
        <header>
            <h2>Resident List</h2>
        </header>
        <div class="custom-divider"></div>

        <div class="block-section">
            <!-- Block Filter -->
            <form method="GET" action="">
                <label for="block">Block:</label>
                <select name="block" id="block" onchange="this.form.submit()">
                    <?php for ($block = 1; $block <= 13; $block++): ?>
                        <option value="<?= $block ?>" <?= ($block == intval($blockFilterGrid)) ? 'selected' : '' ?>><?= $block ?></option>
                    <?php endfor; ?>
                </select>
            </form>

            <!-- Grid -->
            <div class="grid-container">
                <div class="grid">
                    <?php for ($floor = 1; $floor <= 5; $floor++): ?>
                        <?php for ($unitNum = 1; $unitNum <= 9; $unitNum++): ?>
                            <?php
                                $unit = sprintf("%d-%d%02d", intval($blockFilterGrid), $floor, $unitNum);
                                $statusClass = in_array($unit, $registeredUnits) ? 'registered' : 'not-registered';
                            ?>
                            <div class="<?= $statusClass ?>" title="<?= ($statusClass == 'registered') ? 'Occupied' : 'Vacant' ?>"><?= $unit ?></div>
                        <?php endfor; ?>
                    <?php endfor; ?>
                </div>
            </div>
        </div>

        <!-- Resident Table -->
        <div class="table-container">
            <?php if (empty($residents)): ?>
                <p>No residents found for the selected block.</p>
            <?php else: ?>
                <table id="residentTable">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Profile Picture</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Unit</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; foreach ($residents as $resident): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td>
                                    <?php if ($resident['profile_picture'] != 'No Picture'): ?>
                                        <img src="<?= htmlspecialchars($resident['profile_picture']) ?>" alt="Profile Picture" width="50" height="50">
                                    <?php else: ?>
                                        <img src="userprofile_image/profile-circle.svg" alt="Default Profile" width="50" height="50">
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($resident['name']) ?></td>
                                <td><?= htmlspecialchars($resident['email']) ?></td>
                                <td><?= htmlspecialchars($resident['phone_number']) ?></td>
                                <td><?= htmlspecialchars($resident['unit']) ?></td>
                                <td>
                                    <button class="edit-btn" 
                                            data-user-id="<?= $resident['user_id'] ?>" 
                                            data-name="<?= htmlspecialchars($resident['name']) ?>" 
                                            data-email="<?= htmlspecialchars($resident['email']) ?>" 
                                            data-unit="<?= htmlspecialchars($resident['unit']) ?>" 
                                            data-phone="<?= htmlspecialchars($resident['phone_number']) ?>" 
                                            data-profile="<?= $resident['profile_picture'] ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++) { ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php } ?>
        </div>
    </div>

    <script>
        document.querySelectorAll('.edit-btn').forEach(button => {
            button.addEventListener('click', function() {
                const userId = this.dataset.userId;
                const name = this.dataset.name;
                const email = this.dataset.email;
                const unit = this.dataset.unit;
                const phone = this.dataset.phone;
                const profile = this.dataset.profile;

                // Handle modal opening and population with data
                // You can display a modal for editing here or redirect to another page for editing
                console.log(userId, name, email, unit, phone, profile); // Placeholder
            });
        });
    </script>

</body>
</html>
