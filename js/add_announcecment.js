document.getElementById('file').addEventListener('change', function (event) {
    const fileInput = event.target;
    const file = fileInput.files[0];
    const formData = new FormData();
    formData.append('file', file);

    const messageElement = document.getElementById('file-upload-message');
    messageElement.textContent = ''; // Clear previous messages

    // Send the file using AJAX
    fetch('upload_file.php', {
        method: 'POST',
        body: formData,
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.success) {
                messageElement.textContent = data.message; // Show success message
                messageElement.style.color = 'green';
            } else {
                messageElement.textContent = data.message; // Show error message
                messageElement.style.color = 'red';
            }
        })
        .catch((error) => {
            console.error('Error uploading file:', error);
            messageElement.textContent = 'An error occurred while uploading the file.';
            messageElement.style.color = 'red';
        });
});
