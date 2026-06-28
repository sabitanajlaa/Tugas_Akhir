<?php

/**
 * [WPDESA] Template Layout
 */
/**
 * ============================================================
 * WPDESA DASHBOARD LAYOUT TEMPLATE (REUSABLE)
 * ============================================================
 * Shortcode: [wpdesa_layout]
 * 
 * Cara pakai di setiap halaman:
 * [wpdesa_layout]
 * [nama_shortcode_konten]
 * ============================================================
 */

// Assets (CSS & JS)
function wpdesa_layout_assets() {
    wp_enqueue_script('tailwindcdn', 'https://cdn.tailwindcss.com', [], null, false);
    wp_add_inline_script('tailwindcdn', "
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'desa-primary': '#059669',
                        'desa-secondary': '#10b981',
                        'desa-bg': '#f3f4f6',
                    },
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                }
            }
        };
    ");
    wp_enqueue_style('inter-font', 'https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap', [], null);
    wp_enqueue_script('lucide-icons', 'https://unpkg.com/lucide@latest', [], null, true);
    wp_enqueue_style('flowbite-css', 'https://cdn.jsdelivr.net/npm/flowbite@4.0.1/dist/flowbite.min.css', [], null);
    wp_enqueue_script('flowbite-js', 'https://cdn.jsdelivr.net/npm/flowbite@4.0.1/dist/flowbite.min.js', [], null, true);
    wp_enqueue_script('apexcharts', 'https://cdn.jsdelivr.net/npm/apexcharts@3.46.0/dist/apexcharts.min.js', [], null, true);

    wp_add_inline_style('inter-font', '
        :root { --sidebar-w: 260px; --nav-h: 64px; }
        * { box-sizing: border-box; }
        body { font-family: "Inter", sans-serif; background-color: #f3f4f6; margin: 0; }
        
        /* SIDEBAR */
        .wpdesa-sidebar {
            position: fixed; top: 0; left: 0; width: var(--sidebar-w); height: 100vh;
            background: #fff; box-shadow: 2px 0 12px rgba(0,0,0,.08); z-index: 1000;
            display: flex; flex-direction: column; transition: transform 0.28s ease; overflow-y: auto;
        }
        .admin-bar .wpdesa-sidebar { top: 32px; height: calc(100vh - 32px); }
        @media (max-width: 782px) { .admin-bar .wpdesa-sidebar { top: 46px; height: calc(100vh - 46px); } }
        body.sb-collapsed .wpdesa-sidebar { transform: translateX(-100%); }
        
        .sb-logo-wrap { 
            display: flex; align-items: center; justify-content: center; 
            padding: 20px 16px; border-bottom: 1px solid #e5e7eb; 
            min-height: 90px; 
        }
        .sb-logo-wrap img { max-width: 100%; max-height: 60px; width: auto; height: auto; object-fit: contain; }
        .sb-logo-text { font-size: 1rem; font-weight: 700; color: #059669; text-align: center; }
        
        .sb-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
        .sb-section-label { font-size: 0.7rem; font-weight: 700; color: #9ca3af; text-transform: uppercase; padding: 12px 12px 4px; letter-spacing: 0.5px; }
        .sb-link { display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-radius: 8px; font-size: 0.875rem; color: #374151; text-decoration: none; transition: all 0.2s; }
        .sb-link:hover { background: #f3f4f6; color: #111827; }
        .sb-link.active { background: #059669; color: #fff; font-weight: 600; }
        .sb-icon { width: 20px; height: 20px; }
        
        .sb-footer { padding: 16px 16px 24px; border-top: 1px solid #e5e7eb; }
        .sb-logout { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 16px; border-radius: 8px; background: #fee2e2; color: #dc2626; text-decoration: none; font-weight: 600; }
        .sb-logout:hover { background: #fecaca; color: #b91c1c; }
        
        .sb-backdrop { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 999; }
        body.sb-mobile-open .sb-backdrop { display: block; }
        
        /* NAVBAR */
        .wpdesa-navbar {
            position: fixed; top: 0; left: var(--sidebar-w); right: 0; height: var(--nav-h);
            background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.08); z-index: 998;
            display: flex; align-items: center; justify-content: space-between; padding: 0 24px;
            transition: left 0.28s ease;
        }
        .admin-bar .wpdesa-navbar { top: 32px; }
        @media (max-width: 782px) { .admin-bar .wpdesa-navbar { top: 46px; } }
        body.sb-collapsed .wpdesa-navbar { left: 0; }
        @media (max-width: 991px) { .wpdesa-navbar { left: 0 !important; } }
        
        .navbar-left { display: flex; align-items: center; gap: 16px; }
        .nav-toggle-btn { background: none; border: none; padding: 8px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #374151; }
        .nav-toggle-btn:hover { background: #f3f4f6; }
        .nav-title { font-size: 1rem; font-weight: 600; color: #111827; }
        
        .nav-user { display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 6px 12px; border-radius: 10px; position: relative; }
        .nav-user:hover { background: #f3f4f6; }
        .nav-user-avatar { width: 36px; height: 36px; border-radius: 50%; background: #059669; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        .nav-user-name { font-size: 0.875rem; font-weight: 600; color: #111827; }
        .nav-user-role { font-size: 0.7rem; color: #6b7280; }
        .nav-user-chevron { width: 16px; height: 16px; color: #6b7280; transition: transform 0.2s; }
        .nav-user.open .nav-user-chevron { transform: rotate(180deg); }
        
        .nav-user-dropdown { display: none; position: absolute; top: calc(100% + 6px); right: 0; min-width: 180px; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,.1); z-index: 999; }
        .nav-user.open .nav-user-dropdown { display: block; }
        .nav-user-dropdown a { display: flex; align-items: center; gap: 8px; padding: 10px 14px; font-size: 0.85rem; color: #374151; text-decoration: none; }
        .nav-user-dropdown a:hover { background: #f9fafb; }
        .nav-user-dropdown .dd-logout { color: #dc2626; border-top: 1px solid #f3f4f6; }
        
        /* CONTENT WRAPPER */
        .wpdesa-content-wrap { margin-left: var(--sidebar-w); padding-top: var(--nav-h); transition: margin-left 0.28s ease; }
        .admin-bar .wpdesa-content-wrap { padding-top: calc(var(--nav-h) + 32px); }
        @media (max-width: 782px) { .admin-bar .wpdesa-content-wrap { padding-top: calc(var(--nav-h) + 46px); } }
        body.sb-collapsed .wpdesa-content-wrap { margin-left: 0; }
        
        /* MOBILE */
        @media (max-width: 991px) {
            .wpdesa-sidebar { transform: translateX(-100%); }
            body.sb-mobile-open .wpdesa-sidebar { transform: translateX(0); }
            .wpdesa-content-wrap { margin-left: 0 !important; }
        }
        
        .mobile-hamburger {
            display: none; position: fixed; top: 12px; left: 12px; z-index: 1001;
            width: 40px; height: 40px; background: #fff; border: 1px solid #e5e7eb;
            border-radius: 8px; flex-direction: column; align-items: center; justify-content: center;
            gap: 4px; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,.1);
        }
        .mobile-hamburger span { display: block; width: 18px; height: 2px; background: #374151; border-radius: 2px; transition: all 0.3s; }
        @media (max-width: 991px) { .mobile-hamburger { display: flex; } }
        body.sb-mobile-open .mobile-hamburger span:nth-child(1) { transform: rotate(45deg) translate(5px, 5px); }
        body.sb-mobile-open .mobile-hamburger span:nth-child(2) { opacity: 0; }
        body.sb-mobile-open .mobile-hamburger span:nth-child(3) { transform: rotate(-45deg) translate(5px, -5px); }
        .admin-bar .mobile-hamburger { top: 44px; }
        @media (max-width: 782px) { .admin-bar .mobile-hamburger { top: 58px; } }
        
        .sidebar-reopen {
            display: none; position: fixed; top: 80px; left: 16px; width: 36px; height: 36px;
            border-radius: 50%; background: #fff; border: 1px solid #e5e7eb;
            align-items: center; justify-content: center; cursor: pointer; z-index: 1001;
            box-shadow: 0 2px 8px rgba(0,0,0,.1); font-size: 18px; font-weight: bold;
        }
        .admin-bar .sidebar-reopen { top: 112px; }
        @media (min-width: 992px) { body.sb-collapsed .sidebar-reopen { display: flex; } }
        
        .icon { stroke-width: 2.5; }
        .no-underline { text-decoration: none; }
    ');
}
add_action('wp_enqueue_scripts', 'wpdesa_layout_assets');

// LAYOUT SHORTCODE
function wpdesa_layout_shortcode() {
    if (!is_user_logged_in()) {
        return '<div class="p-6 text-center"><p>Silakan <a href="' . home_url('/login') . '">login</a> untuk mengakses dashboard.</p></div>';
    }
    
    $current_user = wp_get_current_user();
    $current_role = $current_user->roles[0] ?? '';
    $is_admin = ($current_role === 'administrator');
    $is_staff = ($current_role === 'staff');
    $display_name = $current_user->display_name ?: 'User';
    $initials = strtoupper(substr($display_name, 0, 1));
    $logout_url = wp_logout_url(home_url('/'));
    
    $role_label = '';
    if ($is_admin) $role_label = 'Administrator';
    elseif ($is_staff) $role_label = 'Staff';
    else $role_label = ucfirst($current_role);
    
    // Menu active detection (untuk URL tanpa /dashboard/)
    $uri_full = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $is_dashboard = ($uri_full === 'dashboard-utama');
    $is_stok_barang = ($uri_full === 'stok-barang');
    $is_barang_masuk = ($uri_full === 'barang-masuk');
    $is_barang_keluar = ($uri_full === 'barang-keluar');
    $is_manajemen_pengguna = ($uri_full === 'manajemen-user');
    
    // LOGO - GANTI DENGAN URL GAMBAR ANDA
    $logo_url = 'https://tokomf.my.id/wp-content/uploads/2026/05/ChatGPT-Image-May-28-2026-07_00_56-PM.png';
    
    ob_start();
    ?>
    <!-- SIDEBAR -->
    <aside class="wpdesa-sidebar" id="wpdesaSidebar">
        <div class="sb-logo-wrap">
            <a href="<?php echo home_url('/dashboard-utama'); ?>">
                <img src="<?php echo esc_url($logo_url); ?>" alt="<?php bloginfo('name'); ?>">
            </a>
        </div>
        
        <nav class="sb-nav">
            <a href="<?php echo home_url('/dashboard-utama'); ?>" class="sb-link <?php echo $is_dashboard ? 'active' : ''; ?>">
                <svg class="sb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
            
            <div class="sb-section-label">MASTER</div>
            <a href="<?php echo home_url('/stok-barang'); ?>" class="sb-link <?php echo $is_stok_barang ? 'active' : ''; ?>">
                <svg class="sb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><polyline points="3.29 7 12 12 20.71 7"/><line x1="12" y1="22" x2="12" y2="12"/></svg>
                Barang
            </a>
            
            <div class="sb-section-label">PEMBUKUAN STOK</div>
            <a href="<?php echo home_url('/barang-masuk'); ?>" class="sb-link <?php echo $is_barang_masuk ? 'active' : ''; ?>">
                <svg class="sb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                Barang Masuk
            </a>
            <a href="<?php echo home_url('/barang-keluar'); ?>" class="sb-link <?php echo $is_barang_keluar ? 'active' : ''; ?>">
                <svg class="sb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 21H3v-6"/><path d="M14 10 3 21"/><path d="M21 16V5a2 2 0 0 0-2-2h-8"/></svg>
                Barang Keluar
            </a>
            
            <?php if ($is_admin): ?>
                <div class="sb-section-label">PENGATURAN</div>
                <a href="<?php echo home_url('/manajemen-user'); ?>" class="sb-link <?php echo $is_manajemen_pengguna ? 'active' : ''; ?>">
                    <svg class="sb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Manajemen Pengguna
                </a>
            <?php endif; ?>
        </nav>
        
        <div class="sb-footer">
            <a href="<?php echo esc_url($logout_url); ?>" class="sb-logout">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </a>
        </div>
    </aside>
    <div class="sb-backdrop" id="sbBackdrop"></div>
    
    <!-- NAVBAR -->
    <nav class="wpdesa-navbar" id="wpdesaNavbar">
        <div class="navbar-left">
            <button class="nav-toggle-btn" id="navToggleBtn">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="nav-title" id="navPageTitle"></div>
        </div>
        <div class="nav-user" id="navUserBtn">
            <div class="nav-user-avatar"><?php echo $initials; ?></div>
            <div class="nav-user-info"><div class="nav-user-name"><?php echo esc_html($display_name); ?></div><div class="nav-user-role"><?php echo $role_label; ?></div></div>
            <svg class="nav-user-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m6 9 6 6 6-6"/></svg>
            <div class="nav-user-dropdown">
                <a href="<?php echo esc_url(get_edit_profile_url()); ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>Profil Saya</a>
                <a href="<?php echo esc_url($logout_url); ?>" class="dd-logout"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Logout</a>
            </div>
        </div>
    </nav>
    
    <button class="mobile-hamburger" id="mobileHamburger"><span></span><span></span><span></span></button>
    
    <script>
    (function() {
        function init() {
            var sidebar = document.getElementById('wpdesaSidebar');
            var backdrop = document.getElementById('sbBackdrop');
            var navToggle = document.getElementById('navToggleBtn');
            var mobileHamburger = document.getElementById('mobileHamburger');
            var reopenBtn = document.getElementById('sidebarReopen');
            var userBtn = document.getElementById('navUserBtn');
            var body = document.body;
            
            if(!sidebar) return;
            
            function isMobile() { return window.innerWidth < 992; }
            
            function toggleSidebar() {
                if(isMobile()) body.classList.toggle('sb-mobile-open');
                else body.classList.toggle('sb-collapsed');
            }
            
            if(navToggle) navToggle.addEventListener('click', function(e) { e.preventDefault(); toggleSidebar(); });
            if(mobileHamburger) mobileHamburger.addEventListener('click', function() { body.classList.toggle('sb-mobile-open'); });
            if(reopenBtn) reopenBtn.addEventListener('click', function() { body.classList.remove('sb-collapsed'); });
            if(backdrop) backdrop.addEventListener('click', function() { body.classList.remove('sb-mobile-open'); });
            if(userBtn) userBtn.addEventListener('click', function(e) { e.stopPropagation(); userBtn.classList.toggle('open'); });
            document.addEventListener('click', function() { if(userBtn) userBtn.classList.remove('open'); });
            
            if(isMobile()) body.classList.remove('sb-collapsed');
            
            // Set page title from heading
            var heading = document.querySelector('.wpdesa-content-wrap h1, .wpdesa-content-wrap h2');
            var titleEl = document.getElementById('navPageTitle');
            if(heading && titleEl) titleEl.textContent = heading.textContent;
            
            // Initialize Lucide icons
            setTimeout(function() {
                if(typeof lucide !== 'undefined') lucide.createIcons();
            }, 100);
        }
        if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
        else init();
    })();
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('wpdesa_layout', 'wpdesa_layout_shortcode');
