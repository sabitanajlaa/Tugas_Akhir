<?php

/**
 * satuan
 */
function wpdesa_register_satuan_taxonomy() {

    register_taxonomy('satuan', ['post', 'produk'], [
        'label'             => 'Satuan',
        'hierarchical'      => true,
        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_menu'      => true,
    ]);

}
add_action('init', 'wpdesa_register_satuan_taxonomy', 0);
