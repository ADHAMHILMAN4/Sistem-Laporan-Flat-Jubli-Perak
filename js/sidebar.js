document.getElementById('menu-icon').addEventListener('click', function() {
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('overlay');
    var body = document.body; // Get body element

    sidebar.classList.toggle('sidebar-visible');
    overlay.classList.toggle('active');

    // Toggle the body class to disable scrolling
    body.classList.toggle('sidebar-active');
});

document.getElementById('overlay').addEventListener('click', function() {
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('overlay');
    var body = document.body;

    sidebar.classList.remove('sidebar-visible');
    overlay.classList.remove('active');
    body.classList.remove('sidebar-active');
});
