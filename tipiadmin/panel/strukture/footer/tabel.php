<script>
window.TipiAdminTableOptions = {
    column: <?php echo (int) ($_SESSION['tab_col'] ?? 0); ?>,
    direction: <?php echo json_encode(strtolower((string) ($_SESSION['tab_sort'] ?? 'asc')) === 'desc' ? 'desc' : 'asc'); ?>
};
</script>
