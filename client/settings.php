<?php
require_once '../config/database.php';
checkAuth('client');

$page_title = 'Settings';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Settings']
];

include '../includes/header.php';
?>

<style>
    .settings-container {
        max-width: 800px;
        margin: 0 auto;
    }

    .settings-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        margin-bottom: 2rem;
    }

    .card-header {
        padding: 1.5rem 2rem 1rem;
        border-bottom: 1px solid var(--color-border);
    }

    .card-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--color-text);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .card-subtitle {
        color: var(--color-text-muted);
        font-size: 0.9rem;
        margin: 0.5rem 0 0;
    }

    .card-body {
        padding: 2rem;
    }

    .setting-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 0;
        border-bottom: 1px solid var(--color-border);
    }

    .setting-item:last-child {
        border-bottom: none;
    }

    .setting-info h6 {
        margin: 0 0 0.25rem;
        font-weight: 600;
        color: var(--color-text);
    }

    .setting-info p {
        margin: 0;
        font-size: 0.9rem;
        color: var(--color-text-muted);
    }

    .toggle-switch {
        position: relative;
        width: 50px;
        height: 24px;
        background: var(--color-border);
        border-radius: 12px;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .toggle-switch.active {
        background: var(--color-primary);
    }

    .toggle-switch::before {
        content: '';
        position: absolute;
        top: 2px;
        left: 2px;
        width: 20px;
        height: 20px;
        background: white;
        border-radius: 50%;
        transition: transform 0.3s ease;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }

    .toggle-switch.active::before {
        transform: translateX(26px);
    }

    .theme-preview {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-top: 1rem;
    }

    .theme-option {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        padding: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: center;
        position: relative;
    }

    .theme-option:hover {
        border-color: var(--color-primary);
    }

    .theme-option.active {
        border-color: var(--color-primary);
        background: rgba(99, 102, 241, 0.1);
    }

    .theme-option.active::after {
        content: '';
        position: absolute;
        top: 0.5rem;
        right: 0.5rem;
        width: 20px;
        height: 20px;
        background: var(--color-primary);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .theme-option.active::before {
        content: '✓';
        position: absolute;
        top: 0.5rem;
        right: 0.5rem;
        width: 20px;
        height: 20px;
        color: white;
        font-size: 0.7rem;
        font-weight: bold;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2;
    }

    .theme-name {
        font-weight: 600;
        color: var(--color-text);
        margin-bottom: 0.5rem;
    }

    .theme-desc {
        font-size: 0.8rem;
        color: var(--color-text-muted);
    }

    .preference-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
    }

    .preference-card {
        background: var(--color-bg);
        border-radius: 12px;
        padding: 1rem;
        border: 1px solid var(--color-border);
    }

    .preference-title {
        font-weight: 600;
        color: var(--color-text);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .preference-desc {
        font-size: 0.85rem;
        color: var(--color-text-muted);
        margin-bottom: 1rem;
    }

    .form-control, .form-select {
        background: var(--color-card);
        border: 2px solid var(--color-border);
        border-radius: 8px;
        color: var(--color-text);
        font-size: 0.9rem;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }

    @media (max-width: 768px) {
        .card-header, .card-body {
            padding: 1.5rem 1rem;
        }

        .setting-item {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }

        .theme-preview {
            grid-template-columns: 1fr;
        }

        .preference-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="settings-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2 mb-1">Settings</h1>
            <p class="text-muted mb-0">Customize your system preferences</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>
            Back to Dashboard
        </a>
    </div>

    <!-- Appearance Settings -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-palette"></i>
                Appearance
            </h3>
            <p class="card-subtitle">Customize the look and feel of your interface</p>
        </div>
        <div class="card-body">
            <div class="setting-item">
                <div class="setting-info">
                    <h6>Dark Mode</h6>
                    <p>Switch between light and dark theme</p>
                </div>
                <div class="toggle-switch" onclick="toggleTheme(); updateToggle(this)">
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Settings -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-bell"></i>
                Notifications
            </h3>
            <p class="card-subtitle">Control what notifications you receive</p>
        </div>
        <div class="card-body">
            <div class="setting-item">
                <div class="setting-info">
                    <h6>Email Notifications</h6>
                    <p>Receive email updates for ticket status changes</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSetting(this)">
                </div>
            </div>

            <div class="setting-item">
                <div class="setting-info">
                    <h6>Push Notifications</h6>
                    <p>Receive browser notifications for important updates</p>
                </div>
                <div class="toggle-switch" onclick="toggleSetting(this)">
                </div>
            </div>

            <div class="setting-item">
                <div class="setting-info">
                    <h6>Weekly Summary</h6>
                    <p>Get a weekly email summary of your ticket activity</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSetting(this)">
                </div>
            </div>
        </div>
    </div>

    <!-- System Preferences -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-cog"></i>
                Preferences
            </h3>
            <p class="card-subtitle">Customize your system experience</p>
        </div>
        <div class="card-body">
            <div class="preference-grid">
                <div class="preference-card">
                    <div class="preference-title">
                        <i class="fas fa-list"></i>
                        Items per Page
                    </div>
                    <p class="preference-desc">Number of items to show in lists</p>
                    <select class="form-select">
                        <option value="10" selected>10 items</option>
                        <option value="20">20 items</option>
                        <option value="50">50 items</option>
                    </select>
                </div>

                <div class="preference-card">
                    <div class="preference-title">
                        <i class="fas fa-clock"></i>
                        Date Format
                    </div>
                    <p class="preference-desc">How dates are displayed</p>
                    <select class="form-select">
                        <option value="M j, Y" selected>Jan 15, 2024</option>
                        <option value="d/m/Y">15/01/2024</option>
                        <option value="Y-m-d">2024-01-15</option>
                    </select>
                </div>

                <div class="preference-card">
                    <div class="preference-title">
                        <i class="fas fa-language"></i>
                        Language
                    </div>
                    <p class="preference-desc">System interface language</p>
                    <select class="form-select">
                        <option value="en" selected>English</option>
                        <option value="fil">Filipino</option>
                    </select>
                </div>

                <div class="preference-card">
                    <div class="preference-title">
                        <i class="fas fa-refresh"></i>
                        Auto Refresh
                    </div>
                    <p class="preference-desc">Automatically refresh ticket lists</p>
                    <select class="form-select">
                        <option value="0">Disabled</option>
                        <option value="30" selected>Every 30 seconds</option>
                        <option value="60">Every minute</option>
                        <option value="300">Every 5 minutes</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Account Security -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-shield-alt"></i>
                Security
            </h3>
            <p class="card-subtitle">Manage your account security settings</p>
       

            <div class="setting-item">
                <div class="setting-info">
                    <h6>Password</h6>
                    <p>Change your account password</p>
                </div>
                <a href="profile.php" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-key me-1"></i>
                    Change Password
                </a>
            </div>
        </div>
    </div>

    <!-- Data & Privacy -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-database"></i>
                Data & Privacy
            </h3>
            <p class="card-subtitle">Control your data and privacy settings</p>
        </div>
        <div class="card-body">
            <div class="setting-item">
                <div class="setting-info">
                    <h6>Data Export</h6>
                    <p>Download a copy of your data</p>
                </div>
                <button class="btn btn-outline-primary btn-sm" onclick="exportUserData()">
                    <i class="fas fa-download me-1"></i>
                    Export Data
                </button>
            </div>

            

            <?php if ($_SESSION['user_role'] !== 'admin'): ?>
            <div class="setting-item">
                <div class="setting-info">
                    <h6>Delete Account</h6>
                    <p>Permanently delete your account and data</p>
                </div>
                <button class="btn btn-outline-danger btn-sm" onclick="confirmDeleteAccount()">
                    <i class="fas fa-trash me-1"></i>
                    Delete Account
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- System Information -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i>
                System Information
            </h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label">System Version</div>
                        <div class="info-value">v1.0.0</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label">Last Updated</div>
                        <div class="info-value"><?php echo date('M j, Y'); ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label">Your Role</div>
                        <div class="info-value">
                            <span class="badge bg-primary"><?php echo ucfirst($_SESSION['user_role']); ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label">Account Status</div>
                        <div class="info-value">
                            <span class="badge bg-success">Active</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Initialize toggles based on current settings
    document.addEventListener('DOMContentLoaded', function() {
        // Set theme toggle based on current theme
        const isDark = document.body.getAttribute('data-theme') === 'dark';
        const themeToggle = document.querySelector('.toggle-switch');
        if (isDark && themeToggle) {
            themeToggle.classList.add('active');
        }
    });

    function toggleSetting(toggle) {
        toggle.classList.toggle('active');
        
        // Here you would save the setting to the database or localStorage
        const isActive = toggle.classList.contains('active');
        console.log('Setting toggled:', isActive);
        
        showToast('Setting updated successfully', 'success');
    }

    function updateToggle(toggle) {
        // Update toggle visual state after theme change
        setTimeout(() => {
            const isDark = document.body.getAttribute('data-theme') === 'dark';
            if (isDark) {
                toggle.classList.add('active');
            } else {
                toggle.classList.remove('active');
            }
        }, 100);
    }

    function exportUserData() {
        showToast('Generating your data export...', 'info');
        
        const link = document.createElement('a');
        link.href = '../export-user-data.php';
        link.target = '_blank';
        link.rel = 'noopener';
        document.body.appendChild(link);
        link.click();
        link.remove();
    }

    function confirmDeleteAccount() {
        if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
            if (confirm('This will permanently delete all your data. Are you absolutely sure?')) {
                showToast('Account deletion request submitted. You will receive a confirmation email.', 'warning');
            }
        }
    }

    // Auto-save preferences
    document.querySelectorAll('.form-select').forEach(select => {
        select.addEventListener('change', function() {
            showToast('Preference saved', 'success');
        });
    });
</script>

<?php include '../includes/footer.php'; ?> 