/**
 * wizard.js — 8-Step PAN Card Application Wizard
 * Handles step navigation, dynamic Step 2, file previews,
 * AJAX session saves, CSRF, and final submission.
 */

'use strict';

// ── State ────────────────────────────────────────────────────────
let currentStep = 1;
let totalSteps = 8;
let csrfToken = document.getElementById('csrfToken')?.value || '';
let isStep2Skipped = false;

// Services that skip Step 2 entirely
const SKIP_STEP2 = ['Apply New PAN Card', 'PAN 2.0 with QR'];

// ── DOM Refs ─────────────────────────────────────────────────────
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const submitBtn = document.getElementById('submitBtn');
const stepCounter = document.getElementById('stepCounter');
const alertBox = document.getElementById('wizardAlert');

// ── Bootstrap Modal ──────────────────────────────────────────────
const successModalEl = document.getElementById('successModal');
const successModal = successModalEl ? new bootstrap.Modal(successModalEl) : null;

// ════════════════════════════════════════════════════════════════
//  STEP INDICATOR UI
// ════════════════════════════════════════════════════════════════
function updateStepIndicator(step) {
    document.querySelectorAll('.step-item').forEach(item => {
        const n = parseInt(item.dataset.step);
        item.classList.remove('active', 'complete');
        if (n < step) item.classList.add('complete');
        else if (n === step) item.classList.add('active');
    });

    document.querySelectorAll('.step-line').forEach(line => {
        const after = parseInt(line.dataset.after);
        line.classList.toggle('complete', after < step);
    });

    // Hide Step 2 indicator node when skipping
    const step2Item = document.querySelector('.step-item[data-step="2"]');
    const step2Line = document.querySelector('.step-line[data-after="1"]');
    if (step2Item) step2Item.style.opacity = isStep2Skipped ? '.35' : '1';
    if (step2Line) step2Line.style.opacity = isStep2Skipped ? '.35' : '1';
}

// ════════════════════════════════════════════════════════════════
//  SHOW/HIDE STEPS
// ════════════════════════════════════════════════════════════════
function showStep(step) {
    document.querySelectorAll('.form-step').forEach(el => {
        el.classList.remove('active');
    });
    const panel = document.getElementById('step' + step);
    if (panel) {
        panel.classList.add('active');
    }

    currentStep = step;
    updateStepIndicator(step);
    updateNavButtons();
    stepCounter.textContent = `Step ${step} of ${totalSteps}`;

    if (step === 7) renderStep7();
    if (step === 8) populateReview();

    // Scroll wizard to top with offset for sticky header
    const card = document.querySelector('.wizard-card');
    if (card) {
        const y = card.getBoundingClientRect().top + window.scrollY - 180;
        window.scrollTo({ top: y, behavior: 'smooth' });
    }

    clearAlert();
}

// ════════════════════════════════════════════════════════════════
//  NAV BUTTONS
// ════════════════════════════════════════════════════════════════
function updateNavButtons() {
    prevBtn.disabled = (currentStep === 1);
    nextBtn.classList.toggle('d-none', currentStep === totalSteps);
    submitBtn.classList.toggle('d-none', currentStep !== totalSteps);
}

