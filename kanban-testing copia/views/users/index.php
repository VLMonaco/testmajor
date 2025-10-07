<?php
/**
 * Vista Lista Utenti
 * Mostra tutti gli utenti del sistema (solo per admin)
 */

// Ottiamo i dati necessari
$currentUser = AuthMiddleware::getCurrentUser();

// Messaggi di feedback
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

include VIEWS_PATH . '/layouts/header.php'; 
?>

<div class="min-h-screen bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <a href="/dashboard" class="flex items-center">
                            <i class="fas fa-tasks text-blue-600 text-xl"></i>
                            <span class="ml-2 text-xl font-bold text-gray-900">Majorbit Area testing</span>
                        </a>
                    </div>
                    <div class="ml-6 flex space-x-8">
                        <a href="/dashboard" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium transition-colors">
                            <i class="fas fa-home mr-1"></i>
                            Dashboard
                        </a>
                        <a href="/projects" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium transition-colors">
                            <i class="fas fa-project-diagram mr-1"></i>
                            Progetti
                        </a>
                        <a href="/test-cases" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium transition-colors">Test Cases</a>
                        <a href="/reports" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium transition-colors">Report</a>
                        <a href="/users" class="text-blue-600 border-b-2 border-blue-600 px-1 pt-1 text-sm font-medium">Utenti</a>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Ciao, <strong><?= htmlspecialchars($currentUser['username']) ?></strong>!</span>
                    <span class="text-sm text-gray-500 capitalize"><?= htmlspecialchars($currentUser['role']) ?></span>
                    <a href="/auth/logout" class="text-red-600 hover:text-red-800">
                        <i class="fas fa-sign-out-alt mr-1"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
            <!-- Header -->
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-users mr-3 text-blue-600"></i>
                        Gestione Utenti
                    </h1>
                    <p class="mt-2 text-gray-600">
                        Gestisci tutti gli utenti della piattaforma
                    </p>
                </div>
                
                <a href="/users/create" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                    <i class="fas fa-user-plus mr-2"></i>
                    Nuovo Utente
                </a>
            </div>

            <!-- Messaggi di feedback -->
            <?php if ($error): ?>
                <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                    <div class="flex">
                        <i class="fas fa-exclamation-circle mr-2 mt-0.5"></i>
                        <div><?= htmlspecialchars($error) ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                    <div class="flex">
                        <i class="fas fa-check-circle mr-2 mt-0.5"></i>
                        <div><?= htmlspecialchars($success) ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Filtri e search -->
            <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cerca utenti</label>
                        <div class="relative">
                            <input type="text" id="searchUsers" placeholder="Username o email..." 
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ruolo</label>
                        <select id="filterRole" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Tutti i ruoli</option>
                            <option value="admin">Admin</option>
                            <option value="project_manager">Project Manager</option>
                            <option value="tester">Tester</option>
                            <option value="viewer">Viewer</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ordinamento</label>
                        <select id="sortBy" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="username">Username</option>
                            <option value="email">Email</option>
                            <option value="role">Ruolo</option>
                            <option value="created_at">Data Creazione</option>
                        </select>
                    </div>
                    
                    <div class="flex items-end">
                        <button onclick="applyFilters()" class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                            <i class="fas fa-filter mr-2"></i>
                            Applica Filtri
                        </button>
                    </div>
                </div>
            </div>

            <!-- Statistiche rapide -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <?php
                $roleStats = [];
                foreach ($users as $user) {
                    $role = $user['role'];
                    $roleStats[$role] = ($roleStats[$role] ?? 0) + 1;
                }
                ?>
                
                <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-users text-blue-600"></i>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Utenti Totali</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= count($users) ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-user-shield text-red-600"></i>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Admin</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $roleStats['admin'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-user-tie text-purple-600"></i>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Project Manager</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $roleStats['project_manager'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-vial text-green-600"></i>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Tester</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $roleStats['tester'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabella utenti -->
            <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-table mr-2 text-gray-600"></i>
                        Lista Utenti
                    </h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200" id="usersTable">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Utente
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Ruolo
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Progetti
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Ultima Attività
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Azioni
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($users as $user): ?>
                                <tr class="user-row hover:bg-gray-50" 
                                    data-username="<?= htmlspecialchars(strtolower($user['username'])) ?>"
                                    data-email="<?= htmlspecialchars(strtolower($user['email'])) ?>"
                                    data-role="<?= htmlspecialchars($user['role']) ?>">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <div class="h-10 w-10 rounded-full <?php
                                                    switch($user['role']) {
                                                        case 'admin': echo 'bg-red-100'; break;
                                                        case 'project_manager': echo 'bg-purple-100'; break;
                                                        case 'tester': echo 'bg-green-100'; break;
                                                        default: echo 'bg-gray-100';
                                                    }
                                                ?> flex items-center justify-center">
                                                    <span class="text-sm font-medium <?php
                                                        switch($user['role']) {
                                                            case 'admin': echo 'text-red-700'; break;
                                                            case 'project_manager': echo 'text-purple-700'; break;
                                                            case 'tester': echo 'text-green-700'; break;
                                                            default: echo 'text-gray-700';
                                                        }
                                                    ?>">
                                                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">
                                                    <?= htmlspecialchars($user['username']) ?>
                                                    <?php if ($user['id'] == $currentUser['id']): ?>
                                                        <span class="ml-1 text-xs text-blue-600">(Tu)</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    <?= htmlspecialchars($user['email']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php
                                            switch($user['role']) {
                                                case 'admin': echo 'bg-red-100 text-red-800'; break;
                                                case 'project_manager': echo 'bg-purple-100 text-purple-800'; break;
                                                case 'tester': echo 'bg-green-100 text-green-800'; break;
                                                case 'viewer': echo 'bg-gray-100 text-gray-800'; break;
                                                default: echo 'bg-gray-100 text-gray-800';
                                            }
                                        ?>">
                                            <i class="fas <?php
                                                switch($user['role']) {
                                                    case 'admin': echo 'fa-user-shield'; break;
                                                    case 'project_manager': echo 'fa-user-tie'; break;
                                                    case 'tester': echo 'fa-vial'; break;
                                                    case 'viewer': echo 'fa-eye'; break;
                                                    default: echo 'fa-user';
                                                }
                                            ?> mr-1"></i>
                                            <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <div class="flex items-center">
                                            <i class="fas fa-project-diagram mr-2 text-gray-400"></i>
                                            <span class="font-medium"><?= $user['owned_projects'] ?? 0 ?></span>
                                            <span class="text-gray-500 mx-1">owned,</span>
                                            <span class="font-medium"><?= $user['member_projects'] ?? 0 ?></span>
                                            <span class="text-gray-500">member</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <div class="flex items-center">
                                            <i class="fas fa-clock mr-2 text-gray-400"></i>
                                            <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center space-x-2">
                                            <a href="/users/<?= $user['id'] ?>/edit" 
                                               class="text-blue-600 hover:text-blue-900 p-1" 
                                               title="Modifica utente">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            
                                            <?php if ($user['id'] != $currentUser['id']): ?>
                                                <button onclick="deleteUser(<?= $user['id'] ?>, '<?= addslashes($user['username']) ?>')" 
                                                        class="text-red-600 hover:text-red-900 p-1" 
                                                        title="Elimina utente">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-gray-400 p-1" title="Non puoi eliminare te stesso">
                                                    <i class="fas fa-ban"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
// Search and filter functionality
document.getElementById('searchUsers').addEventListener('input', applyFilters);
document.getElementById('filterRole').addEventListener('change', applyFilters);

function applyFilters() {
    const searchTerm = document.getElementById('searchUsers').value.toLowerCase();
    const roleFilter = document.getElementById('filterRole').value;
    const rows = document.querySelectorAll('.user-row');
    
    rows.forEach(row => {
        const username = row.dataset.username;
        const email = row.dataset.email;
        const role = row.dataset.role;
        
        const matchesSearch = username.includes(searchTerm) || email.includes(searchTerm);
        const matchesRole = !roleFilter || role === roleFilter;
        
        if (matchesSearch && matchesRole) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Delete user
function deleteUser(userId, username) {
    if (confirm(`Sei sicuro di voler eliminare l'utente "${username}"?\n\nQuesta azione non può essere annullata e rimuoverà l'utente da tutti i progetti.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/users/${userId}/delete`;
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = 'dummy'; // TODO: Implementare CSRF protection
        
        form.appendChild(csrfToken);
        document.body.appendChild(form);
        form.submit();
    }
}

// Sort table
document.getElementById('sortBy').addEventListener('change', function() {
    const sortBy = this.value;
    const table = document.getElementById('usersTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('.user-row'));
    
    rows.sort((a, b) => {
        let aValue, bValue;
        
        switch(sortBy) {
            case 'username':
                aValue = a.dataset.username;
                bValue = b.dataset.username;
                break;
            case 'email':
                aValue = a.dataset.email;
                bValue = b.dataset.email;
                break;
            case 'role':
                aValue = a.dataset.role;
                bValue = b.dataset.role;
                break;
            case 'created_at':
                aValue = a.querySelector('td:nth-child(4)').textContent.trim();
                bValue = b.querySelector('td:nth-child(4)').textContent.trim();
                break;
        }
        
        return aValue.localeCompare(bValue);
    });
    
    // Reorder rows
    rows.forEach(row => tbody.appendChild(row));
});

console.log('Users management loaded with', <?= count($users) ?>, 'users');
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>