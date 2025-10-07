<?php
/**
 * Vista Gestione Membri Progetto
 * Mostra e gestisce i membri di un progetto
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
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            <a href="/users" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium transition-colors">Utenti</a>
                        <?php endif; ?>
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
            <!-- Breadcrumb -->
            <nav class="flex mb-6" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-3">
                    <li class="inline-flex items-center">
                        <a href="/dashboard" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
                            <i class="fas fa-home mr-2"></i>
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                            <a href="/projects" class="text-sm font-medium text-gray-700 hover:text-blue-600">Progetti</a>
                        </div>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                            <a href="/projects/<?= $project['id'] ?>" class="text-sm font-medium text-gray-700 hover:text-blue-600"><?= htmlspecialchars($project['name']) ?></a>
                        </div>
                    </li>
                    <li aria-current="page">
                        <div class="flex items-center">
                            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                            <span class="text-sm font-medium text-gray-500">Gestione Membri</span>
                        </div>
                    </li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="md:flex md:items-center md:justify-between mb-8">
                <div class="flex-1 min-w-0">
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-users mr-3 text-purple-600"></i>
                        Gestione Membri
                    </h1>
                    <p class="mt-2 text-gray-600">
                        Gestisci i membri del progetto "<strong><?= htmlspecialchars($project['name']) ?></strong>"
                    </p>
                </div>
                
                <div class="mt-4 flex space-x-3 md:mt-0 md:ml-4">
                    <a href="/projects/<?= $project['id'] ?>" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Torna al Progetto
                    </a>
                    
                    <button onclick="openAddMemberModal()" class="inline-flex items-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-user-plus mr-2"></i>
                        Aggiungi Membro
                    </button>
                </div>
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

            <!-- Grid con membri attuali e utenti disponibili -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                <!-- Membri Attuali -->
                <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-users mr-2 text-purple-600"></i>
                            Membri Attuali (<?= count($members) ?>)
                        </h3>
                    </div>
                    <div class="px-6 py-4">
                        <?php if (empty($members)): ?>
                            <div class="text-center py-8">
                                <i class="fas fa-user-slash text-gray-300 text-3xl mb-3"></i>
                                <p class="text-gray-500 text-sm">Nessun membro assegnato al progetto</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($members as $member): ?>
                                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                        <div class="flex items-center">
                                            <!-- Avatar -->
                                            <div class="flex-shrink-0 h-10 w-10 <?= $member['is_owner'] ? 'bg-yellow-100' : 'bg-gray-300' ?> rounded-full flex items-center justify-center">
                                                <?php if ($member['is_owner']): ?>
                                                    <i class="fas fa-crown text-yellow-600"></i>
                                                <?php else: ?>
                                                    <span class="text-sm font-medium text-gray-700">
                                                        <?= strtoupper(substr($member['username'], 0, 1)) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Info Utente -->
                                            <div class="ml-4">
                                                <div class="flex items-center">
                                                    <h4 class="text-sm font-medium text-gray-900">
                                                        <?= htmlspecialchars($member['username']) ?>
                                                    </h4>
                                                    
                                                    <?php if ($member['is_owner']): ?>
                                                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                                                            <i class="fas fa-crown mr-1"></i>
                                                            Proprietario
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="flex items-center text-xs text-gray-500 mt-1">
                                                    <span class="capitalize"><?= htmlspecialchars($member['user_role']) ?></span>
                                                    <span class="mx-2">•</span>
                                                    <span class="capitalize"><?= htmlspecialchars($member['project_role'] ?? 'member') ?></span>
                                                    <?php if (!empty($member['assigned_at'])): ?>
                                                        <span class="mx-2">•</span>
                                                        <span>Aggiunto il <?= date('d/m/Y', strtotime($member['assigned_at'])) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Azioni -->
                                        <div class="flex items-center space-x-2">
                                            <?php if (!$member['is_owner']): ?>
                                                <!-- Dropdown ruolo -->
                                                <select class="text-xs border-gray-300 rounded px-2 py-1" 
                                                        onchange="updateMemberRole(<?= $member['id'] ?>, this.value)"
                                                        data-member-id="<?= $member['id'] ?>">
                                                    <option value="tester" <?= ($member['project_role'] ?? 'tester') === 'tester' ? 'selected' : '' ?>>Tester</option>
                                                    <option value="manager" <?= ($member['project_role'] ?? 'tester') === 'manager' ? 'selected' : '' ?>>Manager</option>
                                                    <option value="viewer" <?= ($member['project_role'] ?? 'tester') === 'viewer' ? 'selected' : '' ?>>Viewer</option>
                                                </select>
                                                
                                                <!-- Bottone rimuovi -->
                                                <button onclick="removeMember(<?= $member['id'] ?>, '<?= addslashes($member['username']) ?>')" 
                                                        class="text-red-600 hover:text-red-800 p-1" 
                                                        title="Rimuovi membro">
                                                    <i class="fas fa-user-minus"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400 italic">Proprietario</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Utenti Disponibili -->
                <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-user-plus mr-2 text-green-600"></i>
                            Utenti Disponibili (<?= count($availableUsers) ?>)
                        </h3>
                    </div>
                    <div class="px-6 py-4">
                        <?php if (empty($availableUsers)): ?>
                            <div class="text-center py-8">
                                <i class="fas fa-users-slash text-gray-300 text-3xl mb-3"></i>
                                <p class="text-gray-500 text-sm">Tutti gli utenti sono già membri del progetto</p>
                            </div>
                        <?php else: ?>
                            <!-- Search bar -->
                            <div class="mb-4">
                                <div class="relative">
                                    <input type="text" 
                                           id="searchUsers" 
                                           placeholder="Cerca utenti..." 
                                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                                </div>
                            </div>
                            
                            <div class="space-y-3 max-h-96 overflow-y-auto" id="availableUsersList">
                                <?php foreach ($availableUsers as $user): ?>
                                    <div class="user-item flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors" 
                                         data-username="<?= htmlspecialchars(strtolower($user['username'])) ?>"
                                         data-email="<?= htmlspecialchars(strtolower($user['email'])) ?>">
                                        <div class="flex items-center">
                                            <!-- Avatar -->
                                            <div class="flex-shrink-0 h-8 w-8 bg-gray-300 rounded-full flex items-center justify-center">
                                                <span class="text-xs font-medium text-gray-700">
                                                    <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                                </span>
                                            </div>
                                            
                                            <!-- Info Utente -->
                                            <div class="ml-3">
                                                <h4 class="text-sm font-medium text-gray-900">
                                                    <?= htmlspecialchars($user['username']) ?>
                                                </h4>
                                                <div class="flex items-center text-xs text-gray-500">
                                                    <span><?= htmlspecialchars($user['email']) ?></span>
                                                    <span class="mx-2">•</span>
                                                    <span class="capitalize"><?= htmlspecialchars($user['role']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Bottone aggiungi -->
                                        <button onclick="addMemberQuick(<?= $user['id'] ?>, '<?= addslashes($user['username']) ?>')" 
                                                class="text-green-600 hover:text-green-800 p-1" 
                                                title="Aggiungi al progetto">
                                            <i class="fas fa-user-plus"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Statistiche membri -->
            <div class="mt-8 bg-white shadow-sm rounded-lg border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-chart-pie mr-2 text-blue-600"></i>
                        Statistiche Membri
                    </h3>
                </div>
                <div class="px-6 py-4">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <?php
                        $roleStats = [
                            'manager' => 0,
                            'tester' => 0,
                            'viewer' => 0,
                            'owner' => 0
                        ];
                        
                        foreach ($members as $member) {
                            if ($member['is_owner']) {
                                $roleStats['owner']++;
                            } else {
                                $role = $member['project_role'] ?? 'tester';
                                $roleStats[$role]++;
                            }
                        }
                        ?>
                        
                        <div class="text-center">
                            <div class="text-2xl font-bold text-yellow-600"><?= $roleStats['owner'] ?></div>
                            <div class="text-sm text-gray-500">Proprietari</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-blue-600"><?= $roleStats['manager'] ?></div>
                            <div class="text-sm text-gray-500">Manager</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-green-600"><?= $roleStats['tester'] ?></div>
                            <div class="text-sm text-gray-500">Tester</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-gray-600"><?= $roleStats['viewer'] ?></div>
                            <div class="text-sm text-gray-500">Viewer</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Aggiungi Membro -->
<div id="addMemberModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4">
                <i class="fas fa-user-plus mr-2"></i>
                Aggiungi Membro al Progetto
            </h3>
            <form id="addMemberForm">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Utente *</label>
                        <select name="user_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="">Seleziona un utente</option>
                            <?php foreach ($availableUsers as $user): ?>
                                <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ruolo nel Progetto</label>
                        <select name="role" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                            <option value="tester">Tester</option>
                            <option value="manager">Manager</option>
                            <option value="viewer">Viewer</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeAddMemberModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                        Annulla
                    </button>
                    <button type="submit" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-user-plus mr-2"></i>
                        Aggiungi Membro
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
const projectId = <?= $project['id'] ?>;

// Search functionality
document.getElementById('searchUsers').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const userItems = document.querySelectorAll('.user-item');
    
    userItems.forEach(item => {
        const username = item.dataset.username;
        const email = item.dataset.email;
        
        if (username.includes(searchTerm) || email.includes(searchTerm)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
});

// Modal functions
function openAddMemberModal() {
    document.getElementById('addMemberModal').classList.remove('hidden');
}

function closeAddMemberModal() {
    document.getElementById('addMemberModal').classList.add('hidden');
    document.getElementById('addMemberForm').reset();
}

// Quick add member
function addMemberQuick(userId, username) {
    if (confirm(`Aggiungere ${username} al progetto come Tester?`)) {
        addMemberToProject(userId, 'tester');
    }
}

// Add member to project
function addMemberToProject(userId, role) {
    const data = {
        user_id: userId,
        role: role
    };
    
    fetch(`/projects/${projectId}/members/add`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showToast('Membro aggiunto con successo', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } else {
            showToast('Errore: ' + (result.error || 'Errore sconosciuto'), 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Errore di connessione', 'error');
    });
}

// Remove member
function removeMember(userId, username) {
    if (confirm(`Rimuovere ${username} dal progetto?`)) {
        const data = {
            user_id: userId
        };
        
        fetch(`/projects/${projectId}/members/remove`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showToast('Membro rimosso con successo', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                showToast('Errore: ' + (result.error || 'Errore sconosciuto'), 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Errore di connessione', 'error');
        });
    }
}

// Update member role
function updateMemberRole(userId, newRole) {
    // TODO: Implementare API per aggiornamento ruolo
    console.log('Update role for user', userId, 'to', newRole);
    showToast('Aggiornamento ruolo: funzionalità in sviluppo', 'info');
}

// Handle add member form
document.getElementById('addMemberForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const userId = formData.get('user_id');
    const role = formData.get('role');
    
    if (!userId) {
        showToast('Seleziona un utente', 'error');
        return;
    }
    
    closeAddMemberModal();
    addMemberToProject(userId, role);
});

// Close modal on click outside
document.getElementById('addMemberModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddMemberModal();
    }
});

// Toast notifications
function showToast(message, type = 'info') {
    const toastContainer = getOrCreateToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `flex items-center p-4 mb-4 text-sm rounded-lg shadow-lg transition-all duration-300`;
    
    const colors = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white', 
        info: 'bg-blue-500 text-white'
    };
    
    const icons = {
        success: 'fas fa-check-circle',
        error: 'fas fa-exclamation-circle',
        info: 'fas fa-info-circle'
    };
    
    toast.classList.add(...colors[type].split(' '));
    
    toast.innerHTML = `
        <i class="${icons[type]} mr-2"></i>
        <span>${escapeHtml(message)}</span>
        <button class="ml-auto text-white hover:text-gray-200" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    toastContainer.appendChild(toast);
    
    setTimeout(() => {
        if (toast.parentElement) {
            toast.remove();
        }
    }, 5000);
}

function getOrCreateToastContainer() {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'fixed top-4 right-4 z-50 max-w-sm';
        document.body.appendChild(container);
    }
    return container;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

console.log('Gestione membri caricata per progetto:', projectId);
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>