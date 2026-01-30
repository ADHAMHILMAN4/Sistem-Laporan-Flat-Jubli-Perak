function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    const header = document.querySelector('.header');

    sidebar.classList.toggle('active');
    mainContent.classList.toggle('active');
    header.classList.toggle('active'); // Toggle active class on header
}


document.querySelector('.back-btn').addEventListener('click', () => {
    window.history.back(); // Navigate back to the previous page
});

