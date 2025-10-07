<?php
/**
 * Vista Dettagli Progetto
 * Mostra i dettagli completi di un progetto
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
                    <li aria-current="page">
                        <div class="flex items-center">
                            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                            <span class="text-sm font-medium text-gray-500"><?= htmlspecialchars($project['name']) ?></span>
                        </div>
                    </li>
                </ol>
            </nav>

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

            <!-- Header con azioni -->
            <div class="md:flex md:items-center md:justify-between mb-8">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center">
                        <h1 class="text-3xl font-bold text-gray-900">
                            <i class="fas fa-project-diagram mr-3 text-blue-600"></i>
                            <?= htmlspecialchars($project['name']) ?>
                        </h1>
                        
                        <!-- Status badge -->
                        <span class="ml-3 inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php
                            switch($project['status']) {
                                case 'active': echo 'bg-green-100 text-green-800'; break;
                                case 'completed': echo 'bg-blue-100 text-blue-800'; break;
                                case 'archived': echo 'bg-gray-100 text-gray-800'; break;
                                case 'planning': echo 'bg-yellow-100 text-yellow-800'; break;
                                default: echo 'bg-gray-100 text-gray-800';
                            }
                        ?>">
                            <i class="fas fa-circle mr-1 text-xs"></i>
                            <?= ucfirst($project['status']) ?>
                        </span>
                    </div>
                    
                    <?php if (!empty($project['description'])): ?>
                        <p class="mt-2 text-gray-600">
                            <?= htmlspecialchars($project['description']) ?>
                        </p>
                    <?php endif; ?>
                </div>
                
                <div class="mt-4 flex space-x-3 md:mt-0 md:ml-4">
                    <a href="/projects/<?= $project['id'] ?>/kanban" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-columns mr-2"></i>
                        Kanban Board
                    </a>
                    
                    <?php if ($canEdit): ?>
                        <a href="/projects/<?= $project['id'] ?>/edit" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                            <i class="fas fa-edit mr-2"></i>
                            Modifica
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($canManageMembers): ?>
                        <a href="/projects/<?= $project['id'] ?>/members" class="inline-flex items-center px-4 py-2 bg-purple-100 hover:bg-purple-200 text-purple-700 text-sm font-medium rounded-lg transition-colors">
                            <i class="fas fa-users mr-2"></i>
                            Gestisci Membri
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Statistiche rapide -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-tasks text-blue-600"></i>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Test Cases Totali</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $stats['test_cases']['total'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-check-circle text-green-600"></i>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Passed</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $stats['test_cases']['passed'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-times-circle text-red-600"></i>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Failed</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $stats['test_cases']['failed'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-users text-purple-600"></i>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Membri</dt>
                                    <dd class="text-lg font-medium text-gray-900"><?= $stats['members_count'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grid contenuto principale -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Colonna principale -->
                <div class="lg:col-span-2 space-y-8">
                    <!-- Dettagli progetto -->
                    <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                                Dettagli Progetto
                            </h3>
                        </div>
                        <div class="px-6 py-4">
                            <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Proprietario</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        <div class="flex items-center">
                                            <div class="w-6 h-6 bg-yellow-100 rounded-full flex items-center justify-center mr-2">
                                                <i class="fas fa-crown text-yellow-600 text-xs"></i>
                                            </div>
                                            <?php
                                            // Trova il proprietario tra i membri
                                            $owner = null;
                                            foreach ($members as $member) {
                                                if ($member['is_owner']) {
                                                    $owner = $member;
                                                    break;
                                                }
                                            }
                                            ?>
                                            <?= htmlspecialchars($owner['username'] ?? 'N/A') ?>
                                        </div>
                                    </dd>
                                </div>

                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Data Creazione</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        <i class="fas fa-calendar mr-2 text-gray-400"></i>
                                        <?= date('d/m/Y H:i', strtotime($project['created_at'])) ?>
                                    </dd>
                                </div>

                                <?php if (!empty($project['start_date'])): ?>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Data Inizio</dt>
                                        <dd class="mt-1 text-sm text-gray-900">
                                            <i class="fas fa-play mr-2 text-green-400"></i>
                                            <?= date('d/m/Y', strtotime($project['start_date'])) ?>
                                        </dd>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($project['end_date'])): ?>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Data Fine Prevista</dt>
                                        <dd class="mt-1 text-sm text-gray-900">
                                            <i class="fas fa-flag-checkered mr-2 text-red-400"></i>
                                            <?= date('d/m/Y', strtotime($project['end_date'])) ?>
                                            
                                            <?php 
                                            $daysLeft = ceil((strtotime($project['end_date']) - time()) / (60 * 60 * 24));
                                            if ($daysLeft > 0): ?>
                                                <span class="ml-2 text-xs text-gray-500">(<?= $daysLeft ?> giorni rimanenti)</span>
                                            <?php elseif ($daysLeft < 0): ?>
                                                <span class="ml-2 text-xs text-red-500">(scaduto da <?= abs($daysLeft) ?> giorni)</span>
                                            <?php else: ?>
                                                <span class="ml-2 text-xs text-orange-500">(scade oggi)</span>
                                            <?php endif; ?>
                                        </dd>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Progresso</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        <div class="flex items-center">
                                            <div class="flex-1 bg-gray-200 rounded-full h-2 mr-3">
                                                <div class="bg-blue-600 h-2 rounded-full" style="width: <?= $stats['progress'] ?? 0 ?>%"></div>
                                            </div>
                                            <span class="text-sm font-medium"><?= $stats['progress'] ?? 0 ?>%</span>
                                        </div>
                                    </dd>
                                </div>

                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Ultima Modifica</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        <i class="fas fa-clock mr-2 text-gray-400"></i>
                                        <?= !empty($project['updated_at']) ? date('d/m/Y H:i', strtotime($project['updated_at'])) : 'Mai' ?>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <!-- Azioni rapide -->
                    <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                <i class="fas fa-bolt mr-2 text-yellow-600"></i>
                                Azioni Rapide
                            </h3>
                        </div>
                        <div class="px-6 py-4">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <a href="/projects/<?= $project['id'] ?>/kanban" class="group flex items-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-300 hover:bg-blue-50 transition-colors duration-200">
                                    <i class="fas fa-columns text-blue-600 text-xl mr-3 group-hover:scale-110 transition-transform"></i>
                                    <div>
                                        <h4 class="font-medium text-gray-900 group-hover:text-blue-800">Kanban Board</h4>
                                        <p class="text-sm text-gray-500">Gestisci test cases con drag&drop</p>
                                    </div>
                                </a>

                                <a href="/test-cases/create?project_id=<?= $project['id'] ?>" class="group flex items-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-green-300 hover:bg-green-50 transition-colors duration-200">
                                    <i class="fas fa-plus text-green-600 text-xl mr-3 group-hover:scale-110 transition-transform"></i>
                                    <div>
                                        <h4 class="font-medium text-gray-900 group-hover:text-green-800">Nuovo Test Case</h4>
                                        <p class="text-sm text-gray-500">Aggiungi un nuovo test</p>
                                    </div>
                                </a>

                                <?php if ($canManageMembers): ?>
                                    <a href="/projects/<?= $project['id'] ?>/members" class="group flex items-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-purple-300 hover:bg-purple-50 transition-colors duration-200">
                                        <i class="fas fa-users text-purple-600 text-xl mr-3 group-hover:scale-110 transition-transform"></i>
                                        <div>
                                            <h4 class="font-medium text-gray-900 group-hover:text-purple-800">Gestisci Membri</h4>
                                            <p class="text-sm text-gray-500">Aggiungi o rimuovi membri</p>
                                        </div>
                                    </a>
                                <?php endif; ?>

                                <a href="/reports/project/<?= $project['id'] ?>" class="group flex items-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-orange-300 hover:bg-orange-50 transition-colors duration-200">
                                    <i class="fas fa-chart-bar text-orange-600 text-xl mr-3 group-hover:scale-110 transition-transform"></i>
                                    <div>
                                        <h4 class="font-medium text-gray-900 group-hover:text-orange-800">Report Progetto</h4>
                                        <p class="text-sm text-gray-500">Visualizza statistiche dettagliate</p>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-8">
                    <!-- Membri del team -->
                    <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    <i class="fas fa-users mr-2 text-purple-600"></i>
                                    Team (<?= count($members) ?>)
                                </h3>
                                
                                <?php if ($canManageMembers): ?>
                                    <a href="/projects/<?= $project['id'] ?>/members" class="text-sm text-purple-600 hover:text-purple-800 font-medium">
                                        <i class="fas fa-cog mr-1"></i>
                                        Gestisci
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="px-6 py-4">
                            <?php if (empty($members)): ?>
                                <p class="text-gray-500 text-sm text-center py-4">Nessun membro assegnato al progetto</p>
                            <?php else: ?>
                                <div class="space-y-3">
                                    <?php foreach ($members as $member): ?>
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center">
                                                <div class="flex-shrink-0 h-8 w-8 bg-gray-300 rounded-full flex items-center justify-center">
                                                    <span class="text-sm font-medium text-gray-700">
                                                        <?= strtoupper(substr($member['username'], 0, 1)) ?>
                                                    </span>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm font-medium text-gray-900">
                                                        <?= htmlspecialchars($member['username']) ?>
                                                    </p>
                                                    <p class="text-xs text-gray-500 capitalize">
                                                        <?= htmlspecialchars($member['user_role']) ?> • <?= htmlspecialchars($member['project_role'] ?? 'member') ?>
                                                    </p>
                                                </div>
                                            </div>
                                            
                                            <?php if ($member['is_owner']): ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    <i class="fas fa-crown mr-1"></i>
                                                    Owner
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                    <?= ucfirst($member['project_role'] ?? 'member') ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Progress overview -->
                    <?php if (($stats['test_cases']['total'] ?? 0) > 0): ?>
                        <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                            <div class="px-6 py-4 border-b border-gray-200">
                                <h3 class="text-lg font-medium text-gray-900">
                                    <i class="fas fa-chart-pie mr-2 text-blue-600"></i>
                                    Progresso Test
                                </h3>
                            </div>
                            <div class="px-6 py-4">
                                <div class="space-y-4">
                                    <?php
                                    $total = $stats['test_cases']['total'] ?? 0;
                                    $passed = $stats['test_cases']['passed'] ?? 0;
                                    $failed = $stats['test_cases']['failed'] ?? 0;
                                    $blocked = $stats['test_cases']['blocked'] ?? 0;
                                    $notStarted = $stats['test_cases']['not_started'] ?? 0;
                                    $inProgress = $stats['test_cases']['in_progress'] ?? 0;
                                    
                                    $passedPerc = $total > 0 ? round(($passed / $total) * 100) : 0;
                                    $failedPerc = $total > 0 ? round(($failed / $total) * 100) : 0;
                                    $blockedPerc = $total > 0 ? round(($blocked / $total) * 100) : 0;
                                    $inProgressPerc = $total > 0 ? round(($inProgress / $total) * 100) : 0;
                                    ?>
                                    
                                    <div>
                                        <div class="flex items-center justify-between text-sm">
                                            <span class="font-medium text-green-600">Passed</span>
                                            <span><?= $passed ?>/<?= $total ?> (<?= $passedPerc ?>%)</span>
                                        </div>
                                        <div class="mt-2 bg-gray-200 rounded-full h-2">
                                            <div class="bg-green-600 h-2 rounded-full transition-all duration-300" style="width: <?= $passedPerc ?>%"></div>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <div class="flex items-center justify-between text-sm">
                                            <span class="font-medium text-red-600">Failed</span>
                                            <span><?= $failed ?>/<?= $total ?> (<?= $failedPerc ?>%)</span>
                                        </div>
                                        <div class="mt-2 bg-gray-200 rounded-full h-2">
                                            <div class="bg-red-600 h-2 rounded-full transition-all duration-300" style="width: <?= $failedPerc ?>%"></div>
                                        </div>
                                    </div>
                                    
                                    <?php if ($inProgress > 0): ?>
                                        <div>
                                            <div class="flex items-center justify-between text-sm">
                                                <span class="font-medium text-yellow-600">In Progress</span>
                                                <span><?= $inProgress ?>/<?= $total ?> (<?= $inProgressPerc ?>%)</span>
                                            </div>
                                            <div class="mt-2 bg-gray-200 rounded-full h-2">
                                                <div class="bg-yellow-600 h-2 rounded-full transition-all duration-300" style="width: <?= $inProgressPerc ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($blocked > 0): ?>
                                        <div>
                                            <div class="flex items-center justify-between text-sm">
                                                <span class="font-medium text-orange-600">Blocked</span>
                                                <span><?= $blocked ?>/<?= $total ?> (<?= $blockedPerc ?>%)</span>
                                            </div>
                                            <div class="mt-2 bg-gray-200 rounded-full h-2">
                                                <div class="bg-orange-600 h-2 rounded-full transition-all duration-300" style="width: <?= $blockedPerc ?>%"></div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Overall Progress -->
                                <div class="mt-6 pt-4 border-t border-gray-200">
                                    <div class="flex items-center justify-between text-sm font-medium">
                                        <span class="text-gray-900">Progresso Generale</span>
                                        <span class="text-blue-600"><?= $stats['progress'] ?? 0 ?>%</span>
                                    </div>
                                    <div class="mt-2 bg-gray-200 rounded-full h-3">
                                        <div class="bg-blue-600 h-3 rounded-full transition-all duration-500" style="width: <?= $stats['progress'] ?? 0 ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Informazioni aggiuntive -->
                    <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                <i class="fas fa-info mr-2 text-gray-600"></i>
                                Informazioni
                            </h3>
                        </div>
                        <div class="px-6 py-4">
                            <div class="space-y-3 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">ID Progetto</span>
                                    <span class="font-mono text-gray-900">#<?= $project['id'] ?></span>
                                </div>
                                
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">Status</span>
                                    <span class="font-medium text-gray-900 capitalize"><?= $project['status'] ?></span>
                                </div>
                                
                                <?php if (!empty($project['start_date']) && !empty($project['end_date'])): ?>
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-500">Durata</span>
                                        <span class="font-medium text-gray-900">
                                            <?php
                                            $start = new DateTime($project['start_date']);
                                            $end = new DateTime($project['end_date']);
                                            $interval = $start->diff($end);
                                            echo $interval->days . ' giorni';
                                            ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="flex items-center justify-between">
                                    <span class="text-gray-500">Membri Totali</span>
                                    <span class="font-medium text-gray-900"><?= count($members) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Link utili -->
                    <div class="bg-white shadow-sm rounded-lg border border-gray-200">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                <i class="fas fa-link mr-2 text-gray-600"></i>
                                Link Rapidi
                            </h3>
                        </div>
                        <div class="px-6 py-4">
                            <div class="space-y-2">
                                <a href="/projects/<?= $project['id'] ?>/kanban" class="flex items-center text-sm text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-columns mr-2 w-4"></i>
                                    Board Kanban
                                </a>
                                
                                <a href="/test-cases?project_id=<?= $project['id'] ?>" class="flex items-center text-sm text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-list mr-2 w-4"></i>
                                    Lista Test Cases
                                </a>
                                
                                <a href="/reports/project/<?= $project['id'] ?>" class="flex items-center text-sm text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-chart-bar mr-2 w-4"></i>
                                    Report Progetto
                                </a>
                                
                                <?php if ($canManageMembers): ?>
                                    <a href="/projects/<?= $project['id'] ?>/members" class="flex items-center text-sm text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-users mr-2 w-4"></i>
                                        Gestione Membri
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($canEdit): ?>
                                    <a href="/projects/<?= $project['id'] ?>/edit" class="flex items-center text-sm text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-edit mr-2 w-4"></i>
                                        Modifica Progetto
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="toast-container" class="fixed top-4 right-4 z-50 max-w-sm"></div>

<!-- JavaScript per interazioni -->
<script>
// Aggiorna progress bar in tempo reale se necessario
function updateProgressBars() {
    const progressBars = document.querySelectorAll('[style*="width:"]');
    progressBars.forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => {
            bar.style.width = width;
        }, 100);
    });
}

// Anima le progress bar al caricamento
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(updateProgressBars, 500);
});

// Sistema di notifiche toast
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container');
    
    const toast = document.createElement('div');
    toast.className = `flex items-center p-4 mb-4 text-sm rounded-lg shadow-lg transition-all duration-300`;
    
    const colors = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white', 
        info: 'bg-blue-500 text-white',
        warning: 'bg-yellow-500 text-white'
    };
    
    const icons = {
        success: 'fas fa-check-circle',
        error: 'fas fa-exclamation-circle',
        info: 'fas fa-info-circle',
        warning: 'fas fa-exclamation-triangle'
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
    
    // Auto-remove dopo 5 secondi
    setTimeout(() => {
        if (toast.parentElement) {
            toast.remove();
        }
    }, 5000);
}

// Utility per escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

console.log('Pagina dettagli progetto caricata:', {
    projectId: <?= $project['id'] ?>,
    projectName: '<?= addslashes($project['name']) ?>',
    membersCount: <?= count($members) ?>,
    canEdit: <?= $canEdit ? 'true' : 'false' ?>,
    canManageMembers: <?= $canManageMembers ? 'true' : 'false' ?>
});
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>