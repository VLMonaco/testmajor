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
                        <a href="/reports" class="nav-link">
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
    <div class="max-w-4xl mx-auto py-6 sm:px-6 lg:px-8">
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
                            <a href="/test-cases" class="text-sm font-medium text-gray-700 hover:text-blue-600">Test Cases</a>
                        </div>
                    </li>
                    <li aria-current="page">
                        <div class="flex items-center">
                            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                            <span class="text-sm font-medium text-gray-500">Importa</span>
                        </div>
                    </li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="md:flex md:items-center md:justify-between mb-8">
                <div class="flex-1 min-w-0">
                    <h1 class="text-3xl font-bold text-gray-900">
                        <i class="fas fa-file-import mr-3 text-blue-600"></i>
                        Importa Test Cases
                    </h1>
                    <p class="mt-2 text-gray-600">
                        Carica test cases da file CSV e popolali automaticamente nelle colonne Kanban
                    </p>
                </div>
                
                <div class="mt-4 flex space-x-3 md:mt-0 md:ml-4">
                    <a href="/test-cases/template" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-download mr-2"></i>
                        Template CSV
                    </a>
                    <a href="/test-cases" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Torna ai Test Cases
                    </a>
                </div>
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

            <!-- Form Importazione -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">
                        <i class="fas fa-upload mr-2"></i>
                        Carica File
                    </h3>
                </div>
                <form method="POST" action="/test-cases/import" enctype="multipart/form-data" class="p-6 space-y-6">
                    <!-- Selezione Progetto -->
                    <div>
                        <label for="project_id" class="block text-sm font-medium text-gray-700 mb-2">
                            Progetto <span class="text-red-500">*</span>
                        </label>
                        <select 
                            id="project_id" 
                            name="project_id" 
                            required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                        >
                            <option value="">Seleziona progetto</option>
                            <?php foreach ($projects as $project): ?>
                                <option value="<?= $project->id ?>" <?= ($_POST['project_id'] ?? '') == $project->id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($project->name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="mt-1 text-sm text-gray-500">I test cases verranno importati nel progetto selezionato</p>
                    </div>

                    <!-- Upload File -->
                    <div>
                        <label for="import_file" class="block text-sm font-medium text-gray-700 mb-2">
                            File da importare <span class="text-red-500">*</span>
                        </label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-gray-400 transition-colors">
                            <div class="space-y-1 text-center">
                                <i class="fas fa-file-csv text-gray-400 text-3xl mb-4"></i>
                                <div class="flex text-sm text-gray-600">
                                    <label for="import_file" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                                        <span>Carica un file</span>
                                        <input 
                                            id="import_file" 
                                            name="import_file" 
                                            type="file" 
                                            class="sr-only" 
                                            accept=".csv,.xlsx,.xls"
                                            required
                                            onchange="updateFileName(this)"
                                        >
                                    </label>
                                    <p class="pl-1">o trascina qui</p>
                                </div>
                                <p class="text-xs text-gray-500">File CSV fino a 10MB</p>
                                <p id="selected-file" class="text-sm text-green-600 font-medium hidden"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="/test-cases" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors">
                            <i class="fas fa-times mr-2"></i>
                            Annulla
                        </a>
                        
                        <button 
                            type="submit" 
                            class="inline-flex items-center px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                        >
                            <i class="fas fa-file-import mr-2"></i>
                            Importa Test Cases
                        </button>
                    </div>
                </form>
            </div>

            <!-- Istruzioni per l'uso -->
            <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
                <div class="flex">
                    <i class="fas fa-info-circle text-blue-600 mr-3 mt-0.5"></i>
                    <div>
                        <h3 class="text-lg font-medium text-blue-900">Come utilizzare l'importazione</h3>
                        <div class="mt-2 text-blue-700 text-sm space-y-2">
                            <p><strong>1. Formato file:</strong> Utilizza CSV (raccomandato per affidabilità)</p>
                            <p><strong>2. Colonne richieste:</strong> Il file deve contenere almeno la colonna 'title'</p>
                            <p><strong>3. Colonne opzionali:</strong> description, priority, assigned_to, column, tags, estimated_hours</p>
                            <p><strong>4. Mappatura automatica:</strong> I test cases verranno automaticamente assegnati alle colonne Kanban esistenti</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Esempio formato -->
            <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-6">
                <div class="flex">
                    <i class="fas fa-table text-gray-600 mr-3 mt-0.5"></i>
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Esempio formato CSV</h3>
                        <div class="mt-2 text-sm text-gray-700">
                            <div class="bg-white border border-gray-200 rounded p-3 font-mono text-xs overflow-x-auto">
                                <div class="text-gray-500 mb-2">title,description,priority,assigned_to,column,tags,estimated_hours</div>
                                <div>"Test Login","Verify login functionality","high","admin","To Do","login,auth","2"</div>
                                <div>"Test Registration","Check form validation","medium","","In Progress","forms","3"</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <h4 class="font-medium text-gray-900">Note:</h4>
                            <ul class="mt-1 text-sm text-gray-600 space-y-1">
                                <li>• <strong>priority:</strong> high, medium, low (default: medium)</li>
                                <li>• <strong>assigned_to:</strong> username dell'utente (lascia vuoto se non assegnato)</li>
                                <li>• <strong>column:</strong> nome esatto della colonna Kanban (default: prima colonna)</li>
                                <li>• <strong>tags:</strong> separati da virgole</li>
                                <li>• <strong>estimated_hours:</strong> numero decimale</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateFileName(input) {
    const selectedFile = document.getElementById('selected-file');
    if (input.files && input.files[0]) {
        selectedFile.textContent = 'File selezionato: ' + input.files[0].name;
        selectedFile.classList.remove('hidden');
    } else {
        selectedFile.classList.add('hidden');
    }
}

// Drag & drop functionality
const dropzone = document.querySelector('.border-dashed');
const fileInput = document.getElementById('import_file');

['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    dropzone.addEventListener(eventName, preventDefaults, false);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

['dragenter', 'dragover'].forEach(eventName => {
    dropzone.addEventListener(eventName, highlight, false);
});

['dragleave', 'drop'].forEach(eventName => {
    dropzone.addEventListener(eventName, unhighlight, false);
});

function highlight(e) {
    dropzone.classList.add('border-blue-400', 'bg-blue-50');
}

function unhighlight(e) {
    dropzone.classList.remove('border-blue-400', 'bg-blue-50');
}

dropzone.addEventListener('drop', handleDrop, false);

function handleDrop(e) {
    const dt = e.dataTransfer;
    const files = dt.files;
    
    if (files.length > 0) {
        fileInput.files = files;
        updateFileName(fileInput);
    }
}
</script>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>