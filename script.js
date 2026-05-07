// ============ SCREEN MANAGEMENT ============
function showScreen(screenId) {
    document.querySelectorAll('.screen').forEach(screen => {
        screen.classList.remove('active');
    });
    
    const screen = document.getElementById(screenId);
    if (screen) {
        screen.classList.add('active');
    }
    
    if (screenId === 'view-passengers') {
        loadPassengers();
    }
}

function showRegistration() {
    showScreen('passenger-register');
}

function showViewPassengers() {
    showScreen('view-passengers');
}

// ============ REGISTRATION WITH ENCRYPTION ============
async function registerPassenger(event) {
    event.preventDefault();
    
    // Get form values
    const formData = {
        name: document.getElementById('passenger-name').value.trim(),
        username: document.getElementById('passenger-username').value.trim(),
        gender: document.getElementById('passenger-gender').value,
        age: document.getElementById('passenger-age').value.trim(),
        email: document.getElementById('passenger-email').value.trim(),
        passport: document.getElementById('passenger-passport').value.trim(),
        password: document.getElementById('passenger-password').value,
        confirmPassword: document.getElementById('passenger-confirm-password').value
    };
    
    // Validation
    const messageEl = document.getElementById('passenger-register-message');
    
    // Basic validation
    if (!formData.name || !formData.username || !formData.gender || !formData.age || 
        !formData.passport || !formData.password || !formData.confirmPassword) {
        showMessage('passenger-register-message', 'Please fill all required fields!', 'error');
        return;
    }
    
    if (formData.password.length < 8) {
        showMessage('passenger-register-message', 'Password must be at least 8 characters!', 'error');
        return;
    }
    
    if (formData.password !== formData.confirmPassword) {
        showMessage('passenger-register-message', 'Passwords do not match!', 'error');
        return;
    }
    
    if (!/^\d{13,19}$/.test(formData.passport)) {
        showMessage('passenger-register-message', 'Invalid passport number (13-19 digits required)!', 'error');
        return;
    }
    
    // Determine selected encryption method from form
    const selectedMethod = document.getElementById('encryption-method')?.value || 'all';

    // Helper to produce an object matching backend expectations
    function makeEncryptionObject(text, method) {
        if (method === 'all') return MultiEncryption.encryptAll(text || '');
        const out = { caesar: '', vigenere: '', rail: '', columnar: '', hill: '' };
        const t = text || '';
        if (method === 'caesar') out.caesar = CaesarCipher.encrypt(t);
        else if (method === 'vigenere') out.vigenere = VigenereCipher.encrypt(t);
        else if (method === 'rail') out.rail = RailFenceCipher.encrypt(t);
        else if (method === 'columnar') out.columnar = ColumnarCipher.encrypt(t);
        else if (method === 'hill') out.hill = HillCipher.encrypt(t);
        return out;
    }

    // Apply encryption according to selection (either all methods or only the chosen one)
    const encryptedData = {
        name: makeEncryptionObject(formData.name, selectedMethod),
        username: makeEncryptionObject(formData.username, selectedMethod),
        age: makeEncryptionObject(formData.age, selectedMethod),
        email: makeEncryptionObject(formData.email || '', selectedMethod),
        passport: makeEncryptionObject(formData.passport, selectedMethod),
        gender: formData.gender,
        password: formData.password
    };
    
    // Send data to PHP backend
    try {
        const response = await fetch('register.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(encryptedData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showMessage('passenger-register-message', 
                '✅ Passenger registered successfully with 5-layer encryption!', 
                'success'
            );
            
            // Clear form
            event.target.reset();
            
            // Show encryption preview
            showEncryptionPreview(encryptedData);
            
        } else {
            showMessage('passenger-register-message', 
                `❌ Error: ${result.message}`, 
                'error'
            );
        }
    } catch (error) {
        showMessage('passenger-register-message', 
            '❌ Network error. Please try again.', 
            'error'
        );
    }
}

