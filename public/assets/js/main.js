document.addEventListener('DOMContentLoaded', function() {
    
    // Application Form Handler
    const appForm = document.getElementById('applicationForm');
    if (appForm) {
        appForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const messageBox = document.getElementById('formMessage');
            const originalBtnText = submitBtn.innerHTML;
            
            // Basic Frontend Validation
            const photo = document.getElementById('photo').files[0];
            const aadhaar = document.getElementById('aadhaar_file').files[0];
            
            if (!photo || !aadhaar) {
                showMessage(messageBox, 'error', 'Please upload both Photo and Aadhaar copy.');
                return;
            }
            
            // Loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Processing...';
            messageBox.innerHTML = '';
            messageBox.className = 'd-none';

            const formData = new FormData(appForm);

            fetch('../app/controllers/ApplicationController.php?action=submit', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;

                if (data.status === 'success') {
                    appForm.reset();
                    const successHtml = `
                        <div class="alert alert-success fs-5">
                            <i class="fa-solid fa-circle-check me-2"></i> ${data.message}
                            <hr>
                            <strong>Acknowledgment Number:</strong> <span class="badge bg-success ms-2 fs-6">${data.ack_no}</span>
                            <br><small class="text-muted mt-2 d-block">Please save this number to track your application.</small>
                        </div>
                    `;
                    messageBox.innerHTML = successHtml;
                    messageBox.className = 'mt-4';
                } else {
                    showMessage(messageBox, 'error', data.message || 'An error occurred during submission.');
                }
            })
            .catch(err => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                showMessage(messageBox, 'error', 'Network error or server unreachable.');
                console.error(err);
            });
        });
    }

    // Tracking Form Handler
    const trackForm = document.getElementById('trackForm');
    if (trackForm) {
        trackForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('trackBtn');
            const resultBox = document.getElementById('trackResult');
            const originalBtnText = submitBtn.innerHTML;
            
            const ackNo = document.getElementById('ack_no').value.trim();
            const mobile = document.getElementById('mobile').value.trim();
            
            if (!ackNo || !mobile) {
                showMessage(resultBox, 'error', 'Please provide both fields.');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
            resultBox.innerHTML = '';
            resultBox.className = 'd-none';

            fetch(`../app/controllers/ApplicationController.php?action=track&ack_no=${encodeURIComponent(ackNo)}&mobile=${encodeURIComponent(mobile)}`)
            .then(response => response.json())
            .then(data => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;

                if (data.status === 'success') {
                    const app = data.data;
                    let badgeClass = 'bg-secondary';
                    if (app.app_status === 'Submitted') badgeClass = 'bg-primary';
                    if (app.app_status === 'In Progress') badgeClass = 'bg-warning text-dark';
                    if (app.app_status === 'Approved') badgeClass = 'bg-success';
                    if (app.app_status === 'Rejected') badgeClass = 'bg-danger';

                    const html = `
                        <div class="card shadow-sm border-0 mt-4">
                            <div class="card-header bg-light-blue text-primary-blue fw-bold">
                                Application Details
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Acknowledgment No
                                    <span class="fw-bold">${app.ack_no}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Applicant Name
                                    <span class="fw-bold">${app.full_name}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Service Type
                                    <span class="fw-bold">${app.service_type}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Submission Date
                                    <span class="fw-bold">${app.created_at}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    Current Status
                                    <span class="badge ${badgeClass} fs-6">${app.app_status}</span>
                                </li>
                            </ul>
                        </div>
                    `;
                    resultBox.innerHTML = html;
                    resultBox.className = 'mt-3';
                } else {
                    showMessage(resultBox, 'error', data.message || 'Application not found.');
                }
            })
            .catch(err => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                showMessage(resultBox, 'error', 'Network error or server unreachable.');
                console.error(err);
            });
        });
    }

    function showMessage(element, type, text) {
        const alertClass = type === 'error' ? 'alert-danger' : 'alert-success';
        const icon = type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check';
        element.innerHTML = `<div class="alert ${alertClass}"><i class="fa-solid ${icon} me-2"></i>${text}</div>`;
        element.className = 'mt-3';
    }
});
