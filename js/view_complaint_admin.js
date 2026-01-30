document.querySelectorAll('.tabs a').forEach(tab => {
    tab.addEventListener('click', function (e) {
        e.preventDefault();

        // Remove active class from all tabs
        document.querySelectorAll('.tabs a').forEach(t => t.classList.remove('active'));

        // Add active class to the clicked tab
        this.classList.add('active');

        // Toggle visibility of the sections
        const openSection = document.getElementById('open-in-progress');
        const completedSection = document.getElementById('completed');

        if (this.id === 'openTab') {
            openSection.style.display = 'block';
            completedSection.style.display = 'none';
        } else {
            openSection.style.display = 'none';
            completedSection.style.display = 'block';
        }
    });
});
