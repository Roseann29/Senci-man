            </div>
        </main>
    </div>

    <!-- Mobile Overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-30 hidden lg:hidden"></div>

    <!-- Common JavaScript -->
    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebar-overlay');

        mobileMenuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            sidebarOverlay.classList.toggle('hidden');
        });

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
        });

        // Initialize DataTables
        $(document).ready(function() {
            $('.data-table').DataTable({
                responsive: true,
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        });

        // Calculate age from date of birth
        function calculateAge(dateString) {
            const today = new Date();
            const birthDate = new Date(dateString);
            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDiff = today.getMonth() - birthDate.getMonth();
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                age--;
            }
            return age;
        }

        // Auto-fill age when date of birth changes
        document.addEventListener('DOMContentLoaded', function() {
            const dobInput = document.getElementById('date_of_birth');
            const ageInput = document.getElementById('age');
            
            if (dobInput && ageInput) {
                dobInput.addEventListener('change', function() {
                    if (this.value) {
                        const age = calculateAge(this.value);
                        if (age >= 60) {
                            ageInput.value = age;
                        } else {
                            alert('Senior citizen must be at least 60 years old.');
                            this.value = '';
                            ageInput.value = '';
                        }
                    }
                });
            }
        });

        // Confirmation dialog
        function confirmDelete(message = 'Are you sure you want to delete this record?') {
            return confirm(message);
        }

        // Show message
        function showMessage(message, type = 'success') {
            const alertClass = type === 'success' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700';
            const icon = type === 'success' 
                ? '<i class="fas fa-check-circle"></i>' 
                : '<i class="fas fa-exclamation-circle"></i>';
            
            const alert = document.createElement('div');
            alert.className = `${alertClass} border px-4 py-3 rounded-lg mb-4 flex items-center fade-in`;
            alert.innerHTML = `${icon} <span class="ml-2">${message}</span>`;
            
            const container = document.querySelector('.container');
            if (container) {
                container.insertBefore(alert, container.firstChild);
                setTimeout(() => alert.remove(), 5000);
            }
        }
    </script>
</body>
</html>

