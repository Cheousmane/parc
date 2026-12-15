<template>
  <div class="dash-page">
    <!-- En-tête -->
    <header class="dash-head">
      <div class="min-w-0">
        <p class="dash-overline">Opérations · Changements</p>
        <div class="flex flex-wrap items-center gap-2.5">
          <h1 class="dash-title">Changements</h1>
          <span class="dash-chip tnum" :title="`${stats.total} changement(s) au total`">{{ stats.total }}</span>
        </div>
        <p class="dash-subtitle">
          Suivez les demandes de remplacement de matériel, leur validation et leur historique.
        </p>
      </div>
      <div class="dash-head-actions">
        <Link v-if="canManage" href="/changements/creer" class="btn btn-primary btn-sm">
          <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
          </svg>
          Nouveau changement
        </Link>
      </div>
    </header>

    <!-- Indicateurs -->
    <section class="dash-kpi-grid" aria-label="Indicateurs des changements">
      <button
        type="button"
        class="card dash-kpi-card clickable"
        :class="{ 'kpi-active': !filters.status }"
        :aria-pressed="!filters.status ? 'true' : 'false'"
        @click="applyStatusFilter('')"
      >
        <div class="dash-kpi-top">
          <div class="min-w-0">
            <p class="dash-kpi-label">Total des changements</p>
            <p class="dash-kpi-value mt-1.5">{{ statsLoading ? '—' : stats.total }}</p>
          </div>
          <span class="dash-kpi-icon" style="background: var(--brand-soft); color: var(--brand)" aria-hidden="true">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
          </span>
        </div>
        <div class="dash-kpi-foot">
          <span class="dash-kpi-share tnum">100 %</span>
          <span>du registre</span>
        </div>
      </button>

      <button
        type="button"
        class="card dash-kpi-card clickable"
        :class="{ 'kpi-active': filters.status === 'pending' }"
        :aria-pressed="filters.status === 'pending' ? 'true' : 'false'"
        @click="applyStatusFilter('pending')"
      >
        <div class="dash-kpi-top">
          <div class="min-w-0">
            <p class="dash-kpi-label">En attente</p>
            <p class="dash-kpi-value mt-1.5">{{ statsLoading ? '—' : stats.pending }}</p>
          </div>
          <span class="dash-kpi-icon" style="background: var(--warning-soft); color: var(--warning)" aria-hidden="true">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z" />
            </svg>
          </span>
        </div>
        <div class="dash-kpi-foot">
          <span class="dash-kpi-share tnum">{{ statShare('pending') }} %</span>
          <span>à valider</span>
        </div>
      </button>

      <button
        type="button"
        class="card dash-kpi-card clickable"
        :class="{ 'kpi-active': filters.status === 'approved' }"
        :aria-pressed="filters.status === 'approved' ? 'true' : 'false'"
        @click="applyStatusFilter('approved')"
      >
        <div class="dash-kpi-top">
          <div class="min-w-0">
            <p class="dash-kpi-label">Approuvés</p>
            <p class="dash-kpi-value mt-1.5">{{ statsLoading ? '—' : stats.approved }}</p>
          </div>
          <span class="dash-kpi-icon" style="background: var(--success-soft); color: var(--success)" aria-hidden="true">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </span>
        </div>
        <div class="dash-kpi-foot">
          <span class="dash-kpi-share tnum">{{ statShare('approved') }} %</span>
          <span>validés</span>
        </div>
      </button>

      <button
        type="button"
        class="card dash-kpi-card clickable"
        :class="{ 'kpi-active': filters.status === 'rejected' }"
        :aria-pressed="filters.status === 'rejected' ? 'true' : 'false'"
        @click="applyStatusFilter('rejected')"
      >
        <div class="dash-kpi-top">
          <div class="min-w-0">
            <p class="dash-kpi-label">Rejetés</p>
            <p class="dash-kpi-value mt-1.5">{{ statsLoading ? '—' : stats.rejected }}</p>
          </div>
          <span class="dash-kpi-icon" style="background: var(--danger-soft); color: var(--danger)" aria-hidden="true">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </span>
        </div>
        <div class="dash-kpi-foot">
          <span class="dash-kpi-share tnum">{{ statShare('rejected') }} %</span>
          <span>refusés</span>
        </div>
      </button>
    </section>

    <!-- Filtres -->
    <section class="card dash-filterbar" aria-label="Filtres des changements">
      <BaseSelect
        v-model="filters.equipment_type"
        label="Type d'équipement"
        :options="typeOptions"
        placeholder="Tous les types"
        @update:model-value="onFilterChange()"
      />
      <BaseSelect
        v-model="filters.status"
        label="Statut"
        :options="statusOptions"
        placeholder="Tous les statuts"
        @update:model-value="onFilterChange()"
      />
      <BaseDatePicker
        v-model="filters.from_date"
        label="Du"
        @update:model-value="onFilterChange()"
      />
      <BaseDatePicker
        v-model="filters.to_date"
        label="Au"
        @update:model-value="onFilterChange()"
      />
      <div class="filter-search">
        <BaseInput
          v-model="filters.search"
          label="Recherche"
          placeholder="Nom, technicien, n° de série…"
          @update:model-value="debouncedSearch"
        >
          <template #prefix>
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </template>
        </BaseInput>
      </div>
      <div class="flex items-end">
        <BaseButton
          variant="secondary"
          class="w-full"
          :disabled="!hasActiveFilters"
          title="Réinitialiser les filtres"
          @click="resetFilters"
        >
          <svg fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
          Réinitialiser
        </BaseButton>
      </div>
    </section>

    <!-- Tableau -->
    <section class="card overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-b" style="border-color: var(--line)">
        <p class="text-xs m-0" style="color: var(--ink-3)">
          <template v-if="loading && !changes.length">Chargement des changements…</template>
          <template v-else>
            <strong class="tnum" style="color: var(--ink)">{{ pagination ? pagination.total : 0 }}</strong>
            résultat{{ (pagination?.total || 0) > 1 ? 's' : '' }}
            <span v-if="hasActiveFilters"> · filtres actifs</span>
          </template>
        </p>
        <div class="flex items-center gap-2">
          <span class="text-xs" style="color: var(--ink-3)">Par page</span>
          <div style="width: 88px">
            <BaseSelect
              :model-value="perPage"
              :options="perPageOptions"
              size="sm"
              placeholder="20"
              @update:model-value="changePerPage"
            />
          </div>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="table-modern min-w-[1080px]">
          <thead>
            <tr>
              <th>ID</th>
              <th>Type</th>
              <th>Équipement</th>
              <th style="text-align:center">Qté</th>
              <th>Motif</th>
              <th>Date / Heure</th>
              <th>Technicien</th>
              <th>Lieu</th>
              <th style="text-align:center">Statut</th>
              <th style="text-align:right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <!-- Squelette -->
            <template v-if="loading && !changes.length">
              <tr v-for="n in 6" :key="'sk-' + n">
                <td><BaseSkeleton width="32px" height="12px" /></td>
                <td><BaseSkeleton width="74px" height="20px" rounded="999px" /></td>
                <td>
                  <BaseSkeleton width="150px" height="12px" />
                  <div class="mt-1.5"><BaseSkeleton width="90px" height="9px" /></div>
                </td>
                <td style="text-align:center"><BaseSkeleton width="26px" height="12px" /></td>
                <td><BaseSkeleton width="170px" height="12px" /></td>
                <td>
                  <BaseSkeleton width="78px" height="12px" />
                  <div class="mt-1.5"><BaseSkeleton width="42px" height="9px" /></div>
                </td>
                <td><BaseSkeleton width="100px" height="12px" /></td>
                <td><BaseSkeleton width="80px" height="12px" /></td>
                <td style="text-align:center"><BaseSkeleton width="82px" height="20px" rounded="999px" /></td>
                <td><div class="flex justify-end"><BaseSkeleton width="104px" height="26px" /></div></td>
              </tr>
            </template>

            <!-- Erreur -->
            <tr v-else-if="loadError">
              <td colspan="10" style="padding-top: 0; padding-bottom: 0">
                <BaseEmptyState
                  title="Impossible de charger les changements"
                  description="Vérifiez votre connexion, puis réessayez."
                >
                  <template #icon>
                    <svg class="w-5 h-5" style="color: var(--danger)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                  </template>
                  <template #action>
                    <BaseButton variant="secondary" size="sm" @click="fetchChanges()">Réessayer</BaseButton>
                  </template>
                </BaseEmptyState>
              </td>
            </tr>

            <!-- Vide (filtres actifs) -->
            <tr v-else-if="!changes.length && hasActiveFilters">
              <td colspan="10" style="padding-top: 0; padding-bottom: 0">
                <BaseEmptyState
                  title="Aucun résultat"
                  description="Aucun changement ne correspond aux filtres sélectionnés."
                >
                  <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                  </template>
                  <template #action>
                    <BaseButton variant="secondary" size="sm" @click="resetFilters">Réinitialiser les filtres</BaseButton>
                  </template>
                </BaseEmptyState>
              </td>
            </tr>

            <!-- Vide (aucune donnée) -->
            <tr v-else-if="!changes.length">
              <td colspan="10" style="padding-top: 0; padding-bottom: 0">
                <BaseEmptyState
                  title="Aucun changement enregistré"
                  description="Les demandes de changement apparaîtront ici dès leur création."
                >
                  <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                    </svg>
                  </template>
                  <template #action>
                    <Link v-if="canManage" href="/changements/creer" class="btn btn-primary btn-sm">Créer un changement</Link>
                  </template>
                </BaseEmptyState>
              </td>
            </tr>

            <!-- Lignes -->
            <tr v-for="item in changes" :key="item.id" @dblclick="openDetail(item)">
              <td class="whitespace-nowrap">
                <span class="tnum text-xs font-semibold" style="color: var(--ink-3)">#{{ item.id }}</span>
              </td>
              <td>
                <BaseBadge variant="brand" class="capitalize">{{ item.equipment_type || '—' }}</BaseBadge>
              </td>
              <td>
                <button type="button" class="name-link" :title="item.equipment_name" @click="openDetail(item)">
                  {{ item.equipment_name }}
                </button>
                <p v-if="item.brand || item.model" class="cell-sub">
                  {{ [item.brand, item.model].filter(Boolean).join(' · ') }}
                </p>
              </td>
              <td class="text-center font-bold tnum" style="color: var(--ink)">{{ item.quantity || 1 }}</td>
              <td>
                <span class="cell-truncate" :title="item.replacement_reason || ''">{{ item.replacement_reason || '—' }}</span>
              </td>
              <td class="whitespace-nowrap">
                <span class="cell-date">{{ formatDate(item.change_date) }}</span>
                <span class="cell-time">{{ formatTime(item.change_date) }}</span>
              </td>
              <td>
                <span class="cell-truncate" :title="item.changed_by || ''">{{ item.changed_by || '—' }}</span>
              </td>
              <td>
                <span class="cell-truncate cell-truncate-sm" :title="item.location || ''">{{ item.location || '—' }}</span>
              </td>
              <td style="text-align:center">
                <BaseBadge :variant="statusVariant(item.status)" dot>{{ statusLabel(item.status) }}</BaseBadge>
              </td>
              <td>
                <div class="flex items-center justify-end gap-1">
                  <button type="button" class="icon-btn icon-btn-sm" title="Voir les détails" aria-label="Voir les détails" @click="openDetail(item)">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                  </button>
                  <button v-if="canManage" type="button" class="icon-btn icon-btn-sm" title="Modifier" aria-label="Modifier le changement" @click="$emit('edit', item)">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                    </svg>
                  </button>
                  <button v-if="canManage && item.status === 'pending'" type="button" class="icon-btn icon-btn-sm" title="Approuver" aria-label="Approuver le changement" @click="validateChange(item, 'approved')">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                  </button>
                  <button v-if="canManage && item.status === 'pending'" type="button" class="icon-btn icon-btn-sm" title="Rejeter" aria-label="Rejeter le changement" @click="validateChange(item, 'rejected')">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                  </button>
                  <button v-if="canManage" type="button" class="icon-btn icon-btn-sm" title="Supprimer" aria-label="Supprimer le changement" @click="confirmDelete(item)">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="px-4 py-3 border-t" style="border-color: var(--line)">
        <BasePagination
          :current-page="pagination?.current_page || 1"
          :last-page="pagination?.last_page || 1"
          :total="pagination?.total || 0"
          :per-page="pagination?.per_page || perPage"
          @change="goToPage"
        />
      </div>
    </section>

    <!-- Fiche de détail -->
    <BaseModal
      :model-value="!!detailItem"
      :title="detailItem?.equipment_name || 'Détail du changement'"
      :subtitle="detailItem ? `Changement #${detailItem.id}` : ''"
      size="xl"
      @update:model-value="detailItem = null"
    >
      <div v-if="detailItem" class="flex flex-col gap-4">
        <!-- Bandeau de statut -->
        <div class="flex flex-wrap items-center gap-2">
          <BaseBadge :variant="statusVariant(detailItem.status)" dot>{{ statusLabel(detailItem.status) }}</BaseBadge>
          <BaseBadge variant="brand" class="capitalize">{{ detailItem.equipment_type || '—' }}</BaseBadge>
          <BaseBadge v-if="detailItem.location" variant="neutral">{{ detailItem.location }}</BaseBadge>
          <span class="text-xs ml-auto" style="color: var(--ink-3)">
            {{ formatDate(detailItem.change_date) }} à {{ formatTime(detailItem.change_date) }}
          </span>
        </div>

        <!-- Champs principaux -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-4">
          <div class="detail-field">
            <p class="detail-label">Quantité</p>
            <p class="detail-value tnum">{{ detailItem.quantity || 1 }}</p>
          </div>
          <div class="detail-field">
            <p class="detail-label">Marque</p>
            <p class="detail-value">{{ detailItem.brand || '—' }}</p>
          </div>
          <div class="detail-field">
            <p class="detail-label">Modèle</p>
            <p class="detail-value">{{ detailItem.model || '—' }}</p>
          </div>
          <div class="detail-field">
            <p class="detail-label">N° de série</p>
            <p class="detail-value mono">{{ detailItem.serial_number || '—' }}</p>
          </div>
          <div class="detail-field">
            <p class="detail-label">Technicien</p>
            <p class="detail-value">{{ detailItem.changed_by || '—' }}</p>
          </div>
          <div class="detail-field">
            <p class="detail-label">Lieu</p>
            <p class="detail-value">{{ detailItem.location || '—' }}</p>
          </div>
        </div>

        <!-- Motif -->
        <div class="detail-block-card">
          <p class="detail-label">Motif du remplacement</p>
          <p class="detail-value">{{ detailItem.replacement_reason || '—' }}</p>
        </div>

        <!-- Ancien / nouveau équipement -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div v-if="detailItem.previous_equipment_name || detailItem.previous_serial_number" class="detail-block-card">
            <p class="detail-label">Ancien équipement</p>
            <p class="detail-value">{{ detailItem.previous_equipment_name || '—' }}</p>
            <p v-if="detailItem.previous_serial_number" class="detail-value mono mt-1" style="color: var(--ink-3)">
              S/N {{ detailItem.previous_serial_number }}
            </p>
          </div>
          <div class="detail-block-card">
            <p class="detail-label">Nouvel équipement</p>
            <p class="detail-value">{{ detailItem.equipment_name || '—' }}</p>
            <p class="detail-value mt-1" style="color: var(--ink-3)">
              {{ [detailItem.equipment_type, detailItem.brand, detailItem.model].filter(Boolean).join(' · ') || '—' }}
            </p>
            <p v-if="detailItem.serial_number" class="detail-value mono mt-1" style="color: var(--ink-3)">
              S/N {{ detailItem.serial_number }}
            </p>
          </div>
        </div>

        <!-- Validation -->
        <div class="detail-block-card">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="detail-label m-0">Validation</p>
            <BaseBadge :variant="statusVariant(detailItem.status)" dot>{{ statusLabel(detailItem.status) }}</BaseBadge>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 mt-2.5">
            <div class="detail-field">
              <p class="detail-label">Validé par</p>
              <p class="detail-value">{{ detailItem.validated_by || '—' }}</p>
            </div>
            <div class="detail-field">
              <p class="detail-label">Validé le</p>
              <p class="detail-value">{{ detailItem.validated_at ? formatDate(detailItem.validated_at) + ' à ' + formatTime(detailItem.validated_at) : '—' }}</p>
            </div>
          </div>
        </div>

        <!-- Historique -->
        <div class="detail-block-card">
          <p class="detail-label">Historique</p>
          <ul class="history-list">
            <li v-if="detailItem.created_at" class="history-item">
              <span class="history-dot" style="background: var(--info)"></span>
              <span>Demande créée</span>
              <span class="history-date">{{ formatDate(detailItem.created_at) }} à {{ formatTime(detailItem.created_at) }}</span>
            </li>
            <li v-if="detailItem.validated_at" class="history-item">
              <span class="history-dot" :style="{ background: statusVariant(detailItem.status) === 'danger' ? 'var(--danger)' : 'var(--success)' }"></span>
              <span>{{ detailItem.status === 'rejected' ? 'Demande rejetée' : 'Demande approuvée' }}</span>
              <span class="history-date">
                {{ detailItem.validated_by || '—' }} · {{ formatDate(detailItem.validated_at) }} à {{ formatTime(detailItem.validated_at) }}
              </span>
            </li>
            <li v-if="!detailItem.created_at && !detailItem.validated_at" class="history-item">
              <span class="history-dot" style="background: var(--ink-3)"></span>
              <span>Aucun événement enregistré</span>
            </li>
          </ul>
        </div>

        <!-- Notes -->
        <div v-if="detailItem.notes" class="detail-block-card">
          <p class="detail-label">Notes</p>
          <p class="detail-value whitespace-pre-line">{{ detailItem.notes }}</p>
        </div>

        <!-- Photo -->
        <div v-if="detailItem.photo_url" class="detail-block-card">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <p class="detail-label m-0">Photo du matériel</p>
            <a :href="detailItem.photo_url" download class="text-xs font-semibold" style="color: var(--brand-2)">
              Télécharger
            </a>
          </div>
          <button type="button" class="photo-thumb" title="Agrandir la photo" aria-label="Agrandir la photo" @click="openPhotoModal(detailItem.photo_url)">
            <img :src="detailItem.photo_url" alt="Photo du changement" />
          </button>
        </div>
      </div>

      <template #footer>
        <BaseButton variant="secondary" @click="detailItem = null">Fermer</BaseButton>
        <template v-if="canManage && detailItem">
          <BaseButton variant="secondary" @click="editFromDetail(detailItem)">Modifier</BaseButton>
          <BaseButton v-if="detailItem.status === 'pending'" variant="danger" @click="validateFromDetail(detailItem, 'rejected')">Rejeter</BaseButton>
          <BaseButton v-if="detailItem.status === 'pending'" variant="primary" @click="validateFromDetail(detailItem, 'approved')">Approuver</BaseButton>
        </template>
      </template>
    </BaseModal>

    <!-- Photo agrandie -->
    <BaseModal
      :model-value="photoModal"
      title="Photo du changement"
      :subtitle="detailItem?.equipment_name || ''"
      size="xl"
      @update:model-value="photoModal = false"
    >
      <img
        :src="photoModalSrc"
        alt="Photo agrandie"
        class="w-full h-auto rounded-xl"
        style="max-height: 70vh; object-fit: contain; background: var(--surface-2)"
      />
    </BaseModal>

    <!-- Suppression -->
    <BaseModal
      :model-value="deleteModal"
      title="Supprimer ce changement ?"
      subtitle="Cette action est irréversible."
      size="sm"
      @update:model-value="closeDeleteModal"
    >
      <div class="flex items-start gap-3">
        <span class="confirm-icon" aria-hidden="true">
          <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
          </svg>
        </span>
        <p class="text-sm m-0 leading-relaxed" style="color: var(--ink-2)">
          Le changement
          <strong v-if="deleteTarget" style="color: var(--ink)">#{{ deleteTarget.id }} — {{ deleteTarget.equipment_name }}</strong>
          sera définitivement supprimé, ainsi que sa photo éventuelle.
        </p>
      </div>
      <template #footer>
        <BaseButton variant="secondary" :disabled="deleting" @click="closeDeleteModal">Annuler</BaseButton>
        <BaseButton variant="danger" :loading="deleting" @click="deleteChange">Supprimer</BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<script>
