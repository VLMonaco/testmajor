<?php
/**
 * Sidebar Component
 * Menu di navigazione laterale per la piattaforma
 */

$currentUser = AuthMiddleware::getCurrentUser();
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Funzione helper per determinare se una route è attiva
function isActiveRoute($route, $currentPath) {
    if ($route === '/dashboard' && $currentPath === '/') {
        return true;
    }
    return strpos($currentPath, $route) === 0;
}

// Menu items basati sul ruolo
$menuItems = [
    [
        'label' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'url' => '/dashboard',
        'roles' => ['admin', 'project_manager', 'tester', 'viewer']
    ],
    [
        'label' => 'Progetti',
        'icon' => 'fas fa-project-diagram',
        'url' => '/projects',
        'roles' => ['admin', 'project_manager', 'tester', 'viewer'],
        'badge' => null // Potremmo aggiungere contatori
    ],
    [
        'label' => 'Test Cases',
        'icon' => 'fas fa-tasks',
        'url' => '/test-cases',
        'roles' => ['admin', 'project_manager', 'tester', 'viewer']
    ],
    [
        'label' => 'Report',
        'icon' => 'fas fa-chart-line',
        'url' => '/reports',
        'roles' => ['admin', 'project_manager', 'tester']
    ],
    [
        'label' => 'Utenti',
        'icon' => 'fas fa-users',
        'url' => '/users',
        'roles' => ['admin']
    ]
];

// Filtra menu in base al ruolo
$filteredMenu = array_filter($menuItems, function($item) use ($currentUser) {
    return in_array($currentUser['role'], $item['roles']);
});
?>

<!-- Sidebar -->
<div class="flex h-screen bg-gray-50" x-data="{ sidebarOpen: false }">
    <!-- Mobile sidebar overlay -->
    <div 
        x-show="sidebarOpen" 
        x-transition:enter="transition-opacity ease-linear duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-300"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-30 bg-gray-600 bg-opacity-75 lg:hidden"
        @click="sidebarOpen = false"
        x-cloak
    ></div>

    <!-- Sidebar -->
    <div 
        x-show="sidebarOpen" 
        x-transition:enter="transition ease-in-out duration-300 transform"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in-out duration-300 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed inset-y-0 left-0 z-40 w-64 bg-white shadow-lg lg:static lg:inset-0 lg:translate-x-0 lg:shadow-none"
        x-cloak
    >
        <!-- Sidebar content -->
        <div class="flex flex-col h-full">
            <!-- Logo/Brand -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-tasks text-white text-sm"></i>
                    </div>
                    <span class="ml-3 text-lg font-bold text-gray-900">Majorbit Area testing</span>
                </div>
                
                <!-- Close button for mobile -->
                <button 
                    @click="sidebarOpen = false"
                    class="lg:hidden text-gray-400 hover:text-gray-600"
                >
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <!-- User info -->
            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-blue-600"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-gray-900">
                            <?= htmlspecialchars($currentUser['username']) ?>
                        </p>
                        <p class="text-xs text-gray-500 capitalize">
                            <?= htmlspecialchars($currentUser['role']) ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
                <?php foreach ($filteredMenu as $item): ?>
                    <?php $isActive = isActiveRoute($item['url'], $currentPath); ?>
                    <a 
                        href="<?= htmlspecialchars($item['url']) ?>"
                        class="flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors group <?= $isActive ? 'bg-blue-50 text-blue-700 border-r-2 border-blue-700' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' ?>"
                        @click="sidebarOpen = false"
                    >
                        <i class="<?= htmlspecialchars($item['icon']) ?> mr-3 text-base <?= $isActive ? 'text-blue-600' : 'text-gray-400 group-hover:text-gray-600' ?>"></i>
                        
                        <span class="flex-1"><?= htmlspecialchars($item['label']) ?></span>
                        
                        <?php if (isset($item['badge']) && $item['badge']): ?>
                            <span class="ml-2 px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full">
                                <?= htmlspecialchars($item['badge']) ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>

                <!-- Divider -->
                <div class="border-t border-gray-200 my-4"></div>

                <!-- Quick Actions -->
                <div class="space-y-1">
                    <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                        Azioni Rapide
                    </p>
                    
                    <?php if (in_array($currentUser['role'], ['admin', 'project_manager'])): ?>
                        <a 
                            href="/projects/create"
                            class="flex items-center px-3 py-2 text-sm font-medium text-gray-600 rounded-lg hover:text-gray-900 hover:bg-gray-50 transition-colors group"
                            @click="sidebarOpen = false"
                        >
                            <i class="fas fa-plus mr-3 text-base text-gray-400 group-hover:text-gray-600"></i>
                            <span>Nuovo Progetto</span>
                        </a>
                    <?php endif; ?>
                    
                    <a 
                        href="/test-cases/create"
                        class="flex items-center px-3 py-2 text-sm font-medium text-gray-600 rounded-lg hover:text-gray-900 hover:bg-gray-50 transition-colors group"
                        @click="sidebarOpen = false"
                    >
                        <i class="fas fa-clipboard-list mr-3 text-base text-gray-400 group-hover:text-gray-600"></i>
                        <span>Nuovo Test Case</span>
                    </a>
                </div>
            </nav>

            <!-- Footer -->
            <div class="px-4 py-4 border-t border-gray-200">
                <div class="space-y-1">
                    <!-- Settings/Profile -->
                    <a 
                        href="/profile"
                        class="flex items-center px-3 py-2 text-sm font-medium text-gray-600 rounded-lg hover:text-gray-900 hover:bg-gray-50 transition-colors group"
                        @click="sidebarOpen = false"
                    >
                        <i class="fas fa-cog mr-3 text-base text-gray-400 group-hover:text-gray-600"></i>
                        <span>Impostazioni</span>
                    </a>
                    
                    <!-- Logout -->
                    <a 
                        href="/auth/logout"
                        class="flex items-center px-3 py-2 text-sm font-medium text-red-600 rounded-lg hover:text-red-700 hover:bg-red-50 transition-colors group"
                        onclick="return confirm('Sei sicuro di voler uscire?')"
                    >
                        <i class="fas fa-sign-out-alt mr-3 text-base"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content area -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top bar for mobile -->
        <div class="lg:hidden bg-white border-b border-gray-200 px-4 py-3">
            <div class="flex items-center justify-between">
                <button 
                    @click="sidebarOpen = true"
                    class="text-gray-600 hover:text-gray-900"
                >
                    <i class="fas fa-bars text-xl"></i>
                </button>
                
                <div class="flex items-center space-x-4">
                    <!-- Notifications (mobile) -->
                    <button class="relative text-gray-600 hover:text-gray-900" x-data="{ hasNotifications: true }">
                        <i class="fas fa-bell text-lg"></i>
                        <span x-show="hasNotifications" class="absolute -top-1 -right-1 w-3 h-3 bg-red-500 rounded-full"></span>
                    </button>
                    
                    <!-- User menu (mobile) -->
                    <div class="relative" x-data="{ userMenuOpen: false }">
                        <button 
                            @click="userMenuOpen = !userMenuOpen"
                            class="flex items-center text-gray-600 hover:text-gray-900"
                        >
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-blue-600 text-sm"></i>
                            </div>
                        </button>
                        
                        <!-- User dropdown -->
                        <div 
                            x-show="userMenuOpen"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            @click.away="userMenuOpen = false"
                            class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 z-50"
                            x-cloak
                        >
                            <div class="py-1">
                                <a href="/profile" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-user mr-2"></i>
                                    Profilo
                                </a>
                                <a href="/settings" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="fas fa-cog mr-2"></i>
                                    Impostazioni
                                </a>
                                <div class="border-t border-gray-200"></div>
                                <a 
                                    href="/auth/logout" 
                                    class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50"
                                    onclick="return confirm('Sei sicuro di voler uscire?')"
                                >
                                    <i class="fas fa-sign-out-alt mr-2"></i>
                                    Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <main class="flex-1 overflow-y-auto">
            <!-- Il contenuto delle pagine verrà inserito qui -->
        </main>
    </div>
