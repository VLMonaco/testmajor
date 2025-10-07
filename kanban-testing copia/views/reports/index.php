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
                        <h1 class="text-3xl font-bold text-gray-900">
                            <i class="fas fa-chart-bar mr-2"></i>
                            Report & Statistiche
                        </h1>
                        <p class="mt-1 text-sm text-gray-500">
                            Analizza le performance e i progressi del testing
                        </p>
                    </div>
                    
                    <div class="mt-4 flex space-x-3 md:mt-0 md:ml-4">
                        <!-- Filtro progetto -->
                        <form method="GET" class="flex items-center space-x-2">
                            <select name="project" class="input-field text-sm w-48" onchange="this.form.submit()">
                                <option value="">Tutti i progetti</option>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?= $project->id ?>" <?= $selectedProjectId == $project->id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($project->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Statistiche principali -->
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
                                    <dd class="text-2xl font-bold text-gray-900"><?= $generalStats['total_test_cases'] ?? 0 ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Success Rate -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-500 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Success Rate</dt>
                                    <dd class="text-2xl font-bold text-gray-900"><?= number_format($generalStats['success_rate'] ?? 0, 1) ?>%</dd>
                                    <dd class="text-sm text-green-600"><?= $generalStats['passed'] ?? 0 ?> test passed</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Defect Density -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-bug text-red-500 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Defect Density</dt>
                                    <dd class="text-2xl font-bold text-gray-900"><?= number_format($generalStats['defect_density'] ?? 0, 2) ?></dd>
                                    <dd class="text-sm text-red-600">Difetti per test</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Productivity Index -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-tachometer-alt text-purple-500 text-2xl"></i>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">Productivity Index</dt>
                                    <dd class="text-2xl font-bold text-gray-900"><?= number_format($generalStats['productivity_index'] ?? 0, 1) ?></dd>
                                    <dd class="text-sm text-gray-600">Test completati/giorno</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Advanced KPIs Section -->
            <?php if (!empty($advancedKPIs)): ?>
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-6">
                    <i class="fas fa-chart-line mr-2"></i>
                    KPI Avanzati
                </h2>

                <!-- Velocity KPIs -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                <i class="fas fa-rocket mr-2"></i>
                                Velocità di Testing
                            </h3>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">Test/Settimana</span>
                                <span class="text-2xl font-bold text-blue-600"><?= $advancedKPIs['velocity']['weekly_completed'] ?? 0 ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">Test/Mese</span>
                                <span class="text-2xl font-bold text-blue-600"><?= $advancedKPIs['velocity']['monthly_completed'] ?? 0 ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">Media Giornaliera</span>
                                <span class="text-lg font-semibold text-gray-900"><?= $advancedKPIs['velocity']['daily_average'] ?? 0 ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Quality KPIs -->
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                <i class="fas fa-award mr-2"></i>
                                Qualità
                            </h3>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">First Pass Yield</span>
                                <span class="text-2xl font-bold text-green-600"><?= number_format($advancedKPIs['quality']['first_pass_yield'] ?? 0, 1) ?>%</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">Defect Detection %</span>
                                <span class="text-2xl font-bold text-yellow-600"><?= number_format($advancedKPIs['quality']['defect_detection_percentage'] ?? 0, 1) ?>%</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">Critical Failures</span>
                                <span class="text-lg font-semibold text-red-600"><?= $advancedKPIs['quality']['critical_failures'] ?? 0 ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Efficiency KPIs -->
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">
                                <i class="fas fa-clock mr-2"></i>
                                Efficienza
                            </h3>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">Estimation Accuracy</span>
                                <span class="text-2xl font-bold text-purple-600"><?= number_format($advancedKPIs['efficiency']['time_estimation_accuracy'] ?? 0, 1) ?>%</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">On-time Delivery</span>
                                <span class="text-2xl font-bold text-indigo-600"><?= number_format($advancedKPIs['efficiency']['on_time_delivery_rate'] ?? 0, 1) ?>%</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-700">Avg Actual Hours</span>
                                <span class="text-lg font-semibold text-gray-900"><?= number_format($advancedKPIs['efficiency']['average_actual_hours'] ?? 0, 1) ?>h</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Trend Analysis Migliorata -->
                <?php if (!empty($advancedKPIs['trends'])): ?>
                <div class="bg-white shadow rounded-lg mb-6">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-medium text-gray-900">
                                <i class="fas fa-chart-area mr-2"></i>
                                Analisi Trend (Ultimi 30 giorni)
                            </h3>
                            <?php if (!empty($advancedKPIs['trends']['trend_metrics'])): ?>
                                <div class="flex items-center space-x-4 text-sm">
                                    <?php 
                                    $direction = $advancedKPIs['trends']['trend_metrics']['trend_direction'] ?? 'stable';
                                    $growth = $advancedKPIs['trends']['trend_metrics']['weekly_growth'] ?? 0;
                                    ?>
                                    <div class="flex items-center <?= 
                                        $direction === 'growing' ? 'text-green-600' : 
                                        ($direction === 'declining' ? 'text-red-600' : 'text-gray-600') 
                                    ?>">
                                        <i class="fas <?= 
                                            $direction === 'growing' ? 'fa-arrow-up' : 
                                            ($direction === 'declining' ? 'fa-arrow-down' : 'fa-minus') 
                                        ?> mr-1"></i>
                                        <span class="font-medium"><?= $growth > 0 ? '+' : '' ?><?= $growth ?>%</span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Metriche di Trend -->
                    <?php if (!empty($advancedKPIs['trends']['trend_metrics'])): ?>
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div class="text-center" data-trend-metric>
                                <div class="text-2xl font-bold text-blue-600" data-counter>
                                    <?= $advancedKPIs['trends']['trend_metrics']['total_tests_completed'] ?>
                                </div>
                                <div class="text-xs text-gray-600">Test Completati</div>
                            </div>
                            <div class="text-center" data-trend-metric>
                                <div class="text-2xl font-bold text-green-600" data-counter>
                                    <?= $advancedKPIs['trends']['trend_metrics']['avg_daily_activity'] ?>
                                </div>
                                <div class="text-xs text-gray-600">Media Giornaliera</div>
                            </div>
                            <div class="text-center" data-trend-metric>
                                <div class="text-2xl font-bold text-purple-600" data-counter>
                                    <?= $advancedKPIs['trends']['trend_metrics']['current_streak'] ?>
                                </div>
                                <div class="text-xs text-gray-600">Giorni Consecutivi</div>
                            </div>
                            <div class="text-center">
                                <?php if ($advancedKPIs['trends']['trend_metrics']['most_productive_day']): ?>
                                    <div class="text-lg font-bold text-orange-600">
                                        <?= date('d/m', strtotime($advancedKPIs['trends']['trend_metrics']['most_productive_day']['date'])) ?>
                                    </div>
                                    <div class="text-xs text-gray-600">Giorno Top</div>
                                <?php else: ?>
                                    <div class="text-lg font-bold text-gray-400">-</div>
                                    <div class="text-xs text-gray-600">Giorno Top</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="p-6">
                        <!-- Grafico Attività Migliorato -->
                        <div class="mb-8">
                            <h4 class="text-sm font-medium text-gray-700 mb-4 flex items-center">
                                <i class="fas fa-chart-line mr-2"></i>
                                Attività Giornaliera (30 giorni completi)
                            </h4>
                            <div class="relative">
                                <!-- Chart container -->
                                <div class="flex items-end justify-between space-x-1 h-32 mb-2">
                                    <?php 
                                    $dailyActivity = $advancedKPIs['trends']['daily_activity'] ?? [];
                                    if (!empty($dailyActivity) && is_array($dailyActivity)):
                                        $maxCount = max(array_column($dailyActivity, 'count'));
                                        $maxCount = max($maxCount, 1); // Evita divisione per zero
                                        
                                        foreach ($dailyActivity as $index => $day): 
                                            $totalHeight = $maxCount > 0 ? ($day['count'] / $maxCount) * 100 : 0;
                                            $passedHeight = $day['count'] > 0 ? ($day['passed'] / $day['count']) * $totalHeight : 0;
                                            $failedHeight = $day['count'] > 0 ? ($day['failed'] / $day['count']) * $totalHeight : 0;
                                            $isWeekend = in_array(date('N', strtotime($day['date'])), [6, 7]);
                                    ?>
                                        <div class="flex flex-col items-center group relative">
                                            <!-- Barra attività -->
                                            <div class="w-3 bg-gray-200 rounded-t relative <?= $isWeekend ? 'opacity-60' : '' ?>" 
                                                 style="height: <?= max($totalHeight, 2) ?>%" 
                                                 title="<?= date('d/m/Y', strtotime($day['date'])) ?>: <?= $day['count'] ?> test (<?= $day['passed'] ?> passed, <?= $day['failed'] ?> failed)">
                                                <!-- Sezione passed (verde) -->
                                                <div class="absolute bottom-0 left-0 w-full bg-green-500 rounded-t" 
                                                     style="height: <?= $passedHeight ?>%"></div>
                                                <!-- Sezione failed (rosso) sopra -->
                                                <div class="absolute bottom-0 left-0 w-full bg-red-500" 
                                                     style="height: <?= $failedHeight ?>%; bottom: <?= $passedHeight ?>%"></div>
                                            </div>
                                            
                                            <!-- Data (ogni 5 giorni) -->
                                            <?php if ($index % 5 === 0): ?>
                                                <span class="text-xs text-gray-500 mt-1 transform -rotate-45 origin-left">
                                                    <?= date('d/m', strtotime($day['date'])) ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <!-- Tooltip dettagliato -->
                                            <div class="absolute bottom-full mb-2 left-1/2 transform -translate-x-1/2 bg-gray-800 text-white text-xs rounded py-2 px-3 opacity-0 group-hover:opacity-100 transition-opacity z-10 whitespace-nowrap">
                                                <div class="font-medium"><?= date('d/m/Y', strtotime($day['date'])) ?></div>
                                                <div>Totale: <?= $day['count'] ?> test</div>
                                                <div class="text-green-300">Passed: <?= $day['passed'] ?></div>
                                                <div class="text-red-300">Failed: <?= $day['failed'] ?></div>
                                                <?php if ($day['avg_hours'] > 0): ?>
                                                    <div class="text-blue-300">Avg: <?= $day['avg_hours'] ?>h</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; else: ?>
                                        <div class="text-gray-500 text-sm text-center w-full py-8">
                                            Nessun dato di attività disponibile
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Legenda -->
                                <div class="flex items-center justify-center space-x-4 text-xs text-gray-600">
                                    <div class="flex items-center">
                                        <div class="w-3 h-3 bg-green-500 rounded mr-1"></div>
                                        <span>Passed</span>
                                    </div>
                                    <div class="flex items-center">
                                        <div class="w-3 h-3 bg-red-500 rounded mr-1"></div>
                                        <span>Failed</span>
                                    </div>
                                    <div class="flex items-center">
                                        <div class="w-3 h-3 bg-gray-200 rounded mr-1"></div>
                                        <span>Nessuna attività</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Analisi Settimanale e Heatmap -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                            <!-- Analisi Settimanale -->
                            <?php if (!empty($advancedKPIs['trends']['weekly_analysis'])): ?>
                            <div>
                                <h4 class="text-sm font-medium text-gray-700 mb-3 flex items-center">
                                    <i class="fas fa-calendar-week mr-2"></i>
                                    Andamento Settimanale
                                </h4>
                                <div class="space-y-3">
                                    <?php foreach ($advancedKPIs['trends']['weekly_analysis'] as $week): ?>
                                    <div class="bg-gray-50 rounded-lg p-4">
                                        <div class="flex justify-between items-start mb-2">
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    Settimana <?= date('W', strtotime($week['start_date'])) ?>
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    <?= date('d/m', strtotime($week['start_date'])) ?> - <?= date('d/m', strtotime($week['end_date'])) ?>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-lg font-bold text-blue-600"><?= $week['total_completed'] ?></div>
                                                <div class="text-xs text-gray-600">test completati</div>
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-between text-sm">
                                            <div class="flex items-center space-x-3">
                                                <span class="text-green-600">
                                                    <i class="fas fa-check mr-1"></i><?= $week['passed'] ?>
                                                </span>
                                                <span class="text-red-600">
                                                    <i class="fas fa-times mr-1"></i><?= $week['failed'] ?>
                                                </span>
                                                <span class="text-gray-600">
                                                    <i class="fas fa-calendar-day mr-1"></i><?= $week['days_active'] ?> giorni attivi
                                                </span>
                                            </div>
                                            <div class="text-sm font-medium <?= $week['success_rate'] >= 70 ? 'text-green-600' : ($week['success_rate'] >= 50 ? 'text-yellow-600' : 'text-red-600') ?>">
                                                <?= $week['success_rate'] ?>% successo
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Heatmap Giorni della Settimana -->
                            <?php if (!empty($advancedKPIs['trends']['weekday_heatmap'])): ?>
                            <div>
                                <h4 class="text-sm font-medium text-gray-700 mb-3 flex items-center">
                                    <i class="fas fa-fire mr-2"></i>
                                    Heatmap Giorni della Settimana
                                </h4>
                                <div class="space-y-2">
                                    <?php foreach ($advancedKPIs['trends']['weekday_heatmap'] as $weekday): ?>
                                    <div class="flex items-center">
                                        <div class="w-20 text-sm text-gray-700"><?= $weekday['name'] ?></div>
                                        <div class="flex-1 ml-3">
                                            <div class="flex items-center">
                                                <div class="flex-1 h-6 bg-gray-100 rounded-full overflow-hidden">
                                                    <div class="h-full bg-gradient-to-r from-blue-400 to-blue-600 rounded-full transition-all duration-300" 
                                                         style="width: <?= $weekday['intensity'] ?>%"
                                                         data-weekday-intensity="<?= $weekday['intensity'] ?>"
                                                         title="<?= $weekday['name'] ?>: <?= $weekday['average'] ?> test medi"></div>
                                                </div>
                                                <div class="ml-3 text-sm font-medium text-gray-900 w-12 text-right">
                                                    <?= $weekday['average'] ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="mt-3 text-xs text-gray-500 text-center">
                                    Media test completati per giorno della settimana
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Charts Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <!-- Status Distribution -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-pie-chart mr-2"></i>
                            Distribuzione per Status
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <?php if (!empty($statusStats)): ?>
                                <?php foreach ($statusStats as $stat): ?>
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <?php
                                            $statusColors = [
                                                'not_started' => 'bg-gray-500',
                                                'in_progress' => 'bg-blue-500',
                                                'passed' => 'bg-green-500',
                                                'failed' => 'bg-red-500',
                                                'blocked' => 'bg-yellow-500'
                                            ];
                                            $color = $statusColors[$stat['test_status']] ?? 'bg-gray-500';
                                            ?>
                                            <div class="w-4 h-4 <?= $color ?> rounded mr-3"></div>
                                            <span class="text-sm font-medium text-gray-700">
                                                <?= ucfirst(str_replace('_', ' ', $stat['test_status'])) ?>
                                            </span>
                                        </div>
                                        <span class="text-sm text-gray-900"><?= $stat['count'] ?> test</span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-gray-500 text-sm">Nessun dato disponibile</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Progress Bar -->
                        <div class="mt-6">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-medium text-gray-700">Progresso Generale</span>
                                <span class="text-gray-900"><?= $generalStats['completion_rate'] ?? 0 ?>%</span>
                            </div>
                            <div class="mt-2 bg-gray-200 rounded-full h-3">
                                <div class="bg-blue-600 h-3 rounded-full" style="width: <?= $generalStats['completion_rate'] ?? 0 ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Priority Distribution -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            Distribuzione per Priorità
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <?php if (!empty($priorityStats)): ?>
                                <?php foreach ($priorityStats as $stat): ?>
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center">
                                            <?php
                                            $priorityColors = [
                                                'high' => 'bg-red-500',
                                                'medium' => 'bg-yellow-500',
                                                'low' => 'bg-green-500'
                                            ];
                                            $color = $priorityColors[$stat['priority']] ?? 'bg-gray-500';
                                            ?>
                                            <div class="w-4 h-4 <?= $color ?> rounded mr-3"></div>
                                            <span class="text-sm font-medium text-gray-700">
                                                <?= ucfirst($stat['priority']) ?>
                                            </span>
                                        </div>
                                        <span class="text-sm text-gray-900"><?= $stat['count'] ?> test</span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-gray-500 text-sm">Nessun dato disponibile</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Team Performance -->
            <?php if (!empty($teamPerformance)): ?>
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-users mr-2"></i>
                        Performance del Team
                    </h3>
                </div>
                <div class="overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Membro
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Test Assegnati
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Passed
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Failed
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Success Rate
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($teamPerformance as $member): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8 bg-gray-300 rounded-full flex items-center justify-center">
                                                <span class="text-sm font-medium text-gray-700">
                                                    <?= strtoupper(substr($member['username'], 0, 1)) ?>
                                                </span>
                                            </div>
                                            <div class="ml-3">
                                                <div class="text-sm font-medium text-gray-900">
                                                    <?= htmlspecialchars($member['username']) ?>
                                                </div>
                                                <?php if (!empty($member['first_name']) || !empty($member['last_name'])): ?>
                                                    <div class="text-sm text-gray-500">
                                                        <?= htmlspecialchars(trim($member['first_name'] . ' ' . $member['last_name'])) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?= $member['total_assigned'] ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            <?= $member['passed'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                            <?= $member['failed'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= $member['pass_rate'] ?>%
                                            </div>
                                            <div class="ml-2 w-16 bg-gray-200 rounded-full h-2">
                                                <div class="bg-green-600 h-2 rounded-full" style="width: <?= $member['pass_rate'] ?>%"></div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Activity -->
            <?php if (!empty($recentActivity)): ?>
            <div class="bg-white shadow rounded-lg mb-8">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-clock mr-2"></i>
                        Attività Recenti
                    </h3>
                </div>
                <div class="p-6">
                    <div class="flow-root">
                        <ul class="-mb-8">
                            <?php foreach ($recentActivity as $index => $activity): ?>
                                <li>
                                    <div class="relative pb-8">
                                        <?php if ($index < count($recentActivity) - 1): ?>
                                            <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                                        <?php endif; ?>
                                        <div class="relative flex space-x-3">
                                            <div>
                                                <?php
                                                $statusColors = [
                                                    'not_started' => 'bg-gray-500',
                                                    'in_progress' => 'bg-blue-500',
                                                    'passed' => 'bg-green-500',
                                                    'failed' => 'bg-red-500',
                                                    'blocked' => 'bg-yellow-500'
                                                ];
                                                $color = $statusColors[$activity['test_status']] ?? 'bg-gray-500';
                                                ?>
                                                <span class="h-8 w-8 rounded-full <?= $color ?> flex items-center justify-center ring-8 ring-white">
                                                    <i class="fas fa-tasks text-white text-xs"></i>
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                                <div>
                                                    <p class="text-sm text-gray-500">
                                                        <span class="font-medium text-gray-900">
                                                            <?= htmlspecialchars($activity['title']) ?>
                                                        </span>
                                                        <span class="text-gray-500">in</span>
                                                        <span class="font-medium text-gray-900">
                                                            <?= htmlspecialchars($activity['project_name']) ?>
                                                        </span>
                                                        <span class="text-gray-500">→</span>
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $statusColors[$activity['test_status']] ?? 'bg-gray-100' ?> text-white">
                                                            <?= ucfirst(str_replace('_', ' ', $activity['test_status'])) ?>
                                                        </span>
                                                    </p>
                                                </div>
                                                <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                                    <?= date('d/m H:i', strtotime($activity['updated_at'])) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-bolt mr-2"></i>
                        Azioni Rapide
                    </h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <a href="/projects/create" class="block p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-300 hover:bg-blue-50 transition-colors duration-200">
                            <div class="text-center">
                                <i class="fas fa-plus-circle text-blue-600 text-2xl mb-2"></i>
                                <h4 class="font-medium text-gray-900">Nuovo Progetto</h4>
                                <p class="text-sm text-gray-500">Crea un nuovo progetto di testing</p>
                            </div>
                        </a>
                        
                        <a href="/test-cases/create" class="block p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-green-300 hover:bg-green-50 transition-colors duration-200">
                            <div class="text-center">
                                <i class="fas fa-tasks text-green-600 text-2xl mb-2"></i>
                                <h4 class="font-medium text-gray-900">Nuovo Test Case</h4>
                                <p class="text-sm text-gray-500">Aggiungi un test case</p>
                            </div>
                        </a>
                        
                        <a href="/projects" class="block p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-purple-300 hover:bg-purple-50 transition-colors duration-200">
                            <div class="text-center">
                                <i class="fas fa-columns text-purple-600 text-2xl mb-2"></i>
                                <h4 class="font-medium text-gray-900">Kanban Boards</h4>
                                <p class="text-sm text-gray-500">Gestisci i test con drag & drop</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- JavaScript per interazioni avanzate dei trend -->
<script>
// Smooth animations per le barre del grafico
document.addEventListener('DOMContentLoaded', function() {
    // Animazione per le barre della heatmap
    const heatmapBars = document.querySelectorAll('.bg-gradient-to-r');
    heatmapBars.forEach((bar, index) => {
        const finalWidth = bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => {
            bar.style.width = finalWidth;
            bar.style.transition = 'width 0.8s ease-out';
        }, 300 + index * 150);
    });
    
    // Animazione per le metriche di trend
    const trendMetrics = document.querySelectorAll('[data-trend-metric]');
    trendMetrics.forEach((metric, index) => {
        metric.style.opacity = '0';
        metric.style.transform = 'translateY(20px)';
        setTimeout(() => {
            metric.style.opacity = '1';
            metric.style.transform = 'translateY(0)';
            metric.style.transition = 'all 0.5s ease-out';
        }, 100 + index * 100);
    });
    
    // Animazione conteggio per i numeri grandi
    const counters = document.querySelectorAll('[data-counter]');
    counters.forEach(counter => {
        const target = parseInt(counter.textContent);
        let current = 0;
        const increment = target / 50;
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                counter.textContent = target;
                clearInterval(timer);
            } else {
                counter.textContent = Math.floor(current);
            }
        }, 30);
    });
});

