</main>

<footer style="background: #05091a; border-top: 1px solid rgba(255, 255, 255, 0.05);">
    <div class="max-w-7xl mx-auto px-6 py-12">
        <!-- Одна строка с логотипом, навигацией и контактами -->
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 40px;">
            
            <!-- Логотип и описание -->
            <div style="max-width: 250px;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                    <img src="/urst/assets/images/logo.png" alt="АО УРСТ" style="height: 35px; width: auto; border-radius: 8px;">
                    <div>
                        <div style="font-weight: 800; font-size: 1rem; color: #fff;">АО УРСТ</div>
                        <div style="font-size: 0.65rem; color: rgba(255,255,255,0.6);">с 2013 года</div>
                    </div>
                </div>
                <p style="font-size: 0.75rem; color: rgba(255,255,255,0.6); line-height: 1.5; margin: 0;">Полный цикл строительства от проектирования до сдачи объекта.</p>
            </div>
            
            <!-- Навигация -->
            <div>
                <div style="font-size: 0.7rem; font-weight: 700; color: rgba(255,255,255,0.6); text-transform: uppercase; margin-bottom: 12px; letter-spacing: 1px;">Навигация</div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <a href="/urst/index.php" class="footer-link" style="font-size: 0.85rem; color: rgba(255,255,255,0.6); text-decoration: none; transition: color 0.3s ease;">Главная</a>
                    <a href="/urst/about.php" class="footer-link" style="font-size: 0.85rem; color: rgba(255,255,255,0.6); text-decoration: none; transition: color 0.3s ease;">О компании</a>
                    <a href="/urst/projects.php" class="footer-link" style="font-size: 0.85rem; color: rgba(255,255,255,0.6); text-decoration: none; transition: color 0.3s ease;">Проекты</a>
                    <a href="/urst/news.php" class="footer-link" style="font-size: 0.85rem; color: rgba(255,255,255,0.6); text-decoration: none; transition: color 0.3s ease;">Новости</a>
                </div>
            </div>
            
            <!-- Контакты -->
            <div>
                <div style="font-size: 0.7rem; font-weight: 700; color: rgba(255,255,255,0.6); text-transform: uppercase; margin-bottom: 12px; letter-spacing: 1px;">Контакты</div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: rgba(255,255,255,0.6);"><i class="fas fa-phone-alt text-xs" style="width: 16px;"></i> +7 (495) 940-07-03</div>
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: rgba(255,255,255,0.6);"><i class="fas fa-envelope text-xs" style="width: 16px;"></i> info@ao-urst.ru</div>
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; color: rgba(255,255,255,0.6);"><i class="fas fa-map-marker-alt text-xs" style="width: 16px;"></i> г. Москва, ул. Климашкина 22 с 2</div>
                </div>
            </div>
            
            <!-- Пустой блок для выравнивания -->
            <div style="width: 1px;"></div>
        </div>
        
        <!-- Нижняя строка с копирайтом и логотипом Мосинжпроект -->
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.06); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 15px;">
            <div style="font-size: 0.75rem; color: rgba(255,255,255,0.5);">© 2026 АО «УРСТ». Все права защищены.</div>
            <div class="flex items-center gap-3" style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 0.75rem; color: rgba(255,255,255,0.6);">Входит в группу</span>
                <img src="/urst/assets/images/mos_inj.png" alt="Мосинжпроект" style="height: 30px; width: auto;" onerror="this.src='https://placehold.co/100x30/0066ff/white?text=Мосинжпроект'">
            </div>
        </div>
    </div>
</footer>

<style>
    /* Эффект при наведении на ссылки в футере */
    .footer-link {
        position: relative;
        display: inline-block;
    }
    
    .footer-link:hover {
        color: white !important;
    }
    
    .footer-link::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 0;
        height: 2px;
        background: #0066ff;
        transition: width 0.3s ease;
    }
    
    .footer-link:hover::after {
        width: 100%;
    }
</style>

</body>
</html>