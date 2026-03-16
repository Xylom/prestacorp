<?php
require_once 'includes/db.php';
include 'includes/header.php';

// Fetch all loans with borrower name and total investors
$loans = fetchAll("
    SELECT l.*, b.name as borrower_name, b.document_id,
    (SELECT COUNT(*) FROM loan_funding WHERE loan_id = l.id) as investor_count,
    (SELECT SUM(amount) FROM payments WHERE loan_id = l.id AND type = 'interest') as interest_paid
    FROM loans l
    JOIN borrowers b ON l.borrower_id = b.id
    ORDER BY l.start_date DESC
");

$today_day = (int)date('d');
?>

<div class="space-y-6 max-w-lg mx-auto pb-24">
    <!-- Header with Search -->
    <header class="space-y-4 px-1">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">Cartera de Préstamos</h1>
            <?php if(checkPermission('create')): ?>
            <a href="new_loan.php" class="bg-emerald-600 text-white p-2.5 rounded-xl shadow-lg ring-4 ring-white active:scale-95 transition-all">
                <i class="fa-solid fa-plus font-bold"></i>
            </a>
            <?php endif; ?>
        </div>

        <!-- Modern Search Bar -->
        <div class="relative">
            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 text-sm"></i>
            <input type="text" id="loanSearch" placeholder="Buscar por cliente o ID..." class="w-full pl-11 h-12 bg-white rounded-2xl border-slate-100 shadow-sm focus:ring-emerald-600 focus:border-emerald-600 font-bold text-sm transition-all">
        </div>

        <!-- Filter Tabs -->
        <div class="flex gap-2 overflow-x-auto no-scrollbar py-1">
            <button class="flex-none px-5 py-2 rounded-full bg-emerald-600 text-white text-[10px] font-black uppercase tracking-widest shadow-md shadow-emerald-100 transition-all">Todos</button>
            <button class="flex-none px-5 py-2 rounded-full bg-white text-slate-400 text-[10px] font-black uppercase tracking-widest border border-slate-100 hover:bg-slate-50 transition-all">Activos</button>
            <button class="flex-none px-5 py-2 rounded-full bg-white text-slate-400 text-[10px] font-black uppercase tracking-widest border border-slate-100 hover:bg-slate-50 transition-all">Vencidos</button>
            <button class="flex-none px-5 py-2 rounded-full bg-white text-slate-400 text-[10px] font-black uppercase tracking-widest border border-slate-100 hover:bg-slate-50 transition-all">Pagados</button>
        </div>
    </header>

    <!-- Loans List -->
    <div class="grid gap-4 px-1" id="loansContainer">
        <?php if (empty($loans)): ?>
            <div class="bg-white p-12 rounded-[40px] text-center border-2 border-dashed border-slate-100">
                <i class="fa-solid fa-folder-open text-slate-200 text-5xl mb-4"></i>
                <p class="text-slate-400 font-bold text-sm italic">No hay préstamos registrados aun.</p>
                <a href="new_loan.php" class="text-emerald-600 font-black text-xs uppercase underline mt-4 inline-block">Crea el primero ahora</a>
            </div>
        <?php endif; ?>

        <?php foreach ($loans as $l): 
            // Calculate progress to next payment
            $p_day = (int)($l['payment_day'] ?? 1);
            $progress = 0;
            $is_late = false;
            
            if ($today_day < $p_day) {
                $progress = ($today_day / $p_day) * 100;
            } else if ($today_day == $p_day) {
                $progress = 100;
            } else {
                $progress = 100;
                $is_late = true;
            }
        ?>
        <article class="bg-white rounded-3xl p-5 shadow-xl shadow-slate-100 border border-slate-50 relative overflow-hidden active:scale-[0.98] transition-all">
            <!-- Header: Borrower & Status -->
            <div class="flex items-start justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600">
                        <i class="fa-solid fa-user text-sm"></i>
                    </div>
                    <div>
                        <h4 class="text-slate-800 font-black text-sm"><?php echo $l['borrower_name']; ?></h4>
                        <p class="text-slate-400 text-[9px] font-bold uppercase tracking-widest">ID: <?php echo $l['document_id']; ?></p>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1.5">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[8px] font-black <?php echo $l['status'] == 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'; ?> uppercase tracking-widest">
                        <?php echo $l['status']; ?>
                    </span>
                    <?php if(checkPermission('collect')): ?>
                    <a href="new_payment.php?loan_id=<?php echo $l['id']; ?>" class="bg-emerald-600 text-white px-2 py-1 rounded-lg text-[8px] font-black uppercase flex items-center gap-1 shadow-sm shadow-emerald-100">
                        <i class="fa-solid fa-money-bill-transfer"></i> Cobrar
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Main Amounts -->
            <div class="grid grid-cols-2 gap-4 mb-5">
                <div>
                    <p class="text-slate-400 text-[8px] font-black uppercase tracking-widest mb-1">Monto Principal</p>
                    <p class="text-slate-800 text-base font-black">$<?php echo number_format($l['amount'], 2); ?></p>
                </div>
                <div class="text-right">
                    <p class="text-slate-400 text-[8px] font-black uppercase tracking-widest mb-1">Interés Mensual</p>
                    <p class="text-emerald-600 text-base font-black">$<?php echo number_format(($l['amount'] * $l['interest_rate'] / 100), 2); ?> <span class="text-[9px] text-slate-300 font-bold">(<?php echo $l['interest_rate']; ?>%)</span></p>
                </div>
            </div>

            <!-- Progress to next payment -->
            <div class="space-y-2">
                <div class="flex justify-between items-end">
                    <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Ciclo de Cobro</span>
                    <span class="text-[9px] font-black <?php echo $is_late ? 'text-red-500' : 'text-emerald-600'; ?> uppercase">
                        <?php echo $is_late ? 'Atrasado' : round($progress) . '% progreso'; ?>
                    </span>
                </div>
                <div class="h-2 w-full bg-slate-50 rounded-full overflow-hidden border border-slate-100">
                    <div class="h-full <?php echo $is_late ? 'bg-red-500' : 'bg-emerald-600'; ?> rounded-full transition-all duration-500" style="width: <?php echo $progress; ?>%"></div>
                </div>
                <div class="flex justify-between items-center text-[8px] font-black text-slate-300 uppercase tracking-tighter">
                    <span>Inició: <?php echo date('d/m/y', strtotime($l['start_date'])); ?></span>
                    <div class="flex items-center gap-2">
                        <a href="loan_details.php?id=<?php echo $l['id']; ?>" class="text-emerald-600 hover:underline">Ver Detalles <i class="fa-solid fa-chevron-right ml-0.5"></i></a>
                        <?php if(checkPermission('edit')): ?>
                        <a href="edit_loan.php?id=<?php echo $l['id']; ?>" class="text-slate-300 hover:text-slate-600"><i class="fa-solid fa-pen"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</div>

<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<script>
    // Simple Search Filter
    document.getElementById('loanSearch').addEventListener('input', function(e) {
        const term = e.target.value.toLowerCase();
        const cards = document.querySelectorAll('#loansContainer article');
        
        cards.forEach(card => {
            const text = card.innerText.toLowerCase();
            card.style.display = text.includes(term) ? 'block' : 'none';
        });
    });
</script>

<?php include 'includes/footer.php'; ?>
