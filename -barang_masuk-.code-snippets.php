<?php

/**
 * [barang_masuk]
 */
// ==========================================
// HANDLE BARANG MASUK
// ==========================================
function handle_barang_masuk_action() {

    if (!is_user_logged_in()) return;
	
	register_taxonomy_for_object_type('satuan', 'produk');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    // ================= DELETE =================
    if (isset($_POST['delete_barang_masuk'])) {

        $hapus_id = intval($_POST['delete_barang_masuk']);

		// ambil relasi produk
		$produk_id = get_post_meta($hapus_id, 'produk_id', true);

		// ambil jumlah masuk
		$jumlah_masuk = intval(
			get_post_meta($hapus_id, 'jumlah_masuk', true)
		);

		// ambil stok sekarang
		$stok_sekarang = intval(
			get_post_meta($produk_id, 'stok', true)
		);

		// rollback stok
		$stok_baru = $stok_sekarang - $jumlah_masuk;

		// update stok
		update_post_meta($produk_id, 'stok', $stok_baru);

		// hapus histori
		wp_delete_post($hapus_id, true);

        wp_safe_redirect(remove_query_arg(array('edit')));
        exit;
    }

    // ================= CREATE / UPDATE =================
    if (isset($_POST['submit_barang_masuk'])) {

        $id                = intval($_POST['barang_masuk_id']);
        $tanggal_masuk     = sanitize_text_field($_POST['tanggal_masuk']);
        $kode_barang       = sanitize_text_field($_POST['kode_barang']);
        $satuan    = intval($_POST['satuan']);
        $jumlah_masuk      = intval($_POST['jumlah_masuk']);
        $kadaluarsa       = sanitize_text_field($_POST['kadaluarsa']);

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
                'post_type'   => 'barang-masuk',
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

			// tambah baru
			$stok_baru = $stok_sekarang + $jumlah_masuk;

		} else {

			// edit data
			$jumlah_lama = intval(get_post_meta($post_id, 'jumlah_masuk', true));

			$stok_baru = $stok_sekarang - $jumlah_lama + $jumlah_masuk;
		}

		// update stok produk
		update_post_meta($produk_id, 'stok', $stok_baru);

		// ================= SIMPAN META =================
		update_post_meta($post_id, 'tanggal_masuk', $tanggal_masuk);
		update_post_meta($post_id, 'kode_barang', $kode_barang);
		update_post_meta($post_id, 'satuan', $satuan);
		update_post_meta($post_id, 'jumlah_masuk', $jumlah_masuk);
		update_post_meta($post_id, 'kadaluarsa', $kadaluarsa);
		update_post_meta($post_id, 'produk_id', $produk_id);

        wp_safe_redirect(remove_query_arg(array('edit')));
        exit;
    }
}

add_action('init', 'handle_barang_masuk_action');


// ==========================================
// AJAX CEK PRODUK
// ==========================================
add_action('wp_ajax_cek_produk_barang_masuk', 'cek_produk_barang_masuk_callback');

function cek_produk_barang_masuk_callback() {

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
// SHORTCODE BARANG MASUK
// [barang_masuk]
// ==========================================
function barang_masuk_shortcode() {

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
        'post_type'      => 'barang-masuk',
        'posts_per_page' => 10
    ));

    ob_start();
?>

