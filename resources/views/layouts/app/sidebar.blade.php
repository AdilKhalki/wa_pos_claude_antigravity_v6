<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body>
<div>
    <!-- Pre-loader -->
    <div class="theme-loader">
        <div class="ball-scale">
            <div class='contain'>
                @for ($i = 0; $i < 10; $i++)
                <div class="ring"><div class="frame"></div></div>
                @endfor
            </div>
        </div>
    </div>

    <div id="pcoded" class="pcoded">
        <div class="pcoded-overlay-box"></div>
        <div class="pcoded-container navbar-wrapper">

            {{-- ===== TOP NAVBAR ===== --}}
            <nav class="navbar header-navbar pcoded-header">
                <div class="navbar-wrapper">
                    <div class="navbar-logo">
                        <a class="mobile-menu" id="mobile-collapse" href="#!">
                            <i class="feather icon-menu"></i>
                        </a>
                        <a href="{{ route('dashboard') }}" wire:navigate>
                            <span style="font-size:1.3rem;font-weight:700;color:#fff;letter-spacing:1px;">
                                {{ config('app.name', 'WA-POS') }}
                            </span>
                        </a>
                        <a class="mobile-options">
                            <i class="feather icon-more-horizontal"></i>
                        </a>
                    </div>

                    <div class="navbar-container container-fluid">
                        <ul class="nav-left">
                            <li>
                                <a href="#!" onclick="javascript:toggleFullScreen()">
                                    <i class="feather icon-maximize full-screen"></i>
                                </a>
                            </li>
                        </ul>
                        <ul class="nav-right">
                            <li class="user-profile header-notification">
                                <div class="dropdown-primary dropdown">
                                    <div class="dropdown-toggle" data-toggle="dropdown">
                                        <span class="img-radius d-inline-flex align-items-center justify-content-center bg-primary text-white"
                                              style="width:36px;height:36px;border-radius:50%;font-weight:600;">
                                            {{ auth()->user()->initials() }}
                                        </span>
                                        <span class="m-l-5">{{ auth()->user()->name }}</span>
                                        <i class="feather icon-chevron-down"></i>
                                    </div>
                                    <ul class="show-notification profile-notification dropdown-menu" data-dropdown-in="fadeIn" data-dropdown-out="fadeOut">
                                        <li>
                                            <a href="{{ route('profile.edit') }}" wire:navigate>
                                                <i class="feather icon-user"></i> Mon profil
                                            </a>
                                        </li>
                                        <li>
                                            <form method="POST" action="{{ route('logout') }}">
                                                @csrf
                                                <a href="{{ route('logout') }}"
                                                   onclick="event.preventDefault(); this.closest('form').submit();">
                                                    <i class="feather icon-log-out"></i> Déconnexion
                                                </a>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>

            {{-- ===== MAIN CONTAINER ===== --}}
            <div class="pcoded-main-container">
                <div class="pcoded-wrapper">

                    {{-- ===== LEFT SIDEBAR ===== --}}
                    <nav class="pcoded-navbar">
                        <div class="pcoded-inner-navbar main-menu">

                            @php
                                $inVentes      = request()->routeIs('ventes.*');
                                $inAchats      = request()->routeIs('achats.*');
                                $inStock       = request()->routeIs('stock.*');
                                $inTresorerie  = request()->routeIs('tresorerie.*');
                                $inReferentiel = request()->routeIs('referentiels.*');
                                $inRapports    = request()->routeIs('rapports.*');
                                $inAdmin       = request()->routeIs('admin.*');
                            @endphp

                            {{-- TABLEAU DE BORD --}}
                            <ul class="pcoded-item pcoded-left-item">
                                <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                                    <a href="{{ route('dashboard') }}" wire:navigate>
                                        <span class="pcoded-micon"><i class="feather icon-grid"></i></span>
                                        <span class="pcoded-mtext">Tableau de bord</span>
                                    </a>
                                </li>
                            </ul>

                            {{-- VENTES --}}
                            <ul class="pcoded-item pcoded-left-item">
                                <li class="pcoded-hasmenu {{ $inVentes ? 'pcoded-trigger active' : '' }}">
                                    <a href="#!">
                                        <span class="pcoded-micon"><i class="feather icon-trending-up"></i></span>
                                        <span class="pcoded-mtext">Ventes</span>
                                        <span class="pcoded-mcaret"></span>
                                    </a>
                                    <ul class="pcoded-submenu">
                                        <li class="{{ request()->routeIs('ventes.devis.*') ? 'active' : '' }}">
                                            <a href="{{ route('ventes.devis.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-file"></i></span>
                                                <span class="pcoded-mtext">Devis</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('ventes.commandes.*') ? 'active' : '' }}">
                                            <a href="{{ route('ventes.commandes.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-shopping-cart"></i></span>
                                                <span class="pcoded-mtext">Commandes</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('ventes.bons-livraison.*') ? 'active' : '' }}">
                                            <a href="{{ route('ventes.bons-livraison.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-navigation"></i></span>
                                                <span class="pcoded-mtext">Bons de livraison</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('ventes.factures.*') ? 'active' : '' }}">
                                            <a href="{{ route('ventes.factures.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-file-text"></i></span>
                                                <span class="pcoded-mtext">Factures</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('ventes.avoirs.*') ? 'active' : '' }}">
                                            <a href="{{ route('ventes.avoirs.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-corner-up-left"></i></span>
                                                <span class="pcoded-mtext">Avoirs</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('ventes.reglements.*') ? 'active' : '' }}">
                                            <a href="{{ route('ventes.reglements.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-check-circle"></i></span>
                                                <span class="pcoded-mtext">Règlements</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>

                            {{-- ACHATS --}}
                            <ul class="pcoded-item pcoded-left-item">
                                <li class="pcoded-hasmenu {{ $inAchats ? 'pcoded-trigger active' : '' }}">
                                    <a href="#!">
                                        <span class="pcoded-micon"><i class="feather icon-download"></i></span>
                                        <span class="pcoded-mtext">Achats</span>
                                        <span class="pcoded-mcaret"></span>
                                    </a>
                                    <ul class="pcoded-submenu">
                                        <li class="{{ request()->routeIs('achats.commandes.*') ? 'active' : '' }}">
                                            <a href="{{ route('achats.commandes.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-clipboard"></i></span>
                                                <span class="pcoded-mtext">Commandes</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('achats.bons-reception.*') ? 'active' : '' }}">
                                            <a href="{{ route('achats.bons-reception.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-package"></i></span>
                                                <span class="pcoded-mtext">Bons de réception</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('achats.factures.*') ? 'active' : '' }}">
                                            <a href="{{ route('achats.factures.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-file-minus"></i></span>
                                                <span class="pcoded-mtext">Factures</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('achats.reglements.*') ? 'active' : '' }}">
                                            <a href="{{ route('achats.reglements.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-check-circle"></i></span>
                                                <span class="pcoded-mtext">Règlements</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>

                            {{-- STOCK --}}
                            <ul class="pcoded-item pcoded-left-item">
                                <li class="pcoded-hasmenu {{ $inStock ? 'pcoded-trigger active' : '' }}">
                                    <a href="#!">
                                        <span class="pcoded-micon"><i class="feather icon-layers"></i></span>
                                        <span class="pcoded-mtext">Stock</span>
                                        <span class="pcoded-mcaret"></span>
                                    </a>
                                    <ul class="pcoded-submenu">
                                        <li class="{{ request()->routeIs('stock.index') ? 'active' : '' }}">
                                            <a href="{{ route('stock.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-list"></i></span>
                                                <span class="pcoded-mtext">État du stock</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('stock.mouvements') ? 'active' : '' }}">
                                            <a href="{{ route('stock.mouvements') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-repeat"></i></span>
                                                <span class="pcoded-mtext">Mouvements</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('stock.transferts') ? 'active' : '' }}">
                                            <a href="{{ route('stock.transferts') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-shuffle"></i></span>
                                                <span class="pcoded-mtext">Transferts</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('stock.inventaires.*') ? 'active' : '' }}">
                                            <a href="{{ route('stock.inventaires.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-check-square"></i></span>
                                                <span class="pcoded-mtext">Inventaires</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>

                            {{-- TRÉSORERIE --}}
                            <ul class="pcoded-item pcoded-left-item">
                                <li class="pcoded-hasmenu {{ $inTresorerie ? 'pcoded-trigger active' : '' }}">
                                    <a href="#!">
                                        <span class="pcoded-micon"><i class="feather icon-briefcase"></i></span>
                                        <span class="pcoded-mtext">Trésorerie</span>
                                        <span class="pcoded-mcaret"></span>
                                    </a>
                                    <ul class="pcoded-submenu">
                                        <li class="{{ request()->routeIs('tresorerie.caisses.*') ? 'active' : '' }}">
                                            <a href="{{ route('tresorerie.caisses.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-pocket"></i></span>
                                                <span class="pcoded-mtext">Caisses</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('tresorerie.banques.*') ? 'active' : '' }}">
                                            <a href="{{ route('tresorerie.banques.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-server"></i></span>
                                                <span class="pcoded-mtext">Banques</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>

                            {{-- RÉFÉRENTIELS --}}
                            <ul class="pcoded-item pcoded-left-item">
                                <li class="pcoded-hasmenu {{ $inReferentiel ? 'pcoded-trigger active' : '' }}">
                                    <a href="#!">
                                        <span class="pcoded-micon"><i class="feather icon-database"></i></span>
                                        <span class="pcoded-mtext">Référentiels</span>
                                        <span class="pcoded-mcaret"></span>
                                    </a>
                                    <ul class="pcoded-submenu">
                                        <li class="{{ request()->routeIs('referentiels.clients.*') ? 'active' : '' }}">
                                            <a href="{{ route('referentiels.clients.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-users"></i></span>
                                                <span class="pcoded-mtext">Clients</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('referentiels.fournisseurs.*') ? 'active' : '' }}">
                                            <a href="{{ route('referentiels.fournisseurs.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-user-plus"></i></span>
                                                <span class="pcoded-mtext">Fournisseurs</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('referentiels.articles.*') ? 'active' : '' }}">
                                            <a href="{{ route('referentiels.articles.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-box"></i></span>
                                                <span class="pcoded-mtext">Articles</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('referentiels.categories.*') ? 'active' : '' }}">
                                            <a href="{{ route('referentiels.categories.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-tag"></i></span>
                                                <span class="pcoded-mtext">Catégories</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('referentiels.unites.*') ? 'active' : '' }}">
                                            <a href="{{ route('referentiels.unites.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-hash"></i></span>
                                                <span class="pcoded-mtext">Unités</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('referentiels.taxes.*') ? 'active' : '' }}">
                                            <a href="{{ route('referentiels.taxes.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-percent"></i></span>
                                                <span class="pcoded-mtext">Taxes / TVA</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>

                            {{-- RAPPORTS --}}
                            <ul class="pcoded-item pcoded-left-item">
                                <li class="pcoded-hasmenu {{ $inRapports ? 'pcoded-trigger active' : '' }}">
                                    <a href="#!">
                                        <span class="pcoded-micon"><i class="feather icon-bar-chart-2"></i></span>
                                        <span class="pcoded-mtext">Rapports</span>
                                        <span class="pcoded-mcaret"></span>
                                    </a>
                                    <ul class="pcoded-submenu">
                                        <li class="{{ request()->routeIs('rapports.ventes') ? 'active' : '' }}">
                                            <a href="{{ route('rapports.ventes') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-trending-up"></i></span>
                                                <span class="pcoded-mtext">Ventes</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('rapports.achats') ? 'active' : '' }}">
                                            <a href="{{ route('rapports.achats') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-trending-down"></i></span>
                                                <span class="pcoded-mtext">Achats</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('rapports.bons-livraison') ? 'active' : '' }}">
                                            <a href="{{ route('rapports.bons-livraison') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-navigation"></i></span>
                                                <span class="pcoded-mtext">Bons de livraison</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('rapports.factures') ? 'active' : '' }}">
                                            <a href="{{ route('rapports.factures') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-alert-circle"></i></span>
                                                <span class="pcoded-mtext">Factures</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('rapports.clients') ? 'active' : '' }}">
                                            <a href="{{ route('rapports.clients') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-users"></i></span>
                                                <span class="pcoded-mtext">Clients</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('rapports.fournisseurs') ? 'active' : '' }}">
                                            <a href="{{ route('rapports.fournisseurs') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-package"></i></span>
                                                <span class="pcoded-mtext">Fournisseurs</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('rapports.stock') ? 'active' : '' }}">
                                            <a href="{{ route('rapports.stock') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-layers"></i></span>
                                                <span class="pcoded-mtext">Stock</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('rapports.croises') ? 'active' : '' }}">
                                            <a href="{{ route('rapports.croises') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-pie-chart"></i></span>
                                                <span class="pcoded-mtext">Rapports croisés</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>

                            {{-- ADMINISTRATION --}}
                            @can('administrer')
                            <ul class="pcoded-item pcoded-left-item">
                                <li class="pcoded-hasmenu {{ $inAdmin ? 'pcoded-trigger active' : '' }}">
                                    <a href="#!">
                                        <span class="pcoded-micon"><i class="feather icon-settings"></i></span>
                                        <span class="pcoded-mtext">Administration</span>
                                        <span class="pcoded-mcaret"></span>
                                    </a>
                                    <ul class="pcoded-submenu">
                                        <li class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                            <a href="{{ route('admin.users.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-user-check"></i></span>
                                                <span class="pcoded-mtext">Utilisateurs</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                                            <a href="{{ route('admin.roles.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-shield"></i></span>
                                                <span class="pcoded-mtext">Rôles & permissions</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('admin.logs.*') ? 'active' : '' }}">
                                            <a href="{{ route('admin.logs.index') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-activity"></i></span>
                                                <span class="pcoded-mtext">Journal d'activité</span>
                                            </a>
                                        </li>
                                        <li class="{{ request()->routeIs('admin.parametres') ? 'active' : '' }}">
                                            <a href="{{ route('admin.parametres') }}" wire:navigate>
                                                <span class="pcoded-micon"><i class="feather icon-sliders"></i></span>
                                                <span class="pcoded-mtext">Paramètres société</span>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>
                            @endcan

                        </div>
                    </nav>

                    {{-- ===== PAGE CONTENT ===== --}}
                    <div class="pcoded-content">
                        <div class="pcoded-inner-content">
                            <div class="main-body">
                                <div class="page-wrapper">
                                    <div class="page-body">
                                        {{ $slot }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- jQuery -->
    <script src="{{ asset('adminty/jquery/js/jquery.min.js') }}"></script>
    <!-- Bootstrap JS -->
    <script src="{{ asset('adminty/bootstrap/js/bootstrap.min.js') }}"></script>
    <!-- Custom scrollbar -->
    <script src="{{ asset('adminty/js/jquery.mCustomScrollbar.concat.min.js') }}"></script>
    <!-- Pcoded -->
    <script src="{{ asset('adminty/js/pcoded.min.js') }}"></script>
    <script src="{{ asset('adminty/js/vartical-layout.min.js') }}"></script>
    <!-- Adminty script -->
    <script src="{{ asset('adminty/js/script.js') }}"></script>

    @livewireScripts
    @fluxScripts
    @stack('scripts')

    <script>
    // Re-initialize Adminty sidebar after Livewire navigation
    document.addEventListener('livewire:navigated', function () {
        if (typeof $ !== 'undefined') {
            $(".main-menu").mCustomScrollbar({
                setTop: "10px",
                setHeight: "calc(100% - 80px)",
            });
        }
    });
    </script>
</div>
</body>
</html>
