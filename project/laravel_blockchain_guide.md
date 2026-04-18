# 🚀 دليل إعداد Laravel + Blockchain (Polygon Amoy)

---

# 🔹 أولاً: إعداد بيئة Laravel

## 1) تحميل الأدوات

### 📦 Laragon
- الرابط:
https://github.com/leokhoa/laragon/releases/download/6.0.0/laragon-wamp.exe

- التثبيت:
قم بتثبيت البرنامج بشكل طبيعي.

---

### 🐘 PHP
- الرابط:
https://windows.php.net/downloads/releases/php-8.3.29-nts-Win32-vs16-x64.zip

## خطوات التثبيت:
1. فك الضغط (Extract)
2. انسخ المجلد إلى:
C:\laragon\bin\php
3. افتح Laragon:
   - Menu → PHP → Version
   - اختر النسخة الجديدة

---

## 2) تشغيل مشروع Laravel

1. ضع المشروع داخل:
C:\laragon\www

2. شغّل Laragon (Start All)

3. افتح المشروع في المتصفح:
http://localhost/your-project

---

# 🔹 ثانياً: إعداد Blockchain (Polygon Amoy)

## 1) إنشاء محفظة MetaMask

- تثبيت إضافة MetaMask
- إنشاء Wallet جديدة
- حفظ Secret Phrase (مهم جداً)

---

## 2) ربط الشبكة

- الموقع:
https://chainlist.org/chain/

### الخطوات:
1. البحث عن: Polygon Amoy
2. الضغط على Connect Wallet
3. الموافقة من MetaMask

---

## 3) الحصول على Tokens (Testnet)

- الموقع:
https://faucet.polygon.technology/

### الخطوات:
1. اختيار شبكة: Amoy
2. إدخال عنوان المحفظة
3. الحصول على Tokens مجانية

---

# 🔹 ثالثاً: نشر العقد الذكي (Smart Contract Deployment)

## باستخدام Remix IDE

- الموقع:
https://remix.ethereum.org/

---

## الخطوات:

### 1. إنشاء ملف
Tender.sol

---

### 2. إضافة الكود
- الصق كود العقد الذكي داخل الملف

---

### 3. Compile
- من تبويب:
Solidity Compiler
- اضغط:
Compile

---

### 4. Deploy

- انتقل إلى:
Deploy & Run Transactions

- اختر:
Injected Provider - MetaMask

- تأكد من:
✔ الشبكة = Amoy

- اضغط:
Deploy

---

### 5. تأكيد العملية
- ستفتح نافذة MetaMask
- اضغط Confirm

---

# 🔹 النتيجة

بعد النشر ستحصل على:

- ✅ Contract Address (عنوان العقد الذكي)

---

# 🔹 ملاحظات مهمة

- لا تستخدم الشبكة الحقيقية أثناء التجربة
- احفظ Private Key و Secret Phrase
- تأكد من اختيار شبكة Amoy
- أي خطأ في الشبكة = العقد لن يعمل

---

# 🔹 الخطوة القادمة (اختياري)

يمكنك لاحقاً:

- ربط Laravel مع العقد الذكي باستخدام Web3
- استدعاء وظائف العقد من داخل التطبيق
- عرض البيانات على الواجهة

---

✨ Done
