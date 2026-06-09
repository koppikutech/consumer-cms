// Initialize DataTable for voucher list if present
if ($('#discounts-table').length) {
    $('#discounts-table').dataTable({
        columnDefs: [{ orderable: false, targets: [-1] }],
        pageLength: 20,
        lengthMenu: [[5, 10, 20, 50, -1], [5, 10, 20, 50, 'All']]
    });
}