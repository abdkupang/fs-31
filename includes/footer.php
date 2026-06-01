<!-- Bootstrap JS Bundle (includes Popper) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (required for DataTables) -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Chart.js (untuk visualisasi) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom JS -->
<script>
    $(document).ready(function () {

        if ($.fn.DataTable.isDataTable('.datatable')) {
            $('.datatable').DataTable().clear().destroy();
        }

        $('.datatable').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json',
                emptyTable: 'Tidak ada peserta nonaktif'
            },
            pageLength: 25,
            lengthMenu: [
                [25, 50, 100, 250, 500],
                [25, 50, 100, 250, 500]
            ],
            responsive: true,
            autoWidth: false
        });

    });

    function confirmDelete(name) {
        return confirm(
            'Jika peserta masih aktif, data akan dinonaktifkan.\n' +
            'Jika sudah nonaktif, data akan dihapus permanen.\n\n' +
            'Lanjutkan menghapus "' + name + '" ?'
        );
    }

    setTimeout(function () {
        $('.alert').fadeOut('slow');
    }, 5000);
</script>

</body>
</html>