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
    <div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
        <div class="px-4 py-6 sm:px-0">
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
                            <span class="text-gray-500"><?= htmlspecialchars($testCase->title) ?></span>
                        </div>
                    </li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($testCase->title) ?></h1>
                            <p class="text-gray-600 mt-1">
                                <i class="fas fa-project-diagram mr-1"></i>
                                <?= htmlspecialchars($project->name) ?>
                            </p>
                        </div>
                        
                        <?php if ($canEdit): ?>
                            <a href="/test-cases/<?= $testCase->id ?>/edit" class="btn-primary">
                                <i class="fas fa-edit mr-2"></i>
                                Modifica
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="px-6 py-6">
                    <!-- Dettagli -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Dettagli</h3>
                            <dl class="space-y-3">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                                    <dd class="mt-1">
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
                                    </dd>
                                </div>
                                
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Priorità</dt>
                                    <dd class="mt-1">
                                        <?php
                                        $priorityColors = [
                                            'high' => 'bg-red-100 text-red-800',
                                            'medium' => 'bg-yellow-100 text-yellow-800',
                                            'low' => 'bg-green-100 text-green-800'
                                        ];
                                        $priorityColor = $priorityColors[$testCase->priority] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $priorityColor ?>">
                                            <?= ucfirst($testCase->priority) ?>
                                        </span>
                                    </dd>
                                </div>
                                
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Assegnato a</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        <?php if ($testCase->assignee): ?>
                                            <?= htmlspecialchars($testCase->assignee['username']) ?>
                                        <?php else: ?>
                                            <span class="text-gray-500">Non assegnato</span>
                                        <?php endif; ?>
                                    </dd>
                                </div>
                                
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Data creazione</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        <?= date('d/m/Y H:i', strtotime($testCase->created_at)) ?>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Timing</h3>
                            <dl class="space-y-3">
                                <?php if ($testCase->estimated_hours): ?>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Ore stimate</dt>
                                        <dd class="mt-1 text-sm text-gray-900"><?= $testCase->estimated_hours ?>h</dd>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($testCase->actual_hours): ?>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Ore effettive</dt>
                                        <dd class="mt-1 text-sm text-gray-900"><?= $testCase->actual_hours ?>h</dd>
                                    </div>
                                <?php endif; ?>
                            </dl>
                        </div>
                    </div>

                    <!-- Descrizione -->
                    <?php if (!empty($testCase->description)): ?>
                        <div class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-3">Descrizione</h3>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <p class="text-gray-700 whitespace-pre-wrap"><?= htmlspecialchars($testCase->description) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Tags -->
                    <?php if (!empty($testCase->tags)): ?>
                        <div class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-3">Tags</h3>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach (explode(',', $testCase->tags) as $tag): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        #<?= htmlspecialchars(trim($tag)) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Azioni -->
                    <div class="flex space-x-3 pt-6 border-t border-gray-200">
                        <a href="/test-cases" class="btn-secondary">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Torna alla lista
                        </a>
                        <a href="/projects/<?= $testCase->project_id ?>/kanban" class="btn-primary">
                            <i class="fas fa-columns mr-2"></i>
                            Vai alla Kanban
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>