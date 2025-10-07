<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Majorbit Area testing - Login</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.13.0/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            position: relative;
            overflow-x: hidden;
        }

        /* Sfondo animato con particelle */
        .background-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        .particle:nth-child(1) { top: 10%; left: 10%; animation-delay: 0s; }
        .particle:nth-child(2) { top: 20%; left: 80%; animation-delay: 1s; }
        .particle:nth-child(3) { top: 60%; left: 70%; animation-delay: 2s; }
        .particle:nth-child(4) { top: 80%; left: 20%; animation-delay: 3s; }
        .particle:nth-child(5) { top: 30%; left: 50%; animation-delay: 4s; }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); opacity: 0.1; }
            50% { transform: translateY(-20px) rotate(180deg); opacity: 0.3; }
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 10;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 2rem;
            animation: slideDown 0.8s ease-out;
        }

        .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(145deg, #ffffff, #f0f0f0);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
            transition: transform 0.3s ease;
        }

        .logo:hover {
            transform: scale(1.05);
        }

        .logo i {
            font-size: 2.5rem;
            color: #8B4513;
        }

        .title {
            color: white;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.95rem;
            font-weight: 400;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            animation: slideUp 0.8s ease-out 0.2s both;
            overflow: hidden;
        }

        /* Procione animato che esce dalla box */
        .raccoon {
            position: absolute;
            top: -60px;
            right: 20px;
            width: 120px;
            height: 120px;
            z-index: 30;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .raccoon:hover {
            transform: scale(1.05) rotate(3deg);
        }

        .raccoon-body {
            width: 80px;
            height: 80px;
            background: linear-gradient(145deg, #8B4513, #654321);
            border-radius: 50%;
            position: relative;
            animation: bite 3s ease-in-out infinite;
            border: 4px solid #654321;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        .raccoon-face {
            width: 65px;
            height: 65px;
            background: linear-gradient(145deg, #F5DEB3, #D2B48C);
            border-radius: 50%;
            position: absolute;
            top: 7px;
            left: 7px;
            border: 3px solid #CD853F;
        }

        .raccoon-mask {
            width: 55px;
            height: 28px;
            background: linear-gradient(145deg, #2F1B14, #1a0e0a);
            border-radius: 30px;
            position: absolute;
            top: 18px;
            left: 5px;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .raccoon-eye {
            width: 8px;
            height: 8px;
            background: #000;
            border-radius: 50%;
            position: absolute;
            top: 20px;
            animation: blink 4s infinite;
            box-shadow: 0 0 3px rgba(255, 255, 255, 0.5);
        }

        .raccoon-eye.left { left: 18px; }
        .raccoon-eye.right { left: 40px; }

        .raccoon-nose {
            width: 6px;
            height: 6px;
            background: #000;
            border-radius: 50%;
            position: absolute;
            top: 32px;
            left: 29px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .raccoon-ears {
            position: absolute;
            top: -10px;
            left: 15px;
            width: 50px;
            height: 25px;
        }

        .raccoon-ear {
            width: 18px;
            height: 18px;
            background: linear-gradient(145deg, #8B4513, #654321);
            border-radius: 50%;
            position: absolute;
            border: 2px solid #654321;
        }

        .raccoon-ear.left { left: 0; }
        .raccoon-ear.right { right: 0; }

        .raccoon-paw {
            width: 22px;
            height: 22px;
            background: linear-gradient(145deg, #8B4513, #654321);
            border-radius: 50%;
            position: absolute;
            top: 65px;
            right: -12px;
            animation: pawMove 3s ease-in-out infinite;
            border: 3px solid #654321;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .raccoon-tail {
            width: 35px;
            height: 60px;
            background: linear-gradient(145deg, #8B4513, #654321);
            border-radius: 50%;
            position: absolute;
            top: 50px;
            left: -25px;
            transform: rotate(-25deg);
            border: 3px solid #654321;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .raccoon-tail::after {
            content: '';
            position: absolute;
            width: 28px;
            height: 5px;
            background: #2F1B14;
            top: 12px;
            left: 3px;
            border-radius: 3px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .raccoon-tail::before {
            content: '';
            position: absolute;
            width: 28px;
            height: 5px;
            background: #2F1B14;
            top: 25px;
            left: 3px;
            border-radius: 3px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        @keyframes bite {
            0%, 90%, 100% { transform: translateY(0) rotate(0deg); }
            45% { transform: translateY(10px) rotate(-15deg); }
        }

        @keyframes blink {
            0%, 90%, 100% { height: 4px; }
            95% { height: 1px; }
        }

        @keyframes pawMove {
            0%, 90%, 100% { transform: translateX(0); }
            45% { transform: translateX(-8px); }
        }

        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            animation: fadeIn 0.5s ease-out;
        }

        .alert-error {
            background: linear-gradient(145deg, #fef2f2, #fde8e8);
            border: 1px solid #fecaca;
            color: #dc2626;
        }

        .alert-success {
            background: linear-gradient(145deg, #f0fdf4, #e8f5e9);
            border: 1px solid #bbf7d0;
            color: #16a34a;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .input-wrapper {
            position: relative;
        }

        .form-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }

        .form-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .password-toggle {
            position: absolute;
            right: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 0.25rem;
            transition: color 0.2s ease;
        }

        .password-toggle:hover {
            color: #374151;
        }

        .form-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox {
            width: 1.125rem;
            height: 1.125rem;
            border: 2px solid #d1d5db;
            border-radius: 4px;
            position: relative;
            cursor: pointer;
        }

        .checkbox:checked {
            background: #667eea;
            border-color: #667eea;
        }

        .forgot-link {
            color: #667eea;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .forgot-link:hover {
            color: #5a67d8;
        }

        .submit-btn {
            width: 100%;
            background: linear-gradient(145deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .register-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }

        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .register-link a:hover {
            color: #5a67d8;
        }

        .demo-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            margin-top: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: fadeIn 0.8s ease-out 0.4s both;
        }

        .demo-title {
            color: white;
            font-weight: 600;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Responsive Design */
        @media (max-width: 640px) {
            body {
                padding: 0.5rem;
            }
            
            .form-container {
                padding: 2rem 1.5rem;
                border-radius: 20px;
            }
            
            .title {
                font-size: 1.75rem;
            }
            
            .raccoon {
                right: 15px;
                width: 100px;
                height: 100px;
                top: -50px;
            }
            
            .raccoon-body {
                width: 70px;
                height: 70px;
            }
            
            .raccoon-face {
                width: 55px;
                height: 55px;
            }
        }

        @media (max-width: 480px) {
            .form-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="background-animation">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>

    <div class="login-container">
        <!-- Logo e titolo -->
        <div class="logo-section">
            <div class="logo">
                <i class="fas fa-mask"></i>
            </div>
            <h1 class="title">Area Testing</h1>
            <p class="subtitle">Accedi al tuo account per continuare</p>
        </div>

        <!-- Form di login -->
        <div class="form-container">
            <!-- Procione animato che esce dalla box -->
            <div class="raccoon" title="Ciao! Sono qui per proteggerti 🦝">
                <div class="raccoon-tail"></div>
                <div class="raccoon-body">
                    <div class="raccoon-ears">
                        <div class="raccoon-ear left"></div>
                        <div class="raccoon-ear right"></div>
                    </div>
                    <div class="raccoon-face">
                        <div class="raccoon-mask"></div>
                        <div class="raccoon-eye left"></div>
                        <div class="raccoon-eye right"></div>
                        <div class="raccoon-nose"></div>
                    </div>
                    <div class="raccoon-paw"></div>
                </div>
            </div>

            <!-- Alert di errore (esempio) -->
            <div class="alert alert-error" style="display: none;" id="error-alert">
                <i class="fas fa-exclamation-circle"></i>
                <div>Credenziali non valide. Riprova.</div>
            </div>

            <!-- Alert di successo (esempio) -->
            <div class="alert alert-success" style="display: none;" id="success-alert">
                <i class="fas fa-check-circle"></i>
                <div>Login effettuato con successo!</div>
            </div>

            <form method="POST" action="/auth/login" x-data="{ loading: false, showPassword: false }" @submit="loading = true">
                <!-- Username -->
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user mr-1"></i>
                        Username o Email
                    </label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required 
                        autocomplete="username"
                        class="form-input"
                        placeholder="Inserisci username o email"
                    >
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock mr-1"></i>
                        Password
                    </label>
                    <div class="input-wrapper">
                        <input 
                            :type="showPassword ? 'text' : 'password'" 
                            id="password" 
                            name="password" 
                            required 
                            autocomplete="current-password"
                            class="form-input"
                            placeholder="Inserisci la tua password"
                            style="padding-right: 3rem;"
                        >
                        <button 
                            type="button" 
                            @click="showPassword = !showPassword"
                            class="password-toggle"
                        >
                            <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember me e Password dimenticata -->
                <div class="form-row">
                    <div class="checkbox-wrapper">
                        <input 
                            id="remember" 
                            name="remember" 
                            type="checkbox" 
                            class="checkbox"
                        >
                        <label for="remember" class="text-sm text-gray-700">
                            Ricordami
                        </label>
                    </div>

                    <a href="#" class="forgot-link">
                        Password dimenticata?
                    </a>
                </div>

                <!-- Submit button -->
                <button 
                    type="submit" 
                    :disabled="loading"
                    class="submit-btn"
                >
                    <span x-show="!loading">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Accedi
                    </span>
                    <span x-show="loading" style="display: none;">
                        <i class="fas fa-spinner fa-spin mr-2"></i>
                        Accesso in corso...
                    </span>
                </button>
            </form>

            <!-- Link registrazione -->
            <div class="register-link">
                <p class="text-sm text-gray-600">
                    Non hai un account?
                    <a href="/auth/register">Registrati qui</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Animazione di caricamento della pagina
        document.addEventListener('DOMContentLoaded', function() {
            // Aggiunge un effetto di "respirazione" al procione
            const raccoon = document.querySelector('.raccoon');
            let breatheInterval = setInterval(() => {
                raccoon.style.transform = 'scale(1.02)';
                setTimeout(() => {
                    raccoon.style.transform = 'scale(1)';
                }, 1000);
            }, 3000);

            // Interazione con il procione
            raccoon.addEventListener('click', function() {
                this.style.transform = 'scale(1.2) rotate(20deg)';
                setTimeout(() => {
                    this.style.transform = 'scale(1) rotate(0deg)';
                }, 300);
                
                // Mostra un messaggio carino
                const messages = [
                    'Woof! Credenziali sicure! 🔐',
                    'Il procione approva! ✨',
                    'Autenticazione protetta! 🛡️',
                    'Login sicuro garantito! 🦝'
                ];
                const randomMessage = messages[Math.floor(Math.random() * messages.length)];
                
                // Crea un tooltip temporaneo
                const tooltip = document.createElement('div');
                tooltip.textContent = randomMessage;
                tooltip.style.cssText = `
                    position: absolute;
                    top: -40px;
                    left: 50%;
                    transform: translateX(-50%);
                    background: rgba(0, 0, 0, 0.8);
                    color: white;
                    padding: 0.5rem 1rem;
                    border-radius: 20px;
                    font-size: 0.75rem;
                    white-space: nowrap;
                    pointer-events: none;
                    z-index: 1000;
                    animation: fadeIn 0.3s ease;
                `;
                
                this.appendChild(tooltip);
                setTimeout(() => {
                    if (tooltip.parentNode) {
                        tooltip.remove();
                    }
                }, 2000);
            });

            // Effetto focus sui campi di input
            const inputs = document.querySelectorAll('.form-input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentNode.style.transform = 'translateY(-2px)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentNode.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>