import axios from 'axios';
import { Link } from '@inertiajs/vue3';
import { showToast } from '../stores/toast';
import BaseInput from './ui/BaseInput.vue';
import BaseSelect from './ui/BaseSelect.vue';
import BaseDatePicker from './ui/BaseDatePicker.vue';
import BaseButton from './ui/BaseButton.vue';
import BaseBadge from './ui/BaseBadge.vue';
import BaseModal from './ui/BaseModal.vue';
import BasePagination from './ui/BasePagination.vue';
import BaseSkeleton from './ui/BaseSkeleton.vue';
import BaseEmptyState from './ui/BaseEmptyState.vue';

export default {
  name: 'EquipmentChangeList',
  components: {
    Link,
    BaseInput, BaseSelect, BaseDatePicker, BaseButton, BaseBadge,
    BaseModal, BasePagination, BaseSkeleton, BaseEmptyState,
  },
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

    changePerPage(val) {
      this.perPage = Number(val) || 20;
      this.onFilterChange();
    },

    debouncedSearch() {
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => this.fetchChanges(), 350);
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

    statusVariant(status) {
      const map = { pending: 'warning', approved: 'success', rejected: 'danger' };
      return map[status] || 'neutral';
    },

    statusLabel(status) {
      const labels = { pending: 'En attente', approved: 'Approuvé', rejected: 'Rejeté' };
      return labels[status] || status || '—';
    },

    statShare(key) {
      if (!this.stats.total) return 0;
      return Math.round(((this.stats[key] || 0) / this.stats.total) * 100);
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
        this.detailItem = { ...this.detailItem, status, validated_by: this.$page?.props?.auth?.user || 'Administrateur', validated_at: new Date().toISOString() };
      }
    },
  },
};
</script>