// ════════════════════════════════════════════════════════════════
//  ALERT
// ════════════════════════════════════════════════════════════════
function showAlert(msg, type = 'danger') {
    alertBox.className = `alert alert-${type} d-block`;
    alertBox.innerHTML = `<i class="fa-solid fa-${type === 'danger' ? 'circle-exclamation' : 'circle-check'} me-2"></i>${msg}`;
    alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
function clearAlert() { alertBox.className = 'd-none'; }

// ════════════════════════════════════════════════════════════════
//  SERVICE SELECTION (STEP 1)
// ════════════════════════════════════════════════════════════════
function initServiceGrid() {
    const options = document.querySelectorAll('.service-option');
    const hiddenInput = document.getElementById('service_type');

    options.forEach(opt => {
        opt.addEventListener('click', () => {
            options.forEach(o => o.classList.remove('selected'));
            opt.classList.add('selected');
            hiddenInput.value = opt.dataset.value;
            clearAlert();
        });
    });
}

function getSelectedService() {
    return document.getElementById('service_type')?.value.trim() || '';
}

// ════════════════════════════════════════════════════════════════
//  DYNAMIC STEP 2
// ════════════════════════════════════════════════════════════════
function renderStep2(service) {
    const body = document.getElementById('step2Body');
    if (!body) return;

    if (SKIP_STEP2.includes(service)) {
        isStep2Skipped = true;
        body.innerHTML = `
            <div class="text-center py-5">
                <i class="fa-solid fa-circle-check text-success fa-3x mb-3"></i>
                <h5 class="text-success">No Additional Details Required</h5>
                <p class="text-muted">New PAN applications do not require any existing PAN details.</p>
            </div>`;
        return;
    }

    isStep2Skipped = false;

    if (service === 'PAN Card Correction') {
        body.innerHTML = `
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label req">Existing PAN Number</label>
                    <input type="text" class="form-control text-uppercase" name="existing_pan" id="existing_pan"
                           placeholder="E.g. ABCDE1234F" maxlength="10" required>
                    <div class="form-text">Enter your current PAN card number</div>
                </div>
                <div class="col-12">
                    <label class="form-label req">What would you like to correct?</label>
                    <div class="change-checkbox-grid">
                        ${buildChangeCheckboxes(['Name', 'Date of Birth', 'Gender', 'Photo', 'Signature', 'Address', 'Contact Details', 'Father Name', 'Mother Name'])}
                    </div>
                </div>
            </div>`;

    } else if (['Duplicate PAN Card', 'Lost / Damaged PAN'].includes(service)) {
        if (service === 'Duplicate PAN Card') {
            body.innerHTML = `
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label req">Existing PAN Number</label>
                        <input type="text" class="form-control text-uppercase" name="existing_pan" id="existing_pan"
                               placeholder="E.g. ABCDE1234F" maxlength="10" required>
                        <div class="form-text">Enter your current PAN card number</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label req">Reason for Duplicate</label>
                        <select class="form-select" name="duplicate_reason" id="duplicate_reason" required>
                            <option value="">-- Select Reason --</option>
                            <option value="Lost">Lost</option>
                            <option value="Damaged">Damaged</option>
                            <option value="Theft">Theft</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-12" id="duplicate_reason_other_wrap" style="display:none;">
                        <label class="form-label req">Please Specify Reason</label>
                        <input type="text" class="form-control" name="duplicate_reason_other" id="duplicate_reason_other"
                               placeholder="Describe reason for duplicate request">
                    </div>
                    <div class="col-12">
                        <div class="info-box">
                            <i class="fa-solid fa-circle-info me-2"></i>
                            A new PAN card with the same details will be issued. Ensure your PAN number is correct.
                        </div>
                    </div>
                </div>`;
            // Conditional Other text box
            const reasonSel = document.getElementById('duplicate_reason');
            if (reasonSel) {
                reasonSel.addEventListener('change', () => {
                    const wrap = document.getElementById('duplicate_reason_other_wrap');
                    if (wrap) wrap.style.display = reasonSel.value === 'Other' ? 'block' : 'none';
                });
            }
        } else {
            // Lost / Damaged PAN
            body.innerHTML = `
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Existing PAN Number <span class="text-muted">(if known)</span></label>
                        <input type="text" class="form-control text-uppercase" name="existing_pan" id="existing_pan"
                               placeholder="E.g. ABCDE1234F" maxlength="10">
                        <div class="form-text">Leave blank if PAN number is not known</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label req">Type of Replacement</label>
                        <div class="d-flex gap-4 mt-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="lost_reason" id="lost_reason_lost" value="Lost" required>
                                <label class="form-check-label" for="lost_reason_lost"><i class="fa-solid fa-triangle-exclamation me-1 text-warning"></i>Lost</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="lost_reason" id="lost_reason_damaged" value="Damaged">
                                <label class="form-check-label" for="lost_reason_damaged"><i class="fa-solid fa-file-circle-xmark me-1 text-danger"></i>Damaged</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-12" id="fir_advisory" style="display:none;">
                        <div class="info-box" style="border-color:#f0ad4e;background:#fffaed;">
                            <i class="fa-solid fa-shield-halved me-2 text-warning"></i>
                            <strong>FIR Recommended:</strong> For lost PAN cards, filing a police FIR is strongly advised. Please upload a copy in the document step.
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="info-box">
                            <i class="fa-solid fa-circle-info me-2"></i>
                            Your PAN number details will be retrieved via your uploaded Identity Proof if PAN number is unknown.
                        </div>
                    </div>
                </div>`;
            // FIR advisory toggle
            document.querySelectorAll('input[name="lost_reason"]').forEach(radio => {
                radio.addEventListener('change', () => {
                    const fir = document.getElementById('fir_advisory');
                    if (fir) fir.style.display = radio.value === 'Lost' ? 'block' : 'none';
                });
            });
        }

    } else if (service === 'Minor to Major PAN') {
        body.innerHTML = `
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label req">Existing PAN Number</label>
                    <input type="text" class="form-control text-uppercase" name="existing_pan" id="existing_pan"
                           placeholder="E.g. ABCDE1234F" maxlength="10" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label req">Guardian's Full Name</label>
                    <input type="text" class="form-control" name="guardian_name" id="guardian_name"
                           placeholder="Guardian's complete name" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label req">Guardian's Relation</label>
                    <select class="form-select" name="guardian_relation" id="guardian_relation" required>
                        <option value="">-- Select Relation --</option>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Court Appointed Guardian">Court Appointed Guardian</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label req">Guardian PAN Number</label>
                    <input type="text" class="form-control text-uppercase" name="guardian_pan" id="guardian_pan"
                           placeholder="E.g. ABCDE1234F" maxlength="10" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label req">Date of Turning 18</label>
                    <input type="date" class="form-control" name="guardian_dob" id="guardian_dob" required>
                </div>
                <div class="col-12">
                    <div class="info-box">
                        <i class="fa-solid fa-circle-info me-2"></i>
                        This service is for applicants who applied as a minor and are now turning 18.
                    </div>
                </div>
            </div>`;

    } else if (service === 'PAN After Marriage') {
        body.innerHTML = `
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label req">Existing PAN Number</label>
                    <input type="text" class="form-control text-uppercase" name="existing_pan" id="existing_pan"
                           placeholder="E.g. ABCDE1234F" maxlength="10" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label req">Name Before Marriage</label>
                    <input type="text" class="form-control" name="previous_name" id="previous_name"
                           placeholder="Your full name before marriage" required>
                </div>
                <div class="col-12">
                    <div class="info-box">
                        <i class="fa-solid fa-circle-info me-2"></i>
                        Please also update your new name in Step 3 (Personal Details).
                    </div>
                </div>
            </div>`;

    } else {
        body.innerHTML = `
            <div class="text-center py-5 text-muted">
                <i class="fa-solid fa-circle-info fa-2x mb-3"></i>
                <p>No additional details required for this service.</p>
            </div>`;
    }

    // Auto-uppercase PAN inputs
    const panInput = document.getElementById('existing_pan');
    if (panInput) {
        panInput.addEventListener('input', () => {
            panInput.value = panInput.value.toUpperCase();
        });
    }
}

function buildChangeCheckboxes(fields) {
    return fields.map(f => `
        <label class="change-check-item">
            <input type="checkbox" name="change_fields[]" value="${f}">
            <span>${f}</span>
        </label>`).join('');
}

// ════════════════════════════════════════════════════════════════
//  STEP VALIDATION (client-side)
// ════════════════════════════════════════════════════════════════
function validateStep(step) {
    clearAlert();

    if (step === 1) {
        if (!getSelectedService()) {
            showAlert('Please select a service type to continue.');
            return false;
        }
        return true;
    }

    if (step === 2 && !isStep2Skipped) {
        const service = getSelectedService();

        const panInput = document.getElementById('existing_pan');

        // PAN validation — required for most services, optional for Lost/Damaged
        if (panInput) {
            const panVal = panInput.value.trim().toUpperCase();
            const panRequired = ['PAN Card Correction', 'Duplicate PAN Card', 'Minor to Major PAN', 'PAN After Marriage'].includes(service);
            if (panRequired) {
                if (!/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(panVal)) {
                    showAlert('Please enter a valid 10-character PAN number (e.g. ABCDE1234F).');
                    panInput.classList.add('is-invalid');
                    panInput.focus();
                    return false;
                }
                panInput.classList.remove('is-invalid');
            } else if (service === 'Lost / Damaged PAN' && panVal.length > 0) {
                // Optional — if provided must be valid format
                if (!/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(panVal)) {
                    showAlert('If provided, PAN number must be a valid 10-character format (e.g. ABCDE1234F).');
                    panInput.classList.add('is-invalid');
                    panInput.focus();
                    return false;
                }
                panInput.classList.remove('is-invalid');
            }
        }

        if (service === 'PAN Card Correction') {
            const checked = document.querySelectorAll('input[name="change_fields[]"]:checked');
            if (checked.length === 0) {
                showAlert('Please select at least one field you want to correct.');
                return false;
            }
        }

        if (service === 'Duplicate PAN Card') {
            const reason = document.getElementById('duplicate_reason')?.value;
            if (!reason) { showAlert('Please select a reason for the duplicate PAN request.'); return false; }
            if (reason === 'Other') {
                const otherText = document.getElementById('duplicate_reason_other')?.value.trim();
                if (!otherText) { showAlert('Please specify the reason for your duplicate PAN request.'); return false; }
            }
        }

        if (service === 'Lost / Damaged PAN') {
            const lostRadio = document.querySelector('input[name="lost_reason"]:checked');
            if (!lostRadio) { showAlert('Please select whether the PAN card was Lost or Damaged.'); return false; }
        }

        if (service === 'Minor to Major PAN') {
            const gName = document.getElementById('guardian_name')?.value.trim();
            const gRel = document.getElementById('guardian_relation')?.value;
            const gPan = document.getElementById('guardian_pan')?.value.trim().toUpperCase();
            const gDob = document.getElementById('guardian_dob')?.value;
            if (!gName) { showAlert('Guardian name is required.'); return false; }
            if (!gRel) { showAlert('Please select guardian relation.'); return false; }
            if (!/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(gPan)) {
                showAlert('Please enter a valid 10-character Guardian PAN.'); return false;
            }
            if (!gDob) { showAlert('Date of turning 18 is required.'); return false; }
        }

        if (service === 'PAN After Marriage') {
            const prev = document.getElementById('previous_name')?.value.trim();
            const currentName = document.getElementById('full_name')?.value.trim();
            if (!prev) { showAlert('Please enter your name before marriage.'); return false; }
            if (currentName && prev && currentName.toLowerCase() === prev.toLowerCase()) {
                showAlert('Current name and previous name must be different.'); return false;
            }
        }
        return true;
    }

    return true;
}

// ════════════════════════════════════════════════════════════════
//  COLLECT STEP DATA → FormData
// ════════════════════════════════════════════════════════════════
function collectStepData(step) {
    const fd = new FormData();
    fd.append('csrf_token', csrfToken);
    fd.append('action', 'save_step');
    fd.append('step', step);

    if (step === 1) {
        fd.append('service_type', getSelectedService());
    }

    if (step === 2 && !isStep2Skipped) {
        ['existing_pan', 'guardian_name', 'guardian_relation', 'guardian_pan', 'guardian_dob', 'previous_name', 'duplicate_reason', 'duplicate_reason_other'].forEach(name => {
            const el = document.getElementById(name);
            if (el) fd.append(name, el.value);
        });
        // Lost/Damaged PAN — radio buttons
        const lostRadio = document.querySelector('input[name="lost_reason"]:checked');
        if (lostRadio) fd.append('lost_reason', lostRadio.value);
        document.querySelectorAll('input[name="change_fields[]"]:checked').forEach(cb => {
            fd.append('change_fields[]', cb.value);
        });
    }

    if (step === 3) {
        ['full_name', 'dob', 'gender', 'aadhaar', 'nationality'].forEach(name => {
            const el = document.getElementById(name) || document.querySelector(`[name="${name}"]`);
            if (el) fd.append(name, el.value);
        });
    }

    if (step === 4) {
        ['father_name', 'mother_name', 'spouse_name', 'guardian_address'].forEach(name => {
            const el = document.getElementById(name);
            if (el) fd.append(name, el.value);
        });
    }

    if (step === 5) {
        ['address_line1', 'address_line2', 'city', 'state', 'pincode', 'country'].forEach(name => {
            const el = document.getElementById(name);
            if (el) fd.append(name, el.value);
        });
    }

    if (step === 6) {
        ['mobile', 'alt_mobile', 'email', 'whatsapp_no'].forEach(name => {
            const el = document.getElementById(name);
            if (el) fd.append(name, el.value);
        });
    }

    if (step === 7) {
        ['photoInput', 'aadhaarInput', 'sigInput', 'panCopyInput', 'suppInput', 'birthInput', 'guardianAadhaarInput', 'idProofInput', 'addressProofInput', 'proofOfLossInput', 'marriageCertInput'].forEach(id => {
            const el = document.getElementById(id);
            if (el?.files[0]) {
                const fieldName = el.name;
                fd.append(fieldName, el.files[0]);
            }
        });
    }

    return fd;
}

// ════════════════════════════════════════════════════════════════
//  SAVE STEP TO SERVER (Session)
// ════════════════════════════════════════════════════════════════
async function saveStepToSession(step) {
    // Step 2 skip — no server call needed, just advance
    if (step === 2 && isStep2Skipped) return true;

    const fd = collectStepData(step);

    try {
        const res = await fetch('step_handler.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.status !== 'ok') {
            showAlert(data.message || 'An error occurred. Please try again.');
            return false;
        }
        return true;
    } catch (e) {
        showAlert('Network error. Please check your connection and try again.');
        return false;
    }
}

// ════════════════════════════════════════════════════════════════
//  NAVIGATION
// ════════════════════════════════════════════════════════════════
async function nextStep() {
    if (!validateStep(currentStep)) return;

    nextBtn.disabled = true;
    nextBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';

    const saved = await saveStepToSession(currentStep);
    nextBtn.disabled = false;
    nextBtn.innerHTML = 'Next Step <i class="fa-solid fa-arrow-right ms-2"></i>';

    if (!saved) return;

    let nextStepNum = currentStep + 1;

    // Skip Step 2 logic
    if (nextStepNum === 2 && isStep2Skipped) {
        nextStepNum = 3;
    }

    showStep(nextStepNum);
}

function prevStep() {
    let prevStepNum = currentStep - 1;

    // Skip Step 2 logic going backward
    if (prevStepNum === 2 && isStep2Skipped) {
        prevStepNum = 1;
    }

    if (prevStepNum >= 1) showStep(prevStepNum);
}

// ════════════════════════════════════════════════════════════════
//  FILE UPLOAD PREVIEWS
// ════════════════════════════════════════════════════════════════
function initFileUploads() {
    document.querySelectorAll('.upload-input').forEach(input => {
        input.addEventListener('change', function () {
            const previewId = this.dataset.preview;
            const previewEl = document.getElementById(previewId);
            const file = this.files[0];

            if (!file) return;

            // Client-side size check (2MB)
            if (file.size > 2 * 1024 * 1024) {
                showAlert(`File "${file.name}" exceeds 2MB limit. Please choose a smaller file.`);
                this.value = '';
                return;
            }

            // Client-side type check
            const allowed = ['image/jpeg', 'image/png', 'application/pdf'];
            if (!allowed.includes(file.type)) {
                showAlert(`Invalid file type for "${this.name}". Allowed: JPG, PNG, PDF.`);
                this.value = '';
                return;
            }

            clearAlert();
            previewEl.classList.add('has-file');

            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = e => {
                    previewEl.innerHTML = `<img src="${e.target.result}" class="preview-img" alt="Preview">`;
                };
                reader.readAsDataURL(file);
            } else {
                // PDF
                previewEl.innerHTML = `
                    <i class="fa-solid fa-file-pdf text-danger fa-2x"></i>
                    <span class="mt-1">${file.name}</span>
                    <span class="text-muted" style="font-size:.75rem">${(file.size / 1024).toFixed(1)} KB</span>`;
            }
        });
    });
}

