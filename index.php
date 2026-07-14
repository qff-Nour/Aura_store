<?php 
// تضمين ملف الهيدر الموحد للموقع
include 'includes/header.php'; 
?>

<!-- القسم الترحيبي الرئيسي (Hero Section) مع تدرجات لونية وشكل جمالي -->
<section class="hero-gradient relative overflow-hidden py-24 sm:py-32 flex items-center justify-center min-h-[85vh]">
    <!-- أشكال مضيئة في الخلفية للتزيين (Decorative Background Glows) -->
    <div class="absolute top-1/4 left-1/3 w-96 h-96 bg-indigo-600/20 rounded-full blur-3xl animate-pulse"></div>
    <div class="absolute bottom-1/4 right-1/4 w-80 h-80 bg-purple-600/10 rounded-full blur-3xl"></div>
    
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center z-10">
        <!-- شارة صغيرة (Badge) -->
        <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 mb-8 animate-bounce">
            <span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span>
            تخفيضات الموسم الجديد بدأت الآن!
        </span>

        <!-- العنوان الترحيبي العريض -->
        <h1 class="text-4xl sm:text-6xl font-extrabold tracking-tight text-white mb-6 text-glow leading-tight">
            اكتشف الجيل القادم من <br>
            <span class="bg-gradient-to-r from-indigo-400 via-purple-400 to-pink-400 bg-clip-text text-transparent">التسوق الإلكتروني الذكي</span>
        </h1>

        <!-- جملة تسويقية مميزة -->
        <p class="max-w-2xl mx-auto text-base sm:text-xl text-slate-400 mb-10 leading-relaxed">
            مجموعتنا الحصرية من الأجهزة الذكية والإكسسوارات التقنية المختارة بعناية لتناسب أسلوب حياتك العصري. تصميم فريد، أداء استثنائي، وتوصيل مجاني وسريع.
        </p>

        <!-- شريط البحث الاحترافي (Search Bar Form) -->
        <div class="max-w-xl mx-auto mb-12">
            <form action="products.php" method="GET" class="relative flex items-center p-1.5 rounded-2xl bg-slate-900/60 backdrop-blur-xl border border-slate-800 focus-within:border-indigo-500 transition-all duration-300 shadow-2xl">
                <div class="flex items-center flex-grow pr-4">
                    <i class="fas fa-search text-slate-500 ml-2"></i>
                    <input type="text" name="search" placeholder="ابحث عن منتجك المفضل... (مثال: ساعة ذكية)" class="w-full bg-transparent text-slate-100 text-sm focus:outline-none placeholder-slate-500" required>
                </div>
                <button type="submit" class="px-6 py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white text-sm font-semibold transition-all duration-200 cursor-pointer shadow-lg shadow-indigo-600/30">
                    بحث
                </button>
            </form>
        </div>

        <!-- أزرار التنقل الرئيسية -->
        <div class="flex flex-wrap items-center justify-center gap-4">
            <a href="products.php" class="px-8 py-4 rounded-xl text-base font-semibold text-white bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 shadow-xl shadow-indigo-600/30 hover:shadow-indigo-600/40 hover:-translate-y-1 transition-all duration-300">
                تسوق المنتجات الآن
                <i class="fas fa-arrow-left mr-2"></i>
            </a>
            <a href="#featured" class="px-8 py-4 rounded-xl text-base font-semibold text-slate-300 bg-slate-900/50 hover:bg-slate-900 border border-slate-800 hover:border-slate-700 hover:text-white transition-all duration-300">
                عرض العروض المميزة
            </a>
        </div>
    </div>
</section>

