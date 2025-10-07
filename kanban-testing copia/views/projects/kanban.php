<?php
/**
 * Vista Kanban Board - VERSIONE AGGIORNATA
 * Mostra la board kanban interattiva per un progetto
 */

// Ottiamo i dati necessari
$currentUser = AuthMiddleware::getCurrentUser();
$canEdit = ($currentUser['role'] === 'admin' || $project['owner_id'] == $currentUser['id']);

// Messaggi di feedback
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

include VIEWS_PATH . '/layouts/header.php'; 
?>

<div class="min-h-screen bg-gray-100">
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
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <a href="/projects/<?= $project['id'] ?>" class="text-gray-600 hover:text-gray-800">
                        <i class="fas fa-arrow-left mr-1"></i>
                        Torna al progetto
                    </a>
                    <span class="text-gray-700">Ciao, <strong><?= htmlspecialchars($currentUser['username']) ?></strong>!</span>
                    <a href="/auth/logout" class="text-red-600 hover:text-red-800">
                        <i class="fas fa-sign-out-alt mr-1"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Header Kanban -->
    <div class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        <i class="fas fa-columns mr-2"></i>
                        <?= htmlspecialchars($project['name']) ?> - Kanban Board
                    </h1>
                    <p class="text-gray-600 text-sm mt-1">
                        Gestisci i test cases con drag & drop
                    </p>
                </div>
                
                <div class="flex space-x-3">
                    <button id="new-test-case-btn" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Nuovo Test Case
                    </button>
                    <button class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors" onclick="toggleFilters()">
                        <i class="fas fa-filter mr-2"></i>
                        Filtri
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Messaggi di feedback -->
    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3">
            <div class="flex">
                <i class="fas fa-exclamation-circle mr-2 mt-0.5"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3">
            <div class="flex">
                <i class="fas fa-check-circle mr-2 mt-0.5"></i>
                <div><?= htmlspecialchars($success) ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filtri (nascosti di default) -->
    <div id="filtersPanel" class="bg-gray-50 border-b border-gray-200 hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Priorità</label>
                    <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                        <option value="">Tutte</option>
                        <option value="critical">Critical</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Assegnato a</label>
                    <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                        <option value="">Tutti</option>
                        <option value="me">I miei test</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= $member['id'] ?>"><?= htmlspecialchars($member['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                        <option value="">Tutti</option>
                        <option value="not_started">Not Started</option>
                        <option value="in_progress">In Progress</option>
                        <option value="passed">Passed</option>
                        <option value="failed">Failed</option>
                        <option value="blocked">Blocked</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button class="w-full inline-flex items-center justify-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-search mr-2"></i>
                        Applica Filtri
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Kanban Board -->
    <div class="flex-1 overflow-x-auto">
        <div class="min-w-full px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex space-x-6 min-w-max">
                
                <?php if (!empty($columns)): ?>
                    <?php foreach ($columns as $column): ?>
                        <!-- Colonna <?= htmlspecialchars($column['name']) ?> -->
                        <div class="flex-shrink-0 w-80">
                            <div class="bg-white rounded-lg shadow">
                                <div class="px-4 py-3 border-b border-gray-200 <?php
                                    switch(strtolower($column['name'])) {
                                        case 'to do': echo 'bg-gray-50'; break;
                                        case 'in progress': echo 'bg-blue-50'; break;
                                        case 'testing': echo 'bg-yellow-50'; break;
                                        case 'done': echo 'bg-green-50'; break;
                                        default: echo 'bg-gray-50';
                                    }
                                ?> rounded-t-lg">
                                    <div class="flex items-center justify-between">
                                        <h3 class="font-medium text-gray-900">
                                            <span class="inline-block w-3 h-3 <?php
                                                switch(strtolower($column['name'])) {
                                                    case 'to do': echo 'bg-gray-400'; break;
                                                    case 'in progress': echo 'bg-blue-500'; break;
                                                    case 'testing': echo 'bg-yellow-500'; break;
                                                    case 'done': echo 'bg-green-500'; break;
                                                    default: echo 'bg-gray-400';
                                                }
                                            ?> rounded-full mr-2"></span>
                                            <?= htmlspecialchars($column['name']) ?>
                                        </h3>
                                        <span class="text-sm text-gray-500 <?php
                                            switch(strtolower($column['name'])) {
                                                case 'to do': echo 'bg-gray-200'; break;
                                                case 'in progress': echo 'bg-blue-200'; break;
                                                case 'testing': echo 'bg-yellow-200'; break;
                                                case 'done': echo 'bg-green-200'; break;
                                                default: echo 'bg-gray-200';
                                            }
                                        ?> px-2 py-1 rounded-full" id="count-<?= strtolower(str_replace(' ', '', $column['name'])) ?>">
                                            <?= count($testCasesByColumn[$column['id']] ?? []) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Container per test cases - COMPATIBILE CON DRAG&DROP -->
                                <div class="p-4 min-h-96 kanban-column test-cases-container" 
                                     id="column-<?= strtolower(str_replace(' ', '', $column['name'])) ?>" 
                                     data-column-id="<?= $column['id'] ?>">
                                    
                                    <?php if (!empty($testCasesByColumn[$column['id']])): ?>
                                        <?php foreach ($testCasesByColumn[$column['id']] as $testCase): ?>
                                            <!-- Test Case Card - COMPATIBILE CON DRAG&DROP -->
                                            <div class="test-case-card bg-white border border-l-4 rounded-lg p-4 mb-3 shadow-sm cursor-move group <?php
                                                switch($testCase['priority']) {
                                                    case 'critical': echo 'border-l-red-500'; break;
                                                    case 'high': echo 'border-l-orange-400'; break;
                                                    case 'medium': echo 'border-l-yellow-400'; break;
                                                    case 'low': echo 'border-l-green-400'; break;
                                                    default: echo 'border-l-gray-400';
                                                }
                                            ?>" 
                                                 data-test-case-id="<?= $testCase['id'] ?>"
                                                 draggable="true">
                                                
                                                <div class="flex items-start justify-between mb-2">
                                                    <h4 class="font-medium text-gray-900 text-sm leading-5 flex-1 line-clamp-2">
                                                        <?= htmlspecialchars($testCase['title']) ?>
                                                    </h4>
                                                    <div class="flex space-x-1 ml-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                                        <button onclick="KanbanApp.editTestCase(<?= $testCase['id'] ?>)" 
                                                                class="text-gray-400 hover:text-gray-600" title="Modifica">
                                                            <i class="fas fa-edit text-xs"></i>
                                                        </button>
                                                        <button onclick="KanbanApp.deleteTestCase(<?= $testCase['id'] ?>)" 
                                                                class="text-gray-400 hover:text-red-600" title="Elimina">
                                                            <i class="fas fa-trash text-xs"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <?php if (!empty($testCase['description'])): ?>
                                                    <p class="text-gray-600 text-xs mb-3 line-clamp-2">
                                                        <?= htmlspecialchars(substr($testCase['description'], 0, 100)) ?>
                                                        <?= strlen($testCase['description']) > 100 ? '...' : '' ?>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <div class="flex items-center justify-between text-xs">
                                                    <div class="flex items-center space-x-2">
                                                        <?php if (!empty($testCase['assigned_user'])): ?>
                                                            <div class="flex items-center text-gray-500">
                                                                <div class="w-5 h-5 bg-gray-300 rounded-full flex items-center justify-center mr-1">
                                                                    <span class="text-xs font-medium text-gray-700">
                                                                        <?= strtoupper(substr($testCase['assigned_user'], 0, 1)) ?>
                                                                    </span>
                                                                </div>
                                                                <span class="truncate max-w-16"><?= htmlspecialchars($testCase['assigned_user']) ?></span>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="flex items-center text-gray-400">
                                                                <i class="fas fa-user-slash mr-1"></i>
                                                                <span>Unassigned</span>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <div class="flex items-center space-x-2">
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?php
                                                            switch($testCase['test_status']) {
                                                                case 'passed': echo 'bg-green-100 text-green-800'; break;
                                                                case 'failed': echo 'bg-red-100 text-red-800'; break;
                                                                case 'in_progress': echo 'bg-blue-100 text-blue-800'; break;
                                                                case 'blocked': echo 'bg-yellow-100 text-yellow-800'; break;
                                                                default: echo 'bg-gray-100 text-gray-800';
                                                            }
                                                        ?>">
                                                            <?= ucfirst(str_replace('_', ' ', $testCase['test_status'])) ?>
                                                        </span>
                                                        
                                                        <!-- Test Steps Summary -->
                                                        <span class="inline-flex items-center text-xs text-gray-500" title="Test Steps">
                                                            <i class="fas fa-list-ol mr-1"></i>
                                                            <span class="test-steps-count" data-test-case-id="<?= $testCase['id'] ?>">-</span>
                                                        </span>
                                                    </div>
                                                </div>
                                                
                                                <div class="flex justify-between items-center mt-2 text-xs text-gray-400">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?php
                                                        switch($testCase['priority']) {
                                                            case 'critical': echo 'bg-red-100 text-red-800'; break;
                                                            case 'high': echo 'bg-orange-100 text-orange-800'; break;
                                                            case 'medium': echo 'bg-blue-100 text-blue-800'; break;
                                                            case 'low': echo 'bg-green-100 text-green-800'; break;
                                                            default: echo 'bg-gray-100 text-gray-800';
                                                        }
                                                    ?>">
                                                        <?= strtoupper($testCase['priority']) ?>
                                                    </span>
                                                    <span>#<?= $testCase['id'] ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <!-- Stato vuoto colonna -->
                                        <div class="text-center text-gray-400 py-8">
                                            <i class="fas fa-clipboard text-3xl mb-2"></i>
                                            <p class="text-sm">Nessun test case</p>
                                            <button class="text-blue-600 hover:text-blue-800 text-sm mt-2" onclick="KanbanApp.showNewTestCaseModal()">
                                                + Aggiungi test case
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                    
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Nessuna colonna configurata -->
                    <div class="w-full text-center py-12">
                        <div class="mx-auto w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-columns text-gray-400 text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Board non configurata</h3>
                        <p class="text-gray-500 mb-6">Le colonne Kanban non sono ancora state create per questo progetto.</p>
                        
                        <?php if ($canEdit): ?>
                            <button class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                                <i class="fas fa-plus mr-2"></i>
                                Configura Board
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<!-- JavaScript per Kanban Board -->
<script>
// Funzioni globali per compatibilità
function toggleFilters() {
    const panel = document.getElementById('filtersPanel');
    panel.classList.toggle('hidden');
}

// Configura progetto ID per KanbanApp
window.addEventListener('DOMContentLoaded', function() {
    if (window.KanbanApp) {
        // Imposta il progetto corrente
        KanbanApp.currentProject = <?= $project['id'] ?>;
        
        // Inizializza specificamente per questa pagina Kanban
        if (window.location.pathname.includes('/kanban')) {
            KanbanApp.initializeKanbanBoard();
        }
    }
});

console.log('Kanban Board caricata con progetto ID:', <?= $project['id'] ?>);
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>