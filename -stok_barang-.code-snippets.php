<?php

/**
 * [stok_barang]
 */
function stok_handle_produk_action() {

    if (!is_user_logged_in()) return;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    // ================= DELETE =================
    if (isset($_POST['delete_id'])) {

        wp_delete_post(intval($_POST['delete_id']), true);

        wp_safe_redirect(remove_query_arg(['edit']));
        exit;
    }

    // ================= CREATE / UPDATE =================
    if (isset($_POST['submit_produk'])) {

        $id        = intval($_POST['produk_id']);
        $nama      = sanitize_text_field($_POST['nama']);
        $kode = trim(sanitize_text_field($_POST['kode']));
        $satuan    = intval($_POST['satuan']);
        $kategori  = intval($_POST['kategori']);
		
		if (strlen($kode) !== 5) {

			$redirect_url = add_query_arg([
				'kode_status'  => 'error',
				'kode_message' => rawurlencode('Kode harus 5 karakter!')
			], remove_query_arg([
				'kode_status',
				'kode_message'
			]));

			wp_safe_redirect($redirect_url);
			exit;
		}
		
	// ================= CEK KODE UNIK =================
	$cek_kode = new WP_Query([
		'post_type'      => 'produk',
		'posts_per_page' => 1,
		'post__not_in'   => [$id],
		'meta_query'     => [
			[
				'key'     => 'kode',
				'value'   => $kode,
				'compare' => '='
			]
		]
	]);		
			
		
	if ($cek_kode->have_posts()) {

		$redirect_url = add_query_arg([
			'kode_status'  => 'error',
			'kode_message' => rawurlencode('Kode sudah terpakai!')
		], remove_query_arg([
			'kode_status',
			'kode_message'
		]));

		wp_safe_redirect($redirect_url);
		exit;

		} else {

			$kode_message = 'Kode tersedia.';
			$kode_status  = 'success';

			// ================= INSERT / UPDATE =================
			if ($id == 0) {

				$post_id = wp_insert_post([
					'post_title'  => $nama,
					'post_type'   => 'produk',
					'post_status' => 'publish'
				]);

			} else {

				$post_id = $id;

				wp_update_post([
					'ID'         => $id,
					'post_title' => $nama
				]);
			}

			update_post_meta($post_id, 'kode', $kode);

			if ($kategori) {
				wp_set_post_terms($post_id, [$kategori], 'category');
			}

			if ($satuan) {
				wp_set_object_terms($post_id, intval($satuan), 'satuan');
			}

			wp_safe_redirect(remove_query_arg([
				'kode_status',
				'kode_message',
				'edit'
			]));
			exit;
		}
    }
}

add_action('init', 'stok_handle_produk_action');


