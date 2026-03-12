<?php
require_once '../config/database.php';
checkAuth('admin');

$page_title = 'Help & Support';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Help & Support']
];

include '../includes/header.php';
?>

<style>
    .help-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        margin-bottom: 2rem;
        overflow: hidden;
    }

    .help-header {
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        color: white;
        padding: 2rem;
        text-align: center;
    }

    .help-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 1rem;
    }

    .help-content {
        padding: 2rem;
    }

    .faq-section {
        margin-bottom: 2rem;
    }

    .faq-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--color-text);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .faq-item {
        background: var(--color-bg);
        border-radius: 12px;
        border: 1px solid var(--color-border);
        margin-bottom: 1rem;
        overflow: hidden;
    }

    .faq-question {
        padding: 1rem 1.5rem;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.2s ease;
        font-weight: 500;
        color: var(--color-text);
    }

    .faq-question:hover {
        background: var(--color-card);
    }

    .faq-answer {
        padding: 0 1.5rem 1rem;
        color: var(--color-text-muted);
        display: none;
        border-top: 1px solid var(--color-border);
        background: var(--color-card);
    }

    .faq-answer.show {
        display: block;
    }

    .contact-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }

    .contact-card {
        background: var(--color-bg);
        border: 1px solid var(--color-border);
        border-radius: 12px;
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
    }

    .contact-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .contact-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
        margin: 0 auto 1rem;
    }

    .steps-list {
        list-style: none;
        padding: 0;
        counter-reset: step-counter;
    }

    .steps-list li {
        counter-increment: step-counter;
        margin-bottom: 1rem;
        padding-left: 3rem;
        position: relative;
    }

    .steps-list li::before {
        content: counter(step-counter);
        position: absolute;
        left: 0;
        top: 0;
        width: 2rem;
        height: 2rem;
        background: var(--color-primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.875rem;
    }
</style>

<div class="help-card">
    <div class="help-header">
        <div class="help-icon">
            <i class="fas fa-user-shield"></i>
        </div>
        <h1>Administrator Help & Support</h1>
        <p class="mb-0">Master the system administration and ticket management features</p>
    </div>
</div>

<!-- Getting Started -->
<div class="help-card">
    <div class="help-content">
        <h3 class="faq-title">
            <i class="fas fa-rocket text-primary"></i>
            Administrator Guide
        </h3>
        
        <div class="row">
            <div class="col-md-6">
                <h5>Managing Tickets</h5>
                <ol class="steps-list">
                    <li>Monitor all incoming tickets in "All Tickets"</li>
                    <li>Assign pending tickets to appropriate staff</li>
                    <li>Track progress across all assignments</li>
                    <li>Review completed tickets before closing</li>
                    <li>Generate reports for performance analysis</li>
                </ol>
            </div>
            
            <div class="col-md-6">
                <h5>User Management</h5>
                <ol class="steps-list">
                    <li>Add new users with appropriate roles</li>
                    <li>Edit existing user information and permissions</li>
                    <li>Monitor user activity and performance</li>
                    <li>Deactivate users when access is no longer needed</li>
                    <li>Manage role-based access controls</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- FAQ Section -->
<div class="help-card">
    <div class="help-content">
        <h3 class="faq-title">
            <i class="fas fa-question text-primary"></i>
            Administrator FAQ
        </h3>
        
        <div class="faq-section">
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I assign tickets to staff members?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>To assign tickets:</p>
                    <ul>
                        <li>Go to "All Tickets" and find pending tickets</li>
                        <li>Click the "Assign" button next to any ticket</li>
                        <li>Select an available staff member</li>
                        <li>The ticket status will automatically change to "Assigned"</li>
                        <li>Staff will be notified of the new assignment</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I manage user accounts?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>User management features include:</p>
                    <ul>
                        <li>Add new users with client, staff, or admin roles</li>
                        <li>Edit user information and contact details</li>
                        <li>Activate or deactivate user accounts</li>
                        <li>Reset user passwords when needed</li>
                        <li>Monitor user activity and login history</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I generate and export reports?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>The reporting system provides:</p>
                    <ul>
                        <li>Ticket analytics and performance metrics</li>
                        <li>Staff workload and performance tracking</li>
                        <li>Client activity and satisfaction data</li>
                        <li>Date range filtering for specific periods</li>
                        <li>CSV/Excel export for external analysis</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What should I do with completed tickets?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>For completed tickets:</p>
                    <ul>
                        <li>Review the work done by staff</li>
                        <li>Verify that the issue was properly resolved</li>
                        <li>Check client feedback if available</li>
                        <li>Close the ticket to finalize it</li>
                        <li>Use closed tickets for performance analysis</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I handle escalated issues?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>For escalated or complex issues:</p>
                    <ul>
                        <li>Review the ticket history and staff notes</li>
                        <li>Reassign to more experienced staff if needed</li>
                        <li>Increase priority level if appropriate</li>
                        <li>Contact external vendors if required</li>
                        <li>Keep stakeholders informed of progress</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Contact Support -->
<div class="help-card">
    <div class="help-content">
        <h3 class="faq-title">
            <i class="fas fa-headset text-primary"></i>
            System Support
        </h3>
        
        <p class="text-muted mb-4">For system administration and technical support:</p>
        
        <div class="contact-grid">
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-cog"></i>
                </div>
                <h5>System Settings</h5>
                <p class="text-muted">Configure system-wide settings</p>
                <a href="settings.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-cog me-1"></i>
                    Settings
                </a>
            </div>
            
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <h5>System Reports</h5>
                <p class="text-muted">View comprehensive analytics</p>
                <a href="reports.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-chart-bar me-1"></i>
                    View Reports
                </a>
            </div>
            
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-database"></i>
                </div>
                <h5>Database Management</h5>
                <p class="text-muted">Access database tools and backups</p>
                <div class="fw-bold text-primary">Contact IT Department</div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleFaq(element) {
        const answer = element.nextElementSibling;
        const icon = element.querySelector('i');
        
        if (answer.classList.contains('show')) {
            answer.classList.remove('show');
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        } else {
            // Close all other FAQs
            document.querySelectorAll('.faq-answer.show').forEach(item => {
                item.classList.remove('show');
            });
            document.querySelectorAll('.faq-question i').forEach(icon => {
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
            });
            
            // Open this FAQ
            answer.classList.add('show');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        }
    }
</script>

<?php include '../includes/footer.php'; ?> 