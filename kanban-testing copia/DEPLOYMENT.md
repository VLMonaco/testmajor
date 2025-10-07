# 🚀 Guida Deployment VPS - Kanban Testing Platform

## 📋 Prerequisiti

- **VPS con Ubuntu 20.04/22.04** (consigliati: DigitalOcean, Vultr, Linode)
- **Dominio** puntato al tuo VPS
- **Accesso SSH** al server
- **Minimo 1GB RAM** e 1 CPU core

## 🛒 **Consiglio Providers VPS:**

### 🥇 **DigitalOcean** (Raccomandato)
- **Basic Droplet**: $6/mese (1GB RAM, 1 CPU, 25GB SSD)
- **URL**: https://digitalocean.com
- **Pro**: Semplice da usare, buona documentazione

### 🥈 **Vultr**
- **Regular Performance**: $6/mese (1GB RAM, 1 CPU, 25GB SSD)
- **URL**: https://vultr.com
- **Pro**: Ottima performance, tanti datacenter

### 🥉 **Linode (Akamai)**
- **Nanode**: $5/mese (1GB RAM, 1 CPU, 25GB SSD)
- **URL**: https://linode.com
- **Pro**: Affidabile, support eccellente

## 🚀 **Deployment Step-by-Step**

### **Step 1: Preparazione Server**

1. **Connettiti al tuo VPS via SSH:**
```bash
ssh root@your-server-ip
```

2. **Carica e esegui lo script di installazione:**
```bash
# Carica install.sh sul server e rendilo eseguibile
chmod +x install.sh
./install.sh
```

### **Step 2: Configurazione Dominio**

1. **Punta il tuo dominio al VPS:**
   - Vai nel pannello DNS del tuo provider di dominio
   - Aggiungi record A: `@` e `www` → IP del tuo VPS
   - Aspetta propagazione DNS (5-30 minuti)

### **Step 3: Upload Applicazione**

1. **Carica i file dell'applicazione:**
```bash
# Da locale, carica i file via rsync o scp
rsync -avz --exclude='node_modules' ./ root@your-server-ip:/var/www/kanban-testing/
```

2. **Oppure usa Git (raccomandato):**
```bash
# Sul server
cd /var/www/
sudo git clone https://github.com/your-username/kanban-testing.git
sudo chown -R www-data:www-data kanban-testing
```

### **Step 4: Configurazione Nginx**

1. **Crea il file di configurazione Nginx:**
```bash
sudo cp /var/www/kanban-testing/deploy/nginx.conf /etc/nginx/sites-available/kanban-testing

# Sostituisci "your-domain.com" con il tuo dominio
sudo sed -i 's/your-domain.com/tuodominio.com/g' /etc/nginx/sites-available/kanban-testing

# Abilita il sito
sudo ln -s /etc/nginx/sites-available/kanban-testing /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default

# Testa la configurazione
sudo nginx -t

# Ricarica Nginx
sudo systemctl reload nginx
```

### **Step 5: Configurazione Database**

1. **Setup MySQL:**
```bash
sudo mysql_secure_installation

# Crea database e utente
sudo mysql -u root -p

# Nel prompt MySQL:
CREATE DATABASE kanban_testing_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kanban_user'@'localhost' IDENTIFIED BY 'your-secure-password';
GRANT ALL PRIVILEGES ON kanban_testing_prod.* TO 'kanban_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

2. **Configura l'ambiente:**
```bash
cd /var/www/kanban-testing
sudo cp .env.production .env

# Modifica il file .env con i tuoi dati
sudo nano .env
```

3. **Inizializza il database:**
```bash
sudo -u www-data php setup_database.php
```

### **Step 6: Setup SSL Certificate**

```bash
# Installa certificato SSL gratuito con Let's Encrypt
sudo certbot --nginx -d tuodominio.com -d www.tuodominio.com

# Configura rinnovo automatico
sudo systemctl enable certbot.timer
```

### **Step 7: Permessi e Sicurezza**

```bash
# Imposta permessi corretti
sudo chown -R www-data:www-data /var/www/kanban-testing
sudo chmod -R 755 /var/www/kanban-testing
sudo chmod -R 777 /var/www/kanban-testing/logs
sudo chmod -R 777 /var/www/kanban-testing/uploads
sudo chmod 600 /var/www/kanban-testing/.env

# Crea directory logs se non esiste
sudo mkdir -p /var/www/kanban-testing/logs
sudo chown -R www-data:www-data /var/www/kanban-testing/logs
```

## 🔄 **Deploy Updates (Dopo le modifiche)**

1. **Upload modifiche:**
```bash
# Da locale
rsync -avz --exclude='logs/' --exclude='.env' ./ root@your-server-ip:/var/www/kanban-testing/
```

2. **Oppure usa lo script di deploy:**
```bash
# Sul server
cd /path/to/your/local/project
chmod +x deploy/deploy.sh
./deploy/deploy.sh
```

## 🔍 **Troubleshooting**

### **Problemi Comuni:**

1. **Nginx non si avvia:**
```bash
sudo nginx -t  # Controlla errori configurazione
sudo systemctl status nginx
```

2. **PHP non funziona:**
```bash
sudo systemctl status php8.2-fpm
sudo tail -f /var/log/nginx/error.log
```

3. **Database non si connette:**
```bash
sudo mysql -u kanban_user -p kanban_testing_prod
# Verifica credenziali in .env
```

4. **Permessi file:**
```bash
sudo chown -R www-data:www-data /var/www/kanban-testing
sudo chmod -R 755 /var/www/kanban-testing
```

## 📊 **Monitoraggio**

1. **Log Nginx:**
```bash
sudo tail -f /var/log/nginx/kanban-testing.access.log
sudo tail -f /var/log/nginx/kanban-testing.error.log
```

2. **Log PHP:**
```bash
sudo tail -f /var/log/php8.2-fpm.log
```

3. **Log Applicazione:**
```bash
sudo tail -f /var/www/kanban-testing/logs/security.log
```

## 🚨 **Backup**

```bash
# Script backup automatico
sudo crontab -e

# Aggiungi questa riga per backup giornaliero alle 2:00
0 2 * * * /usr/bin/mysqldump -u kanban_user -p'password' kanban_testing_prod > /var/backups/kanban_$(date +\%Y\%m\%d).sql
```

## 🎯 **URL Finali**

Dopo il deployment completo, la tua applicazione sarà disponibile a:
- **🌐 Sito principale**: https://tuodominio.com
- **🔐 Login**: https://tuodominio.com/auth/login
- **📊 Dashboard**: https://tuodominio.com/dashboard

## 💡 **Ottimizzazioni Opzionali**

1. **Redis per cache (opzionale):**
```bash
sudo apt install redis-server
sudo systemctl enable redis-server
```

2. **Monitoraggio con htop:**
```bash
sudo apt install htop
```

3. **Backup automatico su cloud:**
```bash
# Configura rclone per backup su Google Drive/Dropbox
curl https://rclone.org/install.sh | sudo bash
```

---

🎉 **La tua applicazione Kanban Testing Platform è ora online e sicura!**

Per supporto o problemi, controlla i log e consulta questa guida.