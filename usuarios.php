<?php
require_once 'includes/db.php';

// Only admins can access this page
if ($_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Handle Add/Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $can_view = isset($_POST['can_view']) ? 1 : 0;
    $can_create = isset($_POST['can_create']) ? 1 : 0;
    $can_edit = isset($_POST['can_edit']) ? 1 : 0;
    $can_collect = isset($_POST['can_collect']) ? 1 : 0;

    if (isset($_POST['add_user'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        query("INSERT INTO users (name, email, password, role, can_view, can_create, can_edit, can_collect) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", 
              [$name, $email, $password, $role, $can_view, $can_create, $can_edit, $can_collect]);
    } elseif (isset($_POST['edit_user'])) {
        $id = $_POST['id'];
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            query("UPDATE users SET name=?, email=?, password=?, role=?, can_view=?, can_create=?, can_edit=?, can_collect=? WHERE id=?", 
                  [$name, $email, $password, $role, $can_view, $can_create, $can_edit, $can_collect, $id]);
        } else {
            query("UPDATE users SET name=?, email=?, role=?, can_view=?, can_create=?, can_edit=?, can_collect=? WHERE id=?", 
                  [$name, $email, $role, $can_view, $can_create, $can_edit, $can_collect, $id]);
        }
    }
}

$users = fetchAll("SELECT * FROM users ORDER BY role ASC, name ASC");
include 'includes/header.php';
?>

<div class="space-y-6 max-w-lg mx-auto pb-32">
    <!-- Header -->
    <header class="flex items-center justify-between px-1">
        <div>
            <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">Usuarios</h1>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Seguridad y Permisos</p>
        </div>
        <div class="flex gap-2">
            <button class="bg-slate-100 p-3 rounded-2xl text-slate-400">
                <i class="fa-regular fa-bell"></i>
            </button>
        </div>
    </header>

    <!-- Search and Filters -->
    <div class="sticky top-16 z-20 bg-gray-50/95 backdrop-blur-sm -mx-4 px-4 py-4 space-y-4">
        <div class="relative">
            <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-300"></i>
            <input type="text" id="userSearch" placeholder="Buscar usuarios..." class="w-full pl-12 h-14 bg-white rounded-2xl border-slate-100 shadow-sm focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm transition-all">
        </div>
        
        <div class="flex gap-6 overflow-x-auto no-scrollbar border-b border-slate-100 px-1">
            <button class="user-filter active pb-3 border-b-2 border-emerald-600 text-emerald-600 font-black text-[10px] uppercase tracking-widest whitespace-nowrap" data-role="all">Todos</button>
            <button class="user-filter pb-3 border-b-2 border-transparent text-slate-400 font-black text-[10px] uppercase tracking-widest whitespace-nowrap hover:text-emerald-600 transition-colors" data-role="admin">Administradores</button>
            <button class="user-filter pb-3 border-b-2 border-transparent text-slate-400 font-black text-[10px] uppercase tracking-widest whitespace-nowrap hover:text-emerald-600 transition-colors" data-role="agent">Gestores</button>
        </div>
    </div>

    <!-- Users List -->
    <section class="space-y-4" id="usersContainer">
        <?php foreach ($users as $u): ?>
        <div class="user-card bg-white p-5 rounded-[28px] border border-slate-100 shadow-xl shadow-slate-100/50 flex items-center justify-between group active:scale-[0.98] transition-all" data-role="<?php echo $u['role']; ?>">
            <div class="flex items-center gap-4">
                <div class="relative">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-black text-xl border border-emerald-100 uppercase">
                        <?php echo substr($u['name'], 0, 1); ?>
                    </div>
                    <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-white rounded-full"></span>
                </div>
                <div>
                    <h3 class="font-black text-slate-800 text-base leading-tight"><?php echo $u['name']; ?></h3>
                    <p class="text-[10px] text-slate-400 font-bold mb-1"><?php echo $u['email']; ?></p>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-lg text-[8px] font-black uppercase tracking-widest <?php echo $u['role'] === 'admin' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'; ?>">
                            <?php echo $u['role'] === 'admin' ? 'Admin' : 'Gestor'; ?>
                        </span>
                    </div>
                </div>
            </div>
            <button onclick='openEditUserModal(<?php echo json_encode($u); ?>)' class="flex items-center justify-center size-10 rounded-xl bg-slate-50 text-slate-400 hover:bg-emerald-50 hover:text-emerald-600 transition-all border border-slate-100">
                <i class="fa-solid fa-pen-to-square text-sm"></i>
            </button>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- Floating Action Button -->
    <button onclick="openAddUserModal()" class="fixed bottom-28 right-6 flex size-14 items-center justify-center rounded-full bg-emerald-600 text-white shadow-xl shadow-emerald-200 hover:scale-105 active:scale-95 transition-transform z-30 ring-4 ring-white">
        <i class="fa-solid fa-plus text-xl"></i>
    </button>
</div>

<!-- Modal -->
<!-- Modal Updated Design -->
<div id="userModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-t-[40px] sm:rounded-[40px] p-8 space-y-6 shadow-2xl animate-in slide-in-from-bottom duration-300 relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-2 bg-emerald-600"></div>
        <div class="flex justify-between items-center">
            <h2 id="modalTitle" class="text-2xl font-black text-slate-800 uppercase tracking-tight">Nuevo Usuario</h2>
            <button onclick="closeModal()" class="p-2 bg-slate-100 rounded-full text-slate-400">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        
        <form method="POST" class="space-y-4">
            <input type="hidden" name="id" id="userId">
            <input type="hidden" name="add_user" id="isAddUser" value="1">
            <input type="hidden" name="edit_user" id="isEditUser" value="0">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Nombre</label>
                    <input type="text" name="name" id="userName" required class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Rol</label>
                    <select name="role" id="userRole" class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all">
                        <option value="agent">Gestor</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Email</label>
                <input type="email" name="email" id="userEmail" required class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all">
            </div>
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Contraseña <span id="pwdLabel" class="text-[8px] lowercase font-normal">(requerido para nuevos)</span></label>
                <input type="password" name="password" id="userPwd" class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all">
            </div>

            <div class="space-y-3 pt-2">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 pb-2">Permisos de Acceso</p>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-50 bg-slate-50/50 cursor-pointer hover:bg-emerald-50 transition-colors">
                        <input type="checkbox" name="can_view" id="permView" class="w-5 h-5 rounded-lg border-slate-200 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-[10px] font-black text-slate-600 uppercase">Ver Datos</span>
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-50 bg-slate-50/50 cursor-pointer hover:bg-emerald-50 transition-colors">
                        <input type="checkbox" name="can_create" id="permCreate" class="w-5 h-5 rounded-lg border-slate-200 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-[10px] font-black text-slate-600 uppercase">Crear</span>
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-50 bg-slate-50/50 cursor-pointer hover:bg-emerald-50 transition-colors">
                        <input type="checkbox" name="can_edit" id="permEdit" class="w-5 h-5 rounded-lg border-slate-200 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-[10px] font-black text-slate-600 uppercase">Editar</span>
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-50 bg-slate-50/50 cursor-pointer hover:bg-emerald-50 transition-colors">
                        <input type="checkbox" name="can_collect" id="permCollect" class="w-5 h-5 rounded-lg border-slate-200 text-emerald-600 focus:ring-emerald-500">
                        <span class="text-[10px] font-black text-slate-600 uppercase">Cobrar</span>
                    </label>
                </div>
            </div>

            <button type="submit" id="submitBtn" class="w-full bg-emerald-600 text-white h-16 rounded-3xl font-black text-sm uppercase tracking-widest shadow-xl shadow-emerald-100 active:scale-95 transition-all mt-4 border-2 border-white">
                Guardar Usuario
            </button>
        </form>
    </div>
</div>

<script>
    // Search functionality
    document.getElementById('userSearch').oninput = function() {
        const query = this.value.toLowerCase();
        document.querySelectorAll('.user-card').forEach(card => {
            const name = card.querySelector('h3').textContent.toLowerCase();
            const email = card.querySelector('p').textContent.toLowerCase();
            card.style.display = (name.includes(query) || email.includes(query)) ? 'flex' : 'none';
        });
    }

    // Filter funcionality
    document.querySelectorAll('.user-filter').forEach(btn => {
        btn.onclick = function() {
            document.querySelectorAll('.user-filter').forEach(b => {
                b.classList.remove('border-emerald-600', 'text-emerald-600', 'active', 'font-black');
                b.classList.add('border-transparent', 'text-slate-400', 'font-bold');
            });
            this.classList.remove('border-transparent', 'text-slate-400', 'font-bold');
            this.classList.add('border-emerald-600', 'text-emerald-600', 'active', 'font-black');
            
            const role = this.dataset.role;
            document.querySelectorAll('.user-card').forEach(card => {
                if(role === 'all') {
                    card.style.display = 'flex';
                } else {
                    card.style.display = card.dataset.role === role ? 'flex' : 'none';
                }
            });
        }
    });

    function openAddUserModal() {
        document.getElementById('modalTitle').innerText = 'Nuevo Usuario';
        document.getElementById('userId').value = '';
        document.getElementById('userName').value = '';
        document.getElementById('userEmail').value = '';
        document.getElementById('userRole').value = 'agent';
        document.getElementById('userPwd').required = true;
        document.getElementById('pwdLabel').style.display = 'inline';
        
        document.getElementById('permView').checked = true;
        document.getElementById('permCreate').checked = false;
        document.getElementById('permEdit').checked = false;
        document.getElementById('permCollect').checked = false;

        document.getElementById('isAddUser').value = '1';
        document.getElementById('isEditUser').value = '0';
        document.getElementById('submitBtn').innerText = 'Crear Usuario';
        document.getElementById('userModal').classList.remove('hidden');
    }

    function openEditUserModal(user) {
        document.getElementById('modalTitle').innerText = 'Editar Usuario';
        document.getElementById('userId').value = user.id;
        document.getElementById('userName').value = user.name;
        document.getElementById('userEmail').value = user.email;
        document.getElementById('userRole').value = user.role;
        document.getElementById('userPwd').required = false;
        document.getElementById('pwdLabel').style.display = 'none';

        document.getElementById('permView').checked = user.can_view == 1;
        document.getElementById('permCreate').checked = user.can_create == 1;
        document.getElementById('permEdit').checked = user.can_edit == 1;
        document.getElementById('permCollect').checked = user.can_collect == 1;

        document.getElementById('isAddUser').value = '0';
        document.getElementById('isEditUser').value = '1';
        document.getElementById('submitBtn').innerText = 'Actualizar Usuario';
        document.getElementById('userModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('userModal').classList.add('hidden');
    }
</script>

<?php include 'includes/footer.php'; ?>
