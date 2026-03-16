<?php checkLogin(); ?>
<!DOCTYPE html>
<html lang="es" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prestacorp | Gestión de Préstamos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            DEFAULT: '#059669', // Emerald 600
                            dark: '#047857',
                        },
                        secondary: '#10b981',
                        accent: '#f59e0b',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .tab-active { color: #059669; }
        .tab-inactive { color: #9ca3af; }
    </style>
</head>
<body class="h-full pb-28"> <!-- Increased padding for the bottom bar -->
    
    <!-- Top Nav -->
    <header class="bg-white border-b border-slate-100 sticky top-0 z-40 w-full">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center">
                    <div class="bg-primary text-white p-2 rounded-xl mr-2 shadow-sm">
                        <i class="fa-solid fa-hand-holding-dollar"></i>
                    </div>
                    <span class="text-xl font-black text-slate-800 tracking-tight">Presta<span class="text-primary">Corp</span></span>
                </div>
                
                <!-- Desktop links hidden to favor Bottom Nav (App feel) -->
                
                <div class="flex items-center gap-2">
                    <button class="bg-slate-50 p-2.5 rounded-xl text-slate-400 hover:text-primary transition-all relative">
                        <i class="fa-regular fa-bell"></i>
                        <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
                    </button>
                    
                    <div class="relative" id="userMenuContainer">
                        <button onclick="toggleUserMenu()" class="h-10 w-10 rounded-xl bg-primary text-white flex items-center justify-center font-black text-sm shadow-lg shadow-emerald-100 border-2 border-white focus:ring-2 focus:ring-primary/20 transition-all">
                            <?php 
                                $names = explode(" ", $_SESSION['user_name']);
                                echo strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ""));
                            ?>
                        </button>
                        
                        <!-- Dropdown Menu -->
                        <div id="userDropdown" class="hidden absolute right-0 mt-3 w-48 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50 animate-in fade-in zoom-in duration-200">
                            <div class="px-4 py-3 border-b border-slate-50">
                                <p class="text-xs font-black text-slate-800 truncate"><?php echo $_SESSION['user_name'] ?? 'Usuario'; ?></p>
                                <p class="text-[10px] font-bold text-slate-400 tracking-tight uppercase"><?php echo $_SESSION['role'] === 'admin' ? 'Administrador' : 'Agente'; ?></p>
                            </div>
                            <a href="usuarios.php" class="flex items-center gap-3 px-4 py-3 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                                <i class="fa-solid fa-user-gear text-slate-300"></i>
                                Mi Perfil
                            </a>
                            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 text-xs font-bold text-red-500 hover:bg-red-50 transition-colors">
                                <i class="fa-solid fa-right-from-bracket"></i>
                                Cerrar Sesión
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <script>
        function toggleUserMenu() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('hidden');
        }

        // Close when clicking outside
        window.onclick = function(event) {
            const container = document.getElementById('userMenuContainer');
            const dropdown = document.getElementById('userDropdown');
            if (container && !container.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        }
    </script>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
