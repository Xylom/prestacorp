<?php
require_once 'includes/db.php';
if(!checkPermission('create')) { header("Location: index.php"); exit(); }

// Fetch Borrowers and Investors for the dropdowns
$borrowers = fetchAll("SELECT id, name FROM borrowers");
$investors = fetchAll("SELECT id, name FROM investors");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrower_id = $_POST['borrower_id'];
    $amount = $_POST['amount'];
    $interest_rate = $_POST['interest_rate'];
    $start_date = $_POST['start_date'];
    $maturity_date = $_POST['maturity_date'];
    $payment_day = $_POST['payment_day'] ?? 1;
    
    // Investor distribution
    $investor_ids = $_POST['investor_ids']; // array
    $investor_amounts = $_POST['investor_amounts']; // array

    try {
        $pdo->beginTransaction();

        // 1. Create Loan
        $sql_loan = "INSERT INTO loans (borrower_id, amount, interest_rate, start_date, maturity_date, status, payment_day) VALUES (?, ?, ?, ?, ?, 'active', ?)";
        query($sql_loan, [$borrower_id, $amount, $interest_rate, $start_date, $maturity_date, $payment_day]);
        $loan_id = lastInsertId();

        // 2. Insert Funding Distribution
        $sql_funding = "INSERT INTO loan_funding (loan_id, investor_id, amount) VALUES (?, ?, ?)";
        foreach ($investor_ids as $index => $i_id) {
            $i_amount = $investor_amounts[$index];
            if ($i_amount > 0) {
                query($sql_funding, [$loan_id, $i_id, $i_amount]);
            }
        }

        $pdo->commit();
        header("Location: index.php?success=1");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error al crear el préstamo: " . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="space-y-6 max-w-md mx-auto bg-white min-h-screen shadow-sm rounded-t-3xl pb-10">
    <!-- Header -->
    <header class="p-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10 rounded-t-3xl">
        <a href="index.php" class="p-2 -ml-2 text-slate-400"><i class="fa-solid fa-chevron-left"></i></a>
        <h1 class="text-lg font-black text-slate-800 uppercase tracking-tight">Nuevo Préstamo</h1>
        <div class="w-10"></div>
    </header>

    <?php if (isset($error)): ?>
        <div class="mx-4 bg-red-50 text-red-700 p-4 rounded-2xl border border-red-100 text-xs font-bold">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-8 p-4" id="loanForm">
        <!-- Loan Information -->
        <section class="space-y-4">
            <h2 class="text-[10px] font-black text-slate-400 uppercase tracking-widest px-1">Información del Préstamo</h2>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Cliente</label>
                    <select name="borrower_id" required class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-4 transition-all">
                        <option value="">Seleccione un cliente</option>
                        <?php foreach ($borrowers as $b): ?>
                            <option value="<?php echo $b['id']; ?>"><?php echo $b['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Monto del Préstamo ($)</label>
                    <input type="number" step="0.01" name="amount" id="totalAmount" required placeholder="0.00" class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:border-indigo-500 focus:ring-indigo-500 text-xl font-bold py-3 px-4 shadow-sm transition-all">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Interés (%)</label>
                        <input type="number" step="0.1" name="interest_rate" required placeholder="5.0" class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:border-indigo-500 focus:ring-indigo-500 py-3 px-4 text-sm font-bold transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Día de Pago</label>
                        <input type="number" name="payment_day" min="1" max="31" value="1" required class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:border-indigo-500 focus:ring-indigo-500 py-3 px-4 text-sm font-bold transition-all">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Fecha Inicio</label>
                        <input type="date" name="start_date" value="<?php echo date('Y-m-d'); ?>" required class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:border-indigo-500 focus:ring-indigo-500 py-3 px-4 text-[10px] font-bold transition-all uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Vencimiento Corp.</label>
                        <input type="date" name="maturity_date" required class="block w-full rounded-xl border-slate-200 bg-slate-50 focus:border-indigo-500 focus:ring-indigo-500 py-3 px-4 text-[10px] font-bold transition-all uppercase">
                    </div>
                </div>
            </div>
        </section>

        <!-- Capital Sources -->
        <section class="space-y-4">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Fuentes de Capital</h2>
                <button type="button" onclick="addRow()" class="text-xs font-black text-indigo-600 flex items-center gap-1 uppercase tracking-tight">
                    <i class="fa-solid fa-plus-circle"></i> Añadir Inversor
                </button>
            </div>

            <div class="space-y-3" id="investorsList">
                <!-- Row Template Initial -->
                <div class="investor-row flex gap-2 items-end p-4 bg-slate-50 rounded-2xl border border-slate-100 shadow-sm transition-all">
                    <div class="flex-1">
                        <label class="block text-[8px] font-black text-slate-400 mb-1 uppercase tracking-widest">Inversionista</label>
                        <select name="investor_ids[]" required class="block w-full rounded-lg border-slate-200 bg-white focus:border-indigo-500 focus:ring-indigo-500 text-[11px] py-2 px-3 font-bold">
                            <option value="">Selección...</option>
                            <?php foreach ($investors as $i): ?>
                                <option value="<?php echo $i['id']; ?>"><?php echo $i['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="w-1/3">
                        <label class="block text-[8px] font-black text-slate-400 mb-1 uppercase tracking-widest">Monto ($)</label>
                        <input type="number" step="0.01" name="investor_amounts[]" placeholder="0.00" class="investor-amount block w-full rounded-lg border-slate-200 bg-white focus:border-indigo-500 focus:ring-indigo-500 text-[11px] py-2 px-3 font-bold text-slate-700">
                    </div>
                    <button type="button" onclick="removeRow(this)" class="p-2 text-slate-300 hover:text-red-500 transition-colors">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            </div>

            <!-- Validation Summary -->
            <div class="mt-4 p-5 rounded-2xl border-2 border-dashed border-slate-100 bg-slate-50/50 text-center space-y-2" id="validationSummary">
                <div class="flex justify-between items-center text-[10px] font-bold uppercase tracking-wider">
                    <span class="text-slate-400">Objetivo:</span>
                    <span class="text-slate-700" id="displayLoanAmount">$0.00</span>
                </div>
                <div class="flex justify-between items-center text-[10px] font-bold uppercase tracking-wider">
                    <span class="text-slate-400">Asignado:</span>
                    <span class="text-slate-700" id="displayAssignedAmount">$0.00</span>
                </div>
                <div class="pt-2 border-t border-slate-100">
                    <div class="text-[9px] font-black uppercase tracking-widest text-red-500" id="statusIndicator">
                        Desbalance de Monto
                    </div>
                </div>
            </div>
        </section>

        <!-- Submit -->
        <footer class="pt-4">
            <button type="submit" id="submitBtn" disabled class="w-full bg-slate-200 text-white font-black py-4 rounded-2xl shadow-lg transition-all cursor-not-allowed uppercase tracking-widest text-sm">
                Crear Préstamo
            </button>
        </footer>
    </form>
</div>

<!-- Row Template (Hidden for JS) -->
<template id="investorRowTemplate">
    <div class="investor-row flex gap-2 items-end p-4 bg-slate-50 rounded-2xl border border-slate-100 shadow-sm animate-in slide-in-from-top-2 duration-200">
        <div class="flex-1">
            <label class="block text-[8px] font-black text-slate-400 mb-1 uppercase tracking-widest">Inversionista</label>
            <select name="investor_ids[]" required class="block w-full rounded-lg border-slate-200 bg-white focus:border-indigo-500 focus:ring-indigo-500 text-[11px] py-2 px-3 font-bold">
                <option value="">Selección...</option>
                <?php foreach ($investors as $i): ?>
                    <option value="<?php echo $i['id']; ?>"><?php echo $i['name']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="w-1/3">
            <label class="block text-[8px] font-black text-slate-400 mb-1 uppercase tracking-widest">Monto ($)</label>
            <input type="number" step="0.01" name="investor_amounts[]" placeholder="0.00" class="investor-amount block w-full rounded-lg border-slate-200 bg-white focus:border-indigo-500 focus:ring-indigo-500 text-[11px] py-2 px-3 font-bold text-slate-700">
        </div>
        <button type="button" onclick="removeRow(this)" class="p-2 text-slate-300 hover:text-red-500 transition-colors">
            <i class="fa-solid fa-trash-can"></i>
        </button>
    </div>
</template>

<script>
    function addRow() {
        const list = document.getElementById('investorsList');
        const template = document.getElementById('investorRowTemplate');
        const clone = template.content.cloneNode(true);
        list.appendChild(clone);
        attachListeners();
    }

    function removeRow(btn) {
        const list = document.getElementById('investorsList');
        if (list.childElementCount > 1) {
            btn.closest('.investor-row').remove();
            updateValidation();
        }
    }

    function updateValidation() {
        const loanTotal = parseFloat(document.getElementById('totalAmount').value) || 0;
        let assignedTotal = 0;

        document.querySelectorAll('.investor-amount').forEach(input => {
            assignedTotal += parseFloat(input.value) || 0;
        });

        // Update Displays
        document.getElementById('displayLoanAmount').textContent = `$${loanTotal.toLocaleString(undefined, {minimumFractionDigits: 2})}`;
        document.getElementById('displayAssignedAmount').textContent = `$${assignedTotal.toLocaleString(undefined, {minimumFractionDigits: 2})}`;

        const statusIndicator = document.getElementById('statusIndicator');
        const submitBtn = document.getElementById('submitBtn');

        const isMatch = (loanTotal > 0 && Math.abs(loanTotal - assignedTotal) < 0.01);
        
        if (isMatch) {
            statusIndicator.textContent = "¡Montos Coinciden!";
            statusIndicator.className = "text-[9px] font-black uppercase tracking-widest text-emerald-500";
            submitBtn.className = "w-full bg-indigo-600 text-white font-black py-4 rounded-2xl shadow-xl shadow-indigo-100 active:scale-95 transition-all uppercase tracking-widest text-sm";
            submitBtn.disabled = false;
        } else {
            statusIndicator.textContent = "Desbalance de Monto";
            statusIndicator.className = "text-[9px] font-black uppercase tracking-widest text-red-500";
            submitBtn.className = "w-full bg-slate-200 text-white font-black py-4 rounded-2xl transition-all cursor-not-allowed uppercase tracking-widest text-sm";
            submitBtn.disabled = true;
        }
    }

    function attachListeners() {
        document.querySelectorAll('.investor-amount, #totalAmount').forEach(el => {
            el.oninput = updateValidation;
        });
    }

    attachListeners();
</script>

<?php include 'includes/footer.php'; ?>
