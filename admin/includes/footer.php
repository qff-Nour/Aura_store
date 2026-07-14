        </div>
    </div>

    <!-- كود جافا سكريبت للتحكم التفاعلي -->
    <script>
        // تحديث الساعة الحالية في شريط لوحة التحكم
        function updateTime() {
            const timeSpan = document.getElementById('current-time');
            if (timeSpan) {
                const now = new Date();
                timeSpan.innerText = now.toLocaleTimeString('ar-SA', { 
                    hour: '2-digit', 
                    minute: '2-digit',
                    second: '2-digit'
                });
            }
        }
        setInterval(updateTime, 1000);
        updateTime();

        // التحكم في قائمة الهواتف
        const menuBtn = document.getElementById('admin-menu-btn');
        const closeBtn = document.getElementById('admin-close-btn');
        const mobileMenu = document.getElementById('admin-mobile-menu');

        if (menuBtn && closeBtn && mobileMenu) {
            menuBtn.addEventListener('click', () => {
                mobileMenu.classList.remove('hidden');
            });
            closeBtn.addEventListener('click', () => {
                mobileMenu.classList.add('hidden');
            });
            // إغلاق عند الضغط خارج القائمة الجانبية
            mobileMenu.addEventListener('click', (e) => {
                if (e.target === mobileMenu) {
                    mobileMenu.classList.add('hidden');
                }
            });
        }
    </script>
</body>
</html>
