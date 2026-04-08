        </div>
    </div>
    
    <!-- Notification Container -->
    <div id="notification-container" class="notification-container"></div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Notification System JavaScript -->
    <script>
        function showNotification(message, type = 'info', duration = 3000) {
            // Create notification container if it doesn't exist
            let container = document.getElementById('notification-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'notification-container';
                container.className = 'notification-container';
                document.body.appendChild(container);
            }
            
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            
            // Get icon based on type
            let icon = 'ℹ️';
            let title = 'Information';
            switch(type) {
                case 'success':
                    icon = '✅';
                    title = 'Success';
                    break;
                case 'error':
                    icon = '❌';
                    title = 'Error';
                    break;
                case 'warning':
                    icon = '⚠️';
                    title = 'Warning';
                    break;
                case 'info':
                default:
                    icon = 'ℹ️';
                    title = 'Information';
                    break;
            }
            
            // Create notification HTML
            notification.innerHTML = `
                <div class="notification-icon">${icon}</div>
                <div class="notification-content">
                    <div class="notification-title">${title}</div>
                    <div class="notification-message">${message}</div>
                </div>
                <button class="notification-close" onclick="closeNotification(this)">&times;</button>
                <div class="notification-progress"></div>
            `;
            
            // Add to container
            container.appendChild(notification);
            
            // Trigger animation
            setTimeout(() => {
                notification.classList.add('show');
            }, 100);
            
            // Auto remove after duration
            setTimeout(() => {
                closeNotification(notification.querySelector('.notification-close'));
            }, duration);
        }
        
        function closeNotification(closeBtn) {
            const notification = closeBtn.closest('.notification');
            if (notification) {
                notification.classList.remove('show');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }
        }
        
        // Close notification on click outside (optional)
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('notification')) {
                const closeBtn = e.target.querySelector('.notification-close');
                if (closeBtn) {
                    closeNotification(closeBtn);
                }
            }
        });
    </script>
</body>
</html>