// Tooltip avanzato per le barre del grafico
function initChartTooltips() {
    const chartBars = document.querySelectorAll('.group');
    chartBars.forEach(bar => {
        bar.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05)';
            this.style.transition = 'transform 0.2s ease';
        });
        
        bar.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
}

// Funzione per evidenziare pattern nei dati
function highlightPatterns() {
    const weekdayBars = document.querySelectorAll('[data-weekday-intensity]');
    weekdayBars.forEach(bar => {
        const intensity = parseInt(bar.dataset.weekdayIntensity);
        if (intensity > 80) {
            bar.classList.add('ring-2', 'ring-green-400');
        } else if (intensity < 20) {
            bar.classList.add('ring-2', 'ring-red-400');
        }
    });
}

// Inizializza le interazioni
document.addEventListener('DOMContentLoaded', function() {
    initChartTooltips();
    highlightPatterns();
    
    // Smooth scroll per le sezioni
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});

// Funzione per refresh dei dati (se necessario)
function refreshTrendData() {
    const refreshBtn = document.querySelector('[data-refresh-trends]');
    if (refreshBtn) {
        refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Aggiornamento...';
        refreshBtn.disabled = true;
        
        // Simula aggiornamento
        setTimeout(() => {
            location.reload();
        }, 2000);
    }
}
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>