// ════════════════════════════════════════════════════════════════
//  REVIEW PAGE POPULATION
// ════════════════════════════════════════════════════════════════
async function populateReview() {
    const container = document.getElementById('reviewContent');
    if (!container) return;

    try {
        const fd = new FormData();
        fd.append('action', 'get_session');
        fd.append('csrf_token', csrfToken);
        const res = await fetch('step_handler.php', { method: 'POST', body: fd });
        const resp = await res.json();
        const d = resp.data || {};

        const changeFields = Array.isArray(d.change_fields) ? d.change_fields.join(', ') : (d.change_fields || '—');

        container.innerHTML = `
            <!-- Service -->
            <div class="review-section">
                <div class="review-section-header">
                    <span><i class="fa-solid fa-cog"></i>Service Type</span>
                    <a href="#" class="review-edit-btn" onclick="jumpToStep(1, event)"><i class="fa-solid fa-pen me-1"></i>Edit</a>
                </div>
                <div class="p-3">
                    <span class="service-badge"><i class="fa-solid fa-id-card me-1"></i>${d.service_type || '—'}</span>
                    ${d.existing_pan ? `<div class="mt-2 review-field"><div class="review-field-label">Existing PAN</div><div class="review-field-value">${d.existing_pan}</div></div>` : ''}
                    ${d.guardian_pan ? `<div class="mt-2 review-field"><div class="review-field-label">Guardian PAN</div><div class="review-field-value">${d.guardian_pan}</div></div>` : ''}
                    ${d.guardian_dob ? `<div class="mt-1 review-field"><div class="review-field-label">Date of Turning 18</div><div class="review-field-value">${formatDate(d.guardian_dob)}</div></div>` : ''}
                    ${d.change_fields ? `<div class="mt-1 review-field"><div class="review-field-label">Changes Requested</div><div class="review-field-value">${changeFields}</div></div>` : ''}
                    ${d.previous_name ? `<div class="mt-1 review-field"><div class="review-field-label">Previous Name</div><div class="review-field-value">${d.previous_name}</div></div>` : ''}
                    ${d.guardian_name ? `<div class="mt-1 review-field"><div class="review-field-label">Guardian</div><div class="review-field-value">${d.guardian_name} (${d.guardian_relation || ''})</div></div>` : ''}
                </div>
            </div>

            <!-- Personal -->
            <div class="review-section">
                <div class="review-section-header">
                    <span><i class="fa-solid fa-user"></i>Personal Details</span>
                    <a href="#" class="review-edit-btn" onclick="jumpToStep(3, event)"><i class="fa-solid fa-pen me-1"></i>Edit</a>
                </div>
                <div class="review-grid">
                    ${rv('Full Name', d.full_name)}
                    ${rv('Date of Birth', formatDate(d.dob))}
                    ${rv('Gender', d.gender)}
                    ${rv('Aadhaar', maskAadhaar(d.aadhaar))}
                    ${rv('Nationality', d.nationality)}
                </div>
            </div>

            <!-- Parents -->
            <div class="review-section">
                <div class="review-section-header">
                    <span><i class="fa-solid fa-users"></i>Parents / Family Details</span>
                    <a href="#" class="review-edit-btn" onclick="jumpToStep(4, event)"><i class="fa-solid fa-pen me-1"></i>Edit</a>
                </div>
                <div class="review-grid">
                    ${rv("Father's Name", d.father_name)}
                    ${rv("Mother's Name", d.mother_name)}
                    ${rv("Spouse Name", d.spouse_name)}
                </div>
            </div>

            <!-- Address -->
            <div class="review-section">
                <div class="review-section-header">
                    <span><i class="fa-solid fa-map-marker-alt"></i>Address</span>
                    <a href="#" class="review-edit-btn" onclick="jumpToStep(5, event)"><i class="fa-solid fa-pen me-1"></i>Edit</a>
                </div>
                <div class="review-grid">
                    ${rv('Address Line 1', d.address_line1)}
                    ${rv('Address Line 2', d.address_line2)}
                    ${rv('City', d.city)}
                    ${rv('State', d.state)}
                    ${rv('PIN Code', d.pincode)}
                    ${rv('Country', d.country)}
                </div>
            </div>

            <!-- Contact -->
            <div class="review-section">
                <div class="review-section-header">
                    <span><i class="fa-solid fa-phone"></i>Contact Details</span>
                    <a href="#" class="review-edit-btn" onclick="jumpToStep(6, event)"><i class="fa-solid fa-pen me-1"></i>Edit</a>
                </div>
                <div class="review-grid">
                    ${rv('Mobile', d.mobile ? '+91 ' + d.mobile : '')}
                    ${rv('Alternate Mobile', d.alt_mobile ? '+91 ' + d.alt_mobile : '')}
                    ${rv('Email', d.email)}
                    ${rv('WhatsApp', d.whatsapp_no ? '+91 ' + d.whatsapp_no : '')}
                </div>
            </div>

            <!-- Documents -->
            <div class="review-section">
                <div class="review-section-header">
                    <span><i class="fa-solid fa-file-upload"></i>Documents</span>
                    <a href="#" class="review-edit-btn" onclick="jumpToStep(7, event)"><i class="fa-solid fa-pen me-1"></i>Edit</a>
                </div>
                <div class="review-grid">
                    ${rvFile('Applicant Photo', d.photo)}
                    ${d.aadhaar_file ? rvFile('Aadhaar Copy', d.aadhaar_file) : ''}
                    ${rvFile('Signature', d.signature_file)}
                    ${d.pan_copy_file ? rvFile('PAN Copy', d.pan_copy_file) : ''}
                    ${d.id_proof ? rvFile('Proof of Identity', d.id_proof) : ''}
                    ${d.address_proof ? rvFile('Address Proof', d.address_proof) : ''}
                    ${d.proof_of_loss ? rvFile('Proof of Loss (FIR)', d.proof_of_loss) : ''}
                    ${d.marriage_certificate ? rvFile('Marriage Certificate', d.marriage_certificate) : ''}
                    ${d.supporting_doc ? rvFile('Supporting Document', d.supporting_doc) : ''}
                    ${d.birth_certificate ? rvFile('Birth Certificate', d.birth_certificate) : ''}
                    ${d.guardian_aadhaar ? rvFile('Guardian Aadhaar', d.guardian_aadhaar) : ''}
                </div>
            </div>
        `;
    } catch (e) {
        container.innerHTML = '<div class="alert alert-warning">Could not load review data. Please go back and check your entries.</div>';
    }
}

