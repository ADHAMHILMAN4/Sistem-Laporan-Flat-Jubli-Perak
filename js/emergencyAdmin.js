function showSection(sectionId) {
    const emergencySection = document.getElementById('emergency');
    const contactSection = document.getElementById('contact');
    const emergencyTab = document.getElementById('emergencyTab');
    const contactTab = document.querySelector(".tabs button:nth-child(2)");

    if (sectionId === 'emergency') {
        emergencySection.style.display = 'block';
        contactSection.style.display = 'none';
        emergencyTab.classList.add('active');
        contactTab.classList.remove('active');
    } else if (sectionId === 'contact') {
        contactSection.style.display = 'block';
        emergencySection.style.display = 'none';
        contactTab.classList.add('active');
        emergencyTab.classList.remove('active');
    }
}


function goBack() {
    window.history.back();
}

// Fetch contacts and display them in the contactContainer
fetch('fetch_emergency_contacts.php')
    .then(response => response.json())
    .then(data => {
        const contactContainer = document.getElementById('contactContainer');
        contactContainer.innerHTML = ""; // Clear any existing content

        data.forEach(contact => {
            // Create each contact item with the same structure and styling as before
            const contactDiv = document.createElement('div');
            contactDiv.className = 'directory-item';
            contactDiv.innerHTML = `
                <p class="name">${contact.name}</p>
                <p class="phone-number">${contact.phone_number}</p>
                <a href="tel:${contact.phone_number}" class="call-icon"><i class="fas fa-phone"></i></a>
            `;

            // Append each contact item to the container
            contactContainer.appendChild(contactDiv);
        });
    })
    .catch(error => console.error('Error fetching contacts:', error));

// Fetch "Contact Us" data and display it in the contactUsContainer
fetch('fetch_contact_us.php')
    .then(response => response.json())
    .then(data => {
        const contactUsContainer = document.getElementById('contactUsContainer');
        contactUsContainer.innerHTML = ""; // Clear any existing content

        data.forEach(contact => {
            // Create each contact item with the desired structure
            const contactDiv = document.createElement('div');
            contactDiv.className = 'directory-item';
            
            // Display email as a mailto link, website as an href link, and phone number as a tel link
            let contactContent;
            if (contact.contact_type.toLowerCase().includes('email')) {
                contactContent = `<a href="mailto:${contact.contact_value}">${contact.contact_value}</a>`;
            } else if (contact.contact_type.toLowerCase().includes('website')) {
                contactContent = `<a href="http://${contact.contact_value}" target="_blank">${contact.contact_value}</a>`;
            } else {
                contactContent = `<a href="tel:${contact.contact_value}">${contact.contact_value}</a>`;
            }

            contactDiv.innerHTML = `
                <p>${contact.contact_type}</p>
                <p>${contactContent}</p>
            `;

            // Append each contact item to the container
            contactUsContainer.appendChild(contactDiv);
        });
    })
    .catch(error => console.error('Error fetching contact us data:', error));

