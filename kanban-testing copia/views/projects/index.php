<?php
/**
 * Vista Index Progetti
 * Mostra la lista dei progetti accessibili all'utente
 */

// Ottiamo i dati necessari
$currentUser = AuthMiddleware::getCurrentUser();
$canCreateProject = in_array($currentUser['role'], ['admin', 'project_manager']);

// Messaggi di feedback
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);
?>

<div class="min-h-screen bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <i class="fas fa-tasks text-blue-600 text-xl"></i>
                        <span class="ml-2 text-xl font-bold text-gray-900">Majorbit Area testing</span>
                    </div>
                    
                    <!-- Navigation menu -->
                    <div class="hidden md:ml-10 md:flex md:space-x-8">
                        <a href="/dashboard" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium">Dashboard</a>
                        <a href="/projects" class="text-blue-600 border-b-2 border-blue-600 px-1 pt-1 text-sm font-medium">Progetti</a>
                        <a href="/test-cases" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium">Test Cases</a>
                        <a href="/reports" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium">Report</a>
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            <a href="/users" class="text-gray-500 hover:text-gray-700 px-1 pt-1 text-sm font-medium">Utenti</a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Ciao, <strong><?= htmlspecialchars($currentUser['username']) ?></strong></span>
                    <span class="text-sm text-gray-500 capitalize"><?= htmlspecialchars($currentUser['role']) ?></span>
                    <a href="/auth/logout" class="text-red-600 hover:text-red-800 text-sm">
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
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-project-diagram mr-3 text-blue-600"></i>
                        Progetti
                    </h1>
                    <p class="mt-2 text-gray-600">
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            Gestisci tutti i progetti della piattaforma
                        <?php else: ?>
                            I tuoi progetti di testing
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if ($canCreateProject): ?>
                    <a href="/projects/create" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        Nuovo Progetto
                    </a>
                <?php endif; ?>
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

            <!-- Lista progetti -->
            <?php if (!empty($projects)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($projects as $project): ?>
                        <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200 hover:shadow-md transition-shadow">
                            <!-- Header progetto -->
                            <div class="px-6 py-4 border-b border-gray-200">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="text-lg font-medium text-gray-900 mb-1">
                                            <?= htmlspecialchars($project['name']) ?>
                                        </h3>
                                        <p class="text-sm text-gray-500">
                                            Creato il <?= date('d/m/Y', strtotime($project['created_at'])) ?>
                                        </p>
                                    </div>
                                    <span class="px-2 py-1 text-xs font-medium rounded-full <?php
                                        switch($project['status']) {
                                            case 'active': echo 'bg-green-100 text-green-800'; break;
                                            case 'completed': echo 'bg-blue-100 text-blue-800'; break;
                                            case 'archived': echo 'bg-gray-100 text-gray-800'; break;
                                            case 'planning': echo 'bg-yellow-100 text-yellow-800'; break;
                                            default: echo 'bg-gray-100 text-gray-800';
                                        }
                                    ?>">
                                        <?= ucfirst($project['status']) ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Contenuto progetto -->
                            <div class="px-6 py-4">
                                <?php if (!empty($project['description'])): ?>
                                    <p class="text-gray-600 text-sm mb-4 line-clamp-3">
                                        <?= htmlspecialchars(substr($project['description'], 0, 120)) ?>
                                        <?= strlen($project['description']) > 120 ? '...' : '' ?>
                                    </p>
                                <?php endif; ?>

                                <!-- Informazioni aggiuntive -->
                                <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                                    <div class="flex items-center">
                                        <i class="fas fa-user mr-1"></i>
                                        <?php if (isset($project['user_role']) && $project['user_role'] === 'owner'): ?>
                                            <span class="text-blue-600 font-medium">Proprietario</span>
                                        <?php else: ?>
                                            <span>Membro</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!empty($project['start_date']) || !empty($project['end_date'])): ?>
                                        <div class="flex items-center">
                                            <i class="fas fa-calendar mr-1"></i>
                                            <?php if (!empty($project['end_date'])): ?>
                                                <?= date('d/m/Y', strtotime($project['end_date'])) ?>
                                            <?php else: ?>
                                                <?= date('d/m/Y', strtotime($project['start_date'])) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Footer con azioni -->
                            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                                <div class="flex justify-between items-center">
                                    <div class="flex space-x-2">
                                        <a href="/projects/<?= $project['id'] ?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                            <i class="fas fa-eye mr-1"></i>
                                            Dettagli
                                        </a>
                                        <a href="/projects/<?= $project['id'] ?>/kanban" class="text-purple-600 hover:text-purple-800 text-sm font-medium">
                                            <i class="fas fa-columns mr-1"></i>
                                            Kanban
                                        </a>
                                    </div>
                                    
                                    <?php 
                                    $canEdit = ($currentUser['role'] === 'admin' || $project['owner_id'] == $currentUser['id']);
                                    $canManageMembers = $canEdit || $currentUser['role'] === 'project_manager';
                                    ?>
                                    
                                    <?php if ($canEdit || $canManageMembers): ?>
                                        <div class="flex space-x-1">
                                            <?php if ($canManageMembers): ?>
                                                <a href="/projects/<?= $project['id'] ?>/members" class="text-gray-600 hover:text-gray-800" title="Gestisci membri">
                                                    <i class="fas fa-users text-sm"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($canEdit): ?>
                                                <a href="/projects/<?= $project['id'] ?>/edit" class="text-gray-600 hover:text-gray-800" title="Modifica progetto">
                                                    <i class="fas fa-edit text-sm"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Statistiche -->
                <div class="mt-8 bg-white rounded-lg border border-gray-200 p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        <i class="fas fa-chart-bar mr-2 text-blue-600"></i>
                        Statistiche
                    </h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-blue-600"><?= count($projects) ?></div>
                            <div class="text-sm text-gray-500">Progetti Totali</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-green-600">
                                <?= count(array_filter($projects, fn($p) => $p['status'] === 'active')) ?>
                            </div>
                            <div class="text-sm text-gray-500">Attivi</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-blue-600">
                                <?= count(array_filter($projects, fn($p) => $p['status'] === 'completed')) ?>
                            </div>
                            <div class="text-sm text-gray-500">Completati</div>
                        </div>
                        <div class="text-center">
                            <div class="text-2xl font-bold text-yellow-600">
                                <?= count(array_filter($projects, fn($p) => $p['status'] === 'planning')) ?>
                            </div>
                            <div class="text-sm text-gray-500">In Planning</div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- Stato vuoto -->
                <div class="text-center py-12">
                    <div class="mx-auto w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-project-diagram text-gray-400 text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Nessun progetto</h3>
                    <p class="text-gray-500 mb-6">
                        <?php if ($canCreateProject): ?>
                            Non hai ancora nessun progetto. Inizia creandone uno!
                        <?php else: ?>
                            Non sei ancora assegnato a nessun progetto. Contatta un project manager per essere aggiunto.
                        <?php endif; ?>
                    </p>
                    
                    <?php if ($canCreateProject): ?>
                        <a href="/projects/create" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                            <i class="fas fa-plus mr-2"></i>
                            Crea il primo progetto
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>