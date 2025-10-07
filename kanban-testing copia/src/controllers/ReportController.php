<?php

/**
 * ReportController
 * Gestisce i report e le statistiche del sistema
 */
class ReportController 
{
    private $auth;
    private $config;
    private $db;

    public function __construct() 
    {
        $this->auth = new AuthController();
        $this->config = require CONFIG_PATH . '/config.php';
        $this->db = Database::getInstance();
    }

    /**
     * Dashboard dei report
     */
    public function index(): void 
    {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        try {
            // Ottieni progetti accessibili all'utente
            if ($currentUser->isAdmin()) {
                $projects = Project::getAll();
            } else {
                $projects = Project::getByUser($currentUser->id);
            }
            
            $selectedProjectId = (int)($_GET['project'] ?? 0);
            
            // Statistiche reali
            $generalStats = $this->getGeneralStats($selectedProjectId, $currentUser);
            $priorityStats = $this->getPriorityStats($selectedProjectId, $currentUser);
            $statusStats = $this->getStatusStats($selectedProjectId, $currentUser);
            $projectStats = $this->getProjectStats($currentUser);
            $recentActivity = $this->getRecentActivity($selectedProjectId, $currentUser);
            $teamPerformance = $this->getTeamPerformance($selectedProjectId, $currentUser);
            $advancedKPIs = $this->getAdvancedKPIs($selectedProjectId, $currentUser);
            
            $this->render('reports/index', [
                'title' => 'Report - ' . $this->config['app_name'],
                'projects' => $projects,
                'selectedProjectId' => $selectedProjectId,
                'generalStats' => $generalStats,
                'priorityStats' => $priorityStats,
                'statusStats' => $statusStats,
                'projectStats' => $projectStats,
                'recentActivity' => $recentActivity,
                'teamPerformance' => $teamPerformance,
                'advancedKPIs' => $advancedKPIs,
                'currentUser' => $currentUser
            ]);
            
        } catch (Exception $e) {
            error_log("Report error: " . $e->getMessage());
            $_SESSION['error'] = 'Errore nel caricamento dei report: ' . $e->getMessage();
            $this->redirect('/dashboard');
        }
    }

    /**
     * Report dettagliato per progetto
     */
    public function projectReport(int $projectId): void 
    {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        $project = Project::findById($projectId);
        if (!$project) {
            $_SESSION['error'] = 'Progetto non trovato';
            $this->redirect('/reports');
            return;
        }
        
        // Verifica accesso
        if (!$currentUser->isAdmin() && !$project->isMember($currentUser->id)) {
            $_SESSION['error'] = 'Accesso negato al progetto';
            $this->redirect('/reports');
            return;
        }
        
        // Statistiche dettagliate del progetto
        $projectStats = $project->getStats();
        $testCases = TestCase::getByProject($projectId);
        $members = $project->getMembers();
        
        // Analisi temporale
        $timelineData = $this->getProjectTimeline($projectId);
        
        // Performance per membro
        $memberPerformance = $this->getMemberPerformance($projectId);
        
        $this->render('reports/project', [
            'title' => 'Report ' . $project->name . ' - ' . $this->config['app_name'],
            'project' => $project,
            'projectStats' => $projectStats,
            'testCases' => $testCases,
            'members' => $members,
            'timelineData' => $timelineData,
            'memberPerformance' => $memberPerformance,
            'currentUser' => $currentUser
        ]);
    }

