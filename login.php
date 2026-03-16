<?php
require_once 'includes/db.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $user = fetchOne("SELECT * FROM users WHERE email = ?", [$email]);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['perms'] = [
            'view' => $user['can_view'],
            'create' => $user['can_create'],
            'edit' => $user['can_edit'],
            'collect' => $user['can_collect']
        ];
        header("Location: index.php");
        exit();
    } else {
        $error = "Credenciales incorrectas";
    }
}
?>
<!DOCTYPE html>
<html lang="es" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Prestacorp</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="h-full flex items-center justify-center p-6">
    <div class="w-full max-w-sm">
        <div class="text-center mb-10">
            <div class="inline-flex bg-emerald-600 text-white p-4 rounded-2xl shadow-lg mb-4">
                <i class="fa-solid fa-hand-holding-dollar text-2xl"></i>
            </div>
            <h1 class="text-3xl font-black text-slate-800 tracking-tight">Presta<span class="text-emerald-600">Corp</span></h1>
            <p class="text-slate-400 font-bold text-[10px] uppercase tracking-widest mt-2">Gestión de Préstamos</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 text-xs font-bold border border-red-100 flex items-center gap-3">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Correo Electrónico</label>
                <div class="relative">
                    <i class="fa-solid fa-envelope absolute left-4 top-4 text-slate-300"></i>
                    <input type="email" name="email" required placeholder="admin@lendtrack.com" class="w-full pl-12 h-14 bg-white rounded-2xl border-slate-100 focus:ring-emerald-600 focus:border-emerald-600 shadow-sm font-bold text-sm">
                </div>
            </div>
            <div>
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Contraseña</label>
                <div class="relative">
                    <i class="fa-solid fa-lock absolute left-4 top-4 text-slate-300"></i>
                    <input type="password" name="password" required placeholder="••••••••" class="w-full pl-12 h-14 bg-white rounded-2xl border-slate-100 focus:ring-emerald-600 focus:border-emerald-600 shadow-sm font-bold text-sm">
                </div>
            </div>
            <button type="submit" class="w-full bg-emerald-600 text-white h-14 rounded-2xl font-black text-sm uppercase tracking-widest shadow-xl shadow-emerald-100 active:scale-95 transition-all">
                Iniciar Sesión
            </button>
        </form>

        <p class="text-center text-gray-400 text-xs mt-10">© 2024 Prestacorp System. Todos los derechos reservados.</p>
    </div>
</body>
</html>
