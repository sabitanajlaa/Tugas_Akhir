<?php

/**
 * manajemen_pengguna
 */
// ==========================================
// HANDLE CRUD USER
// ==========================================
function handle_manajemen_pengguna_action() {

    if (!is_user_logged_in()) {
        return;
    }
	


    // =========================
    // TAMBAH USER
    // =========================
    if (isset($_POST['tambah_user'])) {

        $username     = sanitize_user($_POST['user_login']);
        $email        = sanitize_email($_POST['user_email']);
        $display_name = sanitize_text_field($_POST['display_name']);
        $password     = $_POST['user_pass'];
        $role         = sanitize_text_field($_POST['roles']);

        $user_id = wp_insert_user([
            'user_login'   => $username,
            'user_email'   => $email,
            'display_name' => $display_name,
            'user_pass'    => $password,
            'role'         => $role,
        ]);

        if (!is_wp_error($user_id)) {
            wp_redirect(add_query_arg('success', 'add', wp_get_referer()));
            exit;
        }
    }

    // =========================
    // EDIT USER
    // =========================
    if (isset($_POST['edit_user'])) {

        $user_id      = intval($_POST['user_id']);
		$username     = sanitize_user($_POST['user_login']);
        $display_name = sanitize_text_field($_POST['display_name']);
        $email        = sanitize_email($_POST['user_email']);
        $role         = sanitize_text_field($_POST['roles']);
        $password     = $_POST['user_pass'];

        $userdata = [
            'ID'           => $user_id,
			'user_login'   => $username,
            'display_name' => $display_name,
            'user_email'   => $email,
            'role'         => $role,
        ];

        // kalau password diisi → update password
        if (!empty($password)) {
            $userdata['user_pass'] = $password;
        }

        wp_update_user($userdata);

        wp_redirect(add_query_arg('success', 'edit', wp_get_referer()));
        exit;
    }

    // =========================
    // HAPUS USER
    // =========================
    if (isset($_POST['hapus_user'])) {

		require_once ABSPATH . 'wp-admin/includes/user.php';

		$user_id = intval($_POST['hapus_user']);

		if (
			$user_id != get_current_user_id()
			&& current_user_can('delete_users')
		) {

			wp_delete_user($user_id);

		}
		wp_safe_redirect(home_url('/dashboard/manajemen-user/'));
exit;
	}
}

add_action('init', 'handle_manajemen_pengguna_action');






