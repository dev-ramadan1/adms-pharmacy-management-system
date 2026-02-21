    </div>
</main>

<script src="../js/main.js"></script>
<script>
    // Mobile menu toggle
    document.getElementById('mobileMenuBtn').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('active');
    });
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const menuBtn = document.getElementById('mobileMenuBtn');
        
        if (window.innerWidth <= 1024 && 
            !sidebar.contains(event.target) && 
            !menuBtn.contains(event.target)) {
            sidebar.classList.remove('active');
        }
    });
    
    // Check for low stock notifications
    function checkLowStock() {
        fetch(SITE_URL + 'api/get_notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.low_stock_count > 0) {
                    const notificationCount = document.querySelector('.notification-count');
                    notificationCount.textContent = data.low_stock_count;
                    notificationCount.style.display = 'inline-block';
                }
            })
            .catch(error => console.error('Error checking notifications:', error));
    }
    
    // Check notifications every 30 seconds
    setInterval(checkLowStock, 30000);
    
    // Initial check
    checkLowStock();
</script>
</body>
</html>