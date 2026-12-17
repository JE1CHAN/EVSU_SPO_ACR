        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('.app-toast[data-bs-autohide="true"]').forEach((element) => {
        bootstrap.Toast.getOrCreateInstance(element).show();
    });
</script>
</body>
</html>
