<?php
require_once '../config/database.php';
checkAuth('client');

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
            <i class="fas fa-question-circle"></i>
        </div>
        <h1>Help & Support</h1>
        <p class="mb-0">Get help with submitting and tracking your service requests</p>
    </div>
</div>

<!-- Getting Started -->
<div class="help-card">
    <div class="help-content">
        <h3 class="faq-title">
            <i class="fas fa-rocket text-primary"></i>
            Getting Started
        </h3>
        
        <div class="row">
            <div class="col-md-6">
                <h5>How to Submit a Request</h5>
                <ol class="steps-list">
                    <li>Click "New Request" in the sidebar or dashboard</li>
                    <li>Fill in the request title and detailed description</li>
                    <li>Select the appropriate category for your issue</li>
                    <li>Choose the priority level based on urgency</li>
                    <li>Click "Submit Request" to create your ticket</li>
                </ol>
            </div>
            
            <div class="col-md-6">
                <h5>Tracking Your Requests</h5>
                <ol class="steps-list">
                    <li>Go to "My Requests" to see all your tickets</li>
                    <li>Click on any ticket to view detailed information</li>
                    <li>Check the status timeline for updates</li>
                    <li>Add comments if you need to provide more information</li>
                    <li>Receive notifications when status changes</li>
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
            Frequently Asked Questions
        </h3>
        
        <div class="faq-section">
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How long does it take to get a response to my request?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Response times depend on the priority level of your request:</p>
                    <ul>
                        <li><strong>Urgent:</strong> Within 1-2 hours</li>
                        <li><strong>High:</strong> Within 4-6 hours</li>
                        <li><strong>Medium:</strong> Within 1 business day</li>
                        <li><strong>Low:</strong> Within 2-3 business days</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What information should I include in my request?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>To help us resolve your issue quickly, please include:</p>
                    <ul>
                        <li>A clear description of the problem</li>
                        <li>Any error messages you see</li>
                        <li>When the problem started</li>
                        <li>What you were doing when it occurred</li>
                        <li>Your computer/device information if relevant</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>Can I modify my request after submitting it?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>While you cannot edit the original request, you can:</p>
                    <ul>
                        <li>Add comments with additional information</li>
                        <li>Provide clarifications or updates</li>
                        <li>Ask questions about the progress</li>
                    </ul>
                    <p>Our staff will see your comments and respond accordingly.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What do the different ticket statuses mean?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <ul>
                        <li><strong>Pending:</strong> Your request has been submitted and is waiting to be assigned</li>
                        <li><strong>Assigned:</strong> A staff member has been assigned to work on your request</li>
                        <li><strong>In Progress:</strong> Work is actively being done on your request</li>
                        <li><strong>On Hold:</strong> Your request is temporarily paused (waiting for information or resources)</li>
                        <li><strong>Completed:</strong> Your request has been resolved</li>
                        <li><strong>Closed:</strong> Your request is finished and archived</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I know when my request is updated?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>You'll be notified in several ways:</p>
                    <ul>
                        <li>A notification badge will appear in the top navigation</li>
                        <li>Check the "Notifications" page for detailed updates</li>
                        <li>The ticket status will be updated in "My Requests"</li>
                        <li>You can see the complete timeline in the ticket details</li>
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
            Need More Help?
        </h3>
        
        <p class="text-muted mb-4">If you can't find the answer to your question, contact our support team:</p>
        
        <div class="contact-grid">
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <h5>Submit a Ticket</h5>
                <p class="text-muted">Create a new service request for technical support</p>
                <a href="create-ticket.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i>
                    New Request
                </a>
            </div>
            
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-phone"></i>
                </div>
                <h5>Call Support</h5>
                <p class="text-muted">For urgent issues, call our support hotline</p>
                <div class="fw-bold text-primary">+63-912-345-9876</div>
                <small class="text-muted">Mon-Fri, 8:00 AM - 5:00 PM</small>
            </div>
            
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h5>Email Support</h5>
                <p class="text-muted">Send us an email for non-urgent matters</p>
                <div class="fw-bold text-primary">ascictservices@gmail.com</div>
                <small class="text-muted">Response within 24 hours</small>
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