</div>

<!-- Notification area per toast -->
<div id="notification-area" class="fixed top-4 right-4 z-50 space-y-2">
    <!-- I toast verranno inseriti qui dinamicamente -->
</div>

<script>
// Funzioni per gestire le notifiche toast
window.showNotification = function(message, type = 'success') {
    const notificationArea = document.getElementById('notification-area');
    const notification = document.createElement('div');
    
    const bgColor = type === 'success' ? 'bg-green-500' : 
                   type === 'error' ? 'bg-red-500' : 
                   type === 'warning' ? 'bg-yellow-500' : 'bg-blue-500';
    
    const icon = type === 'success' ? 'fa-check-circle' : 
                type === 'error' ? 'fa-exclamation-circle' : 
                type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
    
    notification.className = `${bgColor} text-white px-6 py-4 rounded-lg shadow-lg max-w-sm transform transition-transform duration-300 translate-x-full`;
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${icon} mr-3"></i>
            <div class="flex-1">
                <p class="font-medium">${type.charAt(0).toUpperCase() + type.slice(1)}</p>
                <p class="text-sm opacity-90">${message}</p>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-white hover:text-gray-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    notificationArea.appendChild(notification);
    
    // Animazione di entrata
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Rimozione automatica dopo 5 secondi
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => notification.remove(), 300);
    }, 5000);
};

// Gestione notifiche in tempo reale (placeholder per WebSocket/SSE future)
window.initializeNotifications = function() {
    // TODO: Implementare WebSocket o Server-Sent Events per notifiche real-time
    console.log('Notification system initialized');
};

// Inizializza al caricamento della pagina
document.addEventListener('DOMContentLoaded', function() {
    window.initializeNotifications();
});
</script>