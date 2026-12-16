const BASE_URL = "<?= base_url() ?>"; // e.g. http://localhost/kbm/
console.log("BASE_URL:", BASE_URL);

function printInvoice() {
    window.print();
}

document.addEventListener('DOMContentLoaded', function () {
    const EXPIRY_SECONDS = 180;
    const statusEl = document.getElementById('paymentStatus');
    let pollingInterval = null;
    let retryTimeout = null;

    function pollForTransactionStatus() {
        fetch(`${BASE_URL}mpesa/checkout-id`)  // use BASE_URL here
            .then(response => {
                if (!response.ok) throw new Error('Response not OK');
                return response.json();
            })
            .then(data => {
                console.log("Polling response data:", data);

                if (data.transaction_status) {
                    const resultCode = Number(data.transaction_status.ResultCode);
                    console.log("Transaction ResultCode:", resultCode);

                    if (resultCode === 0) {
                        statusEl.textContent = 'Payment successful';
                        statusEl.className = 'text-success mb-3 fw-semibold text-center';
                        clearInterval(pollingInterval);
                    } else if (resultCode === 1032) {
                        statusEl.textContent = 'Payment is processing...';
                        statusEl.className = 'text-primary mb-3 fw-semibold text-center';
                    } else {
                        statusEl.textContent = 'Payment failed';
                        statusEl.className = 'text-danger mb-3 fw-semibold text-center';
                        clearInterval(pollingInterval);
                    }
                } else {
                    statusEl.textContent = 'Checking payment...';
                    statusEl.className = 'text-info mb-3 fw-semibold text-center';
                }
            })
            .catch(error => {
                console.warn("Polling error:", error);
                restartPolling();
            });
    }

    function restartPolling() {
        clearInterval(pollingInterval);
        if (retryTimeout) clearTimeout(retryTimeout);
        statusEl.textContent = 'Checking payment...';
        statusEl.className = 'text-info mb-3 fw-semibold text-center';
        retryTimeout = setTimeout(() => {
            pollingInterval = setInterval(pollForTransactionStatus, 5000);
        }, 2000);
    }

    const checkoutRequestData = window.checkoutRequestData || null;

    if (checkoutRequestData && checkoutRequestData.CheckoutRequestID && checkoutRequestData.timestamp) {
        const checkoutTime = checkoutRequestData.timestamp;
        const now = Math.floor(Date.now() / 1000);
        const elapsed = now - checkoutTime;

        if (elapsed <= EXPIRY_SECONDS) {
            statusEl.textContent = 'Checking payment...';
            statusEl.className = 'text-info mb-3 fw-semibold text-center';
            pollingInterval = setInterval(pollForTransactionStatus, 5000);
        } else {
            restartPolling();
        }
    } else {
        restartPolling();
    }

    window.printInvoice = printInvoice;
});
