document.addEventListener("DOMContentLoaded", function () {
    // Load all complaints initially
    showAllComplaints();
});


function showAllComplaints() {
    // Get container for complaints
    const complaintContainer = document.getElementById('complaints-container');

    // Set "All" tab active (if there's a tab element for all complaints)
    const allTab = document.getElementById("all-tab");
    if (allTab) {
        allTab.classList.add("active");
    }

    // Fetch all complaints and insert into the container
    fetch("fetch_complaints.php")
        .then(response => response.text())
        .then(data => {
            if (complaintContainer) {
                complaintContainer.innerHTML = data;
            }
        })
        .catch(error => console.error('Error fetching complaints:', error));
}

function goBack() {
    window.history.back();
}
