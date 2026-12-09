  <div class="offcanvas offcanvas-end" tabindex="-1" id="customizer" aria-labelledby="customizerTitle">
    <div class="offcanvas-header border-bottom">
      <h2 class="offcanvas-title h5" id="customizerTitle">Personnaliser l'apparence</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
    </div>
    <div class="offcanvas-body">
      <!-- Theme mode -->
      <div class="setting-title">Mode</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="mode" data-value="light">Clair</button>
        <button class="btn btn-outline-primary" data-setting="mode" data-value="dark">Sombre</button>
        <button class="btn btn-outline-primary" data-setting="mode" data-value="system">Système</button>
      </div>
      <!-- Primary color -->
      <div class="setting-title">Couleur principale</div>
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="swatch" data-color="#0a8cc8" style="background:#0a8cc8" title="Bleu Berex"></span>
        <span class="swatch" data-color="#2563eb" style="background:#2563eb" title="Bleu"></span>
        <span class="swatch" data-color="#4f46e5" style="background:#4f46e5" title="Indigo"></span>
        <span class="swatch" data-color="#9333ea" style="background:#9333ea" title="Purple"></span>
        <span class="swatch" data-color="#7c3aed" style="background:#7c3aed" title="Violet"></span>
        <span class="swatch" data-color="#0891b2" style="background:#0891b2" title="Cyan"></span>
        <span class="swatch" data-color="#0d9488" style="background:#0d9488" title="Teal"></span>
        <span class="swatch" data-color="#16a34a" style="background:#16a34a" title="Green"></span>
        <span class="swatch" data-color="#ea580c" style="background:#ea580c" title="Orange"></span>
        <span class="swatch" data-color="#dc2626" style="background:#dc2626" title="Red"></span>
        <span class="swatch" data-color="#db2777" style="background:#db2777" title="Pink"></span>
        <input type="color" id="customColor" class="form-control form-control-color" value="#0a8cc8" title="Couleur personnalisée">
      </div>
      <!-- Font -->
      <div class="setting-title">Police</div>
      <select class="form-select" id="fontSelect" aria-label="Font family">
        <option>Inter</option>
        <option>Plus Jakarta Sans</option>
        <option>Manrope</option>
        <option>Poppins</option>
        <option>DM Sans</option>
        <option>Roboto</option>
        <option>Nunito Sans</option>
      </select>
      <div class="setting-title">Taille du texte</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="fontSize" data-value="small">Petite</button>
        <button class="btn btn-outline-primary" data-setting="fontSize" data-value="default">Normale</button>
        <button class="btn btn-outline-primary" data-setting="fontSize" data-value="large">Grande</button>
      </div>
      <!-- Sidebar -->
      <div class="setting-title">Menu latéral</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="sidebar" data-value="light">Clair</button>
        <button class="btn btn-outline-primary" data-setting="sidebar" data-value="dark">Sombre</button>
        <button class="btn btn-outline-primary" data-setting="sidebar" data-value="primary">Primary</button>
      </div>
      <div class="setting-title">État du menu</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="sidebarState" data-value="expanded">Déplié</button>
        <button class="btn btn-outline-primary" data-setting="sidebarState" data-value="collapsed">Replié</button>
      </div>
      <div class="setting-title">Position du menu</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="sidebarPosition" data-value="fixed">Fixe</button>
        <button class="btn btn-outline-primary" data-setting="sidebarPosition" data-value="static">Statique</button>
      </div>
      <!-- Layout -->
      <div class="setting-title">Largeur</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="container" data-value="fluid">Pleine</button>
        <button class="btn btn-outline-primary" data-setting="container" data-value="boxed">Centrée</button>
      </div>
      <div class="setting-title">En-tête</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="header" data-value="fixed">Fixe</button>
        <button class="btn btn-outline-primary" data-setting="header" data-value="static">Statique</button>
      </div>
      <div class="setting-title">Densité</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="density" data-value="comfortable">Confortable</button>
        <button class="btn btn-outline-primary" data-setting="density" data-value="compact">Compacte</button>
      </div>
      <div class="setting-title">Arrondis</div>
      <div class="btn-group w-100">
        <button class="btn btn-outline-primary" data-setting="radius" data-value="sharp">Nets</button>
        <button class="btn btn-outline-primary" data-setting="radius" data-value="medium">Moyens</button>
        <button class="btn btn-outline-primary" data-setting="radius" data-value="rounded">Arrondis</button>
      </div>
      <!-- Presets -->
      <div class="setting-title">Thèmes prédéfinis</div>
      <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-sm btn-outline-secondary" data-preset="default">Normale</button>
        <button class="btn btn-sm btn-outline-secondary" data-preset="ocean">Ocean</button>
        <button class="btn btn-sm btn-outline-secondary" data-preset="indigo">Indigo</button>
        <button class="btn btn-sm btn-outline-secondary" data-preset="emerald">Emerald</button>
        <button class="btn btn-sm btn-outline-secondary" data-preset="sunset">Sunset</button>
        <button class="btn btn-sm btn-outline-secondary" data-preset="corporate">Corporate</button>
        <button class="btn btn-sm btn-outline-secondary" data-preset="luxury">Luxe</button>
        <button class="btn btn-sm btn-outline-secondary" data-preset="darkestate">Nuit</button>
      </div>
    </div>
    <div class="offcanvas-footer border-top p-3">
      <button class="btn btn-outline-danger w-100" id="resetSettings" type="button">Réinitialiser</button>
    </div>
  </div>
