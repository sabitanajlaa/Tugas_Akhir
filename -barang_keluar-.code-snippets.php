<?php

/**
 * [barang_keluar]
 */
// ==========================================
// HANDLE BARANG Keluar
// ==========================================
function handle_barang_keluar_action() {

    if (!is_user_logged_in()) return;
	
	register_taxonomy_for_object_type('satuan', 'produk');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    // ================= DELETE =================
    if (isset($_POST['delete_barang_keluar'])) {

        $hapus_id = intval($_POST['delete_barang_keluar']);

		// ambil relasi produk
		$produk_id = get_post_meta($hapus_id, 'produk_id', true);

		// ambil jumlah keluar
		$jumlah_keluar = intval(
			get_post_meta($hapus_id, 'jumlah_keluar', true)
		);

		// ambil stok sekarang
		$stok_sekarang = intval(
			get_post_meta($produk_id, 'stok', true)
		);

		// rollback stok
		$stok_baru = $stok_sekarang + $jumlah_keluar;

		// update stok
		update_post_meta($produk_id, 'stok', $stok_baru);

		// hapus histori
		wp_delete_post($hapus_id, true);

        wp_safe_redirect(remove_query_arg(array('edit')));
        exit;
    }

    // ================= CREATE / UPDATE =================
    if (isset($_POST['submit_barang_keluar'])) {

        $id                = intval($_POST['barang_keluar_id']);
        $tanggal_keluar     = sanitize_text_field($_POST['tanggal_keluar']);
        $kode_barang       = sanitize_text_field($_POST['kode_barang']);
        $jumlah_keluar      = intval($_POST['jumlah_keluar']);

        // ================= CEK PRODUK =================
        $query_produk = new WP_Query(array(
            'post_type'      => 'produk',
            'posts_per_page' => 1,
            'meta_query'     => array(
                array(
                    'key'     => 'kode',
                    'value'   => $kode_barang,
                    'compare' => '='
                )
            )
        ));

        if (!$query_produk->have_posts()) {
            wp_die('Kode barang tidak ditemukan.');
        }

        $query_produk->the_post();

        $produk_id   = get_the_ID();
        $nama_barang = get_the_title();

        wp_reset_postdata();

        // ================= INSERT / UPDATE =================
        if ($id == 0) {

            $post_id = wp_insert_post(array(
                'post_title'  => $nama_barang,
                'post_type'   => 'barang-keluar',
                'post_status' => 'publish'
            ));

        } else {

            $post_id = $id;

            wp_update_post(array(
                'ID'         => $id,
                'post_title' => $nama_barang
            ));
        }

        // ================= UPDATE STOK =================
		$stok_sekarang = intval(get_post_meta($produk_id, 'stok', true));

		if ($id == 0) {

			// tambah barang keluar baru
			if ($stok_sekarang < $jumlah_keluar) {
				wp_die('Stok tidak mencukupi.');
			}

			$stok_baru = $stok_sekarang - $jumlah_keluar;

		} else {

			// ambil jumlah lama sebelum edit
			$jumlah_lama = intval(get_post_meta($post_id, 'jumlah_keluar', true));

			/*
				BALIKIN dulu stok lama
				lalu kurangi jumlah baru
			*/

			$stok_baru = $stok_sekarang + $jumlah_lama - $jumlah_keluar;

			// validasi stok setelah edit
			if ($stok_baru < 0) {
				wp_die('Stok tidak mencukupi.');
			}
		}

		// update stok produk
		update_post_meta($produk_id, 'stok', $stok_baru);

		// ================= SIMPAN META =================
		update_post_meta($post_id, 'tanggal_keluar', $tanggal_keluar);
		update_post_meta($post_id, 'kode_barang', $kode_barang);
		update_post_meta($post_id, 'jumlah_keluar', $jumlah_keluar);
		update_post_meta($post_id, 'produk_id', $produk_id);

        wp_safe_redirect(remove_query_arg(array('edit')));
        exit;
    }
}

add_action('init', 'handle_barang_keluar_action');


// ==========================================
// AJAX CEK PRODUK
// ==========================================
add_action('wp_ajax_cek_produk_barang_keluar', 'cek_produk_barang_keluar_callback');

