<?php
require_once 'includes/db.php';
if(!checkPermission('edit')) { header("Location: index.php"); exit(); }

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: loans.php");
    exit();
}

// Fetch Loan
$loan = fetchOne("SELECT * FROM loans WHERE id = ?", [$id]);
if (!$loan) {
    header("Location: loans.php");
    exit();
}

// Fetch Funding
$funding = fetchAll("SELECT * FROM loan_funding WHERE loan_id = ?", [$id]);

// Fetch Borrowers and Investors
$borrowers = fetchAll("SELECT id, name FROM borrowers");
$investors = fetchAll("SELECT id, name FROM investors");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrower_id = $_POST['borrower_id'];
    $amount = $_POST['amount'];
    $interest_rate = $_POST['interest_rate'];
    $start_date = $_POST['start_date'];
    $maturity_date = $_POST['maturity_date'];
    $status = $_POST['status'];
    $payment_day = $_POST['payment_day'] ?? 1;
    
    $investor_ids = $_POST['investor_ids'];
    $investor_amounts = $_POST['investor_amounts'];

    try {
        $pdo->beginTransaction();

        // 1. Update Loan
        query("UPDATE loans SET borrower_id=?, amount=?, interest_rate=?, start_date=?, maturity_date=?, status=?, payment_day=? WHERE id=?", 
              [$borrower_id, $amount, $interest_rate, $start_date, $maturity_date, $status, $payment_day, $id]);

        // 2. Update Funding (Delete and Re-insert)
        query("DELETE FROM loan_funding WHERE loan_id=?", [$id]);
        foreach ($investor_ids as $index => $i_id) {
            $i_amount = $investor_amounts[$index];
            if ($i_amount > 0 && !empty($i_id)) {
                query("INSERT INTO loan_funding (loan_id, investor_id, amount) VALUES (?, ?, ?)", [$id, $i_id, $i_amount]);
            }
        }

        $pdo->commit();
        header("Location: loan_details.php?id=$id&updated=1");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error al actualizar el préstamo: " . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="space-y-6">
    <div class="flex items-center gap-2">
        <a href="loan_details.php?id=<?php echo $id; ?>" class="text-gray-400"><i class="fa-solid fa-chevron-left"></i></a>
        <h1 class="text-2xl font-bold text-gray-900">Editar Préstamo</h1>
    </div>

    <?php if (isset($error)): ?>
        <div class="bg-red-50 text-red-700 p-4 rounded-xl border border-red-100 text-sm">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6" id="loanForm">
        <!-- Borrower Info -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 space-y-4">
            <h2 class="text-sm font-bold text-gray-400 uppercase tracking-widest">Información del Cliente</h2>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                <select name="status" class="w-full rounded-xl border-gray-200 bg-gray-50 focus:border-primary focus:ring-primary h-12">
                    <option value="active" <?php echo $loan['status'] == 'active' ? 'selected' : ''; ?>>Activo</option>
                    <option value="paid" <?php echo $loan['status'] == 'paid' ? 'selected' : ''; ?>>Pagado / Cerrado</option>
                    <option value="overdue" <?php echo $loan['status'] == 'overdue' ? 'selected' : ''; ?>>Vencido</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cliente</label>
                <select name="borrower_id" required class="w-full rounded-xl border-gray-200 bg-gray-50 focus:border-primary focus:ring-primary h-12">
                    <?php foreach ($borrowers as $b): ?>
                        <option value="<?php echo $b['id']; ?>" <?php echo $loan['borrower_id'] == $b['id'] ? 'selected' : ''; ?>><?php echo $b['name']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Monto Total</label>
                    <div class="relative">
                        <span class="absolute left-4 top-3.5 text-slate-400 text-sm font-bold">$</span>
                        <input type="number" step="0.01" name="amount" id="totalAmount" value="<?php echo $loan['amount']; ?>" required class="w-full pl-8 rounded-xl border-slate-200 bg-slate-50 focus:border-emerald-600 focus:ring-emerald-600 h-12 text-sm font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Interés (%)</label>
                    <input type="number" step="0.1" name="interest_rate" value="<?php echo $loan['interest_rate']; ?>" required class="w-full rounded-xl border-slate-200 bg-slate-50 focus:border-emerald-600 focus:ring-emerald-600 h-12 text-sm font-bold">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Día del Mes de Pago</label>
                <input type="number" name="payment_day" min="1" max="31" value="<?php echo $loan['payment_day'] ?? 1; ?>" required class="w-full rounded-xl border-slate-200 bg-slate-50 focus:border-emerald-600 focus:ring-emerald-600 h-14 text-lg font-black px-4 shadow-sm">
                <p class="text-[10px] text-slate-400 mt-1 font-bold italic">* Día en que el cliente debe pagar mensualmente.</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fecha Inicio</label>
                    <input type="date" name="start_date" value="<?php echo $loan['start_date']; ?>" required class="w-full rounded-xl border-gray-200 bg-gray-50 focus:border-primary focus:ring-primary h-12">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fecha Vencimiento</label>
                    <input type="date" name="maturity_date" value="<?php echo $loan['maturity_date']; ?>" required class="w-full rounded-xl border-gray-200 bg-gray-50 focus:border-primary focus:ring-primary h-12">
                </div>
            </div>
        </div>

        <!-- Investors Section -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 space-y-4">
            <div class="flex justify-between items-center">
                <h2 class="text-sm font-bold text-gray-400 uppercase tracking-widest">Participación</h2>
                <div id="remainingAmountDisplay" class="text-xs font-bold text-gray-400">...</div>
            </div>
            
            <div id="investorsList" class="space-y-3">
                <?php foreach($funding as $f): ?>
                <div class="investor-row grid grid-cols-12 gap-2 items-end bg-gray-50 p-3 rounded-xl transition-all">
                    <div class="col-span-7">
                        <select name="investor_ids[]" required class="w-full border-none bg-transparent focus:ring-0 text-sm h-8 p-0">
                            <?php foreach ($investors as $i): ?>
                                <option value="<?php echo $i['id']; ?>" <?php echo $f['investor_id'] == $i['id'] ? 'selected' : ''; ?>><?php echo $i['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-span-4 border-l border-gray-200 pl-2">
                        <input type="number" step="0.01" name="investor_amounts[]" value="<?php echo $f['amount']; ?>" class="investor-amount w-full border-none bg-transparent focus:ring-0 text-sm h-8 p-0">
                    </div>
                    <div class="col-span-1 flex justify-end">
                        <button type="button" class="text-red-400" onclick="removeRow(this)"><i class="fa-solid fa-trash-can"></i></button>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if(empty($funding)): ?>
                <div class="investor-row grid grid-cols-12 gap-2 items-end bg-gray-50 p-3 rounded-xl">
                    <div class="col-span-7">
                        <select name="investor_ids[]" class="w-full border-none bg-transparent focus:ring-0 text-sm h-8 p-0">
                            <option value="">Selección...</option>
                            <?php foreach ($investors as $i): ?>
                                <option value="<?php echo $i['id']; ?>"><?php echo $i['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-span-4 border-l border-gray-200 pl-2">
                        <input type="number" step="0.01" name="investor_amounts[]" placeholder="0.00" class="investor-amount w-full border-none bg-transparent focus:ring-0 text-sm h-8 p-0">
                    </div>
                    <div class="col-span-1 flex justify-end">
                        <button type="button" class="text-red-400" onclick="removeRow(this)"><i class="fa-solid fa-trash-can"></i></button>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <button type="button" onclick="addRow()" class="w-full border-2 border-dashed border-gray-200 text-gray-400 py-3 rounded-xl text-xs font-bold uppercase tracking-wider">
                Añadir Inversionista
            </button>
        </div>

        <div class="pt-4 pb-12"> <!-- Extra padding for mobile nav -->
            <button type="submit" class="w-full bg-emerald-600 text-white h-16 rounded-3xl font-black text-sm uppercase tracking-widest shadow-xl shadow-emerald-100 active:scale-95 transition-all">
                Actualizar Préstamo
            </button>
        </div>
    </form>
</div>

<!-- Extra Investor Row Template (Hidden) -->
<template id="rowTemplate">
    <div class="investor-row grid grid-cols-12 gap-2 items-end bg-gray-50 p-3 rounded-xl">
        <div class="col-span-7">
            <select name="investor_ids[]" required class="w-full border-none bg-transparent focus:ring-0 text-sm h-8 p-0">
                <option value="">Selección...</option>
                <?php foreach ($investors as $i): ?>
                    <option value="<?php echo $i['id']; ?>"><?php echo $i['name']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-span-4 border-l border-gray-200 pl-2">
            <input type="number" step="0.01" name="investor_amounts[]" placeholder="0.00" class="investor-amount w-full border-none bg-transparent focus:ring-0 text-sm h-8 p-0">
        </div>
        <div class="col-span-1 flex justify-end">
            <button type="button" class="text-red-400" onclick="removeRow(this)"><i class="fa-solid fa-trash-can"></i></button>
        </div>
    </div>
</template>

<script>
    function addRow() {
        const list = document.getElementById('investorsList');
        const template = document.getElementById('rowTemplate').content.cloneNode(true);
        list.appendChild(template);
        attachListeners();
    }

    function removeRow(btn) {
        btn.closest('.investor-row').remove();
        updateMath();
    }

    function updateMath() {
        const totalAmount = parseFloat(document.getElementById('totalAmount').value) || 0;
        let distributed = 0;
        document.querySelectorAll('.investor-amount').forEach(input => {
            distributed += parseFloat(input.value) || 0;
        });
        const remaining = totalAmount - distributed;
        const display = document.getElementById('remainingAmountDisplay');
        if (Math.abs(remaining) < 0.01) {
            display.textContent = "Completado";
            display.className = "text-xs font-bold text-secondary";
        } else {
            display.textContent = (remaining > 0 ? "Pendiente: $" : "Exceso: $") + Math.abs(remaining).toFixed(2);
            display.className = "text-xs font-bold text-orange-500";
        }
    }

    function attachListeners() {
        document.querySelectorAll('.investor-amount, #totalAmount').forEach(el => {
            el.oninput = updateMath;
        });
    }

    attachListeners();
    updateMath();

    document.getElementById('loanForm').onsubmit = function(e) {
        const totalAmount = parseFloat(document.getElementById('totalAmount').value) || 0;
        let distributed = 0;
        document.querySelectorAll('.investor-amount').forEach(input => {
            distributed += parseFloat(input.value) || 0;
        });
        if (Math.abs(totalAmount - distributed) > 0.01) {
            alert("La suma de los montos no coincide con el total.");
            e.preventDefault();
            return false;
        }
    }
</script>

<?php include 'includes/footer.php'; ?>
