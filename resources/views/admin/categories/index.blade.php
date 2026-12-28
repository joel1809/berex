<x-layouts.app title="Catégories">
  <x-page-head title="Catégories" :breadcrumbs="['Gestion produits', 'Catégories']" />
  <x-form-errors />

  {{-- Record whose modification was just refused (0: none, or the creation form was sent). --}}
  @php($editedId = (int) old('editing'))

  <div class="row g-3">
    <div class="col-lg-4">
      <form method="POST" action="{{ route('admin.categories.store') }}" class="card card-pad">
        @csrf
        <h2 class="form-section-title">Nouvelle catégorie</h2>
        <div class="mb-3"><x-input name="name" label="Nom" :restore="$editedId === 0" required /></div>
        <div class="mb-3"><x-input name="description" label="Description" :restore="$editedId === 0" /></div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ajouter</button>
      </form>
    </div>
    <div class="col-lg-8">
      <div class="card">
        @if ($categories->isEmpty())
          <x-empty icon="bi-tags" title="Aucune catégorie" />
        @else
          <div class="table-responsive">
            <table class="table data-table mb-0">
              <thead><tr><th>Catégorie</th><th class="text-end">Produits</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
                @foreach ($categories as $category)
                  <tr>
                    <td><a href="{{ route('admin.products.index', ['category' => $category->id]) }}" class="cell-main d-block">{{ $category->name }}</a><div class="cell-sub">{{ $category->description }}</div></td>
                    <td class="text-end">{{ $category->products_count }}</td>
                    <td>
                      <div class="d-flex justify-content-end gap-1">
                        <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#cat-{{ $category->id }}" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil-square"></i></button>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Supprimer la catégorie « {{ $category->name }} » ? Ses produits resteront au catalogue, sans catégorie." data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                          @csrf @method('DELETE')
                          <button type="submit" class="icon-btn text-danger" title="Supprimer" aria-label="Supprimer"><i class="bi bi-trash3"></i></button>
                        </form>
                      </div>
                      <div class="modal fade" id="cat-{{ $category->id }}" tabindex="-1" aria-hidden="true" @if ($editedId === $category->id) data-show-on-load @endif>
                        <div class="modal-dialog modal-dialog-centered">
                          <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="modal-content">
                            @csrf @method('PUT')
                            <input type="hidden" name="editing" value="{{ $category->id }}">
                            <div class="modal-header"><h2 class="modal-title h5">Modifier la catégorie</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
                            <div class="modal-body">
                              <div class="mb-3"><x-input name="name" label="Nom" :id="'cat-name-'.$category->id" :value="$category->name" :restore="$editedId === $category->id" required maxlength="255" /></div>
                              <div><x-input name="description" label="Description" :id="'cat-desc-'.$category->id" :value="$category->description" :restore="$editedId === $category->id" maxlength="255" /></div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
                          </form>
                        </div>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  </div>
</x-layouts.app>
