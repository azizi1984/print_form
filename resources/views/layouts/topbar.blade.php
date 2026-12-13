<div class="topbar-wrapper">
    <!-- Topbar Header -->
    <nav class="topbar">
        <div class="container-fluid">
            <a href="{{ route('dashboard') }}" class="logo">
                <div class="logo-badge">
                    <i class="bi bi-printer-fill"></i>
                </div>
                <span>PRINT <span style="color: #818cf8 !important;">FORM</span></span>
            </a>

            <div class="topbar-menu">
                <a href="{{ route('dashboard') }}" class="topbar-icon-btn" title="Dashboard">
                    <i class="bi bi-grid-fill"></i>
                </a>

                <div class="dropdown">
                    <div class="user-profile" data-bs-toggle="dropdown" aria-expanded="false" role="button">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->username ?? 'User') }}&background=4f46e5&color=fff&bold=true" alt="User">
                        <span class="username-text">{{ Auth::user()->username ?? 'User' }}</span>
                        <i class="bi bi-chevron-down ms-1 text-white-50" style="font-size: 11px;"></i>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end mt-2">
                        <li class="px-3 py-2 border-bottom mb-1">
                            <div class="fw-bold text-dark" style="font-size: 13px;">{{ Auth::user()->name ?? Auth::user()->username }}</div>
                            <small class="text-muted" style="font-size: 11.5px;">{{ Auth::user()->email ?? 'Active User' }}</small>
                        </li>
                        @php
                            $authUser = Auth::user();
                            $isCentralProfile = $authUser && strtoupper(trim((string) ($authUser->profile_id ?? ''))) === 'ZZ00';
                            $canManageApplicationPartners = $isCentralProfile && $authUser->can('ApplicationPartners');
                            $canManageCompanyProfiles = $isCentralProfile && $authUser->can('CompanyProfile');
                            $canManageUsers = $authUser && $authUser->can('UserList');
                            $canManageRoles = $authUser && ($authUser->hasAnyRole(['Super Admin', 'Admin']) || $authUser->hasAnyPermission(['roles.view', 'RolesMenu', 'ViewRole', 'RoleManagement', 'permissions.view', 'ViewPermission']));
                        @endphp
                        @if($canManageApplicationPartners)
                        <li>
                            <a class="dropdown-item d-flex align-items-center" href="{{ route('application-partners.index') }}">
                                <i class="bi bi-plug me-2 text-muted"></i> Application Partners
                            </a>
                        </li>
                        @endif
                        @if($canManageCompanyProfiles)
                        <li>
                            <a class="dropdown-item d-flex align-items-center" href="{{ route('company-profiles.index') }}">
                                <i class="bi bi-building me-2 text-muted"></i> Company Profile
                            </a>
                        </li>
                        @endif
                        @if($canManageUsers)
                        <li>
                            <a class="dropdown-item d-flex align-items-center" href="{{ route('users.index') }}">
                                <i class="bi bi-person me-2 text-muted"></i> Users Management
                            </a>
                        </li>
                        @endif
                        @if($canManageRoles)
                        <li>
                            <a class="dropdown-item d-flex align-items-center" href="{{ route('roles.index') }}">
                                <i class="bi bi-shield-lock me-2 text-muted"></i> Roles & Permissions
                            </a>
                        </li>
                        @endif
                        @if($canManageApplicationPartners || $canManageCompanyProfiles || $canManageUsers || $canManageRoles)
                        <li><hr class="dropdown-divider my-1"></li>
                        @endif
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="dropdown-item d-flex align-items-center text-danger w-100 border-0 bg-transparent">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Secondary Navigation Tabs -->
    <div class="nav-tabs-custom">
        <ul class="nav">
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            @canany(['ProfileTemplateMenu', 'HeaderTemplateMenu', 'DetailTemplateMenu', 'FooterTemplateMenu'])
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ request()->is('ex-declaration*') ? 'active' : '' }}" href="#" id="exportDeclarationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-text"></i> Export Declaration
                </a>

                <ul class="dropdown-menu" aria-labelledby="exportDeclarationDropdown">
                    @can('ProfileTemplateMenu')
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ request()->routeIs('profile-template*') ? 'active' : '' }}" href="{{ route('profile-template') }}">
                            <i class="bi bi-file-earmark-person me-2 text-muted"></i> Profile Template
                        </a>
                    </li>
                    @endcan
                    @can('HeaderTemplateMenu')
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ request()->routeIs('header-template*') ? 'active' : '' }}" href="{{ route('header-template') }}">
                            <i class="bi bi-layout-text-window me-2 text-muted"></i> Header Template
                        </a>
                    </li>
                    @endcan
                    @can('DetailTemplateMenu')
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ request()->routeIs('detail-template*') ? 'active' : '' }}" href="{{ route('detail-template') }}">
                            <i class="bi bi-table me-2 text-muted"></i> Detail Template
                        </a>
                    </li>
                    @endcan
                    @can('FooterTemplateMenu')
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ request()->routeIs('footer-template*') ? 'active' : '' }}" href="{{ route('footer-template') }}">
                            <i class="bi bi-layout-text-window-reverse me-2 text-muted"></i> Footer Template
                        </a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcanany
            @if($canManageApplicationPartners || $canManageCompanyProfiles || $canManageUsers || $canManageRoles)
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle {{ request()->is('application-partners*') || request()->is('company-profiles*') || request()->is('users*') || request()->is('roles*') || request()->is('permissions*') ? 'active' : '' }}" href="#" id="systemSettingsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-gear"></i> System Settings
                </a>

                <ul class="dropdown-menu" aria-labelledby="systemSettingsDropdown">
                    @if($canManageApplicationPartners)
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ request()->is('application-partners*') ? 'active' : '' }}" href="{{ route('application-partners.index') }}">
                            <i class="bi bi-plug me-2 text-muted"></i> Application Partners
                        </a>
                    </li>
                    @endif
                    @if($canManageCompanyProfiles)
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ request()->is('company-profiles*') ? 'active' : '' }}" href="{{ route('company-profiles.index') }}">
                            <i class="bi bi-building me-2 text-muted"></i> Company Profile
                        </a>
                    </li>
                    @endif
                    @if($canManageUsers)
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ request()->is('users*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                            <i class="bi bi-people me-2 text-muted"></i> Users List
                        </a>
                    </li>
                    @endif
                    @if($canManageRoles)
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ request()->is('roles*') || request()->is('permissions*') ? 'active' : '' }}" href="{{ route('roles.index') }}">
                            <i class="bi bi-shield-check me-2 text-muted"></i> Roles & Permissions
                        </a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif
        </ul>
    </div>
</div>