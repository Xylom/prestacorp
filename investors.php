<?php
require_once 'includes/db.php';

// Handle Add Investor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_investor'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];

    query("INSERT INTO investors (name, phone, email) VALUES (?, ?, ?)", [$name, $phone, $email]);
}
include 'includes/header.php';

// Fetch investors and their total active capital
$investors = fetchAll("
    SELECT i.*, 
    IFNULL(SUM(lf.amount), 0) as active_capital,
    COUNT(DISTINCT l.id) as loan_count
    FROM investors i
    LEFT JOIN loan_funding lf ON i.id = lf.investor_id
    LEFT JOIN loans l ON lf.loan_id = l.id AND l.status = 'active'
    GROUP BY i.id
");
?>

<div class="space-y-6 max-w-lg mx-auto pb-32">
    <!-- Header Summary -->
    <header class="flex items-center justify-between px-1">
        <div>
            <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">Socios</h1>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Inversionistas de Capital</p>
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
            <input type="text" id="investorSearch" placeholder="Buscar socio..." class="w-full pl-12 h-14 bg-white rounded-2xl border-slate-100 shadow-sm focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm transition-all" value="">
        </div>
        
        <div class="flex gap-3 overflow-x-auto no-scrollbar pb-1">
            <button class="filter-chip active flex h-10 shrink-0 items-center justify-center gap-x-2 rounded-full bg-emerald-600 px-6 transition-all shadow-lg shadow-emerald-100">
                <p class="text-white text-xs font-black uppercase tracking-widest">Todos</p>
            </button>
            <button class="filter-chip flex h-10 shrink-0 items-center justify-center gap-x-2 rounded-full bg-white border border-slate-100 px-6 text-slate-400 hover:text-emerald-600 transition-all">
                <p class="text-xs font-black uppercase tracking-widest">Activos</p>
            </button>
            <button class="filter-chip flex h-10 shrink-0 items-center justify-center gap-x-2 rounded-full bg-white border border-slate-100 px-6 text-slate-400 hover:text-emerald-600 transition-all">
                <p class="text-xs font-black uppercase tracking-widest">Inactivos</p>
            </button>
        </div>
    </div>

    <!-- Investors List -->
    <section class="space-y-4" id="investorsContainer">
        <?php foreach ($investors as $i): ?>
        <div class="investor-card group flex flex-col rounded-3xl border border-slate-100 bg-white shadow-xl shadow-slate-100/50 overflow-hidden active:scale-[0.98] transition-all" data-status="<?php echo $i['active_capital'] > 0 ? 'active' : 'inactive'; ?>">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-5">
                    <div class="size-14 rounded-2xl bg-slate-50 flex items-center justify-center text-xl font-black text-slate-300 border border-slate-100 uppercase">
                        <?php echo substr($i['name'], 0, 1); ?>
                    </div>
                    <div class="flex flex-col">
                        <h3 class="text-slate-800 text-lg font-black leading-tight"><?php echo $i['name']; ?></h3>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[8px] font-black uppercase tracking-widest mt-1 w-fit <?php echo $i['active_capital'] > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400'; ?>">
                            <?php echo $i['active_capital'] > 0 ? 'Activo' : 'Inactivo'; ?>
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-5">
                    <div class="flex flex-col bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <p class="text-slate-400 text-[8px] font-black uppercase tracking-widest mb-1">Capital Total</p>
                        <p class="text-slate-800 text-base font-black">$<?php echo number_format($i['active_capital'], 2); ?></p>
                    </div>
                    <div class="flex flex-col bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <p class="text-slate-400 text-[8px] font-black uppercase tracking-widest mb-1">Préstamos</p>
                        <p class="text-slate-800 text-base font-black"><?php echo $i['loan_count']; ?></p>
                    </div>
                    <div class="flex flex-col col-span-2 bg-emerald-50/50 p-4 rounded-2xl border border-emerald-100/50">
                        <p class="text-emerald-600 text-[8px] font-black uppercase tracking-widest mb-1">ROI Promedio Estimado</p>
                        <p class="text-emerald-700 text-base font-black">14.5% <span class="text-[10px] text-emerald-400 font-bold tracking-tight">(Basado en cartera)</span></p>
                    </div>
                </div>

                <button class="w-full flex items-center justify-center rounded-2xl h-12 px-4 bg-emerald-600 text-white text-xs font-black uppercase tracking-widest shadow-lg shadow-emerald-100 active:scale-95 transition-all">
                    <span>Ver Portafolio</span>
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- Floating Action Button -->
    <button onclick="document.getElementById('addInvestorModal').classList.remove('hidden')" class="fixed bottom-28 right-6 flex size-14 items-center justify-center rounded-full bg-emerald-600 text-white shadow-xl shadow-emerald-200 hover:scale-105 active:scale-95 transition-transform z-30 ring-4 ring-white">
        <i class="fa-solid fa-plus text-xl"></i>
    </button>

    <!-- Modal Nuevo Inversor (Updated Design) -->
    <div id="addInvestorModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-t-[40px] sm:rounded-[40px] p-8 space-y-6 shadow-2xl animate-in slide-in-from-bottom duration-300 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-2 bg-emerald-600"></div>
            <div class="flex justify-between items-center">
                <h2 class="text-2xl font-black text-slate-800 uppercase tracking-tight">Nuevo Socio</h2>
                <button onclick="document.getElementById('addInvestorModal').classList.add('hidden')" class="p-2 bg-slate-100 rounded-full text-slate-400">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-5">
                <input type="hidden" name="add_investor" value="1">
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Nombre Completo</label>
                    <input type="text" name="name" required class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all" placeholder="Ej: Juan Pérez">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Celular de Contacto</label>
                    <input type="text" name="phone" placeholder="+57 ..." class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 px-1">Correo Electrónico</label>
                    <input type="email" name="email" placeholder="socio@prestacorp.com" class="w-full rounded-2xl border-slate-100 bg-slate-50 h-14 px-4 focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm shadow-sm transition-all">
                </div>
                <button type="submit" class="w-full bg-emerald-600 text-white h-16 rounded-3xl font-black text-sm uppercase tracking-widest shadow-xl shadow-emerald-100 active:scale-95 transition-all mt-4 border-2 border-white">
                    Guardar Inversionista
                </button>
            </form>
        </div>
    </div>
</div>

<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<script>
    // Search functionality
    document.getElementById('investorSearch').oninput = function() {
        const query = this.value.toLowerCase();
        document.querySelectorAll('.investor-card').forEach(card => {
            const name = card.querySelector('h3').textContent.toLowerCase();
            card.style.display = name.includes(query) ? 'flex' : 'none';
        });
    }

    // Filter Chips
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.onclick = function() {
            document.querySelectorAll('.filter-chip').forEach(c => {
                c.classList.remove('bg-emerald-600', 'text-white', 'shadow-lg', 'shadow-emerald-100', 'active');
                c.classList.add('bg-white', 'border-slate-100', 'text-slate-400');
            });
            this.classList.remove('bg-white', 'border-slate-100', 'text-slate-400');
            this.classList.add('bg-emerald-600', 'text-white', 'shadow-lg', 'shadow-emerald-100', 'active');
            
            const filter = this.querySelector('p').textContent.toLowerCase();
            document.querySelectorAll('.investor-card').forEach(card => {
                if(filter === 'todos') {
                    card.style.display = 'flex';
                } else if(filter === 'activos') {
                    card.style.display = card.dataset.status === 'active' ? 'flex' : 'none';
                } else {
                    card.style.display = card.dataset.status === 'inactive' ? 'flex' : 'none';
                }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>
