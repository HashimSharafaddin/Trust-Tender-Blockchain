# TrustTender - الدليل التقني الشامل

دليل عملي للمطورين، خصوصًا لمن يبدأون مع PHP وLaravel، لفهم منصة المناقصات المدمجة مع البلوك تشين والمساهمة في تطويرها.

---

## فهرس المحتويات

1. نظرة عامة على المشروع وهيكله
2. إعداد البيئة والتثبيت
3. تدفق الطلبات في Laravel بنمط MVC
4. إدارة البيانات باستخدام Eloquent ORM
5. تكامل البلوك تشين
6. التشفير والأمان
7. الواجهة الأمامية ودور JavaScript
8. تكامل Web3
9. مخططات تدفق المشروع
10. مرجع سريع

---

## 1. نظرة عامة على المشروع وهيكله

### ما هو TrustTender؟

TrustTender منصة مناقصات وعطاءات مبنية على Laravel ومتكاملة مع البلوك تشين، وتسمح بـ:

- العملاء بإنشاء المناقصات وتحديد الشروط
- المقاولين بتقديم العروض
- الإدارة بالإشراف على المنصة والمستخدمين
- العقد الذكي بضمان الشفافية وعدم التلاعب في اختيار الفائز

الفكرة الأساسية هي استخدام البلوك تشين لتوثيق العمليات الحساسة مثل إنشاء المشروع، إرسال العروض، التقييم الفني، واختيار الفائز.

### هيكل المشروع

```text
project/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   ├── Client/
│   │   │   └── Contractor/
│   │   └── Middleware/
│   ├── Models/
│   ├── Services/
│   ├── Helpers/
│   └── View/Components/
├── routes/
│   └── web.php
├── resources/
│   ├── views/
│   ├── js/
│   └── css/
├── database/
│   ├── migrations/
│   └── seeders/
├── config/
├── scripts/
│   └── blockchain/
├── storage/
│   └── app/blockchain/
├── contract.sol
└── .env
```

### أهم النماذج

| النموذج | الوظيفة |
|---|---|
| `Client` | العميل الذي ينشئ المشروع |
| `Contractor` | المقاول الذي يقدّم العرض |
| `Admin` | مدير المنصة |
| `Project` | المناقصة أو المشروع |
| `Bid` | العرض المرتبط بمشروع |
| `Notification` | الإشعارات |
| `ArchivedDocument` | الملفات والمرفقات |

---

## 2. إعداد البيئة والتثبيت

### المتطلبات الأساسية

- PHP 8.2 أو أحدث
- Composer
- Node.js 18 أو أحدث مع npm
- MySQL أو MariaDB
- Git

### خطوات التثبيت

#### 1. الانتقال إلى مجلد المشروع

```bash
cd C:\laragon\www\Trust-Tender-Blockchain\project
```

#### 2. تثبيت حزم PHP

```bash
composer install
```

#### 3. تثبيت حزم JavaScript

```bash
npm install
```

#### 4. إعداد ملف البيئة

```bash
cp .env.example .env
```

ثم حدّث القيم داخل `.env` حسب بيئتك:

```env
APP_NAME=TrustTender
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=blockchain_bedding_db
DB_USERNAME=root
DB_PASSWORD=

APP_TIMEZONE=Asia/Riyadh

BLOCKCHAIN_ENABLED=true
BLOCKCHAIN_NETWORK=amoy
BLOCKCHAIN_CHAIN_ID=80002
BLOCKCHAIN_RPC_URL=https://rpc-amoy.polygon.technology
BLOCKCHAIN_CONTRACT_ADDRESS=your_contract_address
BLOCKCHAIN_ADMIN_PRIVATE_KEY=your_private_key_here
```

#### 5. توليد مفتاح التطبيق

```bash
php artisan key:generate
```

#### 6. تشغيل الـ Migrations

```bash
php artisan migrate
```

#### 7. ربط التخزين

```bash
php artisan storage:link
```

#### 8. تشغيل الواجهة الأمامية

للبناء النهائي:

```bash
npm run build
```

أثناء التطوير:

```bash
npm run dev
```

#### 9. تشغيل التطبيق

```bash
php artisan serve
```

### ملاحظة خاصة بـ Laragon

إذا كنت تستخدم Laragon على ويندوز:

1. ضع المشروع داخل `C:\laragon\www\`
2. فعّل Apache/Nginx وMySQL
3. استخدم دومين محلي أو شغّل `php artisan serve`

---

## 3. تدفق الطلبات في Laravel بنمط MVC

Laravel يعتمد على نمط **Model - View - Controller**.

التدفق العام:

```text
Request -> Route -> Middleware -> Controller -> Model/Service -> View/JSON Response
```

### مثال: إنشاء مشروع

#### الخطوة 1: المسار `routes/web.php`

```php
Route::group(['prefix' => 'client', 'as' => 'client.'], function () {
    Route::middleware(['auth.client', 'verify.client'])->group(function () {
        Route::group(['prefix' => 'projects', 'as' => 'projects.'], function () {
            Route::get('/create', [ClientProjectController::class, 'create'])->name('create');
            Route::post('/prepare', [ClientProjectController::class, 'prepareProject'])->name('prepare');
            Route::post('/store', [ClientProjectController::class, 'store'])->name('store');
        });
    });
});
```

#### الخطوة 2: الـ Middleware

وظيفته التأكد من:

- أن المستخدم مسجّل دخولًا
- أن حسابه موثّق إذا كانت الصفحة تتطلب ذلك

مثال:

```php
if (!Auth::guard('client')->check()) {
    return redirect()->route('welcome');
}
```

#### الخطوة 3: الـ Controller

الكنترولر يستقبل الطلب، ينفذ التحقق، ويتعامل مع النماذج والخدمات.

عند إنشاء مشروع عادة يوجد مرحلتان:

1. `prepareProject`
   - يتحقق من البيانات
   - يحسب الموعد النهائي
   - يحجز `project_id`
   - يجهز بيانات التوقيع على البلوك تشين

2. `store`
   - يستقبل `transaction_hash`
   - يحفظ المشروع بعد نجاح التوقيع

#### الخطوة 4: الـ Blade View

واجهة إنشاء المشروع موجودة ضمن:

[`resources/views/client-views/pages/projects/create.blade.php`](resources/views/client-views/pages/projects/create.blade.php)

وتستخدم:

- Blade لعرض الصفحة
- Alpine.js لإدارة التفاعل
- Web3Service لتنفيذ التوقيع عبر المحفظة

---

## 4. إدارة البيانات باستخدام Eloquent ORM

Eloquent هو ORM الخاص بـ Laravel، ويحوّل الجداول إلى كائنات PHP.

### مثال: نموذج المشروع

```php
class Project extends Model
{
    protected $fillable = [
        'title',
        'description',
        'deadline',
        'conditions',
        'min_amount',
        'max_amount',
        'client_id',
        'status',
        'on_chain_id',
        'transaction_hash',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'status' => 'integer',
        ];
    }
}
```

### عمليات شائعة

#### إنشاء سجل

```php
$project = new Project();
$project->title = 'مشروع جديد';
$project->client_id = $client->id;
$project->save();
```

#### قراءة سجل

```php
$project = Project::find($id);
$project = Project::findOrFail($id);
```

#### تحديث سجل

```php
$project->update([
    'status' => Project::STATUS_COMPLETED,
]);
```

#### العلاقات

```php
public function client()
{
    return $this->belongsTo(Client::class, 'client_id');
}

