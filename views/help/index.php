<?php
$u = \App\Auth::user();
?>

<!-- ═══════════ سربرگ راهنما ═══════════ -->
<div class="help-hero">
    <div class="help-hero-text">
        <h4><i class="bi bi-book-half me-2" style="color:var(--accent);"></i> راهنمای استفاده از سامانهٔ رِسلا</h4>
        <p>
            در این راهنما، کار با همهٔ بخش‌های سامانه به‌صورت <b>گام‌به‌گام و تصویری</b> آموزش داده شده است.
            از منوی کناری می‌توانید مستقیماً به بخش مورد نظر بروید. اگر تازه‌وارد هستید، پیشنهاد می‌کنیم
            از «گام ۱: ورود» شروع کنید.
        </p>
    </div>
    <img src="/assets/img/help/hero.jpg" alt="راهنمای سامانه">
</div>

<!-- ═══════════ نوار گام‌ها ═══════════ -->
<div class="help-flow">
    <a class="step-chip" href="#sec-login"><span class="n">۱</span> ورود</a>
    <span class="arrow"><i class="bi bi-chevron-left"></i></span>
    <a class="step-chip" href="#sec-dashboard"><span class="n">۲</span> داشبورد</a>
    <span class="arrow"><i class="bi bi-chevron-left"></i></span>
    <a class="step-chip" href="#sec-employees"><span class="n">۳</span> کارکنان</a>
    <span class="arrow"><i class="bi bi-chevron-left"></i></span>
    <a class="step-chip" href="#sec-letters"><span class="n">۴</span> صدور و چاپ نامه</a>
    <span class="arrow"><i class="bi bi-chevron-left"></i></span>
    <a class="step-chip" href="#sec-consumption"><span class="n">۵</span> ثبت استفاده</a>
    <span class="arrow"><i class="bi bi-chevron-left"></i></span>
    <a class="step-chip" href="#sec-finance"><span class="n">۶</span> مالی</a>
</div>