    /**
     * API: Dati per grafici
     */
    public function getChartData(): void 
    {
        $this->auth->requireAuth();
        $currentUser = $this->auth->getCurrentUser();
        
        $type = $_GET['type'] ?? '';
        $projectId = (int)($_GET['project_id'] ?? 0);
        
        try {
            switch ($type) {
                case 'status_trends':
                    $data = $this->getStatusTrends($projectId, $currentUser);
                    break;
                case 'priority_distribution':
                    $data = $this->getPriorityDistribution($projectId, $currentUser);
                    break;
                case 'team_performance':
                    $data = $this->getTeamPerformanceData($projectId, $currentUser);
                    break;
                case 'project_timeline':
                    $data = $this->getProjectTimelineData($projectId, $currentUser);
                    break;
                default:
                    $this->jsonResponse(['error' => 'Tipo di grafico non valido'], 400);
                    return;
            }
            
            $this->jsonResponse(['success' => true, 'data' => $data]);
            
        } catch (Exception $e) {
            error_log("Error getting chart data: " . $e->getMessage());
            $this->jsonResponse(['error' => 'Errore nel recupero dei dati'], 500);
        }
    }

    /**
     * Ottiene statistiche generali
     */
    private function getGeneralStats(int $projectId, $currentUser): array 
    {
        $sql = "SELECT 
                    COUNT(*) as total_test_cases,
                    SUM(CASE WHEN test_status = 'passed' THEN 1 ELSE 0 END) as passed,
                    SUM(CASE WHEN test_status = 'failed' THEN 1 ELSE 0 END) as failed,
                    SUM(CASE WHEN test_status = 'blocked' THEN 1 ELSE 0 END) as blocked,
                    SUM(CASE WHEN test_status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN test_status = 'not_started' THEN 1 ELSE 0 END) as not_started,
                    SUM(CASE WHEN estimated_hours IS NOT NULL THEN estimated_hours ELSE 0 END) as total_estimated_hours,
                    SUM(CASE WHEN actual_hours IS NOT NULL THEN actual_hours ELSE 0 END) as total_actual_hours
                FROM test_cases tc
                LEFT JOIN projects p ON tc.project_id = p.id";
        
        $params = [];
        
        if ($projectId) {
            $sql .= " WHERE tc.project_id = ?";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            // Non admin vedono solo i loro progetti
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $sql .= " WHERE tc.project_id IN ($placeholders)";
                $params = $projectIds;
            } else {
                $sql .= " WHERE 1=0"; // Nessun progetto accessibile
            }
        }
        
        $result = $this->db->fetch($sql, $params);
        
        // Calcola percentuali e KPIs avanzati
        $total = $result['total_test_cases'] ?? 0;
        if ($total > 0) {
            $result['passed_percentage'] = round(($result['passed'] / $total) * 100, 1);
            $result['failed_percentage'] = round(($result['failed'] / $total) * 100, 1);
            $result['blocked_percentage'] = round(($result['blocked'] / $total) * 100, 1);
            $result['in_progress_percentage'] = round(($result['in_progress'] / $total) * 100, 1);
            $result['not_started_percentage'] = round(($result['not_started'] / $total) * 100, 1);
            $result['completion_rate'] = round((($result['passed'] + $result['failed']) / $total) * 100, 1);
            $result['success_rate'] = round(($result['passed'] / ($result['passed'] + $result['failed'])) * 100, 1);
            $result['defect_density'] = round(($result['failed'] / $total) * 100, 1);
        } else {
            $result['passed_percentage'] = 0;
            $result['failed_percentage'] = 0;
            $result['blocked_percentage'] = 0;
            $result['in_progress_percentage'] = 0;
            $result['not_started_percentage'] = 0;
            $result['completion_rate'] = 0;
            $result['success_rate'] = 0;
            $result['defect_density'] = 0;
        }
        
        // KPIs temporali e di produttività
        $estimatedHours = $result['total_estimated_hours'] ?? 0;
        $actualHours = $result['total_actual_hours'] ?? 0;
        
        if ($estimatedHours > 0 && $actualHours > 0) {
            $result['time_variance'] = round((($actualHours - $estimatedHours) / $estimatedHours) * 100, 1);
            $result['productivity_index'] = round(($estimatedHours / $actualHours) * 100, 1);
        } else {
            $result['time_variance'] = 0;
            $result['productivity_index'] = 0;
        }
        
