// ⚙️ CONFIGURATION - REPLACE WITH YOUR PAYSTACK KEY
const PAYSTACK_PUBLIC_KEY = 'pk_test_YOUR_PAYSTACK_PUBLIC_KEY_HERE';

// Variables
let selectedService = '';
let selectedAmount = 0;
let currentOrderId = '';
let checkInterval = null;

// Select a service
function selectService(service, amount) {
    selectedService = service;
    selectedAmount = amount;
    
    document.getElementById('serviceDisplay').textContent = service.charAt(0).toUpperCase() + service.slice(1);
    document.getElementById('amountDisplay').textContent = '$' + amount.toFixed(2);
    document.getElementById('paymentModal').style.display = 'block';
}

// Close modal
function closeModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target === document.getElementById('paymentModal')) {
        closeModal();
    }
}

// Handle payment form
document.getElementById('paymentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value;
    
    if (!email || !email.includes('@')) {
        alert('Please enter a valid email address');
        return;
    }
    
    const amountInKobo = Math.round(selectedAmount * 100);
    const reference = 'SMS-' + Date.now() + '-' + Math.floor(Math.random() * 1000);
    
    const handler = PaystackPop.setup({
        key: PAYSTACK_PUBLIC_KEY,
        email: email,
        amount: amountInKobo,
        currency: 'USD',
        ref: reference,
        callback: function(response) {
            getNumber(selectedService, email, response.reference);
        },
        onClose: function() {
            // User closed the popup
        }
    });
    
    handler.openIframe();
});

// Get free number from backend
async function getNumber(service, email, reference) {
    const payButton = document.querySelector('.btn-pay');
    payButton.textContent = '⏳ Getting Number...';
    payButton.disabled = true;
    
    try {
        const response = await fetch('get-number.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                service: service,
                email: email,
                reference: reference
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentOrderId = data.orderId;
            document.getElementById('phoneNumber').textContent = data.phone;
            document.getElementById('numberDisplay').classList.remove('hidden');
            document.getElementById('paymentModal').style.display = 'none';
            
            startCheckingSMS(data.orderId);
            document.getElementById('numberDisplay').scrollIntoView({ behavior: 'smooth' });
        } else {
            alert('Error: ' + (data.message || 'No numbers available. Please try again.'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Server error. Please try again.');
    }
    
    payButton.textContent = 'Pay Now';
    payButton.disabled = false;
}

// Check for SMS every 10 seconds
function startCheckingSMS(orderId) {
    const smsDisplay = document.getElementById('smsCode');
    const timerDisplay = document.getElementById('timer');
    const statusMessage = document.getElementById('statusMessage');
    let attempts = 0;
    const maxAttempts = 30;
    
    smsDisplay.textContent = '⏳ Waiting for SMS...';
    smsDisplay.style.color = '#ff9800';
    statusMessage.textContent = '';
    
    if (checkInterval) {
        clearInterval(checkInterval);
    }
    
    checkInterval = setInterval(async () => {
        attempts++;
        timerDisplay.textContent = `Checking for SMS... (${attempts}/${maxAttempts})`;
        
        try {
            const response = await fetch(`check-sms.php?orderId=${orderId}`);
            const data = await response.json();
            
            if (data.code) {
                smsDisplay.textContent = `✅ ${data.code}`;
                smsDisplay.style.color = '#4caf50';
                timerDisplay.textContent = '✅ SMS received!';
                statusMessage.textContent = 'Verification code delivered successfully!';
                statusMessage.style.color = '#4caf50';
                clearInterval(checkInterval);
                checkInterval = null;
            } else if (attempts >= maxAttempts) {
                smsDisplay.textContent = '⏰ Timeout - No SMS received';
                smsDisplay.style.color = '#ff6b6b';
                timerDisplay.textContent = '⏰ Timeout. Please request a new number.';
                statusMessage.textContent = 'No SMS received within 5 minutes. Contact support for refund.';
                statusMessage.style.color = '#ff6b6b';
                clearInterval(checkInterval);
                checkInterval = null;
            }
        } catch (error) {
            console.error('Error checking SMS:', error);
            if (attempts >= maxAttempts) {
                clearInterval(checkInterval);
                checkInterval = null;
            }
        }
    }, 10000);
}

// Reset the page
function resetPage() {
    if (checkInterval) {
        clearInterval(checkInterval);
        checkInterval = null;
    }
    
    document.getElementById('numberDisplay').classList.add('hidden');
    document.getElementById('phoneNumber').textContent = '';
    document.getElementById('smsCode').textContent = '⏳ Waiting for SMS...';
    document.getElementById('smsCode').style.color = '#ff9800';
    document.getElementById('timer').textContent = 'Checking every 10 seconds...';
    document.getElementById('statusMessage').textContent = '';
    currentOrderId = '';
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
}