// ════════════════════════════════════════════════════════════════
//  RENDER STEP 7 (DYNAMIC DOCUMENTS)
// ════════════════════════════════════════════════════════════════
function renderStep7() {
    const service = getSelectedService();
    // Reset all
    const allCards = ['doc_photo', 'doc_aadhaar', 'doc_signature', 'doc_pan_copy', 'doc_supporting', 'doc_birth', 'doc_guardian_aadhaar', 'doc_id_proof', 'doc_address_proof', 'doc_proof_of_loss', 'doc_marriage_certificate'];
    allCards.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });

    // Show appropriate cards based on service
    if (service === 'Apply New PAN Card') {
        ['doc_photo', 'doc_aadhaar', 'doc_signature'].forEach(id => document.getElementById(id).style.display = 'block');
    } else if (service === 'PAN Card Correction') {
        ['doc_photo', 'doc_signature', 'doc_pan_copy', 'doc_id_proof', 'doc_supporting'].forEach(id => document.getElementById(id).style.display = 'block');
    } else if (service === 'Minor to Major PAN') {
        ['doc_photo', 'doc_signature', 'doc_birth', 'doc_guardian_aadhaar'].forEach(id => document.getElementById(id).style.display = 'block');
    } else if (service === 'Duplicate PAN Card') {
        ['doc_id_proof', 'doc_address_proof', 'doc_pan_copy'].forEach(id => document.getElementById(id).style.display = 'block');
    } else if (service === 'Lost / Damaged PAN') {
        ['doc_id_proof', 'doc_photo', 'doc_aadhaar', 'doc_proof_of_loss'].forEach(id => document.getElementById(id).style.display = 'block');
    } else if (service === 'PAN After Marriage') {
        ['doc_marriage_certificate', 'doc_id_proof', 'doc_pan_copy'].forEach(id => document.getElementById(id).style.display = 'block');
    } else if (service === 'PAN 2.0 with QR Code') {
        ['doc_photo', 'doc_signature', 'doc_id_proof', 'doc_address_proof'].forEach(id => document.getElementById(id).style.display = 'block');
    } else {
        ['doc_photo', 'doc_aadhaar', 'doc_signature', 'doc_pan_copy'].forEach(id => document.getElementById(id).style.display = 'block');
    }

    // Auto-expand the info panel on first visit
    const content = document.getElementById('docInfoContent');
    if (content && content.style.display === 'none') {
        content.style.display = 'block';
        const chevron = document.getElementById('docInfoChevron');
        if (chevron) chevron.style.transform = 'rotate(180deg)';
    }
}