        if ($actualHours > 0) {
            $result['test_cases_per_hour'] = round($total / $actualHours, 2);
        } else {
            $result['test_cases_per_hour'] = 0;
        }
        
        return $result ?: [];
    }

    /**
     * Ottiene statistiche per priorità
     */
    private function getPriorityStats(int $projectId, $currentUser): array 
    {
        $sql = "SELECT priority, COUNT(*) as count 
                FROM test_cases tc
                LEFT JOIN projects p ON tc.project_id = p.id";
        
        $params = [];
        
        if ($projectId) {
            $sql .= " WHERE tc.project_id = ?";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $sql .= " WHERE tc.project_id IN ($placeholders)";
                $params = $projectIds;
            } else {
                return [];
            }
        }
        
        $sql .= " GROUP BY priority ORDER BY CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 ELSE 4 END";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Ottiene statistiche per status
     */
    private function getStatusStats(int $projectId, $currentUser): array 
    {
        $sql = "SELECT test_status, COUNT(*) as count 
                FROM test_cases tc
                LEFT JOIN projects p ON tc.project_id = p.id";
        
        $params = [];
        
        if ($projectId) {
            $sql .= " WHERE tc.project_id = ?";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $sql .= " WHERE tc.project_id IN ($placeholders)";
                $params = $projectIds;
            } else {
                return [];
            }
        }
        
        $sql .= " GROUP BY test_status ORDER BY CASE test_status WHEN 'not_started' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'passed' THEN 3 WHEN 'failed' THEN 4 WHEN 'blocked' THEN 5 ELSE 6 END";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Ottiene statistiche progetti
     */
    private function getProjectStats($currentUser): array 
    {
        if ($currentUser->isAdmin()) {
            $projects = Project::getAll();
        } else {
            $projects = Project::getByUser($currentUser->id);
        }
        
        $stats = [];
        foreach ($projects as $project) {
            $projectStats = $project->getStats();
            $stats[] = [
                'id' => $project->id,
                'name' => $project->name,
                'status' => $project->status,
                'total_test_cases' => $projectStats['total_test_cases'] ?? 0,
                'passed' => $projectStats['passed'] ?? 0,
                'failed' => $projectStats['failed'] ?? 0,
                'completion_rate' => $projectStats['total_test_cases'] > 0 
                    ? round((($projectStats['passed'] + $projectStats['failed']) / $projectStats['total_test_cases']) * 100, 1)
                    : 0
            ];
        }
        
        return $stats;
    }

    /**
     * Ottiene attività recenti
     */
    private function getRecentActivity(int $projectId, $currentUser): array 
    {
        $sql = "SELECT tc.id, tc.title, tc.test_status, tc.updated_at, 
                       p.name as project_name, p.id as project_id,
                       u.username as updated_by
                FROM test_cases tc
                LEFT JOIN projects p ON tc.project_id = p.id
                LEFT JOIN users u ON tc.assigned_to = u.id";
        
        $params = [];
        
        if ($projectId) {
            $sql .= " WHERE tc.project_id = ?";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $sql .= " WHERE tc.project_id IN ($placeholders)";
                $params = $projectIds;
            } else {
                return [];
            }
        }
        
        $sql .= " ORDER BY tc.updated_at DESC LIMIT 10";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Ottiene performance del team
     */
    private function getTeamPerformance(int $projectId, $currentUser): array 
    {
        $sql = "SELECT u.username, u.first_name, u.last_name,
                       COUNT(tc.id) as total_assigned,
                       SUM(CASE WHEN tc.test_status = 'passed' THEN 1 ELSE 0 END) as passed,
                       SUM(CASE WHEN tc.test_status = 'failed' THEN 1 ELSE 0 END) as failed,
                       SUM(CASE WHEN tc.actual_hours IS NOT NULL THEN tc.actual_hours ELSE 0 END) as total_hours
                FROM users u
                LEFT JOIN test_cases tc ON u.id = tc.assigned_to
                LEFT JOIN projects p ON tc.project_id = p.id";
        
        $params = [];
        
        if ($projectId) {
            $sql .= " WHERE tc.project_id = ? OR tc.project_id IS NULL";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $sql .= " WHERE tc.project_id IN ($placeholders) OR tc.project_id IS NULL";
                $params = $projectIds;
            }
        }
        
        $sql .= " GROUP BY u.id, u.username, u.first_name, u.last_name
                  HAVING total_assigned > 0
                  ORDER BY total_assigned DESC
                  LIMIT 10";
        
        $results = $this->db->fetchAll($sql, $params);
        
        // Calcola percentuali
        foreach ($results as &$result) {
            $total = $result['total_assigned'];
            if ($total > 0) {
                $result['pass_rate'] = round(($result['passed'] / $total) * 100, 1);
                $result['completion_rate'] = round((($result['passed'] + $result['failed']) / $total) * 100, 1);
            } else {
                $result['pass_rate'] = 0;
                $result['completion_rate'] = 0;
            }
        }
        
        return $results;
    }

    /**
     * Ottiene KPIs avanzati per il testing
     */
    private function getAdvancedKPIs(int $projectId, $currentUser): array 
    {
        $kpis = [];
        
        // Velocity KPIs - test cases completati negli ultimi 7, 30 giorni
        $kpis['velocity'] = $this->getVelocityKPIs($projectId, $currentUser);
        
        // Quality KPIs - metriche di qualità
        $kpis['quality'] = $this->getQualityKPIs($projectId, $currentUser);
        
        // Efficiency KPIs - efficienza del team
        $kpis['efficiency'] = $this->getEfficiencyKPIs($projectId, $currentUser);
        
        // Trend KPIs - tendenze temporali
        $kpis['trends'] = $this->getTrendKPIs($projectId, $currentUser);
        
        return $kpis;
    }
    
    /**
     * KPIs di velocità - test cases completati per periodo
     */
    private function getVelocityKPIs(int $projectId, $currentUser): array 
    {
        $whereClause = "WHERE 1=1";
        $params = [];
        
        if ($projectId) {
            $whereClause .= " AND tc.project_id = ?";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $whereClause .= " AND tc.project_id IN ($placeholders)";
                $params = array_merge($params, $projectIds);
            } else {
                return [];
            }
        }
        
        // Test cases completati negli ultimi 7 giorni
        $sql7d = "SELECT COUNT(*) as count 
                  FROM test_cases tc 
                  $whereClause 
                  AND tc.test_status IN ('passed', 'failed') 
                  AND DATE(tc.updated_at) >= DATE('now', '-7 days')";
        $velocity7d = $this->db->fetch($sql7d, $params)['count'] ?? 0;
        
        // Test cases completati negli ultimi 30 giorni
        $sql30d = "SELECT COUNT(*) as count 
                   FROM test_cases tc 
                   $whereClause 
                   AND tc.test_status IN ('passed', 'failed') 
                   AND DATE(tc.updated_at) >= DATE('now', '-30 days')";
        $velocity30d = $this->db->fetch($sql30d, $params)['count'] ?? 0;
        
        // Media giornaliera
        return [
            'weekly_completed' => $velocity7d,
            'monthly_completed' => $velocity30d,
            'daily_average' => round($velocity7d / 7, 1),
            'weekly_average' => round($velocity30d / 4, 1)
        ];
    }
    
    /**
     * KPIs di qualità
     */
    private function getQualityKPIs(int $projectId, $currentUser): array 
    {
        $whereClause = "WHERE 1=1";
        $params = [];
        
        if ($projectId) {
            $whereClause .= " AND tc.project_id = ?";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $whereClause .= " AND tc.project_id IN ($placeholders)";
                $params = array_merge($params, $projectIds);
            } else {
                return [];
            }
        }
        
        // First Pass Yield - percentuale di test passati al primo tentativo
        $sql = "SELECT 
                    COUNT(*) as total_tests,
                    SUM(CASE WHEN tc.test_status = 'passed' THEN 1 ELSE 0 END) as passed_tests,
                    SUM(CASE WHEN tc.test_status = 'failed' THEN 1 ELSE 0 END) as failed_tests,
                    SUM(CASE WHEN tc.test_status = 'blocked' THEN 1 ELSE 0 END) as blocked_tests,
                    SUM(CASE WHEN tc.priority = 'high' AND tc.test_status = 'failed' THEN 1 ELSE 0 END) as high_priority_failures
                FROM test_cases tc $whereClause";
        
        $result = $this->db->fetch($sql, $params);
        
        $total = $result['total_tests'] ?? 0;
        $passed = $result['passed_tests'] ?? 0;
        $failed = $result['failed_tests'] ?? 0;
        $blocked = $result['blocked_tests'] ?? 0;
        $highPriorityFailures = $result['high_priority_failures'] ?? 0;
        
        $quality = [];
        
        if ($total > 0) {
            $quality['first_pass_yield'] = round(($passed / $total) * 100, 1);
            $quality['defect_detection_percentage'] = round(($failed / $total) * 100, 1);
            $quality['blocked_test_percentage'] = round(($blocked / $total) * 100, 1);
        } else {
            $quality['first_pass_yield'] = 0;
            $quality['defect_detection_percentage'] = 0;
            $quality['blocked_test_percentage'] = 0;
        }
        
        $quality['critical_failures'] = $highPriorityFailures;
        
        // Test Coverage per priorità
        $priorityStats = $this->getPriorityStats($projectId, $currentUser);
        $quality['priority_coverage'] = $priorityStats;
        
        return $quality;
    }
    
    /**
     * KPIs di efficienza
     */
    private function getEfficiencyKPIs(int $projectId, $currentUser): array 
    {
        $whereClause = "WHERE tc.actual_hours IS NOT NULL AND tc.estimated_hours IS NOT NULL";
        $params = [];
        
        if ($projectId) {
            $whereClause .= " AND tc.project_id = ?";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $whereClause .= " AND tc.project_id IN ($placeholders)";
                $params = array_merge($params, $projectIds);
            } else {
                return [];
            }
        }
        
        $sql = "SELECT 
                    AVG(tc.actual_hours) as avg_actual_hours,
                    AVG(tc.estimated_hours) as avg_estimated_hours,
                    AVG(CASE WHEN tc.estimated_hours > 0 THEN (tc.actual_hours / tc.estimated_hours) * 100 ELSE 0 END) as avg_time_accuracy,
                    COUNT(CASE WHEN tc.actual_hours <= tc.estimated_hours THEN 1 END) as on_time_tests,
                    COUNT(*) as total_tracked_tests
                FROM test_cases tc $whereClause";
        
        $result = $this->db->fetch($sql, $params);
        
        $efficiency = [];
        $efficiency['average_actual_hours'] = round($result['avg_actual_hours'] ?? 0, 2);
        $efficiency['average_estimated_hours'] = round($result['avg_estimated_hours'] ?? 0, 2);
        $efficiency['time_estimation_accuracy'] = round($result['avg_time_accuracy'] ?? 0, 1);
        
        $totalTracked = $result['total_tracked_tests'] ?? 0;
        $onTime = $result['on_time_tests'] ?? 0;
        
        if ($totalTracked > 0) {
            $efficiency['on_time_delivery_rate'] = round(($onTime / $totalTracked) * 100, 1);
        } else {
            $efficiency['on_time_delivery_rate'] = 0;
        }
        
        return $efficiency;
    }
    
    /**
     * KPIs di trend temporali avanzati
     */
    private function getTrendKPIs(int $projectId, $currentUser): array 
    {
        $whereClause = "WHERE 1=1";
        $params = [];
        
        if ($projectId) {
            $whereClause .= " AND tc.project_id = ?";
            $params[] = $projectId;
        } elseif (!$currentUser->isAdmin()) {
            $projectIds = array_map(fn($p) => $p->id, Project::getByUser($currentUser->id));
            if (!empty($projectIds)) {
                $placeholders = str_repeat('?,', count($projectIds) - 1) . '?';
                $whereClause .= " AND tc.project_id IN ($placeholders)";
                $params = array_merge($params, $projectIds);
            } else {
                return [];
            }
        }
        
        // Trend degli ultimi 30 giorni con più dettagli
        $sql = "SELECT 
                    DATE(tc.updated_at) as date,
                    COUNT(CASE WHEN tc.test_status = 'passed' THEN 1 END) as passed_count,
                    COUNT(CASE WHEN tc.test_status = 'failed' THEN 1 END) as failed_count,
                    COUNT(CASE WHEN tc.test_status = 'blocked' THEN 1 END) as blocked_count,
                    COUNT(CASE WHEN tc.test_status = 'in_progress' THEN 1 END) as in_progress_count,
                    COUNT(*) as total_updated,
                    AVG(CASE WHEN tc.actual_hours IS NOT NULL AND tc.estimated_hours IS NOT NULL 
                        THEN tc.actual_hours ELSE NULL END) as avg_actual_hours,
                    COUNT(CASE WHEN tc.priority = 'high' THEN 1 END) as high_priority_count,
                    COUNT(CASE WHEN tc.priority = 'critical' THEN 1 END) as critical_priority_count
                FROM test_cases tc 
                $whereClause 
                AND DATE(tc.updated_at) >= DATE('now', '-30 days')
                GROUP BY DATE(tc.updated_at)
                ORDER BY DATE(tc.updated_at) ASC";
        
        $trendData = $this->db->fetchAll($sql, $params);
        
        // Genera tutti i giorni degli ultimi 30 giorni (anche quelli senza attività)
        $trends = $this->generateCompleteTrendData($trendData);
        
        // Calcola metriche di trend avanzate
        $trends['trend_metrics'] = $this->calculateTrendMetrics($trendData);
        
        // Analisi settimanale
        $trends['weekly_analysis'] = $this->getWeeklyTrendAnalysis($trendData);
        
        // Heatmap dei giorni della settimana
        $trends['weekday_heatmap'] = $this->getWeekdayHeatmap($trendData);
        
        return $trends;
    }
    
    /**
     * Genera dati completi per tutti i giorni degli ultimi 30 giorni
     */
    private function generateCompleteTrendData(array $rawData): array 
    {
        $dailyActivity = [];
        $activityTrend = [];
        
        // Crea array con indice per data per lookup veloce
        $dataByDate = [];
        foreach ($rawData as $day) {
            $dataByDate[$day['date']] = $day;
        }
        
        // Genera tutti i giorni degli ultimi 30 giorni
        for ($i = 29; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dayData = $dataByDate[$date] ?? [
                'date' => $date,
                'passed_count' => 0,
                'failed_count' => 0,
                'blocked_count' => 0,
                'in_progress_count' => 0,
                'total_updated' => 0,
                'avg_actual_hours' => 0,
                'high_priority_count' => 0,
                'critical_priority_count' => 0
            ];
            
            $dailyActivity[] = [
                'date' => $date,
                'count' => (int)$dayData['total_updated'],
                'passed' => (int)$dayData['passed_count'],
                'failed' => (int)$dayData['failed_count'],
                'blocked' => (int)$dayData['blocked_count'],
                'in_progress' => (int)$dayData['in_progress_count'],
                'avg_hours' => round((float)$dayData['avg_actual_hours'], 1),
                'high_priority' => (int)$dayData['high_priority_count'],
                'critical_priority' => (int)$dayData['critical_priority_count']
            ];
            
            $activityTrend[] = [
                'date' => $date,
                'tests_completed' => (int)$dayData['passed_count'] + (int)$dayData['failed_count'],
                'passed' => (int)$dayData['passed_count'],
                'failed' => (int)$dayData['failed_count'],
                'success_rate' => $dayData['passed_count'] + $dayData['failed_count'] > 0 
                    ? round(($dayData['passed_count'] / ($dayData['passed_count'] + $dayData['failed_count'])) * 100, 1) 
                    : 0
            ];
        }
        
        return [
            'daily_activity' => $dailyActivity,
            'activity_trend' => $activityTrend
        ];
    }
    
    /**
     * Calcola metriche di trend avanzate
     */
    private function calculateTrendMetrics(array $trendData): array 
    {
        if (empty($trendData)) {
            return [
                'total_tests_completed' => 0,
                'avg_daily_activity' => 0,
                'most_productive_day' => null,
                'current_streak' => 0,
                'trend_direction' => 'stable',
                'weekly_growth' => 0
            ];
        }
        
        $totalCompleted = array_sum(array_column($trendData, 'passed_count')) + 
                         array_sum(array_column($trendData, 'failed_count'));
        $avgDaily = round($totalCompleted / max(count($trendData), 1), 1);
        
        // Trova il giorno più produttivo
        $mostProductiveDay = null;
        $maxActivity = 0;
        foreach ($trendData as $day) {
            $activity = $day['passed_count'] + $day['failed_count'];
            if ($activity > $maxActivity) {
                $maxActivity = $activity;
                $mostProductiveDay = $day;
            }
        }
        
        // Calcola streak corrente (giorni consecutivi con attività)
        $currentStreak = 0;
        $reversedData = array_reverse($trendData);
        foreach ($reversedData as $day) {
            if (($day['passed_count'] + $day['failed_count']) > 0) {
                $currentStreak++;
            } else {
                break;
            }
        }
        
        // Analizza trend direction (prima vs seconda metà del periodo)
        $firstHalf = array_slice($trendData, 0, ceil(count($trendData) / 2));
        $secondHalf = array_slice($trendData, ceil(count($trendData) / 2));
        
        $firstHalfActivity = array_sum(array_column($firstHalf, 'passed_count')) + 
                           array_sum(array_column($firstHalf, 'failed_count'));
        $secondHalfActivity = array_sum(array_column($secondHalf, 'passed_count')) + 
                            array_sum(array_column($secondHalf, 'failed_count'));
        
        $trendDirection = 'stable';
        $weeklyGrowth = 0;
        
        if (count($firstHalf) > 0 && count($secondHalf) > 0) {
            $firstAvg = $firstHalfActivity / count($firstHalf);
            $secondAvg = $secondHalfActivity / count($secondHalf);
            
            if ($firstAvg > 0) {
                $weeklyGrowth = round((($secondAvg - $firstAvg) / $firstAvg) * 100, 1);
                
                if ($weeklyGrowth > 10) {
                    $trendDirection = 'growing';
                } elseif ($weeklyGrowth < -10) {
                    $trendDirection = 'declining';
                }
            }
        }
        
        return [
            'total_tests_completed' => $totalCompleted,
            'avg_daily_activity' => $avgDaily,
            'most_productive_day' => $mostProductiveDay,
            'current_streak' => $currentStreak,
            'trend_direction' => $trendDirection,
            'weekly_growth' => $weeklyGrowth
        ];
    }
    
    /**
     * Analisi settimanale dei trend
     */
    private function getWeeklyTrendAnalysis(array $trendData): array 
    {
        $weeks = [];
        $currentWeek = [];
        $weekNumber = 1;
        
        foreach ($trendData as $day) {
            $dayOfWeek = date('N', strtotime($day['date'])); // 1=Monday, 7=Sunday
            
            $currentWeek[] = $day;
            
            // Se è domenica o ultimo giorno, completa la settimana
            if ($dayOfWeek == 7 || $day === end($trendData)) {
                if (!empty($currentWeek)) {
                    $weekPassed = array_sum(array_column($currentWeek, 'passed_count'));
                    $weekFailed = array_sum(array_column($currentWeek, 'failed_count'));
                    $weekTotal = $weekPassed + $weekFailed;
                    
                    $weeks[] = [
                        'week' => $weekNumber,
                        'start_date' => reset($currentWeek)['date'],
                        'end_date' => end($currentWeek)['date'],
                        'total_completed' => $weekTotal,
                        'passed' => $weekPassed,
                        'failed' => $weekFailed,
                        'success_rate' => $weekTotal > 0 ? round(($weekPassed / $weekTotal) * 100, 1) : 0,
                        'days_active' => count(array_filter($currentWeek, fn($d) => ($d['passed_count'] + $d['failed_count']) > 0))
                    ];
                    
                    $currentWeek = [];
                    $weekNumber++;
                }
            }
        }
        
        return array_reverse($weeks); // Più recenti per primi
    }
    
    /**
     * Heatmap dei giorni della settimana
     */
    private function getWeekdayHeatmap(array $trendData): array 
    {
        $weekdays = [
            1 => ['name' => 'Lunedì', 'total' => 0, 'days' => 0],
            2 => ['name' => 'Martedì', 'total' => 0, 'days' => 0],
            3 => ['name' => 'Mercoledì', 'total' => 0, 'days' => 0],
            4 => ['name' => 'Giovedì', 'total' => 0, 'days' => 0],
            5 => ['name' => 'Venerdì', 'total' => 0, 'days' => 0],
            6 => ['name' => 'Sabato', 'total' => 0, 'days' => 0],
            7 => ['name' => 'Domenica', 'total' => 0, 'days' => 0]
        ];
        
        foreach ($trendData as $day) {
            $dayOfWeek = (int)date('N', strtotime($day['date']));
            $activity = $day['passed_count'] + $day['failed_count'];
            
            $weekdays[$dayOfWeek]['total'] += $activity;
            $weekdays[$dayOfWeek]['days']++;
        }
        
        // Calcola medie e intensità per heatmap
        $maxAvg = 0;
        foreach ($weekdays as &$weekday) {
            $weekday['average'] = $weekday['days'] > 0 ? round($weekday['total'] / $weekday['days'], 1) : 0;
            $maxAvg = max($maxAvg, $weekday['average']);
        }
        
        // Calcola intensità (0-100) per il colore della heatmap
        foreach ($weekdays as &$weekday) {
            $weekday['intensity'] = $maxAvg > 0 ? round(($weekday['average'] / $maxAvg) * 100) : 0;
        }
        
        return array_values($weekdays);
    }
    
    /**
     * Placeholder per altri metodi di report avanzati
     */
    private function getProjectTimeline(int $projectId): array 
    {
        // TODO: Implementare timeline del progetto
        return [];
    }

    private function getMemberPerformance(int $projectId): array 
    {
        // TODO: Implementare performance membri
        return [];
    }

    private function getStatusTrends(int $projectId, $currentUser): array 
    {
        // TODO: Implementare trend status nel tempo
        return [];
    }

    private function getPriorityDistribution(int $projectId, $currentUser): array 
    {
        return $this->getPriorityStats($projectId, $currentUser);
    }

    private function getTeamPerformanceData(int $projectId, $currentUser): array 
    {
        return $this->getTeamPerformance($projectId, $currentUser);
    }

    private function getProjectTimelineData(int $projectId, $currentUser): array 
    {
        // TODO: Implementare dati timeline
        return [];
    }

    /**
     * Renderizza una vista
     */
    private function render(string $view, array $data = []): void 
    {
        extract($data);
        
        $viewFile = VIEWS_PATH . '/' . $view . '.php';
        
        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            throw new Exception("Vista non trovata: $view");
        }
    }

    /**
     * Reindirizza a un URL
     */
    private function redirect(string $url): void 
    {
        if (strpos($url, '/') === 0) {
            $url = $this->config['base_url'] . $url;
        }
        
        header("Location: $url");
        exit;
    }

    /**
     * Invia una risposta JSON
     */
    private function jsonResponse(array $data, int $statusCode = 200): void 
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}