function stok_barang_shortcode() {

    if (!is_user_logged_in()) {
        return '<p>Harus login</p>';
    }

    register_taxonomy_for_object_type('category', 'produk');
    register_taxonomy_for_object_type('satuan', 'produk');

    // ================= EDIT MODE =================
    $edit = null;
    $edit_kategori = 0;
    $edit_satuan = 0;

    if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {

        $edit = get_post(intval($_GET['edit']));

        $terms_edit = get_the_terms($edit->ID, 'category');

        if (!empty($terms_edit)) {
            $edit_kategori = $terms_edit[0]->term_id;
        }

        $terms_satuan = get_the_terms($edit->ID, 'satuan');

        if (!empty($terms_satuan)) {
            $edit_satuan = $terms_satuan[0]->term_id;
        }
    }

    // ================= KATEGORI =================
    $terms = get_terms([
        'taxonomy'   => 'category',
        'hide_empty' => false
    ]);

    // ================= SATUAN =================
    $satuan_terms = get_terms([
        'taxonomy'   => 'satuan',
        'hide_empty' => false
    ]);

    // ================= DATA =================
	$query = new WP_Query([
		'post_type'      => 'produk',
		'posts_per_page' => 50,
		'meta_key'       => 'kode',
		'orderby'        => 'meta_value',
		'order'          => 'ASC'
	]);

	$kode_message = '';
	$kode_status  = '';

	if (isset($_GET['kode_status'])) {

		$kode_status  = sanitize_text_field($_GET['kode_status']);
		$kode_message = urldecode(
			sanitize_text_field($_GET['kode_message'])
		);
	}
	
    ob_start();
?>

<style>
    .produk-container {
        font-family: sans-serif;
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }

    .produk-title {
        margin-bottom: 20px;
        color: #2c3e50;
    }


    .produk-container input,
    .produk-container select {
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 6px;
        box-sizing: border-box;
    }

    .produk-btn {
        padding: 6px 8px;
        border: none;
        border-radius: 6px;
        margin: 15px 0px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        color: #fff;
    }

    .produk-btn-blue {
        background: #3498db;
    }

    .produk-btn-red {
        background: #e74c3c;
    }

    .produk-btn-green {
        background: #2ecc71;
    }

    .produk-table-container {
        font-family: sans-serif;
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        margin-top: 20px;
    }

    .search {
        margin-bottom: 15px;
    }

    .search input,
    .search select {
        width: 100%;
        padding: 10px;
        height: 45px;
        border: 1px solid #ddd;
        border-radius: 6px;
        box-sizing: border-box;
    }

    .produk-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }

    .produk-table th {
        padding: 14px;
        border: 1px solid #ddd;
        text-align: center;
        vertical-align: middle;
    }

    .produk-table td {
        padding: 2px;
        border: 1px solid #ddd;
        text-align: center;
        vertical-align: middle;
    }

    .produk-table th {
        background: #14532D;
        color: white;
        font-weight: 600;
    }

    .produk-table tbody tr:hover {
        background: #f9f9f9;
        transition: 0.2s;
    }

    .produk-badge {
        padding: 4px 8px;
        color: white;
        border-radius: 4px;
    }
	.kode-info-box{
		padding:12px;
		border-radius:6px;
		margin-top:15px;
	}

	.kode-info-box.error{
		background:#fdecea;
		color:#e74c3c;
		border:1px solid #e74c3c;
	}

	.kode-info-box.success{
		background:#eafaf1;
		color:#2ecc71;
		border:1px solid #2ecc71;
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

	.modal-action .produk-btn,
	.modal-action .close-modal{
		height:30px;
		padding:0 20px;
		font-size:16px;
// 		font-weight:600;
		align-items:center;
		justify-content:center;
		line-height:1;
	}

	.modal-action .produk-btn{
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

<div class="produk-container">

    <h2 class="text-xl produk-title font-bold mb-2">Manajemen Produk</h2>

    <!-- FORM -->
    <form method="post" class="produk-form">

        <div class="produk grid grid-cols-2 gap-4">

            <input type="hidden"
                name="produk_id"
                value="<?= $edit ? $edit->ID : 0 ?>">

            <!-- Nama Barang -->
            <div>
                <input type="text"
                    name="nama"
                    placeholder="Nama Barang"
                    required
                    value="<?= $edit ? $edit->post_title : '' ?>">
            </div>

            <!-- Kode Barang -->
            <div>
                <input type="text"
                    name="kode"
                    placeholder="Kode Barang"
                    maxlength="5"
                    oninput="this.value = this.value.toUpperCase()"
                    required
                    value="<?= $edit ? get_post_meta($edit->ID, 'kode', true) : '' ?>">
            </div>

            <!-- Kategori -->
            <div>
                <select name="kategori">

                    <option value="">Pilih Kategori</option>

                    <?php foreach ($terms as $term): ?>

                        <option value="<?= $term->term_id ?>"
                            <?= $edit_kategori == $term->term_id ? 'selected' : '' ?>>

                            <?= $term->name ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <!-- Satuan -->
            <div>
                <select name="satuan">

                    <option value="">Pilih Satuan</option>

                    <?php foreach ($satuan_terms as $satuan_item): ?>

                        <option value="<?= $satuan_item->term_id ?>"
                            <?= $edit_satuan == $satuan_item->term_id ? 'selected' : '' ?>>

                            <?= $satuan_item->name ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>


        </div>
        <?php if ($kode_message): ?>

            <div id="kode-info"
                class="kode-info-box <?= $kode_status ?>">

                <?= $kode_message ?>

            </div>

        <?php endif; ?>


        <button class="produk-btn produk-btn-green"
            name="submit_produk">

            <?= $edit ? 'Perbaharui' : 'Tambah' ?>

        </button>

    </form>
    <?php if ($edit): ?>

        <div id="editModal" class="modal-overlay">

            <div class="modal-content">

                <h1 class="produk-title">Edit Produk</h1>
                <hr>

                <form method="post">

                    <input
                        type="hidden"
                        name="produk_id"
                        value="<?= $edit->ID ?>">

                    <div class="produk grid grid-cols-2 gap-4 my-8">

                        <input type="hidden"
                            name="produk_id"
                            value="<?= $edit ? $edit->ID : 0 ?>">

                        <!-- Nama Barang -->
                        <div>
                            <input type="text"
                                name="nama"
                                placeholder="Nama Barang"
                                required
                                value="<?= $edit ? $edit->post_title : '' ?>">
                        </div>

                        <!-- Kode Barang -->
                        <div>
                            <input type="text"
                                name="kode"
                                placeholder="Kode Barang"
                                maxlength="5"
                                oninput="this.value = this.value.toUpperCase()"
                                required
                                value="<?= $edit ? get_post_meta($edit->ID, 'kode', true) : '' ?>">
                        </div>

                        <!-- Kategori -->
                        <div>
                            <select name="kategori">

                                <option value="">Pilih Kategori</option>

                                <?php foreach ($terms as $term): ?>

                                    <option value="<?= $term->term_id ?>"
                                        <?= $edit_kategori == $term->term_id ? 'selected' : '' ?>>

                                        <?= $term->name ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <!-- Satuan -->
                        <div>
                            <select name="satuan">

                                <option value="">Pilih Satuan</option>

                                <?php foreach ($satuan_terms as $satuan_item): ?>

                                    <option value="<?= $satuan_item->term_id ?>"
                                        <?= $edit_satuan == $satuan_item->term_id ? 'selected' : '' ?>>

                                        <?= $satuan_item->name ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>


                    </div>


                    <div class="modal-action">

                        <button
                            type="submit"
                            class="produk-btn produk-btn-green"
                            name="submit_produk">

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

<div class="produk-table-container">
    <!-- FILTER -->
    <div class="search grid grid-cols-2 gap-4">
        <div>
            <input type="text"
                id="search"
                placeholder="Cari..."
                onkeyup="filterData()">
        </div>
        <div>
            <select id="filterKategori"
                onchange="filterData()">

                <option value="">Semua Kategori</option>

                <?php foreach ($terms as $term): ?>

                    <option value="<?= strtolower($term->name) ?>">

                        <?= $term->name ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </div>
    </div>

    <!-- TABLE -->
    <table id="tabel" class="produk-table">

        <thead>

            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Satuan</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>

        </thead>

        <tbody>

            <?php
            $no = 1;
            while ($query->have_posts()): $query->the_post();

                $id    = get_the_ID();
                $kode  = get_post_meta($id, 'kode', true);
                $stok  = get_post_meta($id, 'stok', true);

                $terms_satuan = wp_get_post_terms($id, 'satuan');

                $satuan = (!empty($terms_satuan) && !is_wp_error($terms_satuan))
                    ? $terms_satuan[0]->name
                    : '-';

                $terms_post = get_the_terms($id, 'category');

                $kategori = (!empty($terms_post))
                    ? $terms_post[0]->name
                    : '-';

                $status = ($stok > 10)
                    ? 'Tersedia'
                    : 'Menipis';

            ?>

                <tr>
                    <td><?= $no++ ?></td>

                    <td><?= $kode ?></td>

                    <td><?= get_the_title() ?></td>

                    <td><?= $kategori ?></td>

                    <td><?= $satuan ?></td>

                    <td><?= $stok ?></td>

                    <td>

                        <span class="produk-badge"
                            style="background:<?= $stok > 10 ? 'green' : 'red' ?>">

                            <?= $status ?>

                        </span>

                    </td>

                    <td>

                        <div style="display:flex; gap:8px; justify-content:center;">

                            <a href="?edit=<?= $id ?>"
                                class="produk-btn produk-btn-blue">
                                <i data-lucide="square-pen"
									   class="w-5 h-5 stroke-current">
									</i>

                            </a>

                            <form method="post" style="display:inline;">

                                <input type="hidden"
                                    name="delete_id"
                                    value="<?= $id ?>">

                                <button
									type="button"
									class="produk-btn produk-btn-red"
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
				
<!-- MODAL HAPUS -->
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
                name="delete_id"
                id="delete_id_input">

            <div class="modal-action">

                <button
                    type="submit"
                    class="produk-btn produk-btn-red">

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
    function filterData() {

        let search = document
            .getElementById("search")
            .value
            .toLowerCase();

        let kategori = document
            .getElementById("filterKategori")
            .value;

        let rows = document.querySelectorAll("#tabel tbody tr");

        rows.forEach(row => {

            let text = row.innerText.toLowerCase();

            row.style.display =
                text.includes(search) &&
                text.includes(kategori) ?
                "" :
                "none";
        });
    }

    // HAPUS PARAMETER URL SETELAH ALERT MUNCUL
	document.addEventListener("DOMContentLoaded", function () {

		const url = new URL(window.location.href);

		if (url.searchParams.has('kode_status')) {

			// hapus query param dari URL
			window.history.replaceState(
				{},
				document.title,
				url.pathname
			);

			// hapus alert setelah 2 detik
			setTimeout(() => {

				const infoBox = document.getElementById('kode-info');

				if (infoBox) {
					infoBox.remove();
				}

			}, 2000);
		}

	});
	
	function openDeleteModal(id){

		const modal = document.getElementById('deleteModal');

		document.getElementById('delete_id_input').value = id;

		modal.style.display = 'flex';
	}

	function closeDeleteModal(){

		document.getElementById('deleteModal').style.display = 'none';
	}
	
	function closeModal(){

		const url = new URL(window.location.href);

		url.searchParams.delete('edit');

		window.location.href = url.pathname;
	}
	
</script>
<?php

    wp_reset_postdata();

    return ob_get_clean();
}

add_shortcode('stok_barang', 'stok_barang_shortcode');
