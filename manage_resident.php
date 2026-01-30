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

        body {
            font-family: 'Roboto', sans-serif;
            background-color: #eef1f6;
            margin: 0;
            padding: 0;
        }
        .main-content {
            padding: 40px;
            margin: auto;
            min-height: 800px;
        }
.container {
    max-width: 100%;
    overflow-x: auto; /* Enable horizontal scrolling for small screens */
    margin: 0 auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #e0e0e0;
    word-wrap: break-word; /* Break long text to prevent overflow */
}

@media (max-width: 350px) {
    th, td {
        font-size: 14px; /* Adjust font size for smaller screens */
    }
    table {
        display: block; /* Makes the table behave like a block element */
    }
    thead {
        display: none; /* Hide table headers for small screens */
    }
    tbody tr {
        display: flex;
        flex-direction: column;
        margin-bottom: 10px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }
    tbody td {
        display: flex;
        justify-content: space-between;
        padding: 8px;
        border: none;
    }
    tbody td:before {
        content: attr(data-label); /* Add labels for accessibility */
        font-weight: bold;
        margin-right: 10px;
    }
}

.block-section {
    padding: 30px;
    background-color: #fff;
    border-radius: 4px;
    margin-top: 10px;
    margin-bottom: 30px;
    border: 1px solid #e0e0e0;
    overflow-x: auto;
  
}


.block-sections {
    padding: 20px;
    background-color: #fff;
    border-radius: 4px;
    margin-top: 10px;
    margin-bottom: 30px;
    border: 1px solid #e0e0e0;
    overflow-x: auto;
}



        th {
            background-color: #f9fafb;
            font-weight: 500;
            text-transform: uppercase;
            color: #333;

        }
        td img {
            border-radius: 50%;
            width: 50px;
            height: 50px;
            border: 2px solid #ddd;
        }
        tr:hover {
            background-color: #f1f3f5;
        }
/* Edit button styling */
.edit-btn {
    background-color: #4CAF50; /* Green background */
    color: white; /* White text */
    font-size: 16px; /* Text size */
    padding: 10px 20px; /* Padding for better clickability */
    border: none; /* Remove border */
    border-radius: 5px; /* Rounded corners */
    cursor: pointer; /* Cursor pointer on hover */
    display: inline-flex; /* Align icon and text horizontally */
    align-items: center; /* Vertically center the icon and text */
    transition: background-color 0.3s ease, transform 0.3s ease; /* Smooth background and scale transition */
}

.edit-btn i {
    margin-right: 8px; /* Space between icon and text */
}

/* Hover effect */
.edit-btn:hover {
    background-color: #45a049; /* Darker green */
    transform: scale(1.05); /* Slightly grow the button on hover */
}

/* Focus effect */
.edit-btn:focus {
    outline: none; /* Remove default focus outline */
    box-shadow: 0 0 5px rgba(72, 201, 176, 0.7); /* Add shadow on focus */
}

