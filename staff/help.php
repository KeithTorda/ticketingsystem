<?php
require_once '../config/database.php';
checkAuth('staff');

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
            <i class="fas fa-user-tie"></i>
        </div>
        <h1>Staff Help & Support</h1>
        <p class="mb-0">Learn how to effectively manage tickets and provide excellent technical support</p>
    </div>
</div>

<!-- Getting Started -->
<div class="help-card">
    <div class="help-content">
        <h3 class="faq-title">
            <i class="fas fa-rocket text-primary"></i>
            Getting Started as Staff
        </h3>
        
        <div class="row">
            <div class="col-md-6">
                <h5>Managing Assigned Tickets</h5>
                <ol class="steps-list">
                    <li>Check "My Tickets" for newly assigned requests</li>
                    <li>Click on any ticket to view full details</li>
                    <li>Update ticket status as you work on issues</li>
                    <li>Add detailed remarks to document your progress</li>
                    <li>Mark tickets as completed when resolved</li>
                </ol>
            </div>
            
            <div class="col-md-6">
                <h5>Updating Ticket Status</h5>
                <ol class="steps-list">
                    <li>Open the ticket you're working on</li>
                    <li>Use the status update buttons</li>
                    <li>Add detailed remarks about your work</li>
                    <li>Keep clients informed of progress</li>
                    <li>Notify admin when tickets are completed</li>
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
                    <span>How do I know when new tickets are assigned to me?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>You'll be notified in several ways:</p>
                    <ul>
                        <li>A notification badge will appear in the navigation</li>
                        <li>Check the "Notifications" page for details</li>
                        <li>Your "My Tickets" count will update</li>
                        <li>Email notifications (if enabled in settings)</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What information should I include when updating tickets?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>When updating ticket status, always include:</p>
                    <ul>
                        <li>What work was performed</li>
                        <li>Current progress or findings</li>
                        <li>Any issues encountered</li>
                        <li>Next steps or expected completion time</li>
                        <li>Any additional information needed from the client</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What are the different ticket statuses I can use?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <ul>
                        <li><strong>Assigned:</strong> Ticket is assigned to you but work hasn't started</li>
                        <li><strong>In Progress:</strong> You are actively working on the issue</li>
                        <li><strong>On Hold:</strong> Work is paused (waiting for parts, client response, etc.)</li>
                        <li><strong>Completed:</strong> Issue is resolved and ready for client verification</li>
                    </ul>
                    <p><strong>Note:</strong> Only admins can close tickets or change them to pending status.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>How do I handle urgent or high-priority tickets?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>For urgent and high-priority tickets:</p>
                    <ul>
                        <li>Address them immediately when assigned</li>
                        <li>Update status frequently to keep clients informed</li>
                        <li>Contact clients directly if needed</li>
                        <li>Escalate to admin if you need additional resources</li>
                        <li>Document all actions taken thoroughly</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFaq(this)">
                    <span>What should I do if I can't resolve a ticket?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>If you encounter issues you can't resolve:</p>
                    <ul>
                        <li>Document what you've tried in the remarks</li>
                        <li>Set status to "On Hold" with detailed explanation</li>
                        <li>Contact your supervisor or admin for guidance</li>
                        <li>Request reassignment if the issue is outside your expertise</li>
                        <li>Keep the client informed of any delays</li>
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
            Need Technical Assistance?
        </h3>
        
        <p class="text-muted mb-4">If you need help with technical issues or system problems:</p>
        
        <div class="contact-grid">
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h5>Contact Admin</h5>
                <p class="text-muted">Reach out to your supervisor for guidance</p>
                <div class="fw-bold text-primary">admin@gmail.com</div>
            </div>
            
            <div class="contact-card">
                <div class="contact-icon">
                    <i class="fas fa-phone"></i>
                </div>
                <h5>IT Hotline</h5>
                <p class="text-muted">For urgent technical support</p>
                <div class="fw-bold text-primary">+63-912-345-9876</div>
                <small class="text-muted">24/7 Support</small>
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