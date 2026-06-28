<?php

/**
 * [WPDESA] Dashboard Content
 */
/**
 * ============================================================
 * WPDESA DASHBOARD MAIN CONTENT
 * ============================================================
 * Shortcode: [wpdesa_dashboard_main]
 * 
 * Gunakan di DALAM div class="wpdesa-content-wrap"
 * ============================================================
 */

function wpdesa_dashboard_main_shortcode() {
    $current_user = wp_get_current_user();
    $current_role = $current_user->roles[0] ?? '';
    $is_admin = ($current_role === 'administrator');
    $is_staff = ($current_role === 'staff');
    
    // Data
    $args_produk = ['post_type' => 'produk', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids'];
    $total_produk = (new WP_Query($args_produk))->found_posts;
    
    $args_masuk = ['post_type' => 'barang-masuk', 'post_status' => 'publish', 'date_query' => [['after' => date('Y-m-01'), 'before' => date('Y-m-t'), 'inclusive' => true]], 'fields' => 'ids'];
    $total_masuk = (new WP_Query($args_masuk))->found_posts;
    
    $args_keluar = ['post_type' => 'barang-keluar', 'post_status' => 'publish', 'date_query' => [['after' => date('Y-m-01'), 'before' => date('Y-m-t'), 'inclusive' => true]], 'fields' => 'ids'];
    $total_keluar = (new WP_Query($args_keluar))->found_posts;
    
    // Chart
    $chart_mode = $_GET['chart'] ?? 'year';
    $chart_labels = []; $data_masuk = []; $data_keluar = [];
    if ($chart_mode === 'year') {
        for ($i = 1; $i <= 12; $i++) {
            $chart_labels[] = date('M', mktime(0,0,0,$i,1));
            $data_masuk[] = (new WP_Query(['post_type' => 'barang-masuk', 'date_query' => [['year' => date('Y'), 'month' => $i]], 'fields' => 'ids']))->found_posts;
            $data_keluar[] = (new WP_Query(['post_type' => 'barang-keluar', 'date_query' => [['year' => date('Y'), 'month' => $i]], 'fields' => 'ids']))->found_posts;
        }
    } else {
        $total_hari = date('t');
        for ($i = 1; $i <= $total_hari; $i++) {
            $chart_labels[] = $i;
            $data_masuk[] = (new WP_Query(['post_type' => 'barang-masuk', 'date_query' => [['year' => date('Y'), 'month' => date('m'), 'day' => $i]], 'fields' => 'ids']))->found_posts;
            $data_keluar[] = (new WP_Query(['post_type' => 'barang-keluar', 'date_query' => [['year' => date('Y'), 'month' => date('m'), 'day' => $i]], 'fields' => 'ids']))->found_posts;
        }
    }
    
    // Expired
    $expired = new WP_Query([
        'post_type' => 'barang-masuk', 'posts_per_page' => 8,
        'meta_query' => [['key' => 'kadaluarsa', 'value' => [date('Y-m-d'), date('Y-m-d', strtotime('+30 days'))], 'compare' => 'BETWEEN', 'type' => 'DATE']],
        'meta_key' => 'kadaluarsa', 'orderby' => 'meta_value', 'order' => 'ASC'
    ]);
    
    // Activities
    $aktivitas = [];
    $q_masuk = new WP_Query(['post_type' => 'barang-masuk', 'posts_per_page' => 10]);
    while ($q_masuk->have_posts()) { $q_masuk->the_post();
        $pid = get_post_meta(get_the_ID(), 'produk_id', true);
        $terms = get_the_terms($pid, 'category');
        $aktivitas[] = ['tanggal' => get_the_date('Y-m-d H:i:s'), 'tipe' => 'Masuk', 'kode' => get_post_meta(get_the_ID(), 'kode_barang', true), 'nama' => get_the_title($pid), 'kategori' => ($terms && !is_wp_error($terms)) ? $terms[0]->name : '-', 'jumlah' => get_post_meta(get_the_ID(), 'jumlah_masuk', true)];
    }
    wp_reset_postdata();
    $q_keluar = new WP_Query(['post_type' => 'barang-keluar', 'posts_per_page' => 10]);
    while ($q_keluar->have_posts()) { $q_keluar->the_post();
        $pid = get_post_meta(get_the_ID(), 'produk_id', true);
        $terms = get_the_terms($pid, 'category');
        $aktivitas[] = ['tanggal' => get_the_date('Y-m-d H:i:s'), 'tipe' => 'Keluar', 'kode' => get_post_meta(get_the_ID(), 'kode_barang', true), 'nama' => get_the_title($pid), 'kategori' => ($terms && !is_wp_error($terms)) ? $terms[0]->name : '-', 'jumlah' => get_post_meta(get_the_ID(), 'jumlah_keluar', true)];
    }
    wp_reset_postdata();
    usort($aktivitas, fn($a,$b) => strtotime($b['tanggal']) - strtotime($a['tanggal']));
    $aktivitas = array_slice($aktivitas, 0, 10);
    
    ob_start();
    ?>
    <div style="padding: 24px;">
        <header class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Selamat Datang, <?php echo $is_admin ? 'Admin' : ($is_staff ? 'Staff' : 'User'); ?>!</h1>
            <p class="text-gray-500 mt-1">Pantau stok barang secara real-time.</p>
        </header>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
            <a href="<?php echo home_url('/stok-barang'); ?>" class="no-underline">
                <div class="bg-white p-6 rounded-xl shadow-lg border-b-4 border-desa-primary">
                    <div class="flex items-center"><p class="text-sm font-medium text-gray-500">Total Produk</p><span class="ml-auto icon w-8 h-8 text-desa-primary" data-lucide="box"></span></div>
                    <p class="text-4xl font-bold text-gray-900 mt-3"><?php echo $total_produk; ?></p>
                    <p class="text-sm text-green-500 mt-1">saat ini</p>
                </div>
            </a>
            <a href="<?php echo home_url('/barang-masuk'); ?>" class="no-underline">
                <div class="bg-white p-6 rounded-xl shadow-lg border-b-4 border-desa-secondary">
                    <div class="flex items-center"><p class="text-sm font-medium text-gray-500">Total Barang Masuk</p><span class="ml-auto icon w-8 h-8 text-desa-secondary" data-lucide="log-in"></span></div>
                    <p class="text-4xl font-bold text-gray-900 mt-3"><?php echo $total_masuk; ?></p>
                    <p class="text-sm text-desa-primary mt-1">bulan ini</p>
                </div>
            </a>
            <a href="<?php echo home_url('/barang-keluar'); ?>" class="no-underline">
                <div class="bg-white p-6 rounded-xl shadow-lg border-b-4 border-red-500">
                    <div class="flex items-center"><p class="text-sm font-medium text-gray-500">Total Barang Keluar</p><span class="ml-auto icon w-8 h-8 text-red-500" data-lucide="log-out"></span></div>
                    <p class="text-4xl font-bold text-gray-900 mt-3"><?php echo $total_keluar; ?></p>
                    <p class="text-sm text-red-500 mt-1">bulan ini</p>
                </div>
            </a>
        </div>
        
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-white p-6 rounded-xl shadow-lg">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-semibold text-gray-800">Grafik Transaksi Barang</h2>
                    <div class="relative">
                        <button id="dropdownLastDaysButton" data-dropdown-toggle="LastDaysdropdown" class="text-sm font-medium text-gray-600 inline-flex items-center border px-3 py-1 rounded-lg">
                            <?php echo ($chart_mode === 'month') ? '1 Bulan' : '1 Tahun'; ?>
                            <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/></svg>
                        </button>
                        <div id="LastDaysdropdown" class="z-10 hidden absolute right-0 bg-white border rounded-lg shadow-lg w-36">
                            <ul><li><a href="?chart=month" class="block px-4 py-2 text-sm hover:bg-gray-100">1 Bulan</a></li><li><a href="?chart=year" class="block px-4 py-2 text-sm hover:bg-gray-100">1 Tahun</a></li></ul>
                        </div>
                    </div>
                </div>
                <div id="column-chart" style="min-height: 320px;"></div>
            </div>
            
            <div class="bg-white p-6 rounded-xl shadow-lg">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Monitoring Barang Kedaluwarsa</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-green-900 text-white"><tr><th class="px-4 py-3">Nama Barang</th><th class="px-4 py-3">Jumlah</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Tgl Exp</th></tr></thead>
                        <tbody>
                            <?php while($expired->have_posts()): $expired->the_post(); 
                                $pid = get_post_meta(get_the_ID(), 'produk_id', true);
                                $jml = get_post_meta(get_the_ID(), 'jumlah_masuk', true);
                                $exp = get_post_meta(get_the_ID(), 'kadaluarsa', true);
                                $nama = $pid ? get_the_title($pid) : '-';
                                $s = $exp ? floor((strtotime($exp) - strtotime(date('Y-m-d'))) / 86400) : null;
                                if ($s === null) { $st = 'Tidak Valid'; $cl = 'bg-gray-100'; }
                                elseif ($s <= 7) { $st = 'Kritis'; $cl = 'bg-red-100'; }
                                elseif ($s <= 14) { $st = 'Hati-Hati'; $cl = 'bg-yellow-100'; }
                                elseif ($s <= 30) { $st = 'Perlu Dipantau'; $cl = 'bg-blue-100'; }
                                else { $st = 'Aman'; $cl = 'bg-green-100'; }
                            ?>
                                <tr class="border-b"><td class="px-4 py-3"><?php echo esc_html($nama); ?></td><td class="px-4 py-3"><?php echo $jml; ?></td><td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs <?php echo $cl; ?>"><?php echo $st; ?></span></td><td class="px-4 py-3"><?php echo $exp ? date('d M Y', strtotime($exp)) : '-'; ?></td></tr>
                            <?php endwhile; wp_reset_postdata(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-xl shadow-lg">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">10 Aktivitas Terakhir</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-green-800 text-white"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Tipe</th><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama Barang</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Jumlah</th></tr></thead>
                    <tbody>
                        <?php foreach($aktivitas as $item): $badge=($item['tipe']==='Masuk')?'bg-green-100':'bg-red-100'; ?>
                            <tr class="border-b"><td class="px-4 py-3"><?php echo date('d M Y', strtotime($item['tanggal'])); ?></td><td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs <?php echo $badge; ?>"><?php echo $item['tipe']; ?></span></td><td class="px-4 py-3"><?php echo esc_html($item['kode']); ?></td><td class="px-4 py-3"><?php echo esc_html($item['nama']); ?></td><td class="px-4 py-3"><?php echo esc_html($item['kategori']); ?></td><td class="px-4 py-3"><?php echo esc_html($item['jumlah']); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
    setTimeout(function() {
        if(typeof ApexCharts !== 'undefined' && document.getElementById('column-chart')) {
            var options = { 
                colors: ['#059669', '#ef4444'], 
                series: [{ name: "Barang Masuk", data: <?php echo json_encode($data_masuk); ?> }, { name: "Barang Keluar", data: <?php echo json_encode($data_keluar); ?> }], 
                chart: { type: "bar", height: 320, toolbar: { show: false } }, 
                plotOptions: { bar: { horizontal: false, columnWidth: "70%", borderRadius: 8 } }, 
                xaxis: { categories: <?php echo json_encode($chart_labels); ?> }, 
                grid: { borderColor: '#e5e7eb' }
            };
            new ApexCharts(document.getElementById('column-chart'), options).render();
        }
    }, 100);
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('wpdesa_dashboard_main', 'wpdesa_dashboard_main_shortcode');
