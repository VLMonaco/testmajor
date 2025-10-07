<?php
require_once __DIR__ . '/../config/config.php';

// Middleware di autenticazione
$authMiddleware = new AuthMiddleware();
$authMiddleware->handle();

$projectController = new ProjectController();
$userController = new UserController();

// Include required models
require_once __DIR__ . '/../src/models/TestCase.php';

// Statistiche per la dashboard
$userProjects = $projectController->getUserProjects($_SESSION['user_id']);
$totalProjects = count($userProjects);

// Statistiche test cases
$totalTestCases = 0;
$passedTests = 0;
$failedTests = 0;
$blockedTests = 0;
$inProgressTests = 0;
$notStartedTests = 0;

foreach ($userProjects as $project) {
    $testCases = TestCase::getByProject($project['id']);
    $totalTestCases += count($testCases);
    
    foreach ($testCases as $testCase) {
        switch ($testCase->test_status) {
            case 'passed':
                $passedTests++;
                break;
            case 'failed':
                $failedTests++;
                break;
            case 'blocked':
                $blockedTests++;
                break;
            case 'in_progress':
                $inProgressTests++;
                break;
            case 'not_started':
                $notStartedTests++;
                break;
        }
    }
}

// Progetti recenti (ultimi 5)
$recentProjects = array_slice($userProjects, 0, 5);

$pageTitle = 'Dashboard';
include __DIR__ . '/../views/layouts/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header Dashboard -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Benvenuto, <?= htmlspecialchars($_SESSION['username']) ?>!
            </h1>
            <p class="text-gray-600 mt-2">
                Panoramica generale dei tuoi progetti e test case
            </p>
        </div>

        <!-- Statistiche Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            <!-- Progetti Totali -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Progetti Totali</dt>
                                <dd class="text-lg font-medium text-gray-900"><?= $totalProjects ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Test Cases Totali -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Test Cases</dt>
                                <dd class="text-lg font-medium text-gray-900"><?= $totalTestCases ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Test in Progress -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">In Progress</dt>
                                <dd class="text-lg font-medium text-blue-600"><?= $inProgressTests ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Test Passati -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Test Passati</dt>
                                <dd class="text-lg font-medium text-emerald-600"><?= $passedTests ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Test Falliti -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Test Falliti</dt>
                                <dd class="text-lg font-medium text-red-600"><?= $failedTests ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grafico Progress -->
        <?php if ($totalTestCases > 0): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Progress Test Cases</h3>
                <div class="space-y-4">
                    <!-- Passed -->
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Passati (<?= $passedTests ?>)</span>
                        <div class="w-32 bg-gray-200 rounded-full h-2">
                            <div class="bg-emerald-600 h-2 rounded-full" style="width: <?= $totalTestCases > 0 ? ($passedTests / $totalTestCases) * 100 : 0 ?>%"></div>
                        </div>
                    </div>
                    <!-- Failed -->
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Falliti (<?= $failedTests ?>)</span>
                        <div class="w-32 bg-gray-200 rounded-full h-2">
                            <div class="bg-red-600 h-2 rounded-full" style="width: <?= $totalTestCases > 0 ? ($failedTests / $totalTestCases) * 100 : 0 ?>%"></div>
                        </div>
                    </div>
                    <!-- In Progress -->
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">In Progress (<?= $inProgressTests ?>)</span>
                        <div class="w-32 bg-gray-200 rounded-full h-2">
                            <div class="bg-blue-600 h-2 rounded-full" style="width: <?= $totalTestCases > 0 ? ($inProgressTests / $totalTestCases) * 100 : 0 ?>%"></div>
                        </div>
                    </div>
                    <!-- Blocked -->
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Bloccati (<?= $blockedTests ?>)</span>
                        <div class="w-32 bg-gray-200 rounded-full h-2">
                            <div class="bg-yellow-600 h-2 rounded-full" style="width: <?= $totalTestCases > 0 ? ($blockedTests / $totalTestCases) * 100 : 0 ?>%"></div>
                        </div>
                    </div>
                    <!-- Not Started -->
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">Non Iniziati (<?= $notStartedTests ?>)</span>
                        <div class="w-32 bg-gray-200 rounded-full h-2">
                            <div class="bg-gray-400 h-2 rounded-full" style="width: <?= $totalTestCases > 0 ? ($notStartedTests / $totalTestCases) * 100 : 0 ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Azioni Rapide</h3>
                <div class="space-y-3">
                    <a href="/projects/create" class="flex items-center p-3 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                        <svg class="h-5 w-5 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                        <span class="text-blue-700">Nuovo Progetto</span>
                    </a>
                    
                    <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'project_manager'): ?>
                    <a href="/users" class="flex items-center p-3 bg-green-50 hover:bg-green-100 rounded-lg transition-colors">
                        <svg class="h-5 w-5 text-green-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                        </svg>
                        <span class="text-green-700">Gestisci Utenti</span>
                    </a>
                    <?php endif; ?>
                    
                    <a href="/reports" class="flex items-center p-3 bg-purple-50 hover:bg-purple-100 rounded-lg transition-colors">
                        <svg class="h-5 w-5 text-purple-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <span class="text-purple-700">Visualizza Report</span>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Progetti Recenti -->
        <div class="bg-white shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                    Progetti Recenti
                </h3>
                
                <?php if (empty($recentProjects)): ?>
                <div class="text-center py-8">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                    <h4 class="mt-4 text-lg font-medium text-gray-900">Nessun progetto ancora</h4>
                    <p class="mt-2 text-gray-500">Inizia creando il tuo primo progetto.</p>
                    <div class="mt-6">
                        <a href="/projects/create" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                            Crea Progetto
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($recentProjects as $project): ?>
                    <div class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 transition-colors">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <h4 class="text-lg font-medium text-gray-900">
                                    <a href="/projects/<?= $project['id'] ?>/kanban" class="hover:text-blue-600">
                                        <?= htmlspecialchars($project['name']) ?>
                                    </a>
                                </h4>
                                <p class="text-gray-600 mt-1">
                                    <?= htmlspecialchars(substr($project['description'], 0, 100)) ?>
                                    <?= strlen($project['description']) > 100 ? '...' : '' ?>
                                </p>
                                <div class="flex items-center mt-2 text-sm text-gray-500">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                        <?= $project['status'] === 'active' ? 'bg-green-100 text-green-800' : 
                                           ($project['status'] === 'completed' ? 'bg-blue-100 text-blue-800' : 
                                            'bg-gray-100 text-gray-800') ?>">
                                        <?= ucfirst($project['status']) ?>
                                    </span>
                                    <span class="ml-4">
                                        Creato: <?= date('d/m/Y', strtotime($project['created_at'])) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="ml-4 flex-shrink-0 flex space-x-2">
                                <a href="/projects/<?= $project['id'] ?>/kanban" 
                                   class="inline-flex items-center px-3 py-1 border border-transparent text-sm font-medium rounded-md text-blue-700 bg-blue-100 hover:bg-blue-200">
                                    Kanban
                                </a>
                                <a href="/projects/<?= $project['id'] ?>" 
                                   class="inline-flex items-center px-3 py-1 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                    Dettagli
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="mt-6">
                    <a href="/projects" class="text-blue-600 hover:text-blue-700 font-medium">
                        Visualizza tutti i progetti →
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../views/layouts/footer.php'; ?>