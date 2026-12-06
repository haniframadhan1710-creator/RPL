    </main>
</div>
<div class="modal" id="m-logout">
    <div class="box small center">
        <h3>Konfirmasi keluar</h3>
        <p>Apakah Anda yakin ingin keluar dari sistem?</p>
        <form method="post" action="logout.php" class="row-btn">
            <?= csrf_field() ?>
            <button class="btn danger">Ya, keluar</button>
            <button type="button" class="btn ghost" data-close>Tidak, kembali</button>
        </form>
    </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