/* Button Disabled state */
.edit-btn:disabled {
    background-color: #d3d3d3; /* Light gray background */
    cursor: not-allowed; /* Change cursor to indicate disabled state */
}

        .floating-button {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #4a90e2;
            color: #ffffff;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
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

        .filter-container {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            gap: 10px;
        }
        .filter-container label {
            font-weight: 600;
            color: #555;
            margin-right: 6px;
        }
        .filter-container select {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ccc;
            font-size: 16px;
        }

.filter-container button {
    padding: 10px 20px;
    background-color: #4CAF50;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 14px;
    cursor: pointer;
    transition: background-color 0.3s ease, transform 0.3s ease;
    margin-left: 6px;
}

.filter-container button:hover {
    background-color: #45a049;
    transform: scale(1.05);
}

.filter-container button:active {
    background-color: #388e3c;
}

 
.grid-container {
    width: 100%;
    max-width: 1100px; 
    margin: 0 auto; /* Center the container */
    padding: 20px; /* Add some padding for spacing */

}

.grid {
    display: grid;
    grid-template-columns: repeat(9, 1fr);
    gap: 10px;
    margin: 0 auto; /* Center the grid */

}
/* Tooltip styling */
.grid div {
    position: relative;
    background-color: #e0e0e0;
    border-radius: 6px;
    text-align: center;
    padding: 10px;
    font-size: 14px;
    color: #555;
    cursor: pointer;
    transition: transform 0.3s, background-color 0.3s;

}

.grid div::after {
    content: attr(title);
    position: absolute;
    bottom: 110%; /* Position tooltip above the unit */
    left: 50%;
    transform: translateX(-50%);
    background-color: #333;
    color: white;
    padding: 5px;
    border-radius: 4px;
    visibility: hidden;
    opacity: 0;
    transition: opacity 0.3s ease;
    font-size: 12px;
    white-space: nowrap;
}

.grid div:hover::after {
    visibility: visible;
    opacity: 1;
}

.grid div.registered {
    background-color: #4caf50;
    color: #fff;
}

.grid div.not-registered {
    background-color: #f44336;
    color: #fff;
}

.grid div:hover {
    transform: scale(1.05);
}

.status-section {
    margin-top: 20px;
    font-size: 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.status-item {
    display: flex;
    align-items: center;
    gap: 5px;
}

.status-indicator {
    width: 20px;
    height: 20px;
    border-radius: 5%;
}

.green {
    background-color: #4caf50; /* Green for occupied */
}

.red {
    background-color: #f44336; /* Red for vacant */
}

/* Modal styles */
.modal {
    display: none; /* Hidden by default */
    position: fixed;
    z-index: 1; /* Sit on top */
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Black with transparency */
    overflow: auto; /* Enable scrolling if needed */
    transition: opacity 0.3s ease; /* Smooth transition for opening and closing */
}

.modal-content {
    background-color: #fff;
    margin: 10% auto;
    padding: 20px;
    border-radius: 8px;
    width: 50%;
    max-width: 600px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    animation: modal-fade 0.3s ease-out;
}

@keyframes modal-fade {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.modal h2 {
    text-align: left;
    color: #333;
    font-size: 24px;
    margin: 0;
}

.modal .close-btn {
    font-size: 30px;
    color: #aaa;
    cursor: pointer;
}

.modal .close-btn:hover {
    color: black;
}

.modal label {
    display: block;
    font-size: 16px;
    margin-bottom: 5px;
    color: #555;
}

.modal input[type="text"],
.modal input[type="email"],
.modal input[type="url"] {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
    box-sizing: border-box;
}

.modal button {
    padding: 10px 20px;
    background-color: #4CAF50;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
    width: 100%;
    transition: background-color 0.3s ease;
}

.modal button:hover {
    background-color: #45a049;
}

.modal button#deleteBtn {
    background-color: #e74c3c;
    margin-top: 10px;
    width: 100%;
}

.modal button#deleteBtn:hover {
    background-color: #c0392b;
}

/* Responsive Design */
@media screen and (max-width: 768px) {
    .modal-content {
        width: 90%;
        padding: 15px;
    }

    .modal h2 {
        font-size: 20px;
    }

    .modal button {
        font-size: 14px;
    }
}

#editForm {
    display: flex;
    flex-direction: column; /* Stack the form fields vertically */
    gap: 3px; /* Add some space between form fields */
}

#editForm label {
    font-weight: bold; /* Make the label text bold */
}

#editForm input, #editForm button {
    padding: 10px;
    font-size: 16px;
    border-radius: 5px;
    border: 1px solid #ccc;
}

#editForm input:focus {
    border-color: #536DFE; /* Add a blue border on focus */
}

#residentProfilePic {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    margin-bottom: 15px;
    object-fit: cover; /* Ensure the image is properly cropped */
    display: block;
    margin-left: auto;
    margin-right: auto;
}