function manajemen_pengguna_shortcode() {

    if (!is_user_logged_in()) {
        return '<p>Harus login</p>';
    }

    $users = get_users();
	// ==================
	// 	var_dump($users);
	// ==================

    ob_start();
    ?>
		
		
<style>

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
		
</style>
		

		
	<div class="relative overflow-x-auto bg-white shadow rounded-lg border border-gray-200 p-6">	
		
		<div class="flex">
			<h2 class="text-2xl font-bold text-gray-800 mb-2">Manajemen Pengguna</h2>
			<div class="ml-auto flex justify-between pb-4 mb-2">
				<button id="open-create-modal" class="inline-flex items-center bg-green-600 hover:!bg-green-700 text-white border border-green-600 font-medium leading-5 rounded-sm text-sm px-4 py-2.5 focus:outline-none transition" type="button">
  Tambah Pengguna
</button>
			</div>
		</div>
		
    <table class="w-full text-sm text-left rtl:text-right text-gray-600 rounded-lg border">
        <thead class="bg-green-900 text-sm text-center text-white bg-gray-100 border-b border-gray-200">
            <tr>
                <th scope="col" class="p-4">
                    <div class="flex items-center">
                        <input id="table-checkbox" type="checkbox" value="" class="w-4 h-4 border border-default-medium rounded-xs bg-neutral-secondary-medium focus:ring-2 focus:ring-brand-soft">
                        <label for="table-checkbox" class="sr-only">Table checkbox</label>
                    </div>
                </th>
                <th scope="col" class="px-6 py-3 font-medium">
                    Nama
                </th>
				<th scope="col" class="px-6 py-3 font-medium">
                    Username
                </th>
                <th scope="col" class="px-6 py-3 font-medium">
                    Role
                </th>
                <th scope="col" class="px-6 py-3  font-medium">
                    Aksi
                </th>
            </tr>
        </thead>
        <tbody>

         <?php foreach ($users as $index => $user): ?>

            <tr class="bg-white border-b border-gray-200 hover:bg-gray-50 align-middle">
                <td class="w-4 p-4 align-middle">
                    <div class="flex items-center">
                        <input id="table-checkbox-2" type="checkbox" value="" class="w-4 h-4 border border-default-medium rounded-xs bg-neutral-secondary-medium focus:ring-2 focus:ring-brand-soft">
                        <label for="table-checkbox-2" class="sr-only">Table checkbox</label>
                    </div>
                </td>
                <td class="px-6 py-4 text-heading whitespace-nowrap">
                     <div class="flex items-center">
                                <img class="w-10 h-10 rounded-full" 
                                     src="https://ui-avatars.com/api/?name=<?php echo urlencode($user->display_name); ?>" 
                                     alt="avatar">
                                <div class="ps-3">
                                    <div class="font-semibold">
                                        <?php echo esc_html($user->display_name); ?>
                                    </div>
                                    <div class="text-sm">
                                        <?php echo esc_html($user->user_email); ?>
                                    </div>
                                </div>
                            </div>
                </td>
				<td class="px-6 py-4 text-center align-middle">
                    <?php echo esc_html($user->user_login); ?>
                </td>
                <td class="px-6 py-4 text-center align-middle">
                    <?php echo esc_html(implode(', ', $user->roles)); ?>
                </td>
                <td class="px-6 py-4 align-middle">
					<?php if ($user -> ID != get_current_user_id()): ?>
					<div class="flex items-center justify-center gap-3">
						<a href="#"
						   class="edit-btn barang-masuk-btn barang-masuk-btn-blue"
						   data-user-id="<?php echo $user->ID; ?>"
							data-user-login="<?php echo esc_attr($user->user_login); ?>"
						   data-display-name="<?php echo esc_attr($user->display_name); ?>"
						   data-email="<?php echo esc_attr($user->user_email); ?>"
						   data-role="<?php echo esc_attr($user->roles[0]); ?>">
							<i data-lucide="square-pen"
							   class="w-5 h-5 stroke-current">
							</i>
						</a>
						<a href="#"
						   class="delete-btn barang-masuk-btn barang-masuk-btn-red"
						   data-user-id="<?php echo $user->ID; ?>">

							<i data-lucide="trash-2"
							   class="w-5 h-5 stroke-current">
							</i>

						</a>
					</div>
					<?php endif; ?>
				</td>
            </tr>

         <?php endforeach; ?>
        </tbody>
    </table>
</div>
			 
			 
<div id="popup-modal"
     class="hidden fixed top-0 left-0 right-0 z-50 justify-center items-center w-full h-full bg-black/50">

    <div class="bg-white rounded-lg shadow p-6 w-full max-w-md">

        <h3 class="text-lg font-semibold mb-4">
            Hapus Pengguna?
        </h3>

        <p class="mb-6 text-gray-600">
            Data pengguna akan dihapus permanen.
        </p>

        <form method="POST">

            <input type="hidden"
                   name="hapus_user"
                   id="delete-user-id">

            <div class="flex justify-end gap-3">

                <button type="button"
                        id="close-modal"
                        class="px-4 py-2 border rounded">
                    Batal
                </button>

                <button type="submit"
                        class="px-4 py-2 bg-red-600 text-white rounded">
                    Hapus
                </button>

            </div>

        </form>

    </div>
</div>
			 

<!-- Modal Edit -->


<!-- Modal toggle -->


<!-- Main modal -->
<div id="edit-modal" tabindex="-1" aria-hidden="true" class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative p-4 w-full max-w-md max-h-full">
        <!-- Modal content -->
        <div class="relative bg-white border border-default rounded-xl shadow-sm p-4 md:p-6">
            <!-- Modal header -->
            <div class="flex items-center justify-between border-b border-default pb-4 md:pb-5">
                <h3 class="text-lg font-medium text-heading">
                    Edit Pengguna
                </h3>
                <a href="#" id="close-edit-modal" class="text-body text-sm w-9 h-9 ms-auto inline-flex justify-center items-center hover:text-red-600 transition" data-modal-hide="edit-modal">
                    <i data-lucide="x"
							   class="w-5 h-5 stroke-current" data-modal-hide="edit-modal">
					</i>
                    <span class="sr-only">Close modal</span>
                </a>
            </div>
            <!-- Modal body -->
            <form method="POST">

                <input type="hidden"
                   name="user_id"
                   id="edit-user-id">

                <div class="grid gap-4 grid-cols-2 py-4 md:py-6">
                    <div class="col-span-2">
                        <label for="name" class="block mb-2.5 text-sm font-medium text-heading">Nama</label>
                        <input type="text" name="display_name"  id="edit-display-name" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-xs placeholder:text-body" placeholder="Type product name" required="">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label for="username" class="block mb-2.5 text-sm font-medium text-heading">Username</label>
                        <input type="text" name="user_login" id="edit-user-login" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-xs placeholder:text-body" placeholder="Type username" required="">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label for="category" class="block mb-2.5 text-sm font-medium text-heading">Role</label>
                        <select name="roles" id="edit-role" class="block w-full px-3 py-2.5 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand px-3 py-2.5 shadow-xs placeholder:text-body">
                            <option selected="">Select role</option>
                            <option value="administrator">
                            Administrator
                        </option>

                        <option value="staff">
                            Karyawan
                        </option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label for="email" class="block mb-2.5 text-sm font-medium text-heading">Email</label>
                        <input type="email" name="user_email" id="edit-email" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-xs placeholder:text-body" placeholder="Type email" required="">
                    </div>
                    <div class="col-span-2">
                        <label for="password" class="block mb-2.5 text-sm font-medium text-heading">Password</label>
                        <input type="password" name="user_pass" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-xs placeholder:text-body" placeholder="Type password">
                    </div>
                </div>
                <div class="flex items-center space-x-4 border-t border-default pt-4 md:pt-6">
                    <button type="submit" name="edit_user" class="inline-flex items-center 
               bg-green-600 
               hover:bg-green-700 
               text-white
               border border-green-600
               focus:ring-4 focus:ring-green-300
               shadow-xs font-medium leading-5 
               rounded-base text-sm px-4 py-2.5 
               focus:outline-none transition">
                        Simpan
                    </button>
                    <button id="cancel-edit-modal" type="button" class="text-body bg-neutral-secondary-medium box-border border border-default-medium hover:bg-neutral-tertiary-medium hover:text-heading focus:ring-4 focus:ring-neutral-tertiary shadow-xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-none">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div> 
							
							
<div id="create-modal" tabindex="-1" aria-hidden="true" class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full">
    <div class="relative p-4 w-full max-w-md max-h-full">
        <!-- Modal content -->
        <div class="relative bg-white border border-default rounded-xl shadow-sm p-4 md:p-6">
            <!-- Modal header -->
            <div class="flex items-center justify-between border-b border-default pb-4 md:pb-5">
                <h3 class="text-lg font-medium text-heading">
                    Tambah Pengguna
                </h3>
                <a href="#" id="close-create-modal" class="text-body text-sm w-9 h-9 ms-auto inline-flex justify-center items-center hover:text-red-600 transition" data-modal-hide="create-modal">
                    <i data-lucide="x"
							   class="w-5 h-5 stroke-current" data-modal-hide="create-modal">
					</i>
                    <span class="sr-only">Close modal</span>
                </a>
            </div>
            <!-- Modal body -->
            <form method="POST">

                <div class="grid gap-4 grid-cols-2 py-4 md:py-6">
                    <div class="col-span-2">
                        <label for="name" class="block mb-2.5 text-sm font-medium text-heading">Nama</label>
                        <input type="text" name="display_name" placeholder="Type name" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-xs placeholder:text-body" placeholder="Type product name" required="">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label for="username" class="block mb-2.5 text-sm font-medium text-heading">Username</label>
                        <input type="text" name="user_login" placeholder="Type username" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-xs placeholder:text-body" placeholder="Type username" required="">
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label for="category" class="block mb-2.5 text-sm font-medium text-heading">Role</label>
                        <select name="roles" class="block w-full px-3 py-2.5 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand px-3 py-2.5 shadow-xs placeholder:text-body">
                            <option selected="">Select role</option>
                            <option value="administrator">
                            Administrator
                        </option>

                        <option value="staff">
                            Karyawan
                        </option>
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label for="email" class="block mb-2.5 text-sm font-medium text-heading">Email</label>
                        <input type="email" name="user_email" placeholder="Type email" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-xs placeholder:text-body" placeholder="Type email" required="">
                    </div>
                    <div class="col-span-2">
                        <label for="password" class="block mb-2.5 text-sm font-medium text-heading">Password</label>
                        <input type="password" name="user_pass" placeholder="Type password" class="bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand block w-full px-3 py-2.5 shadow-xs placeholder:text-body" placeholder="Type password">
                    </div>
                </div>
                <div class="flex items-center space-x-4 border-t border-default pt-4 md:pt-6">
                    <button type="submit" name="tambah_user" class="inline-flex items-center 
               bg-green-600 
               hover:bg-green-700 
               text-white
               border border-green-600
               focus:ring-4 focus:ring-green-300
               shadow-xs font-medium leading-5 
               rounded-base text-sm px-4 py-2.5 
               focus:outline-none transition">
                        Simpan
                    </button>
                    <button id="cancel-create-modal" type="button" class="text-body bg-neutral-secondary-medium box-border border border-default-medium hover:bg-neutral-tertiary-medium hover:text-heading focus:ring-4 focus:ring-neutral-tertiary shadow-xs font-medium leading-5 rounded-base text-sm px-4 py-2.5 focus:outline-none">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div> 



   


<script src="https://cdn.jsdelivr.net/npm/flowbite@4.0.1/dist/flowbite.min.js"></script>
<script>
	
	
	const modal = document.getElementById('popup-modal');
	const deleteButtons = document.querySelectorAll('.delete-btn');

	const deleteUserId = document.getElementById('delete-user-id');
	const closeModal = document.getElementById('close-modal');

	deleteButtons.forEach(button => {

		button.addEventListener('click', function(e) {

			e.preventDefault();

			const userId = this.dataset.userId;

			deleteUserId.value = userId;

			modal.classList.remove('hidden');
			modal.classList.add('flex');

		});

	});

	closeModal.addEventListener('click', function() {

		modal.classList.add('hidden');
		modal.classList.remove('flex');

	});
	
	
	const editModal = document.getElementById('edit-modal');

	const editButtons = document.querySelectorAll('.edit-btn');

	const closeEditModal = document.getElementById('close-edit-modal');
	const cancelEditModal = document.getElementById('cancel-edit-modal');

	const editUserId = document.getElementById('edit-user-id');
	const editUserLogin = document.getElementById('edit-user-login');
	const editDisplayName = document.getElementById('edit-display-name');
	const editEmail = document.getElementById('edit-email');
	const editRole = document.getElementById('edit-role');

	editButtons.forEach(button => {

		button.addEventListener('click', function(e) {

			e.preventDefault();

			// ambil data dari tombol
			const userId = this.dataset.userId;
			const userLogin = this.dataset.userLogin;
			const displayName = this.dataset.displayName;
			const email = this.dataset.email;
			const role = this.dataset.role;

			// isi form modal
			editUserId.value = userId;
			editUserLogin.value = userLogin;
			editDisplayName.value = displayName;
			editEmail.value = email;
			editRole.value = role;

			// tampilkan modal
			editModal.classList.remove('hidden');
			editModal.classList.add('flex');

		});

	});

	function closeEdit() {

		editModal.classList.add('hidden');
		editModal.classList.remove('flex');

	}

	closeEditModal.addEventListener('click', closeEdit);
	cancelEditModal.addEventListener('click', closeEdit);
	
	
	const createModal = document.getElementById('create-modal');

	const openCreateModal = document.getElementById('open-create-modal');

	const closeCreateModal = document.getElementById('close-create-modal');

	const cancelCreateModal = document.getElementById('cancel-create-modal');


	// OPEN MODAL
	openCreateModal.addEventListener('click', function() {

		createModal.classList.remove('hidden');
		createModal.classList.add('flex');

	});


	// CLOSE MODAL
	function closeCreateUserModal() {

		createModal.classList.add('hidden');
		createModal.classList.remove('flex');

	}

	closeCreateModal.addEventListener('click', function(e) {

		e.preventDefault();

		closeCreateUserModal();

	});

	cancelCreateModal.addEventListener('click', function() {

		closeCreateUserModal();

	});
			 
</script>					
	
    <?php
    return ob_get_clean();
}

add_shortcode('manajemen_pengguna', 'manajemen_pengguna_shortcode');
