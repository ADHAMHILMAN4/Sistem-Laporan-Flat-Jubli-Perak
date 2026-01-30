function goBack() {
    window.history.back();
}


// Function to show all news (both read and unread)
function showAllNews() {
    const allTab = document.getElementById('all-tab');
    const unreadTab = document.getElementById('unread-tab');
    const cards = document.querySelectorAll('.complaint-card');

    // Toggle active tab styles
    allTab.classList.add('active');
    unreadTab.classList.remove('active');

    // Display all news items
    cards.forEach(card => {
        card.style.display = 'block';
    });
}

// Function to show only unread news
function showUnreadNews() {
    const allTab = document.getElementById('all-tab');
    const unreadTab = document.getElementById('unread-tab');
    const cards = document.querySelectorAll('.complaint-card');

    // Toggle active tab styles
    unreadTab.classList.add('active');
    allTab.classList.remove('active');

    // Display only unread news items
    cards.forEach(card => {
        if (card.getAttribute('data-read') === 'false') {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// Event listeners to attach the functions to the tab clicks
document.getElementById('all-tab').addEventListener('click', showAllNews);
document.getElementById('unread-tab').addEventListener('click', showUnreadNews);
