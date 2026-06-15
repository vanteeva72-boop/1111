<?php
require_once 'includes/db.php';
require_once 'includes/header.php';
?>

<!-- Hero секция страницы "О компании" - текст слева, одинаковые отступы -->
<div style="background: #0a0f1e; padding-top: 60px; padding-bottom: 60px;">
    <div class="max-w-7xl mx-auto px-6">
        <div class="chip mb-2" style="display: inline-flex;">О нас</div>
        <h1 class="mb-1" style="font-family: Inter, sans-serif; font-weight: 800; font-size: clamp(1.8rem, 4vw, 2.5rem); color: #fff; letter-spacing: -0.03em; line-height: 1.1;">О компании</h1>
        <p style="color: rgba(255,255,255,0.5); font-size: 0.9rem; max-width: 520px;">Строим инфраструктуру Москвы с 1953 года.</p>
    </div>
</div>

<!-- Секция "История" -->
<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
        <div>
            <div class="text-blue-600 font-semibold text-sm uppercase tracking-wider mb-2">История</div>
            <div class="w-12 h-1 bg-blue-600 mb-4"></div>
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6">Миссия и история</h2>
            <p style="color: #6b7896; line-height: 1.75; margin-bottom: 12px;">Официальную историю АО «УРСТ» ведет с 1953 года, с реорганизации Краснопресненского ремонтно-строительного треста.</p>
            <p style="color: #6b7896; line-height: 1.75; margin-bottom: 12px;">За двадцать последующих лет трест серьезно расширил сферу своих компетенций: к началу 1980-х в его составе было уже пять управлений: 3 строительных и 2 ремонтных. В штате насчитывалось порядка 1700 работников, а показатели сдачи жилья достигли 60–75 тысяч квадратных метров в год.</p>
            <p style="color: #6b7896; line-height: 1.75; margin-bottom: 12px;">В 2013 году сложилось современное наименование предприятия — из Государственного Унитарного Предприятия города Москвы «Управление развития строительных технологий» оно было преобразовано в АО «УРСТ». Единственным акционером АО «УРСТ» является акционерное общество «Мосинжпроект» со 100%-ой долей уставного капитала.</p>
            <p style="color: #6b7896; line-height: 1.75; margin-bottom: 16px;">АО «УРСТ» зарекомендовало себя как надёжного партнера и качественного исполнителя строительных работ на самых сложных направлениях.</p>
            <p style="color: #6b7896; line-height: 1.75;">Наша миссия — создавать объекты, которые служат людям десятилетиями: надёжные, функциональные, современные.</p>
            <div class="flex flex-wrap gap-8 mt-10">
                <div>
                    <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.75rem; color: #0a0f1e; letter-spacing: -0.03em;">2013</div>
                    <div style="font-size: 0.8rem; color: #6b7896; margin-top: 2px;">Год основания</div>
                </div>
                <div>
                    <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.75rem; color: #0a0f1e; letter-spacing: -0.03em;">120+</div>
                    <div style="font-size: 0.8rem; color: #6b7896; margin-top: 2px;">Объектов сдано</div>
                </div>
                <div>
                    <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.75rem; color: #0a0f1e; letter-spacing: -0.03em;">350 км</div>
                    <div style="font-size: 0.8rem; color: #6b7896; margin-top: 2px;">Тоннелей и дорог</div>
                </div>
            </div>
        </div>
        <div class="relative">
            <img src="/urst/assets/images/about-image.jpg" alt="АО УРСТ" class="w-full object-cover rounded-2xl" style="height: 400px;" onerror="this.src='https://placehold.co/600x400/1a2a45/3385ff?text=about-image.jpg'">
            <div class="absolute -bottom-5 -right-5 px-6 py-4 rounded-xl text-white" style="background: #0066ff; box-shadow: 0 12px 32px rgba(0,102,255,0.4);">
                <div style="font-family: Inter, sans-serif; font-weight: 800; font-size: 1.8rem;">13</div>
                <div style="font-size: 0.7rem; letter-spacing: 0.1em; opacity: 0.8;">ЛЕТ ОПЫТА</div>
            </div>
        </div>
    </div>
</section>