.custom-divider {
    border-top: 1px solid #ccc;
    margin: 30px 0;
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

    <div class="main-content">
        <header>
            <h2>Resident List</h2>
        </header>
        <div class = "custom-divider"> </div>

           
        <div class="block-section">
        <!-- Block Filter -->
        <div class="filter-container">
<form method="GET" action="">
    <label for="block">Block:</label>
    <select name="block" id="block" onchange="this.form.submit()">
        <?php for ($block = 1; $block <= 13; $block++): ?>
            <option value="<?= $block ?>" <?= ($block == intval($blockFilterGrid)) ? 'selected' : '' ?>>
                <?= $block ?>
            </option>
        <?php endfor; ?>
    </select>
    <input type="hidden" name="block_table" value="<?= htmlspecialchars($blockFilterTable) ?>">
    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
    <input type="hidden" name="page" value="<?= $page ?>">
</form>

        </div>

        <div class="status-section">
    <div class="status-item">
        <div class="status-indicator green"></div> Occupied
    </div>
    <div class="status-item">
        <div class="status-indicator red"></div> Vacant
    </div>
</div>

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


<div class="block-sections">
    <!-- Filter Section -->
    <div class="filter-container">
<form method="GET" action="">
    <label for="block_table">Select Block:</label>
    <select name="block_table" id="block_table" onchange="this.form.submit()">
        <option value="">All</option>
        <?php for ($block = 1; $block <= 13; $block++): ?>
            <option value="<?= $block ?>" <?= ($block == intval($blockFilterTable)) ? 'selected' : '' ?>>
                Block <?= $block ?>
            </option>
        <?php endfor; ?>
    </select>
    <input type="hidden" name="block" value="<?= htmlspecialchars($blockFilterGrid) ?>">
    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
    <input type="hidden" name="page" value="<?= $page ?>">
</form>

    </div>
    <!-- Search Form -->
<form method="GET" action="">
    <input type="text" name="search" placeholder="Search Resident" value="<?= htmlspecialchars($search) ?>" style="padding: 8px; width: 300px; border: 1px solid #ccc; border-radius: 4px;">
    <input type="hidden" name="block" value="<?= htmlspecialchars($blockFilterGrid) ?>">
    <input type="hidden" name="block_table" value="<?= htmlspecialchars($blockFilterTable) ?>">
    <input type="hidden" name="page" value="<?= $page ?>">
    <button type="submit" style="padding: 8px 16px; background-color: #4a90e2; color: #fff; border: none; border-radius: 4px; cursor: pointer;">Search</button>
</form>

<!-- Resident Details Table -->
    <div class="table-container">
        <?php if (empty($residents)): ?>
            <p>No residents found for the selected block.</p>
        <?php else: ?>
            <table id="residentTable">
                <thead>
                    <tr>
                        <th width="25px" onclick="sortTable(0)">No.</th>
                        <th>Profile Picture</th>
                        <th onclick="sortTable(1)">Name</th>
                        <th onclick="sortTable(2)">Email</th>
                        <th onclick="sortTable(3)">Phone Number</th>
                        <th onclick="sortTable(4)">Unit</th>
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
</div>


<!-- Edit Resident Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Resident</h2>
            <span class="close-btn">&times;</span>
        </div>
        <img id="residentProfilePic" src="default-profile.jpg" alt="Profile Picture">
        <form id="editForm" action="editResident.php" method="POST">
            <input type="hidden" id="userId" name="user_id">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name" readonly><br>

            <label for="email">Email:</label>
            <input type="email" id="email" name="email" readonly><br>

            <label for="unit">Unit:</label>
            <input type="text" id="unit" name="unit" required><br>

            <label for="phone">Phone Number:</label>
            <input type="text" id="phone" name="phone" readonly><br>

            <button type="submit">Save Changes</button>
        </form>
        <button id="deleteBtn" onclick="deleteResident()">Delete Resident</button>
    </div>
</div>
</div>

    <!-- Pagination -->
<div class="pagination">
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?= $i ?>&block=<?= urlencode($blockFilterGrid) ?>&block_table=<?= urlencode($blockFilterTable) ?>&search=<?= urlencode($search) ?>" class="<?= $i === $page ? 'active' : '' ?>">
            <?= $i ?>
        </a>
    <?php endfor; ?>
</div>

    <!-- Floating Button for Adding Announcement -->
    <button class="floating-button" onclick="window.location.href='adduser.php'">
        <i class="fas fa-plus"></i>
    </button>

    <?php include('footer_admin.php'); ?>
        <script>

    let lastClickedColumn = null; // Tracks the last clicked column index
    const sortDirections = {}; // Tracks the sorting direction for each column (true = ascending, false = descending)

    // Function to sort the table based on column index
    function sortTable(columnIndex) {
        const table = document.getElementById("residentTable");
        const rows = Array.from(table.rows).slice(1); // Get all rows except the header row
        let sortedRows;

        // Determine the sort direction for this column
        const isAscending = (lastClickedColumn === columnIndex) ? !sortDirections[columnIndex] : true;

        // Set the sort direction for the current column
        sortDirections[columnIndex] = isAscending;

        // Set the current column as the last clicked one
        lastClickedColumn = columnIndex;

        // Sorting logic based on column type (numeric or string)
        if (columnIndex === 0 || columnIndex === 4) { // Handle numeric columns like No. and Unit
            sortedRows = rows.sort((a, b) => {
                const cellA = parseInt(a.cells[columnIndex].innerText.trim());
                const cellB = parseInt(b.cells[columnIndex].innerText.trim());

                return isAscending ? cellA - cellB : cellB - cellA;
            });
        } else { // Handle string columns
            sortedRows = rows.sort((a, b) => {
                const cellA = a.cells[columnIndex].innerText.trim().toLowerCase();
                const cellB = b.cells[columnIndex].innerText.trim().toLowerCase();
                return isAscending
                    ? (cellA > cellB ? 1 : cellA < cellB ? -1 : 0)
                    : (cellB > cellA ? 1 : cellB < cellA ? -1 : 0);
            });
        }

        // Reattach the sorted rows to the table
        sortedRows.forEach(row => table.appendChild(row));
    }

// Modal handling
const modal = document.getElementById('editModal');
const closeModal = document.getElementsByClassName('close-btn')[0];
const editButtons = document.querySelectorAll('.edit-btn');
const editForm = document.getElementById('editForm');

// Open modal when edit button is clicked
editButtons.forEach(button => {
    button.addEventListener('click', function () {
        document.getElementById('userId').value = button.getAttribute('data-user-id');
        document.getElementById('name').value = button.getAttribute('data-name');
        document.getElementById('email').value = button.getAttribute('data-email');
        document.getElementById('unit').value = button.getAttribute('data-unit');
        document.getElementById('phone').value = button.getAttribute('data-phone');

        // Set profile picture
        const profilePic = button.getAttribute('data-profile');
        const profilePicElement = document.getElementById('residentProfilePic');
        if (profilePic !== 'No Picture' && profilePic) {
            profilePicElement.src = profilePic; // Use the provided profile picture URL
        } else {
            profilePicElement.src = 'userprofile_image/profile-circle.svg'; // Set a default image if no profile picture
        }

        // Fade in effect for opening modal
        modal.style.display = 'block';
        setTimeout(() => modal.style.opacity = 1, 10); // Delay for fade-in effect
    });
});

// Close modal
closeModal.onclick = function () {
    modal.style.opacity = 0;
    setTimeout(() => modal.style.display = 'none', 300); // Delay for fade-out effect
};

// Prevent closing when clicking outside the modal
modal.addEventListener('click', function (event) {
    if (event.target === modal) {
        return; // Prevent closing when clicking outside
    }
});

// Delete resident
function deleteResident() {
    const userId = document.getElementById('userId').value;

    if (confirm('Are you sure you want to delete this resident?')) {
        // Send delete request (use AJAX or redirect to a delete script)
        window.location.href = `deleteResident.php?user_id=${userId}`;
    }
}



</script>
</body>
</html>
