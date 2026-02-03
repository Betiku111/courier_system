document.addEventListener('DOMContentLoaded', function() {
    // Navigation
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    const navLinks = document.querySelectorAll('.nav-link');
    const sections = document.querySelectorAll('.section');
    const authLink = document.getElementById('auth-link');

    // Check if user is logged in
    const user = JSON.parse(localStorage.getItem('user'));
    if (user) {
        authLink.textContent = 'Logout';
        authLink.dataset.section = 'logout';
    }

    // Hamburger menu toggle
    hamburger.addEventListener('click', function() {
        hamburger.classList.toggle('active');
        navMenu.classList.toggle('active');
    });

    // Navigation link clicks
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Handle logout
            if (this.dataset.section === 'logout') {
                localStorage.removeItem('user');
                window.location.reload();
                return;
            }
            
            // Change active nav link
            navLinks.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
            
            // Show corresponding section
            const sectionId = this.dataset.section;
            sections.forEach(section => {
                section.classList.remove('active');
                if (section.id === sectionId) {
                    section.classList.add('active');
                }
            });
            
            // Close mobile menu
            hamburger.classList.remove('active');
            navMenu.classList.remove('active');
        });
    });

    // Auth tabs
    const tabLinks = document.querySelectorAll('.tab-link');
    const authForms = document.querySelectorAll('.auth-form');

    tabLinks.forEach(tab => {
        tab.addEventListener('click', function() {
            const tabId = this.dataset.tab;
            
            // Update active tab
            tabLinks.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            // Show corresponding form
            authForms.forEach(form => {
                form.classList.remove('active');
                if (form.id === tabId) {
                    form.classList.add('active');
                }
            });
        });
    });

    // Login form submission
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('backend/login.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    localStorage.setItem('user', JSON.stringify({
                        id: data.user_id,
                        name: data.user_name,
                        role: data.role
                    }));
                    alert('Login successful!');
                    window.location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred during login');
            });
        });
    }

    // Registration form submission
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('backend/register.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert('Registration successful! Please login.');
                    document.querySelector('.tab-link[data-tab="login-tab"]').click();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred during registration');
            });
        });
    }

    // Book parcel form submission
    const bookForm = document.getElementById('book-form');
    const bookingResult = document.getElementById('booking-result');
    const trackingNumberResult = document.getElementById('tracking-number-result');
    
    if (bookForm) {
        bookForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Check if user is logged in
            if (!user) {
                alert('Please login to book a parcel');
                document.querySelector('.nav-link[data-section="login"]').click();
                return;
            }
            
            const formData = new FormData(this);
            
            fetch('backend/book_parcel.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    trackingNumberResult.textContent = data.tracking_no;
                    bookingResult.classList.remove('hidden');
                    bookForm.reset();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while booking the parcel');
            });
        });
    }

    // Track parcel form submission
    const trackForm = document.getElementById('track-form');
    const trackingResults = document.getElementById('tracking-results');
    const statusItems = document.querySelectorAll('.status-item');
    
    if (trackForm) {
        trackForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const trackingNumber = document.getElementById('tracking-number').value;
            
            fetch(`backend/track_parcel.php?tracking_no=${trackingNumber}`)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Update status timeline
                    const statusOrder = ['booked', 'dispatched', 'in transit', 'out for delivery', 'delivered'];
                    const currentStatusIndex = statusOrder.indexOf(data.parcel.status);
                    
                    statusItems.forEach((item, index) => {
                        if (index <= currentStatusIndex) {
                            item.classList.add('active');
                        } else {
                            item.classList.remove('active');
                        }
                    });
                    
                    // Show tracking results
                    trackingResults.classList.remove('hidden');
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while tracking the parcel');
            });
        });
    }
});

// Admin Dashboard Functions
const updateStatusForm = document.getElementById('update-status-form');
if (updateStatusForm) {
    updateStatusForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        fetch('backend/update_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            const resultDiv = document.getElementById('update-status-result');
            resultDiv.classList.remove('hidden');
            if (data.status === 'success') {
                resultDiv.innerHTML = '<p class="success">' + data.message + '</p>';
            } else {
                resultDiv.innerHTML = '<p class="error">' + data.message + '</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating the status');
        });
    });
}

const viewParcelsBtn = document.getElementById('view-parcels-btn');
if (viewParcelsBtn) {
    viewParcelsBtn.addEventListener('click', function() {
        fetch('backend/get_parcels.php')
        .then(response => response.json())
        .then(data => {
            const parcelsList = document.getElementById('parcels-list');
            parcelsList.classList.remove('hidden');
            
            if (data.status === 'success') {
                let html = '<h4>All Parcels</h4>';
                data.parcels.forEach(parcel => {
                    html += `
                        <div class="parcel-item">
                            <h5>Parcel #${parcel.id} (${parcel.tracking_no})</h5>
                            <p class="parcel-detail"><strong>Status:</strong> ${parcel.status}</p>
                            <p class="parcel-detail"><strong>Sender:</strong> ${parcel.sender_name}</p>
                            <p class="parcel-detail"><strong>Receiver:</strong> ${parcel.receiver_name}</p>
                            <p class="parcel-detail"><strong>Created:</strong> ${parcel.created_at}</p>
                        </div>
                    `;
                });
                parcelsList.innerHTML = html;
            } else {
                parcelsList.innerHTML = '<p class="error">' + data.message + '</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while fetching parcels');
        });
    });
}