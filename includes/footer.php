    </div> <!-- End content-wrapper -->
</div> <!-- End main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Theme toggle functionality
    function toggleTheme() {
        const body = document.body;
        const icon = document.getElementById('theme-icon');
        
        if (body.getAttribute('data-theme') === 'dark') {
            body.removeAttribute('data-theme');
            icon.className = 'fas fa-moon';
            localStorage.setItem('theme', 'light');
        } else {
            body.setAttribute('data-theme', 'dark');
            icon.className = 'fas fa-sun';
            localStorage.setItem('theme', 'dark');
        }
    }

    // Load saved theme
    document.addEventListener('DOMContentLoaded', function() {
        const savedTheme = localStorage.getItem('theme');
        const icon = document.getElementById('theme-icon');
        
        if (savedTheme === 'dark') {
            document.body.setAttribute('data-theme', 'dark');
            if (icon) icon.className = 'fas fa-sun';
        }
    });

    // Sidebar toggle functionality
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const overlay = document.getElementById('sidebarOverlay');

        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', function() {
                if (window.innerWidth > 768) {
                    // Desktop: toggle sidebar collapse and main content width
                    sidebar.classList.toggle('collapsed');
                    mainContent.classList.toggle('full-width');
                } else {
                    // Mobile: show/hide sidebar with overlay
                    sidebar.classList.toggle('show');
                    overlay.classList.toggle('show');
                }
            });

            // Close sidebar when clicking overlay
            overlay.addEventListener('click', function() {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            });

            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    // Desktop: hide mobile overlay and show sidebar
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                } else {
                    // Mobile: reset desktop states
                    sidebar.classList.remove('collapsed');
                    mainContent.classList.remove('full-width');
                }
            });
        }
    });

    // Toast notification system
    function showToast(message, type = 'info') {
        // Remove existing toasts
        const existingToasts = document.querySelectorAll('.toast-notification');
        existingToasts.forEach(toast => toast.remove());

        // Create toast element
        const toast = document.createElement('div');
        toast.className = `toast-notification toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas ${getToastIcon(type)} me-2"></i>
                <span>${message}</span>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        `;

        // Add toast styles
        const style = document.createElement('style');
        style.textContent = `
            .toast-notification {
                position: fixed;
                top: 20px;
                right: 20px;
                background: var(--color-card);
                border: 1px solid var(--color-border);
                border-radius: 12px;
                padding: 1rem 1.5rem;
                box-shadow: var(--shadow-lg);
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                min-width: 300px;
                max-width: 500px;
                transform: translateX(100%);
                animation: slideIn 0.3s ease forwards;
            }

            .toast-notification.toast-success {
                border-left: 4px solid var(--color-success);
                color: var(--color-success);
            }

            .toast-notification.toast-danger {
                border-left: 4px solid var(--color-error);
                color: var(--color-error);
            }

            .toast-notification.toast-warning {
                border-left: 4px solid var(--color-warning);
                color: var(--color-warning);
            }

            .toast-notification.toast-info {
                border-left: 4px solid var(--color-primary);
                color: var(--color-primary);
            }

            .toast-content {
                display: flex;
                align-items: center;
                flex: 1;
                font-weight: 500;
            }

            .toast-close {
                background: none;
                border: none;
                color: var(--color-text-muted);
                cursor: pointer;
                padding: 0.25rem;
                border-radius: 4px;
                transition: all 0.2s ease;
            }

            .toast-close:hover {
                background: var(--color-bg);
                color: var(--color-text);
            }
            
            [data-theme="dark"] .toast-notification {
                background: var(--color-card);
                border: 1px solid var(--color-border);
                color: var(--color-text);
            }
            
            [data-theme="dark"] .toast-content {
                color: var(--color-text);
            }

            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }

            @keyframes slideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }

            @media (max-width: 576px) {
                .toast-notification {
                    top: 10px;
                    right: 10px;
                    left: 10px;
                    min-width: auto;
                    max-width: none;
                }
            }
        `;

        // Add styles if not already added
        if (!document.querySelector('#toast-styles')) {
            style.id = 'toast-styles';
            document.head.appendChild(style);
        }

        // Add toast to page
        document.body.appendChild(toast);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (toast.parentElement) {
                toast.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }
        }, 5000);
    }

    function getToastIcon(type) {
        switch (type) {
            case 'success': return 'fa-check-circle';
            case 'danger': return 'fa-exclamation-triangle';
            case 'warning': return 'fa-exclamation-circle';
            case 'info': return 'fa-info-circle';
            default: return 'fa-info-circle';
        }
    }

    // Enhanced search functionality for header search
    if (document.querySelector('.search-input')) {
        document.querySelector('.search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const searchTerm = this.value.trim();
                if (searchTerm) {
                    // Redirect to appropriate search page based on user role
                    const userRole = '<?php echo $_SESSION['user_role'] ?? ''; ?>';
                    if (userRole === 'admin') {
                        window.location.href = 'tickets.php?search=' + encodeURIComponent(searchTerm);
                    } else if (userRole === 'staff') {
                        window.location.href = 'tickets.php?search=' + encodeURIComponent(searchTerm);
                    } else if (userRole === 'client') {
                        window.location.href = 'tickets.php?search=' + encodeURIComponent(searchTerm);
                    }
                }
            }
        });
    }

    // Auto-hide alerts
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                if (alert.style.opacity !== '0') {
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        if (alert.parentElement) {
                            alert.remove();
                        }
                    }, 300);
                }
            });
        }, 5000);
    });

    // Form loading states
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
                    submitBtn.disabled = true;
                    
                    // Re-enable after 10 seconds as fallback
                    setTimeout(() => {
                        if (submitBtn.disabled) {
                            submitBtn.innerHTML = originalText;
                            submitBtn.disabled = false;
                        }
                    }, 10000);
                }
            });
        });
    });
</script>

</body>
</html> 