// ════════════════════════════════════════════════════════════════
//  TOGGLE DOC INFO PANEL (Step 7)
// ════════════════════════════════════════════════════════════════
function toggleDocInfo() {
    const content = document.getElementById('docInfoContent');
    const chevron = document.getElementById('docInfoChevron');
    if (!content) return;
    const isOpen = content.style.display !== 'none';
    content.style.display = isOpen ? 'none' : 'block';
    if (chevron) chevron.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
}


function rv(label, val) {
    return `<div class="review-field">
        <div class="review-field-label">${label}</div>
        <div class="review-field-value">${val || '<span class="text-muted">—</span>'}</div>
    </div>`;
}
function rvFile(label, val) {
    const icon = val
        ? `<span class="text-success"><i class="fa-solid fa-circle-check me-1"></i>Uploaded</span>`
        : `<span class="text-muted">Not uploaded</span>`;
    return `<div class="review-field">
        <div class="review-field-label">${label}</div>
        <div class="review-field-value">${icon}</div>
    </div>`;
}
function formatDate(d) {
    if (!d) return '';
    const [y, m, dd] = d.split('-');
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return `${dd} ${months[parseInt(m) - 1]} ${y}`;
}
function maskAadhaar(a) {
    if (!a || a.length < 4) return a || '';
    return 'XXXX XXXX ' + a.slice(-4);
}

