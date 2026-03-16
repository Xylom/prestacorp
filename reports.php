<?php
require_once 'includes/db.php';
include 'includes/header.php';

// Reports logic
try {
    // 1. Investor Balances (Total Invested, Total Expected Interest monthly)
    $investor_balances = fetchAll("
        SELECT i.name, 
               SUM(lf.amount) as total_invested,
               SUM(lf.amount * (l.interest_rate / 100)) as monthly_interest
        FROM investors i
        JOIN loan_funding lf ON i.id = lf.investor_id
        JOIN loans l ON lf.loan_id = l.id
        WHERE l.status = 'active'
        GROUP BY i.id
    ");

    // 2. Global Totals
    $totals = fetchOne("
        SELECT SUM(amount) as global_capital,
               SUM(amount * (interest_rate / 100)) as global_interest
        FROM loans
        WHERE status = 'active'
    ");

    // 3. Last 5 Payments (Total revenue)
    $recent_payments = fetchAll("
        SELECT p.*, b.name as client_name
        FROM payments p
        JOIN loans l ON p.loan_id = l.id
        JOIN borrowers b ON l.borrower_id = b.id
        ORDER BY p.payment_date DESC
        LIMIT 5
    ");

} catch (Exception $e) {
    $investor_balances = [];
    $recent_payments = [];
    $totals = ['global_capital' => 0, 'global_interest' => 0];
}
?>

<div class="space-y-6 max-w-lg mx-auto pb-32">
    <!-- Header Summary -->
    <header class="flex items-center justify-between px-1">
        <div>
            <h1 class="text-2xl font-black text-slate-800 uppercase tracking-tight">Balances</h1>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Resumen Financiero Global</p>
        </div>
        <button class="bg-white border border-slate-100 p-3 rounded-2xl text-slate-400 shadow-sm active:scale-95 transition-all" onclick="window.print()">
            <i class="fa-solid fa-print text-sm"></i>
        </button>
    </header>

    <!-- Key Metrics Section -->
    <section class="space-y-4">
        <!-- Main Highlight Card -->
        <div class="bg-emerald-600 rounded-[32px] p-7 text-white shadow-2xl shadow-emerald-100 relative overflow-hidden group">
            <div class="relative z-10 space-y-4">
                <div class="flex justify-between items-start">
                    <p class="text-emerald-100 text-[10px] font-black uppercase tracking-[0.2em] opacity-80">Capital en Circulación</p>
                    <div class="h-10 w-10 bg-white/20 rounded-xl flex items-center justify-center backdrop-blur-md">
                        <i class="fa-solid fa-vault text-white/80"></i>
                    </div>
                </div>
                <div>
                    <h2 class="text-4xl font-black tracking-tighter">$<?php echo number_format($totals['global_capital'], 2); ?></h2>
                    <div class="flex items-center gap-2 mt-4 text-[10px] font-black bg-white/20 w-fit px-3 py-1.5 rounded-full uppercase tracking-widest border border-white/10">
                        <i class="fa-solid fa-chart-line"></i>
                        Crecimiento Saludable
                    </div>
                </div>
            </div>
            <!-- Decorative Icon -->
            <i class="fa-solid fa-hand-holding-dollar absolute -right-8 -bottom-8 text-[180px] text-white/5 rotate-12"></i>
        </div>

        <!-- Secondary Metrics Grid -->
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white p-5 rounded-[24px] border border-slate-50 shadow-xl shadow-slate-100/50">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-6 h-6 rounded-lg bg-emerald-50 flex items-center justify-center text-[10px] text-emerald-600">
                        <i class="fa-solid fa-percentage"></i>
                    </div>
                    <p class="text-slate-400 text-[8px] font-black uppercase tracking-widest leading-none">Renta Mensual</p>
                </div>
                <p class="text-xl font-black text-slate-800 tracking-tight">$<?php echo number_format($totals['global_interest'], 0); ?></p>
                <div class="flex items-center gap-1 mt-2">
                    <span class="text-[9px] font-black text-emerald-500 bg-emerald-50 px-2 py-0.5 rounded-full">+12.1%</span>
                </div>
            </div>
            
            <div class="bg-white p-5 rounded-[24px] border border-slate-50 shadow-xl shadow-slate-100/50">
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-6 h-6 rounded-lg bg-indigo-50 flex items-center justify-center text-[10px] text-indigo-600">
                        <i class="fa-solid fa-calendar-check"></i>
                    </div>
                    <p class="text-slate-400 text-[8px] font-black uppercase tracking-widest leading-none">Rendimiento</p>
                </div>
                <p class="text-xl font-black text-slate-800 tracking-tight">
                    <?php echo $totals['global_capital'] > 0 ? round(($totals['global_interest'] / $totals['global_capital']) * 100, 1) : 0; ?>%
                </p>
                <div class="flex items-center gap-1 mt-2">
                    <span class="text-[9px] font-black text-indigo-500 bg-indigo-50 px-2 py-0.5 rounded-full">Promedio</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Capital Distribution -->
    <section class="bg-white rounded-[32px] p-7 border border-slate-50 shadow-xl shadow-slate-100/50">
        <h2 class="text-sm font-black text-slate-800 uppercase tracking-tight mb-6">Distribución por Socio</h2>
        <div class="space-y-4">
            <?php foreach($investor_balances as $ib): 
                $percentage = ($totals['global_capital'] > 0) ? ($ib['total_invested'] / $totals['global_capital'] * 100) : 0;
            ?>
            <div class="space-y-2">
                <div class="flex justify-between items-end">
                    <div>
                        <p class="text-sm font-black text-slate-800 leading-none"><?php echo $ib['name']; ?></p>
                        <p class="text-[9px] text-slate-400 font-bold uppercase mt-1 tracking-widest">$<?php echo number_format($ib['total_invested'], 0); ?> Invertidos</p>
                    </div>
                    <span class="text-xs font-black text-emerald-600 bg-emerald-50 px-3 py-1 rounded-xl"><?php echo round($percentage, 1); ?>%</span>
                </div>
                <div class="h-2 w-full bg-slate-50 rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-500 rounded-full transition-all duration-1000" style="width: <?php echo $percentage; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Recent Revenue -->
    <section class="space-y-4">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm font-black text-slate-800 uppercase tracking-tight">Últimos Cobros</h2>
            <button class="text-[10px] font-black text-emerald-600 uppercase tracking-widest border-b-2 border-emerald-100 pb-0.5">Historial Completo</button>
        </div>
        
        <div class="space-y-3">
            <?php foreach($recent_payments as $rp): ?>
            <div class="flex items-center justify-between p-4 bg-white rounded-3xl border border-slate-50 shadow-sm active:scale-[0.98] transition-all">
                <div class="flex items-center gap-4">
                    <div class="size-11 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100">
                        <i class="fa-solid fa-money-bill-trend-up text-xs"></i>
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-800 leading-none"><?php echo $rp['client_name']; ?></p>
                        <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest mt-1.5"><?php echo date('d M, Y', strtotime($rp['payment_date'])); ?></p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-sm font-black text-emerald-600">+$<?php echo number_format($rp['amount'], 0); ?></p>
                    <div class="flex items-center justify-end gap-1 mt-1">
                        <span class="text-[8px] font-black text-slate-400 uppercase">
                            <?php 
                                $type_map = ['interest' => 'Interés', 'capital' => 'Capital', 'late_fee' => 'Mora'];
                                echo $type_map[$rp['type']] ?? 'Cobro';
                            ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if(empty($recent_payments)): ?>
                <div class="p-10 text-center bg-white rounded-3xl border border-dashed border-slate-200">
                    <p class="text-slate-400 text-xs font-bold italic">No hay movimientos recientes registrados.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php include 'includes/footer.php'; ?>