function cek_produk_barang_keluar_callback() {

    $kode = sanitize_text_field($_POST['kode']);

    $query = new WP_Query(array(
        'post_type'      => 'produk',
        'posts_per_page' => 1,
        'meta_query'     => array(
            array(
                'key'     => 'kode',
                'value'   => $kode,
                'compare' => '='
            )
        )
    ));

    if ($query->have_posts()) {

        $query->the_post();

        $stok = get_post_meta(get_the_ID(), 'stok', true);

        wp_send_json_success(array(
            'nama' => get_the_title(),
            'stok' => $stok
        ));

    } else {

        wp_send_json_error('Barang tidak ditemukan');
    }

    wp_die();
}


// ==========================================
// SHORTCODE BARANG keluar
// [barang_keluar]
// ==========================================
function barang_keluar_shortcode() {

    if (!is_user_logged_in()) {
        return '<p>Harus login</p>';
    }

    // ================= EDIT MODE =================
    $edit = null;

    if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
        $edit = get_post(intval($_GET['edit']));
    }

    // ================= QUERY =================
    $query = new WP_Query(array(
        'post_type'      => 'barang-keluar',
        'posts_per_page' => 10
    ));

    ob_start();
?>

<style>
//     .container {
//         font-family: sans-serif;
//     }

    .barang-keluar-daftar {
        font-family: sans-serif;
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }

    .barang-keluar-title {
        margin-bottom: 20px;
		font-size: 24px;
        color: #2c3e50;
		font-weight: bold;
    }

    // .barang-keluar-form-grid{
    //     display:grid;
    //     grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    //     gap:15px;
    //     margin-bottom:20px;
    // }

    .barang-keluar-daftar input {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 6px;
        box-sizing: border-box;
    }

    .barang-keluar-daftar label {
        display: block;
        margin-bottom: 6px;
        font-weight: 600;
        color: #333;
    }

    .barang-keluar-btn {
        padding: 6px 8px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }

    .barang-keluar-btn-green {
        background: #2ecc71;
        color: white;
    }

    .barang-keluar-btn-blue {
        background: #3498db;
        color: white;
    }

    .barang-keluar-btn-red {
        background: #e74c3c;
        color: white;
    }

    .barang-keluar-alltable {
        font-family: sans-serif;
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        margin-top: 20px;
    }

    .barang-keluar-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 25px;
    }

    .barang-keluar-table th,
    .barang-keluar-table td {
        border: 1px solid #ddd;
        padding: 10px;
        text-align: center;
        vertical-align: middle;
    }

    .barang-keluar-table th {
        background: #14532D;
        color: white;
    }

    .barang-keluar-info-box {
        background: #f5f5f5;
        padding: 12px;
        border-radius: 6px;
        margin: 15px 0;
    }
	
	.modal-overlay{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.5);
    display:flex;
    justify-content:center;
    align-items:center;
    z-index:9999;
	}

	.modal-content{
		background:#fff;
		width:90%;
		max-width:700px;
		border-radius:12px;
		padding:20px;
		position:relative;
		animation:popup .2s ease;
	}

	.close-modal{
// 		margin-top:15px;
		background:#e74c3c;
		color:#fff;
		border:none;
		padding:10px 18px;
		border-radius:6px;
		cursor:pointer;
	}

	@keyframes popup{
		from{
			opacity:0;
			transform:scale(.9);
		}
		to{
			opacity:1;
			transform:scale(1);
		}
	}
	
	.modal-action{
		align-items:center;
		gap:12px;
// 		margin-top:20px;
	}

	.modal-action .barang-keluar-btn,
	.modal-action .close-modal{
		height:30px;
		padding:0 20px;
		font-size:16px;
// 		font-weight:600;
		align-items:center;
		justify-content:center;
		line-height:1;
	}

	.modal-action .barang-keluar-btn{
		background:#2ecc71;
		color:#fff;
		border:none;
	}

	.modal-action .close-modal{
		background:#e74c3c;
		color:#fff;
		border:none;
	}