// ════════════════════════════════════════════════════════════════
//  JUMP TO STEP (from review edit links)
// ════════════════════════════════════════════════════════════════
function jumpToStep(step, event) {
    if (event) event.preventDefault();
    showStep(step);
}

// ════════════════════════════════════════════════════════════════
//  FINAL SUBMIT
// ════════════════════════════════════════════════════════════════
async function submitApplication() {
    if (!validateStep(8)) return;

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting...';
    document.body.style.cursor = 'wait'; // ← loading cursor

    const fd = new FormData();
    fd.append('csrf_token', csrfToken);
    fd.append('action', 'submit');

    try {
        const res = await fetch('step_handler.php', { method: 'POST', body: fd });
        const data = await res.json();

        document.body.style.cursor = 'default'; // reset cursor

        if (data.status === 'ok') {
            document.getElementById('modalAckNo').textContent = data.ack_no || '—';
            const receiptBtn = document.getElementById('downloadReceiptBtn');
            if (receiptBtn) receiptBtn.href = 'receipt.php?ack=' + data.ack_no;

            // Show PDF form button if generated
            if (data.pdf_url) {
                let pdfBtn = document.getElementById('viewPanFormBtn');
                if (!pdfBtn) {
                    pdfBtn = document.createElement('a');
                    pdfBtn.id = 'viewPanFormBtn';
                    pdfBtn.target = '_blank';
                    pdfBtn.className = 'btn btn-outline-danger w-100 mt-2 fw-semibold';
                    pdfBtn.innerHTML = '<i class="fa-solid fa-file-lines me-2"></i>View / Print PAN Application Form';
                    if (receiptBtn) receiptBtn.parentNode.appendChild(pdfBtn);
                }
                pdfBtn.href = data.pdf_url;
            }

            successModal?.show();
        } else {
            showAlert(data.message || 'Submission failed. Please try again.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i>Submit Application';
        }
    } catch (e) {
        document.body.style.cursor = 'default'; // reset cursor on error too
        showAlert('Network error. Please check your connection and try again.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i>Submit Application';
    }
}

// ════════════════════════════════════════════════════════════════
//  STEP 1 → STEP 2 TRANSITION HOOK
// ════════════════════════════════════════════════════════════════
// Called when transitioning FROM step 1, prepopulate step 2
function onArrivingAtStep2() {
    const service = getSelectedService();
    renderStep2(service);
}

// Patch showStep to trigger hooks
const _origShow = showStep;
showStep = function (step) {
    _origShow(step);
    if (step === 2) onArrivingAtStep2();
};

// ════════════════════════════════════════════════════════════════
//  AADHAAR INPUT — digits only
// ════════════════════════════════════════════════════════════════
function initNumericOnly() {
    ['aadhaar', 'mobile', 'alt_mobile', 'whatsapp_no', 'pincode'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '');
        });
    });
}

// ════════════════════════════════════════════════════════════════
//  INIT
// ════════════════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', () => {
    initServiceGrid();
    initFileUploads();
    initNumericOnly();

    // Wire up nav buttons
    nextBtn?.addEventListener('click', async () => {
        if (currentStep === 1) {
            renderStep2(getSelectedService());
        }
        await nextStep();
    });
    prevBtn?.addEventListener('click', prevStep);
    submitBtn?.addEventListener('click', submitApplication);

    // Initialize at step 1
    showStep(1);
});
