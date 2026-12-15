<template>
  <Head><title>Équipements — Gestion de Stock</title></Head>
  <app-layout>
    <template #header>
      <button @click="$inertia.visit('/stock')" class="grid place-items-center w-9 h-9 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-800 dark:hover:text-slate-100 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500" title="Retour" aria-label="Retour">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7-7l-7 7 7 7"/></svg>
      </button>
    </template>

    <div class="page-actions">
        <button @click="exportCsv" :disabled="exporting"
          class="btn btn-secondary">
          <svg class="w-4 h-4" :class="{ 'animate-spin': exporting }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
          </svg>
          {{ exporting ? 'Export...' : 'Excel' }}
        </button>
        <Link v-if="isAdmin" href="/stock/items/create" class="btn btn-primary">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Nouvelle entrée
        </Link>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-white/10 mb-6 transition-all hover:shadow-md">
      <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3">
        <div class="relative sm:col-span-2 lg:col-span-1">
          <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
          <input v-model="filters.search" @input="debouncedSearch" placeholder="Rechercher..."
                 class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-9 pr-3 py-2 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400" />
        </div>
        <select v-model="filters.category_id" @change="fetchItems()"
                class="rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
          <option value="">Toutes catégories</option>
          <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
        </select>
        <select v-model="filters.status" @change="fetchItems()"
                class="rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
          <option value="">Tous statuts</option>
          <option v-for="(label, val) in statuses" :key="val" :value="val">{{ label }}</option>
        </select>
        <select v-model="filters.supplier_id" @change="fetchItems()"
                class="rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
          <option value="">Tous fournisseurs</option>
          <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
        <button @click="resetFilters"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-sm font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 border border-gray-200 dark:border-slate-700 rounded-lg hover:bg-gray-50 dark:hover:bg-slate-800 transition">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          Réinitialiser
        </button>
      </div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-gray-200 dark:border-white/10 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[920px]">
          <thead>
            <tr class="border-b border-gray-200 dark:border-white/10 bg-gray-50/80 dark:bg-white/5">
              <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">Code</th>
              <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">Nom</th>
              <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">Catégorie</th>
              <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">Marque</th>
              <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">N° Série</th>
              <th class="px-4 py-3.5 text-center text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">Nb</th>
              <th class="px-4 py-3.5 text-left text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">Affecté à</th>
              <th class="px-4 py-3.5 text-center text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">Statut</th>
              <th class="px-4 py-3.5 text-right text-xs uppercase tracking-wider font-semibold text-gray-500 dark:text-gray-400">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-white/10">
            <template v-if="loading">
              <tr v-for="n in 5" :key="'s'+n" class="animate-pulse">
                <td v-for="c in 9" :key="c" class="px-4 py-3.5">
                  <div class="h-4 bg-gray-200 dark:bg-slate-800 rounded" :style="{ width: (40 + Math.random() * 50) + '%' }"></div>
                </td>
              </tr>
            </template>
            <tr v-else-if="!items.length" class="text-center">
              <td colspan="9" class="py-16">
                <div class="flex flex-col items-center gap-3 text-gray-400">
                  <svg class="w-16 h-16 text-gray-200 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                  <p class="text-sm font-medium">Aucun équipement trouvé.</p>
                  <p class="text-xs text-gray-400 dark:text-gray-500">Essayez de modifier vos filtres ou d'ajouter un nouvel équipement.</p>
                  <button @click="resetFilters" class="mt-1 px-3 py-1.5 text-xs font-medium text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/50 transition">Réinitialiser les filtres</button>
                </div>
              </td>
            </tr>
            <tr v-for="(item, idx) in items" :key="item.id"
                class="hover:bg-gray-50 dark:hover:bg-white/5 transition-colors"
                :class="{ 'bg-gray-50/30 dark:bg-white/5': idx % 2 === 1 }">
              <td class="px-4 py-3.5 font-mono text-xs text-gray-500 dark:text-gray-400">{{ item.item_code || '-' }}</td>
              <td class="px-4 py-3.5 font-medium text-gray-800 dark:text-gray-200">{{ item.name }}</td>
              <td class="px-4 py-3.5">
                <span class="inline-flex items-center px-2 py-0.5 bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 rounded-md text-xs font-medium">{{ item.category?.name }}</span>
              </td>
              <td class="px-4 py-3.5 text-gray-500 dark:text-gray-400">{{ item.brand || '-' }}</td>
              <td class="px-4 py-3.5 font-mono text-xs text-gray-500 dark:text-gray-400">{{ item.serial_number || '-' }}</td>
              <td class="px-4 py-3.5 text-center font-semibold text-gray-700 dark:text-gray-300">{{ item.quantity ?? 1 }}</td>
              <td class="px-4 py-3.5 text-gray-600 dark:text-gray-300">
                <span v-if="item.current_assignment" class="inline-flex items-center gap-1 text-xs">
                  <svg class="w-3 h-3 text-blue-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>
                  {{ item.current_assignment.assigned_to_name }}
                  <span class="text-gray-400 dark:text-gray-500">({{ item.current_assignment.quantity ?? 1 }})</span>
                </span>
                <span v-else class="text-xs text-gray-400 dark:text-gray-500">—</span>
              </td>
              <td class="px-4 py-3.5 text-center">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium leading-none" :class="statusBadge(item.status)">
                  <span class="w-1.5 h-1.5 rounded-full" :class="statusDot(item.status)"></span>
                  {{ statuses[item.status] || item.status }}
                </span>
              </td>
              <td class="px-4 py-3.5 text-right">
                <div class="flex items-center justify-end gap-0.5">
                  <button @click="showDetail(item)" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded-lg transition relative group" title="Détails">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span class="absolute -top-8 left-1/2 -translate-x-1/2 px-2 py-1 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 text-xs rounded-md opacity-0 group-hover:opacity-100 transition pointer-events-none whitespace-nowrap">Détails</span>
                  </button>
                  <button @click="openMovement(item)" class="p-2 text-gray-400 hover:text-purple-600 hover:bg-purple-50 dark:hover:bg-purple-900/30 rounded-lg transition relative group" title="Mouvement">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span class="absolute -top-8 left-1/2 -translate-x-1/2 px-2 py-1 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 text-xs rounded-md opacity-0 group-hover:opacity-100 transition pointer-events-none whitespace-nowrap">Mouvement</span>
                  </button>
                  <button v-if="item.status === 'en_stock' && (item.quantity ?? 0) > 0" @click="openAssign(item)" class="p-2 text-gray-400 hover:text-green-600 hover:bg-green-50 dark:hover:bg-green-900/30 rounded-lg transition relative group" title="Affecter">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    <span class="absolute -top-8 left-1/2 -translate-x-1/2 px-2 py-1 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 text-xs rounded-md opacity-0 group-hover:opacity-100 transition pointer-events-none whitespace-nowrap">Affecter</span>
                  </button>
                  <button v-if="item.current_assignment" @click="releaseItem(item)" class="p-2 text-gray-400 hover:text-orange-600 hover:bg-orange-50 dark:hover:bg-orange-900/30 rounded-lg transition relative group" title="Libérer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span class="absolute -top-8 left-1/2 -translate-x-1/2 px-2 py-1 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 text-xs rounded-md opacity-0 group-hover:opacity-100 transition pointer-events-none whitespace-nowrap">Libérer</span>
                  </button>
                  <button v-if="isAdmin" @click="$inertia.visit('/stock/items/' + item.id + '/edit')" class="p-2 text-gray-400 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/30 rounded-lg transition relative group" title="Modifier">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span class="absolute -top-8 left-1/2 -translate-x-1/2 px-2 py-1 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 text-xs rounded-md opacity-0 group-hover:opacity-100 transition pointer-events-none whitespace-nowrap">Modifier</span>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="lp-table-foot">
        <p class="text-[13px]" style="color:var(--ink-3)">
          <template v-if="pagination && pagination.total">Affichage de <strong style="color:var(--ink)">{{ ((pagination.current_page-1)*(pagination.per_page||20))+1 }}</strong> à <strong style="color:var(--ink)">{{ Math.min(pagination.current_page*(pagination.per_page||20), pagination.total) }}</strong> sur <strong style="color:var(--ink)">{{ pagination.total }}</strong> résultat{{ pagination.total>1?'s':'' }}</template>
          <template v-else>0 résultat</template>
        </p>
        <div class="flex items-center gap-3 flex-wrap">
          <span class="text-[13px]" style="color:var(--ink-3)">Page <strong style="color:var(--ink)">{{ pagination?.current_page || 1 }}</strong> / {{ pagination?.last_page || 1 }}</span>
          <div class="flex items-center gap-2">
            <button @click="goToPage((pagination?.current_page||1) - 1)" :disabled="!pagination?.prev_page_url || loading" class="btn btn-secondary btn-sm" style="min-height:36px">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19l-7-7 7-7"/></svg>
              Précédent
            </button>
            <button @click="goToPage((pagination?.current_page||1) + 1)" :disabled="!pagination?.next_page_url || loading" class="btn btn-secondary btn-sm" style="min-height:36px">
              Suivant
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7"/></svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Détails -->
    <transition name="modal-fade">
      <div v-if="detailItem" @click.self="detailItem = null" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="modal-panel" style="max-width:760px">
          <div class="modal-head">
            <div>
              <p class="modal-overline">Fiche équipement</p>
              <h2 class="modal-title">{{ detailItem.name }}</h2>
            </div>
            <button @click="detailItem = null" class="modal-close" aria-label="Fermer">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <div class="modal-body" style="display:flex;flex-direction:column;gap:22px">
            <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Code interne</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200 font-mono">{{ detailItem.item_code || '-' }}</span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">N° Série</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200 font-mono">{{ detailItem.serial_number || '-' }}</span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Catégorie</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200">{{ detailItem.category?.name }}</span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Statut</span>
                <span class="mt-0.5"><span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium" :class="statusBadge(detailItem.status)"><span class="w-1.5 h-1.5 rounded-full" :class="statusDot(detailItem.status)"></span>{{ statuses[detailItem.status] }}</span></span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Marque</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200">{{ detailItem.brand || '-' }}</span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Modèle</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200">{{ detailItem.model || '-' }}</span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fournisseur</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200">{{ detailItem.supplier?.name || '-' }}</span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Quantité</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200 font-semibold">{{ detailItem.quantity || 1 }}</span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date d'entrée</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200">{{ detailItem.purchase_date || '-' }}</span>
              </div>
              <div class="flex flex-col">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Lieu</span>
                <span class="mt-0.5 text-gray-800 dark:text-gray-200">{{ detailItem.location?.name || '-' }}</span>
              </div>
            </div>
            <div v-if="detailItem.current_assignment" class="pt-5 border-t border-gray-100 dark:border-white/10">
              <h4 class="flex items-center gap-2 font-semibold text-gray-700 dark:text-gray-300 mb-3 text-sm">
                <svg class="w-4 h-4 text-blue-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>
                Affectation actuelle
              </h4>
              <div class="bg-gray-50 dark:bg-white/5 rounded-xl p-4 space-y-1.5 text-sm text-gray-600 dark:text-gray-400">
                <p>Affecté à : <strong class="text-gray-800 dark:text-gray-200">{{ detailItem.current_assignment.assigned_to_name }}</strong></p>
                <p>Type : <span class="text-gray-800 dark:text-gray-200">{{ detailItem.current_assignment.assigned_to_type }}</span></p>
                <p>Quantité : <span class="text-gray-800 dark:text-gray-200 font-semibold">{{ detailItem.current_assignment.quantity ?? 1 }}</span></p>
                <p>Date : <span class="text-gray-800 dark:text-gray-200">{{ formatDate(detailItem.current_assignment.assigned_at) }}</span></p>
                <p v-if="detailItem.current_assignment.notes">Notes : {{ detailItem.current_assignment.notes }}</p>
              </div>
            </div>
            <div v-if="detailItem.movements?.length" class="pt-5 border-t border-gray-100 dark:border-white/10">
              <h4 class="flex items-center gap-2 font-semibold text-gray-700 dark:text-gray-300 mb-3 text-sm">
                <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                Derniers mouvements
              </h4>
              <div class="space-y-1.5 max-h-36 overflow-y-auto">
                <div v-for="m in detailItem.movements" :key="m.id" class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-white/5 rounded-lg px-3 py-2">
                  <span class="px-2 py-0.5 rounded-md font-medium" :class="movementBadge(m.movement_type)">{{ movementLabel(m.movement_type) }}</span>
                  <span class="text-gray-700 dark:text-gray-300">{{ m.reason }}</span>
                  <span class="text-gray-400 dark:text-gray-500 font-semibold">{{ m.quantity ?? 1 }}x</span>
                  <span class="ml-auto text-gray-400 dark:text-gray-500 whitespace-nowrap">{{ formatDate(m.movement_date) }}</span>
                </div>
              </div>
            </div>
            <div v-if="detailItem.notes" class="pt-5 border-t border-gray-100 dark:border-white/10">
              <h4 class="flex items-center gap-2 font-semibold text-gray-700 dark:text-gray-300 mb-2 text-sm">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                Notes
              </h4>
              <p class="text-sm text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-white/5 rounded-xl p-3">{{ detailItem.notes }}</p>
            </div>
          </div>
          <div class="modal-foot"><div></div><div class="flex items-center gap-2 flex-wrap">
            <button @click="detailItem = null" class="btn btn-secondary">Fermer</button>
          </div>
        </div>
      </div>
      </div>
    </transition>

    <!-- Modal Mouvement -->
    <transition name="modal-fade">
      <div v-if="movementItem" @click.self="closeMovement" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="modal-panel" style="max-width:620px">
          <div class="modal-head">
            <div>
              <p class="modal-overline">Stock</p>
              <h2 class="modal-title">Nouveau mouvement</h2>
            </div>
            <button @click="closeMovement" class="modal-close" aria-label="Fermer">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <div class="modal-body" style="display:flex;flex-direction:column;gap:18px">
            <div class="flex items-center justify-between text-sm text-gray-500 dark:text-gray-400 pb-3 border-b border-gray-100 dark:border-white/10">
              <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ movementItem.name }}</span>
              </div>
              <span class="text-xs bg-gray-100 dark:bg-slate-800 px-2 py-1 rounded-md">
                <template v-if="movementForm.origin === 'assigned' && movementItem.current_assignment">
                  Affecté: <strong class="text-gray-800 dark:text-gray-200">{{ movementItem.current_assignment.quantity ?? 1 }}</strong>
                </template>
                <template v-else>
                  Stock: <strong class="text-gray-800 dark:text-gray-200">{{ movementItem.quantity ?? 1 }}</strong>
                </template>
              </span>
            </div>
            <form @submit.prevent="submitMovement" id="movementForm" class="space-y-4">
              <div class="grid grid-cols-3 gap-3">
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Type de mouvement</label>
                  <select v-model="movementForm.movement_type" required
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
                    <option value="">Sélectionner...</option>
                    <option v-for="(label, val) in movementTypes" :key="val" :value="val">{{ label }}</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Provenance</label>
                  <select v-model="movementForm.origin" required
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
                    <option value="stock">En stock</option>
                    <option value="assigned" :disabled="!movementItem?.current_assignment">Déjà affecté</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Nombre d'unités</label>
                  <input type="number" v-model.number="movementForm.quantity" min="1"
                         :max="movementForm.origin === 'assigned' && movementItem.current_assignment ? movementItem.current_assignment.quantity : movementItem?.quantity ?? 1"
                         class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400" />
                </div>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Date</label>
                  <input type="datetime-local" v-model="movementForm.movement_date" required
                         class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400" />
                </div>
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Motif / Raison</label>
                <textarea v-model="movementForm.reason" required rows="2"
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400"></textarea>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Réf. (type)</label>
                  <select v-model="movementForm.reference_type"
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
                    <option value="">—</option>
                    <option value="bon_livraison">Bon de livraison</option>
                    <option value="facture">Facture</option>
                    <option value="bon_sortie">Bon de sortie</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">N° Référence</label>
                  <input type="text" v-model="movementForm.reference_number"
                         class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400" />
                </div>
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">De (lieu)</label>
                  <select v-model="movementForm.from_location_id"
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
                    <option value="">—</option>
                    <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Vers (lieu)</label>
                  <select v-model="movementForm.to_location_id"
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
                    <option value="">—</option>
                    <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Vers (affectataire)</label>
                <input type="text" v-model="movementForm.to_assignee" placeholder="Nom de la personne ou service"
                       class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Notes</label>
                <textarea v-model="movementForm.notes" rows="2"
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400"></textarea>
              </div>
            </form>
          </div>
          <div class="px-6 py-4 border-t border-gray-100 dark:border-white/10 flex justify-end gap-3">
            <button type="button" @click="closeMovement"
                    class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">Annuler</button>
            <button type="submit" form="movementForm"
                    class="px-4 py-2 text-sm font-medium bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition shadow-sm hover:shadow-md">Valider le mouvement</button>
          </div>
        </div>
      </div>
    </transition>

    <!-- Modal Affectation -->
    <transition name="modal-fade">
      <div v-if="assignItem" @click.self="assignItem = null" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto border border-gray-100/80 dark:border-white/10">
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-white/10">
            <div class="flex items-center gap-2">
              <svg class="w-5 h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
              <h3 class="font-bold text-gray-800 dark:text-gray-100">Affecter l'équipement</h3>
            </div>
            <button @click="assignItem = null" class="p-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <div class="px-6 py-5 space-y-6">
            <div class="flex items-center justify-between text-sm text-gray-500 dark:text-gray-400 pb-3 border-b border-gray-100 dark:border-white/10">
              <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ assignItem.name }}</span>
              </div>
              <span class="text-xs bg-gray-100 dark:bg-slate-800 px-2 py-1 rounded-md">
                Stock: <strong class="text-gray-800 dark:text-gray-200">{{ assignItem.quantity ?? 1 }}</strong>
              </span>
            </div>
            <form @submit.prevent="submitAssign" id="assignForm" class="space-y-4">
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Type d'affectataire</label>
                  <select v-model="assignForm.assigned_to_type" required
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
                    <option value="user">Utilisateur</option>
                    <option value="service">Service</option>
                    <option value="external">Externe</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Nombre d'unités</label>
                  <input type="number" v-model.number="assignForm.quantity" min="1" :max="assignItem.quantity ?? 1" required
                         class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400" />
                </div>
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Nom de l'affectataire</label>
                <input v-model="assignForm.assigned_to_name" required placeholder="Nom complet"
                       class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Lieu</label>
                <select v-model="assignForm.location_id"
                        class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400">
                  <option value="">—</option>
                  <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wider">Notes</label>
                <textarea v-model="assignForm.notes" rows="2"
                          class="w-full rounded-lg border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 transition focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 dark:focus:border-blue-400"></textarea>
              </div>
            </form>
          </div>
          <div class="px-6 py-4 border-t border-gray-100 dark:border-white/10 flex justify-end gap-3">
            <button type="button" @click="assignItem = null"
                    class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">Annuler</button>
            <button type="submit" form="assignForm"
                    class="px-4 py-2 text-sm font-medium bg-green-600 text-white rounded-xl hover:bg-green-700 transition shadow-sm hover:shadow-md">Affecter</button>
          </div>
        </div>
      </div>
    </transition>

    <ToastNotification />
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import ToastNotification from '../../components/ToastNotification.vue';
import { showToast } from '../../stores/toast';
import AppSelect from '../../components/AppSelect.vue';

