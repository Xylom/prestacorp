<?php
require_once 'includes/db.php';
include 'includes/header.php';

// Stats logic
try {
    // Total Active Loans Count
    $res = fetchOne("SELECT COUNT(*) as count FROM loans WHERE LOWER(status) = 'active'");
    $active_loans_count = $res ? $res['count'] : 0;

    // Total Principal
    $res = fetchOne("SELECT SUM(amount) as total FROM loans WHERE LOWER(status) = 'active'");
    $total_principal = ($res && isset($res['total'])) ? $res['total'] : 0;
    
    // Calculate estimated monthly interest
    $res = fetchOne("SELECT SUM(amount * (interest_rate / 100)) as total FROM loans WHERE LOWER(status) = 'active'");
    $monthly_interest = ($res && isset($res['total'])) ? $res['total'] : 0;
    
    $total_investors = fetchOne("SELECT COUNT(*) as count FROM investors")['count'] ?? 0;
    
    // Recent loans (Restored)
    $recent_loans = fetchAll("
        SELECT l.*, b.name as client_name
        FROM loans l
        JOIN borrowers b ON l.borrower_id = b.id
        ORDER BY l.id DESC
        LIMIT 4
    ");
    // Upcoming collections (next 7 days based on payment_day)
    $current_day = (int)date('d');
    $upcoming_collections = [];
    
    try {
        $upcoming_collections = fetchAll("
            SELECT l.*, b.name as client_name, (l.amount * (l.interest_rate / 100)) as interest_amount
            FROM loans l
            JOIN borrowers b ON l.borrower_id = b.id
            WHERE LOWER(l.status) = 'active'
            AND (
                (l.payment_day >= $current_day AND l.payment_day <= ($current_day + 7))
                OR 
                ($current_day + 7 > 28 AND l.payment_day <= (($current_day + 7) % 28))
            )
            ORDER BY l.payment_day ASC
            LIMIT 3
        ");
    } catch (Exception $e_col) {
        $upcoming_collections = [];
    }
} catch (Exception $e) {
    $active_loans_count = 0;
    $total_principal = 0;
    $monthly_interest = 0;
    $total_investors = 0;
    $recent_loans = [];
    $upcoming_collections = [];
}
?>

<div class="space-y-6 max-w-lg mx-auto">
    <!-- Header Summary -->
    <section class="space-y-4">
        <!-- Total Active Capital -->
        <div class="bg-emerald-600 rounded-3xl p-6 text-white shadow-xl shadow-emerald-100 relative overflow-hidden">
            <div class="relative z-10">
                <p class="text-emerald-100 text-xs font-bold uppercase tracking-widest opacity-80">Capital Activo Total</p>
                <h2 class="text-3xl font-black mt-1">$<?php echo number_format($total_principal, 2); ?></h2>
                <div class="flex items-center mt-4 text-[10px] font-bold bg-emerald-500/30 w-fit px-3 py-1 rounded-full uppercase tracking-tight">
                    <i class="fa-solid fa-chart-line mr-1"></i>
                    <?php echo $active_loans_count; ?> Préstamos Activos
                </div>
            </div>
            <div class="absolute -right-8 -bottom-8 opacity-10">
                <i class="fa-solid fa-vault text-[150px]"></i>
            </div>
        </div>

        <!-- Metrics Row -->
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm">
                <div class="bg-emerald-50 w-10 h-10 rounded-2xl flex items-center justify-center mb-3 text-emerald-600">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
                <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">Interés Mensual</p>
                <h3 class="text-lg font-bold text-slate-800">$<?php echo number_format($monthly_interest, 2); ?></h3>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm">
                <div class="bg-indigo-50 w-10 h-10 rounded-2xl flex items-center justify-center mb-3 text-indigo-600">
                    <i class="fa-solid fa-users"></i>
                </div>
                <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">Inversionistas</p>
                <h3 class="text-lg font-bold text-slate-800"><?php echo $total_investors; ?></h3>
            </div>
        </div>
    </section>

    <!-- Quick Actions -->
    <div class="grid grid-cols-<?php echo (checkPermission('create') && checkPermission('collect')) ? '2' : '1'; ?> gap-4">
        <?php if(checkPermission('create')): ?>
        <a href="new_loan.php" class="bg-slate-900 text-white p-4 rounded-2xl flex items-center justify-center gap-3 active:scale-95 transition-all shadow-lg shadow-slate-200">
            <i class="fa-solid fa-plus-circle text-emerald-400"></i>
            <span class="font-bold text-sm">Nuevo Préstamo</span>
        </a>
        <?php endif; ?>
        
        <?php if(checkPermission('collect')): ?>
        <a href="new_payment.php" class="bg-white border-2 border-emerald-600 text-emerald-700 p-4 rounded-2xl flex items-center justify-center gap-3 active:scale-95 transition-all">
            <i class="fa-solid fa-money-bill-transfer"></i>
            <span class="font-bold text-sm">Registrar Cobro</span>
        </a>
        <?php endif; ?>
    </div>

    <!-- Upcoming Collections -->
    <section>
        <div class="flex justify-between items-end mb-4 px-1">
            <div>
                <h2 class="text-base font-black text-slate-800 uppercase tracking-tight">Cobros Próximos</h2>
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Siguientes vencimientos</p>
            </div>
            <a href="loans.php" class="text-xs font-bold text-emerald-600">Ver todo</a>
        </div>
        <div class="space-y-3">
            <?php foreach($upcoming_collections as $col): ?>
            <div class="flex items-center p-4 bg-white rounded-2xl border border-slate-100 shadow-sm">
                <div class="flex-shrink-0 w-10 h-10 rounded-full bg-slate-50 flex items-center justify-center font-black text-slate-400 text-xs">
                    <?php echo strtoupper(substr($col['client_name'], 0, 2)); ?>
                </div>
                <div class="ml-3 flex-grow">
                    <h4 class="text-sm font-bold text-slate-800 leading-none"><?php echo $col['client_name']; ?></h4>
                    <p class="text-[10px] text-slate-400 font-bold mt-1 uppercase">Vence: <?php echo date('d M', strtotime($col['maturity_date'])); ?></p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-black text-emerald-600">$<?php echo number_format($col['interest_amount'], 0); ?></p>
                    <span class="text-[8px] px-2 py-0.5 rounded-full bg-orange-100 text-orange-700 font-black uppercase tracking-widest">Pendiente</span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if(empty($upcoming_collections)): ?>
                <p class="text-center py-4 text-slate-400 text-xs italic">No hay cobros próximos.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Recent Activity -->
    <section class="pb-8">
        <div class="flex justify-between items-end mb-4 px-1">
            <div>
                <h2 class="text-base font-black text-slate-800 uppercase tracking-tight">Actividad Reciente</h2>
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Nuevos contratos</p>
            </div>
        </div>
        <div class="space-y-3">
            <?php foreach ($recent_loans as $loan): ?>
            <a href="loan_details.php?id=<?php echo $loan['id']; ?>" class="block bg-white p-4 rounded-2xl border-l-4 border-emerald-500 shadow-sm active:scale-[0.98] transition-all">
                <div class="flex justify-between items-start mb-2">
                    <div>
                        <h4 class="text-sm font-bold text-slate-800"><?php echo $loan['client_name']; ?></h4>
                        <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest">ID: LN-<?php echo str_pad($loan['id'], 5, '0', STR_PAD_LEFT); ?></p>
                    </div>
                    <div class="text-right">
                        <span class="text-[9px] font-black text-emerald-600 uppercase tracking-tighter"><?php echo strtoupper($loan['status']); ?></span>
                    </div>
                </div>
                <div class="flex justify-between items-center mt-3 pt-3 border-t border-slate-50">
                    <div>
                        <p class="text-[8px] text-slate-400 font-black uppercase tracking-widest">Monto Principal</p>
                        <p class="text-sm font-black text-slate-700">$<?php echo number_format($loan['amount'], 0); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[8px] text-slate-400 font-black uppercase tracking-widest">Interés</p>
                        <p class="text-sm font-black text-emerald-600"><?php echo $loan['interest_rate']; ?>%</p>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php include 'includes/footer.php'; ?>