public function bids()
{
    return $this->hasMany(Bid::class, 'project_id');
}
```

#### التحميل المسبق

```php
$projects = Project::with(['client', 'bids'])->get();
```

---

## 5. تكامل البلوك تشين

### الفكرة المعمارية

التكامل هنا لا يتم فقط من PHP، بل عبر عدة طبقات:

1. Laravel يجهز البيانات
2. JavaScript في المتصفح يربط مع المحفظة
3. `ethers.js` ينفذ المعاملات
4. سكربتات Node.js تدعم بعض العمليات الخلفية
5. العقد الذكي ينفذ المنطق غير القابل للتلاعب

### الملفات الأساسية

- [`config/blockchain.php`](config/blockchain.php)
- [`app/Services/BlockchainService.php`](app/Services/BlockchainService.php)
- [`resources/js/Web3Service.js`](resources/js/Web3Service.js)
- [`scripts/blockchain/`](scripts/blockchain)
- [`storage/app/blockchain/TrustTender.abi.json`](storage/app/blockchain/TrustTender.abi.json)
- [`contract.sol`](contract.sol)

### الوظائف الأساسية للعقد

من أهم الدوال:

- `createProject`
- `submitBid`
- `updateTechnicalEvaluation`
- `openProject`
- `selectWinner`
- `openProjectAndSelectWinner`

### منطق سير إنشاء المشروع

1. المستخدم يملأ النموذج
2. الخادم ينفذ `prepareProject`
3. الواجهة تحسب `projectInfoHash`
4. المحفظة توقّع `createProject`
5. يتم إرسال `transaction_hash` إلى `store`
6. يتم حفظ المشروع محليًا بعد نجاح التوقيع

---

## 6. التشفير والأمان

### خدمة التشفير

خدمة التشفير موجودة غالبًا في:

- [`app/Services/CryptoService.php`](app/Services/CryptoService.php)

وتستخدم لفصل ملف العرض عن شكله الأصلي قبل حفظه أو مشاركته.

### الفكرة العامة

عند إرسال عرض:

1. يقرأ النظام الملف
2. يولد مفتاحًا متماثلًا
3. يشفّر الملف
4. قد يشفّر المفتاح نفسه بمفتاح عام خاص بالعميل
5. يتم حفظ المحتوى المشفر
6. يُحسب hash للمحتوى بغرض التحقق على البلوك تشين

### Middleware الأمني

هناك طبقتان أساسيتان:

- التحقق من الهوية
- التحقق من أن المستخدم موثق

مثال:

```php
if ($client && !$client->is_verified) {
    Auth::guard('client')->logout();
    return redirect()->route('client.login')
        ->with('error', 'Your account is pending verification.');
}
```

### تشفير كلمات المرور

Laravel يدعم hashing بشكل افتراضي:

```php
Hash::make($validated['password']);
Hash::check($request->password, $user->password);
```

---

## 7. الواجهة الأمامية ودور JavaScript

### الأدوات المستخدمة

- **Alpine.js** لإدارة التفاعل الخفيف
- **ethers.js** للتعامل مع المحفظة والبلوك تشين
- **Vite** لبناء ملفات الواجهة

### دور Alpine.js

يستخدم المشروع Alpine.js في:

- نماذج الإنشاء
- إدارة الحالات مثل:
  - `isPreparing`
  - `awaitingSigning`
  - `isSubmitting`
- إدارة القوائم المنسدلة
- إدارة الشروط الديناميكية

### مثال مبسط على مكون واجهة

```javascript
Alpine.data('walletConnect', () => ({
    connected: false,
    address: '',

    async connect() {
        if (!window.ethereum) {
            alert('Please install MetaMask wallet');
            return;
        }

        const accounts = await window.ethereum.request({
            method: 'eth_requestAccounts'
        });

        this.address = accounts[0];
        this.connected = true;
    }
}));
```

### نموذج إنشاء المشروع

الملف الرئيسي في الواجهة:

- [`resources/js/app.js`](resources/js/app.js)

هذا الملف يدير:

- تجهيز البيانات قبل التوقيع
- رفع المرفقات
- استدعاء `/prepare`
- طلب التوقيع من المحفظة
- إرسال `transaction_hash` إلى `/store`

---

## 8. تكامل Web3

### `Web3Service.js`

الملف:

- [`resources/js/Web3Service.js`](resources/js/Web3Service.js)

وهو مسؤول عن:

- تحميل إعدادات البلوك تشين من الخادم
- التحقق من الشبكة
- إنشاء نسخة من العقد مرتبطة بالموقّع
- تنفيذ المعاملات على السلسلة
- تجهيز الـ hashes

### وظائف مهمة

#### تحميل الإعدادات

```javascript
export async function getBlockchainConfig(configUrl = '/api/blockchain-config') {
    if (config) return config;
    const res = await fetch(configUrl);
    if (!res.ok) throw new Error('Failed to load blockchain config');
    config = await res.json();
    return config;
}
```

#### الاتصال بالمحفظة

```javascript
export async function connectWallet() {
    const provider = new BrowserProvider(window.ethereum);
    const accounts = await provider.send('eth_requestAccounts', []);
    const signer = await provider.getSigner();
    return await signer.getAddress();
}
```

#### إنشاء مشروع على السلسلة

```javascript
export async function createProject(projectId, clientAddress, deadline, minAmount, maxAmount, projectInfoHash) {
    const cfg = await ensureWalletAndNetwork();
    const { contract } = await getContractWithSigner(cfg);

    const tx = await contract.createProject(
        BigInt(projectId),
        clientAddress,
        BigInt(deadline),
        BigInt(minAmount),
        BigInt(maxAmount),
        toBytes32(projectInfoHash)
    );

    const receipt = await tx.wait();
    return { transactionHash: tx.hash, receipt };
}
```

### نقاط النهاية المساعدة

من الكنترولرات المساعدة:

- `BlockchainConfigController`
  - يعيد:
    - `chainId`
    - `networkName`
    - `contractAddress`
    - `abi`

- `CheckWalletController`
  - يتحقق هل المحفظة مستخدمة مسبقًا أم لا

---

## 9. مخططات تدفق المشروع

### أ. تدفق إنشاء مشروع

```text
العميل يرسل النموذج
-> Laravel يتحقق من البيانات ويحجز project_id
-> الواجهة تطلب التوقيع من المحفظة
-> العقد ينفذ createProject
-> يتم إرجاع transaction hash
-> Laravel يحفظ المشروع محليًا
```

### ب. تدفق إرسال عرض

```text
المقاول يرفع الملف والمبلغ
-> الخادم يحسب hashes
-> المحفظة توقّع submitBid
-> الخادم يتحقق من Receipt
-> يتم حفظ العرض
```

### ج. التقييم الفني

```text
العميل يراجع العروض
-> يحدد المطابقة الفنية
-> يوقّع updateTechnicalEvaluation
-> يتم تحديث حالة العرض على السلسلة
```

### د. اختيار الفائز

```text
بعد انتهاء الموعد النهائي
-> يتم فتح المشروع
-> العقد يختار أقل عرض مطابق
-> تُحفظ النتيجة في النظام
```

### حالات المشروع

| الحالة | القيمة |
|---|---|
| Active | `1` |
| Technical Evaluation | `2` |
| Ready For Opening | `3` |
| Completed | `10` |

---

## 10. مرجع سريع

### أوامر Artisan شائعة

```bash
# تنظيف الكاش
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# قاعدة البيانات
php artisan migrate
php artisan migrate:rollback
php artisan migrate:fresh
php artisan db:seed