<!-- قسم المنتجات المميزة (Featured Products Section) -->
<section id="featured" class="py-24 bg-slate-950 border-t border-slate-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- عنوان القسم -->
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-16 gap-4">
            <div>
                <h2 class="text-3xl font-extrabold text-white mb-3">المنتجات المميزة</h2>
                <p class="text-slate-400">اخترنا لك بعناية مجموعة من أكثر المنتجات طلباً هذا الأسبوع</p>
            </div>
            <a href="products.php" class="inline-flex items-center text-sm font-semibold text-indigo-400 hover:text-indigo-300 transition-colors group">
                عرض كافة المنتجات
                <i class="fas fa-chevron-left mr-2 group-hover:-translate-x-1 transition-transform"></i>
            </a>
        </div>

        <!-- شبكة المنتجات (Responsive Product Grid) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            
            <!-- بطاقة المنتج 1 (Product Card 1) -->
            <div class="group relative flex flex-col rounded-2xl aura-glass transition-all duration-300 hover:shadow-[0_0_25px_rgba(147,51,234,0.3)] hover:-translate-y-2 overflow-hidden">
                <!-- شارة خاصة -->
                <span class="absolute top-4 right-4 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-bold px-2.5 py-1 rounded-lg z-10 shadow-lg">جديد</span>
                
                <!-- صورة المنتج مع تأثير تكبير وهفر -->
                <div class="relative w-full aspect-square overflow-hidden bg-slate-950 flex items-center justify-center">
                    <img src="https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=600&auto=format&fit=crop&q=60" alt="ساعة كلاسيكية ذكية" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center p-4">
                        <span class="text-xs text-slate-300">ساعة أنيقة متوافقة مع جميع الأنظمة</span>
                    </div>
                </div>

                <!-- تفاصيل المنتج -->
                <div class="p-6 flex-grow flex flex-col justify-between">
                    <div>
                        <span class="text-xs text-indigo-400 font-semibold uppercase tracking-wider">ساعات وإكسسوارات</span>
                        <h3 class="text-lg font-bold text-white mt-1 group-hover:text-indigo-400 transition-colors line-clamp-1">ساعة الذهب الأسود الكلاسيكية</h3>
                        <p class="text-slate-400 text-xs mt-2 line-clamp-2">ساعة يد فاخرة بتصميم كلاسيكي مع ميزات ذكية لتتبع الصحة والأنشطة اليومية بدقة فائقة.</p>
                    </div>
                    
                    <div class="mt-6">
                        <!-- السعر -->
                        <div class="flex items-baseline gap-2 mb-4">
                            <span class="text-xl font-extrabold text-white">129.99$</span>
                            <span class="text-xs text-slate-500 line-through">159.99$</span>
                        </div>

                        <!-- الأزرار -->
                        <div class="grid grid-cols-2 gap-2">
                            <a href="product_detail.php?id=1" class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-300 bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60 hover:border-slate-600 transition-all">
                                التفاصيل
                            </a>
                            <form action="cart_actions.php" method="POST" class="inline">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="product_id" value="1">
    <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-[#9333ea] to-[#06b6d4] hover:from-[#7e22ce] hover:to-[#0891b2] shadow-md shadow-[#9333ea]/30 hover:shadow-[0_0_15px_rgba(147,51,234,0.6)] transition-all duration-300">
        <i class="fas fa-shopping-cart text-[10px]"></i>
        للسلة
    </button>
</form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- بطاقة المنتج 2 (Product Card 2) -->
            <div class="group relative flex flex-col rounded-2xl aura-glass transition-all duration-300 hover:shadow-[0_0_25px_rgba(147,51,234,0.3)] hover:-translate-y-2 overflow-hidden">
                <!-- شارة التخفيض -->
                <span class="absolute top-4 right-4 bg-gradient-to-r from-red-500 to-pink-500 text-white text-xs font-bold px-2.5 py-1 rounded-lg z-10 shadow-lg">خصم 20%</span>
                
                <!-- صورة المنتج -->
                <div class="relative w-full aspect-square overflow-hidden bg-slate-950 flex items-center justify-center">
                    <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=60" alt="سماعة لاسلكية فاخرة" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center p-4">
                        <span class="text-xs text-slate-300">عزل ضوضاء فعال وصوت عالي الدقة</span>
                    </div>
                </div>

                <!-- تفاصيل المنتج -->
                <div class="p-6 flex-grow flex flex-col justify-between">
                    <div>
                        <span class="text-xs text-indigo-400 font-semibold uppercase tracking-wider">سماعات وصوتيات</span>
                        <h3 class="text-lg font-bold text-white mt-1 group-hover:text-indigo-400 transition-colors line-clamp-1">سماعة رأس ستوديو لاسلكية</h3>
                        <p class="text-slate-400 text-xs mt-2 line-clamp-2">تمنحك تجربة صوتية محيطية فريدة مع عمر بطارية يصل إلى 40 ساعة متواصلة وميكروفون مدمج.</p>
                    </div>
                    
                    <div class="mt-6">
                        <!-- السعر -->
                        <div class="flex items-baseline gap-2 mb-4">
                            <span class="text-xl font-extrabold text-white">89.99$</span>
                            <span class="text-xs text-slate-500 line-through">109.99$</span>
                        </div>

                        <!-- الأزرار -->
                        <div class="grid grid-cols-2 gap-2">
                            <a href="product_detail.php?id=2" class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-300 bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60 hover:border-slate-600 transition-all">
                                التفاصيل
                            </a>
                            <form action="cart_actions.php" method="POST" class="inline">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="product_id" value="2">
    <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-[#9333ea] to-[#06b6d4] hover:from-[#7e22ce] hover:to-[#0891b2] shadow-md shadow-[#9333ea]/30 hover:shadow-[0_0_15px_rgba(147,51,234,0.6)] transition-all duration-300">
        <i class="fas fa-shopping-cart text-[10px]"></i>
        للسلة
    </button>
</form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- بطاقة المنتج 3 (Product Card 3) -->
            <div class="group relative flex flex-col rounded-2xl aura-glass transition-all duration-300 hover:shadow-[0_0_25px_rgba(147,51,234,0.3)] hover:-translate-y-2 overflow-hidden">
                <!-- صورة المنتج -->
                <div class="relative w-full aspect-square overflow-hidden bg-slate-950 flex items-center justify-center">
                    <img src="https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=600&auto=format&fit=crop&q=60" alt="لوحة مفاتيح ميكانيكية" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center p-4">
                        <span class="text-xs text-slate-300">مفاتيح حمراء سريعة الاستجابة مع إضاءة RGB</span>
                    </div>
                </div>

                <!-- تفاصيل المنتج -->
                <div class="p-6 flex-grow flex flex-col justify-between">
                    <div>
                        <span class="text-xs text-indigo-400 font-semibold uppercase tracking-wider">معدات قيمنق</span>
                        <h3 class="text-lg font-bold text-white mt-1 group-hover:text-indigo-400 transition-colors line-clamp-1">لوحة مفاتيح ميكانيكية RGB</h3>
                        <p class="text-slate-400 text-xs mt-2 line-clamp-2">لوحة مفاتيح بتصميم مميز توفر راحة فائقة أثناء اللعب والكتابة الطويلة مع إمكانية برمجة المفاتيح.</p>
                    </div>
                    
                    <div class="mt-6">
                        <!-- السعر -->
                        <div class="flex items-baseline gap-2 mb-4">
                            <span class="text-xl font-extrabold text-white">74.50$</span>
                            <span class="text-xs text-slate-500 line-through">99.00$</span>
                        </div>

                        <!-- الأزرار -->
                        <div class="grid grid-cols-2 gap-2">
                            <a href="product_detail.php?id=3" class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-300 bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60 hover:border-slate-600 transition-all">
                                التفاصيل
                            </a>
                            <form action="cart_actions.php" method="POST" class="inline">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="product_id" value="3">
    <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-[#9333ea] to-[#06b6d4] hover:from-[#7e22ce] hover:to-[#0891b2] shadow-md shadow-[#9333ea]/30 hover:shadow-[0_0_15px_rgba(147,51,234,0.6)] transition-all duration-300">
        <i class="fas fa-shopping-cart text-[10px]"></i>
        للسلة
    </button>
</form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- بطاقة المنتج 4 (Product Card 4) -->
            <div class="group relative flex flex-col rounded-2xl aura-glass transition-all duration-300 hover:shadow-[0_0_25px_rgba(147,51,234,0.3)] hover:-translate-y-2 overflow-hidden">
                <!-- شارة الأكثر مبيعاً -->
                <span class="absolute top-4 right-4 bg-gradient-to-r from-purple-500 to-indigo-500 text-white text-xs font-bold px-2.5 py-1 rounded-lg z-10 shadow-lg">الأكثر مبيعاً</span>
                
                <!-- صورة المنتج -->
                <div class="relative w-full aspect-square overflow-hidden bg-slate-950 flex items-center justify-center">
                    <img src="https://images.unsplash.com/photo-1546054454-aa26e2b734c7?w=600&auto=format&fit=crop&q=60" alt="هاتف ذكي حديث" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-center p-4">
                        <span class="text-xs text-slate-300">ذاكرة 256 جيجابايت وكاميرا بدقة 108 ميجابكسل</span>
                    </div>
                </div>

                <!-- تفاصيل المنتج -->
                <div class="p-6 flex-grow flex flex-col justify-between">
                    <div>
                        <span class="text-xs text-indigo-400 font-semibold uppercase tracking-wider">هواتف ذكية</span>
                        <h3 class="text-lg font-bold text-white mt-1 group-hover:text-indigo-400 transition-colors line-clamp-1">هاتف ذكي برو نيو 5G</h3>
                        <p class="text-slate-400 text-xs mt-2 line-clamp-2">شاشة Super AMOLED رائعة بمعدل تحديث 120 هرتز، أداء معالج خارق وكاميرا تصوير احترافية.</p>
                    </div>
                    
                    <div class="mt-6">
                        <!-- السعر -->
                        <div class="flex items-baseline gap-2 mb-4">
                            <span class="text-xl font-extrabold text-white">699.00$</span>
                            <span class="text-xs text-slate-500 line-through">799.00$</span>
                        </div>

                        <!-- الأزرار -->
                        <div class="grid grid-cols-2 gap-2">
                            <a href="product_detail.php?id=4" class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-300 bg-slate-800/80 hover:bg-slate-800 border border-slate-700/60 hover:border-slate-600 transition-all">
                                التفاصيل
                            </a>
                            <form action="cart_actions.php" method="POST" class="inline">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="4">
                                <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-white bg-gradient-to-r from-[#9333ea] to-[#06b6d4] hover:from-[#7e22ce] hover:to-[#0891b2] shadow-md shadow-[#9333ea]/30 hover:shadow-[0_0_15px_rgba(147,51,234,0.6)] transition-all duration-300">
                                    <i class="fas fa-shopping-cart text-[10px]"></i>
                                    للسلة
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- تذييل الصفحة (Footer) بتصميم متناسق ومميز -->
<footer class="mt-auto border-t border-slate-900 bg-slate-950 py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center md:flex md:items-center md:justify-between text-slate-500">
        <p class="text-sm">
            &copy; 2026 متجر أورا (Aura Store). جميع الحقوق محفوظة.
        </p>
        <div class="mt-4 md:mt-0 flex justify-center space-x-reverse space-x-6">
            <a href="#" class="hover:text-white transition-colors"><i class="fab fa-facebook text-lg"></i></a>
            <a href="#" class="hover:text-white transition-colors"><i class="fab fa-instagram text-lg"></i></a>
            <a href="#" class="hover:text-white transition-colors"><i class="fab fa-twitter text-lg"></i></a>
            <a href="#" class="hover:text-white transition-colors"><i class="fab fa-github text-lg"></i></a>
        </div>
    </div>
</footer>

</body>
</html>
