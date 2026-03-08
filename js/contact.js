const contactForm = document.getElementById('contact-form');
const formMessage = document.getElementById('form-message');
const submitBtn = contactForm.querySelector('.btn-submit');
const btnText = submitBtn.querySelector('.btn-text');
const btnLoading = submitBtn.querySelector('.btn-loading');

contactForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const formData = new FormData(contactForm);
    const data = {
        name: formData.get('name'),
        email: formData.get('email'),
        phone: formData.get('phone'),
        subject: formData.get('subject'),
        message: formData.get('message'),
        newsletter: formData.get('newsletter') ? true : false
    };
    
    if (!validateForm(data)) {
        return;
    }

    submitBtn.disabled = true;
    btnText.style.display = 'none';
    btnLoading.style.display = 'inline-block';
    
    setTimeout(() => {
        showMessage('success', 'Thank you! Your message has been received. We will get back to you soon.');
        contactForm.reset();
        
        submitBtn.disabled = false;
        btnText.style.display = 'inline-block';
        btnLoading.style.display = 'none';
        
        console.log('Form submitted with data:', data);
    }, 1500); 
    
});

function validateForm(data) {

    formMessage.style.display = 'none';
    formMessage.className = 'form-message';
    
    if (data.name.trim().length < 2) {
        showMessage('error', 'Please enter your full name (at least 2 characters).');
        return false;
    }

    if (!validateEmail(data.email)) {
        showMessage('error', 'Please enter a valid email address.');
        return false;
    }

    if (!validatePhone(data.phone)) {
        showMessage('error', 'Please enter a valid phone number.');
        return false;
    }

    if (!data.subject || data.subject === '') {
        showMessage('error', 'Please select a subject.');
        return false;
    }

    if (data.message.trim().length < 10) {
        showMessage('error', 'Please enter a message (at least 10 characters).');
        return false;
    }
    
    return true;
}

function showMessage(type, message) {
    formMessage.textContent = message;
    formMessage.className = `form-message ${type}`;
    formMessage.style.display = 'block';
    
    formMessage.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    
    if (type === 'success') {
        setTimeout(() => {
            formMessage.style.display = 'none';
        }, 5000);
    }
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(String(email).toLowerCase());
}

function validatePhone(phone) {
    const cleanPhone = phone.replace(/[\s\-\(\)]/g, '');
    
    const re = /^(\+94|0)?[1-9]\d{8,9}$/;
    return re.test(cleanPhone);
}

const formInputs = contactForm.querySelectorAll('input, textarea, select');
formInputs.forEach(input => {
    input.addEventListener('blur', function() {
        validateInput(this);
    });
    
    input.addEventListener('input', function() {
        if (this.classList.contains('invalid')) {
            validateInput(this);
        }
    });
});


function validateInput(input) {
    const value = input.value.trim();
    
   
    input.classList.remove('invalid', 'valid');
    
    if (input.hasAttribute('required') && !value) {
        input.classList.add('invalid');
        return false;
    }
    
    if (input.type === 'email' && value) {
        if (!validateEmail(value)) {
            input.classList.add('invalid');
            return false;
        }
    }
    
    if (input.type === 'tel' && value) {
        if (!validatePhone(value)) {
            input.classList.add('invalid');
            return false;
        }
    }
    
    if (value) {
        input.classList.add('valid');
    }
    
    return true;
}

const style = document.createElement('style');
style.textContent = `
    .form-group input.invalid,
    .form-group textarea.invalid,
    .form-group select.invalid {
        border-color: var(--error-color);
        background-color: #fff5f5;
    }
    
    .form-group input.valid,
    .form-group textarea.valid,
    .form-group select.valid {
        border-color: var(--success-color);
    }
    
    .form-group input.invalid:focus,
    .form-group textarea.invalid:focus,
    .form-group select.invalid:focus {
        box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
    }
`;
document.head.appendChild(style);


const phoneInput = document.getElementById('phone');
if (phoneInput) {
    phoneInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
    
        if (value.startsWith('94')) {
       
            value = '+' + value.slice(0, 2) + ' ' + value.slice(2, 4) + ' ' + value.slice(4, 7) + ' ' + value.slice(7);
        } else if (value.startsWith('0')) {
       
            value = value.slice(0, 3) + ' ' + value.slice(3, 6) + ' ' + value.slice(6);
        }
        
        e.target.value = value.trim();
    });
}

const messageTextarea = document.getElementById('message');
if (messageTextarea) {
    const charCounter = document.createElement('div');
    charCounter.style.cssText = 'text-align: right; font-size: 0.9rem; color: var(--text-light); margin-top: 0.5rem;';
    messageTextarea.parentElement.appendChild(charCounter);
    
    function updateCharCounter() {
        const length = messageTextarea.value.length;
        const min = 10;
        const max = 1000;
        
        if (length < min) {
            charCounter.textContent = `${min - length} more characters needed`;
            charCounter.style.color = 'var(--error-color)';
        } else if (length > max) {
            charCounter.textContent = `${length - max} characters over limit`;
            charCounter.style.color = 'var(--error-color)';
        } else {
            charCounter.textContent = `${length}/${max} characters`;
            charCounter.style.color = 'var(--text-light)';
        }
    }
    
    messageTextarea.addEventListener('input', updateCharCounter);
    updateCharCounter();
}

console.log('Contact form handler loaded successfully!');