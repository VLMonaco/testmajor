<!-- Footer -->
<footer class="bg-white border-t border-gray-200 mt-auto">
        <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
            <div class="text-center text-gray-500 text-sm">
                <p>&copy; <?= date('Y') ?> Area Testing Majorbit</p>
            </div>
        </div>
    </footer>

    <!-- Scripts aggiuntivi -->
    <script>
        // Auto-hide flash messages dopo 5 secondi
        document.addEventListener('alpine:init', () => {
            const flashMessages = document.querySelectorAll('[x-data*="show: true"]');
            flashMessages.forEach(message => {
                setTimeout(() => {
                    const alpine = message._x_dataStack[0];
                    if (alpine && alpine.show) {
                        alpine.show = false;
                    }
                }, 5000);
            });
        });
    </script>
</body>
</html>