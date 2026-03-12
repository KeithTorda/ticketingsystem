<?php
require_once '../config/database.php';
checkAuth('client');

$page_title = 'Create Service Request';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'New Service Request']
];

$error = '';
$success = '';

// Get user information for pre-filling
$user_info = null;
try {
    $stmt = $conn->prepare("SELECT name, email, phone, office FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_info = $stmt->fetch();
} catch (Exception $e) {
    error_log("Error fetching user info: " . $e->getMessage());
}

// Define service types
$service_types = [
    'ICT Equipment Repair' => 'Computer, printer, and other ICT equipment repairs',
    'Preventive Maintenance' => 'Regular maintenance and system check-ups',
    'Network Infrastructure Support' => 'Network connectivity, WiFi, and infrastructure issues',
    'Software/System Troubleshooting' => 'Application errors and system problems',
    'User Assistance/Technical Support' => 'General user support and technical assistance',
    'Installation/Configuration' => 'Software and hardware installation and setup',
    'Others' => 'Other ICT-related services'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requesting_office = sanitizeInput($_POST['requesting_office']);
    $requested_by = sanitizeInput($_POST['requested_by']);
    $contact_number = sanitizeInput($_POST['contact_number']);
    $contact_email = sanitizeInput($_POST['contact_email']);
    $service_type = sanitizeInput($_POST['service_type']);
    $service_type_other = sanitizeInput($_POST['service_type_other'] ?? '');
    $description = sanitizeInput($_POST['description']);
    
    // Validation
    if (empty($requesting_office) || empty($requested_by) || empty($description) || empty($service_type)) {
        $error = 'Please fill in all required fields';
    } elseif (empty($contact_number) && empty($contact_email)) {
        $error = 'Please provide at least one contact method (phone or email)';
    } elseif ($service_type === 'Others' && empty($service_type_other)) {
        $error = 'Please specify the service type when selecting "Others"';
    } elseif (strlen($description) < 10) {
        $error = 'Description must be at least 10 characters long';
    } else {
        try {
            // Generate unique ticket ID
            do {
                $ticket_id = generateTicketId();
                $stmt = $conn->prepare("SELECT id FROM tickets WHERE ticket_id = ?");
                $stmt->execute([$ticket_id]);
            } while ($stmt->fetch());
            
            // Prepare title from service type
            $title = $service_type === 'Others' ? $service_type_other : $service_type;
            
            // Insert ticket
            $stmt = $conn->prepare("
                INSERT INTO tickets (
                    ticket_id, client_id, title, description, 
                    requesting_office, contact_number, service_type, service_type_other,
                    category, priority, status, created_at
                ) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'medium', 'submitted', NOW())
            ");
            
            // Set category based on service type for backward compatibility
            $category = $service_type === 'Others' ? 'Other' : $service_type;
            
            $contact_info = $contact_number;
            if ($contact_email && $contact_email !== $user_info['email']) {
                $contact_info .= ($contact_info ? ' / ' : '') . $contact_email;
            }
            
            if ($stmt->execute([
                $ticket_id, 
                $_SESSION['user_id'], 
                $title, 
                $description,
                $requesting_office,
                $contact_info,
                $service_type,
                $service_type_other,
                $category
            ])) {
                // Notification system will handle alerts (no email needed)
                $success = "Your service request has been submitted successfully!<br>Ticket ID: <strong>$ticket_id</strong><br>Check notifications for updates.";
                
                // Clear form
                $_POST = [];
            } else {
                $error = 'An error occurred while submitting your request';
            }
        } catch (Exception $e) {
            error_log("Ticket creation error: " . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
    }
}

include '../includes/header.php';
?>

<style>
    .form-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 2rem;
        margin-bottom: 2rem;
    }

    .form-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--color-text);
        margin-bottom: 0.5rem;
    }

    .form-subtitle {
        color: var(--color-text-muted);
        margin-bottom: 2rem;
    }

    .form-floating {
        margin-bottom: 1.5rem;
    }

    .form-control, .form-select {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        color: var(--color-text);
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
        background: var(--color-card);
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        color: var(--color-text);
    }

    .form-floating label {
        color: var(--color-text-muted);
        font-weight: 500;
    }

    textarea.form-control {
        min-height: 120px;
        resize: vertical;
    }

    .category-card {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        padding: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-bottom: 1rem;
        position: relative;
    }

    .category-card:hover {
        border-color: var(--color-primary);
        background: var(--color-card);
    }

    .category-card.selected {
        border-color: var(--color-primary);
        background: var(--color-primary);
        color: white;
    }

    .category-card.selected .category-desc {
        color: rgba(255, 255, 255, 0.8);
    }

    .category-title {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .category-desc {
        font-size: 0.875rem;
        color: var(--color-text-muted);
        margin: 0;
    }

    .priority-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .priority-option {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
    }

    .priority-option:hover {
        border-color: var(--color-primary);
        background: var(--color-card);
    }

    .priority-option.selected {
        border-color: var(--color-primary);
        background: var(--color-primary);
        color: white;
    }

    .priority-icon {
        font-size: 1.5rem;
        margin-bottom: 0.5rem;
        display: block;
    }

    .priority-low .priority-icon { color: var(--color-success); }
    .priority-medium .priority-icon { color: var(--color-warning); }
    .priority-high .priority-icon { color: var(--color-error); }
    .priority-urgent .priority-icon { color: var(--color-error); }

    .priority-option.selected .priority-icon {
        color: white;
    }

    .priority-label {
        font-weight: 600;
        font-size: 0.9rem;
    }

    .btn-submit {
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        border: none;
        border-radius: 12px;
        color: white;
        font-weight: 600;
        padding: 1rem 2rem;
        font-size: 1rem;
        transition: all 0.3s ease;
        width: 100%;
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    .btn-draft {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        color: var(--color-text);
        font-weight: 600;
        padding: 1rem 2rem;
        font-size: 1rem;
        transition: all 0.3s ease;
        width: 100%;
        margin-bottom: 1rem;
    }

    .btn-draft:hover {
        border-color: var(--color-primary);
        color: var(--color-primary);
    }

    .alert {
        border-radius: 12px;
        border: none;
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
        font-weight: 500;
    }

    .alert-danger {
        background: rgba(239, 68, 68, 0.1);
        color: var(--color-error);
        border-left: 4px solid var(--color-error);
    }

    .alert-success {
        background: rgba(16, 185, 129, 0.1);
        color: var(--color-success);
        border-left: 4px solid var(--color-success);
    }

    .char-count {
        font-size: 0.875rem;
        color: var(--color-text-muted);
        text-align: right;
        margin-top: 0.25rem;
    }

    .tips-card {
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
        border: 1px solid rgba(99, 102, 241, 0.2);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .tips-title {
        color: var(--color-primary);
        font-weight: 600;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .tips-list {
        margin: 0;
        padding-left: 1.25rem;
    }

    .tips-list li {
        color: var(--color-text);
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }

    .service-type-card {
        display: flex;
        align-items: center;
        padding: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-bottom: 1rem;
    }

    .service-type-card:hover {
        border-color: var(--color-primary);
        background: var(--color-card);
    }

    .service-type-card.selected {
        border-color: var(--color-primary);
        background: var(--color-primary);
        color: white;
    }

    .service-type-card.selected .category-desc {
        color: rgba(255, 255, 255, 0.8);
    }

    .form-check {
        margin-top: 0.25rem;
    }

    .form-check-input {
        width: 1.25rem;
        height: 1.25rem;
        margin-right: 0.75rem;
    }

    @media (max-width: 768px) {
        .form-card {
            padding: 1.5rem 1rem;
        }

        .priority-options {
            grid-template-columns: repeat(2, 1fr);
        }

        .d-flex.justify-content-between {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start !important;
        }

        .d-flex.justify-content-between .btn {
            width: 100%;
        }

        .tips-card {
            padding: 1rem;
        }

        .form-title {
            font-size: 1.25rem;
        }
    }

    @media (max-width: 576px) {
        .form-card {
            padding: 1rem;
            margin-left: -0.5rem;
            margin-right: -0.5rem;
        }

        .priority-options {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }

        .priority-option {
            padding: 0.75rem;
        }

        .category-card {
            padding: 0.75rem;
        }

        .content-wrapper {
            padding: 1rem !important;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">ICT Service Request Form</h1>
        <p class="text-muted mb-0">ASC-Luna Campus - ICT Service Request and Ticketing Management System</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>
        Back to Dashboard
    </a>
</div>

<!-- Tips Card -->
<div class="tips-card">
    <h6 class="tips-title">
        <i class="fas fa-lightbulb"></i>
        Instructions
    </h6>
    <ul class="tips-list">
        <li>Fill in all required fields marked with an asterisk (*)</li>
        <li>Provide accurate contact information for follow-up</li>
        <li>Be specific about the ICT issue or service needed</li>
        <li>Select the appropriate service type</li>
        <li>After submission, you will receive a unique Ticket ID</li>
    </ul>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<form method="POST" id="ticketForm">
    <!-- Requester Information -->
    <div class="form-card">
        <h3 class="form-title">Requester Information</h3>
        <p class="form-subtitle">Please provide your office and contact details</p>

        <div class="form-floating mb-3">
            <input 
                type="text" 
                class="form-control" 
                id="requesting_office" 
                name="requesting_office" 
                placeholder="Requesting Office"
                value="<?php echo htmlspecialchars($_POST['requesting_office'] ?? $user_info['office'] ?? ''); ?>"
                required
            >
            <label for="requesting_office">Requesting Office * <small>(e.g., Registrar's Office)</small></label>
        </div>

        <div class="form-floating mb-3">
            <input 
                type="text" 
                class="form-control" 
                id="requested_by" 
                name="requested_by" 
                placeholder="Requested By"
                value="<?php echo htmlspecialchars($_POST['requested_by'] ?? $user_info['name'] ?? ''); ?>"
                required
            >
            <label for="requested_by">Requested By * <small>(Your Name)</small></label>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="form-floating mb-3">
                    <input 
                        type="tel" 
                        class="form-control" 
                        id="contact_number" 
                        name="contact_number" 
                        placeholder="Contact Number"
                        value="<?php echo htmlspecialchars($_POST['contact_number'] ?? $user_info['phone'] ?? ''); ?>"
                    >
                    <label for="contact_number">Cellphone Number</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-floating mb-3">
                    <input 
                        type="email" 
                        class="form-control" 
                        id="contact_email" 
                        name="contact_email" 
                        placeholder="Email Address"
                        value="<?php echo htmlspecialchars($_POST['contact_email'] ?? $user_info['email'] ?? ''); ?>"
                    >
                    <label for="contact_email">Email Address</label>
                </div>
            </div>
        </div>
        <small class="text-muted">* At least one contact method is required</small>
    </div>

    <!-- Service Type Selection -->
    <div class="form-card">
        <h3 class="form-title">Service Type</h3>
        <p class="form-subtitle">Select the type of ICT service you need</p>

        <input type="hidden" id="service_type" name="service_type" value="<?php echo htmlspecialchars($_POST['service_type'] ?? ''); ?>" required>
        
        <?php foreach ($service_types as $type_name => $type_desc): ?>
            <div class="category-card service-type-card" onclick="selectServiceType('<?php echo htmlspecialchars($type_name); ?>')">
                <div class="d-flex align-items-start">
                    <div class="form-check me-3">
                        <input class="form-check-input" type="radio" name="service_type_radio" id="service_<?php echo str_replace(' ', '_', $type_name); ?>" value="<?php echo htmlspecialchars($type_name); ?>">
                    </div>
                    <div class="flex-grow-1">
                        <div class="category-title"><?php echo $type_name; ?></div>
                        <p class="category-desc"><?php echo $type_desc; ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Other Service Type Specification -->
        <div id="other-service-container" style="display: none;" class="mt-3">
            <div class="form-floating">
                <input 
                    type="text" 
                    class="form-control" 
                    id="service_type_other" 
                    name="service_type_other" 
                    placeholder="Specify service type"
                    value="<?php echo htmlspecialchars($_POST['service_type_other'] ?? ''); ?>"
                >
                <label for="service_type_other">Please specify the service type *</label>
            </div>
        </div>
    </div>

    <!-- Description -->
    <div class="form-card">
        <h3 class="form-title">Description of Issue/Request</h3>
        <p class="form-subtitle">Provide a brief description of the problem or request</p>

        <div class="form-floating">
            <textarea 
                class="form-control" 
                id="description" 
                name="description" 
                placeholder="Detailed description"
                style="height: 150px"
                maxlength="1000"
                required
            ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            <label for="description">Detailed Description *</label>
            <div class="char-count">
                <span id="desc-count">0</span>/1000 characters
            </div>
        </div>
    </div>

    <!-- Submit Button -->
    <div class="form-card">
        <div class="d-grid gap-2">
            <button type="submit" class="btn-submit" id="submitBtn">
                <span id="submit-text">
                    <i class="fas fa-paper-plane me-2"></i>
                    Submit Service Request
                </span>
                <span id="submit-loading" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-2"></span>
                    Submitting...
                </span>
            </button>
        </div>
    </div>
</form>

<script>
    // Character counter
    function updateCharCount(inputId, countId, maxLength) {
        const input = document.getElementById(inputId);
        const counter = document.getElementById(countId);
        
        function updateCount() {
            const length = input.value.length;
            counter.textContent = length;
            
            if (length > maxLength * 0.8) {
                counter.style.color = 'var(--color-warning)';
            } else {
                counter.style.color = 'var(--color-text-muted)';
            }
        }
        
        input.addEventListener('input', updateCount);
        updateCount();
    }
    
    updateCharCount('description', 'desc-count', 1000);

    // Service type selection
    function selectServiceType(serviceType) {
        // Remove selected class from all cards
        document.querySelectorAll('.service-type-card').forEach(card => {
            card.classList.remove('selected');
            const radio = card.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        });
        
        // Add selected class to clicked card
        event.target.closest('.service-type-card').classList.add('selected');
        const radio = event.target.closest('.service-type-card').querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        
        // Set hidden input value
        document.getElementById('service_type').value = serviceType;
        
        // Show/hide "Others" specification field
        const otherContainer = document.getElementById('other-service-container');
        const otherInput = document.getElementById('service_type_other');
        
        if (serviceType === 'Others') {
            otherContainer.style.display = 'block';
            otherInput.required = true;
        } else {
            otherContainer.style.display = 'none';
            otherInput.required = false;
            otherInput.value = '';
        }
    }

    // Form submission
    document.getElementById('ticketForm').addEventListener('submit', function(e) {
        const submitText = document.getElementById('submit-text');
        const submitLoading = document.getElementById('submit-loading');
        const submitBtn = document.getElementById('submitBtn');
        
        // Validate service type
        const serviceType = document.getElementById('service_type').value;
        
        if (!serviceType) {
            e.preventDefault();
            alert('Please select a service type');
            return false;
        }
        
        // Validate contact information
        const contactNumber = document.getElementById('contact_number').value.trim();
        const contactEmail = document.getElementById('contact_email').value.trim();
        
        if (!contactNumber && !contactEmail) {
            e.preventDefault();
            alert('Please provide at least one contact method (phone or email)');
            return false;
        }
        
        // Show loading state
        submitText.style.display = 'none';
        submitLoading.style.display = 'inline-block';
        submitBtn.disabled = true;
    });

    // Auto-save functionality
    setInterval(function() {
        const formData = {
            requesting_office: document.getElementById('requesting_office').value,
            requested_by: document.getElementById('requested_by').value,
            contact_number: document.getElementById('contact_number').value,
            contact_email: document.getElementById('contact_email').value,
            service_type: document.getElementById('service_type').value,
            service_type_other: document.getElementById('service_type_other').value,
            description: document.getElementById('description').value
        };
        
        if (formData.description || formData.requesting_office) {
            localStorage.setItem('draft_ict_request', JSON.stringify(formData));
        }
    }, 30000);

    // Load draft on page load
    window.addEventListener('load', function() {
        const draft = localStorage.getItem('draft_ict_request');
        if (draft && !<?php echo $success ? 'true' : 'false'; ?>) {
            try {
                const data = JSON.parse(draft);
                
                if (data.requesting_office) document.getElementById('requesting_office').value = data.requesting_office;
                if (data.requested_by) document.getElementById('requested_by').value = data.requested_by;
                if (data.contact_number) document.getElementById('contact_number').value = data.contact_number;
                if (data.contact_email) document.getElementById('contact_email').value = data.contact_email;
                if (data.description) document.getElementById('description').value = data.description;
                if (data.service_type) selectServiceType(data.service_type);
                if (data.service_type_other) document.getElementById('service_type_other').value = data.service_type_other;
                
                // Update character count
                updateCharCount('description', 'desc-count', 1000);
            } catch (e) {
                console.error('Error loading draft:', e);
            }
        }
    });

    // Clear draft on successful submission
    <?php if ($success): ?>
        localStorage.removeItem('draft_ict_request');
    <?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?> 