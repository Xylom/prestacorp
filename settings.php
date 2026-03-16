<?php
require_once 'includes/db.php';
include 'includes/header.php';
?>

<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-900">Ajustes</h1>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden divide-y divide-gray-50">
        <div class="p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gray-100 flex items-center justify-center text-gray-400">
                    <i class="fa-solid fa-user-circle"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900">Perfil de Usuario</p>
                    <p class="text-[10px] text-gray-400">Administrador</p>
                </div>
            </div>
            <i class="fa-solid fa-chevron-right text-gray-300 text-xs"></i>
        </div>

        <div class="p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gray-100 flex items-center justify-center text-gray-400">
                    <i class="fa-solid fa-database"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900">Base de Datos</p>
                    <p class="text-[10px] text-gray-400">Configuración de conexión</p>
                </div>
            </div>
            <i class="fa-solid fa-chevron-right text-gray-300 text-xs"></i>
        </div>

        <div class="p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gray-100 flex items-center justify-center text-gray-400">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900">Notificaciones</p>
                    <p class="text-[10px] text-gray-400">Alertas de vencimiento</p>
                </div>
            </div>
            <div class="w-10 h-5 bg-primary rounded-full relative">
                <div class="absolute right-1 top-1 w-3 h-3 bg-white rounded-full"></div>
            </div>
        </div>
    </div>

    <div class="pt-6">
        <button class="w-full bg-red-50 text-red-500 h-14 rounded-2xl font-bold text-lg active:scale-95 transition-transform flex items-center justify-center gap-2">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> Cerrar Sesión
        </button>
    </div>

    <div class="text-center pt-10">
        <p class="text-[10px] text-gray-300 font-bold uppercase tracking-widest">Prestacorp v1.0.0</p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
