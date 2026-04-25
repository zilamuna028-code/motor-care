  </main><!-- /content -->
</div><!-- /main-wrapper -->

<!-- Modal Konfirmasi Global -->
<div class="modal-overlay" id="confirmModal" style="display:none">
  <div class="modal-box">
    <div class="modal-icon" id="confirmIcon">⚠️</div>
    <h3 id="confirmTitle">Konfirmasi</h3>
    <p id="confirmMsg">Apakah Anda yakin?</p>
    <div class="modal-actions">
      <button class="btn btn-secondary" onclick="closeModal()">Batal</button>
      <button class="btn btn-danger" id="confirmBtn">Ya, Lanjutkan</button>
    </div>
  </div>
</div>

<!-- Toast Notification -->
<div class="toast-container" id="toastContainer"></div>

<script src="assets/js/main.js"></script>
</body>
</html>
