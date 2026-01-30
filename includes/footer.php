<?php
// File: includes/footer.php
?>
    </div> <!-- Close main-content -->
    
    <script src="../assets/js/script.js"></script>
    <script>
        // Simple confirmation for delete actions
        document.addEventListener('DOMContentLoaded', function() {
            var deleteButtons = document.querySelectorAll('.btn-delete-confirm');
            deleteButtons.forEach(function(button) {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this record?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>