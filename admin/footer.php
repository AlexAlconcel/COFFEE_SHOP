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
    <?php $app_dialog_base = '../assets'; include __DIR__ . '/../includes/app-dialog-footer.php'; ?>

    <link rel="stylesheet" href="assets/css/custom-datatables.css">

    <script>
        jQuery(document).ready(function($) {
            "use strict";

            if (!$.fn.DataTable) {
                return;
            }

            var adminDtLanguage = {
                paginate: { previous: "Previous", next: "Next" },
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
                lengthMenu: "Show _MENU_ entries",
                search: "Search:",
                zeroRecords: "No matching records found"
            };

            var adminDtDefaults = {
                responsive: false,
                pageLength: 10,
                lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
                searching: true,
                ordering: true,
                dom: "lfrtip",
                language: adminDtLanguage
            };

            function initAdminDataTables() {
                var selectors = [
                    "table.data-table",
                    "#bootstrap-data-table",
                    "table.table-striped.table-bordered",
                    "table.table-bordered.table-striped"
                ].join(", ");

                $(selectors).each(function() {
                    var $table = $(this);
                    if ($table.hasClass("no-auto-datatable")) {
                        return;
                    }
                    if ($table.attr("id") === "bootstrap-data-table" && $table.data("manual-datatable")) {
                        return;
                    }
                    if ($.fn.DataTable.isDataTable(this)) {
                        return;
                    }
                    $table.DataTable($.extend(true, {}, adminDtDefaults));
                });
            }

            initAdminDataTables();

            $(".card").addClass("animated fadeIn");
            $(".btn").hover(
                function() { $(this).addClass("shadow-sm"); },
                function() { $(this).removeClass("shadow-sm"); }
            );
        });
    </script>
</body>
</html>
