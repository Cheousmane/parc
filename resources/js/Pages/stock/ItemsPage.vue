<template>
  <Head><title>Équipements — Gestion Parc Informatique CALME MALI</title></Head>
  <app-layout>
    <template #header>
      <button
        @click="$inertia.visit('/stock')"
        class="icon-btn"
        title="Retour à la vue stock"
        aria-label="Retour à la vue stock"
      >
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 12H5m7-7l-7 7 7 7" />
        </svg>
      </button>
    </template>

    <div class="dash-page">
      <!-- En-tête -->
      <header class="dash-head">
        <div class="min-w-0">
          <p class="dash-overline">Opérations · Stock</p>
          <h1 class="dash-title">Équipements</h1>
          <p class="dash-subtitle">
            Inventaire du parc informatique — consultez les équipements, leur stock et leurs affectations.
          </p>
        </div>
        <div class="dash-head-actions">
          <BaseButton variant="secondary" size="sm" :loading="exporting" title="Exporter au format Excel" @click="exportCsv">
            <svg v-if="!exporting" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            {{ exporting ? 'Export…' : 'Excel' }}
          </BaseButton>
          <Link v-if="isAdmin" href="/stock/items/create" class="btn btn-primary btn-sm">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Nouvelle entrée
          </Link>
        </div>
      </header>

      <BaseAlert v-if="fetchError" variant="danger" title="Impossible de charger les équipements.">
        {{ fetchError }}
        <template #action>
          <BaseButton variant="secondary" size="sm" @click="fetchItems()">Réessayer</BaseButton>
        </template>
      </BaseAlert>

      <!-- Filtres -->
      <section class="card dash-filterbar" aria-label="Filtres des équipements">
        <div class="sm:col-span-2">
          <BaseInput
            v-model="filters.search"
            label="Recherche"
            placeholder="Nom, code, n° de série, marque…"
            @update:model-value="debouncedSearch"
          >
            <template #prefix>
              <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </template>
          </BaseInput>
        </div>
        <BaseSelect
          v-model="filters.category_id"
          label="Catégorie"
          :options="categoryOptions"
          placeholder="Toutes catégories"
          @update:model-value="fetchItems()"
        />
        <BaseSelect
          v-model="filters.status"
          label="Statut"
          :options="statusOptions"
          placeholder="Tous statuts"
          @update:model-value="fetchItems()"
        />
        <BaseSelect
          v-model="filters.supplier_id"
          label="Fournisseur"
          :options="supplierOptions"
          placeholder="Tous fournisseurs"
          @update:model-value="fetchItems()"
        />
        <BaseSelect
          v-model="filters.location_id"
          label="Lieu"
          :options="locationFilterOptions"
          placeholder="Tous les lieux"
          @update:model-value="fetchItems()"
        />
        <div class="flex items-end">
          <BaseButton variant="secondary" class="w-full" title="Réinitialiser les filtres" @click="resetFilters">
            <svg fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
            Réinitialiser
          </BaseButton>
        </div>
      </section>

      <!-- Tableau -->
      <section class="card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="table-modern min-w-[980px]">
            <thead>
              <tr>
                <th>Code</th>
                <th>Équipement</th>
                <th>Catégorie</th>
                <th>N° série</th>
                <th class="text-center" style="text-align:center">Qté</th>
                <th>Affectation</th>
                <th style="text-align:center">Statut</th>
                <th style="text-align:right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="loading">
                <tr v-for="n in 6" :key="'sk' + n">
                  <td v-for="c in 8" :key="c">
                    <BaseSkeleton :width="skeletonWidths[(n + c) % skeletonWidths.length]" height="12px" />
                  </td>
                </tr>
              </template>
              <tr v-else-if="!items.length">
                <td colspan="8" class="!py-0">
                  <BaseEmptyState
                    title="Aucun équipement trouvé"
                    description="Essayez de modifier vos filtres ou d'ajouter un nouvel équipement au parc."
                  >
                    <template #action>
                      <div class="flex flex-wrap items-center justify-center gap-2">
                        <BaseButton variant="secondary" size="sm" @click="resetFilters">Réinitialiser les filtres</BaseButton>
                        <Link v-if="isAdmin" href="/stock/items/create" class="btn btn-primary btn-sm">Nouvelle entrée</Link>
                      </div>
                    </template>
                  </BaseEmptyState>
                </td>
              </tr>
              <tr v-for="item in items" :key="item.id">
                <td class="font-mono text-xs whitespace-nowrap" style="color: var(--ink-3)">{{ item.item_code || '—' }}</td>
                <td>
                  <p class="m-0 font-semibold" style="color: var(--ink)">{{ item.name }}</p>
                  <p class="m-0 mt-0.5 text-[11.5px]" style="color: var(--ink-3)">
                    {{ [item.brand, item.model, item.location?.name].filter(Boolean).join(' · ') || '—' }}
                  </p>
                </td>
                <td>
                  <BaseBadge v-if="item.category?.name" variant="brand">{{ item.category.name }}</BaseBadge>
                  <span v-else style="color: var(--ink-3)">—</span>
                </td>
                <td class="font-mono text-xs whitespace-nowrap" style="color: var(--ink-2)">{{ item.serial_number || '—' }}</td>
                <td class="text-center font-bold tnum" style="color: var(--ink)">{{ item.quantity ?? 1 }}</td>
                <td>
                  <span v-if="item.current_assignment" class="inline-flex items-center gap-1.5 text-xs" style="color: var(--ink-2)">
                    <svg class="w-3.5 h-3.5 shrink-0" style="color: var(--brand-2)" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                      <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                    </svg>
                    <span class="truncate max-w-[180px]">{{ item.current_assignment.assigned_to_name }}</span>
                    <span class="tnum" style="color: var(--ink-3)">×{{ item.current_assignment.quantity ?? 1 }}</span>
                  </span>
                  <span v-else class="text-xs" style="color: var(--ink-3)">—</span>
                </td>
                <td style="text-align:center">
                  <BaseBadge :variant="statusVariant(item.status)" dot>{{ statuses[item.status] || item.status }}</BaseBadge>
                </td>
                <td>
                  <div class="flex items-center justify-end gap-1">
                    <button type="button" class="icon-btn icon-btn-sm" title="Détails" aria-label="Voir les détails" @click="showDetail(item)">
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    </button>
                    <button type="button" class="icon-btn icon-btn-sm" title="Mouvement" aria-label="Enregistrer un mouvement" @click="openMovement(item)">
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                      </svg>
                    </button>
                    <button
                      v-if="item.status === 'en_stock' && (item.quantity ?? 0) > 0"
                      type="button"
                      class="icon-btn icon-btn-sm"
                      title="Affecter"
                      aria-label="Affecter l'équipement"
                      @click="openAssign(item)"
                    >
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                      </svg>
                    </button>
                    <button
                      v-if="item.current_assignment"
                      type="button"
                      class="icon-btn icon-btn-sm"
                      title="Libérer l'affectation"
                      aria-label="Libérer l'affectation"
                      @click="releaseItem(item)"
                    >
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                      </svg>
                    </button>
                    <button
                      v-if="isAdmin"
                      type="button"
                      class="icon-btn icon-btn-sm"
                      title="Modifier"
                      aria-label="Modifier l'équipement"
                      @click="$inertia.visit('/stock/items/' + item.id + '/edit')"
                    >
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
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
            :per-page="pagination?.per_page || 20"
            @change="goToPage"
          />
        </div>
      </section>
    </div>

    <!-- Modal Détails -->
    <BaseModal
      :model-value="!!detailItem"
      :title="detailItem?.name || 'Fiche équipement'"
      subtitle="Fiche équipement"
      size="lg"
      @update:model-value="detailItem = null"
    >
      <div v-if="detailItem" class="flex flex-col gap-5">
        <div class="flex flex-wrap items-center gap-2">
          <BaseBadge :variant="statusVariant(detailItem.status)" dot>{{ statuses[detailItem.status] || detailItem.status }}</BaseBadge>
          <BaseBadge v-if="detailItem.category?.name" variant="brand">{{ detailItem.category.name }}</BaseBadge>
          <BaseBadge v-if="detailItem.location?.name" variant="neutral">{{ detailItem.location.name }}</BaseBadge>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Code interne</span>
            <span class="mt-0.5 font-mono text-sm" style="color: var(--ink)">{{ detailItem.item_code || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">N° de série</span>
            <span class="mt-0.5 font-mono text-sm" style="color: var(--ink)">{{ detailItem.serial_number || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Marque</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ detailItem.brand || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Modèle</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ detailItem.model || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Fournisseur</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ detailItem.supplier?.name || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Quantité</span>
            <span class="mt-0.5 text-sm font-semibold tnum" style="color: var(--ink)">{{ detailItem.quantity ?? 1 }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Date d'entrée</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ detailItem.purchase_date || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Lieu</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ detailItem.location?.name || '—' }}</span>
          </div>
        </div>

        <div v-if="detailItem.current_assignment" class="pt-4 border-t" style="border-color: var(--line)">
          <h4 class="flex items-center gap-2 m-0 mb-2.5 text-[13px] font-semibold" style="color: var(--ink)">
            <svg class="w-4 h-4" style="color: var(--brand-2)" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
              <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
            </svg>
            Affectation actuelle
          </h4>
          <div class="rounded-xl p-4 space-y-1.5 text-[13px]" style="background: var(--surface-2); border: 1px solid var(--line); color: var(--ink-2)">
            <p class="m-0">Affecté à : <strong style="color: var(--ink)">{{ detailItem.current_assignment.assigned_to_name }}</strong></p>
            <p class="m-0">Type : <span style="color: var(--ink)">{{ detailItem.current_assignment.assigned_to_type }}</span></p>
            <p class="m-0">Quantité : <span class="font-semibold tnum" style="color: var(--ink)">{{ detailItem.current_assignment.quantity ?? 1 }}</span></p>
            <p class="m-0">Date : <span style="color: var(--ink)">{{ formatDate(detailItem.current_assignment.assigned_at) }}</span></p>
            <p v-if="detailItem.current_assignment.notes" class="m-0">Notes : {{ detailItem.current_assignment.notes }}</p>
          </div>
        </div>

        <div v-if="detailItem.movements?.length" class="pt-4 border-t" style="border-color: var(--line)">
          <h4 class="flex items-center gap-2 m-0 mb-2.5 text-[13px] font-semibold" style="color: var(--ink)">
            <svg class="w-4 h-4" style="color: var(--info)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
            Derniers mouvements
          </h4>
          <div class="space-y-1.5 max-h-44 overflow-y-auto">
            <div
              v-for="m in detailItem.movements"
              :key="m.id"
              class="flex items-center gap-2 text-xs rounded-lg px-3 py-2"
              style="background: var(--surface-2); color: var(--ink-2)"
            >
              <BaseBadge :variant="movementVariant(m.movement_type)">{{ movementLabel(m.movement_type) }}</BaseBadge>
              <span class="truncate" style="color: var(--ink-2)">{{ m.reason }}</span>
              <span class="font-semibold tnum" style="color: var(--ink-3)">{{ m.quantity ?? 1 }}×</span>
              <span class="ml-auto whitespace-nowrap" style="color: var(--ink-3)">{{ formatDate(m.movement_date) }}</span>
            </div>
          </div>
        </div>

        <div v-if="detailItem.notes" class="pt-4 border-t" style="border-color: var(--line)">
          <h4 class="m-0 mb-2 text-[13px] font-semibold" style="color: var(--ink)">Notes</h4>
          <p class="m-0 text-sm rounded-xl p-3" style="background: var(--surface-2); border: 1px solid var(--line); color: var(--ink-2)">{{ detailItem.notes }}</p>
        </div>
      </div>
      <template #footer>
        <BaseButton v-if="isAdmin && detailItem" variant="secondary" @click="$inertia.visit('/stock/items/' + detailItem.id + '/edit')">Modifier</BaseButton>
        <BaseButton variant="secondary" @click="detailItem = null">Fermer</BaseButton>
      </template>
    </BaseModal>

    <!-- Modal Mouvement -->
    <BaseModal
      :model-value="!!movementItem"
      title="Nouveau mouvement"
      :subtitle="movementItem?.name || ''"
      size="md"
      @update:model-value="closeMovement"
    >
      <form v-if="movementItem" @submit.prevent="submitMovement" id="movementForm" class="flex flex-col gap-4">
        <div
          class="flex flex-wrap items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-xs"
          style="background: var(--surface-2); border: 1px solid var(--line); color: var(--ink-2)"
        >
          <span class="font-medium" style="color: var(--ink)">{{ movementItem.name }}</span>
          <span>
            <template v-if="movementForm.origin === 'assigned' && movementItem.current_assignment">
              Affecté : <strong class="tnum" style="color: var(--ink)">{{ movementItem.current_assignment.quantity ?? 1 }}</strong>
            </template>
            <template v-else>
              Stock : <strong class="tnum" style="color: var(--ink)">{{ movementItem.quantity ?? 1 }}</strong>
            </template>
          </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <BaseSelect
            v-model="movementForm.movement_type"
            label="Type de mouvement"
            :options="movementTypeOptions"
            placeholder="Sélectionner…"
          />
          <BaseSelect
            v-model="movementForm.origin"
            label="Provenance"
            :options="originOptions"
            placeholder="Sélectionner…"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <BaseInput
            label="Nombre d'unités"
            type="number"
            min="1"
            :max="movementForm.origin === 'assigned' && movementItem.current_assignment ? movementItem.current_assignment.quantity : (movementItem.quantity ?? 1)"
            :model-value="movementForm.quantity"
            @update:model-value="movementForm.quantity = $event === '' ? '' : Number($event)"
          />
          <BaseInput
            v-model="movementForm.movement_date"
            label="Date"
            type="datetime-local"
          />
        </div>

        <BaseTextarea
          v-model="movementForm.reason"
          label="Motif / Raison"
          :rows="2"
          placeholder="Ex : Mise à disposition, retour de réparation…"
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <BaseSelect
            v-model="movementForm.reference_type"
            label="Réf. (type)"
            :options="referenceTypeOptions"
          />
          <BaseInput
            v-model="movementForm.reference_number"
            label="N° Référence"
            placeholder="Ex : BL-2026-001"
          />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <BaseSelect
            v-model="movementForm.from_location_id"
            label="De (lieu)"
            :options="locationSelectOptions"
          />
          <BaseSelect
            v-model="movementForm.to_location_id"
            label="Vers (lieu)"
            :options="locationSelectOptions"
          />
        </div>

        <BaseInput
          v-model="movementForm.to_assignee"
          label="Vers (affectataire)"
          placeholder="Nom de la personne ou du service"
        />

        <BaseTextarea
          v-model="movementForm.notes"
          label="Notes"
          :rows="2"
        />
      </form>
      <template #footer>
        <BaseButton variant="secondary" @click="closeMovement">Annuler</BaseButton>
        <BaseButton type="submit" form="movementForm" variant="primary" :loading="submittingMovement">
          Valider le mouvement
        </BaseButton>
      </template>
    </BaseModal>

    <!-- Modal Affectation -->
    <BaseModal
      :model-value="!!assignItem"
      title="Affecter l'équipement"
      :subtitle="assignItem?.name || ''"
      size="md"
      @update:model-value="assignItem = null"
    >
      <form v-if="assignItem" @submit.prevent="submitAssign" id="assignForm" class="flex flex-col gap-4">
        <div
          class="flex flex-wrap items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-xs"
          style="background: var(--surface-2); border: 1px solid var(--line); color: var(--ink-2)"
        >
          <span class="font-medium" style="color: var(--ink)">{{ assignItem.name }}</span>
          <span>Stock disponible : <strong class="tnum" style="color: var(--ink)">{{ assignItem.quantity ?? 1 }}</strong></span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <BaseSelect
            v-model="assignForm.assigned_to_type"
            label="Type d'affectataire"
            :options="assigneeTypeOptions"
          />
          <BaseInput
            label="Nombre d'unités"
            type="number"
            min="1"
            :max="assignItem.quantity ?? 1"
            :model-value="assignForm.quantity"
            @update:model-value="assignForm.quantity = $event === '' ? '' : Number($event)"
          />
        </div>

        <BaseInput
          v-model="assignForm.assigned_to_name"
          label="Nom de l'affectataire"
          placeholder="Nom complet"
        />

        <BaseSelect
          v-model="assignForm.location_id"
          label="Lieu"
          :options="locationSelectOptions"
        />

        <BaseTextarea
          v-model="assignForm.notes"
          label="Notes"
          :rows="2"
        />
      </form>
      <template #footer>
        <BaseButton variant="secondary" @click="assignItem = null">Annuler</BaseButton>
        <BaseButton type="submit" form="assignForm" variant="primary" :loading="submittingAssign">
          Affecter
        </BaseButton>
      </template>
    </BaseModal>

    <ToastNotification />
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import ToastNotification from '../../components/ToastNotification.vue';
import BaseInput from '../../components/ui/BaseInput.vue';
import BaseSelect from '../../components/ui/BaseSelect.vue';
import BaseTextarea from '../../components/ui/BaseTextarea.vue';
import BaseButton from '../../components/ui/BaseButton.vue';
import BaseBadge from '../../components/ui/BaseBadge.vue';
import BaseAlert from '../../components/ui/BaseAlert.vue';
import BaseModal from '../../components/ui/BaseModal.vue';
import BasePagination from '../../components/ui/BasePagination.vue';
import BaseSkeleton from '../../components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../components/ui/BaseEmptyState.vue';
import { showToast } from '../../stores/toast';

export default {
  components: {
    AppLayout, ToastNotification, Link,
    BaseInput, BaseSelect, BaseTextarea, BaseButton, BaseBadge, BaseAlert,
    BaseModal, BasePagination, BaseSkeleton, BaseEmptyState,
  },
  data() {
    return {
      items: [],
      categories: [],
      suppliers: [],
      locations: [],
      pagination: null,
      loading: true,
      exporting: false,
      fetchError: '',
      debounceTimer: null,
      filters: { search: '', category_id: '', status: '', supplier_id: '', location_id: '' },
      statuses: { en_stock: 'En stock', affecte: 'Affecté', en_reparation: 'En réparation', reforme: 'Réformé', perdu: 'Perdu' },
      movementTypes: {
        entree: 'Entrée en stock', sortie: 'Sortie de stock', retour: 'Retour en stock',
        transfert: 'Transfert', reparation: 'Envoi en réparation',
        retour_reparation: 'Retour de réparation', reforme: 'Réformé',
      },
      detailItem: null,
      movementItem: null,
      movementForm: this.emptyMovementForm(),
      submittingMovement: false,
      assignItem: null,
      assignForm: { assigned_to_type: 'user', assigned_to_name: '', location_id: '', notes: '', quantity: 1 },
      submittingAssign: false,
      skeletonWidths: ['42%', '78%', '60%', '52%', '30%', '64%', '46%', '72%'],
    };
  },
  computed: {
    isAdmin() { return this.$page.props.auth?.role === 'admin'; },
    categoryOptions() {
      return [
        { value: '', label: 'Toutes catégories' },
        ...this.categories.map(c => ({ value: c.id, label: c.name })),
      ];
    },
    statusOptions() {
      return [
        { value: '', label: 'Tous statuts' },
        ...Object.entries(this.statuses).map(([value, label]) => ({ value, label })),
      ];
    },
    supplierOptions() {
      return [
        { value: '', label: 'Tous fournisseurs' },
        ...this.suppliers.map(s => ({ value: s.id, label: s.name })),
      ];
    },
    locationSelectOptions() {
      return [
        { value: '', label: '—' },
        ...this.locations.map(l => ({ value: l.id, label: l.name })),
      ];
    },
    locationFilterOptions() {
      return [
        { value: '', label: 'Tous les lieux' },
        ...this.locations.map(l => ({ value: l.id, label: l.name })),
      ];
    },
    movementTypeOptions() {
      return [
        { value: '', label: 'Sélectionner…' },
        ...Object.entries(this.movementTypes).map(([value, label]) => ({ value, label })),
      ];
    },
    originOptions() {
      const opts = [{ value: 'stock', label: 'En stock' }];
      if (this.movementItem?.current_assignment) {
        opts.push({ value: 'assigned', label: 'Déjà affecté' });
      }
      return opts;
    },
    referenceTypeOptions() {
      return [
        { value: '', label: '—' },
        { value: 'bon_livraison', label: 'Bon de livraison' },
        { value: 'facture', label: 'Facture' },
        { value: 'bon_sortie', label: 'Bon de sortie' },
      ];
    },
    assigneeTypeOptions() {
      return [
        { value: 'user', label: 'Utilisateur' },
        { value: 'service', label: 'Service' },
        { value: 'external', label: 'Externe' },
      ];
    },
  },
  methods: {
    emptyMovementForm() {
      return {
        movement_type: '', reason: '', reference_type: '', reference_number: '',
        from_location_id: '', to_location_id: '', from_assignee: '', to_assignee: '',
        movement_date: new Date().toISOString().slice(0, 16), notes: '', quantity: 1, origin: 'stock',
      };
    },
    async fetchItems(page = 1) {
      this.loading = true;
      this.fetchError = '';
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v !== '' && v !== null && v !== undefined) params.append(k, v); });
        if (page && page > 1) params.append('page', page);
        const res = await axios.get('/api/items?' + params.toString());
        this.items = res.data.data.data;
        this.pagination = {
          current_page: res.data.data.current_page,
          last_page: res.data.data.last_page,
          total: res.data.data.total,
          per_page: res.data.data.per_page || 20,
          prev_page_url: res.data.data.prev_page_url,
          next_page_url: res.data.data.next_page_url,
        };
      } catch (e) {
        this.fetchError = e.response?.data?.message || 'Erreur de chargement des équipements.';
        showToast({ type: 'error', message: 'Erreur de chargement.' });
      } finally {
        this.loading = false;
      }
    },
    async fetchRefs() {
      try {
        const [catRes, supRes, locRes] = await Promise.all([
          axios.get('/api/categories?active_only=1'),
          axios.get('/api/suppliers?active_only=1'),
          axios.get('/api/locations?active_only=1'),
        ]);
        this.categories = catRes.data.data;
        this.suppliers = supRes.data.data;
        this.locations = locRes.data.data;
      } catch { /* référentiels optionnels */ }
    },
    goToPage(page) {
      if (!page || !this.pagination || page < 1 || page > this.pagination.last_page || page === this.pagination.current_page) return;
      this.fetchItems(page);
    },
    resetFilters() {
      this.filters = { search: '', category_id: '', status: '', supplier_id: '', location_id: '' };
      this.fetchItems(1);
    },
    debouncedSearch() {
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => this.fetchItems(1), 300);
    },
    async showDetail(item) {
      try {
        const res = await axios.get(`/api/items/${item.id}`);
        this.detailItem = res.data.data;
      } catch {
        showToast({ type: 'error', message: 'Erreur de chargement des détails.' });
      }
    },
    openMovement(item) {
      this.movementItem = item;
      this.movementForm = this.emptyMovementForm();
      this.movementForm.origin = item.current_assignment ? 'assigned' : 'stock';
    },
    closeMovement() { this.movementItem = null; },
    async submitMovement() {
      if (this.submittingMovement) return;
      this.submittingMovement = true;
      try {
        await axios.post(`/api/items/${this.movementItem.id}/movement`, this.movementForm);
        showToast({ type: 'success', message: 'Mouvement enregistré.' });
        this.closeMovement();
        this.fetchItems(this.pagination?.current_page || 1);
      } catch (e) {
        const msg = e.response?.data?.message || 'Erreur lors du mouvement.';
        showToast({ type: 'error', message: msg });
      } finally {
        this.submittingMovement = false;
      }
    },
    openAssign(item) {
      this.assignItem = item;
      this.assignForm = { assigned_to_type: 'user', assigned_to_name: '', location_id: '', notes: '', quantity: item.quantity ?? 1 };
    },
    async submitAssign() {
      if (this.submittingAssign) return;
      this.submittingAssign = true;
      try {
        await axios.post(`/api/items/${this.assignItem.id}/assign`, this.assignForm);
        showToast({ type: 'success', message: 'Équipement affecté.' });
        this.assignItem = null;
        this.fetchItems(this.pagination?.current_page || 1);
      } catch (e) {
        const msg = e.response?.data?.message || "Erreur d'affectation.";
        showToast({ type: 'error', message: msg });
      } finally {
        this.submittingAssign = false;
      }
    },
    async releaseItem(item) {
      if (!confirm(`Libérer l'affectation de "${item.name}" ?`)) return;
      try {
        await axios.post(`/api/items/${item.id}/release`);
        showToast({ type: 'success', message: 'Affectation libérée.' });
        this.fetchItems(this.pagination?.current_page || 1);
      } catch {
        showToast({ type: 'error', message: 'Erreur lors de la libération.' });
      }
    },
    async exportCsv() {
      this.exporting = true;
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v !== '' && v !== null && v !== undefined) params.append(k, v); });
        const res = await axios.get('/api/items/export/excel?' + params.toString(), { responseType: 'blob' });
        const url = window.URL.createObjectURL(new Blob([res.data]));
        const a = document.createElement('a');
        a.href = url;
        a.download = 'equipements-' + new Date().toISOString().slice(0, 10) + '.xlsx';
        a.click();
        window.URL.revokeObjectURL(url);
        showToast({ type: 'success', message: 'Export Excel téléchargé.' });
      } catch {
        showToast({ type: 'error', message: "Erreur d'export." });
      } finally {
        this.exporting = false;
      }
    },
    formatDate(d) {
      if (!d) return '—';
      const date = new Date(d);
      if (Number.isNaN(date.getTime())) return '—';
      return date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
    },
    statusVariant(s) {
      const m = { en_stock: 'success', affecte: 'brand', en_reparation: 'warning', reforme: 'danger', perdu: 'neutral' };
      return m[s] || 'neutral';
    },
    movementLabel(t) {
      const m = { entree: 'Entrée', sortie: 'Sortie', retour: 'Retour', transfert: 'Transfert', reparation: 'Réparation', retour_reparation: 'Retour rép.', reforme: 'Réformé' };
      return m[t] || t;
    },
    movementVariant(t) {
      const m = { entree: 'success', sortie: 'danger', retour: 'info', transfert: 'warning', reparation: 'warning', retour_reparation: 'info', reforme: 'neutral' };
      return m[t] || 'neutral';
    },
  },
  mounted() {
    // Applique les filtres transmis par un lien profond (dashboard, alertes...).
    try {
      const query = (this.$page.url || '').split('?')[1];
      if (query) {
        const params = new URLSearchParams(query);
        ['search', 'category_id', 'status', 'supplier_id', 'location_id'].forEach((key) => {
          if (params.has(key)) this.filters[key] = params.get(key) || '';
        });
      }
    } catch { /* ignore */ }
    this.fetchItems(1);
    this.fetchRefs();
  },
  beforeUnmount() {
    clearTimeout(this.debounceTimer);
  },
};
</script>
