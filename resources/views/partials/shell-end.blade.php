{{-- Global search palette (Ctrl + K), confirmation modal, toasts and scripts --}}
<div class="modal fade" id="searchModal" tabindex="-1" aria-label="Recherche" aria-hidden="true">
  <div class="modal-dialog palette-dialog">
    <div class="modal-content">
      <div class="palette-input">
        <i class="bi bi-search"></i>
        <input type="text" id="paletteInput" placeholder="Produit, référence, n° de commande, client..." autocomplete="off" aria-label="Rechercher">
        <kbd>Esc</kbd>
      </div>
      <div class="palette-list" id="paletteList"></div>
    </div>
  </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5" id="confirmTitle">Confirmation</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body" id="confirmMessage"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Retour</button>
        <button type="button" class="btn btn-primary" id="confirmAccept">Confirmer</button>
      </div>
    </div>
  </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastBox"></div>

<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}"></script>
@if (session('success') || session('error'))
  <script nonce="{{ Vite::cspNonce() }}">
    document.addEventListener("DOMContentLoaded", function () {
      @if (session('success')) window.showToast(@json(e(session("success"))), "success"); @endif
      @if (session('error')) window.showToast(@json(e(session("error"))), "error"); @endif
    });
  </script>
@endif
