<?php include VIEWS_PATH . '/layouts/header.php'; ?>

<div class="min-h-screen flex items-center justify-center gradient-bg py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <!-- Logo e titolo -->
        <div class="text-center">
            <div class="mx-auto h-16 w-16 bg-white rounded-full flex items-center justify-center shadow-lg">
                <i class="fas fa-user-plus text-blue-600 text-2xl"></i>
            </div>
            <h2 class="mt-6 text-3xl font-extrabold text-white">
                Crea Account
            </h2>
            <p class="mt-2 text-sm text-blue-100">
                Registrati per accedere alla piattaforma
            </p>
        </div>

        <!-- Form di registrazione -->
        <div class="bg-white rounded-lg shadow-2xl p-8">
            <?php if (isset($error)): ?>
                <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <div class="flex">
                        <i class="fas fa-exclamation-circle text-red-400 mr-2 mt-0.5"></i>
                        <div class="text-red-700 text-sm"><?= $error ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($success)): ?>
                <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg">
                    <div class="flex">
                        <i class="fas fa-check-circle text-green-400 mr-2 mt-0.5"></i>
                        <div class="text-green-700 text-sm"><?= $success ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="/auth/register" x-data="{ loading: false }" @submit="loading = true">
                <div class="space-y-4">
                    <!-- Nome e Cognome -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-user mr-1"></i>
                                Nome
                            </label>
                            <input 
                                type="text" 
                                id="first_name" 
                                name="first_name" 
                                value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                                class="input-field"
                                placeholder="Mario"
                            >
                        </div>
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-user mr-1"></i>
                                Cognome
                            </label>
                            <input 
                                type="text" 
                                id="last_name" 
                                name="last_name" 
                                value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                                class="input-field"
                                placeholder="Rossi"
                            >
                        </div>
                    </div>

                    <!-- Username -->
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-at mr-1"></i>
                            Username *
                        </label>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            required 
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            class="input-field"
                            placeholder="mario.rossi"
                        >
                        <p class="text-xs text-gray-500 mt-1">Solo lettere, numeri e underscore</p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-envelope mr-1"></i>
                            Email *
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            required 
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            class="input-field"
                            placeholder="mario.rossi@esempio.com"
                        >
                    </div>

                    <!-- Ruolo -->
                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-user-tag mr-1"></i>
                            Ruolo
                        </label>
                        <select 
                            id="role" 
                            name="role" 
                            class="input-field"
                        >
                            <?php foreach ($roles as $roleKey => $roleLabel): ?>
                                <?php if ($roleKey !== 'admin'): // Non permettere registrazione come admin ?>
                                    <option value="<?= $roleKey ?>" <?= (($_POST['role'] ?? 'tester') === $roleKey) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($roleLabel) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-lock mr-1"></i>
                            Password *
                        </label>
                        <div x-data="{ showPassword: false }" class="relative">
                            <input 
                                :type="showPassword ? 'text' : 'password'" 
                                id="password" 
                                name="password" 
                                required 
                                class="input-field pr-10"
                                placeholder="Almeno 6 caratteri"
                            >
                            <button 
                                type="button" 
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                            >
                                <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Conferma Password -->
                    <div>
                        <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-lock mr-1"></i>
                            Conferma Password *
                        </label>
                        <div x-data="{ showPassword: false }" class="relative">
                            <input 
                                :type="showPassword ? 'text' : 'password'" 
                                id="password_confirm" 
                                name="password_confirm" 
                                required 
                                class="input-field pr-10"
                                placeholder="Ripeti la password"
                            >
                            <button 
                                type="button" 
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                            >
                                <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Submit button -->
                    <div class="pt-4">
                        <button 
                            type="submit" 
                            :disabled="loading"
                            class="w-full btn-primary disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span x-show="!loading">
                                <i class="fas fa-user-plus mr-2"></i>
                                Crea Account
                            </span>
                            <span x-show="loading" x-cloak>
                                <i class="fas fa-spinner fa-spin mr-2"></i>
                                Creazione in corso...
                            </span>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Link login -->
            <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">
                    Hai già un account?
                    <a href="/auth/login" class="text-blue-600 hover:text-blue-500 font-medium">
                        Accedi qui
                    </a>
                </p>
            </div>
        </div>

        <!-- Info ruoli -->
        <div class="bg-white bg-opacity-10 backdrop-blur-sm rounded-lg p-4">
            <h3 class="text-white font-medium mb-2">
                <i class="fas fa-info-circle mr-1"></i>
                Ruoli Disponibili
            </h3>
            <div class="text-blue-100 text-sm space-y-1">
                <p><strong>Tester:</strong> Può eseguire test case e aggiornare stati</p>
                <p><strong>Project Manager:</strong> Può gestire progetti e assegnare task</p>
                <p><strong>Viewer:</strong> Solo visualizzazione dei progetti</p>
            </div>
        </div>
    </div>
</div>

<?php include VIEWS_PATH . '/layouts/footer.php'; ?>