<div class="row g-3">
    <!-- ═══════════ فهرست مطالب ═══════════ -->
    <div class="col-lg-3">
        <div class="card help-toc" style="position:sticky; top:16px;">
            <div class="card-header py-2"><i class="bi bi-list-ul me-1"></i> فهرست راهنما</div>
            <div class="card-body p-2">
                <nav class="nav flex-column gap-1">
                    <a class="nav-link" href="#sec-login"><i class="bi bi-box-arrow-in-right me-2"></i> ورود به سامانه</a>
                    <a class="nav-link" href="#sec-dashboard"><i class="bi bi-speedometer2 me-2"></i> داشبورد</a>
                    <a class="nav-link" href="#sec-employees"><i class="bi bi-people me-2"></i> مدیریت کارکنان</a>
                    <a class="nav-link" href="#sec-letters"><i class="bi bi-file-earmark-text me-2"></i> صدور و چاپ نامه</a>
                    <a class="nav-link" href="#sec-consumption"><i class="bi bi-receipt me-2"></i> ثبت استفاده</a>
                    <a class="nav-link" href="#sec-finance"><i class="bi bi-cash-coin me-2"></i> دسته‌های مالی</a>
                    <a class="nav-link" href="#sec-reports"><i class="bi bi-graph-up me-2"></i> گزارش‌ها</a>
                    <a class="nav-link" href="#sec-settings"><i class="bi bi-gear me-2"></i> تنظیمات و ظاهر</a>
                    <a class="nav-link" href="#sec-profile"><i class="bi bi-shield-lock me-2"></i> پروفایل و امنیت</a>
                    <a class="nav-link" href="#sec-faq"><i class="bi bi-patch-question me-2"></i> پرسش‌های متداول</a>
                </nav>
            </div>
        </div>
    </div>

    <!-- ═══════════ محتوا ═══════════ -->
    <div class="col-lg-9">

        <!-- ─── گام ۱: ورود ─── -->
        <div class="help-card" id="sec-login">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-box-arrow-in-right"></i></div>
                <div>
                    <h6>گام ۱ — ورود به سامانه</h6>
                    <div class="hsub">همهٔ کاربران</div>
                </div>
            </div>
            <div class="help-card-body">
                <ol class="help-steps">
                    <li data-n="۱">آدرس سامانه را در مرورگر باز کنید تا صفحهٔ ورود نمایش داده شود.</li>
                    <li data-n="۲"><b>نام کاربری</b> و <b>رمز عبور</b> خود را وارد و روی «ورود» کلیک کنید.</li>
                    <li data-n="۳">اگر برای حساب شما <b>ورود دومرحله‌ای</b> فعال باشد، کد ۶ رقمی برنامهٔ Authenticator را وارد می‌کنید.</li>
                    <li data-n="۴">پس از ورود، «داشبورد» نمایش داده می‌شود.</li>
                </ol>

                <div class="help-mock">
                    <div class="mock-title"><i class="bi bi-eye"></i> نمای نمونه — صفحهٔ ورود</div>
                    <div class="m-row"><div class="m-input"></div></div>
                    <div class="m-row"><div class="m-input"></div></div>
                    <div class="m-row"><div class="m-btn"><i class="bi bi-box-arrow-in-left"></i> ورود به سامانه</div></div>
                </div>

                <div class="help-tip">
                    <i class="bi bi-lightbulb"></i>
                    <div>
                        با <b>۵ بار</b> ورود اشتباه، کد امنیتی (CAPTCHA) نمایش داده می‌شود و پس از
                        <b>۵ تلاش ناموفق</b>، حساب به مدت <b>۳۰ دقیقه</b> قفل می‌شود. در صورت فراموشی رمز،
                        با مدیر سیستم تماس بگیرید.
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── گام ۲: داشبورد ─── -->
        <div class="help-card mt-3" id="sec-dashboard">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-speedometer2"></i></div>
                <div>
                    <h6>گام ۲ — داشبورد</h6>
                    <div class="hsub">نمای کلی وضعیت سامانه در یک نگاه</div>
                </div>
            </div>
            <div class="help-card-body">
                <ol class="help-steps">
                    <li data-n="۱"><b>کارت‌های مربعی آمار:</b> تعداد کارکنان فعال، نامه‌های صادرشده در دوره، استفاده‌شده‌ها، دسته‌های پیش‌نویس، ارسال‌شده به مالی و کاربران.</li>
                    <li data-n="۲"><b>دورهٔ فعال:</b> بازهٔ زمانی جاری، نرخ هر نفر، نوار پیشرفت و روزهای باقی‌مانده.</li>
                    <li data-n="۳"><b>در انتظار اقدام:</b> مصرف‌هایی که هنوز به مالی نرفته‌اند، دسته‌های پیش‌نویس و نامه‌های بدون مصرف — با کلیک روی هر ردیف، به همان بخش می‌روید.</li>
                    <li data-n="۴"><b>نمودارها:</b> روند صدور و مبلغ مصرف در ۶ ماه اخیر، وضعیت دسته‌های مالی و مقایسهٔ «مبلغ صادر شده» با «مبلغ استفاده شده» به تفکیک رستوران.</li>
                    <li data-n="۵"><b>آخرین معرفی‌نامه‌ها و دسترسی سریع:</b> میان‌بر به پرکاربردترین عملیات.</li>
                </ol>

                <div class="help-mock">
                    <div class="mock-title"><i class="bi bi-eye"></i> نمای نمونه — کارت‌های آمار و نمودار</div>
                    <div class="m-row">
                        <div class="m-card" style="flex:1; text-align:center;"><div style="font-size:16px; font-weight:800; color:var(--accent);">۱۲۴</div><div>کارکنان فعال</div></div>
                        <div class="m-card" style="flex:1; text-align:center;"><div style="font-size:16px; font-weight:800; color:var(--accent);">۵۸</div><div>صادره در دوره</div></div>
                        <div class="m-card" style="flex:1; text-align:center;"><div style="font-size:16px; font-weight:800; color:var(--accent);">۴۱</div><div>استفاده‌شده</div></div>
                        <div class="m-card" style="flex:1; text-align:center;"><div style="font-size:16px; font-weight:800; color:var(--accent);">۳</div><div>دستهٔ پیش‌نویس</div></div>
                    </div>
                    <div class="m-row">
                        <div class="m-card" style="flex:2;">
                            <div class="m-row"><span class="m-chip">● صادر شده</span><span class="m-chip amber">● استفاده شده</span></div>
                            <div class="m-row"><div class="m-bar accent" style="max-width:70%;"></div><div class="m-bar" style="background:#fef3c7; max-width:45%;"></div></div>
                            <div class="m-row"><div class="m-bar accent" style="max-width:55%;"></div><div class="m-bar" style="background:#fef3c7; max-width:35%;"></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── گام ۳: کارکنان ─── -->
        <div class="help-card mt-3" id="sec-employees">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-people"></i></div>
                <div>
                    <h6>گام ۳ — مدیریت کارکنان</h6>
                    <div class="hsub">افزودن، ویرایش، ایمپورت و سابقهٔ کارکنان</div>
                </div>
            </div>
            <div class="help-card-body">
                <ol class="help-steps">
                    <li data-n="۱">از منوی کناری: <b>کارگزینی ← کارکنان</b>. در بالای لیست می‌توانید با نام، کد ملی، کد پرسنلی، محل خدمت یا وضعیت <b>جستجو و فیلتر</b> کنید.</li>
                    <li data-n="۲">برای افزودن، دکمهٔ <b>«افزودن»</b> را بزنید. فیلدهای الزامی: نام، نام خانوادگی، کد ملی معتبر، جنسیت و تعداد خانوار.</li>
                    <li data-n="۳">برای ویرایش، روی <b>آیکون مداد</b> هر ردیف کلیک کنید.</li>
                    <li data-n="۴">برای ورود گروهی، دکمهٔ <b>«ایمپورت»</b>: فایل اکسل/CSV را آپلود → سرستون‌ها را بررسی کنید → پیش‌نمایش رنگی (🟢 جدید · 🟡 به‌روزرسانی · ⚪ بدون تغییر · 🔴 خطا) را ببینید → تأیید کنید.</li>
                    <li data-n="۵">آیکون <b>ساعت</b> روی هر ردیف، تاریخچهٔ معرفی‌نامه‌های آن کارمند را نشان می‌دهد.</li>
                </ol>

                <div class="help-mock">
                    <div class="mock-title"><i class="bi bi-eye"></i> نمای نمونه — لیست کارکنان</div>
                    <div class="m-row">
                        <div class="m-btn"><i class="bi bi-plus-lg"></i> افزودن</div>
                        <div class="m-btn ghost"><i class="bi bi-upload"></i> ایمپورت</div>
                        <div class="m-input" style="max-width:180px;"></div>
                    </div>
                    <div class="m-card">
                        <div class="m-row"><div class="m-bar short"></div><div class="m-bar"></div><div class="m-bar short"></div><span class="m-chip">فعال</span><span class="m-btn ghost" style="height:20px; padding:0 8px;">✎</span></div>
                        <div class="m-row"><div class="m-bar short"></div><div class="m-bar"></div><div class="m-bar short"></div><span class="m-chip">فعال</span><span class="m-btn ghost" style="height:20px; padding:0 8px;">✎</span></div>
                        <div class="m-row mb-0"><div class="m-bar short"></div><div class="m-bar"></div><div class="m-bar short"></div><span class="m-chip amber">غیرفعال</span><span class="m-btn ghost" style="height:20px; padding:0 8px;">✎</span></div>
                    </div>
                </div>

                <div class="help-tip">
                    <i class="bi bi-lightbulb"></i>
                    <div>کد ملی باید معتبر باشد (الگوریتم چک‌سام ایران). اعداد فارسی به‌طور خودکار به انگلیسی تبدیل می‌شوند؛ نگران تایپ فارسی/انگلیسی نباشید.</div>
                </div>
            </div>
        </div>

        <!-- ─── گام ۴: صدور و چاپ نامه ─── -->
        <div class="help-card mt-3" id="sec-letters">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-file-earmark-text"></i></div>
                <div>
                    <h6>گام ۴ — صدور و چاپ معرفی‌نامه</h6>
                    <div class="hsub">قلب سامانه — از صدور تا تحویل نامه به کارمند</div>
                </div>
            </div>
            <div class="help-card-body">
                <ol class="help-steps">
                    <li data-n="۱">از داشبورد (دکمهٔ صدور) یا از لیست کارکنان، <b>«صدور»</b> را بزنید.</li>
                    <li data-n="۲"><b>رستوران</b> را انتخاب کنید و در صورت نیاز یادداشت بنویسید. مبلغ نامه به‌صورت خودکار = نرخ هر نفر × تعداد خانوار محاسبه می‌شود.</li>
                    <li data-n="۳">پس از ذخیره، مستقیماً به صفحهٔ <b>چاپ</b> هدایت می‌شوید؛ دکمهٔ چاپ مرورگر (یا Ctrl+P) را بزنید. نامه در قطع A5 آماده است.</li>
                    <li data-n="۴">در پایین نامه، خطوط «نام و نام خانوادگی»، «تاریخ مراجعه»، «مبلغ فاکتور» و «امضا» برای تکمیل دستی توسط رستوران در نظر گرفته شده است.</li>
                    <li data-n="۵">هر نامه فقط <b>یک‌بار در هر دوره</b> صادر می‌شود؛ اگر کارمند قبلاً نامه گرفته باشد، پیام مناسب نمایش داده می‌شود.</li>
                    <li data-n="۶">در صورت نیاز، از صفحهٔ نامه می‌توانید آن را <b>ابطال</b> کنید (با ذکر دلیل) یا <b>ویرایش</b> کنید. هر چاپ مجدد در تاریخچهٔ نامه ثبت می‌شود.</li>
                </ol>

                <div class="row align-items-center g-3">
                    <div class="col-md-6">
                        <div class="help-mock mt-0">
                            <div class="mock-title"><i class="bi bi-eye"></i> نمای نمونه — نامهٔ چاپی</div>
                            <div class="m-page">
                                <div class="m-row"><div class="m-bar short accent"></div><div class="m-bar" style="max-width:20%;"></div></div>
                                <div class="m-row"><div class="m-bar"></div></div>
                                <div class="m-row"><div class="m-bar" style="max-width:85%;"></div></div>
                                <div class="m-row"><div class="m-bar" style="max-width:60%;"></div></div>
                                <div class="m-sign"><span>نام و نام خانوادگی</span><span>امضا</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <img src="/assets/img/help/letter.jpg" alt="صدور نامه"
                             style="width:100%; border-radius:12px; border:1px solid var(--border);">
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── گام ۵: ثبت استفاده ─── -->
        <div class="help-card mt-3" id="sec-consumption">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-receipt"></i></div>
                <div>
                    <h6>گام ۵ — ثبت استفاده (مصرف)</h6>
                    <div class="hsub">وقتی کارمند با نامه در رستوران غذا می‌گیرد</div>
                </div>
            </div>
            <div class="help-card-body">
                <ol class="help-steps">
                    <li data-n="۱">منوی <b>استفاده شده‌ها ← ثبت استفاده</b> (یا از صفحهٔ نامه، دکمهٔ «ثبت استفاده»).</li>
                    <li data-n="۲">نامه را <b>جستجو</b> کنید — فقط نامه‌های استفاده‌نشده نمایش داده می‌شوند.</li>
                    <li data-n="۳"><b>تاریخ مراجعه</b> و <b>مبلغ مصرف‌شده</b> را وارد کنید. مصرف بلافاصله تأیید می‌شود.</li>
                    <li data-n="۴">در لیست مصرف‌ها، ردیف‌های «در انتظار» قابل <b>تأیید یا رد</b> هستند؛ رکوردهای خارج از دستهٔ مالی قابل <b>حذف</b> نیز هستند.</li>
                </ol>

                <div class="help-tip warn">
                    <i class="bi bi-exclamation-triangle"></i>
                    <div>
                        هر نامه فقط <b>یک‌بار</b> قابل ثبت مصرف است. اگر نامه ابطال شده باشد یا قبلاً مصرف ثبت‌شده داشته باشد،
                        سامانه مانع ثبت مجدد می‌شود. تاریخ مراجعه نیز نمی‌تواند قبل از تاریخ صدور نامه باشد.
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── گام ۶: مالی ─── -->
        <div class="help-card mt-3" id="sec-finance">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-cash-coin"></i></div>
                <div>
                    <h6>گام ۶ — دسته‌های مالی و تسویه</h6>
                    <div class="hsub">گروه‌بندی مصرف‌ها و ارسال به واحد مالی</div>
                </div>
            </div>
            <div class="help-card-body">
                <ol class="help-steps">
                    <li data-n="۱">منوی <b>مالی ← ساخت دستهٔ مالی</b>. بازهٔ تاریخ (و در صورت نیاز رستوران) را انتخاب کنید.</li>
                    <li data-n="۲">لیست مصرف‌های واجد شرایط نمایش داده می‌شود؛ با تأیید، دسته با شمارهٔ یکتا (مثل <code>FIN-1405-0007</code>) ساخته می‌شود.</li>
                    <li data-n="۳">در صفحهٔ دسته، <b>خروجی CSV</b> بگیرید (شامل کد پرسنلی) و به مالی تحویل دهید.</li>
                    <li data-n="۴">دکمهٔ <b>«ارسال به مالی»</b> — پس از ارسال، آن مصرف‌ها در هیچ دستهٔ دیگری ظاهر نمی‌شوند.</li>
                    <li data-n="۵">دستهٔ <b>پیش‌نویس</b> قابل ویرایش یا ابطال است.</li>
                </ol>

                <div class="row align-items-center g-3">
                    <div class="col-md-6">
                        <img src="/assets/img/help/finance.jpg" alt="دستهٔ مالی"
                             style="width:100%; border-radius:12px; border:1px solid var(--border);">
                    </div>
                    <div class="col-md-6">
                        <div class="help-mock mt-0">
                            <div class="mock-title"><i class="bi bi-eye"></i> نمای نمونه — صفحهٔ دسته</div>
                            <div class="m-card">
                                <div class="m-row"><span class="m-chip">FIN-1405-0007</span><span class="m-chip amber">پیش‌نویس</span></div>
                                <div class="m-row"><div class="m-bar"></div><div class="m-bar short"></div></div>
                                <div class="m-row mb-0">
                                    <div class="m-btn ghost"><i class="bi bi-file-earmark-excel"></i> CSV</div>
                                    <div class="m-btn"><i class="bi bi-send"></i> ارسال به مالی</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── گزارش‌ها ─── -->
        <div class="help-card mt-3" id="sec-reports">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-graph-up"></i></div>
                <div>
                    <h6>گزارش‌ها</h6>
                    <div class="hsub">تحلیل و خروجی اکسل</div>
                </div>
            </div>
            <div class="help-card-body">
                <div class="row g-2">
                    <div class="col-md-6">
                        <div class="m-card h-100">
                            <b><i class="bi bi-file-earmark-text me-1" style="color:var(--accent);"></i> گزارش نامه‌ها</b>
                            <div class="mt-1">لیست کامل معرفی‌نامه‌ها با فیلتر تاریخ/وضعیت + خروجی CSV</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="m-card h-100">
                            <b><i class="bi bi-receipt me-1" style="color:var(--accent);"></i> گزارش استفاده‌ها</b>
                            <div class="mt-1">مصرف‌های ثبت‌شده با فیلتر + خروجی CSV</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="m-card h-100">
                            <b><i class="bi bi-hourglass-split me-1" style="color:var(--accent);"></i> در انتظار ارسال</b>
                            <div class="mt-1">مصرف‌های تأییدشده که هنوز در دستهٔ مالی قرار نگرفته‌اند</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="m-card h-100">
                            <b><i class="bi bi-envelope-exclamation me-1" style="color:var(--accent);"></i> نامه‌های بدون مصرف</b>
                            <div class="mt-1">نامه‌هایی که تاکنون استفاده نشده‌اند (پیگیری به‌موقع)</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── تنظیمات ─── -->
        <div class="help-card mt-3" id="sec-settings">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-gear"></i></div>
                <div>
                    <h6>تنظیمات و ظاهر</h6>
                    <div class="hsub">ویژهٔ مدیر سیستم</div>
                </div>
            </div>
            <div class="help-card-body">
                <ol class="help-steps">
                    <li data-n="۱"><b>عمومی:</b> نام دانشگاه و شماره‌گذاری نامه‌ها.</li>
                    <li data-n="۲"><b>سربرگ / محتوا / امضا / پاورقی:</b> قالب کامل چاپ نامه با متغیرهایی مثل <code>{employee_name}</code> و <code>{total_amount}</code> + پیش‌نمایش زنده.</li>
                    <li data-n="۳"><b>فاصله‌گذاری چاپ:</b> تنظیم دقیق فاصله‌های نامه (پس از سربرگ، پیش از امضا، امضا تا خطوط انتهایی).</li>
                    <li data-n="۴"><b>ظاهر:</b> انتخاب یکی از سه تم «مینیمال فیروزه‌ای / کلاسیک سرمه‌ای / مدرن یاسی» برای همهٔ کاربران.</li>
                    <li data-n="۵"><b>دوره‌ها:</b> تعریف دورهٔ فعال، تاریخ شروع/پایان و نرخ هر نفر — بدون دورهٔ فعال، صدور نامه ممکن نیست.</li>
                </ol>

                <div class="help-mock">
                    <div class="mock-title"><i class="bi bi-eye"></i> نمای نمونه — انتخاب تم</div>
                    <div class="m-row">
                        <div class="m-card" style="flex:1; text-align:center; border:2px solid var(--accent);">
                            <div class="m-row justify-content-center"><span style="width:16px;height:16px;border-radius:5px;background:#0e6e74;display:inline-block;"></span><span style="width:16px;height:16px;border-radius:5px;background:#e7f2f3;display:inline-block;"></span></div>
                            مینیمال فیروزه‌ای
                        </div>
                        <div class="m-card" style="flex:1; text-align:center;">
                            <div class="m-row justify-content-center"><span style="width:16px;height:16px;border-radius:5px;background:#1e4d8c;display:inline-block;"></span><span style="width:16px;height:16px;border-radius:5px;background:#e8eef7;display:inline-block;"></span></div>
                            کلاسیک سرمه‌ای
                        </div>
                        <div class="m-card" style="flex:1; text-align:center;">
                            <div class="m-row justify-content-center"><span style="width:16px;height:16px;border-radius:5px;background:#6d4aa8;display:inline-block;"></span><span style="width:16px;height:16px;border-radius:5px;background:#efeaf8;display:inline-block;"></span></div>
                            مدرن یاسی
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ─── پروفایل ─── -->
        <div class="help-card mt-3" id="sec-profile">
            <div class="help-card-head">
                <div class="hicon"><i class="bi bi-shield-lock"></i></div>
                <div>
                    <h6>پروفایل و امنیت حساب</h6>
                    <div class="hsub">همهٔ کاربران</div>
                </div>
            </div>
            <div class="help-card-body">
                <ol class="help-steps">
                    <li data-n="۱">از منوی بالای صفحه ← <b>پروفایل من</b>: ویرایش نام و ایمیل.</li>
                    <li data-n="۲"><b>تغییر رمز:</b> رمز جدید باید حداقل <b>۱۰ کاراکتر</b> باشد.</li>
                    <li data-n="۳"><b>ورود دومرحله‌ای (2FA):</b> «فعال‌سازی» ← QR را با Google Authenticator اسکن کنید ← کد ۶ رقمی را وارد کنید.</li>
                    <li data-n="۴"><b>۸ کد بازیابی</b> نمایش داده می‌شود — آن‌ها را جای امنی ذخیره کنید (فقط یک‌بار نمایش داده می‌شوند).</li>
                </ol>
            </div>
        </div>

        <!-- ─── پرسش‌های متداول ─── -->
        <div class="help-section-title" id="sec-faq">
            <i class="bi bi-patch-question"></i> پرسش‌های متداول
        </div>
        <div class="accordion help-faq">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#faq1">
                        دکمهٔ «صدور» را در لیست کارکنان نمی‌بینم.
                    </button>
                </h2>
                <div id="faq1" class="accordion-collapse collapse">
                    <div class="accordion-body">
                        سه دلیل محتمل: ① برای آن کارمند در دورهٔ فعلی قبلاً نامه صادر شده (دکمه «صادر شده» نمایش داده می‌شود)،
                        ② دورهٔ فعال تعریف نشده است، ③ مجوز «صدور نامه» برای حساب شما فعال نیست (از مدیر سیستم بخواهید بررسی کند).
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#faq2">
                        مصرف ثبت نمی‌شود یا خطا می‌دهد.
                    </button>
                </h2>
                <div id="faq2" class="accordion-collapse collapse">
                    <div class="accordion-body">
                        بررسی کنید: نامه ابطال‌شده نباشد، قبلاً مصرف ثبت‌شده نداشته باشد، و تاریخ مراجعه قبل از تاریخ صدور نامه نباشد.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#faq3">
                        هنگام ساخت دوره، پیام «تداخل بازه» می‌گیرم.
                    </button>
                </h2>
                <div id="faq3" class="accordion-collapse collapse">
                    <div class="accordion-body">
                        دو دورهٔ فعال نمی‌توانند بازهٔ تداخلی داشته باشند؛ ابتدا دورهٔ قبلی را غیرفعال یا تاریخ‌های آن را اصلاح کنید.
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#faq4">
                        رمز عبورم را فراموش کرده‌ام.
                    </button>
                </h2>
                <div id="faq4" class="accordion-collapse collapse">
                    <div class="accordion-body">
                        با مدیر سیستم تماس بگیرید تا رمز را بازنشانی کند یا قفل حساب را بردارد.
                    </div>
                </div>
            </div>
        </div>

        <div class="help-tip mt-3">
            <i class="bi bi-journal-text"></i>
            <div>
                برای مطالعهٔ راهنمای کامل و فنی، فایل <code>Docs/15-user-guide.md</code> در بستهٔ نرم‌افزار موجود است.
                پشتیبانی: <code>dev@univ.ac.ir</code>
            </div>
        </div>

    </div>
</div>
