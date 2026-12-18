<?php
// client/proceed-payment.php — Payment PENDING PAYMENT VIEW (Standalone Page)
// Redirect target for "Proceed to Payment" from booking.php modal views.
// Loads booking_id and balance from URL query parameters.
$bookingId = isset($_GET['booking_id']) ? htmlspecialchars($_GET['booking_id'], ENT_QUOTES, 'UTF-8') : '';
$balance   = isset($_GET['balance'])   ? htmlspecialchars($_GET['balance'],   ENT_QUOTES, 'UTF-8') : '';
$deadline  = isset($_GET['deadline'])  ? htmlspecialchars($_GET['deadline'],  ENT_QUOTES, 'UTF-8') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services-Proceeding to Payment</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css">
<head>
<body class="proceed-payment-page">

<!-- Payment PENDING PAYMENT VIEW -->
<div id="paymentModal" class="booking-invoice-modal">
    <div class="booking-invoice-modal-overlay"></div>
    <div class="booking-invoice-modal-card">
        <form id="proceedPaymentForm" enctype="multipart/form-data">
            <div class="booking-invoice-modal-header">
            <h3 class="booking-invoice-modal-title" id="paymentModalTitle">Payment</h3>
            <button type="button" class="booking-invoice-modal-close" id="btnClosePaymentModal" aria-label="Close">
                <a href="booking.php" class="close-link">×</a>
            </button>
        </div>
        <div class="booking-invoice-modal-body">
            <!-- Payment Details card -->
            <div class="invoice-section">
                <div class="invoice-container proceed-payment-card">
                    <h4 class="invoice-section-title">Payment Details</h4>

                    <!-- Row 1: Booking ID (full width) -->
                    <div class="invoice-field invoice-field-full">
                        <label class="invoice-field-label">Booking ID</label>
                        <input type="text" class="invoice-field-box" id="paymentBookingId" readonly value="<?php echo $bookingId ? $bookingId : 'Autofill'; ?>">
                    </div>

                    <!-- Row 2: Payment Option (left) | Balance (right) -->
                    <div class="invoice-grid">
                        <div class="invoice-field">
                            <label class="invoice-field-label">Payment Option</label>
                            <select class="invoice-field-box" id="paymentOptionSelect">
                                <option value="" disabled selected>---------------------</option>
                                <option value="Full Payment">Full Payment</option>
                                <option value="Half Payment">Half Payment</option>
                                <option value="Down Payment">Down Payment</option>
                                <option value="Installment Payment">Installment Payment</option>
                            </select>
                        </div>
                        <div class="invoice-field">
                            <label class="invoice-field-label">Balance</label>
                            <input type="text" class="invoice-field-box" id="paymentBalance" readonly value="<?php echo $balance ? $balance : 'Php 200,000'; ?>">
                        </div>
                    </div>

                    <!-- Row 3: Payment Amount (left) | Payment Deadline (right) -->
                    <div class="invoice-grid">
                        <div class="invoice-field">
                            <label class="invoice-field-label">Payment</label>
                            <input type="text" class="invoice-field-box" id="paymentAmount" placeholder="Input the amount you wish to pay">
                        </div>
                        <div class="invoice-field">
                            <label class="invoice-field-label">Payment Deadline</label>
                            <input type="text" class="invoice-field-box" id="paymentDeadline" readonly value="<?php echo $deadline ? $deadline : '05/26/2027 00:00:00'; ?>">
                        </div>
                    </div>

                    <!-- Row 4: Payment Methods (left) | Proof of Payment (right) -->
                    <div class="invoice-payment-methods-row">
                        <div class="payment-methods-left">
                            <label class="invoice-field-label">Payment Methods:</label>
                            <div class="payment-methods-logos">
                                <div class="payment-methods-logos-row">
                                    <img src="../assets/images/visa.svg" alt="Visa" class="payment-method-logo">
                                    <img src="../assets/images/bdo.svg" alt="BDO" class="payment-method-logo">
                                    <img src="../assets/images/bpi.svg" alt="BPI" class="payment-method-logo">
                                    <img src="../assets/images/metrobank.svg" alt="Metrobank" class="payment-method-logo">
                                </div>
                                <div class="payment-methods-logos-row">
                                    <img src="../assets/images/gcash.svg" alt="Gcash" class="payment-method-logo">
                                    <img src="../assets/images/mastercard.svg" alt="Mastercard" class="payment-method-logo">
                                    <img src="../assets/images/paymaya.svg" alt="PayMaya" class="payment-method-logo">
                                </div>
                            </div>
                            <div class="payment-reference-field">
                                <label class="invoice-field-label">Payment Reference No:</label>
                                <input type="text" class="invoice-field-box" id="paymentReferenceNo" placeholder="Input payment reference no.">
                            </div>
                        </div>
                        <div class="payment-proof-right">
                            <label class="invoice-field-label">Proof of Payment</label>
                            <div class="payment-proof-preview">
                                <img src="../assets/images/package-selector-states.png" alt="Teyvat Travel Services" class="payment-proof-preview-img" id="paymentProofPreviewImg">
                            </div>
                            <button type="button" class="btn-insert-proof" id="btnInsertProof">Insert Proof of Payment</button>
                            <input type="file" id="proofFileInput" name="proof_of_payment" accept="image/png,image/jpeg,image/webp" style="display: none;">
                        </div>
                    </div>
                </div>
            </div>

                        <!-- Customer Support Footer -->
            <div class="invoice-divider"></div>
                        <div class="invoice-support">
                            <h4 class="invoice-support-heading">CUSTOMER SUPPORT</h4>
                            <div class="invoice-contact-row">
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/email-icon.svg" alt="Email" class="invoice-contact-icon-img">
                                    </span> 
                                    <span class="invoice-contact-value">teyvattravelservices@gmail.com</span>
                                </div>
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/phone-icon.svg" alt="Phone" class="invoice-contact-icon-img">
                                    </span>
                                    <span class="invoice-contact-value">(+63) 9123456710</span>
                                </div>
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/location-icon.png" alt="Location" class="invoice-contact-icon-img">
                                    </span>
                                    <span class="invoice-contact-value">Liyue, Teyvat Travel Services</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