</style>


    <div class="barang-keluar-daftar">

    <h1 class="barang-keluar-title">Form Barang keluar</h1>
    <hr>

    <form method="post">

        <div class="barang-keluar grid grid-cols-2 gap-4 my-8">

            <!-- Tanggal keluar -->
            <div>
                <input
                    type="hidden"
                    name="barang_keluar_id"
                    value="<?= $edit ? $edit->ID : 0 ?>">
                <label>Tanggal keluar</label>

                <input type="date"
                    name="tanggal_keluar"
                    required
                    value="<?php echo $edit ? get_post_meta($edit->ID, 'tanggal_keluar', true) : ''; ?>">
            </div>

            <!-- Kode Barang -->
            <div>
                <label>Kode Barang</label>

                <div style="display:flex; gap:5px;">

                    <input type="text"
                        id="kode_barang"
                        name="kode_barang"
                        placeholder="Kode Barang"
                        required
                        value="<?php echo $edit ? get_post_meta($edit->ID, 'kode_barang', true) : ''; ?>">

                    <button type="button"
                        id="cek-barang"
                        class="barang-keluar-btn barang-keluar-btn-blue">

                        Cek

                    </button>

                </div>
            </div>

            <!-- Jumlah keluar -->
            <div>
                <label>Jumlah keluar</label>

                <input type="number"
                    name="jumlah_keluar"
                    placeholder="Jumlah keluar"
                    required
                    value="<?php echo $edit ? get_post_meta($edit->ID, 'jumlah_keluar', true) : ''; ?>">
            </div>


        </div>

        <div id="hasil-barang" class="barang-keluar-info-box">
              Belum ada pengecekan barang.
        </div>

        <button class="barang-keluar-btn barang-keluar-btn-green"
            name="submit_barang_keluar">

            <?php echo $edit ? 'Perbaharui' : 'Tambah Barang keluar'; ?>

        </button>

    </form>

    <?php if ($edit): ?>

        <div id="editModal" class="modal-overlay">

            <div class="modal-content">

                <h1 class="barang-keluar-title">Edit Barang keluar</h1>
                <hr>

                <form method="post">

                    <input
                        type="hidden"
                        name="barang_keluar_id"
                        value="<?= $edit->ID ?>">

                    <div class="barang-keluar grid grid-cols-2 gap-4 my-8">

                        <!-- Tanggal keluar -->
                        <div>
                            <input
                                type="hidden"
                                name="barang_keluar_id"
                                value="<?= $edit ? $edit->ID : 0 ?>">
                            <label>Tanggal keluar</label>

                            <input type="date"
                                name="tanggal_keluar"
                                required
                                value="<?php echo $edit ? get_post_meta($edit->ID, 'tanggal_keluar', true) : ''; ?>">
                        </div>

                        <!-- Kode Barang -->
                        <div>
                            <label>Kode Barang</label>

                                <input type="text"
                                    id="kode_barang"
                                    name="kode_barang"
                                    placeholder="Kode Barang"
                                    required
                                    value="<?php echo $edit ? get_post_meta($edit->ID, 'kode_barang', true) : ''; ?>">

                        </div>

                        <!-- Jumlah keluar -->
                        <div>
                            <label>Jumlah keluar</label>

                            <input type="number"
                                name="jumlah_keluar"
                                placeholder="Jumlah keluar"
                                required
                                value="<?php echo $edit ? get_post_meta($edit->ID, 'jumlah_keluar', true) : ''; ?>">
                        </div>


                    </div>
                    <div class="modal-action">

                        <button
                            type="submit"
                            class="barang-keluar-btn barang-keluar-btn-green"
                            name="submit_barang_keluar">

                            Perbaharui

                        </button>

                        <button
                            type="button"
                            class="close-modal"
                            onclick="closeModal()">

                            Batal

                        </button>

                    </div>

                </form>

            </div>

        </div>

    <?php endif; ?>

</div>

