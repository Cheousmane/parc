<template>
  <div class="min-h-screen flex" style="background: var(--canvas); color: var(--ink)">
    <ToastNotification />

    <!-- ================= Sidebar desktop ================= -->
    <aside
      :class="[
        'fixed inset-y-0 left-0 z-30 hidden md:flex md:flex-col border-r transition-[width] duration-200 ease-out',
        isSidebarExpanded ? 'w-[248px] overflow-hidden' : 'w-[72px]',
        (!isSidebarExpanded && userMenuOpen) ? 'overflow-visible' : (!isSidebarExpanded ? 'overflow-visible' : '')
      ]"
      style="background: var(--surface); border-color: var(--line)"
      aria-label="Navigation principale">
      <!-- Brand -->
      <div class="h-14 flex items-center gap-2.5 px-3 border-b shrink-0"
        :class="{ 'justify-center px-0': !isSidebarExpanded }" style="border-color: var(--line)">
        <div class="w-8 h-8 rounded-lg grid place-items-center shrink-0" style="background: var(--brand)" aria-hidden="true">
          <svg class="w-[18px] h-[18px] text-white" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
          </svg>
        </div>
        <div v-show="isSidebarExpanded" class="min-w-0 leading-tight">
          <p class="font-semibold text-[13.5px] tracking-[-0.01em] truncate" style="color: var(--ink)">Gestion Parc</p>
          <p class="text-[10.5px] truncate" style="color: var(--ink-3)">CALME MALI · ITAM</p>
        </div>
      </div>

      <!-- Nav -->
      <nav class="flex-1 px-2 py-3 overflow-y-auto overflow-x-hidden" aria-label="Sections">
        <p v-show="isSidebarExpanded" class="nav-section-label">Pilotage</p>
        <NavLink href="/dashboard" label="Tableau de bord" :expanded="isSidebarExpanded" :active="isActive('/dashboard')">
          <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        </NavLink>

        <p v-show="isSidebarExpanded" class="nav-section-label">Opérations</p>
        <NavLink href="/changements" label="Changements" :expanded="isSidebarExpanded" :active="isActive('/changements')" :badge="pendingBadge">
          <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        </NavLink>
        <NavLink href="/stock" label="Vue stock" :expanded="isSidebarExpanded" :active="isStockRoot">
          <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </NavLink>
        <NavLink href="/stock/items" label="Équipements" :expanded="isSidebarExpanded" :active="isActive('/stock/items')">
          <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
        </NavLink>
        <NavLink href="/stock/mouvements" label="Mouvements" :expanded="isSidebarExpanded" :active="isActive('/stock/mouvements')">
          <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
        </NavLink>
        <NavLink href="/stock/audit" label="Journal d'audit" :expanded="isSidebarExpanded" :active="isActive('/stock/audit')">
          <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        </NavLink>

        <p v-show="isSidebarExpanded" class="nav-section-label">Analyse</p>
        <NavLink href="/rapports" label="Rapports & exports" :expanded="isSidebarExpanded" :active="isActive('/rapports')">
          <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </NavLink>

        <div v-if="canSeeAdmin">
          <p v-show="isSidebarExpanded" class="nav-section-label">Administration</p>
          <NavLink href="/utilisateurs" label="Utilisateurs" :expanded="isSidebarExpanded" :active="isActive('/utilisateurs')">
            <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/></svg>
          </NavLink>
          <NavLink href="/stock/references" label="Référentiels" :expanded="isSidebarExpanded" :active="isActive('/stock/references')">
            <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
          </NavLink>
        </div>

        <p v-show="isSidebarExpanded" class="nav-section-label">Compte</p>
        <NavLink href="/parametres" label="Paramètres" :expanded="isSidebarExpanded" :active="isActive('/parametres')">
          <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.378.378l1.595 1.95a1.125 1.125 0 01-.133 1.467l-1.03 1.03c-.22.22-.337.533-.302.856l.148 1.372c.057.53-.422.974-.95.932l-1.377-.157a1.125 1.125 0 01-.936-.61l-.633-1.233a1.125 1.125 0 00-1.59-.394l-1.088.726a1.125 1.125 0 01-1.39-.034l-1.594-1.346a1.125 1.125 0 01-.034-1.39l.647-.97a1.125 1.125 0 00-.394-1.59l-1.233-.633a1.125 1.125 0 01-.61-.936L9.594 3.94zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </NavLink>
      </nav>

      <!-- User -->
      <div class="relative border-t p-2" style="border-color: var(--line)" data-user>
        <button @click="userMenuOpen = !userMenuOpen"
          class="w-full flex items-center gap-2.5 px-2 py-1.5 rounded-lg transition text-left"
          :class="{ 'justify-center px-0': !isSidebarExpanded }"
          style="color: var(--ink-2)"
          aria-haspopup="menu" :aria-expanded="userMenuOpen ? 'true' : 'false'">
          <span class="w-8 h-8 rounded-full grid place-items-center text-[12px] font-bold shrink-0"
            style="background: var(--brand-soft); color: var(--brand)">{{ userInitial }}</span>
          <span v-show="isSidebarExpanded" class="flex-1 min-w-0 leading-tight">
            <span class="block text-[12.5px] font-semibold truncate" style="color: var(--ink)">{{ userName }}</span>
            <span class="block text-[10.5px] truncate" style="color: var(--ink-3)">{{ userRole }}</span>
          </span>
          <svg v-show="isSidebarExpanded" class="w-3.5 h-3.5 shrink-0" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4"/></svg>
        </button>

        <transition name="dropdown">
          <div v-if="userMenuOpen" role="menu"
            class="absolute mb-1.5 rounded-xl border py-1 overflow-hidden z-40"
            :class="isSidebarExpanded ? 'bottom-full left-2 right-2' : 'left-full bottom-0 ml-2 w-56'"
            style="background: var(--surface); border-color: var(--line); box-shadow: var(--shadow-pop)">
            <div class="px-3 py-2 border-b" style="border-color: var(--line)">
              <p class="text-[12px] font-semibold truncate" style="color: var(--ink)">{{ userName }}</p>
              <p class="text-[10.5px]" style="color: var(--ink-3)">{{ userRole }}</p>
            </div>
            <Link href="/parametres" role="menuitem" class="flex items-center gap-2.5 px-3 py-2 text-[12.5px] font-medium hover:bg-[var(--surface-2)]"
              style="color: var(--ink-2)" @click="userMenuOpen = false">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
              Profil & paramètres
            </Link>
            <Link method="post" href="/logout" as="button" role="menuitem"
              class="flex items-center gap-2.5 w-full px-3 py-2 text-[12.5px] font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10"
              @click="userMenuOpen = false">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
              Déconnexion
            </Link>
          </div>
        </transition>
      </div>
    </aside>

    <!-- ================= Mobile ================= -->
    <div class="md:hidden fixed top-0 left-0 right-0 z-40 px-3 h-14 flex items-center justify-between border-b"
      style="background: var(--surface); border-color: var(--line)">
      <button @click="mobileOpen = !mobileOpen" class="icon-btn" aria-label="Menu">
        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <div class="flex items-center gap-2">
        <span class="w-6 h-6 rounded-md grid place-items-center" style="background: var(--brand)">
          <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </span>
        <span class="font-semibold text-[13px] tracking-[-0.01em]">Gestion Parc</span>
      </div>
      <button @click="openPalette" class="icon-btn" aria-label="Rechercher">
        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
      </button>
    </div>

    <div v-if="mobileOpen" class="md:hidden fixed inset-0 z-30" style="background: rgba(8,13,23,.5)" @click="mobileOpen = false"></div>
    <aside v-if="mobileOpen" class="md:hidden fixed inset-y-0 left-0 z-40 w-[272px] pt-14 border-r overflow-y-auto"
      style="background: var(--surface); border-color: var(--line); box-shadow: var(--shadow-pop)" aria-label="Navigation mobile">
      <div class="flex items-center justify-between px-3 py-2.5 border-b" style="border-color: var(--line)">
        <div class="leading-tight">
          <p class="font-semibold text-[13px]">Gestion Parc</p>
          <p class="text-[10.5px]" style="color: var(--ink-3)">CALME MALI · ITAM</p>
        </div>
                <button @click="mobileOpen = false" class="icon-btn" aria-label="Fermer le menu">
          <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
      <nav class="p-2 space-y-0.5" aria-label="Sections">
        <p class="nav-section-label">Pilotage</p>
        <MobileLink href="/dashboard" label="Tableau de bord" :active="isActive('/dashboard')" @navigate="mobileOpen=false" />
        <p class="nav-section-label">Opérations</p>
        <MobileLink href="/changements" label="Changements" :active="isActive('/changements')" :badge="pendingBadge" @navigate="mobileOpen=false" />
        <MobileLink href="/stock" label="Vue stock" :active="isStockRoot" @navigate="mobileOpen=false" />
        <MobileLink href="/stock/items" label="Équipements" :active="isActive('/stock/items')" @navigate="mobileOpen=false" />
        <MobileLink href="/stock/mouvements" label="Mouvements" :active="isActive('/stock/mouvements')" @navigate="mobileOpen=false" />
        <MobileLink href="/stock/audit" label="Journal d'audit" :active="isActive('/stock/audit')" @navigate="mobileOpen=false" />
        <p class="nav-section-label">Analyse</p>
        <MobileLink href="/rapports" label="Rapports et exports" :active="isActive('/rapports')" @navigate="mobileOpen=false" />
        <template v-if="canSeeAdmin">
          <p class="nav-section-label">Administration</p>
          <MobileLink href="/utilisateurs" label="Utilisateurs" :active="isActive('/utilisateurs')" @navigate="mobileOpen=false" />
          <MobileLink href="/stock/references" label="Référentiels" :active="isActive('/stock/references')" @navigate="mobileOpen=false" />
        </template>
        <p class="nav-section-label">Compte</p>
        <MobileLink href="/parametres" label="Paramètres" :active="isActive('/parametres')" @navigate="mobileOpen=false" />
      </nav>
    </aside>

    <!-- ================= Main ================= -->
    <div :class="['flex-1 min-w-0 flex flex-col min-h-screen md:pt-0 pt-14 transition-[margin] duration-200 ease-out', isSidebarExpanded ? 'md:ml-[248px]' : 'md:ml-[72px]']">

      <header class="app-topbar">
        <div class="flex items-center gap-1.5 min-w-0">
          <div class="hidden md:block">
            <button @click="toggleSidebar" class="icon-btn -ml-1" :title="isSidebarExpanded ? 'Réduire le menu' : 'Agrandir le menu'" aria-label="Menu latéral">
              <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/></svg>
            </button>
          </div>
          <div v-if="$slots.header" class="flex items-center shrink-0">
            <slot name="header" />
            <span class="w-px h-5 mx-1" style="background: var(--line)" aria-hidden="true"></span>
          </div>
          <div class="min-w-0 leading-tight">
            <p class="text-[10px] font-semibold uppercase tracking-[0.08em] truncate" style="color: var(--ink-3)">{{ pageMeta.section }}</p>
            <h1 class="text-[13.5px] font-semibold tracking-[-0.01em] truncate" style="color: var(--ink)">{{ pageMeta.title }}</h1>
          </div>
        </div>

        <div class="flex items-center gap-1">
          <slot name="actions" />

          <div v-if="canCreate" class="relative hidden sm:block" data-create>
            <button @click.stop="createOpen = !createOpen" class="btn btn-primary btn-sm create-trigger"
              aria-haspopup="menu" :aria-expanded="createOpen ? 'true' : 'false'">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
              Créer
            </button>
            <transition name="dropdown">
              <div v-if="createOpen" role="menu" class="absolute right-0 mt-1.5 w-56 rounded-xl border py-1 z-40"
                style="background: var(--surface); border-color: var(--line); box-shadow: var(--shadow-pop)">
                <Link v-if="isAdmin" href="/stock/items/create" role="menuitem" class="menu-item block px-3 py-2 text-[12.5px]" style="color: var(--ink-2)" @click="createOpen=false">Nouvel équipement</Link>
                <Link v-if="isAdmin" href="/changements/creer" role="menuitem" class="menu-item block px-3 py-2 text-[12.5px]" style="color: var(--ink-2)" @click="createOpen=false">Nouveau changement</Link>
                <Link href="/stock/mouvements" role="menuitem" class="menu-item block px-3 py-2 text-[12.5px]" style="color: var(--ink-2)" @click="createOpen=false">Mouvement de stock</Link>
              </div>
            </transition>
          </div>

          <button @click="openPalette" class="icon-btn md:hidden" title="Rechercher" aria-label="Ouvrir la recherche">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
          </button>
          <button @click="openPalette" class="hidden md:flex items-center gap-2 h-8 pl-2.5 pr-1.5 rounded-lg border text-[12px] w-56 lg:w-64 hover:bg-[var(--surface-3)] transition-colors"
            style="border-color: var(--line); background: var(--surface-2); color: var(--ink-3)" aria-label="Ouvrir la recherche (Ctrl+K)">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
            <span class="flex-1 text-left">Rechercher…</span>
            <kbd class="mono text-[10px] px-1.5 py-0.5 rounded border" style="border-color: var(--line); color: var(--ink-3)">Ctrl K</kbd>
          </button>
          <button @click="toggleTheme" class="icon-btn" :title="isDark ? 'Passer en clair' : 'Passer en sombre'" aria-label="Basculer le thème">
            <span class="theme-swap" :class="{ 'theme-swap-dark': isDark }">
              <svg class="icon-moon" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0012 21.75a9.753 9.753 0 009.752-6.748z"/></svg>
              <svg class="icon-sun" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/></svg>
            </span>
          </button>

          <div class="relative" data-alerts>
            <button @click.stop="alertsOpen = !alertsOpen" class="icon-btn relative" :title="alertTotal > 0 ? `${alertTotal} point(s) d'attention` : 'Aucune alerte'" :aria-label="alertTotal > 0 ? `Alertes, ${alertTotal} point(s) d'attention` : 'Alertes, aucune notification'" :aria-expanded="alertsOpen ? 'true' : 'false'">
              <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
              <span v-if="alertTotal > 0" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full grid place-items-center text-[9px] font-bold text-white" style="background: var(--danger); box-shadow: 0 0 0 2px var(--surface)">{{ alertTotal > 99 ? '99+' : alertTotal }}</span>
            </button>
            <transition name="dropdown">
              <div v-if="alertsOpen" class="absolute right-0 mt-1.5 w-80 rounded-xl border z-40 overflow-hidden"
                style="background: var(--surface); border-color: var(--line); box-shadow: var(--shadow-pop)">
                <div class="px-3.5 pt-3 pb-2 flex items-start justify-between gap-3">
                  <div>
                    <p class="text-[10.5px] font-bold uppercase tracking-[0.08em]" style="color: var(--ink-3)">Notifications</p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--ink-3)">
                      <template v-if="alertsUpdatedAt">Mise à jour {{ formatAlertTime(alertsUpdatedAt) }}</template>
                      <template v-else>Suivi des points d'attention</template>
                    </p>
                  </div>
                  <button type="button" class="icon-btn icon-btn-sm shrink-0" title="Actualiser" aria-label="Actualiser les notifications" @click.stop="loadAlerts">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                  </button>
                </div>

                <div v-if="alertTotal === 0" class="px-3.5 py-5 text-center border-t" style="border-color: var(--line)">
                  <div class="w-9 h-9 mx-auto rounded-full grid place-items-center mb-2" style="background: var(--success-soft); color: var(--success)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                  </div>
                  <p class="text-[12.5px] font-medium" style="color: var(--ink)">Tout est à jour</p>
                  <p class="text-[11px] mt-0.5" style="color: var(--ink-3)">Aucun point d'attention pour le moment.</p>
                </div>

                <div v-else class="border-t" style="border-color: var(--line)">
                  <Link href="/stock" class="alert-row" @click="alertsOpen=false">
                    <span class="alert-row-icon" style="background: var(--danger-soft); color: var(--danger)">
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                    </span>
                    <span class="alert-row-body">
                      <span class="alert-row-label">Garanties expirées</span>
                      <span class="alert-row-hint">Équipements à traiter</span>
                    </span>
                    <span class="alert-row-count" :style="alertsDetail.expired > 0 ? 'background: var(--danger-soft); color: var(--danger)' : ''">{{ alertsDetail.expired }}</span>
                  </Link>
                  <Link href="/stock" class="alert-row" @click="alertsOpen=false">
                    <span class="alert-row-icon" style="background: var(--warning-soft); color: var(--warning)">
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <span class="alert-row-body">
                      <span class="alert-row-label">Garanties &lt; 30 jours</span>
                      <span class="alert-row-hint">À anticiper</span>
                    </span>
                    <span class="alert-row-count" :style="alertsDetail.expiring > 0 ? 'background: var(--warning-soft); color: var(--warning)' : ''">{{ alertsDetail.expiring }}</span>
                  </Link>
                  <Link href="/stock" class="alert-row" @click="alertsOpen=false">
                    <span class="alert-row-icon" style="background: var(--info-soft); color: var(--info)">
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="alert-row-body">
                      <span class="alert-row-label">Stock bas</span>
                      <span class="alert-row-hint">Articles sous le seuil</span>
                    </span>
                    <span class="alert-row-count" :style="alertsDetail.low > 0 ? 'background: var(--info-soft); color: var(--info)' : ''">{{ alertsDetail.low }}</span>
                  </Link>
                  <Link href="/changements" class="alert-row" @click="alertsOpen=false">
                    <span class="alert-row-icon" style="background: var(--brand-soft); color: var(--brand)">
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </span>
                    <span class="alert-row-body">
                      <span class="alert-row-label">Changements en attente</span>
                      <span class="alert-row-hint">À valider</span>
                    </span>
                    <span class="alert-row-count" :style="pendingCount > 0 ? 'background: var(--brand-soft); color: var(--brand)' : ''">{{ pendingCount }}</span>
                  </Link>
                </div>
              </div>
            </transition>
          </div>
        </div>
      </header>

      <main class="app-content flex-1">
        <div :key="$page.component" class="page-enter">
          <slot />
        </div>
        <footer class="mt-10 pt-3 border-t flex flex-col sm:flex-row items-center justify-between gap-1 text-[11px]" style="border-color: var(--line); color: var(--ink-3)">
          <span>Gestion Parc Informatique — CALME MALI</span>
        </footer>
      </main>
    </div>

    <CommandPalette :open="paletteOpen" @close="paletteOpen = false" />
  </div>