<!-- /Payment PENDING PAYMENT VIEW -->

<script>
// Proceed-payment page — close / overlay handlers
function closePaymentModal() {
    var paymentModal = document.getElementById("paymentModal");
    if (!paymentModal) return;
    paymentModal.classList.add("pkg-hidden");
    document.body.style.overflow = "";
}

var btnClosePaymentModal = document.getElementById("btnClosePaymentModal");
if (btnClosePaymentModal) {
    btnClosePaymentModal.addEventListener("click", function(e) {
        e.preventDefault();
        window.location.href = "booking.php";
    });
}

var paymentOverlay = document.querySelector("#paymentModal .booking-invoice-modal-overlay");
if (paymentOverlay) {
    paymentOverlay.addEventListener("click", function() {
        window.location.href = "booking.php";
    });
}

// Reset proof preview on file input change
var fileInput = document.getElementById("proofFileInput");
var proofPreview = document.getElementById("paymentProofPreviewImg");
if (fileInput && proofPreview) {
    fileInput.onchange = function() {
        var file = this.files && this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(evt) {
                proofPreview.src = evt.target.result;
            };
            reader.readAsDataURL(file);
        }
    };
}

// Trigger hidden file input when "Insert Proof of Payment" button is clicked
var btnInsertProof = document.getElementById("btnInsertProof");
if (btnInsertProof && fileInput) {
    btnInsertProof.addEventListener("click", function(e) {
        e.preventDefault();
        fileInput.click();
    });
}
</script>

</body>
</html>
