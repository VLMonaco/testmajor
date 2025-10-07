/**
 * App.js - Kanban Testing Platform
 * JavaScript principale per funzionalità interattive
 */

// Configurazione globale
window.KanbanApp = {
    apiBase: '/api',
    currentUser: null,
    currentProject: null,
    
    // Inizializzazione dell'app
    init() {
        // Prevent multiple initializations of the entire app
        if (this._appInitialized) {
            console.log('KanbanApp already initialized, skipping...');
            return;
        }
        this._appInitialized = true;

        this.loadCurrentUser();
        this.initializeEventListeners();
        this.initializeNotifications();
        
        // Inizializza componenti specifici in base alla pagina
        const path = window.location.pathname;
        
        if (path.includes('/kanban')) {
            this.initializeKanbanBoard();
        }
        
        if (path.includes('/projects')) {
            this.initializeProjectManagement();
        }
        
        if (path.includes('/test-cases')) {
            this.initializeTestCaseManagement();
        }

        console.log('Kanban Testing Platform initialized');
    },

    // Carica informazioni utente corrente
    loadCurrentUser() {
        // Le informazioni utente sono già disponibili dalla sessione PHP
        const userElement = document.querySelector('[data-current-user]');
        if (userElement) {
            try {
                this.currentUser = JSON.parse(userElement.dataset.currentUser);
            } catch (e) {
                console.warn('Could not parse current user data');
            }
        }
    },

    // Event listeners globali
    initializeEventListeners() {
        // Gestione form AJAX
        document.addEventListener('submit', this.handleFormSubmit.bind(this));
        
        // Gestione click per azioni AJAX
        document.addEventListener('click', this.handleAjaxActions.bind(this));
        
        // Gestione escape per chiudere modali
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModals();
            }
        });

        // Gestione resize per responsive
        window.addEventListener('resize', this.debounce(() => {
            this.handleWindowResize();
        }, 250));
    },

    // Sistema notifiche
    initializeNotifications() {
        // Configurazione per notifiche real-time
        this.checkNotifications();
        
        // Polling ogni 30 secondi per nuove notifiche
        setInterval(() => {
            this.checkNotifications();
        }, 30000);

        // Gestione click su campana notifiche
        const notificationBell = document.querySelector('.notification-bell');
        if (notificationBell) {
            notificationBell.addEventListener('click', () => {
                this.showNotificationsPanel();
            });
        }
    },

    // ================================
    // KANBAN BOARD FUNCTIONALITY
    // ================================

    initializeKanbanBoard() {
        // Prevent multiple initializations
        if (this._kanbanInitialized) {
            console.log('Kanban board already initialized, skipping...');
            return;
        }
        this._kanbanInitialized = true;

        const projectId = this.getProjectIdFromUrl();
        if (!projectId) return;

        this.currentProject = projectId;
        this.loadKanbanColumnsOnce(); // Load only once on page load
        this.initializeDragAndDrop();
        this.initializeTestCaseModals();
        this.initializeKanbanFilters();
    },

    getProjectIdFromUrl() {
        const matches = window.location.pathname.match(/\/projects\/(\d+)\/kanban/);
        return matches ? parseInt(matches[1]) : null;
    },

    loadKanbanColumnsOnce() {
        console.log('=== INITIAL LOAD KANBAN COLUMNS ===');
        console.log('currentProject:', this.currentProject);
        
        const columns = document.querySelectorAll('.kanban-column');
        console.log('Columns found:', columns.length);
        
        columns.forEach((column, index) => {
            const columnId = column.dataset.columnId;
            console.log(`Column ${index}: ID=${columnId}`);
            
            if (columnId) {
                console.log(`Loading test cases for column ${columnId}...`);
                this.loadTestCasesForColumn(columnId);
            } else {
                console.warn(`Column ${index} has no columnId`);
            }
        });
        
        if (columns.length === 0) {
            console.error('NESSUNA COLONNA TROVATA! Verifica i selettori CSS.');
        }
    },

    // Keep the original function for debugging but don't use it
    loadKanbanColumns() {
        const columns = document.querySelectorAll('.kanban-column');
        columns.forEach(column => {
            const columnId = column.dataset.columnId;
            if (columnId) {
                this.loadTestCasesForColumn(columnId);
            }
        });
    },

    async loadTestCasesForColumn(columnId) {
        try {
            const params = new URLSearchParams({
                project_id: this.currentProject,
                column_id: columnId
            });

            // Aggiungi filtri attivi
            const activeFilters = this.getActiveFilters();
            Object.entries(activeFilters).forEach(([key, value]) => {
                if (value) params.append(key, value);
            });

            const response = await fetch(`${this.apiBase}/test-cases?${params}`);
            const data = await response.json();
            
            if (data.success) {
                this.renderTestCasesInColumn(columnId, data.data);
            } else {
                console.error('Error loading test cases:', data.error);
                this.showNotification('Errore nel caricamento dei test cases', 'error');
            }
        } catch (error) {
            console.error('Error loading test cases:', error);
            this.showNotification('Errore di connessione', 'error');
        }
    },


    createTestCaseCard(testCase) {
        const priorityColors = {
            low: 'border-l-green-400',
            medium: 'border-l-yellow-400',
            high: 'border-l-orange-400',
            critical: 'border-l-red-500'
        };

        const statusColors = {
            not_started: 'bg-gray-100 text-gray-800',
            in_progress: 'bg-blue-100 text-blue-800',
            passed: 'bg-green-100 text-green-800',
            failed: 'bg-red-100 text-red-800',
            blocked: 'bg-yellow-100 text-yellow-800'
        };

        const priorityIcons = {
            low: 'fas fa-arrow-down',
            medium: 'fas fa-minus',
            high: 'fas fa-arrow-up',
            critical: 'fas fa-exclamation-triangle'
        };

        return `
            <div class="test-case-card bg-white p-4 rounded-lg shadow-sm border-l-4 ${priorityColors[testCase.priority] || 'border-l-gray-400'} cursor-move mb-3 hover:shadow-md transition-shadow" 
                 data-test-case-id="${testCase.id}"
                 draggable="true">
                <div class="flex justify-between items-start mb-2">
                    <h4 class="text-sm font-medium text-gray-900 line-clamp-2 pr-2">${this.escapeHtml(testCase.title)}</h4>
                    <div class="flex space-x-1 ml-2 flex-shrink-0">
                        <button onclick="KanbanApp.editTestCase(${testCase.id})" 
                                class="text-gray-400 hover:text-blue-600 transition-colors" title="Modifica">
                            <i class="fas fa-edit text-xs"></i>
                        </button>
                        <button onclick="KanbanApp.deleteTestCase(${testCase.id})" 
                                class="text-gray-400 hover:text-red-600 transition-colors" title="Elimina">
                            <i class="fas fa-trash text-xs"></i>
                        </button>
                    </div>
                </div>
                
                ${testCase.description ? `<p class="text-xs text-gray-600 mb-3 line-clamp-2">${this.escapeHtml(testCase.description)}</p>` : ''}
                
                <div class="flex justify-between items-center mb-2">
                    <span class="px-2 py-1 text-xs font-medium rounded-full ${statusColors[testCase.test_status] || 'bg-gray-100 text-gray-800'}">
                        ${this.formatStatus(testCase.test_status)}
                    </span>
                    
                    <div class="flex items-center space-x-2">
                        <span class="text-xs text-gray-500" title="Priorità: ${testCase.priority}">
                            <i class="${priorityIcons[testCase.priority] || 'fas fa-minus'} text-${priorityColors[testCase.priority]?.replace('border-l-', '').replace('-400', '-500').replace('-500', '-600') || 'gray-400'}"></i>
                        </span>
                        ${testCase.estimated_hours ? `<span class="text-xs text-gray-500" title="Ore stimate">${testCase.estimated_hours}h</span>` : ''}
                    </div>
                </div>
                
                <div class="flex justify-between items-center text-xs text-gray-400">
                    <div class="flex items-center">
                        ${testCase.assignee_username ? `
                            <div class="flex items-center" title="Assegnato a: ${this.escapeHtml(testCase.assignee_username)}">
                                <i class="fas fa-user mr-1"></i>
                                <span class="truncate max-w-20">${this.escapeHtml(testCase.assignee_username)}</span>
                            </div>
                        ` : '<span class="text-gray-400">Non assegnato</span>'}
                    </div>
                    <span title="ID Test Case">#${testCase.id}</span>
                </div>
                
                ${testCase.tags ? `
                    <div class="mt-2 flex flex-wrap gap-1">
                        ${testCase.tags.split(',').slice(0, 3).map(tag => 
                            `<span class="inline-block px-1.5 py-0.5 text-xs bg-gray-100 text-gray-600 rounded">#${this.escapeHtml(tag.trim())}</span>`
                        ).join('')}
                        ${testCase.tags.split(',').length > 3 ? '<span class="text-xs text-gray-400">...</span>' : ''}
                    </div>
                ` : ''}
            </div>
        `;
    },

    initializeDragAndDrop() {
        // Drag start
        document.addEventListener('dragstart', (e) => {
            if (e.target.classList.contains('test-case-card')) {
                e.dataTransfer.setData('text/plain', e.target.dataset.testCaseId);
                e.target.style.opacity = '0.5';
                
                // Aggiungi classe per styling durante drag
                document.querySelectorAll('.kanban-column').forEach(col => {
                    col.classList.add('drag-active');
                });
            }
        });

        // Drag end
        document.addEventListener('dragend', (e) => {
            if (e.target.classList.contains('test-case-card')) {
                e.target.style.opacity = '1';
                
                // Rimuovi classe styling
                document.querySelectorAll('.kanban-column').forEach(col => {
                    col.classList.remove('drag-active', 'drag-over');
                });
            }
        });

        // Drag over
        document.addEventListener('dragover', (e) => {
            e.preventDefault();
            
            const column = e.target.closest('.kanban-column');
            if (column) {
                column.classList.add('drag-over');
            }
        });

        // Drag leave
        document.addEventListener('dragleave', (e) => {
            const column = e.target.closest('.kanban-column');
            if (column && !column.contains(e.relatedTarget)) {
                column.classList.remove('drag-over');
            }
        });

        // Drop
        document.addEventListener('drop', (e) => {
            e.preventDefault();
            
            const columnContainer = e.target.closest('.kanban-column');
            if (!columnContainer) return;

            const testCaseId = e.dataTransfer.getData('text/plain');
            const columnId = columnContainer.dataset.columnId;
            
            console.log('DROP EVENT:', { testCaseId, columnId });
            
            // Rimuovi classi styling
            document.querySelectorAll('.kanban-column').forEach(col => {
                col.classList.remove('drag-active', 'drag-over');
            });
            
            if (testCaseId && columnId) {
                console.log('Calling moveTestCase via KanbanApp...');
                window.KanbanApp.moveTestCase(testCaseId, columnId);
            } else {
                console.error('Missing testCaseId or columnId:', { testCaseId, columnId });
            }
        });
    },

    async moveTestCase(testCaseId, columnId) {
        console.log('=== INIZIO moveTestCase ===');
        console.log('testCaseId:', testCaseId);
        console.log('columnId:', columnId);
        
        // Debug: check all available elements
        console.log('Available test case cards:', document.querySelectorAll('.test-case-card').length);
        console.log('Available kanban columns:', document.querySelectorAll('.kanban-column').length);
        console.log('Elements with data-column-id:', document.querySelectorAll('[data-column-id]').length);
        console.log('Elements with data-test-case-id:', document.querySelectorAll('[data-test-case-id]').length);
        
        // Prova diversi selettori per trovare la card
        let card = document.querySelector(`[data-test-case-id="${testCaseId}"]`);
        if (!card) {
            card = document.querySelector(`[data-testcase-id="${testCaseId}"]`);
        }
        if (!card) {
            card = document.querySelector(`[data-id="${testCaseId}"]`);
        }
        if (!card) {
            // Cerca tra tutte le card
            const allCards = document.querySelectorAll('.test-case-card');
            console.log('Tutte le card trovate:', allCards.length);
            allCards.forEach((c, index) => {
                console.log(`Card ${index}:`, c.dataset);
                if (c.dataset.testCaseId == testCaseId || c.dataset.testcaseId == testCaseId || c.dataset.id == testCaseId) {
                    card = c;
                }
            });
        }
        
        console.log('Card trovata:', !!card);
        if (card) {
            console.log('Card ID:', card.dataset.testCaseId || card.dataset.testcaseId || card.dataset.id);
            console.log('Card current parent:', card.parentElement?.id || card.parentElement?.className);
        }
        
        // Prova diversi selettori per trovare la colonna di destinazione
        let newColumn = document.querySelector(`[data-column-id="${columnId}"]`);
        if (!newColumn) {
            newColumn = document.querySelector(`[data-columnid="${columnId}"]`);
        }
        if (!newColumn) {
            newColumn = document.querySelector(`[data-id="${columnId}"]`);
        }
        
        console.log('Colonna di destinazione trovata:', !!newColumn);
        if (newColumn) {
            console.log('New column ID:', newColumn.dataset.columnId || newColumn.dataset.columnid || newColumn.id);
        }
        
        // Prova diversi selettori per il container
        let newContainer = null;
        if (newColumn) {
            newContainer = newColumn.querySelector('.test-cases-container');
            if (!newContainer) {
                newContainer = newColumn.querySelector('.test-case-container');
            }
            if (!newContainer) {
                newContainer = newColumn.querySelector('.column-content');
            }
            if (!newContainer) {
                newContainer = newColumn.querySelector('.kanban-cards');
            }
            if (!newContainer) {
                // Usa la colonna stessa come container
                newContainer = newColumn;
            }
        }
        
        console.log('Container di destinazione trovato:', !!newContainer);
        if (newContainer) {
            console.log('New container class:', newContainer.className);
            console.log('New container children:', newContainer.children.length);
        }
        
        // Debug: mostra tutti gli elementi presenti
        console.log('=== DEBUG STRUTTURA DOM ===');
        const allColumns = document.querySelectorAll('[data-column-id], [data-columnid], .kanban-column');
        console.log('Colonne trovate:', allColumns.length);
        allColumns.forEach((col, index) => {
            console.log(`Colonna ${index}:`, col.dataset, col.className);
        });
        
        const allContainers = document.querySelectorAll('.test-cases-container, .test-case-container, .column-content, .kanban-cards');
        console.log('Container trovati:', allContainers.length);
        allContainers.forEach((cont, index) => {
            console.log(`Container ${index}:`, cont.className);
        });
        
        // Simplified approach: always make API call first, then reload data
        console.log('Making API call first, then handling UI update...');
        
        try {
            const response = await fetch(`${this.apiBase}/test-cases/${testCaseId}/move`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify({
                    column_id: parseInt(columnId),
                    position: 1,
                    _method: 'PATCH'
                })
            });
            
            const result = await response.json();
            
            if (response.ok && result.success) {
                console.log('API SUCCESS - refreshing UI');
                this.showNotification('Test case spostato con successo', 'success');
                
                // Force reload the page to reflect the change
                setTimeout(() => {
                    console.log('Reloading page after successful move...');
                    location.reload();
                }, 500);
                
                return; // Exit early on success
            } else {
                console.log('API FAILED:', result);
                this.showNotification(result.error || 'Errore nello spostamento', 'error');
                return; // Exit early on failure
            }
        } catch (error) {
            console.error('API ERROR:', error);
            this.showNotification('Errore di connessione', 'error');
            return; // Exit early on network error
        }
        
        // Se arriviamo qui, abbiamo trovato tutti gli elementi
        console.log('=== PROCEDO CON SPOSTAMENTO VISUALE ===');
        
        const currentColumn = card.closest('.kanban-column') || card.closest('[data-column-id]') || card.closest('[data-columnid]');
        const currentColumnId = currentColumn ? (currentColumn.dataset.columnId || currentColumn.dataset.columnid) : null;
        
        console.log('Colonna corrente:', currentColumn);
        console.log('ID colonna corrente:', currentColumnId);
        
        // Se è già nella colonna giusta, esci
        if (currentColumnId == columnId) {
            console.log('La card è già nella colonna corretta');
            return;
        }
        
        const oldContainer = card.closest('.test-cases-container') || 
                            card.closest('.test-case-container') || 
                            card.closest('.column-content') || 
                            card.closest('.kanban-cards') ||
                            card.parentElement;
        
        console.log('Container di origine:', oldContainer);
        
        // Procedi con lo spostamento visuale
        try {
            // Rimuovi messaggio vuoto dalla colonna di destinazione
            const emptyMessages = newContainer.querySelectorAll('.text-center.text-gray-500, .empty-message, .no-cards');
            emptyMessages.forEach(msg => msg.remove());
            
            // Sposta la card
            if (newContainer.firstChild) {
                newContainer.insertBefore(card, newContainer.firstChild);
            } else {
                newContainer.appendChild(card);
            }
            
            console.log('Card spostata visualmente');
            
            // Evidenzia
            card.style.backgroundColor = '#dbeafe';
            card.style.borderColor = '#3b82f6';
            card.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1)';
            
            // Controlla se la colonna di origine è vuota
            const remainingCards = oldContainer.querySelectorAll('.test-case-card');
            if (remainingCards.length === 0) {
                oldContainer.innerHTML = '<div class="text-center text-gray-500 py-4 text-sm">Nessun test case</div>';
            }
            
        } catch (domError) {
            console.error('Errore nello spostamento DOM:', domError);
            this.showNotification('Errore nello spostamento visuale', 'error');
            return;
        }
        
        // Ora fai la chiamata API
        try {
            this.showLoadingIndicator();
            
            const response = await fetch(`${this.apiBase}/test-cases/${testCaseId}/move`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify({
                    column_id: parseInt(columnId),
                    position: 1,
                    _method: 'PATCH'  // Method override for PHP compatibility
                })
            });
            
            const result = await response.json();
            console.log('MOVE API Response:', response.status, result);
            
            if (response.ok && result.success) {
                console.log('API SUCCESS - Move completed');
                console.log('Card still exists in DOM:', !!card);
                console.log('Card current location:', card?.parentElement?.className || 'not found');
                console.log('Target column ID was:', columnId);
                
                // Successo - cambia colore a verde
                if (card) {
                    card.style.backgroundColor = '#dcfce7';
                    card.style.borderColor = '#16a34a';
                }
                
                this.showNotification('Test case spostato con successo', 'success');
                
                // Rimuovi evidenziazione dopo 2 secondi
                setTimeout(() => {
                    card.style.backgroundColor = '';
                    card.style.borderColor = '';
                    card.style.boxShadow = '';
                }, 2000);
                
            } else {
                console.log('API ERROR:', result.error);
                // Errore - ripristina posizione
                card.style.backgroundColor = '#fee2e2';
                card.style.borderColor = '#dc2626';
                
                // Rimetti la card nella posizione originale
                if (oldContainer) {
                    oldContainer.appendChild(card);
                    // Rimuovi messaggio vuoto se presente
                    const emptyMsg = oldContainer.querySelector('.text-center.text-gray-500');
                    if (emptyMsg) emptyMsg.remove();
                    
                    // Aggiungi messaggio vuoto alla nuova colonna se necessario
                    if (newContainer.querySelectorAll('.test-case-card').length === 0) {
                        newContainer.innerHTML = '<div class="text-center text-gray-500 py-4 text-sm">Nessun test case</div>';
                    }
                }
                
                this.showNotification(result.error || 'Errore nello spostamento', 'error');
                
                setTimeout(() => {
                    card.style.backgroundColor = '';
                    card.style.borderColor = '';
                    card.style.boxShadow = '';
                }, 3000);
            }
            
        } catch (error) {
            console.error('API ERROR:', error);
            this.showNotification('Errore di connessione', 'error');
            
            // Ripristina in caso di errore di rete
            if (oldContainer) {
                oldContainer.appendChild(card);
                const emptyMsg = oldContainer.querySelector('.text-center.text-gray-500');
                if (emptyMsg) emptyMsg.remove();
                
                if (newContainer.querySelectorAll('.test-case-card').length === 0) {
                    newContainer.innerHTML = '<div class="text-center text-gray-500 py-4 text-sm">Nessun test case</div>';
                }
            }
            
        } finally {
            this.hideLoadingIndicator();
        }
        
        console.log('=== FINE moveTestCase ===');
    },
    
    // Update column counters
    updateColumnCounters() {
        const columns = document.querySelectorAll('.kanban-column');
        columns.forEach(column => {
            const columnId = column.dataset.columnId;
            const container = column.querySelector('.test-cases-container');
            if (container && columnId) {
                const testCaseCards = container.querySelectorAll('.test-case-card');
                const count = testCaseCards.length;
                this.updateColumnCount(columnId, count);
            }
        });
    },

    // ================================
    // TEST CASE MANAGEMENT
    // ================================

    initializeTestCaseModals() {
        // Prevent multiple initializations
        if (this._modalsInitialized) {
            console.log('TestCase modals already initialized, skipping...');
            return;
        }
        this._modalsInitialized = true;

        // Modal per nuovo test case
        const newTestCaseBtn = document.getElementById('new-test-case-btn');
        if (newTestCaseBtn) {
            // Remove existing listeners to prevent duplicates
            newTestCaseBtn.replaceWith(newTestCaseBtn.cloneNode(true));
            const freshBtn = document.getElementById('new-test-case-btn');
            freshBtn.addEventListener('click', () => this.showNewTestCaseModal());
        }

        // Bottoni per nuovo test case in ogni colonna
        const newTestCaseBtns = document.querySelectorAll('.new-test-case-in-column');
        newTestCaseBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const columnId = e.target.closest('.kanban-column').dataset.columnId;
                this.showNewTestCaseModal(columnId);
            });
        });
    },

    initializeTestCaseManagement() {
        // Inizializza gestione test cases
        this.initializeTestCaseModals();
        this.initializeTestCaseFilters();
        this.initializeTestCaseActions();
    },

    initializeTestCaseFilters() {
        // Gestione filtri per test cases
        const filterForm = document.getElementById('test-case-filters');
        if (filterForm) {
            const inputs = filterForm.querySelectorAll('select, input');
            inputs.forEach(input => {
                input.addEventListener('change', this.debounce(() => {
                    this.applyTestCaseFilters();
                }, 300));
            });
        }

        // Search box
        const searchBox = document.getElementById('test-case-search');
        if (searchBox) {
            searchBox.addEventListener('input', this.debounce(() => {
                this.filterTestCasesBySearch(searchBox.value);
            }, 300));
        }
    },

    initializeTestCaseActions() {
        // Azioni di massa
        const selectAllCheckbox = document.getElementById('select-all-test-cases');
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', (e) => {
                this.toggleAllTestCases(e.target.checked);
            });
        }

        const bulkActions = document.getElementById('bulk-actions');
        if (bulkActions) {
            bulkActions.addEventListener('change', (e) => {
                if (e.target.value) {
                    this.executeBulkAction(e.target.value);
                    e.target.value = '';
                }
            });
        }
    },

    applyTestCaseFilters() {
        const filterForm = document.getElementById('test-case-filters');
        if (!filterForm) return;

        const formData = new FormData(filterForm);
        const params = new URLSearchParams();
        
        for (let [key, value] of formData.entries()) {
            if (value) {
                params.append(key, value);
            }
        }

        // Aggiorna URL senza ricaricare la pagina
        const newUrl = `${window.location.pathname}?${params.toString()}`;
        window.history.pushState({}, '', newUrl);

        // Se siamo nella kanban board, no need to reload - instant updates handle this
        if (this.currentProject) {
            console.log('Filter applied - instant updates will show changes');
        }
    },

    filterTestCasesBySearch(searchTerm) {
        const testCaseCards = document.querySelectorAll('.test-case-card, .test-case-row');
        testCaseCards.forEach(card => {
            const title = card.querySelector('.test-case-title')?.textContent.toLowerCase() || '';
            const description = card.querySelector('.test-case-description')?.textContent.toLowerCase() || '';
            const id = card.dataset.testCaseId || '';
            
            const matches = title.includes(searchTerm.toLowerCase()) || 
                           description.includes(searchTerm.toLowerCase()) || 
                           id.includes(searchTerm);
            
            card.style.display = matches ? 'block' : 'none';
        });
    },

    showNewTestCaseModal(columnId = null) {
        const modal = this.createTestCaseModal(null, columnId);
        document.body.appendChild(modal);
        
        // Focus sul primo input
        setTimeout(() => {
            const firstInput = modal.querySelector('input[name="title"]');
            if (firstInput) firstInput.focus();
        }, 100);
    },

    createTestCaseModal(testCase = null, columnId = null) {
        const isEdit = testCase !== null;
        const modalId = 'test-case-modal';
        
        const modal = document.createElement('div');
        modal.id = modalId;
        modal.className = 'fixed inset-0 z-50 overflow-y-auto';
        modal.innerHTML = `
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center">
                <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" onclick="this.parentElement.parentElement.remove()"></div>
                
                <div class="inline-block w-full max-w-2xl p-6 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-xl rounded-lg">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-medium text-gray-900">
                            ${isEdit ? 'Modifica Test Case' : 'Nuovo Test Case'}
                        </h3>
                        <button onclick="this.closest('#${modalId}').remove()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <form id="test-case-form" class="space-y-4">
                        ${!isEdit && this.currentProject ? `<input type="hidden" name="project_id" value="${this.currentProject}">` : ''}
                        ${columnId ? `<input type="hidden" name="column_id" value="${columnId}">` : ''}
                        
                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Titolo <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="title" required 
                                       value="${isEdit ? this.escapeHtml(testCase.title) : ''}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                       placeholder="Inserisci il titolo del test case">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Descrizione</label>
                                <textarea name="description" rows="3" 
                                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                          placeholder="Descrizione dettagliata del test case">${isEdit ? this.escapeHtml(testCase.description || '') : ''}</textarea>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Priorità</label>
                                    <select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="low" ${isEdit && testCase.priority === 'low' ? 'selected' : ''}>Bassa</option>
                                        <option value="medium" ${isEdit && testCase.priority === 'medium' ? 'selected' : (!isEdit ? 'selected' : '')}>Media</option>
                                        <option value="high" ${isEdit && testCase.priority === 'high' ? 'selected' : ''}>Alta</option>
                                        <option value="critical" ${isEdit && testCase.priority === 'critical' ? 'selected' : ''}>Critica</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Stato</label>
                                    <select name="test_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="not_started" ${isEdit && testCase.test_status === 'not_started' ? 'selected' : (!isEdit ? 'selected' : '')}>Non iniziato</option>
                                        <option value="in_progress" ${isEdit && testCase.test_status === 'in_progress' ? 'selected' : ''}>In corso</option>
                                        <option value="passed" ${isEdit && testCase.test_status === 'passed' ? 'selected' : ''}>Passato</option>
                                        <option value="failed" ${isEdit && testCase.test_status === 'failed' ? 'selected' : ''}>Fallito</option>
                                        <option value="blocked" ${isEdit && testCase.test_status === 'blocked' ? 'selected' : ''}>Bloccato</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Assegnato a</label>
                                    <select name="assigned_to" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        <option value="">Non assegnato</option>
                                        <!-- Opzioni caricate dinamicamente -->
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Ore stimate</label>
                                    <input type="number" name="estimated_hours" step="0.5" min="0"
                                           value="${isEdit && testCase.estimated_hours ? testCase.estimated_hours : ''}"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                           placeholder="Es. 2.5">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Tags</label>
                                <input type="text" name="tags" 
                                       value="${isEdit && testCase.tags ? this.escapeHtml(testCase.tags) : ''}"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                       placeholder="Separati da virgole, es: ui, regression, critical">
                                <p class="text-xs text-gray-500 mt-1">Inserisci i tag separati da virgole</p>
                            </div>

                            <!-- Test Steps Section -->
                            <div class="border-t border-gray-200 pt-6">
                                <div class="flex justify-between items-center mb-4">
                                    <h3 class="text-lg font-medium text-gray-900">
                                        <i class="fas fa-list-ol mr-2 text-blue-600"></i>
                                        Step del Test
                                    </h3>
                                    <button type="button" onclick="KanbanApp.addTestStep('${modalId}')" 
                                            class="px-3 py-1 text-sm bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                                        <i class="fas fa-plus mr-1"></i>
                                        Aggiungi Step
                                    </button>
                                </div>
                                
                                <div id="test-steps-container" class="space-y-3">
                                    <!-- Test steps will be dynamically added here -->
                                </div>
                                
                                <p class="text-xs text-gray-500 mt-2">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Gli step del test aiutano a definire le procedure dettagliate per l'esecuzione
                                </p>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-3 pt-6 border-t border-gray-200">
                            <button type="button" onclick="this.closest('#${modalId}').remove()" 
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                                Annulla
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">
                                <i class="fas fa-${isEdit ? 'save' : 'plus'} mr-2"></i>
                                ${isEdit ? 'Aggiorna' : 'Crea'}
                            </button>
                        </div>
                        
                        ${isEdit ? `<input type="hidden" name="test_case_id" value="${testCase.id}">` : ''}
                    </form>
                </div>
            </div>
        `;
        
        // Carica membri progetto
        this.loadProjectMembersForModal(modal, isEdit ? testCase : null);
        
        // Inizializza test steps
        this.initializeTestSteps(modal, isEdit ? testCase : null);
        
        // Aggiungi event listener per il form
        modal.querySelector('#test-case-form').addEventListener('submit', (e) => {
            e.preventDefault();
            if (isEdit) {
                this.updateTestCase(testCase.id, new FormData(e.target));
            } else {
                this.createTestCase(new FormData(e.target));
            }
        });
        
        return modal;
    },

    async loadProjectMembersForModal(modal, testCase = null) {
        const select = modal.querySelector('select[name="assigned_to"]');
        if (!select || !this.currentProject) return;
    
        try {
            console.log('Loading members for project:', this.currentProject);
            
            // Prova prima l'endpoint API specifico per i membri del progetto
            let response = await fetch(`${this.apiBase}/projects/${this.currentProject}/members`);
            let result = await response.json();
            
            console.log('Members API response:', result);
            
            // Se non funziona, prova un endpoint alternativo
            if (!response.ok || !result.success) {
                console.log('Trying alternative endpoint...');
                response = await fetch(`${this.apiBase}/users/project-members/${this.currentProject}`);
                result = await response.json();
                console.log('Alternative API response:', result);
            }
            
            // Mantieni l'opzione "Non assegnato"
            const defaultOption = select.querySelector('option[value=""]');
            select.innerHTML = '';
            if (defaultOption) {
                select.appendChild(defaultOption);
            } else {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = 'Non assegnato';
                select.appendChild(option);
            }
            
            if (result.success && result.data && result.data.length > 0) {
                // Gestisci formato da API members
                const members = result.data || result.members || [];
                
                members.forEach(member => {
                    const option = document.createElement('option');
                    option.value = member.user_id || member.id;
                    
                    // Costruisci il nome visualizzato
                    let displayName = member.username || member.email;
                    if (member.first_name || member.last_name) {
                        displayName = `${member.first_name || ''} ${member.last_name || ''}`.trim();
                        if (member.username) {
                            displayName += ` (${member.username})`;
                        }
                    }
                    
                    // Aggiungi ruolo se presente
                    if (member.role || member.project_role) {
                        displayName += ` - ${member.role || member.project_role}`;
                    }
                    
                    option.textContent = displayName;
                    select.appendChild(option);
                });
                
                console.log(`Loaded ${members.length} members`);
                
            } else {
                console.log('No members found or API error, loading all users...');
                
                // Fallback: carica tutti gli utenti attivi
                try {
                    const usersResponse = await fetch(`${this.apiBase}/users/search?active=1`);
                    const usersResult = await usersResponse.json();
                    
                    if (usersResult.success && usersResult.data) {
                        usersResult.data.forEach(user => {
                            const option = document.createElement('option');
                            option.value = user.id;
                            option.textContent = `${user.username} (${user.email})`;
                            select.appendChild(option);
                        });
                        console.log(`Loaded ${usersResult.data.length} users as fallback`);
                    }
                } catch (fallbackError) {
                    console.error('Fallback users loading failed:', fallbackError);
                }
            }
            
            // Se stiamo modificando un test case e ha un utente assegnato, selezionalo
            if (testCase && testCase.assigned_to) {
                select.value = testCase.assigned_to;
                console.log('Set assigned user to:', testCase.assigned_to);
            }
            
        } catch (error) {
            console.error('Error loading project members:', error);
            
            // In caso di errore, aggiungi almeno l'opzione "Non assegnato"
            select.innerHTML = '<option value="">Non assegnato</option><option value="">Errore nel caricamento utenti</option>';
        }
    },

    async createTestCase(formData) {
        try {
            this.showLoadingIndicator();
            
            const form = document.querySelector('#test-case-form');
            const data = Object.fromEntries(formData);
            
            // Assicurati che project_id sia presente
            if (!data.project_id && this.currentProject) {
                data.project_id = this.currentProject;
            }
            
            // Raccoglie i dati degli step
            data.steps = this.collectTestStepsData(form);
            
            console.log('=== CREATE TEST CASE DEBUG ===');
            console.log('data to send:', data);
            console.log('currentProject:', this.currentProject);
            
            const response = await fetch(`${this.apiBase}/test-cases`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify(data)
            });
    
            const result = await response.json();
            console.log('CREATE API Response:', response.status, result);
            
            if (response.ok && result.success) {
                this.showNotification('Test case creato con successo', 'success');
                this.closeModals();
                
                console.log('Test case creato con ID:', result.data?.id);
                console.log('Colonna destinazione:', data.column_id);
                console.log('Ricaricando colonne dopo creazione...');
                
                // Prima prova a rimuovere il messaggio "Nessun test case" se esiste
                if (data.column_id) {
                    const columnMappings = {
                        '1': 'column-todo',
                        '2': 'column-inprogress', 
                        '3': 'column-testing',
                        '4': 'column-done',
                        '33': 'column-todo',
                        '34': 'column-inprogress', 
                        '35': 'column-testing',
                        '36': 'column-done'
                    };
                    
                    const columnElement = document.getElementById(columnMappings[data.column_id]);
                    if (columnElement) {
                        const emptyMsg = columnElement.querySelector('.text-center.text-gray-500');
                        if (emptyMsg && emptyMsg.textContent.includes('Nessun test case')) {
                            console.log('Rimuovendo messaggio "Nessun test case" dalla colonna', data.column_id);
                            emptyMsg.remove();
                        }
                    }
                }
                
                // Aggiungi la nuova card direttamente alla colonna specificata
                // Use column_id from the API response (result.data.column_id) as it's the authoritative source
                const targetColumnId = result.data?.column_id || data.column_id;
                
                if (targetColumnId && result.data) {
                    console.log('Attempting to add test case to column:', targetColumnId);
                    console.log('Test case data:', result.data);
                    this.addTestCaseCardToColumn(targetColumnId, result.data);
                } else {
                    // Fallback: ricarica tutte le colonne se non c'è column_id o result.data
                    console.warn('Missing column_id or result.data for instant update, reloading all columns');
                    console.log('form data column_id:', data.column_id);
                    console.log('api response column_id:', result.data?.column_id);
                    console.log('result.data:', result.data);
                    
                    // If we don't have the required data, reload all kanban columns
                    if (this.currentProject) {
                        this.loadKanbanColumns();
                    }
                }
                
            } else {
                this.showNotification(result.error || 'Errore nella creazione', 'error');
            }
        } catch (error) {
            console.error('Error creating test case:', error);
            this.showNotification('Errore di connessione', 'error');
        } finally {
            this.hideLoadingIndicator();
        }
    },

    async editTestCase(testCaseId) {
        try {
            this.showLoadingIndicator();
            
            const response = await fetch(`${this.apiBase}/test-cases/${testCaseId}`);
            const result = await response.json();
            
            if (result.success) {
                const modal = this.createTestCaseModal(result.data);
                document.body.appendChild(modal);
            } else {
                this.showNotification('Test case non trovato', 'error');
            }
        } catch (error) {
            console.error('Error loading test case:', error);
            this.showNotification('Errore nel caricamento', 'error');
        } finally {
            this.hideLoadingIndicator();
        }
    },

    async deleteTestCase(testCaseId) {
        if (!confirm('Sei sicuro di voler eliminare questo test case?')) {
            return;
        }
    
        try {
            this.showLoadingIndicator();
            
            console.log('=== DELETE TEST CASE DEBUG ===');
            console.log('testCaseId:', testCaseId);
            
            const response = await fetch(`${this.apiBase}/test-cases/${testCaseId}`, {
                method: 'DELETE'
            });
    
            const result = await response.json();
            console.log('Delete API response:', result);
            
            if (result.success) {
                this.showNotification('Test case eliminato con successo', 'success');
                
                console.log('Rimuovendo card dal DOM...');
                
                // Rimuovi direttamente la card dal DOM
                this.removeTestCaseCardFromDOM(testCaseId);
                
            } else {
                this.showNotification(result.error || 'Errore nell\'eliminazione', 'error');
            }
        } catch (error) {
            console.error('Error deleting test case:', error);
            this.showNotification('Errore di connessione', 'error');
        } finally {
            this.hideLoadingIndicator();
        }
    },

    async updateTestCase(testCaseId, formData) {
        try {
            this.showLoadingIndicator();
            
            const form = document.querySelector('#test-case-form');
            const data = Object.fromEntries(formData);
            
            // Raccoglie i dati degli step
            data.steps = this.collectTestStepsData(form);
            console.log('=== UPDATE TEST CASE DEBUG ===');
            console.log('testCaseId:', testCaseId);
            console.log('data to send:', data);
            
            const response = await fetch(`${this.apiBase}/test-cases/${testCaseId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });
    
            const result = await response.json();
            console.log('UPDATE API Response:', response.status, result);
            
            if (response.ok && result.success) {
                this.showNotification('Test case aggiornato con successo', 'success');
                this.closeModals();
                
                console.log('Updating card with ID:', testCaseId);
                console.log('currentProject:', this.currentProject);
                
                // Aggiorna solo la card specifica invece di ricaricare tutto
                this.refreshTestCaseCard(testCaseId, result.data);
                
            } else {
                console.error('API error:', result.error);
                this.showNotification(result.error || 'Errore nell\'aggiornamento', 'error');
            }
        } catch (error) {
            console.error('Error updating test case:', error);
            this.showNotification('Errore di connessione', 'error');
        } finally {
            this.hideLoadingIndicator();
        }
    },
    
    // Nuova funzione per aggiornare l'assegnato
    async updateCardAssignee(testCaseId, assignedToId) {
        const card = document.querySelector(`[data-test-case-id="${testCaseId}"]`);
        if (!card) return;
        
        const assigneeElement = card.querySelector('.flex.justify-between.items-center.text-xs.text-gray-400 .flex.items-center');
        if (!assigneeElement) return;
        
        if (!assignedToId || assignedToId === '') {
            // Non assegnato
            assigneeElement.innerHTML = '<span class="text-gray-400">Non assegnato</span>';
            return;
        }
        
        try {
            // Ottieni le informazioni dell'utente
            const response = await fetch(`${this.apiBase}/users/${assignedToId}`);
            if (response.ok) {
                const user = await response.json();
                if (user.success && user.data) {
                    const username = user.data.username || user.data.email || `User ${assignedToId}`;
                    assigneeElement.innerHTML = `
                        <div class="flex items-center" title="Assegnato a: ${this.escapeHtml(username)}">
                            <i class="fas fa-user mr-1"></i>
                            <span class="truncate max-w-20">${this.escapeHtml(username)}</span>
                        </div>
                    `;
                    console.log(`Updated assignee to: ${username}`);
                }
            } else {
                // Fallback se non riusciamo a ottenere l'utente
                assigneeElement.innerHTML = `
                    <div class="flex items-center" title="Assegnato">
                        <i class="fas fa-user mr-1"></i>
                        <span class="truncate max-w-20">User ${assignedToId}</span>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error getting user info:', error);
            // Fallback in caso di errore
            assigneeElement.innerHTML = `
                <div class="flex items-center" title="Assegnato">
                    <i class="fas fa-user mr-1"></i>
                    <span class="truncate max-w-20">User ${assignedToId}</span>
                </div>
            `;
        }
    },
    
    async loadTestCasesForColumn(columnId) {
        console.log(`=== LOAD TEST CASES FOR COLUMN ${columnId} ===`);
        
        try {
            const params = new URLSearchParams({
                project_id: this.currentProject,
                column_id: columnId
            });
    
            // Aggiungi filtri attivi
            const activeFilters = this.getActiveFilters();
            Object.entries(activeFilters).forEach(([key, value]) => {
                if (value) params.append(key, value);
            });
    
            const url = `${this.apiBase}/test-cases?${params}`;
            console.log('API URL:', url);
            
            const response = await fetch(url);
            console.log('Response status:', response.status);
            
            const data = await response.json();
            console.log('API response for column', columnId, ':', data);
            
            if (data.success) {
                console.log(`Rendering ${data.data.length} test cases in column ${columnId}`);
                this.renderTestCasesInColumn(columnId, data.data);
            } else {
                console.error('Error loading test cases:', data.error);
                this.showNotification('Errore nel caricamento dei test cases', 'error');
            }
        } catch (error) {
            console.error('Error loading test cases:', error);
            this.showNotification('Errore di connessione', 'error');
        }
    },
    
    renderTestCasesInColumn(columnId, testCases) {
        console.log(`=== RENDER TEST CASES IN COLUMN ${columnId} ===`);
        console.log('Test cases to render:', testCases.length);
        
        // Trova dinamicamente la colonna nel DOM
        let column = null;
        
        // Prima prova con data-column-id
        column = document.querySelector(`[data-column-id="${columnId}"]`);
        console.log(`Found column with data-column-id="${columnId}":`, !!column);
        
        if (!column) {
            // Se non trova con data-column-id, cerca tutte le colonne e trova quella giusta
            const allColumns = document.querySelectorAll('.kanban-column');
            console.log('All kanban columns found:', allColumns.length);
            
            allColumns.forEach((col, index) => {
                const colId = col.dataset.columnId;
                console.log(`Column ${index}: ID=${colId}, matches=${colId == columnId}`);
                if (colId == columnId) {
                    column = col;
                }
            });
        }
        
        if (!column) {
            // Ultimo tentativo: usa gli ID fissi se disponibili
            const fixedIds = ['column-todo', 'column-inprogress', 'column-testing', 'column-done'];
            const allColumnsById = fixedIds.map(id => document.getElementById(id)).filter(Boolean);
            
            if (allColumnsById.length > 0) {
                // Mappa in base alla posizione (assumendo ordine: todo, inprogress, testing, done)
                const columnIndex = parseInt(columnId) % 4; // Usa modulo per mappare ciclicamente
                column = allColumnsById[columnIndex] || allColumnsById[0];
                console.log(`Using fallback column at index ${columnIndex}:`, !!column);
            }
        }
        
        console.log('Final column found:', !!column);
        
        if (!column) {
            console.error(`Container not found for column ${columnId}`);
            return;
        }
    
        if (testCases.length === 0) {
            console.log('No test cases, showing empty message');
            column.innerHTML = '<div class="text-center text-gray-500 py-4 text-sm">Nessun test case</div>';
            return;
        }
    
        console.log('Generating HTML for test cases...');
        const html = testCases.map(testCase => {
            console.log('Rendering test case:', testCase.id, testCase.title);
            return this.createTestCaseCard(testCase);
        }).join('');
        
        console.log('Setting innerHTML...');
        column.innerHTML = html;
        
        // Update test steps display after rendering
        this.updateTestStepsDisplay(testCases);
        
        console.log(`Column ${columnId} rendered successfully with ${testCases.length} test cases`);
    },
 
    // ================================
    // PROJECT MANAGEMENT
    // ================================
 
    initializeProjectManagement() {
        // Gestione membri progetto
        this.initializeProjectMembers();
        
        // Filtri e ricerca
        this.initializeProjectFilters();
        
        // Azioni progetto
        this.initializeProjectActions();
    },
 
    initializeProjectFilters() {
        // Gestione filtri progetti
        const searchInput = document.getElementById('project-search');
        if (searchInput) {
            searchInput.addEventListener('input', this.debounce(() => {
                this.filterProjects(searchInput.value);
            }, 300));
        }
 
        // Filtri per categoria/status
        const categoryFilter = document.getElementById('project-category-filter');
        if (categoryFilter) {
            categoryFilter.addEventListener('change', () => {
                this.filterProjectsByCategory(categoryFilter.value);
            });
        }
    },
 
    filterProjects(searchTerm) {
        const projectCards = document.querySelectorAll('.project-card');
        projectCards.forEach(card => {
            const title = card.querySelector('.project-title')?.textContent.toLowerCase() || '';
            const description = card.querySelector('.project-description')?.textContent.toLowerCase() || '';
            const matches = title.includes(searchTerm.toLowerCase()) || description.includes(searchTerm.toLowerCase());
            card.style.display = matches ? 'block' : 'none';
        });
 
        // Aggiorna contatori
        this.updateProjectFilterCounters();
    },
 
    filterProjectsByCategory(category) {
        const projectCards = document.querySelectorAll('.project-card');
        projectCards.forEach(card => {
            if (!category) {
                card.style.display = 'block';
            } else {
                const cardCategory = card.dataset.category;
                card.style.display = cardCategory === category ? 'block' : 'none';
            }
        });
 
        this.updateProjectFilterCounters();
    },
 
    updateProjectFilterCounters() {
        const visibleCards = document.querySelectorAll('.project-card[style*="block"], .project-card:not([style*="none"])');
        const counter = document.getElementById('project-count');
        if (counter) {
            counter.textContent = visibleCards.length;
        }
    },
 
    initializeProjectMembers() {
        const addMemberBtns = document.querySelectorAll('[data-action="add-member"]');
        addMemberBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const projectId = btn.dataset.projectId;
                this.showAddMemberModal(projectId);
            });
        });
 
        // Bottoni rimozione membri
        const removeMemberBtns = document.querySelectorAll('[data-action="remove-member"]');
        removeMemberBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const projectId = btn.dataset.projectId;
                const userId = btn.dataset.userId;
                const username = btn.dataset.username;
                this.removeMemberFromProject(projectId, userId, username);
            });
        });
    },
 
    initializeProjectActions() {
        // Azioni rapide sui progetti
        const archiveButtons = document.querySelectorAll('[data-action="archive-project"]');
        archiveButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const projectId = btn.dataset.projectId;
                this.archiveProject(projectId);
            });
        });
    },
 
    showAddMemberModal(projectId) {
        const modal = document.createElement('div');
        modal.id = 'add-member-modal';
        modal.className = 'fixed inset-0 z-50 overflow-y-auto';
        modal.innerHTML = `
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center">
                <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" onclick="this.parentElement.parentElement.remove()"></div>
                
                <div class="inline-block w-full max-w-md p-6 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-xl rounded-lg">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Aggiungi Membro</h3>
                        <button onclick="this.closest('#add-member-modal').remove()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <form id="add-member-form" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Utente</label>
                            <select name="user_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Caricamento utenti...</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Ruolo</label>
                            <select name="role" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="tester">Tester</option>
                                <option value="developer">Developer</option>
                                <option value="analyst">Analyst</option>
                                <option value="manager">Manager</option>
                            </select>
                        </div>
                        
                        <div class="flex justify-end space-x-3 pt-4">
                            <button type="button" onclick="this.closest('#add-member-modal').remove()" 
                                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                                Annulla
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors">
                                Aggiungi
                            </button>
                        </div>
                        
                        <input type="hidden" name="project_id" value="${projectId}">
                    </form>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Carica lista utenti
        this.loadAvailableUsers(projectId, modal.querySelector('select[name="user_id"]'));
        
        // Gestisci submit
        modal.querySelector('#add-member-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.addMemberToProject(projectId, new FormData(e.target));
        });
    },
 
    async loadAvailableUsers(projectId, selectElement) {
        try {
            const response = await fetch(`${this.apiBase}/users/search?available_for_project=${projectId}`);
            const result = await response.json();
            
            if (result.success && result.data.length > 0) {
                selectElement.innerHTML = '<option value="">Seleziona un utente</option>' +
                    result.data.map(user => 
                        `<option value="${user.id}">${user.username} (${user.email})</option>`
                    ).join('');
            } else {
                selectElement.innerHTML = '<option value="">Nessun utente disponibile</option>';
            }
        } catch (error) {
            console.error('Error loading users:', error);
            selectElement.innerHTML = '<option value="">Errore nel caricamento</option>';
        }
    },
 
    async addMemberToProject(projectId, formData) {
        try {
            this.showLoadingIndicator();
            
            const data = Object.fromEntries(formData);
            
            const response = await fetch(`${this.apiBase}/projects/${projectId}/members`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data)
            });
 
            const result = await response.json();
            
            if (result.success) {
                this.showNotification('Membro aggiunto con successo', 'success');
                this.closeModals();
                // Ricarica la pagina per aggiornare la lista membri
                window.location.reload();
            } else {
                this.showNotification(result.error || 'Errore nell\'aggiunta del membro', 'error');
            }
        } catch (error) {
            console.error('Error adding member:', error);
            this.showNotification('Errore di connessione', 'error');
        } finally {
            this.hideLoadingIndicator();
        }
    },
 
    async removeMemberFromProject(projectId, userId, username) {
        if (!confirm(`Sei sicuro di voler rimuovere ${username} dal progetto?`)) {
            return;
        }
 
        try {
            this.showLoadingIndicator();
            
            const response = await fetch(`${this.apiBase}/projects/${projectId}/members`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ user_id: userId })
            });
 
            const result = await response.json();
            
            if (result.success) {
                this.showNotification('Membro rimosso con successo', 'success');
                window.location.reload();
            } else {
                this.showNotification(result.error || 'Errore nella rimozione del membro', 'error');
            }
        } catch (error) {
            console.error('Error removing member:', error);
            this.showNotification('Errore di connessione', 'error');
        } finally {
            this.hideLoadingIndicator();
        }
    },
 
    // ================================
    // UTILITY FUNCTIONS
    // ================================
 
    async handleFormSubmit(e) {
        // Gestisce form con data-ajax="true"
        if (!e.target.dataset.ajax) return;
        
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        
        try {
            this.showLoadingIndicator();
            
            const response = await fetch(form.action, {
                method: form.method,
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showNotification(result.message || 'Operazione completata', 'success');
                if (result.redirect) {
                    window.location.href = result.redirect;
                }
            } else {
                this.showNotification(result.error || 'Errore nell\'operazione', 'error');
            }
        } catch (error) {
            console.error('Form submission error:', error);
            this.showNotification('Errore di connessione', 'error');
        } finally {
            this.hideLoadingIndicator();
        }
    },
 
    handleAjaxActions(e) {
        const button = e.target.closest('[data-ajax-action]');
        if (!button) return;
        
        e.preventDefault();
        const action = button.dataset.ajaxAction;
        
        // Gestisce azioni AJAX specifiche
        switch (action) {
            case 'delete':
                this.handleDeleteAction(button);
                break;
            case 'toggle-status':
                this.handleToggleStatus(button);
                break;
            case 'quick-action':
                this.handleQuickAction(button);
                break;
        }
    },
 
    async handleDeleteAction(button) {
        const confirmMessage = button.dataset.confirm || 'Sei sicuro di voler eliminare questo elemento?';
        if (!confirm(confirmMessage)) return;
        
        try {
            this.showLoadingIndicator();
            
            const response = await fetch(button.dataset.url, {
                method: 'DELETE'
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showNotification(result.message || 'Elemento eliminato', 'success');
                
                // Rimuovi l'elemento dal DOM se specificato
                const targetSelector = button.dataset.target;
                if (targetSelector) {
                    const targetElement = document.querySelector(targetSelector);
                    if (targetElement) {
                        targetElement.remove();
                    }
                } else {
                    // Rimuovi l'elemento padre più vicino con classe specifica
                    const parentElement = button.closest('.deletable-item, .test-case-card, .project-card');
                    if (parentElement) {
                        parentElement.remove();
                    }
                }
            } else {
                this.showNotification(result.error || 'Errore nell\'eliminazione', 'error');
            }
        } catch (error) {
            console.error('Delete action error:', error);
            this.showNotification('Errore di connessione', 'error');
        } finally {
            this.hideLoadingIndicator();
        }
    },
 
    closeModals() {
        const modals = document.querySelectorAll('.fixed.inset-0.z-50');
        modals.forEach(modal => {
            modal.classList.add('fade-out');
            setTimeout(() => modal.remove(), 150);
        });
    },
 
    showNotification(message, type = 'success') {
        // Usa la funzione globale definita nel layout se disponibile
        if (typeof window.showNotification === 'function') {
            window.showNotification(message, type);
            return;
        }
        
        // Fallback: crea notifica personalizzata
        this.createNotification(message, type);
    },
 
    createNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 z-50 px-4 py-3 rounded-lg shadow-lg max-w-sm transform transition-all duration-300 translate-x-full`;
        
        const colors = {
            success: 'bg-green-500 text-white',
            error: 'bg-red-500 text-white',
            warning: 'bg-yellow-500 text-black',
            info: 'bg-blue-500 text-white'
        };
        
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };
        
        notification.className += ` ${colors[type] || colors.info}`;
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="${icons[type] || icons.info} mr-2"></i>
                <span class="flex-1">${this.escapeHtml(message)}</span>
                <button onclick="this.parentElement.parentElement.remove()" class="ml-2 opacity-70 hover:opacity-100">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Animazione entrata
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 10);
        
        // Auto-remove dopo 5 secondi
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    },
 
    async checkNotifications() {
        try {
            const response = await fetch(`${this.apiBase}/notifications?unread_only=1`);
            const result = await response.json();
            
            if (result.success) {
                this.updateNotificationBadge(result.unread_count);
                
                // Mostra notifiche nuove se ce ne sono
                if (result.data.length > 0) {
                    this.processNewNotifications(result.data);
                }
            }
        } catch (error) {
            // Silent fail per notifiche
            console.debug('Notification check failed:', error);
        }
    },
 
    updateNotificationBadge(count) {
        const badges = document.querySelectorAll('.notification-badge');
        badges.forEach(badge => {
            badge.textContent = count || '';
            badge.style.display = count > 0 ? 'inline-block' : 'none';
        });
    },
 
    showLoadingIndicator() {
        const existingLoader = document.getElementById('loading-indicator');
        if (existingLoader) return;
        
        const loader = document.createElement('div');
        loader.id = 'loading-indicator';
        loader.className = 'fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-25';
        loader.innerHTML = `
            <div class="bg-white rounded-lg p-4 shadow-lg">
                <div class="flex items-center space-x-3">
                    <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div>
                    <span class="text-gray-700">Caricamento...</span>
                </div>
            </div>
        `;
        
        document.body.appendChild(loader);
    },
 
    hideLoadingIndicator() {
        const loader = document.getElementById('loading-indicator');
        if (loader) {
            loader.remove();
        }
    },
 
    handleWindowResize() {
        // Gestisce responsive behavior
        const kanbanBoard = document.querySelector('.kanban-board');
        if (kanbanBoard) {
            this.adjustKanbanLayout();
        }
    },
 
    adjustKanbanLayout() {
        const board = document.querySelector('.kanban-board');
        if (!board) return;
        
        const columns = board.querySelectorAll('.kanban-column');
        
        // Calcola larghezza ottimale colonne
        if (window.innerWidth < 768) {
            // Mobile: scroll orizzontale
            columns.forEach(col => {
                col.style.minWidth = '280px';
                col.style.flexShrink = '0';
            });
        } else {
            // Desktop: distribuisci spazio
            columns.forEach(col => {
                col.style.minWidth = '';
                col.style.flexShrink = '';
            });
        }
    },
 
    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },
 
    formatStatus(status) {
        const statusMap = {
            'not_started': 'Non iniziato',
            'in_progress': 'In corso',
            'passed': 'Passato',
            'failed': 'Fallito',
            'blocked': 'Bloccato'
        };
        return statusMap[status] || status;
    },
 
    getActiveFilters() {
        const filterForm = document.getElementById('test-case-filters');
        if (!filterForm) return {};
 
        const formData = new FormData(filterForm);
        const filters = {};
        
        for (let [key, value] of formData.entries()) {
            if (value) {
                filters[key] = value;
            }
        }
        
        return filters;
    },
 
    updateColumnCount(columnId, count) {
        const column = document.querySelector(`[data-column-id="${columnId}"]`);
        if (!column) return;
 
        const counter = column.querySelector('.column-count');
        if (counter) {
            counter.textContent = count;
        }
    },
 
    // ================================
    // INSTANT UI UPDATE FUNCTIONS
    // ================================

    addTestCaseCardToColumn(columnId, testCase) {
        console.log(`Adding test case ${testCase.id} to column ${columnId}`);
        console.log('Available columns on page:', Array.from(document.querySelectorAll('[data-column-id], [id*="column-"]')).map(el => ({ id: el.id, dataColumnId: el.getAttribute('data-column-id') })));
        
        // Find the target column - try different approaches
        let column = document.querySelector(`[data-column-id="${columnId}"]`);
        console.log('Found column by data-column-id:', column);
        
        if (!column) {
            const columnMappings = {
                '1': 'column-todo',
                '2': 'column-inprogress', 
                '3': 'column-testing',
                '4': 'column-done',
                '33': 'column-todo',
                '34': 'column-inprogress', 
                '35': 'column-testing',
                '36': 'column-done'
            };
            console.log('Trying column mapping for ID:', columnId, '-> Element ID:', columnMappings[columnId]);
            const columnElement = document.getElementById(columnMappings[columnId]);
            console.log('Found column by mapping:', columnElement);
            if (columnElement) column = columnElement;
        }
        
        if (!column) {
            console.error(`Column ${columnId} not found for instant update`);
            console.log('Available elements:', document.querySelectorAll('[id*="column"]'));
            // Fallback: reload all columns
            if (this.currentProject) {
                console.log('Reloading all kanban columns as fallback');
                this.loadKanbanColumns();
            }
            return;
        }
        
        // Remove empty message if present
        const emptyMsg = column.querySelector('.text-center.text-gray-500');
        if (emptyMsg && emptyMsg.textContent.includes('Nessun test case')) {
            emptyMsg.remove();
        }
        
        // Create and insert the new card
        const cardHtml = this.createTestCaseCard(testCase);
        if (column.firstChild) {
            column.insertAdjacentHTML('afterbegin', cardHtml);
        } else {
            column.innerHTML = cardHtml;
        }
        
        // Highlight the new card
        const newCard = column.querySelector(`[data-test-case-id="${testCase.id}"]`);
        if (newCard) {
            console.log('Successfully added and found new test case card');
            newCard.style.backgroundColor = '#dcfce7';
            newCard.style.borderColor = '#16a34a';
            setTimeout(() => {
                newCard.style.backgroundColor = '';
                newCard.style.borderColor = '';
            }, 2000);
        } else {
            console.error('Could not find newly added test case card - this might indicate an issue with the card HTML');
        }
    },

    refreshTestCaseCard(testCaseId, updatedTestCase) {
        console.log(`Refreshing test case card ${testCaseId}`);
        
        const card = document.querySelector(`[data-test-case-id="${testCaseId}"]`);
        if (!card) {
            console.warn(`Card ${testCaseId} not found for refresh`);
            return;
        }
        
        // Replace the card content
        const newCardHtml = this.createTestCaseCard(updatedTestCase);
        card.outerHTML = newCardHtml;
        
        // Highlight the updated card
        const refreshedCard = document.querySelector(`[data-test-case-id="${testCaseId}"]`);
        if (refreshedCard) {
            refreshedCard.style.backgroundColor = '#dbeafe';
            refreshedCard.style.borderColor = '#3b82f6';
            setTimeout(() => {
                refreshedCard.style.backgroundColor = '';
                refreshedCard.style.borderColor = '';
            }, 2000);
        }
    },

    removeTestCaseCardFromDOM(testCaseId) {
        console.log(`Removing test case card ${testCaseId}`);
        
        const card = document.querySelector(`[data-test-case-id="${testCaseId}"]`);
        if (!card) {
            console.warn(`Card ${testCaseId} not found in DOM`);
            return;
        }
        
        // Get parent column
        const column = card.closest('.kanban-column') || card.closest('[data-column-id]') || card.parentElement;
        
        // Fade out animation
        card.style.opacity = '0.5';
        card.style.transform = 'scale(0.95)';
        card.style.transition = 'all 0.3s ease';
        
        setTimeout(() => {
            card.remove();
            
            // Check if column is now empty and add empty message
            if (column) {
                const remainingCards = column.querySelectorAll('.test-case-card');
                if (remainingCards.length === 0) {
                    column.innerHTML = '<div class="text-center text-gray-500 py-4 text-sm">Nessun test case</div>';
                }
            }
        }, 300);
    },

    // Debounce function per ottimizzare le chiamate API
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    // ================================
    // TEST STEPS MANAGEMENT
    // ================================

    initializeTestSteps(modal, testCase) {
        const container = modal.querySelector('#test-steps-container');
        if (!container) return;

        container.innerHTML = '';

        // Se è un edit e ci sono step esistenti, caricali
        if (testCase && testCase.steps && testCase.steps.length > 0) {
            testCase.steps.forEach((step, index) => {
                this.addTestStepRow(container, index + 1, step);
            });
        } else {
            // Aggiungi almeno un step vuoto per i nuovi test case
            this.addTestStepRow(container, 1);
        }
    },

    addTestStep(modalId) {
        const modal = document.getElementById(modalId);
        const container = modal.querySelector('#test-steps-container');
        const currentSteps = container.children.length;
        
        this.addTestStepRow(container, currentSteps + 1);
    },

    addTestStepRow(container, stepNumber, stepData = null) {
        const stepDiv = document.createElement('div');
        stepDiv.className = 'test-step-row bg-gray-50 border border-gray-200 rounded-lg p-4';
        stepDiv.dataset.stepNumber = stepNumber;

        stepDiv.innerHTML = `
            <div class="flex justify-between items-start mb-3">
                <h4 class="font-medium text-gray-700 flex items-center">
                    <span class="step-number bg-blue-100 text-blue-800 w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold mr-2">
                        ${stepNumber}
                    </span>
                    Step ${stepNumber}
                </h4>
                <div class="flex space-x-2">
                    <button type="button" onclick="KanbanApp.moveStepUp(this)" 
                            class="text-gray-400 hover:text-gray-600 p-1" title="Sposta su">
                        <i class="fas fa-chevron-up text-xs"></i>
                    </button>
                    <button type="button" onclick="KanbanApp.moveStepDown(this)" 
                            class="text-gray-400 hover:text-gray-600 p-1" title="Sposta giù">
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>
                    <button type="button" onclick="KanbanApp.removeTestStep(this)" 
                            class="text-red-400 hover:text-red-600 p-1" title="Rimuovi step">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </div>
            </div>
            
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">
                        Descrizione Step <span class="text-red-500">*</span>
                    </label>
                    <textarea name="steps[${stepNumber}][description]" required
                              class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              rows="2" placeholder="Cosa fare in questo step...">${stepData ? this.escapeHtml(stepData.description || '') : ''}</textarea>
                </div>
                
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Risultato Atteso</label>
                    <textarea name="steps[${stepNumber}][expected_result]"
                              class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                              rows="2" placeholder="Cosa dovrebbe succedere...">${stepData ? this.escapeHtml(stepData.expected_result || '') : ''}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Stato Step</label>
                        <select name="steps[${stepNumber}][step_status]" 
                                class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="not_executed" ${stepData && stepData.step_status === 'not_executed' ? 'selected' : (!stepData ? 'selected' : '')}>Non eseguito</option>
                            <option value="passed" ${stepData && stepData.step_status === 'passed' ? 'selected' : ''}>Passato</option>
                            <option value="failed" ${stepData && stepData.step_status === 'failed' ? 'selected' : ''}>Fallito</option>
                            <option value="blocked" ${stepData && stepData.step_status === 'blocked' ? 'selected' : ''}>Bloccato</option>
                            <option value="skipped" ${stepData && stepData.step_status === 'skipped' ? 'selected' : ''}>Saltato</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Note</label>
                        <input type="text" name="steps[${stepNumber}][notes]"
                               value="${stepData ? this.escapeHtml(stepData.notes || '') : ''}"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Note aggiuntive...">
                    </div>
                </div>
                
                ${stepData && stepData.actual_result ? `
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Risultato Effettivo</label>
                        <textarea name="steps[${stepNumber}][actual_result]"
                                  class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                  rows="2" placeholder="Cosa è successo davvero...">${this.escapeHtml(stepData.actual_result)}</textarea>
                    </div>
                ` : ''}
            </div>
            
            <input type="hidden" name="steps[${stepNumber}][step_number]" value="${stepNumber}">
            ${stepData && stepData.id ? `<input type="hidden" name="steps[${stepNumber}][id]" value="${stepData.id}">` : ''}
        `;

        container.appendChild(stepDiv);
    },

    removeTestStep(button) {
        const stepRow = button.closest('.test-step-row');
        const container = stepRow.parentElement;
        
        // Non permettere di rimuovere l'ultimo step
        if (container.children.length <= 1) {
            this.showNotification('Deve esserci almeno uno step', 'warning');
            return;
        }
        
        stepRow.remove();
        this.renumberTestSteps(container);
    },

    moveStepUp(button) {
        const stepRow = button.closest('.test-step-row');
        const prevStep = stepRow.previousElementSibling;
        
        if (prevStep) {
            stepRow.parentElement.insertBefore(stepRow, prevStep);
            this.renumberTestSteps(stepRow.parentElement);
        }
    },

    moveStepDown(button) {
        const stepRow = button.closest('.test-step-row');
        const nextStep = stepRow.nextElementSibling;
        
        if (nextStep) {
            stepRow.parentElement.insertBefore(nextStep, stepRow);
            this.renumberTestSteps(stepRow.parentElement);
        }
    },

    renumberTestSteps(container) {
        const steps = container.children;
        Array.from(steps).forEach((step, index) => {
            const newNumber = index + 1;
            step.dataset.stepNumber = newNumber;
            
            // Aggiorna il numero visualizzato
            const numberSpan = step.querySelector('.step-number');
            if (numberSpan) {
                numberSpan.textContent = newNumber;
            }
            
            // Aggiorna il titolo
            const title = step.querySelector('h4');
            if (title) {
                title.innerHTML = title.innerHTML.replace(/Step \d+/, `Step ${newNumber}`);
            }
            
            // Aggiorna tutti i name attributes
            const inputs = step.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                if (input.name && input.name.includes('steps[')) {
                    input.name = input.name.replace(/steps\[\d+\]/, `steps[${newNumber}]`);
                }
            });
            
            // Aggiorna il hidden input step_number
            const stepNumberInput = step.querySelector('input[name*="[step_number]"]');
            if (stepNumberInput) {
                stepNumberInput.value = newNumber;
            }
        });
    },

    collectTestStepsData(form) {
        const stepsData = [];
        const stepsContainers = form.querySelectorAll('.test-step-row');
        
        stepsContainers.forEach((stepRow, index) => {
            const stepNumber = index + 1;
            const description = stepRow.querySelector(`textarea[name*="[description]"]`)?.value || '';
            const expectedResult = stepRow.querySelector(`textarea[name*="[expected_result]"]`)?.value || '';
            const actualResult = stepRow.querySelector(`textarea[name*="[actual_result]"]`)?.value || '';
            const stepStatus = stepRow.querySelector(`select[name*="[step_status]"]`)?.value || 'not_executed';
            const notes = stepRow.querySelector(`input[name*="[notes]"]`)?.value || '';
            const id = stepRow.querySelector(`input[name*="[id]"]`)?.value || null;
            
            if (description.trim()) {
                stepsData.push({
                    id: id,
                    step_number: stepNumber,
                    description: description.trim(),
                    expected_result: expectedResult.trim(),
                    actual_result: actualResult.trim(),
                    step_status: stepStatus,
                    notes: notes.trim()
                });
            }
        });
        
        return stepsData;
    },

    updateTestStepsDisplay(testCases) {
        testCases.forEach(testCase => {
            if (testCase.steps_stats) {
                const stepCountElement = document.querySelector(`.test-steps-count[data-test-case-id="${testCase.id}"]`);
                if (stepCountElement) {
                    const total = testCase.steps_stats.total || 0;
                    const completed = (testCase.steps_stats.passed || 0) + (testCase.steps_stats.failed || 0) + (testCase.steps_stats.skipped || 0);
                    stepCountElement.textContent = `${completed}/${total}`;
                    
                    // Update tooltip with progress
                    const progress = total > 0 ? Math.round((completed / total) * 100) : 0;
                    stepCountElement.parentElement.title = `Test Steps: ${completed}/${total} (${progress}%)`;
                    
                    // Add color coding based on progress
                    stepCountElement.parentElement.classList.remove('text-gray-500', 'text-green-600', 'text-yellow-600', 'text-red-600');
                    if (total === 0) {
                        stepCountElement.parentElement.classList.add('text-gray-400');
                    } else if (completed === total) {
                        stepCountElement.parentElement.classList.add('text-green-600');
                    } else if (completed > 0) {
                        stepCountElement.parentElement.classList.add('text-yellow-600');
                    } else {
                        stepCountElement.parentElement.classList.add('text-gray-500');
                    }
                }
            }
        });
    }
 };
 
 // ================================
 // INIZIALIZZAZIONE
 // ================================
 
 // Inizializza l'app quando il DOM è pronto
 document.addEventListener('DOMContentLoaded', () => {
    window.KanbanApp.init();
 });