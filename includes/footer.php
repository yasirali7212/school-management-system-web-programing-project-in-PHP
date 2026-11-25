        </main>

        <!-- Institutional Footer -->
        <footer class="bg-white border-top py-3 px-4 text-center text-muted small mt-auto">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center">
                <span>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</span>
                <span class="mt-1 mt-sm-0">Signed in as: <strong class="text-primary text-uppercase"><?php echo htmlspecialchars($currentUser['role'] ?? 'Guest'); ?></strong></span>
            </div>
        </footer>
    </div> <!-- .app-main -->
</div> <!-- .app-wrapper -->

<!-- Bootstrap 5.3 Bundle JS CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Main Global JavaScript -->
<script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>

</body>
</html>
