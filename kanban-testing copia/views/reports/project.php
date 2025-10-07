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
                        <a href="/reports" class="nav-link active">
                            <i class="fas fa-chart-bar mr-1"></i>
                            Report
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
            <!-- Header -->
            <div class="mb-6">
                <div class="md:flex md:items-center md:justify-between">
                    <div class="flex-1 min-w-0">
                        <nav class="flex" aria-label="Breadcrumb">
                            <ol class="flex items-center space-x-4">
                                <li>
                                    <div>
                                        <a href="/reports" class="text-gray-400 hover:text-gray-500">
                                            <i class="fas fa-chart-bar mr-1"></i>
                                            Report
                                        </a>
                                    </div>
                                </li>
                                <li>
                                    <div class="flex items-center">
                                        <i class="fas fa-chevron-right text-gray-400 mr-4"></i>
                                        <span class="text-sm font-medium text-gray-500">
                                            <?= htmlspecialchars($project->name) ?>
                                        </span>
                                    </div>
                                </li>
                            </ol>
                        </nav>
                        <h1 class="mt-2 text-3xl font-bold text-gray-900">
                            <i class="fas fa-project-diagram mr-2"></i>
                            Report: <?= htmlspecialchars($project->name) ?>
                        </h1>
                        <p class="mt-1 text-sm text-gray-500">
                            Statistiche dettagliate e analisi del progetto
                        </p>
                    </div>
                    
                    <div class="mt-4 flex space-x-3 md:mt-0 md:ml-4">
                        <a href="/projects/<?= $project->id ?>" class="btn-secondary">
                            <i class="fas fa-eye mr-1"></i>
                            Vedi Progetto
                        </a>
                        <a href="/projects/<?= $project->id ?>/kanban" class="btn-primary">
                            <i class="fas fa-columns mr-1"></i>
                            Kanban Board
                        </a>
                    </div>
                </div>
            </div>

            <!-- Project Overview -->
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-info-circle mr-2"></i>
                        Panoramica Progetto
                    </h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Status</dt>
                            <dd class="mt-1">
                                <?php
                                $statusColors = [
                                    'active' => 'bg-green-100 text-green-800',
                                    'completed' => 'bg-blue-100 text-blue-800',
                                    'archived' => 'bg-gray-100 text-gray-800',
                                    'planning' => 'bg-yellow-100 text-yellow-800'
                                ];
                                $statusColor = $statusColors[$project->status] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $statusColor ?>">
                                    <?= ucfirst($project->status) ?>
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Data Inizio</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <?= $project->start_date ? date('d/m/Y', strtotime($project->start_date)) : 'Non definita' ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Data Fine</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <?= $project->end_date ? date('d/m/Y', strtotime($project->end_date)) : 'Non definita' ?>
                            </dd>
                        </div>
                    </div>
                    <?php if (!empty($project->description)): ?>
                    <div class="mt-6">
                        <dt class="text-sm font-medium text-gray-500">Descrizione</dt>
                        <dd class="mt-1 text-sm text-gray-900"><?= htmlspecialchars($project->description) ?></dd>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Project Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Test Cases -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-tasks text-blue-500 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Test Cases Totali</dt>
                                    <dd class="text-2xl font-bold text-gray-900"><?= $projectStats['total'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Passed Tests -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Test Passed</dt>
                                    <dd class="text-2xl font-bold text-gray-900"><?= $projectStats['passed'] ?? 0 ?></dd>
                                    <?php if (($projectStats['total'] ?? 0) > 0): ?>
                                        <dd class="text-sm text-green-600">
                                            <?= round((($projectStats['passed'] ?? 0) / $projectStats['total']) * 100, 1) ?>% del totale
                                        </dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Failed Tests -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-times-circle text-red-500 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Test Failed</dt>
                                    <dd class="text-2xl font-bold text-gray-900"><?= $projectStats['failed'] ?? 0 ?></dd>
                                    <?php if (($projectStats['total'] ?? 0) > 0): ?>
                                        <dd class="text-sm text-red-600">
                                            <?= round((($projectStats['failed'] ?? 0) / $projectStats['total']) * 100, 1) ?>% del totale
                                        </dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-chart-line text-purple-500 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Progresso</dt>
                                    <?php 
                                    $progress = 0;
                                    if (($projectStats['total'] ?? 0) > 0) {
                                        $completed = ($projectStats['passed'] ?? 0) + ($projectStats['failed'] ?? 0);
                                        $progress = round(($completed / $projectStats['total']) * 100, 1);
                                    }
                                    ?>
                                    <dd class="text-2xl font-bold text-gray-900"><?= $progress ?>%</dd>
                                    <dd class="text-sm text-gray-600">Test completati</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Breakdown -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- Test Cases by Status -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-chart-pie mr-2"></i>
                            Distribuzione per Status
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <?php
                            $statusLabels = [
                                'not_started' => 'Non Iniziati',
                                'in_progress' => 'In Corso', 
                                'passed' => 'Passed',
                                'failed' => 'Failed',
                                'blocked' => 'Bloccati'
                            ];
                            $statusColors = [
                                'not_started' => 'bg-gray-500',
                                'in_progress' => 'bg-blue-500',
                                'passed' => 'bg-green-500',
                                'failed' => 'bg-red-500',
                                'blocked' => 'bg-yellow-500'
                            ];
                            foreach ($statusLabels as $status => $label):
                                $count = $projectStats[$status] ?? 0;
                                $color = $statusColors[$status] ?? 'bg-gray-500';
                            ?>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 <?= $color ?> rounded mr-3"></div>
                                        <span class="text-sm font-medium text-gray-700"><?= $label ?></span>
                                    </div>
                                    <span class="text-sm text-gray-900"><?= $count ?> test</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Progress Bar -->
                        <div class="mt-6">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-gray-700">Progresso Generale</span>
                                <span class="text-gray-900"><?= $progress ?>%</span>
                            </div>
                            <div class="mt-2 bg-gray-200 rounded-full h-3">
                                <div class="bg-blue-600 h-3 rounded-full" style="width: <?= $progress ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Team Members -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-users mr-2"></i>
                            Membri del Team
                        </h3>
                    </div>
                    <div class="p-6">
                        <?php if (!empty($members)): ?>
                            <div class="space-y-3">
                                <?php foreach ($members as $member): ?>
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8 bg-gray-300 rounded-full flex items-center justify-center">
                                                <span class="text-sm font-medium text-gray-700">
                                                    <?= strtoupper(substr($member['username'] ?? '', 0, 1)) ?>
                                                </span>
                                            </div>
                                            <div class="ml-3">
                                                <div class="text-sm font-medium text-gray-900">
                                                    <?= htmlspecialchars($member['username'] ?? '') ?>
                                                </div>
                                                <?php if (!empty($member['first_name']) || !empty($member['last_name'])): ?>
                                                    <div class="text-sm text-gray-500">
                                                        <?= htmlspecialchars(trim(($member['first_name'] ?? '') . ' ' . ($member['last_name'] ?? ''))) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            <?= ucfirst($member['role'] ?? 'member') ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-500 text-sm">Nessun membro nel progetto</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Test Cases List -->
            <?php if (!empty($testCases)): ?>
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-list mr-2"></i>
                        Test Cases (<?= count($testCases) ?>)
                    </h3>
                </div>
                <div class="overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Test Case
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Status
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Priorità
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Assegnato a
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Ultimo Aggiornamento
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($testCases as $testCase): ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?= htmlspecialchars($testCase->title ?? '') ?>
                                        </div>
                                        <?php if (!empty($testCase->description)): ?>
                                            <div class="text-sm text-gray-500 truncate max-w-xs">
                                                <?= htmlspecialchars($testCase->description) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $statusColors = [
                                            'not_started' => 'bg-gray-100 text-gray-800',
                                            'in_progress' => 'bg-blue-100 text-blue-800',
                                            'passed' => 'bg-green-100 text-green-800',
                                            'failed' => 'bg-red-100 text-red-800',
                                            'blocked' => 'bg-yellow-100 text-yellow-800'
                                        ];
                                        $statusColor = $statusColors[$testCase->test_status ?? 'not_started'] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $statusColor ?>">
                                            <?= ucfirst(str_replace('_', ' ', $testCase->test_status ?? 'not_started')) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $priorityColors = [
                                            'high' => 'bg-red-100 text-red-800',
                                            'medium' => 'bg-yellow-100 text-yellow-800',
                                            'low' => 'bg-green-100 text-green-800'
                                        ];
                                        $priorityColor = $priorityColors[$testCase->priority ?? 'medium'] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $priorityColor ?>">
                                            <?= ucfirst($testCase->priority ?? 'medium') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php
                                        $assignedUser = 'Non assegnato';
                                        if (!empty($testCase->assignee)) {
                                            $assignedUser = $testCase->assignee['username'];
                                        }
                                        ?>
                                        <?= htmlspecialchars($assignedUser) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= $testCase->updated_at ? date('d/m/Y H:i', strtotime($testCase->updated_at)) : '-' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php else: ?>
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-list mr-2"></i>
                        Test Cases
                    </h3>
                </div>
                <div class="p-6 text-center">
                    <i class="fas fa-tasks text-gray-400 text-4xl mb-4"></i>
                    <p class="text-gray-500">Nessun test case presente nel progetto</p>
                    <a href="/test-cases/create?project_id=<?= $project->id ?>" class="mt-4 btn-primary inline-block">
                        <i class="fas fa-plus mr-1"></i>
                        Crea primo test case
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Export & Actions -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-cogs mr-2"></i>
                        Azioni
                    </h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <button onclick="window.print()" class="btn-secondary w-full">
                            <i class="fas fa-print mr-2"></i>
                            Stampa Report
                        </button>
                        <a href="/projects/<?= $project->id ?>/kanban" class="btn-primary w-full text-center">
                            <i class="fas fa-columns mr-2"></i>
                            Vai a Kanban
                        </a>
                        <a href="/reports" class="btn-secondary w-full text-center">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Torna ai Report
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    nav, .no-print { display: none !important; }
    body { font-size: 12px; }
}
</style>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>