<style>
//     .container {
//         font-family: sans-serif;
//     }

    .barang-masuk-daftar {
        font-family: sans-serif;
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }

    .barang-masuk-title {
        margin-bottom: 20px;
		font-size: 24px;
        color: #2c3e50;
		font-weight: bold;
    }

    // .barang-masuk-form-grid{
    //     display:grid;
    //     grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    //     gap:15px;
    //     margin-bottom:20px;
    // }

    .barang-masuk-daftar input {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 6px;
        box-sizing: border-box;
    }

    .barang-masuk-daftar label {
        display: block;
        margin-bottom: 6px;
        font-weight: 600;
        color: #333;
    }

    .barang-masuk-btn {
        padding: 6px 8px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }

    .barang-masuk-btn-green {
        background: #2ecc71;
        color: white;
    }

    .barang-masuk-btn-blue {
        background: #3498db;
        color: white;
    }

    .barang-masuk-btn-red {
        background: #e74c3c;
        color: white;
    }

    .barang-masuk-alltable {
        font-family: sans-serif;
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        margin-top: 20px;
    }

    .barang-masuk-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 25px;
    }

    .barang-masuk-table th,
    .barang-masuk-table td {
        border: 1px solid #ddd;
        padding: 10px;
        text-align: center;
        vertical-align: middle;
    }

    .barang-masuk-table th {
        background: #14532D;
        color: white;
    }

    .barang-masuk-info-box {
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

	.modal-action .barang-masuk-btn,
	.modal-action .close-modal{
		height:30px;
		padding:0 20px;
		font-size:16px;
// 		font-weight:600;
		align-items:center;
		justify-content:center;
		line-height:1;
	}

	.modal-action .barang-masuk-btn{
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

    <div class="barang-masuk-daftar">

		 <h1 class="barang-masuk-title">Form Barang Masuk</h1>
		 <hr>

		 <form method="post">

			 <div class="barang-masuk grid grid-cols-2 gap-4 my-8">

				 <!-- Tanggal Masuk -->
				 <div>
					 <input
						 type="hidden"
						 name="barang_masuk_id"
						 value="<?= $edit ? $edit->ID : 0 ?>">
					 <label>Tanggal Masuk</label>

					 <input type="date"
						 name="tanggal_masuk"
						 required
						 value="<?php echo $edit ? get_post_meta($edit->ID, 'tanggal_masuk', true) :                         ''; ?>">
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
							 value="<?php echo $edit ? get_post_meta($edit->ID, 'kode_barang', true)                             : ''; ?>">

						 <button type="button"
							 id="cek-barang"
							 class="barang-masuk-btn barang-masuk-btn-blue">

							 Cek

						 </button>

					 </div>
				 </div>

				 <!-- Jumlah Masuk -->
				 <div>
					 <label>Jumlah Masuk</label>

					 <input type="number"
						 name="jumlah_masuk"
						 placeholder="Jumlah Masuk"
						 required
						 value="<?php echo $edit ? get_post_meta($edit->ID, 'jumlah_masuk', true) :                             ''; ?>">
				 </div>

				 <!-- Kedaluwarsa -->
				 <div>
					 <label>Kedaluwarsa</label>

					 <input type="date"
						 name="kadaluarsa"
						 value="<?php echo $edit ? get_post_meta($edit->ID, 'kadaluarsa', true) :                             ''; ?>">
				 </div>

			 </div>

			 <div id="hasil-barang" class="barang-masuk-info-box">
				 Belum ada pengecekan barang. 
			 </div>

			 <button class="barang-masuk-btn barang-masuk-btn-green"
				 name="submit_barang_masuk">

				 <?php echo $edit ? 'Perbaharui' : 'Tambah Barang Masuk'; ?>

			 </button>

		 </form>

		 <?php if ($edit): ?>

			<div id="editModal" class="modal-overlay">

				<div class="modal-content">

					<h1 class="barang-masuk-title">Edit Barang Masuk</h1>
					<hr>

					<form method="post">

						<input
							type="hidden"
							name="barang_masuk_id"
							value="<?= $edit->ID ?>">

						<div class="barang-masuk grid grid-cols-2 gap-4 my-8">

							<!-- Tanggal Masuk -->
							<div>
								<label>Tanggal Masuk</label>

								<input
									type="date"
									name="tanggal_masuk"
									required
									value="<?= get_post_meta($edit->ID, 'tanggal_masuk', true); ?>">
							</div>

							<!-- Kode Barang -->
							<div>
								<label>Kode Barang</label>

								<input
									type="text"
									name="kode_barang"
									required
									value="<?= get_post_meta($edit->ID, 'kode_barang', true); ?>">
							</div>

							<!-- Jumlah -->
							<div>
								<label>Jumlah Masuk</label>

								<input
									type="number"
									name="jumlah_masuk"
									required
									value="<?= get_post_meta($edit->ID, 'jumlah_masuk', true); ?>">
							</div>

							<!-- Kadaluarsa -->
							<div>
								<label>Kedaluwarsa</label>

								<input
									type="date"
									name="kadaluarsa"
									value="<?= get_post_meta($edit->ID, 'kadaluarsa', true); ?>">
							</div>

						</div>

						<div class="modal-action">

							<button
								type="submit"
								class="barang-masuk-btn barang-masuk-btn-green"
								name="submit_barang_masuk">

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

    <div class="barang-masuk-alltable">
        <table class="barang-masuk-table">

            <thead>

                <tr>
					<th>No</th>
                    <th>Tanggal</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Jumlah</th>
                    <th>Kedaluwarsa</th>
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

                        <td><?php echo get_post_meta($id, 'tanggal_masuk', true); ?></td>

                        <td><?php echo get_post_meta($id, 'kode_barang', true); ?></td>

                        <td><?php echo get_the_title(); ?></td>

                        <?php

                        // ========== SATUAN =============
                        $produk_id = get_post_meta($id, 'produk_id', true);

                        $terms_satuan = get_the_terms($produk_id, 'satuan');

                        $satuan = (!empty($terms_satuan) && !is_wp_error($terms_satuan))
                            ? $terms_satuan[0]->name
                            : '-';
                        // 	============ KATEGORI ===========
                        // ================= KATEGORI =================
                        $terms_kategori = get_the_terms($produk_id, 'category');

                        $kategori = (!empty($terms_kategori) && !is_wp_error($terms_kategori))
                            ? $terms_kategori[0]->name
                            : '-';
                        ?>
                        <td><?php echo $kategori; ?></td>
                        <td><?php echo $satuan; ?></td>

                        <td><?php echo get_post_meta($id, 'jumlah_masuk', true); ?></td>

                        <td>
							<?php 
								$kadaluarsa = get_post_meta($id, 'kadaluarsa', true);
								echo !empty($kadaluarsa) ? $kadaluarsa : '-';
							?>
						</td>


                        <td>

                            <div style="display:flex; gap:8px; justify-content:center;">

                                <a href="?edit=<?= $id ?>"
                                    class="barang-masuk-btn barang-masuk-btn-blue">
									<i data-lucide="square-pen"
									   class="w-5 h-5 stroke-current">
									</i>
                                </a>

                                <form method="post" style="display:inline;">

                                    <input type="hidden"
                                        name="delete_barang_masuk"
                                        value="<?php echo $id; ?>">

                                    <button
										type="button"
										class="barang-masuk-btn barang-masuk-btn-red"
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
					name="delete_barang_masuk"
					id="delete_id_input">

				<div class="modal-action">

					<button
						type="submit"
						class="barang-masuk-btn barang-masuk-btn-red">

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
                    alert("Masukkan kode barang");
                    return;
                }

                const formData = new FormData();

                formData.append("action", "cek_produk_barang_masuk");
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

add_shortcode('barang_masuk', 'barang_masuk_shortcode');
