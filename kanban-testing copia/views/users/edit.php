<?php
/**
 * Vista Modifica Utente
 * Form per modificare un utente esistente (solo admin)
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
    <div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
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
                            <a href="/users" class="text-sm font-medium text-gray-700 hover:text-blue-600">Utenti</a>
                        </div>
                    </li>
                    <li aria-current="page">
                        <div class="flex items-center">
                            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                            <span class="text-sm font-medium text-gray-500">Modifica <?= htmlspecialchars($user['username']) ?></span>
                        </div>
                    </li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="md:flex md:items-center md:justify-between mb-8">
                <div class="flex-1 min-w-0">
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-user-edit mr-3 text-blue-600"></i>
                        Modifica Utente
                    </h1>
                    <p class="mt-2 text-gray-600">
                        Modifica le informazioni di <strong><?= htmlspecialchars($user['username']) ?></strong>
                    </p>
                </div>
                
                <div class="mt-4 flex space-x-3 md:mt-0 md:ml-4">
                    <a href="/users" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Torna alla Lista
                    </a>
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

            <!-- Form Modifica Utente -->
            <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-user-circle mr-2 text-blue-600"></i>
                            Informazioni Utente
                        </h3>
                        
                        <!-- Info account -->
                        <div class="text-sm text-gray-500">
                            <div class="flex items-center">
                                <i class="fas fa-calendar mr-1"></i>
                                Creato il <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="/users/<?= $user['id'] ?>" class="px-6 py-4">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        
                        <!-- Username -->
                        <div class="sm:col-span-1">
                            <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                                Username *
                            </label>
                            <div class="relative">
                                <input type="text" 
                                       id="username" 
                                       name="username" 
                                       required 
                                       value="<?= htmlspecialchars($user['username']) ?>"
                                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <i class="fas fa-user absolute left-3 top-3 text-gray-400"></i>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="sm:col-span-1">
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Email *
                            </label>
                            <div class="relative">
                                <input type="email" 
                                       id="email" 
                                       name="email" 
                                       required 
                                       value="<?= htmlspecialchars($user['email']) ?>"
                                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <i class="fas fa-envelope absolute left-3 top-3 text-gray-400"></i>
                            </div>
                        </div>

                        <!-- Ruolo -->
                        <div class="sm:col-span-1">
                            <label for="role" class="block text-sm font-medium text-gray-700 mb-2">
                                Ruolo *
                            </label>
                            <select id="role" 
                                    name="role" 
                                    required 
                                    <?= $user['id'] == $currentUser['id'] ? 'disabled title="Non puoi modificare il tuo ruolo"' : '' ?>
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 <?= $user['id'] == $currentUser['id'] ? 'bg-gray-100' : '' ?>">
                                <option value="viewer" <?= $user['role'] === 'viewer' ? 'selected' : '' ?>>
                                    Viewer
                                </option>
                                <option value="tester" <?= $user['role'] === 'tester' ? 'selected' : '' ?>>
                                    Tester
                                </option>
                                <option value="project_manager" <?= $user['role'] === 'project_manager' ? 'selected' : '' ?>>
                                    Project Manager
                                </option>
                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>
                                    Admin
                                </option>
                            </select>
                            
                            <?php if ($user['id'] == $currentUser['id']): ?>
                                <input type="hidden" name="role" value="<?= $user['role'] ?>">
                                <p class="mt-1 text-xs text-gray-500">Non puoi modificare il tuo ruolo</p>
                            <?php endif; ?>
                        </div>

                        <!-- Status Account -->
                        <div class="sm:col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Status Account
                            </label>
                            <div class="flex items-center p-3 bg-green-50 border border-green-200 rounded-lg">
                                <i class="fas fa-check-circle text-green-600 mr-2"></i>
                                <span class="text-green-800 text-sm font-medium">Attivo</span>
                            </div>
                        </div>

                        <!-- Nuova Password (opzionale) -->
                        <div class="sm:col-span-2">
                            <div class="border-t border-gray-200 pt-6">
                                <h4 class="text-lg font-medium text-gray-900 mb-4">
                                    <i class="fas fa-key mr-2 text-yellow-600"></i>
                                    Cambia Password (opzionale)
                                </h4>
                                
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                            Nuova Password
                                        </label>
                                        <div class="relative">
                                            <input type="password" 
                                                   id="password" 
                                                   name="password" 
                                                   minlength="6"
                                                   class="w-full pl-10 pr-12 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                   placeholder="Lascia vuoto per non modificare">
                                            <i class="fas fa-lock absolute left-3 top-3 text-gray-400"></i>
                                            <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                                                <i class="fas fa-eye" id="passwordToggleIcon"></i>
                                            </button>
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500">Minimo 6 caratteri</p>
                                    </div>

                                    <div>
                                        <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-2">
                                            Conferma Nuova Password
                                        </label>
                                        <div class="relative">
                                            <input type="password" 
                                                   id="password_confirm" 
                                                   name="password_confirm" 
                                                   minlength="6"
                                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                   placeholder="Ripeti la nuova password">
                                            <i class="fas fa-lock absolute left-3 top-3 text-gray-400"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Azioni -->
                    <div class="mt-8 flex justify-between items-center pt-6 border-t border-gray-200">
                        <div class="flex space-x-3">
                            <a href="/users" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                                <i class="fas fa-times mr-2"></i>
                                Annulla
                            </a>
                        </div>
                        
                        <div class="flex space-x-3">
                            <?php if ($user['id'] != $currentUser['id']): ?>
                                <button type="button" 
                                        onclick="deleteUser(<?= $user['id'] ?>, '<?= addslashes($user['username']) ?>')" 
                                        class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors">
                                    <i class="fas fa-trash mr-2"></i>
                                    Elimina Utente
                                </button>
                            <?php endif; ?>
                            
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                                <i class="fas fa-save mr-2"></i>
                                Salva Modifiche
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Statistiche utente -->
            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Progetti -->
                <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-project-diagram mr-2 text-blue-600"></i>
                            Progetti
                        </h3>
                    </div>
                    <div class="px-6 py-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center">
                                <div class="text-2xl font-bold text-blue-600"><?= $user['owned_projects'] ?? 0 ?></div>
                                <div class="text-sm text-gray-500">Proprietario</div>
                            </div>
                            <div class="text-center">
                                <div class="text-2xl font-bold text-purple-600"><?= $user['member_projects'] ?? 0 ?></div>
                                <div class="text-sm text-gray-500">Membro</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attività recente -->
                <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-clock mr-2 text-green-600"></i>
                            Attività
                        </h3>
                    </div>
                    <div class="px-6 py-4">
                        <div class="space-y-3">
                            <div class="flex items-center text-sm">
                                <i class="fas fa-user-plus text-green-500 mr-2"></i>
                                <span class="text-gray-600">Account creato il</span>
                                <span class="ml-auto font-medium"><?= date('d/m/Y', strtotime($user['created_at'])) ?></span>
                            </div>
                            
                            <div class="flex items-center text-sm">
                                <i class="fas fa-shield-alt text-blue-500 mr-2"></i>
                                <span class="text-gray-600">Ruolo attuale</span>
                                <span class="ml-auto font-medium capitalize"><?= str_replace('_', ' ', $user['role']) ?></span>
                            </div>
                            
                            <div class="flex items-center text-sm">
                                <i class="fas fa-envelope text-purple-500 mr-2"></i>
                                <span class="text-gray-600">Email verificata</span>
                                <span class="ml-auto font-medium text-green-600">Sì</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Info di sicurezza -->
            <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                <div class="flex">
                    <i class="fas fa-exclamation-triangle text-yellow-600 mr-2 mt-0.5"></i>
                    <div class="text-yellow-800 text-sm">
                        <h4 class="font-medium mb-1">Modifiche Importanti</h4>
                        <ul class="list-disc ml-4 space-y-1">
                            <li>La modifica del ruolo ha effetto immediato</li>
                            <li>La modifica della password disconnetterà l'utente da tutte le sessioni</li>
                            <li>L'eliminazione dell'utente rimuoverà l'accesso a tutti i progetti</li>
                            <?php if ($user['id'] == $currentUser['id']): ?>
                                <li><strong>Stai modificando il tuo account</strong> - alcune opzioni sono limitate</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Conferma Eliminazione -->
<div id="deleteUserModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-900 text-center mb-4">
                Elimina Utente
            </h3>
            <p class="text-sm text-gray-500 text-center mb-6">
                Sei sicuro di voler eliminare l'utente <strong id="deleteUserName"></strong>?
                <br><br>
                Questa azione:
            </p>
            <ul class="text-sm text-gray-600 list-disc ml-6 mb-6">
                <li>Non può essere annullata</li>
                <li>Rimuoverà l'utente da tutti i progetti</li>
                <li>Trasferirà i progetti di proprietà all'admin</li>
                <li>Disconnetterà l'utente da tutte le sessioni</li>
            </ul>
            
            <div class="flex justify-center space-x-3">
                <button onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                    Annulla
                </button>
                <form id="deleteUserForm" method="POST" style="display: inline;">
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-trash mr-2"></i>
                        Elimina Definitivamente
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
// Toggle password visibility
function togglePassword(fieldId) {
    const passwordField = document.getElementById(fieldId);
    const toggleIcon = document.getElementById('passwordToggleIcon');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        toggleIcon.className = 'fas fa-eye-slash';
    } else {
        passwordField.type = 'password';
        toggleIcon.className = 'fas fa-eye';
    }
}

// Validate password confirmation
document.getElementById('password_confirm').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    
    if (password && confirmPassword && password !== confirmPassword) {
        this.setCustomValidity('Le password non corrispondono');
        this.classList.add('border-red-500');
    } else {
        this.setCustomValidity('');
        this.classList.remove('border-red-500');
    }
});

// Clear password confirm when main password changes
document.getElementById('password').addEventListener('input', function() {
    const confirmField = document.getElementById('password_confirm');
    if (this.value === '') {
        confirmField.value = '';
        confirmField.classList.remove('border-red-500');
        confirmField.setCustomValidity('');
    }
});

// Delete user modal
function deleteUser(userId, username) {
    document.getElementById('deleteUserName').textContent = username;
    document.getElementById('deleteUserForm').action = `/users/${userId}/delete`;
    document.getElementById('deleteUserModal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteUserModal').classList.add('hidden');
}

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('password_confirm').value;
    
    // Only validate passwords if new password is provided
    if (password && password !== confirmPassword) {
        e.preventDefault();
        alert('Le password non corrispondono');
        document.getElementById('password_confirm').focus();
        return false;
    }
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    if (submitBtn) {
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';
        submitBtn.disabled = true;
        
        // Reset if form validation fails
        setTimeout(() => {
            if (!this.checkValidity()) {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        }, 100);
    }
});

// Close modal on click outside
document.getElementById('deleteUserModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteModal();
    }
});

// Escape key to close modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDeleteModal();
    }
});

console.log('User edit form loaded for user:', <?= $user['id'] ?>);
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>