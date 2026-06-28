<?php

/**
 * [wpdesa_login]
 */
// ==========================================
// PRIORITAS TERTINGGI: CEK URL LANGSUNG
// ==========================================

function wpdesa_check_dashboard_by_url() {
    
    // Ambil URL saat ini
    $current_url = $_SERVER['REQUEST_URI'];
    
    // Cek apakah URL mengandung '/dashboard' (tanpa peduli slug persis)
    if (strpos($current_url, '/dashboard') !== false) {
        
        // Jika BELUM login
        if (!is_user_logged_in()) {
            
            // Redirect ke halaman utama (login)
            wp_redirect(home_url('/'));
            exit;
        }
    }
}
add_action('template_redirect', 'wpdesa_check_dashboard_by_url', 0);

// ==========================================
// HANDLE LOGIN
// ==========================================

function wpdesa_handle_login() {

    if (isset($_POST['wpdesa_login'])) {

        $creds = array(
            'user_login'    => sanitize_text_field($_POST['user_login']),
            'user_password' => $_POST['user_pass'],
            'remember'      => true
        );

        $user = wp_signon($creds, false);

        if (!is_wp_error($user)) {

            // hanya Administrator & Staff
            if (
                in_array('administrator', $user->roles)
                || in_array('staff', $user->roles)
            ) {
                // ✅ DIUBAH: dari /dashboard/dashboard-utama menjadi /dashboard-utama
                wp_redirect(home_url('/dashboard-utama'));
                exit;
            } else {
                wp_logout();
                wp_redirect(home_url('/?login=failed'));
                exit;
            }
        } else {
            wp_redirect(home_url('/?login=failed'));
            exit;
        }
    }
}
add_action('init', 'wpdesa_handle_login');


// ==========================================
// REDIRECT USER YANG SUDAH LOGIN (dari halaman login)
// ==========================================

function wpdesa_redirect_logged_in_user() {

    if (
        is_user_logged_in()
        && (is_page('login') || strpos($_SERVER['REQUEST_URI'], '/login') !== false)
        && !isset($_GET['login'])
    ) {
        // ✅ DIUBAH: dari /dashboard/dashboard-utama menjadi /dashboard-utama
        wp_redirect(home_url('/dashboard-utama'));
        exit;
    }
}
add_action('template_redirect', 'wpdesa_redirect_logged_in_user');


// ==========================================
// REDIRECT HOMEPAGE JIKA SUDAH LOGIN
// ==========================================

function wpdesa_redirect_homepage_if_logged_in() {
    // Jika di homepage dan sudah login
    if ((is_front_page() || is_home()) && is_user_logged_in()) {
        wp_redirect(home_url('/dashboard-utama'));
        exit;
    }
}
add_action('template_redirect', 'wpdesa_redirect_homepage_if_logged_in');


// ==========================================
// HIDE ADMIN BAR STAFF
// ==========================================

function wpdesa_hide_admin_bar() {

    if (
        current_user_can('staff')
        && !current_user_can('administrator')
    ) {
        show_admin_bar(false);
    }
}
add_action('after_setup_theme', 'wpdesa_hide_admin_bar');


// ==========================================
// BLOCK /WP-ADMIN STAFF
// ==========================================

function wpdesa_block_wp_admin() {

    if (current_user_can('administrator')) {
        return;
    }

    if (
        is_admin()
        && !defined('DOING_AJAX')
        && current_user_can('staff')
    ) {
        // ✅ DIUBAH: dari /dashboard/dashboard-utama menjadi /dashboard-utama
        wp_redirect(home_url('/dashboard-utama'));
        exit;
    }
}
add_action('admin_init', 'wpdesa_block_wp_admin');


// ==========================================
// LOGIN SHORTCODE [wpdesa_login]
// ==========================================

