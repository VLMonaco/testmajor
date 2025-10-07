<?php
/**
 * Vista Creazione Utente
 * Form per creare un nuovo utente (solo admin)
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
                            <span class="text-sm font-medium text-gray-500">Nuovo Utente</span>
                        </div>
                    </li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="md:flex md:items-center md:justify-between mb-8">
                <div class="flex-1 min-w-0">
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-user-plus mr-3 text-blue-600"></i>
                        Nuovo Utente
                    </h1>
                    <p class="mt-2 text-gray-600">
                        Crea un nuovo account utente per la piattaforma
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

            <!-- Form Creazione Utente -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-user-plus mr-2"></i>
                        Informazioni Utente
                    </h3>
                </div>
                <form method="POST" action="/users" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Username -->
                        <div>
                            <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                                Username <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="username" 
                                name="username" 
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Inserisci username"
                                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            >
                            <p class="mt-1 text-sm text-gray-500">Username univoco per l'accesso</p>
                        </div>

                        <!-- Email -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Email <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="utente@esempio.com"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            >
                        </div>

                        <!-- Nome -->
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                                Nome
                            </label>
                            <input 
                                type="text" 
                                id="first_name" 
                                name="first_name"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Nome"
                                value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                            >
                        </div>

                        <!-- Cognome -->
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                                Cognome
                            </label>
                            <input 
                                type="text" 
                                id="last_name" 
                                name="last_name"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Cognome"
                                value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                            >
                        </div>

                        <!-- Password -->
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                Password <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Password sicura"
                                minlength="6"
                            >
                            <p class="mt-1 text-sm text-gray-500">Minimo 6 caratteri</p>
                        </div>

                        <!-- Conferma Password -->
                        <div>
                            <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-2">
                                Conferma Password <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="password" 
                                id="password_confirm" 
                                name="password_confirm" 
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                                placeholder="Ripeti la password"
                                minlength="6"
                            >
                        </div>

                        <!-- Ruolo -->
                        <div>
                            <label for="role" class="block text-sm font-medium text-gray-700 mb-2">
                                Ruolo <span class="text-red-500">*</span>
                            </label>
                            <select 
                                id="role" 
                                name="role" 
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            >
                                <option value="">Seleziona ruolo</option>
                                <option value="tester" <?= ($_POST['role'] ?? '') === 'tester' ? 'selected' : '' ?>>
                                    Tester
                                </option>
                                <option value="project_manager" <?= ($_POST['role'] ?? '') === 'project_manager' ? 'selected' : '' ?>>
                                    Project Manager
                                </option>
                                <?php if ($currentUser['role'] === 'admin'): ?>
                                <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
                                    Administrator
                                </option>
                                <?php endif; ?>
                            </select>
                            <p class="mt-1 text-sm text-gray-500">
                                <strong>Tester:</strong> Può eseguire test<br>
                                <strong>Project Manager:</strong> Può gestire progetti e test<br>
                                <strong>Admin:</strong> Accesso completo al sistema
                            </p>
                        </div>

                        <!-- Status -->
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                                Status
                            </label>
                            <select 
                                id="status" 
                                name="status"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            >
                                <option value="active" <?= ($_POST['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>
                                    Attivo
                                </option>
                                <option value="inactive" <?= ($_POST['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                                    Inattivo
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Note -->
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                            Note
                        </label>
                        <textarea 
                            id="notes" 
                            name="notes" 
                            rows="3"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                            placeholder="Note aggiuntive sull'utente (opzionale)"
                        ><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="/users" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                            <i class="fas fa-times mr-2"></i>
                            Annulla
                        </a>
                        
                        <button 
                            type="submit" 
                            class="inline-flex items-center px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                        >
                            <i class="fas fa-user-plus mr-2"></i>
                            Crea Utente
                        </button>
                    </div>
                </form>
            </div>

            <!-- Informazioni Aggiuntive -->
            <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
                <div class="flex">
                    <i class="fas fa-info-circle text-blue-600 mr-3 mt-0.5"></i>
                    <div>
                        <h3 class="text-lg font-medium text-blue-900">Informazioni sui Ruoli</h3>
                        <div class="mt-2 text-blue-700 text-sm space-y-1">
                            <p><strong>Tester:</strong> Può visualizzare progetti assegnati, eseguire test cases e aggiornare i risultati</p>
                            <p><strong>Project Manager:</strong> Può creare e gestire progetti, assegnare test cases, gestire membri team</p>
                            <p><strong>Administrator:</strong> Accesso completo: gestione utenti, configurazione sistema, tutti i progetti</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validazione password match
document.getElementById('password_confirm').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirm = this.value;
    
    if (confirm && password !== confirm) {
        this.setCustomValidity('Le password non corrispondono');
        this.classList.add('border-red-500');
        this.classList.remove('border-gray-300');
    } else {
        this.setCustomValidity('');
        this.classList.remove('border-red-500');
        this.classList.add('border-gray-300');
    }
});

// Validazione lunghezza password
document.getElementById('password').addEventListener('input', function() {
    const confirm = document.getElementById('password_confirm');
    if (confirm.value) {
        confirm.dispatchEvent(new Event('input'));
    }
});
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>