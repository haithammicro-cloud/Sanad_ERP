# دليل النشر المؤسسي في بيئة معزولة تماماً بلا إنترنت (Air-Gapped Deployment Guide)
## نظام سند المالي والمحاسبي — منظومة التقارير الموحدة (قرار 548 لسنة 1994)

---

### نظرة عامة
نظام سند المالي والتقارير الرقابية مصمم وفق معايير أمنية واكتوارية صارمة للعمل داخل شبكات داخلية معزولة تماماً (Air-Gapped) بدون أي اتصال بشبكة الإنترنت.
جميع الخطوط، الصور، القوالب، الترويسات، وحزم PHP/JS مدمجة ذاتياً ولا يُسمح بأي طلب لشبكة خارجية أو CDNs.

---

### المتطلبات المسبقة للخادم المعزول (Server Prerequisites)
قبل نقل حزمة النشر، يجب التأكد من توفر بيئة التشغيل التالية على الخادم الهدف:

1. **إصدار PHP:**
   - PHP 8.2 أو 8.3 (يوصى بـ PHP 8.3.30).
2. **الامتدادات الإلزامية (PHP Extensions):**
   - `mbstring` (لمعالجة المحارف العربية وتشكيل النصوص).
   - `gd` (لتصيير ومعالجة الصور والشعارات بمكتبة mPDF).
   - `bcmath` (لإجراء العمليات الحسابية والمالية بدقة تامة ومنع أخطاء الفاصلة العائمة).
   - `zip` (لتصدير تقارير Excel عبر Maatwebsite).
   - `xml` و `dom` (لمعالجة هياكل قوالب PDF وXML).
   - `pdo_mysql` (للاتصال بقاعدة بيانات MySQL).
   - `fileinfo` (للتحقق من امتدادات المرفقات والصور).
3. **أمر فحص الامتدادات على الخادم:**
   ```bash
   php -m | grep -E "mbstring|gd|bcmath|zip|xml|dom|pdo_mysql|fileinfo"
   ```
4. **حد الذاكرة (Memory Limit):**
   - يجب ألا يقل `memory_limit` في `php.ini` عن `512M` لضمان توليد التقارير المتشعبة ذات الجداول الطويلة:
     ```ini
     memory_limit = 512M
     max_execution_time = 120
     ```

---

### المرحلة الأولى: تجهيز حزمة النشر على جهاز التطوير المتصل (Online Staging)

تُنفذ هذه الخطوات حصرياً على جهاز التطوير المتصل بالإنترنت:

1. **تثبيت حزم PHP الإنتاجية مع تحسين محمل الفئات (Autoloader):**
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```
2. **بناء الأصول والواجهات البرمجية (Vite / NPM):**
   ```bash
   npm ci
   npm run build
   ```
3. **التحقق من اكتمال الخطوط العربية المحلية:**
   - التأكد من وجود ملفات الخطوط الثابتة (TTF) داخل المسار:
     - `storage/fonts/reports/Cairo-Regular.ttf`
     - `storage/fonts/reports/Cairo-Bold.ttf`
     - `storage/fonts/reports/Amiri-Regular.ttf`
     - `storage/fonts/reports/Amiri-Bold.ttf`
4. **تجميع الحزمة في ملف أرشيف واحد:**
   - ضغط ملفات المشروع بالكامل متضمنة مجلد `vendor/` و `public/build/` و `storage/fonts/reports/` في ملف أرشيف مضغوط `sanad_release_airgapped.zip` (أو `tar.gz`).
   - استبعاد: مجلدات `.git` والملفات المؤقتة `node_modules/` و `.env` المحلي وسجلات `storage/logs/*`.

---

### المرحلة الثانية: النشر والتشغيل على الخادم المعزول (Offline Target Server)

بعد نقل ملف الأرشيف إلى الخادم عبر وحدة تخزين داخلية آمنة (USB معتمد أو مشاركة شبكية محلية):

1. **فك ضغط الحزمة في مسار التطبيق:**
   ```bash
   unzip sanad_release_airgapped.zip -d /var/www/sanad/
   # أو في بيئة Laragon/Windows: فك الضغط في D:\laragon\www\Sanad5\
   ```
2. **ضبط ملف الإعدادات البيئية (`.env`):**
   - ضبط اتصال قاعدة البيانات وبيانات الصندوق:
     ```ini
     APP_ENV=production
     APP_DEBUG=false
     APP_URL=http://sanad.internal.lan

     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=sanad4
     DB_USERNAME=sanad_user
     DB_PASSWORD=SecurePasswordHere
     ```
3. **إنشاء مجلدات التخزين المؤقت وضبط صلاحيات الكتابة:**
   ```bash
   mkdir -p storage/app/mpdf-tmp
   mkdir -p storage/app/reports
   mkdir -p storage/fonts/reports
   mkdir -p storage/framework/cache
   mkdir -p storage/framework/sessions
   mkdir -p storage/framework/views
   mkdir -p storage/logs

   # في بيئة Linux:
   chmod -R 775 storage bootstrap/cache
   chown -R www-data:www-data storage bootstrap/cache
   ```
4. **تنفيذ الأوامر المحلية الحصرية (بدون إنترنت):**
   ```bash
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. **التحقق من جاهزية محرك التقارير:**
   - التأكد من قدرة النظام على الكتابة داخل `storage/app/mpdf-tmp`.
   - استخراج تقرير تجريبي للتأكد من اتصال الخطوط العربية وضبط الهوية البصرية.

---

### محاذير وإرشادات أمنية صارمة
- **حظر الموارد الخارجية:** محرك التقارير مزود بحارس برمجي صارم (`assertNoExternalResources`) يرفض تصيير أي تقرير يحتوي على روابط `http://` أو `https://` خارجية لمنع أي تسريب أو ثغرات أمنية.
- **حظر أوامر التثبيت على الخادم:** يُمنع تماماً تنفيذ `composer update` أو `composer install` أو `npm install` على الخادم المعزول، حيث يعتمد كلياً على الملفات المدمجة بالحزمة المعتمدة.