function wpdesa_login_form_shortcode() {

    // Jika sudah login, redirect ke dashboard-utama
    if (is_user_logged_in()) {
        wp_redirect(home_url('/dashboard-utama'));
        exit;
    }

    $error = isset($_GET['login']) ? true : false;

    ob_start();
    ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
        }
        .wpdesa-login-page {
            min-height: 100vh;
            background: radial-gradient(circle at top left, rgba(255,255,255,.06) 0%, transparent 30%),
                        radial-gradient(circle at bottom right, rgba(255,255,255,.05) 0%, transparent 30%),
                        linear-gradient(135deg, #102d17 0%, #1d4d2b 45%, #305b35 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
            padding: 24px;
        }
        .wpdesa-login-page::before {
            content: '';
            position: absolute;
            width: 700px;
            height: 700px;
            border-radius: 999px;
            background: rgba(255,255,255,.04);
            top: -250px;
            right: -180px;
            filter: blur(60px);
        }
        .wpdesa-login-card {
            width: 100%;
            max-width: 460px;
            background: rgba(255,255,255,.08);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 36px;
            padding: 42px 34px;
            position: relative;
            z-index: 10;
            box-shadow: 0 25px 60px rgba(0,0,0,.18);
        }
        .wpdesa-logo-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 24px;
        }
        .wpdesa-logo {
            width: 170px;
            height: 170px;
            border-radius: 999px;
            border: 6px solid rgba(255,255,255,.95);
            background: radial-gradient(circle at top, #446d42 0%, #17361f 70%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: 0 12px 35px rgba(0,0,0,.25);
        }
        .wpdesa-logo::before {
            content: '';
            position: absolute;
            width: 138px;
            height: 138px;
            border-radius: 999px;
            border: 2px solid rgba(212,220,160,.7);
        }
        .wpdesa-logo-text {
            color: white;
            font-size: 72px;
            font-weight: 300;
            letter-spacing: -6px;
            font-family: Georgia, serif;
            position: relative;
            z-index: 2;
        }
        .wpdesa-top-title {
            text-align: center;
            color: rgba(255,255,255,.95);
            font-size: 34px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .wpdesa-subtitle {
            text-align: center;
            color: rgba(255,255,255,.72);
            margin-bottom: 30px;
            font-size: 14px;
            letter-spacing: .3px;
        }
        .wpdesa-input {
            width: 100%;
            padding: 16px 18px;
            border-radius: 18px;
            border: 1px solid rgba(255,255,255,.08);
            background: rgba(255,255,255,.08);
            color: white;
            outline: none;
            margin-bottom: 18px;
            transition: .25s ease;
        }
        .wpdesa-input::placeholder {
            color: rgba(255,255,255,.55);
        }
        .wpdesa-input:focus {
            transform: translateY(-1px);
            border-color: rgba(212,220,160,.4);
            box-shadow: 0 0 0 4px rgba(212,220,160,.08);
        }
        .wpdesa-btn {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 18px;
            background: linear-gradient(135deg, #dce09f, #b9c684);
            color: #16351f;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: .25s ease;
            box-shadow: 0 10px 30px rgba(212,220,160,.18);
        }
        .wpdesa-btn:hover {
            transform: translateY(-2px);
            opacity: .95;
        }
        .wpdesa-error {
            background: rgba(255,0,0,.12);
            border: 1px solid rgba(255,255,255,.08);
            color: white;
            padding: 14px;
            border-radius: 16px;
            text-align: center;
            margin-bottom: 18px;
        }
        .wpdesa-footer {
            text-align: center;
            color: rgba(255,255,255,.55);
            margin-top: 24px;
            font-size: 12px;
        }
    </style>
    <div class="wpdesa-login-page">
        <div class="wpdesa-login-card">
            <div class="wpdesa-logo-wrap">
                <div class="wpdesa-logo">
                    <div class="wpdesa-logo-text">MF</div>
                </div>
            </div>
            <div class="wpdesa-top-title">TOKO MUSTHOFA FARRAS</div>
            <div class="wpdesa-subtitle">Perlengkapan, Oleh-Oleh Haji & Umroh • Herbal • Dll</div>
            
            <?php if ($error) : ?>
                <div class="wpdesa-error">Username atau password salah</div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="text" name="user_login" placeholder="Masukkan Username" class="wpdesa-input" required>
                <input type="password" name="user_pass" placeholder="Masukkan Password" class="wpdesa-input" required>
                <button type="submit" name="wpdesa_login" class="wpdesa-btn">Login</button>
            </form>
            <div class="wpdesa-footer">© <?php echo date('Y'); ?> Stok Barang Toko MF</div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('wpdesa_login', 'wpdesa_login_form_shortcode');


// ==========================================
// BLOCK PAGE MANAJEMEN USER UNTUK STAFF
// ==========================================

function wpdesa_block_manajemen_user_staff() {

    if (
        is_user_logged_in()
        && current_user_can('staff')
        && !current_user_can('administrator')
    ) {
        $current_url = $_SERVER['REQUEST_URI'];
        if (strpos($current_url, '/manajemen-user') !== false) {
            // ✅ DIUBAH: dari /dashboard/dashboard-utama menjadi /dashboard-utama
            wp_redirect(home_url('/dashboard-utama'));
            exit;
        }
    }
}
add_action('template_redirect', 'wpdesa_block_manajemen_user_staff');
