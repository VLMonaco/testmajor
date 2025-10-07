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
                        <a href="/test-cases" class="nav-link active">
                            <i class="fas fa-tasks mr-1"></i>
                            Test Cases
                        </a>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Ciao, <?= htmlspecialchars($currentUser->getFullName()) ?>!</span>
                    <span class="text-sm text-gray-500">(<?= htmlspecialchars($currentUser->role) ?>)</span>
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
            <!-- Header con filtri -->
            <div class="mb-6">
                <div class="md:flex md:items-center md:justify-between mb-4">
                    <div class="flex-1 min-w-0">
                        <h1 class="text-3xl font-bold text-gray-900">
                            <i class="fas fa-tasks mr-2"></i>
                            Test Cases
                        </h1>
                        <p class="mt-1 text-sm text-gray-500">
                            Gestisci tutti i test cases dei tuoi progetti
                        </p>
                    </div>
                    
                    <div class="mt-4 flex space-x-3 md:mt-0 md:ml-4">
                        <a href="/test-cases/import" class="btn-secondary">
                            <i class="fas fa-file-import mr-2"></i>
                            Importa da File
                        </a>
                        <a href="/test-cases/create" class="btn-primary">
                            <i class="fas fa-plus mr-2"></i>
                            Nuovo Test Case
                        </a>
                    </div>
                </div>

                <!-- Filtri -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-6 gap-4">
                        <!-- Progetto -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Progetto</label>
                            <select name="project" class="input-field text-sm">
                                <option value="">Tutti i progetti</option>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?= $project->id ?>" <?= $selectedProjectId == $project->id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($project->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Priorità -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Priorità</label>
                            <select name="priority" class="input-field text-sm">
                                <option value="">Tutte</option>
                                <option value="high" <?= ($filters['priority'] ?? '') === 'high' ? 'selected' : '' ?>>High</option>
                                <option value="medium" <?= ($filters['priority'] ?? '') === 'medium' ? 'selected' : '' ?>>Medium</option>
                                <option value="low" <?= ($filters['priority'] ?? '') === 'low' ? 'selected' : '' ?>>Low</option>
                            </select>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select name="status" class="input-field text-sm">
                                <option value="">Tutti</option>
                                <option value="not_started" <?= ($filters['test_status'] ?? '') === 'not_started' ? 'selected' : '' ?>>Not Started</option>
                                <option value="passed" <?= ($filters['test_status'] ?? '') === 'passed' ? 'selected' : '' ?>>Passed</option>
                                <option value="failed" <?= ($filters['test_status'] ?? '') === 'failed' ? 'selected' : '' ?>>Failed</option>
                                <option value="blocked" <?= ($filters['test_status'] ?? '') === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                            </select>
                        </div>

                        <!-- Assegnato -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Assegnato</label>
                            <select name="assigned" class="input-field text-sm">
                                <option value="">Tutti</option>
                                <option value="me" <?= ($filters['assigned_to'] ?? '') == $currentUser->id ? 'selected' : '' ?>>I miei test</option>
                            </select>
                        </div>

                        <!-- Azioni filtri -->
                        <div class="flex items-end space-x-2">
                            <button type="submit" class="btn-primary text-sm">
                                <i class="fas fa-search mr-1"></i>
                                Filtra
                            </button>
                            <a href="/test-cases" class="btn-secondary text-sm">
                                <i class="fas fa-times mr-1"></i>
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Statistiche rapide -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <?php
                $totalTests = count($testCases);
                $passedTests = count(array_filter($testCases, fn($tc) => $tc->test_status === 'passed'));
                $failedTests = count(array_filter($testCases, fn($tc) => $tc->test_status === 'failed'));
                $blockedTests = count(array_filter($testCases, fn($tc) => $tc->test_status === 'blocked'));
                ?>
                
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-tasks text-gray-400 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Test Totali</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $totalTests ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-400 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Passed</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $passedTests ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-times-circle text-red-400 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Failed</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $failedTests ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-yellow-400 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Blocked</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $blockedTests ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista test cases -->
            <?php if (empty($testCases)): ?>
                <!-- Stato vuoto -->
                <div class="text-center py-12">
                    <div class="mx-auto h-24 w-24 text-gray-400 mb-4">
                        <i class="fas fa-clipboard-list text-6xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Nessun test case trovato</h3>
                    <p class="text-gray-500 mb-6">
                        <?php if (empty($projects)): ?>
                            Non hai accesso a nessun progetto.
                        <?php elseif (!empty($filters)): ?>
                            Prova a modificare i filtri di ricerca.
                        <?php else: ?>
                            Inizia creando il tuo primo test case.
                        <?php endif; ?>
                    </p>
                    
                    <?php if (!empty($projects)): ?>
                        <a href="/test-cases/create" class="btn-primary">
                            <i class="fas fa-plus mr-2"></i>
                            Crea il tuo primo test case
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Tabella test cases -->
                <div class="bg-white shadow overflow-hidden sm:rounded-md">
                    <ul class="divide-y divide-gray-200">
                        <?php foreach ($testCases as $testCase): ?>
                            <li class="hover:bg-gray-50">
                                <div class="px-4 py-4 sm:px-6">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center min-w-0 flex-1">
                                            <!-- Indicatore priorità -->
                                            <div class="flex-shrink-0 mr-3">
                                                <?php
                                                $priorityColors = [
                                                    'high' => 'bg-red-500',
                                                    'medium' => 'bg-yellow-500',
                                                    'low' => 'bg-green-500'
                                                ];
                                                $priorityColor = $priorityColors[$testCase->priority] ?? 'bg-gray-500';
                                                ?>
                                                <div class="w-3 h-8 <?= $priorityColor ?> rounded-sm" title="Priorità: <?= ucfirst($testCase->priority) ?>"></div>
                                            </div>
                                            
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <h3 class="text-sm font-medium text-gray-900 truncate">
                                                            <a href="/test-cases/<?= $testCase->id ?>" class="hover:text-blue-600">
                                                                <?= htmlspecialchars($testCase->title) ?>
                                                            </a>
                                                        </h3>
                                                        <div class="flex items-center mt-1 text-sm text-gray-500 space-x-4">
                                                            <span>
                                                                <i class="fas fa-project-diagram mr-1"></i>
                                                                <?= htmlspecialchars($testCase->project['name'] ?? 'N/A') ?>
                                                            </span>
                                                            <?php if ($testCase->assignee): ?>
                                                                <span>
                                                                    <i class="fas fa-user mr-1"></i>
                                                                    <?= htmlspecialchars($testCase->assignee['username']) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                            <span>
                                                                <i class="fas fa-calendar mr-1"></i>
                                                                <?= date('d/m/Y', strtotime($testCase->created_at)) ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="flex items-center space-x-3">
                                            <!-- Status badge -->
                                            <?php
                                            $statusColors = [
                                                'not_started' => 'bg-gray-100 text-gray-800',
                                                'passed' => 'bg-green-100 text-green-800',
                                                'failed' => 'bg-red-100 text-red-800',
                                                'blocked' => 'bg-yellow-100 text-yellow-800'
                                            ];
                                            $statusColor = $statusColors[$testCase->test_status] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $statusColor ?>">
                                                <?= ucfirst(str_replace('_', ' ', $testCase->test_status)) ?>
                                            </span>
                                            
                                            <!-- Priorità badge -->
                                            <?php
                                            $priorityBadgeColors = [
                                                'high' => 'bg-red-100 text-red-800',
                                                'medium' => 'bg-yellow-100 text-yellow-800',
                                                'low' => 'bg-green-100 text-green-800'
                                            ];
                                            $priorityBadgeColor = $priorityBadgeColors[$testCase->priority] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $priorityBadgeColor ?>">
                                                <?= ucfirst($testCase->priority) ?>
                                            </span>
                                            
                                            <!-- Azioni -->
                                            <div class="flex items-center space-x-2">
                                                <a href="/test-cases/<?= $testCase->id ?>" class="text-blue-600 hover:text-blue-800" title="Visualizza">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="/test-cases/<?= $testCase->id ?>/edit" class="text-green-600 hover:text-green-800" title="Modifica">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="/projects/<?= $testCase->project_id ?>/kanban" class="text-purple-600 hover:text-purple-800" title="Vai alla Kanban">
                                                    <i class="fas fa-columns"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($testCase->description)): ?>
                                        <div class="mt-2">
                                            <p class="text-sm text-gray-600 line-clamp-2">
                                                <?= htmlspecialchars($testCase->description) ?>
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($testCase->tags)): ?>
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            <?php foreach (explode(',', $testCase->tags) as $tag): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-gray-100 text-gray-600">
                                                    #<?= htmlspecialchars(trim($tag)) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>