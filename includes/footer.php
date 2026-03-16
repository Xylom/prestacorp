    </main>

    <!-- Bottom Navigation (App Style) -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-slate-100 z-50 pb-safe shadow-[0_-5px_20px_rgba(0,0,0,0,05)]" data-purpose="bottom-navigation">
        <div class="flex justify-between items-center px-2 h-20"> <!-- Minimal padding to maximize space -->
            <a href="index.php" class="flex-1 flex flex-col items-center gap-1 transition-all">
                <i class="fa-solid fa-house text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'text-emerald-600' : 'text-slate-300'; ?>"></i>
                <span class="text-[7.5px] font-black uppercase tracking-tighter <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'text-emerald-600' : 'text-slate-400'; ?>">Inicio</span>
            </a>

            <a href="loans.php" class="flex-1 flex flex-col items-center gap-1 transition-all">
                <i class="fa-solid fa-file-invoice-dollar text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'loans.php' ? 'text-emerald-600' : 'text-slate-300'; ?>"></i>
                <span class="text-[7.5px] font-black uppercase tracking-tighter <?php echo basename($_SERVER['PHP_SELF']) == 'loans.php' ? 'text-emerald-600' : 'text-slate-400'; ?>">Préstamos</span>
            </a>

            <a href="investors.php" class="flex-1 flex flex-col items-center gap-1 transition-all">
                <i class="fa-solid fa-vault text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'investors.php' ? 'text-emerald-600' : 'text-slate-300'; ?>"></i>
                <span class="text-[7.5px] font-black uppercase tracking-tighter <?php echo basename($_SERVER['PHP_SELF']) == 'investors.php' ? 'text-emerald-600' : 'text-slate-400'; ?>">Socios</span>
            </a>

            <!-- Action Button -->
            <div class="flex-none relative flex justify-center -mt-10 px-1">
                <button onclick="window.location.href='new_loan.php'" class="bg-emerald-600 text-white w-12 h-12 rounded-2xl shadow-lg shadow-emerald-200 flex items-center justify-center ring-4 ring-white active:scale-90 transition-all">
                    <i class="fa-solid fa-plus text-xl"></i>
                </button>
            </div>

            <a href="clientes.php" class="flex-1 flex flex-col items-center gap-1 transition-all">
                <i class="fa-solid fa-user-group text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'text-emerald-600' : 'text-slate-300'; ?>"></i>
                <span class="text-[7.5px] font-black uppercase tracking-tighter <?php echo basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'text-emerald-600' : 'text-slate-400'; ?>">Clientes</span>
            </a>

            <a href="reports.php" class="flex-1 flex flex-col items-center gap-1 transition-all">
                <i class="fa-solid fa-chart-pie text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'text-emerald-600' : 'text-slate-300'; ?>"></i>
                <span class="text-[7.5px] font-black uppercase tracking-tighter <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'text-emerald-600' : 'text-slate-400'; ?>">Informes</span>
            </a>

            <a href="usuarios.php" class="flex-1 flex flex-col items-center gap-1 transition-all">
                <i class="fa-solid <?php echo $_SESSION['role'] === 'admin' ? 'fa-user-gear' : 'fa-user'; ?> text-lg <?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'text-emerald-600' : 'text-slate-300'; ?>"></i>
                <span class="text-[7.5px] font-black uppercase tracking-tighter <?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'text-emerald-600' : 'text-slate-400'; ?>"><?php echo $_SESSION['role'] === 'admin' ? 'Admin' : 'Perfil'; ?></span>
            </a>
        </div>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</body>
</html>
