# دليل التشغيل والتثبيت الشامل لنظام سند المالي (Sanad5)
## صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)

---

## فهرس الدليل
1. [المقدمة والمعمارية التقنية](#1-المقدمة-والمعمارية-التقنية)
2. [المتطلبات الأساسية وروابط التحميل الرسمية](#2-المتطلبات-الأساسية-وروابط-التحميل-الرسمية)
3. [دليل التثبيت والتشغيل لأول مرة على Windows](#3-دليل-التثبيت-والتشغيل-لأول-مرة-على-windows)
4. [دليل التثبيت والتشغيل على خوادم Linux (Ubuntu / Debian)](#4-دليل-التثبيت-والتشغيل-على-خوادم-linux-ubuntu--debian)
5. [معمارية الخادم والعميل: التشغيل عبر الشبكة الداخلية (LAN)](#5-معمارية-الخادم-والعميل-التشغيل-عبر-الشبكة-الداخلية-lan)
6. [التشغيل والربط عبر الإنترنت بين الفروع (WAN & Remote Access)](#6-التشغيل-والربط-عبر-الإنترنت-بين-الفروع-wan--remote-access)
7. [جدولة المهام والنسخ الاحتياطي والتعافي من الكوارث (Maintenance & Backup)](#7-جدولة-المهام-والنسخ-الاحتياطي-والتعافي-من-الكوارث-maintenance--backup)

---

## 1. المقدمة والمعمارية التقنية

نظام **سند 5 (Sanad5)** هو منظومة مالية واكتوارية ومحاسبية مغلقة ذات دفتر أستاذ عام غير قابل للحذف المادي (Immutable Double-Entry Ledger).
تم بناء النظام على المعايير التقنية التالية:
- **إطار العمل الخلفي:** Laravel 11 / 12 (PHP 8.3+)
- **قواعد البيانات:** MySQL 8.0+ أو MariaDB 10.6+ (مع دعم SQLite للاختبارات الآلية)
- **الواجهة الأمامية والأصول:** Bootstrap 5 RTL + Blade + Vite / NPM (Vanilla JS & Alpine)
- **المحرك الحسابي:** مكتبة `bcmath` للحسابات الاكتوارية عالية الدقة لمنع أخطاء الفاصلة العائمة (IEEE 754).

```
                      ┌─────────────────────────────────────────┐
                      │             أجهزة المستخدمين            │
                      │  (متصفحات الويب: Chrome, Edge, Firefox)  │
                      └────────────────────┬────────────────────┘
                                           │
                    [الشبكة الداخلية LAN / أو VPN مشفر / الإنترنت]
                                           │
                                           ▼
                      ┌─────────────────────────────────────────┐
                      │         خادم نظام سند (Server Host)      │
                      │  ┌───────────────────────────────────┐  │
                      │  │  خادم الويب (Nginx / Apache)       │  │
                      │  └─────────────────┬─────────────────┘  │
                      │                    │                    │
                      │  ┌─────────────────▼─────────────────┐  │
                      │  │  بيئة التشغيل (PHP 8.3 + FPM)      │  │
                      │  └─────────────────┬─────────────────┘  │
                      │                    │                    │
                      │  ┌─────────────────▼─────────────────┐  │
                      │  │  قاعدة البيانات (MySQL 8.0+)       │  │
                      │  └───────────────────────────────────┘  │
                      └─────────────────────────────────────────┘
```

---

## 2. المتطلبات الأساسية وروابط التحميل الرسمية

يجب تحميل كافة البرامج حصرياً من **مواقعها الرسمية المعتمدة** لضمان استقرار وأمان المنظومة وخلوها من أي برمجيات ضارة:

### أ. لغات وبيئات التشغيل ومديرو الحزم:
| الأداة / البرنامج | الإصدار الأدنى الموصى به | الغرض الوظيفي | رابط التحميل الرسمي |
|------------------|------------------------|---------------|-------------------|
| **PHP** | 8.3.x | لغة البرمجة الخلفية المشغلة للنظام | [تحميل PHP الرسمي (Windows)](https://windows.php.net/download/)<br>[الموقع الرسمي العام لـ PHP](https://www.php.net/downloads) |
| **Composer** | 2.7+ | مدير الحزم والمكتبات البرمجية لـ PHP | [تحميل Composer الرسمي](https://getcomposer.org/download/) |
| **Node.js & NPM** | LTS (v20 أو v22) | بناء وتجميع ملفات الواجهة والـ CSS/JS | [تحميل Node.js الرسمي](https://nodejs.org/en/download/) |
| **Git** | 2.40+ | إدارة الكود والنسخ المصدري والتحديثات | [تحميل Git الرسمي](https://git-scm.com/downloads) |

### ب. قواعد البيانات وخوادم الويب:
| البرنامج | الإصدار الموصى به | الغرض الوظيفي | رابط التحميل الرسمي |
|---------|-------------------|---------------|-------------------|
| **MySQL Community Server** | 8.0 أو 8.4 LTS | محرك قاعدة البيانات العلائقية والعمليات المالية | [تحميل MySQL الرسمي](https://dev.mysql.com/downloads/mysql/) |
| **MariaDB Server** (بديل معتمد) | 10.11+ LTS | محرك قاعدة بيانات مفتوح المصدر متوافق بالكامل | [تحميل MariaDB الرسمي](https://mariadb.org/download/) |
| **Laragon** (موصى به جداً على Windows) | 6.0+ Full | بيئة عمل WAMP متكاملة وسريعة فائقة الاستقرار | [تحميل Laragon الرسمي](https://laragon.org/download/) |
| **XAMPP** (بديل لـ Windows/Linux) | 8.3+ | حزمة خادم ويب Apache + MySQL + PHP | [تحميل XAMPP الرسمي](https://www.apachefriends.org/download.html) |

### ج. أدوات إدارة قواعد البيانات والشبكات الآمنة:
| الأداة | الغرض | رابط التحميل الرسمي |
|--------|-------|-------------------|
| **HeidiSQL** | إدارة وفحص واسترجاع قواعد بيانات MySQL بواجهة خفيفة | [تحميل HeidiSQL الرسمي](https://www.heidisql.com/download.php) |
| **DBeaver Community** | أداة احترافية شاملة لإدارة قواعد البيانات وتصدير البيانات | [تحميل DBeaver الرسمي](https://dbeaver.io/download/) |
| **Tailscale VPN** | ربط أجهزة الفروع بالخادم عبر نفق مشفر عسكرياً دون الحاجة لـ IP ثابت | [تحميل Tailscale الرسمي](https://tailscale.com/download) |

---

## 3. دليل التثبيت والتشغيل لأول مرة على Windows

### الخيار الأفضل والموصى به: استخدام بيئة Laragon
يوفر Laragon بيئة عمل معزولة وخفيفة تتيح تشغيل Apache/Nginx و PHP 8.3 و MySQL بنقرة واحدة، مع إدارة تلقائية للـ Virtual Hosts.

#### الخطوة 1: تثبيت البرامج الأساسية
1. قم بتحميل وتثبيت **Laragon Full (64-bit)** من [laragon.org](https://laragon.org/download/).
2. تأكد من أن إصدار PHP المضمن هو **8.3**؛ إذا كان أقل، قم بتحميل حزمة `PHP 8.3 VS16 x64 Thread Safe` من [windows.php.net](https://windows.php.net/download/) وفك ضغطها داخل المسار:
   `C:\laragon\bin\php\php-8.3.x`
   ثم اخترها بالضغط بزر الفأرة الأيمن داخل Laragon -> **PHP** -> **Version** -> اختر `8.3.x`.
3. قم بتحميل وتثبيت **Node.js LTS** من [nodejs.org](https://nodejs.org/en/download/) (تثبيت قياسي مع وضع علامة صح على إضافة `PATH`).
4. قم بتحميل وتثبيت **Composer** من [getcomposer.org](https://getcomposer.org/download/) (أثناء التثبيت اختر ملف `php.exe` الخاص بإصدار PHP 8.3 داخل Laragon).
5. قم بتثبيت **Git for Windows** من [git-scm.com](https://git-scm.com/downloads).

#### الخطوة 2: فحص وتفعيل امتدادات PHP الإلزامية
افتح ملف إعدادات PHP (`php.ini`) من خلال قائمة Laragon -> **PHP** -> **php.ini**، وتأكد من تفعيل الامتدادات التالية (إزالة علامة `;` من بداية السطر):
```ini
extension=bcmath      ; إلزامي للعمليات الحسابية والتقريب اللائحي
extension=curl
extension=fileinfo
extension=gd          ; إلزامي لشعارات الصندوق والهوية
extension=mbstring
extension=openssl
extension=pdo_mysql   ; إلزامي للاتصال بقاعدة البيانات
extension=pdo_sqlite  ; إلزامي للاختبارات الآلية
extension=sqlite3
extension=zip
```
ثم احفظ الملف وأعد تشغيل خدمات Laragon بالضغط على **Stop** ثم **Start All**.

#### الخطوة 3: وضع ملفات المشروع
انسخ مجلد المشروع `Sanad5` داخل مسار الجذر في Laragon:
`C:\laragon\www\Sanad5` أو `D:\laragon\www\Sanad5`.

#### الخطوة 4: ضبط ملف الإعدادات البيئية (`.env`)
1. داخل مجلد المشروع، أنشئ نسخة من ملف `.env.example` وسمّها `.env`:
   ```bash
   copy .env.example .env
   ```
2. افتح ملف `.env` واضبط إعدادات الاتصال بقاعدة البيانات:
   ```ini
   APP_NAME="صندوق سند المالي"
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=http://sanad5.test

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sanad4
   DB_USERNAME=root
   DB_PASSWORD=
   ```

#### الخطوة 5: إنشاء قاعدة البيانات وتوليد المفاتيح
افتح موجه أوامر Laragon (بالضغط على زر **Terminal** في واجهة Laragon) ونفذ الأوامر التالية بالترتيب:

```bash
# 1. تثبيت مكتبات وحزم PHP (في حال لم تكن مثبتة)
composer install --no-dev --optimize-autoloader

# 2. تثبيت مكتبات الواجهة وتجميع ملفات الـ Assets
npm install
npm run build

# 3. إنشاء قاعدة البيانات عبر MySQL CLI
mysql -u root -e "CREATE DATABASE IF NOT EXISTS sanad4 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. توليد مفتاح التشفير الفريد للتطبيق
php artisan key:generate

# 5. تشغيل الهجرات لبناء هيكل الجداول
php artisan migrate --force

# 6. استعادة كافة الإعدادات واللوائح والنسب المعتمدة بنسبة 100%
php artisan fund:restore-settings

# 7. ربط مجلد التخزين العام للمرفقات والشعارات
php artisan storage:link

# 8. تحسين وضغط الكاش لسرعة استجابة فائقة
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

الآن افتح المتصفح على الرابط: `http://sanad5.test` أو `http://localhost/Sanad5/public`، وستفتح معك شاشة تسجيل الدخول مباشرة!

---

## 4. دليل التثبيت والتشغيل على خوادم Linux (Ubuntu / Debian)

في بيئات الخوادم المؤسسية (Enterprise Dedicated Server أو VPS)، يوصى بتشغيل النظام على توزيعة **Ubuntu 22.04 LTS** أو **Ubuntu 24.04 LTS** مع خادم الويب **Nginx** و **PHP 8.3-FPM**.

### الخطوة 1: تحديث حزم الخادم
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y curl wget git unzip zip software-properties-common ufw
```

### الخطوة 2: تثبيت PHP 8.3 والامتدادات الإلزامية
```bash
# إضافة مستودع PHP الرسمي المعتمد (Ondřej Surý PPA)
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

# تثبيت PHP 8.3 و FPM وكافة الامتدادات المطلوبة
sudo apt install -y php8.3-fpm php8.3-cli php8.3-common php8.3-mysql \
php8.3-bcmath php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip \
php8.3-gd php8.3-sqlite3 php8.3-intl
```

### الخطوة 3: تثبيت Composer و Node.js
```bash
# تثبيت Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer

# تثبيت Node.js v20 LTS
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
```

### الخطوة 4: تثبيت وإعداد خادم قواعد البيانات MySQL
```bash
sudo apt install -y mysql-server
sudo systemctl enable --now mysql

# تأمين الخادم وإنشاء قاعدة البيانات والمستخدم المخصص
sudo mysql -e "CREATE DATABASE IF NOT EXISTS sanad4 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER IF NOT EXISTS 'sanad_user'@'localhost' IDENTIFIED BY 'StrongP@ssw0rd2026!';"
sudo mysql -e "GRANT ALL PRIVILEGES ON sanad4.* TO 'sanad_user'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"
```

### الخطوة 5: نشر ملفات المشروع وضبط الصلاحيات
```bash
# استنساخ أو نقل مجلد المشروع إلى مسار الويب
sudo mkdir -p /var/www/sanad5
sudo chown -R $USER:$USER /var/www/sanad5

# انتقل لمجلد المشروع
cd /var/www/sanad5

# اضبط ملف .env ببيانات قاعدة البيانات
cp .env.example .env
nano .env

# تثبيت التبعيات وتوليد المفتاح
composer install --no-dev --optimize-autoloader
npm install && npm run build
php artisan key:generate
php artisan migrate --force
php artisan fund:restore-settings
php artisan storage:link

# تحسين الكاش
php artisan config:cache
php artisan route:cache
php artisan view:cache

# منح الصلاحيات الصحيحة لمستخدم الويب (www-data)
sudo chown -R www-data:www-data /var/www/sanad5/storage /var/www/sanad5/bootstrap/cache
sudo chmod -R 775 /var/www/sanad5/storage /var/www/sanad5/bootstrap/cache
```

### الخطوة 6: إعداد خادم الويب Nginx
ثبّت Nginx:
```bash
sudo apt install -y nginx
sudo systemctl enable --now nginx
```

أنشئ ملف التكوين: `sudo nano /etc/nginx/sites-available/sanad5`:
```nginx
server {
    listen 80;
    server_name sanad.yourdomain.gov.eg 192.168.1.100;
    root /var/www/sanad5/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

قم بتفعيل الموقع وفحص التكوين:
```bash
sudo ln -s /etc/nginx/sites-available/sanad5 /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

---

## 5. معمارية الخادم والعميل: التشغيل عبر الشبكة الداخلية (LAN)

تتيح هذه المعمارية تخصيص جهاز في الإدارة ليعمل كـ **خادم رئيسي (Server Host)** يحمل قاعدة البيانات والتطبيق، بينما يقوم باقي المحاسبين والموظفين بفتح البرنامج من أجهزتهم عبر متصفح الويب (Chrome / Edge / Firefox) دون الحاجة لتثبيت أي برامج على أجهزتهم الشخصية.

```
                           ┌─────────────────────────┐
                           │   راوتر الشبكة الداخلية  │
                           │       Router / Switch   │
                           └────────────┬────────────┘
                                        │
           ┌────────────────────────────┼────────────────────────────┐
           │                            │                            │
           ▼                            ▼                            ▼
┌──────────────────────┐     ┌──────────────────────┐     ┌──────────────────────┐
│  الخادم الرئيسي      │     │  جهاز المحاسب (1)    │     │  جهاز المراجع (2)    │
│  IP: 192.168.1.100   │     │  IP: 192.168.1.101   │     │  IP: 192.168.1.102   │
│  (Sanad Host Server) │     │  المتصفح:            │     │  المتصفح:            │
│                      │     │  http://192.168.1.100│     │  http://192.168.1.100│
└──────────────────────┘     └──────────────────────┘     └──────────────────────┘
```

### الخطوة 1: تثبيت عنوان IP ثابت للجهاز الخادم (Static IP)
يجب ألا يتغير عنوان IP الخاص بالجهاز الخادم عند إعادة تشغيل الراوتر:
- **في Windows:**
  1. افتح `Control Panel` -> `Network and Sharing Center` -> `Change adapter settings`.
  2. اضغط بزر الفأرة الأيمن على كارت الشبكة (`Ethernet` أو `Wi-Fi`) واختر `Properties`.
  3. اختر `Internet Protocol Version 4 (TCP/IPv4)` ثم `Properties`.
  4. اختر `Use the following IP address` واضبط:
     - **IP address:** `192.168.1.100` (مثال بحسب نطاق شبكتك).
     - **Subnet mask:** `255.255.255.0`
     - **Default gateway:** `192.168.1.1` (عنوان الراوتر).
     - **DNS servers:** `8.8.8.8` و `1.1.1.1`.

### الخطوة 2: فتح المنفذ في جدار حماية ويندوز (Windows Defender Firewall)
لكي تسمح للأجهزة الأخرى بالوصول إلى الخادم:
1. افتح **Windows Defender Firewall with Advanced Security**.
2. اضغط على **Inbound Rules** من القائمة اليسرى، ثم **New Rule** من اليمين.
3. اختر **Port** ثم اضغط **Next**.
4. حدد **TCP** واكتب في خانة **Specific local ports**: `80, 443, 8000`.
5. اختر **Allow the connection** ثم **Next**.
6. اترك كل الخيارات مفعلة (Domain, Private, Public) واضغط **Next**.
7. سمّ القاعدة: `Sanad System Port 80` ثم اضغط **Finish**.

### الخطوة 3: إتاحة البث على كافة عناوين الشبكة
* **إذا كنت تستخدم Laragon:**
  Laragon يقوم تلقائياً بتهيئة خادم Apache/Nginx للبث على الشبكة. تأكد فقط أن ملف `C:\laragon\etc\apache2\httpd.conf` يحتوي على:
  ```apache
  Listen 80
  ```
* **إذا كنت تستخدم أمر التشغيل المباشر السريع (Artisan):**
  يمكن تشغيل التطبيق ليقبل الاتصال من أي جهاز بالشبكة عبر الأمر:
  ```bash
  php artisan serve --host=0.0.0.0 --port=80
  ```

### الخطوة 4: دخول المستخدمين من أجهزتهم
من أي جهاز كمبيوتر متصل بنفس الراوتر أو السويتش:
افتح متصفح الويب واكتب في شريط العنوان:
```
http://192.168.1.100
```
(أو `http://192.168.1.100:8000` بحسب المنفذ المستخدم).

> **💡 نصيحة احترافية (اسم خادم محلي بدون أرقام IP):**
> يمكنك تعيين اسم نطاق محلي ودود (مثل `http://sanad-server`) من خلال إضافة السطر التالي في ملف `hosts` على أجهزة العملاء:
> `C:\Windows\System32\drivers\etc\hosts`:
> ```
> 192.168.1.100    sanad-server
> ```
> ليتمكن الموظف من كتابة `http://sanad-server` مباشرة في المتصفح!

---

## 6. التشغيل والربط عبر الإنترنت بين الفروع (WAN & Remote Access)

لتمكين مسؤولي الصندوق والفروع الخارجية والمراجعين من الدخول على المنظومة من خارج مقر الهيئة:

### الخيار الأول (الموصى به مؤسسياً والأعلى أماناً): شبكة افتراضية مشفرة (Tailscale Mesh VPN)
هذا الحل هو الأنسب والأكثر أماناً لصناديق التأمين والبنوك؛ لأنه:
1. **لا يتطلب IP عام ثابت (No Static Public IP required).**
2. **لا يتطلب فتح أي منافذ بالراوتر (No Port Forwarding)، مما يحمي الخادم من هجمات القراصنة.**
3. **تشفير عسكري من طرف إلى طرف (End-to-End Encryption بتقنية WireGuard).**

#### خطوات الإعداد في 3 دقائق:
1. سجّل حساباً مجانياً على [tailscale.com](https://tailscale.com).
2. حمّل وثبّت تطبيق **Tailscale** على جهاز الخادم من [tailscale.com/download](https://tailscale.com/download) وسجل الدخول.
3. سيمنح Tailscale الخادم عنوان IP خاصاً مشفراً (مثلاً: `100.80.90.100`).
4. حمّل تطبيق Tailscale على أجهزة الموظفين أو الهواتف أو اللابتوب خارج المقر وسجل الدخول بنفس الحساب.
5. الآن، بمجرد أن يفتح الموظف المتصفح ويكتب:
   ```
   http://100.80.90.100
   ```
   سيتصل بنظام سند المالي بأمان تام كما لو كان يجلس بجانب الخادم داخل مقر الصندوق!

---

### الخيار الثاني: الاستضافة السحابية الكاملة (Cloud VPS)
إذا كان الصندوق يمتلك خادماً افتراضياً سحابياً (مثل DigitalOcean, Hetzner, AWS, أو استضافة حكومية مخصصة):
1. قم بتطبيق نفس خطوات قسم [4. دليل التثبيت على Linux](#4-دليل-التثبيت-والتشغيل-على-خوادم-linux-ubuntu--debian).
2. اربط اسم النطاق الرسمي الخاص بالصندوق (مثلاً: `sanad.roads.gov.eg`) بعنوان الـ IP العام للخادم عبر سجلات DNS A-Record.
3. استخرج شهادة أمان وتشفير **SSL مجانية** ليعمل الموقع ببروتوكول `https://` المشفر:
   ```bash
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d sanad.roads.gov.eg
   ```
   سيقوم Certbot بضبط التشفير والتجديد التلقائي للشهادة دون أي تدخل يدوي.

---

## 7. جدولة المهام والنسخ الاحتياطي والتعافي من الكوارث (Maintenance & Backup)

### أ. تفعيل المهام المجدولة (Laravel Scheduler)
يحتوي النظام على مهام دورية (فحص مدد الإجازات، احتساب الفوائد التلقائية، أرشفة الجلسات):
* **على Windows (عبر Task Scheduler):**
  أنشئ مهمة تنفذ الأمر التالي كل دقيقة:
  `php D:\laragon\www\Sanad5\artisan schedule:run`
* **على Linux (عبر Crontab):**
  افتح كرون: `sudo crontab -e -u www-data` وأضف السطر التالي:
  ```cron
  * * * * * cd /var/www/sanad5 && php artisan schedule:run >> /dev/null 2>&1
  ```

### ب. خطة النسخ الاحتياطي اليومي والتحقق الجنائي (Automated Backups & Verification)
تلتزم إدارة المنظومة بمبدأ حفظ نسخ احتياطية دورية معتمدة:
1. **النسخ اليدوي الفوري:** من شاشة الإعدادات -> النسخ الاحتياطي -> اضغط **«إنشاء نسخة احتياطية الآن»** (يولد ملف Dump ومعه بصمة SHA-256).
2. **النسخ الاحتياطي التلقائي عبر سطر الأوامر:**
   ```bash
   # إنشاء ملف Dump مؤرخ لقاعدة البيانات مع البصمة الرقمية وأرشيف المرفقات
   php artisan sanad:backup-database --keep=30 --include-files
   ```
3. **فحص التحقق من قابلية الاستعادة (Disaster Recovery Verification):**
   ```bash
   # التحقق من سلامة البصمة وبنية ملف النسخة الاحتياطية
   php artisan sanad:verify-backup
   ```

### ج. أداة الاسترجاع الذري الفوري للإعدادات واللوائح
في حال حدوث أي خطأ في ضبط الإعدادات أو الرغبة في العودة لحالة الثوابت المعتمدة:
- **من سطر الأوامر:**
  ```bash
  php artisan fund:restore-settings
  ```

---

## 8. استعادة الحسابات وإدارة الطوارئ السيادية (Emergency Account Recovery & Master PIN)

لضمان عدم توقف العمل عند نسيان كلمات المرور مع منع أي اختراق من داخل الخادم:

### أ. إعادة تعيين كلمات مرور الموظفين (المحاسبين والمراجعين)
- من واجهة الويب عبر حساب المشرف: **الإعدادات العامة** -> **إدارة المستخدمين والصلاحيات** (`/settings/users`).
- النقر على زر **«كلمة المرور»** أمام الموظف وتعيين كلمة المرور الجديدة.
- **تأكيد الأمان:** تظل كافة أدوار وصلاحيات الموظف محفوظة بنسبة 100% دون أي مساس.

### ب. أداة استعادة حساب المشرف العام المحمية برمز الأمان الرئيسي (Master Security PIN)
في حال فقدان المشرف العام لحسابه، تم تزويد النظام بطبقة أمان سيادية تمنع أي شخص أو فني من تغيير كلمة المرور إلا بحيازة **رمز الأمان الرئيسي للصندوق (Master PIN)**:
1. **تشغيل أداة الطوارئ:**
   - بنقرة واحدة على ملف: `reset_admin_password.bat`
   - أو عبر سطر الأوامر:
     ```bash
     php artisan sanad:reset-password --make-admin
     ```
2. **المصادقة الأمنية العليا (Master Security PIN):**
   - سيطالب النظام بإدخال رمز الأمان الرئيسي للصندوق:
     ```text
     أدخل رمز الأمان الرئيسي للصندوق (Master Security PIN): [........]
     ```
   - يتم ضبط رمز الأمان في ملف الإعدادات (`.env`): `SANAD_EMERGENCY_PIN=YourStrongSecretPin!`.
   - يُلزم النظام بضبط رمز معقد وخاص بإدارة الصندوق وتمنع أداة الطوارئ في بيئة الإنتاج استخدام الرمز الافتراضي (5481994) أو أي رمز يقل عن 8 خانات.
3. **الحماية الجنائية:**
   - في حال إدخال رمز خاطئ، تُغلق الأداة فوراً وتُسجل محاولة الاختراق في جدول `audit_logs` برمز خطأ `403`.
   - عند إدخال الرمز الصحيح، يتيح النظام اختيار الحساب وتحديث كلمة المرور ومنح صلاحية `super_admin` وتوثيق العملية في سجل التدقيق.

---

## 9. حزمة التثبيت التنفيذية لنظام ويندوز (Windows Exe Package & Installer)

تم تجهيز نظام سند المالي بحزمة تثبيت ذاتية تنفيذية (`.exe`) متكاملة تحمي ملفات النظام، وتوفر تجربة تشغيل مكتبية راقية:

### أ. ملف التثبيت المستقل (`Sanad5_Setup.exe`)
- **المسار:** `dist/Sanad5_Setup.exe` (حجم الحزمة حوالي 44 ميجابايت).
- **آلية العمل:**
  1. يقوم المعالج بفك وتثبيت كافة ملفات النظام في المسار المعتمد `C:\Sanad5` (أو أي مسار يختاره المستخدم).
  2. ينشئ اختصاراً رسمياً على **سطح المكتب (Desktop)** وفي **قائمة ابدأ (Start Menu)** باسم: **نظام سند المالي**.
  3. يقوم بتشغيل المشغل التنفيذي `Sanad5.exe` تلقائياً فور انتهاء التثبيت.

### ب. المشغل المكتبي لنظام سند (`Sanad5.exe`)
- تطبيق مكتبي أصلي (C# .NET) يعمل في صمت تام دون فتح أي شاشات سوداء (Console).
- **الوظائف:**
  - فحص الخادم وتشغيله في الخلفية على المنفذ `8000`.
  - استكشاف عنوان الآي بي الداخلي للجهاز في الشبكة المحلية (Local LAN IP).
  - فتح المتصفح تلقائياً على الرابط المحلي: `http://localhost:8000`.
  - الاستقرار في شريط المهام بجوار الساعة (System Tray) مع قائمة أوامر سريعة:
    - 🌐 **فتح نظام سند المالي**: لفتح واجهة النظام في المتصفح في أي وقت.
    - 📋 **نسخ رابط الشبكة للأجهزة الأخرى**: ينسخ فوراً رابط الدخول لأجهزة الموظفين في الحافظة (مثل: `http://192.168.1.15:8000`).
    - 🔐 **استعادة كلمة المرور والطوارئ**: فتح أداة الطوارئ المحمية فوراً.
    - 🔄 **إعادة تشغيل الخادم**: لإنعاش الخادم في حال الحاجة.
    - ❌ **إيقاف الخادم والخروج**: إغلاق النظام والخادم الخلفي بأمان تام.

### ج. أداة التحديثات التراكمية المباشرة (`SanadUpdater.exe`)
عند صدور أي تحديث أو إصلاحات برمجية مستقبلية، يتم تطبيقها دون الحاجة لإعادة التثبيت ودون المساس بالبيانات:
1. انقر نقراً مزدوجاً على `SanadUpdater.exe` واختر ملف التحديث (`update.zip`).
2. تقوم الأداة بإيقاف الخادم مؤقتاً، وتطبيق الملفات المحدثة **مع الحماية التامة والتجاوز الحصري** لكل من:
   - ملف الإعدادات والربط `.env`.
   - مجلد المستندات والملفات المرفوعة `storage/`.
   - قاعدة البيانات `database/`.
3. تقوم الأداة بتشغيل أوامر ترقية الجداول (`php artisan migrate --force`) وتحديث الذاكرة المؤقتة، وإعادة تشغيل النظام بنجاح.

### د. أداة إعادة بناء الحزمة بنقرة واحدة (`build_sanad_exe.bat`)
في حال قيام المطور بأي تعديل برمجي ورغبته في توليد ملف `Sanad5_Setup.exe` جديد:
- النقر المزدوج على ملف: `build_sanad_exe.bat` في المجلد الرئيسي للمشروع، وسيقوم بتجميع الأكواد وضغط الملفات وتوليد ملف التثبيت الجديد في مجلد `dist/` خلال 30 ثانية.

---

> **توثيق واعتماد:**
> تم إعداد هذا الدليل الفني ليتوافق مع اشتراطات الهيئة العامة للرقابة المالية (FRA) والجهاز المركزي للمحاسبات وقواعد التدقيق الجنائي المالي المنصوص عليها في دستور إدارة النظام (`AGENTS.md`).
