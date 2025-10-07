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
                <li>
                    <div class="flex items-center">
                        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                        <a href="/test-cases/<?= $testCase->id ?>" class="text-gray-700 hover:text-blue-600"><?= htmlspecialchars($testCase->title) ?></a>
                    </div>
                </li>
                <li aria-current="page">
                    <div class="flex items-center">
                        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                        <span class="text-gray-500">Modifica</span>
                    </div>
                </li>
            </ol>
        </nav>

        <h1 class="text-2xl font-bold text-gray-900 mb-6">Modifica Test Case</h1>
        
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
            <form method="POST" action="/test-cases/<?= $testCase->id ?>/update" class="space-y-6">
                <!-- Header del form -->
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900"><?= htmlspecialchars($testCase->title) ?></h2>
                        <p class="text-gray-600 mt-1">
                            <i class="fas fa-project-diagram mr-1"></i>
                            <?= htmlspecialchars($project->name ?? 'N/A') ?>
                        </p>
                    </div>
                    <div class="text-sm text-gray-500">
                        ID: #<?= $testCase->id ?>
                    </div>
                </div>

                <!-- Titolo -->
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1">
                        Titolo <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="title" name="title" required
                           value="<?= htmlspecialchars($testCase->title) ?>"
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
                              placeholder="Descrizione dettagliata del test case"><?= htmlspecialchars($testCase->description ?? '') ?></textarea>
                </div>

                <!-- Row con Priorità e Status -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Priorità -->
                    <div>
                        <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">
                            Priorità
                        </label>
                        <select id="priority" name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            <option value="low" <?= $testCase->priority === 'low' ? 'selected' : '' ?>>Bassa</option>
                            <option value="medium" <?= $testCase->priority === 'medium' ? 'selected' : '' ?>>Media</option>
                            <option value="high" <?= $testCase->priority === 'high' ? 'selected' : '' ?>>Alta</option>
                            <option value="critical" <?= $testCase->priority === 'critical' ? 'selected' : '' ?>>Critica</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div>
                        <label for="test_status" class="block text-sm font-medium text-gray-700 mb-1">
                            Status
                        </label>
                        <select id="test_status" name="test_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            <option value="not_started" <?= $testCase->test_status === 'not_started' ? 'selected' : '' ?>>Non iniziato</option>
                            <option value="in_progress" <?= $testCase->test_status === 'in_progress' ? 'selected' : '' ?>>In corso</option>
                            <option value="passed" <?= $testCase->test_status === 'passed' ? 'selected' : '' ?>>Passato</option>
                            <option value="failed" <?= $testCase->test_status === 'failed' ? 'selected' : '' ?>>Fallito</option>
                            <option value="blocked" <?= $testCase->test_status === 'blocked' ? 'selected' : '' ?>>Bloccato</option>
                        </select>
                    </div>
                </div>

                <!-- Row con Assegnato e Ore stimate -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Assegnato a -->
                    <div>
                        <label for="assigned_to" class="block text-sm font-medium text-gray-700 mb-1">
                            Assegnato a
                        </label>
                        <select id="assigned_to" name="assigned_to" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            <option value="">Non assegnato</option>
                            <?php foreach ($projectMembers as $member): ?>
                                <option value="<?= $member['user_id'] ?>" <?= $testCase->assigned_to == $member['user_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($member['username'] ?? $member['first_name'] . ' ' . $member['last_name']) ?>
                                    <?php if (!empty($member['role'])): ?>
                                        (<?= htmlspecialchars($member['role']) ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Ore stimate -->
                    <div>
                        <label for="estimated_hours" class="block text-sm font-medium text-gray-700 mb-1">
                            Ore stimate
                        </label>
                        <input type="number" id="estimated_hours" name="estimated_hours" 
                               value="<?= $testCase->estimated_hours ?? '' ?>"
                               min="0" step="0.5"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                               placeholder="Es. 2.5">
                    </div>
                </div>

                <!-- Ore effettive -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="actual_hours" class="block text-sm font-medium text-gray-700 mb-1">
                            Ore effettive
                            <span class="text-gray-500 text-xs">(completato il test)</span>
                        </label>
                        <input type="number" id="actual_hours" name="actual_hours" 
                               value="<?= $testCase->actual_hours ?? '' ?>"
                               min="0" step="0.5"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                               placeholder="Es. 3.0">
                        <p class="mt-1 text-xs text-gray-500">Tempo effettivamente impiegato per il test</p>
                    </div>
                    
                    <!-- Time variance indicator -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Confronto tempi
                        </label>
                        <div id="time-comparison" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm">
                            <span class="text-gray-500">Inserisci ore effettive per il confronto</span>
                        </div>
                    </div>
                </div>

                <!-- Tags -->
                <div>
                    <label for="tags" class="block text-sm font-medium text-gray-700 mb-1">
                        Tags
                    </label>
                    <input type="text" id="tags" name="tags" 
                           value="<?= htmlspecialchars($testCase->tags ?? '') ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                           placeholder="Separati da virgole, es: ui, regression, critical">
                    <p class="mt-1 text-xs text-gray-500">Inserisci i tag separati da virgole</p>
                </div>

                <!-- Azioni -->
                <div class="flex justify-between items-center pt-6 border-t border-gray-200">
                    <div class="flex space-x-3">
                        <a href="/test-cases/<?= $testCase->id ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Annulla
                        </a>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="submit" 
                                class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                            <i class="fas fa-save mr-2"></i>
                            Salva modifiche
                        </button>
                    </div>
                </div>

                <!-- Token CSRF se necessario -->
                <?php if (isset($_SESSION['csrf_token'])): ?>
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <?php endif; ?>
            </form>
        </div>

        <!-- Informazioni aggiuntive -->
        <div class="mt-6 bg-gray-50 rounded-lg p-4">
            <h3 class="text-sm font-medium text-gray-900 mb-2">Informazioni</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-gray-600">
                <div>
                    <strong>Creato:</strong> <?= date('d/m/Y H:i', strtotime($testCase->created_at)) ?>
                </div>
                <div>
                    <strong>Ultima modifica:</strong> <?= $testCase->updated_at ? date('d/m/Y H:i', strtotime($testCase->updated_at)) : 'Mai' ?>
                </div>
                <?php if ($testCase->created_by): ?>
                <div>
                    <strong>Creato da:</strong> <?= htmlspecialchars($testCase->creator_name ?? 'Utente #' . $testCase->created_by) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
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

// Time comparison calculation
function updateTimeComparison() {
    const estimatedHours = parseFloat(document.getElementById('estimated_hours').value) || 0;
    const actualHours = parseFloat(document.getElementById('actual_hours').value) || 0;
    const comparisonDiv = document.getElementById('time-comparison');
    
    if (estimatedHours > 0 && actualHours > 0) {
        const variance = actualHours - estimatedHours;
        const variancePercent = ((variance / estimatedHours) * 100).toFixed(1);
        
        let className = 'text-gray-700';
        let icon = 'fas fa-equals';
        let message = '';
        
        if (variance > 0) {
            className = 'text-red-600';
            icon = 'fas fa-arrow-up';
            message = `+${variance.toFixed(1)}h (+${variancePercent}%) - Oltre stima`;
        } else if (variance < 0) {
            className = 'text-green-600';
            icon = 'fas fa-arrow-down';
            message = `${variance.toFixed(1)}h (${variancePercent}%) - Sotto stima`;
        } else {
            className = 'text-blue-600';
            icon = 'fas fa-check';
            message = 'Perfetto match!';
        }
        
        comparisonDiv.innerHTML = `
            <div class="${className}">
                <i class="${icon} mr-1"></i>
                ${message}
            </div>
        `;
    } else if (estimatedHours > 0 && actualHours === 0) {
        comparisonDiv.innerHTML = '<span class="text-gray-500">Stimato: ' + estimatedHours + 'h - Effettivo: da inserire</span>';
    } else if (actualHours > 0 && estimatedHours === 0) {
        comparisonDiv.innerHTML = '<span class="text-orange-600"><i class="fas fa-exclamation-triangle mr-1"></i>Effettivo: ' + actualHours + 'h - Nessuna stima</span>';
    } else {
        comparisonDiv.innerHTML = '<span class="text-gray-500">Inserisci ore effettive per il confronto</span>';
    }
}

document.getElementById('estimated_hours').addEventListener('input', updateTimeComparison);
document.getElementById('actual_hours').addEventListener('input', updateTimeComparison);

// Initialize comparison on page load
window.addEventListener('load', updateTimeComparison);
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>