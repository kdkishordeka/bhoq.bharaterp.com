$(function () {
    $('[data-gst-table]').each(function () {
        const table = $(this).DataTable({
            pageLength: 25,
            order: [],
            autoWidth: false
        });

        $(table.table().container()).on('keydown', 'input[type="search"]', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        });
    });
});