# التطوير
php artisan serve
php artisan route:list
php artisan tinker

# التوليد
php artisan make:controller Name
php artisan make:model Name -m
php artisan make:middleware Name
```

### ملفات مهمّة يجب معرفتها

| الملف | الوظيفة |
|---|---|
| `routes/web.php` | تعريف المسارات |
| `.env` | إعدادات البيئة |
| `config/blockchain.php` | إعدادات البلوك تشين |
| `app/Services/BlockchainService.php` | منطق البلوك تشين الخلفي |
| `app/Services/CryptoService.php` | منطق التشفير |
| `resources/js/Web3Service.js` | منطق Web3 في المتصفح |
| `resources/js/app.js` | منطق الواجهة التفاعلية |
| `contract.sol` | العقد الذكي |

### نصائح للتصحيح

```php
dd($variable);   // عرض المتغير وإيقاف التنفيذ
dump($variable); // عرض المتغير مع الاستمرار

Log::info('Message', ['data' => $data]);
Log::error('Error occurred', ['exception' => $e->getMessage()]);
```

### مراجع خارجية مفيدة

1. Laravel: https://laravel.com/docs
2. Eloquent ORM: https://laravel.com/docs/eloquent
3. Blade: https://laravel.com/docs/blade
4. Alpine.js: https://alpinejs.dev/
5. ethers.js: https://docs.ethers.org/v6/
6. Polygon: https://polygon.technology/developers

---

## ملاحظات ختامية

هذا الدليل العربي يشرح البنية الحالية للمشروع بشكل عملي، مع التركيز على:

- كيف يتحرك الطلب داخل Laravel
- كيف تتكامل الواجهة مع المحفظة
- كيف يتعامل المشروع مع البلوك تشين
- أين توجد الملفات المهمة التي ستحتاجها أثناء التطوير

إذا أردت لاحقًا، يمكنني أيضًا تحويل هذين الملفين إلى:

- عربية فصحى رسمية جدًا
- عربية مبسطة للمبتدئين
- نسخة ثنائية اللغة عربي/إنجليزي
