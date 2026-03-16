<?php
require_once 'includes/db.php';
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: loans.php");
    exit();
}

// Fetch Loan with Borrower
$loan = fetchOne("
    SELECT l.*, b.name as borrower_name, b.phone as borrower_phone, b.document_id
    FROM loans l
    JOIN borrowers b ON l.borrower_id = b.id
    WHERE l.id = ?
", [$id]);

if (!$loan) {
    header("Location: loans.php");
    exit();
}

// Fetch Funding Breakdown
$funding = fetchAll("
    SELECT lf.*, i.name as investor_name
    FROM loan_funding lf
    JOIN investors i ON lf.investor_id = i.id
    WHERE lf.loan_id = ?
", [$id]);

// Fetch Payment History
$payments = fetchAll("
    SELECT * FROM payments 
    WHERE loan_id = ? 
    ORDER BY payment_date DESC
", [$id]);

$total_interest_paid = 0;
foreach($payments as $p) {
    if($p['type'] == 'interest') $total_interest_paid += $p['amount'];
}

include 'includes/header.php';
?>

<div class="space-y-6 max-w-lg mx-auto pb-48"> <!-- Increased padding for better scrolling with floating buttons -->
    <!-- Top Actions -->
    <div class="flex items-center justify-between px-1">
        <div class="flex items-center gap-3">
            <a href="loans.php" class="p-2 -ml-2 text-slate-400 hover:text-primary transition-colors">
                <i class="fa-solid fa-chevron-left text-lg"></i>
            </a>
            <h1 class="text-xl font-black text-slate-800 uppercase tracking-tight">Detalles del Préstamo</h1>
        </div>
        <div class="flex gap-2">
            <a href="edit_loan.php?id=<?php echo $id; ?>" class="h-10 w-10 flex items-center justify-center bg-white border border-slate-100 rounded-xl text-slate-400 shadow-sm">
                <i class="fa-solid fa-pen-to-square"></i>
            </a>
        </div>
    </div>

    <!-- Borrower Overview Card -->
    <section class="bg-white rounded-3xl p-6 shadow-xl shadow-slate-100 border border-slate-50 relative overflow-hidden">
        <div class="flex items-center gap-4 mb-6 relative z-10">
            <div class="h-14 w-14 rounded-2xl bg-emerald-50 flex items-center justify-center text-emerald-600 font-black text-xl border-2 border-emerald-100">
                <?php echo strtoupper(substr($loan['borrower_name'], 0, 1)); ?>
            </div>
            <div>
                <h2 class="text-xl font-black text-slate-800 leading-none"><?php echo $loan['borrower_name']; ?></h2>
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">ID: <?php echo $loan['document_id']; ?></p>
            </div>
            <div class="ml-auto">
                <span class="text-[8px] <?php echo $loan['status'] == 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'; ?> px-2.5 py-1 rounded-full font-black uppercase tracking-widest">
                    <?php echo $loan['status']; ?>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 relative z-10">
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
                <p class="text-[9px] text-slate-400 font-black uppercase tracking-widest mb-1">Capital Prestado</p>
                <p class="text-lg font-black text-slate-800">$<?php echo number_format($loan['amount'], 2); ?></p>
            </div>
            <div class="p-4 bg-emerald-600 rounded-2xl border border-emerald-500 shadow-lg shadow-emerald-100">
                <p class="text-[9px] text-emerald-100 font-black uppercase tracking-widest mb-1">Interés Mensual</p>
                <p class="text-lg font-black text-white">$<?php echo number_format($loan['amount'] * $loan['interest_rate'] / 100, 2); ?></p>
            </div>
        </div>

        <div class="mt-6 pt-6 border-t border-slate-50 flex justify-between">
            <div class="text-center px-4">
                <p class="text-[8px] text-slate-400 font-black uppercase">Tasa</p>
                <p class="text-sm font-black text-slate-700"><?php echo $loan['interest_rate']; ?>%</p>
            </div>
            <div class="text-center px-4 border-x border-slate-50">
                <p class="text-[8px] text-slate-400 font-black uppercase">Día Pago</p>
                <p class="text-sm font-black text-slate-700"><?php echo $loan['payment_day'] ?? '1'; ?></p>
            </div>
            <div class="text-center px-4">
                <p class="text-[8px] text-slate-400 font-black uppercase">Vencimiento</p>
                <p class="text-sm font-black text-red-500"><?php echo date('d M', strtotime($loan['maturity_date'])); ?></p>
            </div>
        </div>
    </section>

    <!-- Capital Contributors -->
    <section class="space-y-4">
        <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest px-1">Distribución de Capital</h3>
        <div class="grid gap-3">
            <?php foreach($funding as $f): ?>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl bg-slate-50 flex items-center justify-center text-xs font-black text-slate-400 border border-slate-100">
                        <?php echo strtoupper(substr($f['investor_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-800"><?php echo $f['investor_name']; ?></p>
                        <p class="text-[9px] text-slate-400 font-bold uppercase">Socio Inversor</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-sm font-black text-slate-800">$<?php echo number_format($f['amount'], 2); ?></p>
                    <p class="text-[9px] text-emerald-600 font-black uppercase"><?php echo number_format(($f['amount'] / $loan['amount'] * 100), 1); ?>% Participación</p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Payment History -->
    <section class="space-y-4">
        <div class="flex items-center justify-between px-1">
            <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest">Historial de Cobros</h3>
            <span class="text-[9px] font-black text-emerald-600 uppercase">Recaudado: $<?php echo number_format($total_interest_paid, 0); ?></span>
        </div>
        
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
            <?php if(empty($payments)): ?>
                <div class="p-8 text-center">
                    <i class="fa-solid fa-calendar-minus text-slate-200 text-3xl mb-2"></i>
                    <p class="text-xs text-slate-400 font-bold italic">No hay cobros registrados aún.</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-50">
                    <?php foreach($payments as $p): ?>
                    <div class="flex items-center justify-between p-4 bg-white hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-xl <?php echo $p['type'] == 'interest' ? 'bg-emerald-50 text-emerald-600' : 'bg-indigo-50 text-indigo-600'; ?> flex items-center justify-center border border-emerald-100">
                                <i class="fa-solid <?php echo $p['type'] == 'interest' ? 'fa-percentage' : 'fa-vault'; ?> text-xs"></i>
                            </div>
                            <div>
                                <p class="text-xs font-black text-slate-800"><?php echo date('F Y', strtotime($p['payment_date'])); ?></p>
                                <p class="text-[9px] text-slate-400 font-bold uppercase tracking-tight">Cobrado el <?php echo date('d M', strtotime($p['payment_date'])); ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-black text-slate-800">$<?php echo number_format($p['amount'], 2); ?></p>
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[8px] font-black bg-emerald-100 text-emerald-700 uppercase tracking-widest">
                                Pagado
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Bottom Action Bar (Fixed Mobile) -->
    <div class="fixed bottom-[90px] left-0 right-0 p-4 max-w-lg mx-auto z-40">
        <div class="flex gap-4">
            <a href="new_payment.php?loan_id=<?php echo $id; ?>" class="flex-1 py-4 bg-emerald-600 text-white rounded-2xl font-black text-sm text-center shadow-xl shadow-emerald-200 active:scale-95 transition-all uppercase tracking-widest border-2 border-white">
                <i class="fa-solid fa-money-bill-transfer mr-2"></i> Registrar Pago
            </a>
            <button onclick="window.print()" class="w-14 h-14 bg-white border-2 border-slate-100 text-slate-700 rounded-2xl flex items-center justify-center shadow-lg active:scale-95 transition-all">
                <i class="fa-solid fa-file-pdf text-lg"></i>
            </button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
