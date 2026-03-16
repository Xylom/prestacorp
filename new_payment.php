<?php
require_once 'includes/db.php';
if(!checkPermission('collect')) { header("Location: index.php"); exit(); }

// Fetch active loans for selection
$selected_loan_id = $_GET['loan_id'] ?? null;

$loans = fetchAll("
    SELECT l.id, b.name as borrower_name, l.amount, l.interest_rate 
    FROM loans l 
    JOIN borrowers b ON l.borrower_id = b.id 
    WHERE l.status = 'active'
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loan_id = $_POST['loan_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $type = $_POST['type'];
    $note = $_POST['note'];

    try {
        query("INSERT INTO payments (loan_id, amount, payment_date, type, note) VALUES (?, ?, ?, ?, ?)", 
              [$loan_id, $amount, $payment_date, $type, $note]);
        
        header("Location: loans.php?payment_success=1");
        exit();
    } catch (Exception $e) {
        $error = "Error al registrar pago: " . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="space-y-6">
    <div class="flex items-center gap-2">
        <a href="index.php" class="text-gray-400"><i class="fa-solid fa-chevron-left"></i></a>
        <h1 class="text-2xl font-bold text-gray-900">Registrar Pago</h1>
    </div>

    <form method="POST" class="space-y-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Préstamo / Cliente</label>
                <select name="loan_id" id="loanSelect" required class="w-full rounded-xl border-gray-100 bg-gray-50 h-12 focus:ring-primary focus:border-primary">
                    <option value="">Seleccione un préstamo</option>
                    <?php foreach ($loans as $l): 
                        $interest = ($l['amount'] * $l['interest_rate'] / 100);
                        $selected = ($selected_loan_id == $l['id']) ? 'selected' : '';
                    ?>
                    <option value="<?php echo $l['id']; ?>" data-interest="<?php echo $interest; ?>" <?php echo $selected; ?>>
                        <?php echo $l['borrower_name']; ?> - $<?php echo number_format($l['amount'], 0); ?> (<?php echo $l['interest_rate']; ?>%)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Pago</label>
                    <select name="type" required class="w-full rounded-xl border-gray-100 bg-gray-50 h-12 focus:ring-primary focus:border-primary">
                        <option value="interest">Solo Interés</option>
                        <option value="capital">Capital</option>
                        <option value="late_fee">Mora / Recargo</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Monto a Pagar</label>
                    <div class="relative">
                        <span class="absolute left-4 top-3.5 text-gray-400 text-sm">$</span>
                        <input type="number" step="0.01" name="amount" id="paymentAmount" required class="w-full pl-8 rounded-xl border-gray-100 bg-gray-50 h-12 focus:ring-primary focus:border-primary">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de Pago</label>
                <input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required class="w-full rounded-xl border-gray-100 bg-gray-50 h-12 focus:ring-primary focus:border-primary">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nota (Opcional)</label>
                <textarea name="note" rows="2" class="w-full rounded-xl border-gray-100 bg-gray-50 focus:ring-primary focus:border-primary"></textarea>
            </div>
        </div>

        <button type="submit" class="w-full bg-secondary text-white h-14 rounded-2xl font-bold text-lg shadow-lg shadow-secondary/30 active:scale-95 transition-transform">
            Confirmar Pago
        </button>
    </form>
</div>

<script>
    const loanSelect = document.getElementById('loanSelect');
    const paymentAmount = document.getElementById('paymentAmount');

    function updateAmount() {
        const selectedOption = loanSelect.options[loanSelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            const interest = selectedOption.getAttribute('data-interest');
            paymentAmount.value = interest;
        }
    }

    loanSelect.addEventListener('change', updateAmount);
    
    // Trigger initially if something is selected
    if (loanSelect.value) {
        updateAmount();
    }
</script>

<?php include 'includes/footer.php'; ?>
