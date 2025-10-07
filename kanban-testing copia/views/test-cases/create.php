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
                            <span class="ml-2 text-xl font-bold text-gray-900">Majorbit Area testing</span>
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
                        <a href="/test-cases" class="nav-link">
                            <i class="fas fa-tasks mr-1"></i>
                            Test Cases
                        </a>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Ciao, <?= htmlspecialchars($currentUser->getFullName()) ?>!</span>
                    <a href="/auth/logout" class="text-red-600 hover:text-red-800">
                        <i class="fas fa-sign-out-alt mr-1"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="max-w-4xl mx-auto py-6 px-4">
        <!-- Breadcrumb -->
        <nav class="flex mb-6" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="/dashboard" class="text-gray-700 hover:text-blue-600">Dashboard</a>
                </li>
                <li>
                    <div class="flex items-center">
                        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                        <a href="/test-cases" class="text-gray-700 hover:text-blue-600">Test Cases</a>
                    </div>
                </li>
                <li aria-current="page">
                    <div class="flex items-center">
                        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                        <span class="text-gray-500">Nuovo Test Case</span>
                    </div>
                </li>
            </ol>
        </nav>

        <h1 class="text-2xl font-bold text-gray-900 mb-6">Nuovo Test Case</h1>
        
        <!-- Messaggi di feedback -->
        <?php if (!empty($error)): ?>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <div class="flex">
                    <i class="fas fa-exclamation-circle text-red-400 mr-3 mt-0.5"></i>
                    <div class="text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                <div class="flex">
                    <i class="fas fa-check-circle text-green-400 mr-3 mt-0.5"></i>
                    <div class="text-sm text-green-700"><?= htmlspecialchars($success) ?></div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="/test-cases/store" class="space-y-6">
                <!-- Selezione progetto -->
                <div>
                    <label for="project_id" class="block text-sm font-medium text-gray-700 mb-1">
                        Progetto <span class="text-red-500">*</span>
                    </label>
                    <select id="project_id" name="project_id" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                        <option value="">Seleziona un progetto</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?= $project->id ?>" <?= (isset($_POST['project_id']) && $_POST['project_id'] == $project->id) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($project->name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Titolo -->
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1">
                        Titolo <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="title" name="title" required
                           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                           placeholder="Inserisci il titolo del test case">
                </div>

                <!-- Descrizione -->
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">
                        Descrizione
                    </label>
                    <textarea id="description" name="description" rows="4"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                              placeholder="Descrizione dettagliata del test case"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <!-- Row con Priorità e Status -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Priorità -->
                    <div>
                        <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">
                            Priorità
                        </label>
                        <select id="priority" name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            <option value="low" <?= (isset($_POST['priority']) && $_POST['priority'] === 'low') ? 'selected' : '' ?>>Bassa</option>
                            <option value="medium" <?= (!isset($_POST['priority']) || $_POST['priority'] === 'medium') ? 'selected' : '' ?>>Media</option>
                            <option value="high" <?= (isset($_POST['priority']) && $_POST['priority'] === 'high') ? 'selected' : '' ?>>Alta</option>
                            <option value="critical" <?= (isset($_POST['priority']) && $_POST['priority'] === 'critical') ? 'selected' : '' ?>>Critica</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div>
                        <label for="test_status" class="block text-sm font-medium text-gray-700 mb-1">
                            Status
                        </label>
                        <select id="test_status" name="test_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            <option value="not_started" <?= (!isset($_POST['test_status']) || $_POST['test_status'] === 'not_started') ? 'selected' : '' ?>>Non iniziato</option>
                            <option value="in_progress" <?= (isset($_POST['test_status']) && $_POST['test_status'] === 'in_progress') ? 'selected' : '' ?>>In corso</option>
                            <option value="passed" <?= (isset($_POST['test_status']) && $_POST['test_status'] === 'passed') ? 'selected' : '' ?>>Passato</option>
                            <option value="failed" <?= (isset($_POST['test_status']) && $_POST['test_status'] === 'failed') ? 'selected' : '' ?>>Fallito</option>
                            <option value="blocked" <?= (isset($_POST['test_status']) && $_POST['test_status'] === 'blocked') ? 'selected' : '' ?>>Bloccato</option>
                        </select>
                    </div>
                </div>

                <!-- Assegnato a (caricato dinamicamente) -->
                <div>
                    <label for="assigned_to" class="block text-sm font-medium text-gray-700 mb-1">
                        Assegnato a
                    </label>
                    <select id="assigned_to" name="assigned_to" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                        <option value="">Seleziona prima un progetto</option>
                    </select>
                </div>

                <!-- Row con Ore stimate e Ore effettive -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Ore stimate -->
                    <div>
                        <label for="estimated_hours" class="block text-sm font-medium text-gray-700 mb-1">
                            Ore stimate
                        </label>
                        <input type="number" id="estimated_hours" name="estimated_hours" 
                               value="<?= htmlspecialchars($_POST['estimated_hours'] ?? '') ?>"
                               min="0" step="0.5"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                               placeholder="Es. 2.5">
                        <p class="mt-1 text-xs text-gray-500">Tempo stimato per completare il test</p>
                    </div>

                    <!-- Ore effettive (opzionale per creazione) -->
                    <div>
                        <label for="actual_hours" class="block text-sm font-medium text-gray-700 mb-1">
                            Ore effettive
                            <span class="text-gray-500 text-xs">(opzionale)</span>
                        </label>
                        <input type="number" id="actual_hours" name="actual_hours" 
                               value="<?= htmlspecialchars($_POST['actual_hours'] ?? '') ?>"
                               min="0" step="0.5"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                               placeholder="Es. 3.0">
                        <p class="mt-1 text-xs text-gray-500">Tempo effettivo (se già completato)</p>
                    </div>
                </div>

                <!-- Tags -->
                <div>
                    <label for="tags" class="block text-sm font-medium text-gray-700 mb-1">
                        Tags
                    </label>
                    <input type="text" id="tags" name="tags" 
                           value="<?= htmlspecialchars($_POST['tags'] ?? '') ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                           placeholder="Separati da virgole, es: ui, regression, critical">
                    <p class="mt-1 text-xs text-gray-500">Inserisci i tag separati da virgole</p>
                </div>

                <!-- Azioni -->
                <div class="flex justify-between items-center pt-6 border-t border-gray-200">
                    <div class="flex space-x-3">
                        <a href="/test-cases" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Torna alla lista
                        </a>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="submit" 
                                class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                            <i class="fas fa-plus mr-2"></i>
                            Crea Test Case
                        </button>
                    </div>
                </div>

                <!-- Token CSRF se necessario -->
                <?php if (isset($_SESSION['csrf_token'])): ?>
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <?php endif; ?>
            </form>
        </div>

        <!-- Info box -->
        <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex">
                <i class="fas fa-info-circle text-blue-400 mr-3 mt-0.5"></i>
                <div class="text-sm text-blue-700">
                    <p class="font-medium mb-1">Suggerimenti per la creazione del test case:</p>
                    <ul class="list-disc list-inside space-y-1 text-xs">
                        <li>Usa un titolo descrittivo e conciso</li>
                        <li>Includi i dettagli necessari nella descrizione</li>
                        <li>Imposta la priorità in base all'importanza</li>
                        <li>Aggiungi tag per facilitare la ricerca e il raggruppamento</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Gestione dinamica membri progetto
