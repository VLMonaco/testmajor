<?php include VIEWS_PATH . '/layouts/header.php'; ?>

<div class="min-h-screen bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <a href="/dashboard" class="flex items-center">
                            <i class="fas fa-tasks text-blue-600 text-xl"></i>
                            <span class="ml-2 text-xl font-bold text-gray-900">Kanban Testing</span>
                        </a>
                    </div>
                    <div class="ml-6 flex space-x-8">
                        <a href="/dashboard" class="nav-link">
                            <i class="fas fa-home mr-1"></i>
                            Dashboard
                        </a>
                        <a href="/projects" class="nav-link">
                            <i class="fas fa-project-diagram mr-1"></i>
                            Progetti
                        </a>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                <span class="text-gray-700">Ciao, <?= htmlspecialchars(is_array($currentUser) ? 
                (trim(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? '')) ?: $currentUser['username'] ?? 'Utente') : 
                $currentUser->getFullName()) ?>!</span>
                    <span class="text-sm text-gray-500">(<?= htmlspecialchars(is_array($currentUser) ? $currentUser['role'] : $currentUser->role) ?>)</span>
                    <a href="/auth/logout" class="text-red-600 hover:text-red-800">
                        <i class="fas fa-sign-out-alt mr-1"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="max-w-3xl mx-auto py-6 sm:px-6 lg:px-8">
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
                    <li aria-current="page">
                        <div class="flex items-center">
                            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                            <span class="text-sm font-medium text-gray-500">Nuovo Progetto</span>
                        </div>
                    </li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">
                    <i class="fas fa-plus-circle mr-2"></i>
                    Nuovo Progetto
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Crea un nuovo progetto di testing con board Kanban
                </p>
            </div>

            <!-- Form -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-6">
                    <?php if (isset($error)): ?>
                        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex">
                                <i class="fas fa-exclamation-circle text-red-400 mr-2 mt-0.5"></i>
                                <div class="text-red-700 text-sm"><?= $error ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($success)): ?>
                        <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                            <div class="flex">
                                <i class="fas fa-check-circle text-green-400 mr-2 mt-0.5"></i>
                                <div class="text-green-700 text-sm"><?= $success ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/projects" x-data="{ loading: false }" @submit="loading = true">
                        <div class="space-y-6">
                            <!-- Nome progetto -->
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-project-diagram mr-1"></i>
                                    Nome Progetto *
                                </label>
                                <input 
                                    type="text" 
                                    id="name" 
                                    name="name" 
                                    required 
                                    value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                    class="input-field"
                                    placeholder="Es: Testing App Mobile v2.0"
                                >
                                <p class="text-xs text-gray-500 mt-1">Almeno 3 caratteri, nome descrittivo del progetto</p>
                            </div>

                            <!-- Descrizione -->
                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-align-left mr-1"></i>
                                    Descrizione
                                </label>
                                <textarea 
                                    id="description" 
                                    name="description" 
                                    rows="4" 
                                    class="input-field"
                                    placeholder="Descrivi obiettivi, scope e dettagli del progetto di testing..."
                                ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                            </div>

                            <!-- Status -->
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-flag mr-1"></i>
                                    Status Iniziale
                                </label>
                                <select id="status" name="status" class="input-field">
                                    <option value="active" <?= (($_POST['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>
                                        🚀 Active - Progetto attivo
                                    </option>
                                    <option value="completed" <?= (($_POST['status'] ?? '') === 'completed') ? 'selected' : '' ?>>
                                        ✅ Completed - Progetto completato
                                    </option>
                                    <option value="archived" <?= (($_POST['status'] ?? '') === 'archived') ? 'selected' : '' ?>>
                                        📦 Archived - Progetto archiviato
                                    </option>
                                </select>
                            </div>

                            <!-- Date -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Data inizio -->
                                <div>
                                    <label for="start_date" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-calendar-alt mr-1"></i>
                                        Data Inizio
                                    </label>
                                    <input 
                                        type="date" 
                                        id="start_date" 
                                        name="start_date" 
                                        value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>"
                                        class="input-field"
                                    >
                                </div>

                                <!-- Data fine -->
                                <div>
                                    <label for="end_date" class="block text-sm font-medium text-gray-700 mb-2">
                                        <i class="fas fa-calendar-check mr-1"></i>
                                        Data Fine Prevista
                                    </label>
                                    <input 
                                        type="date" 
                                        id="end_date" 
                                        name="end_date" 
                                        value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>"
                                        class="input-field"
                                    >
                                </div>
                            </div>

                            <!-- Info box -->
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <div class="flex">
                                    <i class="fas fa-info-circle text-blue-400 mr-2 mt-0.5"></i>
                                    <div class="text-blue-800 text-sm">
                                        <h4 class="font-medium mb-1">Cosa succede dopo la creazione?</h4>
                                        <ul class="text-xs space-y-1">
                                            <li>• Verranno create automaticamente le colonne Kanban di default (To Do, In Progress, Testing, Done)</li>
                                            <li>• Sarai automaticamente il proprietario del progetto</li>
                                            <li>• Potrai aggiungere membri al team e creare test cases</li>
                                            <li>• Avrai accesso alla board Kanban per gestire i test</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Azioni -->
                        <div class="flex items-center justify-between pt-6 border-t border-gray-200 mt-8">
                            <a href="/projects" class="btn-secondary">
                                <i class="fas fa-arrow-left mr-2"></i>
                                Annulla
                            </a>
                            
                            <button 
                                type="submit" 
                                :disabled="loading"
                                class="btn-primary disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span x-show="!loading">
                                    <i class="fas fa-save mr-2"></i>
                                    Crea Progetto
                                </span>
                                <span x-show="loading" x-cloak>
                                    <i class="fas fa-spinner fa-spin mr-2"></i>
                                    Creazione in corso...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Help section -->
            <div class="mt-8 bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    <i class="fas fa-question-circle mr-2"></i>
                    Hai bisogno di aiuto?
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                    <div>
                        <h4 class="font-medium text-gray-900 mb-2">Gestione Progetti</h4>
                        <p>I progetti ti permettono di organizzare i test case in board Kanban per un testing efficace e collaborativo.</p>
                    </div>
                    <div>
                        <h4 class="font-medium text-gray-900 mb-2">Ruoli e Permessi</h4>
                        <p>Come proprietario potrai aggiungere membri al team, assegnare test case e monitorare i progressi.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validazione date
document.getElementById('start_date').addEventListener('change', function() {
    const startDate = this.value;
    const endDateInput = document.getElementById('end_date');
    
    if (startDate) {
        endDateInput.min = startDate;
    }
});

document.getElementById('end_date').addEventListener('change', function() {
    const endDate = this.value;
    const startDateInput = document.getElementById('start_date');
    
    if (endDate) {
        startDateInput.max = endDate;
    }
});
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>