// ============ LOAD PASSENGERS FROM DATABASE ============
async function loadPassengers() {
    const method = document.getElementById('decryption-method').value;
    
    try {
        const response = await fetch(`get_passengers.php?method=${method}`);
        const data = await response.json();
        const passengers = data.passengers || [];
        
        const container = document.getElementById('passengers-list');
        
        if (passengers.length === 0) {
            container.innerHTML = '<div class="message info">No passengers registered yet.</div>';
            return;
        }
        
        // Expose passengers and method globally for per-card decryption controls
        window.latestPassengers = passengers;
        window.latestDecryptionMethod = method;
        
        // If a specific decryption method is selected, decrypt fields client-side
        if (method !== 'all') {
            passengers.forEach(p => {
                try {
                    p.name = MultiEncryption.decryptAll(p.name, method);
                    p.username = MultiEncryption.decryptAll(p.username, method);
                    p.age = MultiEncryption.decryptAll(p.age, method);
                    p.email = p.email && p.email !== 'N/A' ? MultiEncryption.decryptAll(p.email, method) : 'N/A';
                    p.passport = MultiEncryption.decryptAll(p.passport, method);
                } catch (e) {
                    // leave values as-is on error
                }
            });
        }
        
        container.innerHTML = `
            <div class="passengers-grid">
                ${passengers.map(passenger => `
                    <div class="passenger-card">
                        <div class="passenger-header">
                            <h3>Passenger ID: ${passenger.id}</h3>
                            <small>Registered: ${passenger.registration_date}</small>
                        </div>
                        <div class="passenger-info">
                            ${method === 'all' ? `
                                <div class="card-decrypt-controls">
                                    <label>Decrypt With:</label>
                                    <select onchange="handleCardDecrypt(${passenger.id}, this.value)">
                                        <option value="">-- Select --</option>
                                        <option value="caesar">Caesar</option>
                                        <option value="vigenere">Vigenère</option>
                                        <option value="rail">Rail Fence</option>
                                        <option value="columnar">Columnar</option>
                                        <option value="hill">Hill Cipher</option>
                                    </select>
                                    <small class="decrypt-hint">Select a method to decrypt this card's fields</small>
                                </div>
                            ` : ''}
                            <p><strong>Name:</strong> ${passenger.name}</p>
                            <p><strong>Username:</strong> ${passenger.username}</p>
                            <p><strong>Age:</strong> ${passenger.age}</p>
                            <p><strong>Gender:</strong> ${passenger.gender}</p>
                            <p><strong>Email:</strong> ${passenger.email || 'N/A'}</p>
                            <p><strong>Passport:</strong> ${passenger.passport}</p>
                        </div>
                        <div class="encryption-methods">
                            <small>Displayed using: <strong>${method.toUpperCase()}</strong> decryption</small>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
        
    } catch (error) {
        document.getElementById('passengers-list').innerHTML = 
            '<div class="message error">Error loading passengers.</div>';
    }
}

// ============ ENCRYPTION PREVIEW ============
function showEncryptionPreview(encryptedData) {
    console.log('Encrypted Data Preview:', encryptedData);
    
    // Show encryption details in console (respect selected method if present)
    const selectedMethod = document.getElementById('encryption-method')?.value || 'all';
    console.group('Encryption Details');
    if (selectedMethod === 'all') {
        console.log('Caesar Cipher:', {
            name: encryptedData.name.caesar,
            username: encryptedData.username.caesar,
            passport: encryptedData.passport.caesar
        });
        console.log('Vigenère Cipher:', {
            name: encryptedData.name.vigenere,
            username: encryptedData.username.vigenere,
            passport: encryptedData.passport.vigenere
        });
        console.log('Rail Fence:', {
            name: encryptedData.name.rail,
            username: encryptedData.username.rail,
            passport: encryptedData.passport.rail
        });
        console.log('Columnar:', {
            name: encryptedData.name.columnar,
            username: encryptedData.username.columnar,
            passport: encryptedData.passport.columnar
        });
        console.log('Hill Cipher:', {
            name: encryptedData.name.hill,
            username: encryptedData.username.hill,
            passport: encryptedData.passport.hill
        });
    } else {
        const preview = encryptedData;
        console.log(`${selectedMethod.toUpperCase()} Preview:`, {
            name: preview.name[selectedMethod],
            username: preview.username[selectedMethod],
            passport: preview.passport[selectedMethod]
        });
    }
    console.groupEnd();
}

// ============ PASSENGER LOGIN WITH DECRYPTION ============
function showLogin() {
    showScreen('passenger-login');
}

async function loginPassenger(event) {
    event.preventDefault();
    const username = document.getElementById('login-username').value.trim();
    const password = document.getElementById('login-password').value;

    if (!username || !password) {
        showMessage('login-message', 'Please provide username and password.', 'error');
        return;
    }

    // Encrypt username using all methods (REQUIRED for login.php)
    const encryptedUsername = MultiEncryption.encryptAll(username);

    try {
        const response = await fetch('login.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ 
                username: encryptedUsername, 
                password: password 
            })
        });

        const result = await response.json();
        
        if (result.success) {
            showMessage('login-message', '✅ Login successful!', 'success');
            
            // Store passenger data
            window.loggedPassenger = result.passenger;
            
            // Hide login form, show decryption interface
            document.getElementById('login-form').style.display = 'none';
            document.getElementById('logged-passenger').style.display = 'block';
            
            // Show decrypted data
            showLoggedPassenger();
            
        } else {
            showMessage('login-message', `❌ ${result.message}`, 'error');
        }
    } catch (e) {
        showMessage('login-message', '❌ Network error. Please try again.', 'error');
    }
}

