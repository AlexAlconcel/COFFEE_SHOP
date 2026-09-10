        </div> <!-- .content -->
    </div><!-- /#right-panel -->

    <!-- Scripts -->
    <script src="assets/js/vendor/jquery-2.1.4.min.js"></script>
    <script src="assets/js/popper.min.js"></script>
    <script src="assets/js/plugins.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="assets/js/lib/data-table/datatables.min.js"></script>
    <script src="assets/js/lib/data-table/dataTables.bootstrap.min.js"></script>
    <script src="assets/js/lib/data-table/dataTables.buttons.min.js"></script>
    <script src="assets/js/lib/chart-js/Chart.bundle.min.js"></script>
    
    <!-- Custom DataTables CSS -->
    <link rel="stylesheet" href="assets/css/custom-datatables.css">
    
    <script>
        jQuery(document).ready(function($) {
            "use strict";
            
            // Initialize DataTables with custom settings
            if($.fn.DataTable) {
                $('.data-table, #bootstrap-data-table, .table-bordered').DataTable({
                    responsive: true,
                    "pageLength": 10,
                    "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
                    "searching": true,
                    "ordering": true,
                    "language": {
                        "paginate": {
                            "previous": "Previous",
                            "next": "Next"
                        },
                        "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                        "infoEmpty": "Showing 0 to 0 of 0 entries",
                        "lengthMenu": "Show _MENU_ entries"
                    }
                });
            }
            
            // Add fade-in animation to cards
            $('.card').addClass('animated fadeIn');
            
            // Add hover effect to buttons
            $('.btn').hover(
                function() { $(this).addClass('shadow-sm'); },
                function() { $(this).removeClass('shadow-sm'); }
            );
        });
    </script>
</body>
</html>