</template>

<script>
import { Link } from '@inertiajs/vue3';
import ToastNotification from '../components/ToastNotification.vue';
import NavLink from '../components/NavLink.vue';
import MobileLink from '../components/MobileLink.vue';
import CommandPalette from '../components/CommandPalette.vue';
import axios from 'axios';

export default {
  components: { ToastNotification, Link, NavLink, MobileLink, CommandPalette },
  name: 'AppLayout',
  data() {
    return {
      mobileOpen: false,
      userMenuOpen: false,
      createOpen: false,
      paletteOpen: false,
      sidebarOpen: true,
      isDark: false,
      alertsOpen: false,
      alertCount: 0,
      pendingBadge: null,
      alertsDetail: { expired: 0, expiring: 0, low: 0 },
      pendingCount: 0,
      alertsUpdatedAt: null,
      alertPoll: null,
    };
  },
  computed: {
    userName() { return this.$page.props.auth?.user || 'Utilisateur'; },
    userRole() { const r = this.$page.props.auth?.role; return { admin: 'Administrateur', technicien: 'Technicien', user: 'Utilisateur' }[r] || r || ''; },
    userInitial() { return (this.userName || '?').charAt(0).toUpperCase(); },
    isSidebarExpanded() { return this.sidebarOpen; },
    canSeeAdmin() {
      const r = this.$page.props.auth?.role;
      return r === 'admin';
    },
    isAdmin() {
      return this.$page.props.auth?.role === 'admin';
    },
    canCreate() {
      // Tout utilisateur connecté peut enregistrer un mouvement ; les créations admin sont filtrées dans le menu.
      return true;
    },
    isStockRoot() { const u = (this.$page.url || '/').split('?')[0]; return u === '/stock'; },
    alertTotal() {
      return (Number(this.alertsDetail.expired) || 0)
        + (Number(this.alertsDetail.expiring) || 0)
        + (Number(this.alertsDetail.low) || 0)
        + (Number(this.pendingCount) || 0);
    },
    pageMeta() {
      const u = (this.$page.url || '/').split('?')[0];
      const map = {
        '/dashboard': { section: 'Pilotage', title: 'Tableau de bord', subtitle: 'Vue analytique du parc — état, affectations, alertes' },
        '/changements': { section: 'Opérations', title: 'Changements', subtitle: 'Remplacements, validations et traçabilité' },
        '/stock': { section: 'Opérations', title: 'Stock', subtitle: 'Vue temps réel des équipements' },
        '/stock/items': { section: 'Opérations', title: 'Équipements', subtitle: 'Inventaire, statuts et affectations' },
        '/stock/mouvements': { section: 'Opérations', title: 'Mouvements', subtitle: 'Entrées, sorties, transferts et SAV' },
        '/stock/references': { section: 'Administration', title: 'Référentiels', subtitle: 'Catégories, lieux, fournisseurs' },
        '/stock/audit': { section: 'Opérations', title: 'Journal d’audit', subtitle: 'Historique des actions et responsabilités' },
        '/rapports': { section: 'Analyse', title: 'Rapports', subtitle: 'Exports PDF, Excel, CSV' },
        '/utilisateurs': { section: 'Administration', title: 'Utilisateurs', subtitle: 'Comptes, rôles et accès' },
        '/parametres': { section: 'Administration', title: 'Paramètres', subtitle: 'Profil, sécurité et préférences' },
      };
      if (map[u]) return map[u];
      if (u.startsWith('/stock/items')) return { section: 'Opérations', title: 'Équipement', subtitle: 'Fiche détaillée et cycle de vie' };
      if (u.startsWith('/stock')) return { section: 'Opérations', title: 'Stock', subtitle: 'Gestion des équipements' };
      return { section: 'Espace de travail', title: 'Gestion du parc', subtitle: 'Gestion du parc informatique' };
    },
  },
  methods: {
    isActive(p) { const u = this.$page.url.split('?')[0]; return u === p || u.startsWith(p + '/'); },
    toggleSidebar() { this.sidebarOpen = !this.sidebarOpen; try { localStorage.setItem('sidebarOpen', this.sidebarOpen); } catch (e) {} },
    toggleTheme() {
      this.isDark = !this.isDark;
      document.documentElement.classList.toggle('dark', this.isDark);
      try { localStorage.setItem('theme', this.isDark ? 'dark' : 'light'); } catch (e) {}
      // Le graphique du dashboard lit les couleurs du thème au rendu suivant.
      window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: this.isDark } }));
    },
    openPalette() { this.paletteOpen = true; },
    onKey(e) {
      const mod = e.ctrlKey || e.metaKey;
      if (mod && e.key.toLowerCase() === 'k') { e.preventDefault(); this.paletteOpen = true; return; }
      if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
        e.preventDefault(); this.paletteOpen = true; return;
      }
      if (e.key === 'Escape') { this.alertsOpen = false; this.userMenuOpen = false; this.mobileOpen = false; this.createOpen = false; }
    },
    formatAlertTime(date) {
      if (!date) return '';
      const d = date instanceof Date ? date : new Date(date);
      const diffMs = Date.now() - d.getTime();
      const diffMin = Math.max(0, Math.floor(diffMs / 60000));
      if (diffMin < 1) return "Ã  l'instant";
      if (diffMin < 60) return `il y a ${diffMin} min`;
      return d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    },
    handleVisibilityRefresh() {
      if (document.visibilityState === 'visible') this.loadAlerts();
    },
    async loadAlerts() {
      try {
        const { data } = await axios.get('/api/dashboard/stats');
        const payload = data?.data || {};
        const a = payload.alerts || {};
        const pending = Number(payload.pending_approvals?.pending_changes ?? payload.pending ?? 0) || 0;
        const expired = Number(a.expired_warranties_count ?? a.warranty_expired ?? 0) || 0;
        const expiring = Number(a.expiring_30_count ?? a.warranty_expiring ?? 0) || 0;
        const low = Number(a.low_stock_count ?? a.low_stock ?? 0) || 0;
        this.alertsDetail = { expired, expiring, low };
        this.pendingCount = pending;
        this.alertCount = expired + expiring + low + pending;
        this.pendingBadge = pending > 0 ? (pending > 99 ? '99+' : pending) : null;
        this.alertsUpdatedAt = new Date();
      } catch (e) {
        // Silencieux : le badge d'alerte est informatif.
      }
    },
  },
  mounted() {
    try {
      const s = localStorage.getItem('sidebarOpen');
      if (s !== null) this.sidebarOpen = s === 'true';
      const t = localStorage.getItem('theme');
      if (t === 'dark') this.isDark = true;
      else if (t === 'light') this.isDark = false;
      else this.isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
      document.documentElement.classList.toggle('dark', this.isDark);
    } catch (e) {}
    this.loadAlerts();
    this.alertPoll = setInterval(() => {
      if (document.visibilityState === 'visible') this.loadAlerts();
    }, 300000);
    document.addEventListener('visibilitychange', this.handleVisibilityRefresh);
    window.addEventListener('keydown', this.onKey);
    this._closeMenus = (e) => {
      if (!e.target.closest?.('[data-alerts]')) this.alertsOpen = false;
      if (!e.target.closest?.('[data-user]')) this.userMenuOpen = false;
      if (!e.target.closest?.('[data-create]')) this.createOpen = false;
    };
    document.addEventListener('click', this._closeMenus);
  },
  beforeUnmount() {
    window.removeEventListener('keydown', this.onKey);
    document.removeEventListener('click', this._closeMenus);
    document.removeEventListener('visibilitychange', this.handleVisibilityRefresh);
    if (this.alertPoll) clearInterval(this.alertPoll);
  },
};
</script>

