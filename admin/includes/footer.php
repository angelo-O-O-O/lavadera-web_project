</div>
<footer class="admin-footer"><span>© <?= date('Y') ?> Laundry Shop</span><span>Admin panel</span></footer>
<script src="<?= admin_base_url('assets/js/bootstrap.bundle.js') ?>"></script>
<script src="<?= admin_base_url('assets/js/main.js') ?>"></script>
<script src="<?= admin_base_url('assets/js/admin.js') ?>"></script>
<?php if (($section ?? '') === 'orders'): ?><script src="<?= admin_base_url('assets/js/order-workflow.js') ?>"></script><?php endif ?>
</body>
</html>