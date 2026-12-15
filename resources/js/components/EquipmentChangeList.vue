<template>
  <div class="changes-page">
    <!-- En-tête -->
    <div class="page-head">
      <div class="page-head-copy">
        <p class="page-overline">Opérations</p>
        <div class="page-title-row">
          <h1 class="page-title">Changements</h1>
          <span class="count-pill" :title="`${stats.total} changement(s) au total`">{{ stats.total }}</span>
        </div>
        <p class="page-desc">Consultez et gérez les demandes de changement de votre parc informatique.</p>
      </div>
      <div class="page-head-actions">
        <Link v-if="canManage" href="/changements/creer" class="btn btn-primary">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
          </svg>
          Nouveau changement
        </Link>
      </div>
    </div>

    <!-- Statistiques -->
    <div class="stats-grid">
      <button type="button" class="stat-card" :class="{ 'stat-card-active': !filters.status }" @click="applyStatusFilter('')">
        <div class="stat-icon stat-icon-blue">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
          </svg>
        </div>
        <div class="stat-body">
          <p class="stat-label">Total des changements</p>
          <p class="stat-value">{{ statsLoading ? '—' : stats.total }}</p>
        </div>
      </button>

      <button type="button" class="stat-card" :class="{ 'stat-card-active': filters.status === 'pending' }" @click="applyStatusFilter('pending')">
        <div class="stat-icon stat-icon-amber">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
          </svg>
        </div>
        <div class="stat-body">
          <p class="stat-label">En attente</p>
          <p class="stat-value">{{ statsLoading ? '—' : stats.pending }}</p>
        </div>
      </button>

      <button type="button" class="stat-card" :class="{ 'stat-card-active': filters.status === 'approved' }" @click="applyStatusFilter('approved')">
        <div class="stat-icon stat-icon-green">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
        </div>
        <div class="stat-body">
          <p class="stat-label">Approuvés</p>
          <p class="stat-value">{{ statsLoading ? '—' : stats.approved }}</p>
        </div>
      </button>

      <button type="button" class="stat-card" :class="{ 'stat-card-active': filters.status === 'rejected' }" @click="applyStatusFilter('rejected')">
        <div class="stat-icon stat-icon-red">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
        </div>
        <div class="stat-body">
          <p class="stat-label">Rejetés</p>
          <p class="stat-value">{{ statsLoading ? '—' : stats.rejected }}</p>
        </div>
      </button>
    </div>

    <!-- Filtres -->
    <div class="panel filter-panel">
      <div class="panel-head">
        <div class="panel-head-left">
          <svg class="w-4 h-4" style="color: var(--ink-3)" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
          </svg>
          <span class="panel-title">Filtres</span>
          <span v-if="activeFiltersCount > 0" class="active-filters-pill">{{ activeFiltersCount }} actif{{ activeFiltersCount > 1 ? 's' : '' }}</span>
        </div>
        <button type="button" class="btn-reset" @click="resetFilters" :disabled="!hasActiveFilters">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
          </svg>
          Réinitialiser
        </button>
      </div>
      <div class="filter-grid">
        <div class="filter-field">
          <label class="filter-label" for="filter-type">Type d'équipement</label>
          <AppSelect
            id="filter-type"
            :modelValue="filters.equipment_type"
            @update:modelValue="val => { filters.equipment_type = val; onFilterChange(); }"
            :options="typeOptions"
            placeholder="Tous les types"
          />
        </div>

        <div class="filter-field">
          <label class="filter-label" for="filter-status">Statut</label>
          <AppSelect
            id="filter-status"
            :modelValue="filters.status"
            @update:modelValue="val => { filters.status = val; onFilterChange(); }"
            :options="statusOptions"
            placeholder="Tous les statuts"
          />
        </div>

        <div class="filter-field">
          <label class="filter-label" for="filter-from">Date de début</label>
          <input id="filter-from" type="date" v-model="filters.from_date" @change="onFilterChange()" class="filter-control" />
        </div>

        <div class="filter-field">
          <label class="filter-label" for="filter-to">Date de fin</label>
          <input id="filter-to" type="date" v-model="filters.to_date" @change="onFilterChange()" class="filter-control" />
        </div>

        <div class="filter-field filter-field-search">
          <label class="filter-label" for="filter-search">Recherche</label>
          <div class="search-wrap">
            <svg class="search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input id="filter-search" type="text" v-model="filters.search" @input="debouncedSearch"
                   placeholder="Nom, technicien, n° de série..."
                   class="filter-control filter-control-search" />
            <button v-if="filters.search" type="button" class="search-clear" @click="clearSearch" aria-label="Effacer la recherche">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Tableau -->
    <div class="panel table-panel">
      <div class="table-toolbar">
        <div class="table-toolbar-left">
          <p class="results-count">
            <template v-if="loading && !changes.length">Chargement des changements…</template>
            <template v-else>
              <strong>{{ pagination ? pagination.total : 0 }}</strong>
              résultat{{ (pagination?.total || 0) > 1 ? 's' : '' }}
              <span v-if="hasActiveFilters" class="results-filtered"> (filtres actifs)</span>
            </template>
          </p>
        </div>
        <div class="table-toolbar-right">
          <label class="per-page-label" for="per-page">Par page</label>
          <div class="per-page-select">
            <AppSelect
              id="per-page"
              :modelValue="perPage"
              @update:modelValue="val => { perPage = Number(val); onFilterChange(); }"
              :options="perPageOptions"
              size="sm"
              placeholder="20"
            />
          </div>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th class="col-id">ID</th>
              <th>Type</th>
              <th>Équipement</th>
              <th class="col-qty">Qté</th>
              <th>Motif</th>
              <th>Date / Heure</th>
              <th>Technicien</th>
              <th>Lieu</th>
              <th class="col-status">Statut</th>
              <th class="col-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <!-- Skeleton -->
            <template v-if="loading && !changes.length">
              <tr v-for="n in 6" :key="'sk-'+n" class="skeleton-row">
                <td><span class="skel skel-id"></span></td>
                <td><span class="skel skel-badge"></span></td>
                <td><span class="skel skel-text"></span></td>
                <td class="col-qty"><span class="skel skel-num"></span></td>
                <td><span class="skel skel-text skel-text-long"></span></td>
                <td><span class="skel skel-date"></span></td>
                <td><span class="skel skel-text"></span></td>
                <td><span class="skel skel-text skel-text-sm"></span></td>
                <td class="col-status"><span class="skel skel-badge"></span></td>
                <td class="col-actions"><span class="skel skel-actions"></span></td>
              </tr>
            </template>

            <!-- Erreur -->
            <tr v-else-if="loadError">
              <td colspan="10">
                <div class="empty-state">
                  <div class="empty-icon empty-icon-error">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                    </svg>
                  </div>
                  <p class="empty-title">Impossible de charger les changements</p>
                  <p class="empty-desc">Vérifiez votre connexion, puis réessayez.</p>
                  <button type="button" class="btn btn-secondary btn-sm" @click="fetchChanges()">Réessayer</button>
                </div>
              </td>
            </tr>

            <!-- Vide (filtres actifs) -->
            <tr v-else-if="!changes.length && hasActiveFilters">
              <td colspan="10">
                <div class="empty-state">
                  <div class="empty-icon">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                  </div>
                  <p class="empty-title">Aucun résultat</p>
                  <p class="empty-desc">Aucun changement ne correspond aux filtres sélectionnés.</p>
                  <button type="button" class="btn btn-secondary btn-sm" @click="resetFilters">Réinitialiser les filtres</button>
                </div>
              </td>
            </tr>

            <!-- Vide (aucune donnée) -->
            <tr v-else-if="!changes.length">
              <td colspan="10">
                <div class="empty-state">
                  <div class="empty-icon">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                    </svg>
                  </div>
                  <p class="empty-title">Aucun changement enregistré</p>
                  <p class="empty-desc">Les demandes de changement apparaîtront ici dès leur création.</p>
                  <Link v-if="canManage" href="/changements/creer" class="btn btn-primary btn-sm">Créer un changement</Link>
                </div>
              </td>
            </tr>

            <!-- Lignes -->
            <tr v-for="item in changes" :key="item.id" class="data-row" @dblclick="openDetail(item)">
              <td class="col-id">
                <span class="id-text">#{{ item.id }}</span>
              </td>
              <td>
                <span class="type-pill">{{ item.equipment_type }}</span>
              </td>
              <td class="cell-primary">
                <button type="button" class="name-link" @click="openDetail(item)" :title="item.equipment_name">
                  {{ item.equipment_name }}
                </button>
                <p v-if="item.brand || item.model" class="cell-sub">{{ [item.brand, item.model].filter(Boolean).join(' · ') }}</p>
              </td>
              <td class="col-qty">
                <span class="qty-pill">{{ item.quantity || 1 }}</span>
              </td>
              <td class="cell-reason">
                <span class="truncate-text" :title="item.replacement_reason">{{ item.replacement_reason || '—' }}</span>
              </td>
              <td class="cell-date">
                <span class="date-main">{{ formatDate(item.change_date) }}</span>
                <span class="date-sub">{{ formatTime(item.change_date) }}</span>
              </td>
              <td class="cell-primary">{{ item.changed_by || '—' }}</td>
              <td>
                <span class="truncate-text truncate-text-sm" :title="item.location || ''">{{ item.location || '—' }}</span>
              </td>
              <td class="col-status">
                <span class="status-badge" :class="statusClass(item.status)">
                  <span class="status-dot" :class="statusDotClass(item.status)"></span>
                  {{ statusLabel(item.status) }}
                </span>
              </td>
              <td class="col-actions">
                <div class="actions">
                  <button type="button" class="action-btn action-btn-view" @click="openDetail(item)" title="Voir les détails" aria-label="Voir les détails">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                  </button>
                  <button v-if="canManage" type="button" class="action-btn action-btn-edit" @click="$emit('edit', item)" title="Modifier" aria-label="Modifier">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                    </svg>
                  </button>
                  <button v-if="canManage && item.status === 'pending'" type="button" class="action-btn action-btn-approve" @click="validateChange(item, 'approved')" title="Approuver" aria-label="Approuver">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.5 12.75l6 6 9-13.5"/>
                    </svg>
                  </button>
                  <button v-if="canManage && item.status === 'pending'" type="button" class="action-btn action-btn-reject" @click="validateChange(item, 'rejected')" title="Rejeter" aria-label="Rejeter">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                  </button>
                  <button v-if="canManage" type="button" class="action-btn action-btn-delete" @click="confirmDelete(item)" title="Supprimer" aria-label="Supprimer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="table-footer">
        <div class="table-footer-left">
          <p class="pagination-info">
            <template v-if="pagination && pagination.total > 0">
              Affichage de <strong>{{ rangeStart }}</strong> à <strong>{{ rangeEnd }}</strong> sur <strong>{{ pagination.total }}</strong> résultat{{ pagination.total > 1 ? 's' : '' }}
            </template>
            <template v-else>
              0 résultat
            </template>
          </p>
        </div>
        <div class="table-footer-right">
          <span class="page-indicator">Page <strong>{{ pagination?.current_page || 1 }}</strong> / {{ pagination?.last_page || 1 }}</span>
          <div class="pagination-buttons">
            <button type="button" class="btn-page" @click="goToPage((pagination?.current_page || 1) - 1)" :disabled="!pagination?.prev_page_url || loading">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19l-7-7 7-7"/></svg>
              Précédent
            </button>
            <button type="button" class="btn-page" @click="goToPage((pagination?.current_page || 1) + 1)" :disabled="!pagination?.next_page_url || loading">
              Suivant
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7"/></svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal détail -->
    <transition name="modal-fade">
      <div v-if="detailItem" class="modal-overlay" @click.self="detailItem = null" role="dialog" aria-modal="true" aria-label="Détail du changement">
        <div class="modal-panel">
          <div class="modal-head">
            <div>
              <p class="modal-overline">Changement #{{ detailItem.id }}</p>
              <h2 class="modal-title">{{ detailItem.equipment_name }}</h2>
            </div>
            <button type="button" class="modal-close" @click="detailItem = null" aria-label="Fermer">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <div class="modal-body">
            <div class="detail-status-row">
              <span class="status-badge" :class="statusClass(detailItem.status)">
                <span class="status-dot" :class="statusDotClass(detailItem.status)"></span>
                {{ statusLabel(detailItem.status) }}
              </span>
              <span class="detail-date">{{ formatDate(detailItem.change_date) }} à {{ formatTime(detailItem.change_date) }}</span>
            </div>

            <div class="detail-grid">
              <div class="detail-field"><p class="detail-label">Type</p><p class="detail-value">{{ detailItem.equipment_type || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">Quantité</p><p class="detail-value">{{ detailItem.quantity || 1 }}</p></div>
              <div class="detail-field"><p class="detail-label">Marque</p><p class="detail-value">{{ detailItem.brand || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">Modèle</p><p class="detail-value">{{ detailItem.model || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">N° de série</p><p class="detail-value mono">{{ detailItem.serial_number || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">Lieu</p><p class="detail-value">{{ detailItem.location || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">Technicien</p><p class="detail-value">{{ detailItem.changed_by || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">Validé par</p><p class="detail-value">{{ detailItem.validated_by || '—' }}</p></div>
            </div>

            <div class="detail-block">
              <p class="detail-label">Motif du remplacement</p>
              <p class="detail-value detail-value-block">{{ detailItem.replacement_reason || '—' }}</p>
            </div>
            <div class="detail-block" v-if="detailItem.previous_equipment_name || detailItem.previous_serial_number">
              <p class="detail-label">Équipement précédent</p>
              <p class="detail-value detail-value-block">
                {{ detailItem.previous_equipment_name || '—' }}
                <span v-if="detailItem.previous_serial_number" class="mono" style="color: var(--ink-3)"> · S/N {{ detailItem.previous_serial_number }}</span>
              </p>
            </div>
            <div class="detail-block" v-if="detailItem.notes">
              <p class="detail-label">Notes</p>
              <p class="detail-value detail-value-block">{{ detailItem.notes }}</p>
            </div>
            <div class="detail-block" v-if="detailItem.photo_url">
              <p class="detail-label">Photo</p>
              <img :src="detailItem.photo_url" alt="Photo du changement" class="detail-photo" @click="openPhotoModal(detailItem.photo_url)" />
            </div>
          </div>
          <div class="modal-foot">
            <button type="button" class="btn btn-secondary" @click="detailItem = null">Fermer</button>
            <div class="modal-foot-actions" v-if="canManage">
              <button v-if="detailItem.status === 'pending'" type="button" class="btn btn-danger-soft" @click="validateFromDetail(detailItem, 'rejected')">Rejeter</button>
              <button v-if="detailItem.status === 'pending'" type="button" class="btn btn-success-soft" @click="validateFromDetail(detailItem, 'approved')">Approuver</button>
              <button type="button" class="btn btn-primary" @click="editFromDetail(detailItem)">Modifier</button>
            </div>
          </div>
        </div>
      </div>
    </transition>

    <!-- Modal photo -->
    <transition name="modal-fade">
      <div v-if="photoModal" class="modal-overlay modal-overlay-dark" @click.self="photoModal = null" role="dialog" aria-modal="true" aria-label="Photo">
        <div class="photo-modal">
          <button type="button" class="modal-close modal-close-light" @click="photoModal = null" aria-label="Fermer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
          </button>
          <img :src="photoModalSrc" alt="Photo agrandie" class="photo-modal-img" />
        </div>
      </div>
    </transition>

    <!-- Modal suppression -->
    <transition name="modal-fade">
      <div v-if="deleteModal" class="modal-overlay" @click.self="closeDeleteModal" role="dialog" aria-modal="true" aria-label="Confirmer la suppression">
        <div class="modal-panel modal-panel-sm">
          <div class="modal-body">
            <div class="confirm-icon">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
              </svg>
            </div>
            <h3 class="confirm-title">Supprimer ce changement ?</h3>
            <p class="confirm-desc">
              Cette action est irréversible. Le changement
              <strong v-if="deleteTarget">#{{ deleteTarget.id }} — {{ deleteTarget.equipment_name }}</strong>
              sera définitivement supprimé.
            </p>
          </div>
          <div class="modal-foot">
            <button type="button" class="btn btn-secondary" @click="closeDeleteModal" :disabled="deleting">Annuler</button>
            <button type="button" class="btn btn-danger" @click="deleteChange" :disabled="deleting">
              <svg v-if="deleting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/><path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
              {{ deleting ? 'Suppression…' : 'Supprimer' }}
            </button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>
<script>
import axios from 'axios';
import { Link } from '@inertiajs/vue3';
import { showToast } from '../stores/toast';
import AppSelect from './AppSelect.vue';

export default {
  name: 'EquipmentChangeList',
  components: { Link, AppSelect },
  emits: ['edit'],

  data() {
    return {
      types: ['clavier', 'souris', 'écran', 'imprimante', 'connecteurs', 'casque', 'autre'],
      filters: {
        equipment_type: '',
        status: '',
        from_date: '',
        to_date: '',
        search: '',
      },
      perPage: 20,
      changes: [],
      pagination: null,
      stats: { total: 0, pending: 0, approved: 0, rejected: 0 },
      statsLoading: true,
      loading: true,
      loadError: false,
      deleting: false,
      deleteModal: false,
      deleteTarget: null,
      detailItem: null,
      photoModal: false,
      photoModalSrc: '',
      debounceTimer: null,
    };
  },

  computed: {
    canManage() {
      return this.$page?.props?.auth?.role === 'admin';
    },
    typeOptions() {
      return [{ value: '', label: 'Tous les types' }, ...this.types.map(t => ({ value: t, label: t.charAt(0).toUpperCase() + t.slice(1) }))];
    },
    statusOptions() {
      return [
        { value: '', label: 'Tous les statuts' },
        { value: 'pending', label: 'En attente' },
        { value: 'approved', label: 'Approuvé' },
        { value: 'rejected', label: 'Rejeté' },
      ];
    },
    perPageOptions() {
      return [{ value: 10, label: '10' }, { value: 20, label: '20' }, { value: 50, label: '50' }];
    },
    hasActiveFilters() {
      return !!(this.filters.equipment_type || this.filters.status || this.filters.from_date || this.filters.to_date || this.filters.search);
    },
    activeFiltersCount() {
      return [this.filters.equipment_type, this.filters.status, this.filters.from_date, this.filters.to_date, this.filters.search].filter(Boolean).length;
    },
    rangeStart() {
      if (!this.pagination || this.pagination.total === 0) return 0;
      return (this.pagination.current_page - 1) * this.pagination.per_page + 1;
    },
    rangeEnd() {
      if (!this.pagination || this.pagination.total === 0) return 0;
      return Math.min(this.pagination.current_page * this.pagination.per_page, this.pagination.total);
    },
  },

  created() {
    // Applique les filtres transmis par un lien profond (dashboard, alertes...).
    try {
      const query = (this.$page?.url || '').split('?')[1];
      if (query) {
        const params = new URLSearchParams(query);
        ['equipment_type', 'status', 'from_date', 'to_date', 'search'].forEach((key) => {
          if (params.has(key)) this.filters[key] = params.get(key) || '';
        });
      }
    } catch (e) { /* ignore */ }
    this.fetchStats();
    this.fetchChanges();
  },

  methods: {
    async fetchStats() {
      this.statsLoading = true;
      try {
        const { data } = await axios.get('/api/equipment-changes/stats');
        const s = data?.data || {};
        this.stats = {
          total: s.total || 0,
          pending: s.pending || 0,
          approved: s.approved || 0,
          rejected: s.rejected || 0,
        };
      } catch (e) {
        // Les stats sont secondaires : on ne bloque pas la liste.
      } finally {
        this.statsLoading = false;
      }
    },

    async fetchChanges(url = null) {
      this.loading = true;
      this.loadError = false;
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([key, val]) => {
          if (val) params.append(key, val);
        });
        params.append('per_page', String(this.perPage || 20));
        if (url) {
          const page = new URL(url, window.location.origin).searchParams.get('page');
          if (page) params.append('page', page);
        }
        const response = await axios.get('/api/equipment-changes?' + params.toString());
        const payload = response.data.data || {};
        this.changes = payload.data || [];
        this.pagination = {
          current_page: payload.current_page || 1,
          last_page: payload.last_page || 1,
          total: payload.total || 0,
          per_page: payload.per_page || this.perPage,
          prev_page_url: payload.prev_page_url,
          next_page_url: payload.next_page_url,
        };
      } catch (error) {
        this.loadError = true;
        this.changes = [];
        this.pagination = this.pagination || { current_page: 1, last_page: 1, total: 0, per_page: this.perPage, prev_page_url: null, next_page_url: null };
        showToast({ type: 'error', message: 'Erreur lors du chargement des changements.' });
      } finally {
        this.loading = false;
      }
    },

    onFilterChange() {
      this.fetchChanges();
    },

    debouncedSearch() {
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => this.fetchChanges(), 350);
    },

    clearSearch() {
      this.filters.search = '';
      clearTimeout(this.debounceTimer);
      this.fetchChanges();
    },

    resetFilters() {
      this.filters = { equipment_type: '', status: '', from_date: '', to_date: '', search: '' };
      clearTimeout(this.debounceTimer);
      this.fetchChanges();
    },

    applyStatusFilter(status) {
      this.filters.status = this.filters.status === status ? '' : status;
      this.fetchChanges();
    },

    goToPage(page) {
      if (!page || page < 1 || !this.pagination || page > this.pagination.last_page || page === this.pagination.current_page) return;
      this.fetchChanges('/api/equipment-changes?page=' + page);
    },

    formatDate(date) {
      if (!date) return '—';
      const d = new Date(date);
      if (Number.isNaN(d.getTime())) return '—';
      return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
    },

    formatTime(date) {
      if (!date) return '';
      const d = new Date(date);
      if (Number.isNaN(d.getTime())) return '';
      return d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    },

    statusClass(status) {
      const map = { pending: 'status-pending', approved: 'status-approved', rejected: 'status-rejected' };
      return map[status] || 'status-default';
    },

    statusDotClass(status) {
      const map = { pending: 'dot-pending', approved: 'dot-approved', rejected: 'dot-rejected' };
      return map[status] || 'dot-default';
    },

    statusLabel(status) {
      const labels = { pending: 'En attente', approved: 'Approuvé', rejected: 'Rejeté' };
      return labels[status] || status || '—';
    },

    openDetail(item) { this.detailItem = item; },

    editFromDetail(item) {
      this.detailItem = null;
      this.$emit('edit', item);
    },

    openPhotoModal(src) {
      this.photoModalSrc = src;
      this.photoModal = true;
    },

    confirmDelete(item) {
      this.deleteTarget = item;
      this.deleteModal = true;
    },

    closeDeleteModal() {
      if (this.deleting) return;
      this.deleteModal = false;
      this.deleteTarget = null;
    },

    async deleteChange() {
      if (!this.deleteTarget) return;
      this.deleting = true;
      try {
        await axios.delete(`/api/equipment-changes/${this.deleteTarget.id}`);
        showToast({ type: 'success', message: 'Changement supprimé avec succès.' });
        this.deleteModal = false;
        const deletedId = this.deleteTarget.id;
        this.deleteTarget = null;
        if (this.detailItem && this.detailItem.id === deletedId) this.detailItem = null;
        await Promise.all([this.fetchChanges(), this.fetchStats()]);
      } catch (error) {
        showToast({ type: 'error', message: 'Erreur lors de la suppression.' });
      } finally {
        this.deleting = false;
      }
    },

    async validateChange(item, status) {
      try {
        await axios.put(`/api/equipment-changes/${item.id}/validate`, { status, user: this.$page?.props?.auth?.user || 'Administrateur' });
        showToast({ type: 'success', message: `Changement ${status === 'approved' ? 'approuvé' : 'rejeté'} avec succès.` });
        await Promise.all([this.fetchChanges(), this.fetchStats()]);
      } catch (error) {
        showToast({ type: 'error', message: 'Erreur lors de la validation.' });
      }
    },

    async validateFromDetail(item, status) {
      await this.validateChange(item, status);
      if (this.detailItem && this.detailItem.id === item.id) {
        this.detailItem = { ...this.detailItem, status, validated_by: this.$page?.props?.auth?.user || 'Administrateur' };
      }
    },
  },
};
</script>


<style scoped>
.changes-page { display: flex; flex-direction: column; gap: 18px; width: 100%; min-width: 0; }

/* Header */
.page-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}
.page-head-copy { min-width: 0; }
.page-overline {
  margin: 0 0 6px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: var(--ink-3);
}
.page-title-row { display: flex; align-items: center; gap: 10px; }
.page-title {
  margin: 0;
  font-size: 28px;
  line-height: 1.15;
  font-weight: 700;
  letter-spacing: -.02em;
  color: var(--ink);
}
.count-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  padding: 2px 9px;
  border-radius: 999px;
  background: var(--surface-2);
  border: 1px solid var(--line);
  color: var(--ink-2);
  font-size: 12px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.page-desc {
  margin: 6px 0 0;
  font-size: 13px;
  color: var(--ink-3);
}
.page-head-actions { padding-top: 4px; }

/* Stats */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}
.stat-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px 18px;
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 14px;
  box-shadow: var(--shadow-card);
  cursor: pointer;
  text-align: left;
  transition: border-color 180ms ease, box-shadow 180ms ease, transform 180ms ease, background-color 180ms ease;
}
.stat-card:hover { transform: translateY(-1px); box-shadow: var(--shadow-float); border-color: #cbd5e1; }
.stat-card-active { border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(59,130,246,.08); }
.stat-icon {
  width: 42px;
  height: 42px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.stat-icon-blue { background: #eff6ff; color: #2563eb; }
.stat-icon-amber { background: #fffbeb; color: #d97706; }
.stat-icon-green { background: #ecfdf5; color: #059669; }
.stat-icon-red { background: #fef2f2; color: #dc2626; }
.stat-label { margin: 0; font-size: 12px; font-weight: 500; color: var(--ink-3); }
.stat-value {
  margin: 4px 0 0;
  font-size: 28px;
  line-height: 1;
  font-weight: 700;
  letter-spacing: -.02em;
  color: var(--ink);
  font-variant-numeric: tabular-nums;
}

/* Panels */
.panel {
  width: 100%;
  min-width: 0;
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 14px;
  box-shadow: var(--shadow-card);
}
.filter-panel { position: relative; z-index: 5; }
.panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  padding: 14px 18px;
  border-bottom: 1px solid var(--line);
  background: #fbfcfd;
  border-radius: 14px 14px 0 0;
}
.panel-head-left { display: flex; align-items: center; gap: 8px; min-width: 0; }
.panel-title { font-size: 13px; font-weight: 600; color: var(--ink); }
.active-filters-pill {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  border-radius: 999px;
  background: #eff6ff;
  color: #2563eb;
  font-size: 10px;
  font-weight: 700;
}
.btn-reset {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--ink-3);
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: color 160ms ease;
}
.btn-reset:hover:not(:disabled) { color: var(--brand); }
.btn-reset:disabled { opacity: .45; cursor: default; }

/* Filters */
.filter-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 14px 16px;
  padding: 16px 18px 18px;
}
.filter-field { min-width: 0; }
.filter-label {
  display: block;
  margin-bottom: 6px;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: .04em;
  text-transform: uppercase;
  color: var(--ink-3);
}
.filter-control {
  width: 100%;
  min-height: 40px;
  padding: 0 12px;
  border-radius: 10px;
  border: 1px solid #dbe2ea;
  background: #f8fafc;
  color: var(--ink);
  font-size: 13px;
  transition: border-color 180ms ease, box-shadow 180ms ease, background-color 180ms ease;
  outline: none;
}
.filter-control:hover { border-color: #bfc9d6; }
.filter-control:focus {
  border-color: #93b4fd;
  background: #fff;
  box-shadow: 0 0 0 3px rgba(59,130,246,.10);
}
.filter-select {
  appearance: none;
  -webkit-appearance: none;
  padding-right: 34px;
  cursor: pointer;
}
.select-wrap { position: relative; }
.select-caret {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  width: 16px;
  height: 16px;
  color: var(--ink-3);
  pointer-events: none;
}
.search-wrap { position: relative; }
.search-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  width: 16px;
  height: 16px;
  color: #94a3b8;
  pointer-events: none;
}
.filter-control-search { padding-left: 36px; padding-right: 34px; }
.search-clear {
  position: absolute;
  right: 8px;
  top: 50%;
  transform: translateY(-50%);
  width: 24px;
  height: 24px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: var(--ink-3);
  display: grid;
  place-items: center;
  cursor: pointer;
}
.search-clear:hover { background: #eef2f7; color: var(--ink); }

/* Table */
.table-panel { overflow: hidden; }
.table-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
  padding: 14px 18px;
  border-bottom: 1px solid var(--line);
}
.results-count { margin: 0; font-size: 13px; color: var(--ink-3); }
.results-count strong { color: var(--ink); font-weight: 600; }
.results-filtered { color: var(--ink-3); }
.table-toolbar-right { display: flex; align-items: center; gap: 8px; }
.per-page-label { font-size: 12px; color: var(--ink-3); white-space: nowrap; }
.select-wrap-sm { width: 84px; }
.per-page-select { width: 92px; }
.filter-select-sm { min-height: 34px; padding-top: 0; padding-bottom: 0; }

.table-wrap { width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.data-table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  min-width: 1120px;
}
.data-table th {
  padding: 13px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: .06em;
  text-transform: uppercase;
  color: #64748b;
  background: #f8fafc;
  border-bottom: 1px solid var(--line);
  white-space: nowrap;
}
.data-table td {
  padding: 14px 16px;
  font-size: 13px;
  color: var(--ink-2);
  vertical-align: middle;
  border-bottom: 1px solid #edf1f5;
  white-space: nowrap;
}
.data-row { transition: background-color 180ms ease; }
.data-row:hover { background: #f9fafb; }
.data-row:hover .action-btn { opacity: 1; }

.col-id { width: 72px; }
.col-qty, .col-status, .col-actions { text-align: center; }
.id-text { font-size: 12px; font-weight: 500; color: var(--ink-3); font-variant-numeric: tabular-nums; }
.type-pill {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 999px;
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #dbeafe;
  font-size: 11px;
  font-weight: 600;
  text-transform: capitalize;
}
.cell-primary { color: var(--ink); font-weight: 500; }
.name-link {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--ink);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
  text-align: left;
}
.name-link:hover { color: var(--brand); text-decoration: underline; text-underline-offset: 2px; }
.cell-sub { margin: 3px 0 0; font-size: 11px; color: var(--ink-3); font-weight: 400; }
.qty-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  height: 24px;
  padding: 0 8px;
  border-radius: 999px;
  background: #f1f5f9;
  color: #475569;
  font-size: 12px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
.truncate-text {
  display: inline-block;
  max-width: 220px;
  overflow: hidden;
  text-overflow: ellipsis;
  vertical-align: bottom;
}
.truncate-text-sm { max-width: 140px; }
.date-main { display: block; color: var(--ink); font-variant-numeric: tabular-nums; }
.date-sub { display: block; margin-top: 2px; font-size: 11px; color: var(--ink-3); font-variant-numeric: tabular-nums; }

/* Status */
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 10px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
  border: 1px solid transparent;
  white-space: nowrap;
}
.status-dot { width: 6px; height: 6px; border-radius: 999px; flex-shrink: 0; }
.status-pending { background: #fff7ed; color: #c2410c; border-color: #fed7aa; }
.dot-pending { background: #f97316; }
.status-approved { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }
.dot-approved { background: #10b981; }
.status-rejected { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
.dot-rejected { background: #ef4444; }
.status-default { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
.dot-default { background: #94a3b8; }

/* Actions */
.actions { display: inline-flex; align-items: center; justify-content: center; gap: 6px; }
.action-btn {
  width: 32px;
  height: 32px;
  display: inline-grid;
  place-items: center;
  border-radius: 8px;
  border: 1px solid transparent;
  background: transparent;
  cursor: pointer;
  transition: background-color 160ms ease, color 160ms ease, border-color 160ms ease, opacity 160ms ease;
  opacity: .72;
}
.action-btn:hover, .action-btn:focus-visible { opacity: 1; }
.action-btn-view { color: #475569; }
.action-btn-view:hover { background: #f1f5f9; color: #0f172a; }
.action-btn-edit { color: #b45309; }
.action-btn-edit:hover { background: #fffbeb; color: #92400e; border-color: #fde68a; }
.action-btn-approve { color: #059669; }
.action-btn-approve:hover { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
.action-btn-reject, .action-btn-delete { color: #dc2626; }
.action-btn-reject:hover, .action-btn-delete:hover { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }

/* Footer / pagination */
.table-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 18px;
  border-top: 1px solid var(--line);
  background: #fcfcfd;
  border-radius: 0 0 14px 14px;
  flex-wrap: wrap;
}
.pagination-info, .page-indicator { margin: 0; font-size: 13px; color: var(--ink-3); }
.pagination-info strong, .page-indicator strong { color: var(--ink); font-weight: 600; }
.table-footer-right { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
.pagination-buttons { display: flex; align-items: center; gap: 8px; }
.btn-page {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 36px;
  padding: 0 14px;
  border-radius: 10px;
  border: 1px solid #dbe2ea;
  background: #fff;
  color: var(--ink);
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
}
.btn-page:hover:not(:disabled) { background: #f8fafc; border-color: #cbd5e1; }
.btn-page:disabled { opacity: .5; cursor: not-allowed; }

/* Empty / skeleton */
.empty-state {
  padding: 52px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}
.empty-icon {
  width: 52px; height: 52px;
  border-radius: 14px;
  display: grid; place-items: center;
  background: #f1f5f9; color: #64748b;
  margin-bottom: 4px;
}
.empty-icon-error { background: #fef2f2; color: #dc2626; }
.empty-title { margin: 0; font-size: 15px; font-weight: 600; color: var(--ink); }
.empty-desc { margin: 0; font-size: 13px; color: var(--ink-3); max-width: 340px; line-height: 1.5; }

.skel {
  display: inline-block;
  height: 10px;
  border-radius: 999px;
  background: linear-gradient(90deg, #eef2f7 25%, #f7f9fb 37%, #eef2f7 63%);
  background-size: 400% 100%;
  animation: skel 1.2s ease-in-out infinite;
}
.skel-id { width: 28px; }
.skel-badge { width: 72px; height: 24px; }
.skel-text { width: 110px; }
.skel-text-long { width: 170px; }
.skel-text-sm { width: 72px; }
.skel-num { width: 28px; height: 24px; }
.skel-date { width: 84px; }
.skel-actions { width: 96px; height: 28px; border-radius: 8px; }
@keyframes skel { 0% { background-position: 100% 0; } 100% { background-position: 0 0; } }

/* Modal */
.modal-overlay {
  position: fixed; inset: 0; z-index: 60;
  background: rgba(15, 23, 42, .42);
  backdrop-filter: blur(4px);
  display: flex; align-items: center; justify-content: center;
  padding: 20px;
}
.modal-overlay-dark { background: rgba(2, 6, 23, .72); }
.modal-panel {
  width: min(100%, 760px);
  max-height: calc(100vh - 40px);
  overflow: auto;
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 18px;
  box-shadow: 0 24px 60px rgba(15, 23, 42, .22);
}
.modal-panel-sm { width: min(100%, 480px); }
.modal-head {
  display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;
  padding: 20px 24px;
  border-bottom: 1px solid var(--line);
}
.modal-overline { margin: 0 0 4px; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--ink-3); }
.modal-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--ink); letter-spacing: -.01em; }
.modal-close {
  width: 36px; height: 36px; border: 0; border-radius: 10px;
  background: transparent; color: var(--ink-3); display: grid; place-items: center; cursor: pointer;
}
.modal-close:hover { background: #f1f5f9; color: var(--ink); }
.modal-close-light { position: absolute; top: -10px; right: -10px; background: #fff; color: #334155; box-shadow: 0 4px 12px rgba(0,0,0,.15); }
.modal-body { padding: 22px 24px; }
.modal-foot {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 16px 24px;
  border-top: 1px solid var(--line);
  background: #fbfcfd;
  border-radius: 0 0 18px 18px;
  flex-wrap: wrap;
}
.modal-foot-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

.detail-status-row { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; }
.detail-date { font-size: 13px; color: var(--ink-3); }
.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px 24px;
}
.detail-field { min-width: 0; }
.detail-label { margin: 0 0 5px; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--ink-3); }
.detail-value { margin: 0; font-size: 14px; color: var(--ink); line-height: 1.5; }
.detail-value-block { padding: 12px 14px; background: #f8fafc; border: 1px solid #edf1f5; border-radius: 10px; }
.detail-block { margin-top: 18px; }
.detail-photo { max-width: 240px; max-height: 180px; object-fit: cover; border-radius: 10px; border: 1px solid var(--line); cursor: pointer; }
.mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }

.confirm-icon {
  width: 44px; height: 44px; border-radius: 12px;
  background: #fef2f2; color: #dc2626;
  display: grid; place-items: center; margin-bottom: 16px;
}
.confirm-title { margin: 0; font-size: 18px; font-weight: 700; color: var(--ink); }
.confirm-desc { margin: 10px 0 0; font-size: 14px; line-height: 1.6; color: var(--ink-2); }
.confirm-desc strong { color: var(--ink); }

.btn-danger { background: #dc2626; color: #fff; border: 1px solid #dc2626; }
.btn-danger:hover:not(:disabled) { background: #b91c1c; border-color: #b91c1c; }
.btn-danger-soft { background: #fff; color: #dc2626; border: 1px solid #fecaca; }
.btn-danger-soft:hover { background: #fef2f2; }
.btn-success-soft { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
.btn-success-soft:hover { background: #d1fae5; }

.photo-modal { position: relative; max-width: min(100%, 960px); }
.photo-modal-img { display: block; max-width: 100%; max-height: calc(100vh - 80px); border-radius: 12px; box-shadow: 0 24px 60px rgba(0,0,0,.35); }

/* Modal transition */
.modal-fade-enter-active, .modal-fade-leave-active { transition: opacity 200ms ease; }
.modal-fade-enter-active .modal-panel, .modal-fade-leave-active .modal-panel,
.modal-fade-enter-active .photo-modal, .modal-fade-leave-active .photo-modal { transition: transform 200ms ease, opacity 200ms ease; }
.modal-fade-enter-from, .modal-fade-leave-to { opacity: 0; }
.modal-fade-enter-from .modal-panel, .modal-fade-leave-to .modal-panel,
.modal-fade-enter-from .photo-modal, .modal-fade-leave-to .photo-modal { transform: translateY(8px) scale(.98); opacity: 0; }

/* Responsive */
@media (max-width: 1200px) {
  .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .filter-field-search { grid-column: span 2; }
}
@media (max-width: 960px) {
  .filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 720px) {
  .page-title { font-size: 24px; }
  .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
  .stat-card { padding: 14px; gap: 10px; }
  .stat-value { font-size: 24px; }
  .filter-grid { grid-template-columns: 1fr; }
  .filter-field-search { grid-column: span 1; }
  .table-toolbar, .table-footer { flex-direction: column; align-items: flex-start; }
  .table-footer-right { width: 100%; justify-content: space-between; }
  .detail-grid { grid-template-columns: 1fr; }
  .modal-head, .modal-body, .modal-foot { padding-left: 18px; padding-right: 18px; }
}
@media (max-width: 480px) {
  .stats-grid { grid-template-columns: 1fr; }
  .pagination-buttons { width: 100%; }
  .btn-page { flex: 1; justify-content: center; }
}
</style>