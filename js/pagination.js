let currentPage = 1; // Track the current page
const itemsPerPage = 2; // Number of items to display per page
startIndex = (currentPage - 1) * itemsPerPage + 1;

function fetchNews(page = 1) {
    fetch(`fetch_news.php?page=${page}&limit=${itemsPerPage}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            displayNews(data.news);
            updatePaginationControls(data.total);
        })
        .catch(error => {
            console.error("Error fetching news data:", error);
        });
}

function displayNews(newsData) {
    const forYourInfoContainer = document.getElementById('forYourInfoContainer');
    forYourInfoContainer.innerHTML = ""; // Clear previous content

    if (!newsData || newsData.length === 0) {
        forYourInfoContainer.innerHTML = "<p>No news available at the moment.</p>";
        return;
    }

    newsData.forEach(newsItem => {
        const newsDiv = document.createElement('div');
        newsDiv.className = 'news-item';

        const date = new Date(newsItem.created_at).toLocaleDateString();
        const readMoreLink = `news_details.php?id=${newsItem.id}`;

        newsDiv.innerHTML = `
            <h3 class="news-title">${newsItem.title}</h3>
            <p class="news-date">${date}</p>
            <p class="news-content">${newsItem.content.substring(0, 100)}...</p>
            <a href="${readMoreLink}" class="read-more-btn">Read More</a>
        `;

        forYourInfoContainer.appendChild(newsDiv);
    });
}

function updatePaginationControls(totalItems) {
    const paginationControls = document.getElementById('paginationControls');
    paginationControls.innerHTML = ""; // Clear previous buttons

    const totalPages = Math.ceil(totalItems / itemsPerPage);

    // "Previous" button
    const prevButton = document.createElement('button');
    prevButton.textContent = "Previous";
    prevButton.disabled = currentPage === 1; // Disable on first page
    prevButton.addEventListener('click', () => {
        currentPage -= 1;
        fetchNews(currentPage);
    });

    // "Next" button
    const nextButton = document.createElement('button');
    nextButton.textContent = "Next";
    nextButton.disabled = currentPage === totalPages; // Disable on last page
    nextButton.addEventListener('click', () => {
        currentPage += 1;
        fetchNews(currentPage);
    });

    paginationControls.appendChild(prevButton);
    paginationControls.appendChild(nextButton);
}

// Initialize the news display
document.addEventListener("DOMContentLoaded", () => {
    fetchNews(currentPage);
});


// pagination.js

// Function to fetch and display news with pagination
function fetchNews(page = 1) {
    const url = `fetch_news.php?page=${page}`;
    fetch(url)
        .then(response => response.json())
        .then(news => {
            const container = document.getElementById('forYourInfoContainer');
            container.innerHTML = ''; // Clear previous news
            news.forEach(item => {
                const div = document.createElement('div');
                div.classList.add('news-item');
                div.innerHTML = `
                    <h3>${item.title}</h3>
                    <p>${item.content}</p>
                    <p>${item.created_at}</p>
                `;
                container.appendChild(div);
            });

            updatePaginationControls(page);
        })
        .catch(error => {
            console.error('Error fetching news:', error);
        });
}

// Function to update pagination controls based on current page
function updatePaginationControls(currentPage) {
    const paginationContainer = document.getElementById('paginationControls');
    paginationContainer.innerHTML = ''; // Clear previous controls

    // Create previous page button
    const prevButton = document.createElement('button');
    prevButton.innerHTML = 'Previous';
    prevButton.disabled = currentPage <= 1;
    prevButton.onclick = () => fetchNews(currentPage - 1);
    paginationContainer.appendChild(prevButton);

    // Create next page button (assuming there's more than one page)
    const nextButton = document.createElement('button');
    nextButton.innerHTML = 'Next';
    nextButton.onclick = () => fetchNews(currentPage + 1);
    paginationContainer.appendChild(nextButton);
}

// Initialize the news on page load (page 1 by default)
document.addEventListener('DOMContentLoaded', function () {
    fetchNews(1);
});

    </script>