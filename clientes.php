<?php
require_once 'includes/db.php';

// Handle Add/Edit Client
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_borrower'])) {
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $doc = $_POST['document_id'];
        $address = $_POST['address'];
        query("INSERT INTO borrowers (name, phone, address, document_id) VALUES (?, ?, ?, ?)", [$name, $phone, $address, $doc]);
    } elseif (isset($_POST['edit_borrower'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $doc = $_POST['document_id'];
        $address = $_POST['address'];
        query("UPDATE borrowers SET name=?, phone=?, address=?, document_id=? WHERE id=?", [$name, $phone, $address, $doc, $id]);
    }
}

// Fetch clients with counts of active loans and total active debt
$borrowers = fetchAll("
    SELECT b.*, 
    (SELECT COUNT(*) FROM loans l WHERE l.borrower_id = b.id AND l.status = 'active') as active_loans_count,
    (SELECT IFNULL(SUM(l.amount), 0) FROM loans l WHERE l.borrower_id = b.id AND l.status = 'active') as active_debt
    FROM borrowers b 
    ORDER BY b.name ASC
");

include 'includes/header.php';
?>

<div class="space-y-6 max-w-lg mx-auto pb-24">
    <!-- Header with Action -->
    <header class="flex items-center justify-between px-1">
        <div>
            <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">Clientes</h1>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Base de Prestatarios</p>
        </div>
        <?php if(checkPermission('create')): ?>
        <button onclick="openAddModal()" class="bg-emerald-600 text-white p-3 rounded-2xl shadow-xl shadow-emerald-100 ring-4 ring-white active:scale-95 transition-all">
            <i class="fa-solid fa-user-plus text-lg"></i>
        </button>
        <?php endif; ?>
    </header>

    <!-- Search Bar -->
    <div class="relative px-1">
        <i class="fa-solid fa-magnifying-glass absolute left-5 top-1/2 -translate-y-1/2 text-slate-300 text-sm"></i>
        <input type="text" id="clientSearch" placeholder="Nombre, cédula o teléfono..." class="w-full pl-12 h-14 bg-white rounded-2xl border-slate-100 shadow-sm focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm">
    </div>

    <!-- Filter Pills -->
    <div class="flex gap-2 px-1 overflow-x-auto no-scrollbar py-1">
        <button class="flex-none px-5 py-2 rounded-full bg-emerald-600 text-white text-[10px] font-black uppercase tracking-widest shadow-md">Todos</button>
        <button class="flex-none px-5 py-2 rounded-full bg-white text-slate-400 text-[10px] font-black uppercase tracking-widest border border-slate-100">Con Deuda</button>
        <button class="flex-none px-5 py-2 rounded-full bg-white text-slate-400 text-[10px] font-black uppercase tracking-widest border border-slate-100">Al Día</button>
    </div>

    <!-- Clients Grid -->
    <section class="grid gap-4 px-1" id="clientContainer">
        <?php foreach ($borrowers as $b): ?>
        <article class="bg-white rounded-3xl p-5 shadow-xl shadow-slate-100 border border-slate-50 relative overflow-hidden active:scale-[0.98] transition-all">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="h-12 w-12 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400 font-black text-xl border border-slate-100">
                        <?php echo strtoupper(substr($b['name'], 0, 1)); ?>
                    </div>
                    <div>
                        <h2 class="text-base font-black text-slate-800 leading-none"><?php echo $b['name']; ?></h2>
                        <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest mt-1">ID: <?php echo $b['document_id']; ?></p>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[8px] font-black <?php echo $b['active_loans_count'] > 0 ? 'bg-amber-100 text-amber-600' : 'bg-slate-100 text-slate-400'; ?> uppercase tracking-widest">
                        <?php echo $b['active_loans_count'] > 0 ? 'Con Deuda' : 'Sin Deuda'; ?>
                    </span>
                    <p class="text-[9px] text-slate-300 font-bold"><?php echo $b['phone']; ?></p>
                </div>
            </div>

            <!-- Client Stats -->
            <div class="grid grid-cols-2 gap-4 mb-4 pt-4 border-t border-slate-50">
                <div>
                    <p class="text-[8px] text-slate-400 font-bold uppercase tracking-widest mb-1">Deuda Activa</p>
                    <p class="text-sm font-black <?php echo $b['active_debt'] > 0 ? 'text-emerald-700' : 'text-slate-400'; ?>">
                        $<?php echo number_format($b['active_debt'], 2); ?>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-[8px] text-slate-400 font-bold uppercase tracking-widest mb-1">Préstamos</p>
                    <p class="text-sm font-black text-slate-800"><?php echo $b['active_loans_count']; ?> Activos</p>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="flex gap-2">
                <button onclick="window.location.href='loans.php?search=<?php echo urlencode($b['name']); ?>'" class="flex-1 bg-slate-50 text-slate-600 h-10 rounded-xl text-[10px] font-black uppercase transition-all hover:bg-slate-100 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-eye text-slate-300"></i> Ver Préstamos
                </button>
                <?php if(checkPermission('edit')): ?>
                <button onclick='openEditModal(<?php echo json_encode($b); ?>)' class="w-10 h-10 bg-white border border-slate-100 text-slate-300 rounded-xl flex items-center justify-center hover:text-emerald-600 transition-all">
                    <i class="fa-solid fa-pen-to-square"></i>
                </button>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </section>
</div>

<!-- Modal (Mobile Style Sheet) -->
<div id="clientModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-t-[40px] sm:rounded-[40px] p-8 space-y-6 shadow-2xl animate-in slide-in-from-bottom duration-300 overflow-y-auto max-h-[90vh]">
        <div class="flex justify-between items-center">
            <h2 id="modalTitle" class="text-2xl font-black text-slate-800 uppercase tracking-tight">Nuevo Cliente</h2>
            <button onclick="closeModal()" class="p-3 bg-slate-50 rounded-full text-slate-400">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        
        <form method="POST" class="space-y-5">
            <input type="hidden" name="id" id="clientId">
            <input type="hidden" name="add_borrower" id="isAdd" value="1">
            <input type="hidden" name="edit_borrower" id="isEdit" value="0">
            
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Nombre Completo</label>
                <input type="text" name="name" id="clientName" required class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all" placeholder="Ej: Juan Pérez">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Cédula / NIT</label>
                    <input type="text" name="document_id" id="clientDoc" required class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Teléfono</label>
                    <input type="text" name="phone" id="clientPhone" required class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Dirección / Barrio</label>
                <input type="text" name="address" id="clientAddress" class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all" placeholder="Opcional">
            </div>

            <button type="submit" id="submitBtn" class="w-full bg-emerald-600 text-white h-16 rounded-3xl font-black text-sm uppercase tracking-widest shadow-xl shadow-emerald-100 active:scale-95 transition-all mt-4">
                Guardar Cliente
            </button>
        </form>
    </div>
</div>

<script>
    // Search implementation
    document.getElementById('clientSearch').addEventListener('input', function(e) {
        const term = e.target.value.toLowerCase();
        const cards = document.querySelectorAll('#clientContainer article');
        cards.forEach(card => {
            const content = card.textContent.toLowerCase();
            card.style.display = content.includes(term) ? 'block' : 'none';
        });
    });

    function openAddModal() {
        document.getElementById('modalTitle').innerText = 'Nuevo Cliente';
        document.getElementById('clientId').value = '';
        document.getElementById('clientName').value = '';
        document.getElementById('clientDoc').value = '';
        document.getElementById('clientPhone').value = '';
        document.getElementById('clientAddress').value = '';
        document.getElementById('isAdd').value = '1';
        document.getElementById('isEdit').value = '0';
        document.getElementById('submitBtn').innerText = 'Guardar Cliente';
        document.getElementById('clientModal').classList.remove('hidden');
    }

    function openEditModal(client) {
        document.getElementById('modalTitle').innerText = 'Editar Cliente';
        document.getElementById('clientId').value = client.id;
        document.getElementById('clientName').value = client.name;
        document.getElementById('clientDoc').value = client.document_id;
        document.getElementById('clientPhone').value = client.phone;
        document.getElementById('clientAddress').value = client.address;
        document.getElementById('isAdd').value = '0';
        document.getElementById('isEdit').value = '1';
        document.getElementById('submitBtn').innerText = 'Actualizar Cliente';
        document.getElementById('clientModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('clientModal').classList.add('hidden');
    }
</script>

<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<?php include 'includes/footer.php'; ?>