<!-- Секция "Ценности" -->
<section class="py-20" style="background: #f7f8fc;">
    <div class="max-w-7xl mx-auto px-6">
        <div class="text-center mb-12">
            <div class="text-blue-600 font-semibold text-sm uppercase tracking-wider mb-2">Ценности</div>
            <h2 class="text-3xl md:text-4xl font-bold text-gray-900">Наши принципы</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="card-lift bg-white p-6 rounded-2xl text-center" style="border: 1px solid #e4e8f0;">
                <div class="flex items-center justify-center" style="width: 52px; height: 52px; border-radius: 14px; background: rgba(0,102,255,0.08); margin: 0 auto 16px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #0066ff;"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
                </div>
                <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.9rem; color: #0a0f1e; margin-bottom: 6px;">Надёжность</h3>
                <p style="font-size: 0.82rem; color: #6b7896; line-height: 1.6;">13 лет на рынке — каждый объект строится в срок и с гарантией.</p>
            </div>
            <div class="card-lift bg-white p-6 rounded-2xl text-center" style="border: 1px solid #e4e8f0;">
                <div class="flex items-center justify-center" style="width: 52px; height: 52px; border-radius: 14px; background: rgba(0,102,255,0.08); margin: 0 auto 16px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #0066ff;"><path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path><circle cx="12" cy="8" r="6"></circle></svg>
                </div>
                <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.9rem; color: #0a0f1e; margin-bottom: 6px;">Качество</h3>
                <p style="font-size: 0.82rem; color: #6b7896; line-height: 1.6;">Международные стандарты ISO, современные технологии и материалы.</p>
            </div>
            <div class="card-lift bg-white p-6 rounded-2xl text-center" style="border: 1px solid #e4e8f0;">
                <div class="flex items-center justify-center" style="width: 52px; height: 52px; border-radius: 14px; background: rgba(0,102,255,0.08); margin: 0 auto 16px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #0066ff;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                </div>
                <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.9rem; color: #0a0f1e; margin-bottom: 6px;">Команда</h3>
                <p style="font-size: 0.82rem; color: #6b7896; line-height: 1.6;">Опытные инженеры, строители, проектировщики.</p>
            </div>
            <div class="card-lift bg-white p-6 rounded-2xl text-center" style="border: 1px solid #e4e8f0;">
                <div class="flex items-center justify-center" style="width: 52px; height: 52px; border-radius: 14px; background: rgba(0,102,255,0.08); margin: 0 auto 16px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #0066ff;"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline><polyline points="16 7 22 7 22 13"></polyline></svg>
                </div>
                <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.9rem; color: #0a0f1e; margin-bottom: 6px;">Развитие</h3>
                <p style="font-size: 0.82rem; color: #6b7896; line-height: 1.6;">Постоянное инвестирование в оборудование и обучение персонала.</p>
            </div>
        </div>
    </div>
</section>

<!-- Секция "Руководство" -->
<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-6">
        <div class="text-blue-600 font-semibold text-sm uppercase tracking-wider mb-2">Команда</div>
        <div class="w-12 h-1 bg-blue-600 mb-4"></div>
        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-10">Руководство</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="card-lift rounded-2xl overflow-hidden" style="border: 1px solid #e4e8f0;">
                <div style="height: 4px; background: #0066ff;"></div>
                <div class="p-6">
                    <div class="flex items-center justify-center text-white mb-4" style="width: 44px; height: 44px; border-radius: 12px; background: #0066ff; font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem;">С</div>
                    <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.88rem; color: #0a0f1e;">Смирнов Игорь</h3>
                    <div style="font-size: 0.78rem; color: #0066ff; font-weight: 600; margin: 4px 0;">Генеральный директор</div>
                    <div style="font-size: 0.75rem; color: #6b7896;">20 лет в строительстве</div>
                </div>
            </div>
            <div class="card-lift rounded-2xl overflow-hidden" style="border: 1px solid #e4e8f0;">
                <div style="height: 4px; background: #0066ff;"></div>
                <div class="p-6">
                    <div class="flex items-center justify-center text-white mb-4" style="width: 44px; height: 44px; border-radius: 12px; background: #0066ff; font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem;">Е</div>
                    <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.88rem; color: #0a0f1e;">Елена Миронова</h3>
                    <div style="font-size: 0.78rem; color: #0066ff; font-weight: 600; margin: 4px 0;">Главный инженер</div>
                    <div style="font-size: 0.75rem; color: #6b7896;">15 лет в отрасли</div>
                </div>
            </div>
            <div class="card-lift rounded-2xl overflow-hidden" style="border: 1px solid #e4e8f0;">
                <div style="height: 4px; background: #0066ff;"></div>
                <div class="p-6">
                    <div class="flex items-center justify-center text-white mb-4" style="width: 44px; height: 44px; border-radius: 12px; background: #0066ff; font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem;">А</div>
                    <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.88rem; color: #0a0f1e;">Алексей Варшавский</h3>
                    <div style="font-size: 0.78rem; color: #0066ff; font-weight: 600; margin: 4px 0;">Директор по проектам</div>
                    <div style="font-size: 0.75rem; color: #6b7896;">12 лет в управлении</div>
                </div>
            </div>
            <div class="card-lift rounded-2xl overflow-hidden" style="border: 1px solid #e4e8f0;">
                <div style="height: 4px; background: #0066ff;"></div>
                <div class="p-6">
                    <div class="flex items-center justify-center text-white mb-4" style="width: 44px; height: 44px; border-radius: 12px; background: #0066ff; font-family: Inter, sans-serif; font-weight: 800; font-size: 1.1rem;">И</div>
                    <h3 style="font-family: Inter, sans-serif; font-weight: 700; font-size: 0.88rem; color: #0a0f1e;">Ирина Федотова</h3>
                    <div style="font-size: 0.78rem; color: #0066ff; font-weight: 600; margin: 4px 0;">Финансовый директор</div>
                    <div style="font-size: 0.75rem; color: #6b7896;">10 лет в финансах</div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>