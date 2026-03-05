<?php // includes/footer.php ?>
        </div><!-- /.container-fluid -->
    </div><!-- /.page-content -->

    <footer class="site-footer">
        EMS &copy; <?= date('Y') ?> &nbsp;&mdash;&nbsp; Employee Management System
        &nbsp;&nbsp;|&nbsp;&nbsp; Version 1.0
        <!-- [VULNERABILITY] Lộ phiên bản PHP (Information Disclosure, CWE-200) -->
    </footer>

</div><!-- /.main-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?? '../' ?>assets/js/main.js"></script>
</body>
</html>