<style scoped>
.filter-search { grid-column: span 2; }

.kpi-active {
  border-color: var(--brand-line);
  box-shadow: 0 0 0 3px var(--brand-soft);
}

.name-link {
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--ink);
  font: inherit;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
  transition: color var(--transition-fast);
}
.name-link:hover { color: var(--brand-2); text-decoration: underline; text-underline-offset: 2px; }

.cell-sub { margin: 2px 0 0; font-size: 11.5px; color: var(--ink-3); }

.cell-truncate {
  display: inline-block;
  max-width: 200px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  vertical-align: bottom;
  color: var(--ink-2);
}
.cell-truncate-sm { max-width: 140px; }

.cell-date { display: block; color: var(--ink); font-variant-numeric: tabular-nums; }
.cell-time { display: block; margin-top: 2px; font-size: 11px; color: var(--ink-3); font-variant-numeric: tabular-nums; }

.detail-field { min-width: 0; }
.detail-label {
  margin: 0 0 4px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: .05em;
  text-transform: uppercase;
  color: var(--ink-3);
}
.detail-value { margin: 0; font-size: 13.5px; line-height: 1.5; color: var(--ink); }
.detail-block-card {
  padding: .875rem 1rem;
  border-radius: 12px;
  background: var(--surface-2);
  border: 1px solid var(--line);
}

.history-list { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: .45rem; }
.history-item {
  display: flex;
  align-items: center;
  gap: .5rem;
  font-size: 12.5px;
  color: var(--ink-2);
  flex-wrap: wrap;
}
.history-dot { width: 7px; height: 7px; border-radius: 999px; flex-shrink: 0; }
.history-date { margin-left: auto; font-size: 11.5px; color: var(--ink-3); font-variant-numeric: tabular-nums; }

.photo-thumb {
  display: block;
  padding: 0;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--surface);
  overflow: hidden;
  cursor: zoom-in;
  transition: border-color var(--transition-base);
}
.photo-thumb:hover { border-color: var(--line-strong); }
.photo-thumb img { display: block; max-width: 280px; max-height: 190px; width: 100%; object-fit: cover; }

.confirm-icon {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--danger-soft);
  color: var(--danger);
}
.confirm-icon svg { width: 20px; height: 20px; }

@media (max-width: 640px) {
  .filter-search { grid-column: 1 / -1; }
  .photo-thumb img { max-width: 100%; }
  .history-date { margin-left: 0; width: 100%; }
}
</style>
