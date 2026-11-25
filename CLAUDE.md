# CLAUDE.md — قواعد العمل على مشروع «السعر مش ع الخاص»

## اقرأ أولًا
**[PROJECT_SPEC.md](PROJECT_SPEC.md)** هو المرجع الوحيد للمشروع. اقرأه بالكامل قبل أي تاسك.
أي تعارض بين الكود والوثيقة → **الوثيقة هي الصح**. لو الكود أصح، عدّل الوثيقة الأول ثم الكود.

**[SRS.md](SRS.md)** — الوثيقة التقنية: المعمارية، توقيعات السيرفسات، تدفقات التنفيذ، وتقسيم المهام بالساعات. اقرأها قبل ما تبدأ أي مرحلة جديدة.

```
PROJECT_SPEC.md  →  إيه اللي هنعمله (المرجع النهائي عند أي خلاف)
SRS.md           →  هنعمله إزاي، وهياخد قد إيه
DEPENDENCIES.md  →  أقدر أبدأ التاسك دي دلوقتي ولا لأ  🚦
CLAUDE.md        →  القواعد والخطوط الحمراء وأوامر البيئة (الملف ده)
```

## 🚦 المشروع فيه مبرمجين — اقرأ ده قبل أي تاسك

| | المراحل |
|---|---|
| 🔵 **أحمد** | P1 · P3 · P5 · P8 · P10 |
| 🟣 **نورهان** | P2 · P4 · P6 · P7 · P9 |
| 🔵🟣 | P11 مقسّمة |

**بعض التاسكات محجوزة على شغل الشخص التاني.**
**[`DEPENDENCIES.md`](DEPENDENCIES.md) هو البوابة — افتحه قبل ما تكتب سطر كود.**

- التاسك **🔓 جاهزة** → اشتغل.
- التاسك **🚧 محجوزة** → **متبدأش**. قول صراحةً إنها محجوزة ومستنية إيه، وخد تاسك من [البدائل الجاهزة](DEPENDENCIES.md#-بدائل-جاهزة-لما-تكون-محجوز).
- **ممنوع** تبدأ تاسك محجوزة و«تشوف هتوصل لفين» — هتبني على أساس مش موجود وهتعيد الشغل.

**للتحقق إن تاسك خلصت** (مش كفاية إن حد قال كده):
```bash
git fetch origin
git log --oneline origin/develop --grep='p4\.7'                      # الكوميت
git show origin/develop:app/Services/ProductResolver.php >/dev/null   # ملف الدليل
```
الملفات الدليل لكل تاسك موجودة في [`DEPENDENCIES.md`](DEPENDENCIES.md).

> 🚨 **أهم تبعية في المشروع:** `P4.7 ProductResolver` (🟣 نورهان) — أحمد **مش قادر يبدأ P5 كلها (36 ساعة)** قبلها.

**جذر المشروع:** `C:\laraenv\www\priceprivate`
**التاسكات:** ClickUp — فولدر «السعر مش ع الخاص» (12 لست P0→P11، 85 تاسك)
https://app.clickup.com/9012450566/v/f/1500460000003615

## المبدأ الحاكم
> **«الكود بيوصّل لمكان واحد محدد. اللي التاجر حطّه في الكود هو اللي العميل بيشوفه — فورًا.»**

أي قرار بيزوّد خطوة بين **مسح الكود** و**ظهور السعر** = قرار مرفوض.

## خطوات أي تاسك
0. **افتح [`DEPENDENCIES.md`](DEPENDENCIES.md) وشوف التاسك جاهزة ولا محجوزة.** لو محجوزة — قف.
1. حدّد المرحلة (P0–P12) والقسم الحاكم في `PROJECT_SPEC.md`.
2. نفّذ **نطاق التاسك فقط** — ممنوع إضافة ميزات مش مكتوبة في الوثيقة.
3. طابق [تعريف «تم» (القسم 29)](PROJECT_SPEC.md#29-تعريف-تم-dod-وقواعد-الكود) بند ببند.
4. **حوّل التاسك لـ `complete` على ClickUp فورًا** — مش آخر المرحلة. في ناس مستنية.
   لو التاسك مكتوب قدامها **«بره فريقك»** في `DEPENDENCIES.md`، ادمجها في `develop` وادفعها وقول للتاني.
5. أي قرار تقني جديد → سطر في [سجل القرارات (القسم 30)](PROJECT_SPEC.md#30-سجل-القرارات-decision-log).
6. أي غموض → [أسئلة مفتوحة (القسم 31)](PROJECT_SPEC.md#31-أسئلة-مفتوحة) + اسأل. **ما تخمّنش.**

## خطوط حمراء
- ❌ أي لون خارج `resources/css/tokens.css` (القسم 13).
- ❌ تغيير `public_code` بعد إنشائه.
- ❌ إرجاع 404 فارغة لأي كود QR — لازم fallback ذكي (القسم 6.5).
- ❌ إعلان فوق السعر أو يغطيه.
- ❌ إيقاف القائمة العامة بسبب انتهاء الاشتراك.
- ❌ تسجيل دخول للعميل النهائي.
- ❌ منطق أعمال في Blade أو Controller (Service Layer إجباري).
- ❌ نص عربي مكتوب داخل Blade خارج الصفحات التسويقية الثابتة (استخدم `lang/ar/`).
- ❌ `float` للمبالغ — `DECIMAL(12,2)` دائمًا.
- ❌ تصميم «شكله AI» — راجع القسم 13.6.

## الستاك
Laravel 12.73 · **PHP 8.4.20** · MySQL 9.7 · **Livewire 4.4** · Alpine · **Tailwind 4 (CSS-first `@theme`)** · **Filament 5.12** · Socialite 5.33 · endroid/qr-code 6.1 · **mPDF 8.3**

> ⚠️ Tailwind 4 مفيهاش `tailwind.config.js` — التوكنز كلها في `resources/css/tokens.css` داخل `@theme`.

## 🚨 البيئة — اقرأ ده قبل أي أمر
الـ `php` اللي في الـ PATH هو **XAMPP 8.2.12** وهو **غلط** للمشروع ده — الحزم مش بتتثبت عليه.
استخدم دايمًا PHP بتاع laraenv:

```
PHP      C:\laraenv\php\current\php.exe        (8.4.20)
COMPOSER C:\laraenv\bin\composer.phar
MySQL    C:\laraenv\mysql   (port 3306، لازم laraenv يكون شغال)
الموقع   http://priceprivate.test  (nginx من laraenv)
```

أي أمر artisan أو composer:
```bash
/c/laraenv/php/current/php.exe artisan <command>
/c/laraenv/php/current/php.exe /c/laraenv/bin/composer.phar <command>
```

## الهوية (من xtremedsa.com)
تركواز `#029A8E` · كحلي `#243858` · أصفر `#FFD54F` · خط `Tajawal` · **RTL · موبايل أولًا**

## الأوامر
```bash
php artisan test            # الاختبارات
./vendor/bin/pint           # تنسيق الكود (قبل كل commit)
npm run dev / npm run build # الواجهات
```

## Commits
**كل كوميت لازم يحمل كود التاسك** — ده اللي بيخلي التاني يتأكد إن شغلك نزل من غير ما يسأل:

```
feat(p4.7): add ProductResolver with all six fallback outcomes
fix(p3.6): keep price_updated_at in sync on bulk save
```

`feat:` `fix:` `refactor:` `test:` `docs:` `style:` — بالإنجليزي، فرع لكل مرحلة (`p4-qr-system`).
