@if ($errors->any())
  <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
    <div>
      <strong>Le formulaire contient des erreurs.</strong>
      <ul class="mb-0 small ps-3">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  </div>
@endif