<style scoped>
.alert-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  text-decoration: none;
  transition: background-color .12s ease;
}
.alert-row:hover { background: var(--surface-2); }
.alert-row + .alert-row { border-top: 1px solid var(--line); }
.alert-row-icon {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.alert-row-icon svg { width: 14px; height: 14px; }
.alert-row-body { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.alert-row-label { font-size: 12.5px; font-weight: 500; color: var(--ink); line-height: 1.25; }
.alert-row-hint { font-size: 10.5px; color: var(--ink-3); margin-top: 1px; }
.alert-row-count {
  min-width: 22px;
  height: 22px;
  padding: 0 6px;
  border-radius: 999px;
  display: inline-grid;
  place-items: center;
  font-size: 11px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  color: var(--ink-3);
  background: var(--surface-2);
}
.icon-btn-sm { width: 28px; height: 28px; padding: 0; border-radius: 8px; border: 1px solid transparent; background: transparent; color: var(--ink-3); display: inline-grid; place-items: center; }
.icon-btn-sm:hover { background: var(--surface-2); color: var(--ink); }
.icon-btn-sm svg { width: 14px; height: 14px; }

.dropdown-enter-active { transition: opacity .16s cubic-bezier(0.23, 1, 0.32, 1), transform .16s cubic-bezier(0.23, 1, 0.32, 1); }
.dropdown-leave-active { transition: opacity .1s ease-out, transform .1s ease-out; }
.dropdown-enter-from, .dropdown-leave-to { opacity: 0; transform: translateY(4px); }

.theme-swap { position: relative; display: grid; place-items: center; width: 18px; height: 18px; }
.theme-swap svg { grid-area: 1 / 1; width: 17px; height: 17px; transition: opacity .18s ease-out, transform .22s cubic-bezier(0.23, 1, 0.32, 1); }
.theme-swap .icon-sun { opacity: 0; transform: rotate(-90deg) scale(.6); }
.theme-swap .icon-moon { opacity: 1; transform: rotate(0) scale(1); }
.theme-swap.theme-swap-dark .icon-sun { opacity: 1; transform: rotate(0) scale(1); }
.theme-swap.theme-swap-dark .icon-moon { opacity: 0; transform: rotate(90deg) scale(.6); }
@media (prefers-reduced-motion: reduce) {
  .dropdown-enter-active, .dropdown-leave-active, .theme-swap svg { transition-duration: .01ms !important; }
}
</style>