<div class="barang-keluar-alltable">
    <table class="barang-keluar-table">

        <thead>

            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Satuan</th>
                <th>Jumlah</th>
                <th>Aksi</th>
            </tr>

        </thead>

        <tbody>

            <?php
            $no = 1;

            while ($query->have_posts()) : $query->the_post(); ?>

                <?php $id = get_the_ID(); ?>

                <tr>
                    <td><?= $no++ ?></td>

                    <td><?php echo get_post_meta($id, 'tanggal_keluar', true); ?></td>

                    <td><?php echo get_post_meta($id, 'kode_barang', true); ?></td>

                    <td><?php echo get_the_title(); ?></td>

                    <?php

                    // ========== SATUAN =============
                    $produk_id = get_post_meta($id, 'produk_id', true);

                    $terms_satuan = get_the_terms($produk_id, 'satuan');

                    $satuan = (!empty($terms_satuan) && !is_wp_error($terms_satuan))
                        ? $terms_satuan[0]->name
                        : '-';

                    // ================= KATEGORI =================
                    $terms_kategori = get_the_terms($produk_id, 'category');

                    $kategori = (!empty($terms_kategori) && !is_wp_error($terms_kategori))
                        ? $terms_kategori[0]->name
                        : '-';
                    ?>
                    <td><?php echo $kategori; ?></td>
                    <td><?php echo $satuan; ?></td>

                    <td><?php echo get_post_meta($id, 'jumlah_keluar', true); ?></td>


                    <td>

                        <div style="display:flex; gap:8px; justify-content:center;">

                            <a href="?edit=<?= $id ?>"
                                class="barang-keluar-btn barang-keluar-btn-blue">

							<i data-lucide="square-pen"
							   class="w-5 h-5 stroke-current">
							</i>
                            </a>

                            <form method="post" style="display:inline;">

                                <input type="hidden"
                                    name="delete_barang_keluar"
                                    value="<?php echo $id; ?>">

                                <button
									type="button"
									class="barang-keluar-btn barang-keluar-btn-red"
									onclick="openDeleteModal(<?= $id ?>)">

							<i data-lucide="trash-2"
							   class="w-5 h-5 stroke-current">
							</i>
								</button>

                            </form>

                        </div>

                    </td>

                </tr>

            <?php endwhile; ?>

        </tbody>

    </table>
</div>

	<div id="deleteModal" class="modal-overlay" style="display:none; text-align:center;">

		<div class="modal-content" style="max-width:400px;">

			<p style="margin: 20px 0; font-weight: bold;">
				Konfirmasi Hapus
		</p>
		
        <p style="margin:20px 0;">
            Yakin ingin menghapus data ini?
        </p>
			<form method="post">

				<input
					type="hidden"
					name="delete_barang_keluar"
					id="delete_id_input">

				<div class="modal-action">

					<button
						type="submit"
						class="barang-keluar-btn barang-keluar-btn-red">

						Ya, Hapus

					</button>

					<button
						type="button"
						class="close-modal"
						onclick="closeDeleteModal()">

						Batal

					</button>

				</div>

			</form>

		</div>

	</div>



<script>
    document.addEventListener("DOMContentLoaded", function() {

        const btnCek = document.getElementById("cek-barang");

        if (btnCek) {

            btnCek.addEventListener("click", function() {

                const kode = document.getElementById("kode_barang").value;

                if (!kode) {
                    alert("keluarkan kode barang");
                    return;
                }

                const formData = new FormData();

                formData.append("action", "cek_produk_barang_keluar");
                formData.append("kode", kode);

                fetch("<?php echo admin_url('admin-ajax.php'); ?>", {
                        method: "POST",
                        body: formData
                    })

                    .then(res => res.json())

                    .then(response => {

                        if (response.success) {

                            document.getElementById("hasil-barang").innerHTML =
                                "Barang ditemukan: <b>" +
                                response.data.nama +
                                "</b><br>Stok saat ini: <b>" +
                                response.data.stok +
                                "</b>";

                        } else {

                            document.getElementById("hasil-barang").innerHTML =
                                "Barang tidak ditemukan";

                        }

                    });

            });

        }

    });
	
	function closeModal(){

		const url = new URL(window.location.href); 

		url.searchParams.delete('edit');

		window.location.href = url.pathname;
	}
	
	function openDeleteModal(id){

		const modal = document.getElementById('deleteModal');

		document.getElementById('delete_id_input').value = id;

		modal.style.display = 'flex';
	}

	function closeDeleteModal(){

		document.getElementById('deleteModal').style.display = 'none';
	}
	
</script>

<?php

    wp_reset_postdata();

    return ob_get_clean();
}

add_shortcode('barang_keluar', 'barang_keluar_shortcode');
