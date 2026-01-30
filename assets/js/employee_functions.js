// File: assets/js/employee_functions.js

// Delete employee with confirmation
function deleteEmployee(employeeId, employeeName) {
    if (confirm(`Are you sure you want to mark "${employeeName}" as inactive?\n\nThis action cannot be undone.`)) {
        // Show loading
        const btn = event.target;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btn.disabled = true;
        
        // Send AJAX request
        fetch('modules/employees/delete_employee.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: employeeId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                // Reload the page or remove the row
                window.location.reload();
            } else {
                alert('Error: ' + data.message);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('Network error: ' + error);
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }
}

// Print employee profile
function printEmployeeProfile() {
    window.print();
}

// Export employee to PDF (placeholder function)
function exportToPDF(employeeId) {
    alert('PDF export feature coming soon!');
}

// Quick search function
function quickSearch() {
    const searchTerm = document.getElementById('quick-search').value.toLowerCase();
    const rows = document.querySelectorAll('.table tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
}