document.getElementById('project_id').addEventListener('change', async function() {
    const projectId = this.value;
    const assignedSelect = document.getElementById('assigned_to');
    
    if (!projectId) {
        assignedSelect.innerHTML = '<option value="">Seleziona prima un progetto</option>';
        return;
    }
    
    assignedSelect.innerHTML = '<option value="">Caricamento...</option>';
    
    try {
        const response = await fetch(`/api/projects/${projectId}/members`);
        const result = await response.json();
        
        if (result.success) {
            assignedSelect.innerHTML = '<option value="">Non assegnato</option>';
            result.data.forEach(member => {
                const option = document.createElement('option');
                option.value = member.user_id;
                option.textContent = `${member.username || member.first_name + ' ' + member.last_name}${member.role ? ' (' + member.role + ')' : ''}`;
                assignedSelect.appendChild(option);
            });
        } else {
            assignedSelect.innerHTML = '<option value="">Errore nel caricamento</option>';
        }
    } catch (error) {
        console.error('Error loading project members:', error);
        assignedSelect.innerHTML = '<option value="">Errore nel caricamento</option>';
    }
});

// Validazione form lato client
document.getElementById('title').addEventListener('blur', function() {
    if (this.value.trim().length < 3) {
        this.setCustomValidity('Il titolo deve essere di almeno 3 caratteri');
    } else {
        this.setCustomValidity('');
    }
});

// Auto-resize textarea
document.getElementById('description').addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = this.scrollHeight + 'px';
});

// Tags formatting
document.getElementById('tags').addEventListener('blur', function() {
    // Pulisce e formatta i tags
    const tags = this.value.split(',').map(tag => tag.trim()).filter(tag => tag.length > 0);
    this.value = tags.join(', ');
});

// Carica automaticamente i membri se c'è un progetto preselezionato
window.addEventListener('load', function() {
    const projectSelect = document.getElementById('project_id');
    if (projectSelect.value) {
        projectSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>