document.addEventListener('DOMContentLoaded', function () {
    const qrScannerModal = document.getElementById('qrScannerModal');
    let html5QrCode;

    if (qrScannerModal) {
        qrScannerModal.addEventListener('shown.bs.modal', function () {
            const qrCodeSuccessCallback = (decodedText, decodedResult) => {
                // Stop scanning after a successful scan
                html5QrCode.stop().then(ignore => {
                    // Send the result to the server
                    fetch('/api/scan_qr.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ student_id: decodedText })
                    })
                    .then(response => response.json())
                    .then(data => {
                        alert(data.message); // Show result to the user
                        // Close the modal automatically
                        const modal = bootstrap.Modal.getInstance(qrScannerModal);
                        modal.hide();
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while logging attendance.');
                    });
                }).catch(err => {
                    console.error("Failed to stop the scanner.", err);
                });
            };

            const config = { fps: 10, qrbox: { width: 250, height: 250 } };
            html5QrCode = new Html5Qrcode("qr-reader");
            html5QrCode.start({ facingMode: "environment" }, config, qrCodeSuccessCallback)
                .catch(err => {
                    console.error("Unable to start scanning.", err);
                    document.getElementById('qr-reader-results').innerHTML = `Error starting scanner: ${err}`;
                });
        });

        qrScannerModal.addEventListener('hidden.bs.modal', function () {
            if (html5QrCode && html5QrCode.isScanning) {
                html5QrCode.stop().catch(err => {
                    console.error("Failed to stop the scanner on modal close.", err);
                });
            }
        });
    }
});