function showLoggedPassenger() {
    const container = document.getElementById('logged-passenger-card');
    const method = document.getElementById('user-decryption-method').value;
    const p = window.loggedPassenger;
    
    if (!p) return;

    // Get encrypted data from the passenger object
    // This comes from login.php which returns all encrypted versions
    const encryptions = p.encryptions || {};
    
    // Try to decrypt using the selected method
    let name = 'Not available';
    let username = 'Not available';
    let age = 'Not available';
    let email = 'N/A';
    let passport = 'Not available';
    
    if (encryptions[method]) {
        // Decrypt each field using the selected method
        name = MultiEncryption.decryptAll(encryptions[method].name, method);
        username = MultiEncryption.decryptAll(encryptions[method].username, method);
        age = MultiEncryption.decryptAll(encryptions[method].age, method);
        email = encryptions[method].email ? 
                MultiEncryption.decryptAll(encryptions[method].email, method) : 
                'N/A';
        passport = MultiEncryption.decryptAll(encryptions[method].passport, method);
    }

    // Display the decrypted data
    container.innerHTML = `
        <div class="passenger-card">
            <div class="passenger-header">
                <h3>Your Profile (ID: ${p.id})</h3>
                <small>Registered: ${p.registration_date}</small>
            </div>
            <div class="passenger-info">
                <p><strong>Decryption Method:</strong> ${method.toUpperCase()}</p>
                <p><strong>Name:</strong> ${name}</p>
                <p><strong>Username:</strong> ${username}</p>
                <p><strong>Age:</strong> ${age}</p>
                <p><strong>Gender:</strong> ${p.gender || 'Not specified'}</p>
                <p><strong>Email:</strong> ${email}</p>
                <p><strong>Passport:</strong> ${passport}</p>
            </div>
            <div class="encryption-note">
                <small>Your data is stored with 5 encryption layers. 
                Select different methods above to see how each algorithm decrypts your information.</small>
            </div>
        </div>
    `;
}

function logoutPassenger() {
    window.loggedPassenger = null;
    document.getElementById('login-form').reset();
    document.getElementById('login-form').style.display = 'block';
    document.getElementById('logged-passenger').style.display = 'none';
    document.getElementById('logged-passenger-card').innerHTML = '';
    showMessage('login-message', 'Logged out successfully.', 'info');
}

// Handle per-card decryption when viewing all encryption methods
function handleCardDecrypt(passengerId, method) {
    if (!method) return;
    const passengers = window.latestPassengers || [];
    const passenger = passengers.find(p => p.id == passengerId);
    if (!passenger) return;

    try {
        // Update displayed fields in the DOM for this card
        const cards = document.querySelectorAll('.passenger-card');
        let targetCard = null;
        cards.forEach(c => {
            if (c.querySelector('h3') && c.querySelector('h3').textContent.includes(`Passenger ID: ${passengerId}`)) {
                targetCard = c;
            }
        });

        if (!targetCard) return;

        const paragraphs = targetCard.querySelectorAll('.passenger-info p');
        if (paragraphs.length >= 6) {
            if (passenger.encryptions && passenger.encryptions[method]) {
                const enc = passenger.encryptions[method];
                paragraphs[0].textContent = `Name: ${MultiEncryption.decryptAll(enc.name, method)}`;
                paragraphs[1].textContent = `Username: ${MultiEncryption.decryptAll(enc.username, method)}`;
                paragraphs[2].textContent = `Age: ${MultiEncryption.decryptAll(enc.age, method)}`;
                // Gender stays the same (paragraph 3)
                paragraphs[4].textContent = `Email: ${enc.email ? MultiEncryption.decryptAll(enc.email, method) : 'N/A'}`;
                paragraphs[5].textContent = `Passport: ${MultiEncryption.decryptAll(enc.passport, method)}`;
            }
        }
    } catch (e) {
        console.error('Card decrypt error', e);
    }
}

// ============ MESSAGE FUNCTIONS ============
function showMessage(elementId, message, type) {
    const element = document.getElementById(elementId);
    if (element) {
        element.innerHTML = `<div class="message ${type}">${message}</div>`;
        
        if (type === 'success' || type === 'info') {
            setTimeout(() => {
                element.innerHTML = '';
            }, 5000);
        }
    }
}

// ============ INITIALIZATION ============
function initialize() {
    showScreen('passenger-register');
    console.log('Multi-Encryption System Initialized');
}

// Start application
document.addEventListener('DOMContentLoaded', initialize);