export default {
  components: { AppLayout, ToastNotification, Link, AppSelect },
  data() {
    return {
      items: [],
      categories: [],
      suppliers: [],
      locations: [],
      pagination: null,
      loading: true,
      exporting: false,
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
      assignItem: null,
      assignForm: { assigned_to_type: 'user', assigned_to_name: '', location_id: '', notes: '', quantity: 1 },
    };
  },
  computed: {
    isAdmin() { return this.$page.props.auth?.role === 'admin'; },
    categoryOptions() { return [{ value: '', label: 'Toutes catégories' }, ...this.categories.map(c => ({ value: c.id, label: c.name }))]; },
    statusOptions() { return [{ value: '', label: 'Tous statuts' }, ...Object.entries(this.statuses).map(([value,label]) => ({ value, label }))]; },
    supplierOptions() { return [{ value: '', label: 'Tous fournisseurs' }, ...this.suppliers.map(s => ({ value: s.id, label: s.name }))]; },
  },
  methods: {
    emptyMovementForm() {
      return {
        movement_type: '', reason: '', reference_type: '', reference_number: '',
        from_location_id: '', to_location_id: '', from_assignee: '', to_assignee: '',
        movement_date: new Date().toISOString().slice(0, 16), notes: '', quantity: 1, origin: 'stock',
      };
    },
    async fetchItems(url = '/api/items') {
      this.loading = true;
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v) params.append(k, v); });
        const base = url || '/api/items';
        const page = new URL(base, window.location.origin).searchParams.get('page');
        if (page) params.append('page', page);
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
      } catch { showToast({ type: 'error', message: 'Erreur de chargement.' });
      } finally { this.loading = false; }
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
      } catch { /* ignore */ }
    },
    goToPage(page) {
      if (!page || !this.pagination || page < 1 || page > this.pagination.last_page || page === this.pagination.current_page) return;
      this.fetchItems(`/api/items?page=${page}`);
    },
    resetFilters() {
      this.filters = { search: '', category_id: '', status: '', supplier_id: '', location_id: '' };
      this.fetchItems();
    },
    debouncedSearch() {
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => this.fetchItems(), 300);
    },
    async showDetail(item) {
      try {
        const res = await axios.get(`/api/items/${item.id}`);
        this.detailItem = res.data.data;
      } catch { showToast({ type: 'error', message: 'Erreur de chargement des détails.' }); }
    },
    openMovement(item) {
      this.movementItem = item;
      this.movementForm = this.emptyMovementForm();
      this.movementForm.origin = item.current_assignment ? 'assigned' : 'stock';
    },
    closeMovement() { this.movementItem = null; },
    async submitMovement() {
      try {
        await axios.post(`/api/items/${this.movementItem.id}/movement`, this.movementForm);
        showToast({ type: 'success', message: 'Mouvement enregistré.' });
        this.closeMovement();
        this.fetchItems();
      } catch (e) {
        const msg = e.response?.data?.message || 'Erreur lors du mouvement.';
        showToast({ type: 'error', message: msg });
      }
    },
    openAssign(item) {
      this.assignItem = item;
      this.assignForm = { assigned_to_type: 'user', assigned_to_name: '', location_id: '', notes: '', quantity: item.quantity ?? 1 };
    },
    async submitAssign() {
      try {
        await axios.post(`/api/items/${this.assignItem.id}/assign`, this.assignForm);
        showToast({ type: 'success', message: 'Équipement affecté.' });
        this.assignItem = null;
        this.fetchItems();
      } catch (e) {
        const msg = e.response?.data?.message || "Erreur d'affectation.";
        showToast({ type: 'error', message: msg });
      }
    },
    async releaseItem(item) {
      if (!confirm(`Libérer l'affectation de "${item.name}" ?`)) return;
      try {
        await axios.post(`/api/items/${item.id}/release`);
        showToast({ type: 'success', message: 'Affectation libérée.' });
        this.fetchItems();
      } catch { showToast({ type: 'error', message: 'Erreur lors de la libération.' }); }
    },
    async exportCsv() {
      this.exporting = true;
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v) params.append(k, v); });
        const res = await axios.get('/api/items/export/excel?' + params.toString(), { responseType: 'blob' });
        const url = window.URL.createObjectURL(new Blob([res.data]));
        const a = document.createElement('a');
        a.href = url;
        a.download = 'equipements-' + new Date().toISOString().slice(0, 10) + '.xlsx';
        a.click();
        window.URL.revokeObjectURL(url);
        showToast({ type: 'success', message: 'Export Excel téléchargé.' });
      } catch { showToast({ type: 'error', message: 'Erreur d\'export.' });
      } finally { this.exporting = false; }
    },
    formatDate(d) { if (!d) return '-'; return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }); },
    // Sobre : pastille neutre, le point porte le sens.
    statusBadge(s) { return 'bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300'; },
    statusDot(s) {
      const m = { en_stock: 'bg-green-500', affecte: 'bg-blue-500', en_reparation: 'bg-yellow-500', reforme: 'bg-red-500', perdu: 'bg-gray-400' };
      return m[s] || 'bg-gray-400';
    },
    movementLabel(t) { const m = { entree: 'Entrée', sortie: 'Sortie', retour: 'Retour', transfert: 'Transfert', reparation: 'Réparation', retour_reparation: 'Retour rép.', reforme: 'Réformé' }; return m[t] || t; },
    movementBadge(t) {
      const m = { entree: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300', sortie: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300', retour: 'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-300', transfert: 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300', reparation: 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300', retour_reparation: 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/30 dark:text-cyan-300', reforme: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' };
      return m[t] || 'bg-gray-100 text-gray-700';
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
    } catch (e) { /* ignore */ }
    this.fetchItems();
    this.fetchRefs();
  },
};
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
