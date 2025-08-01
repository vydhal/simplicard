<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CardPro - Cartões de Visita Digitais Profissionais</title>
    <meta name="description" content="Crie seu cartão de visita digital profissional. Compartilhe seus contatos, serviços e redes sociais de forma moderna e eficiente.">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
        }
        
        .hero-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .hero-bg::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('/assets/images/hero-bg.png') center/cover;
            opacity: 0.1;
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .feature-card {
            transition: all 0.3s ease;
            background: white;
            border-radius: 20px;
            overflow: hidden;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        
        .pricing-card {
            transition: all 0.3s ease;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            position: relative;
        }
        
        .pricing-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .pricing-card.featured {
            border: 3px solid #667eea;
            transform: scale(1.05);
        }
        
        .pricing-card.featured::before {
            content: 'MAIS POPULAR';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 8px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 1px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            border: 2px solid #667eea;
            color: #667eea;
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }
        
        .floating-animation {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }
        
        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="bg-white shadow-sm fixed w-full top-0 z-50">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-id-card text-white text-xl"></i>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-800">CardPro</h1>
                </div>
                
                <nav class="hidden md:flex space-x-8">
                    <a href="#inicio" class="text-gray-600 hover:text-blue-600 transition-colors">Início</a>
                    <a href="#recursos" class="text-gray-600 hover:text-blue-600 transition-colors">Recursos</a>
                    <a href="#planos" class="text-gray-600 hover:text-blue-600 transition-colors">Planos</a>
                    <a href="#contato" class="text-gray-600 hover:text-blue-600 transition-colors">Contato</a>
                </nav>
                
                <div class="flex space-x-4">
                    <a href="/login" class="btn-secondary px-6 py-2 rounded-lg font-medium">Entrar</a>
                    <a href="/registro" class="btn-primary text-white px-6 py-2 rounded-lg font-medium">Começar Grátis</a>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Hero Section -->
    <section id="inicio" class="hero-bg min-h-screen flex items-center pt-20">
        <div class="container mx-auto px-6">
            <div class="hero-content grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="text-white">
                    <h1 class="text-5xl lg:text-6xl font-bold mb-6 leading-tight">
                        Seu Cartão de Visita
                        <span class="text-yellow-300">Digital</span>
                        Profissional
                    </h1>
                    <p class="text-xl mb-8 text-blue-100 leading-relaxed">
                        Crie, personalize e compartilhe seu cartão de visita digital. 
                        Conecte-se com clientes de forma moderna e eficiente.
                    </p>
                    <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
                        <a href="/registro" class="btn-primary text-white px-8 py-4 rounded-lg font-semibold text-lg flex items-center justify-center">
                            <i class="fas fa-rocket mr-2"></i>
                            Começar Grátis
                        </a>
                        <a href="#recursos" class="btn-secondary bg-white text-blue-600 px-8 py-4 rounded-lg font-semibold text-lg flex items-center justify-center">
                            <i class="fas fa-play mr-2"></i>
                            Ver Demonstração
                        </a>
                    </div>
                    <div class="mt-8 flex items-center space-x-6 text-blue-100">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle mr-2 text-green-300"></i>
                            <span>7 dias grátis</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-check-circle mr-2 text-green-300"></i>
                            <span>Sem cartão de crédito</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-check-circle mr-2 text-green-300"></i>
                            <span>Suporte 24/7</span>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-center">
                    <div class="floating-animation">
                        <img src="/assets/images/hero-bg.png" alt="Cartão Digital" class="w-full max-w-md rounded-2xl shadow-2xl">
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section id="recursos" class="py-20 bg-gray-50">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16 fade-in">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Por que escolher o CardPro?</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Oferecemos as melhores ferramentas para criar e gerenciar seu cartão de visita digital profissional
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="feature-card p-8 text-center fade-in">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-mobile-alt text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">100% Responsivo</h3>
                    <p class="text-gray-600">
                        Seu cartão funciona perfeitamente em qualquer dispositivo - smartphone, tablet ou desktop.
                    </p>
                </div>
                
                <div class="feature-card p-8 text-center fade-in">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-share-alt text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Compartilhamento Fácil</h3>
                    <p class="text-gray-600">
                        Compartilhe via QR Code, link direto ou redes sociais. Seus clientes acessam em segundos.
                    </p>
                </div>
                
                <div class="feature-card p-8 text-center fade-in">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-chart-line text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Analytics Avançado</h3>
                    <p class="text-gray-600">
                        Acompanhe visualizações, cliques e conversões. Entenda como seus clientes interagem.
                    </p>
                </div>
                
                <div class="feature-card p-8 text-center fade-in">
                    <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-calendar-alt text-yellow-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Agendamento Online</h3>
                    <p class="text-gray-600">
                        Permita que clientes agendem serviços diretamente pelo seu cartão digital.
                    </p>
                </div>
                
                <div class="feature-card p-8 text-center fade-in">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-palette text-red-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Personalização Total</h3>
                    <p class="text-gray-600">
                        Customize cores, fontes, layout e adicione sua marca. Seu cartão, sua identidade.
                    </p>
                </div>
                
                <div class="feature-card p-8 text-center fade-in">
                    <div class="w-16 h-16 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-shield-alt text-indigo-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Seguro e Confiável</h3>
                    <p class="text-gray-600">
                        Seus dados estão protegidos com criptografia SSL e backup automático na nuvem.
                    </p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Pricing Section -->
    <section id="planos" class="py-20 bg-white">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16 fade-in">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Escolha o plano ideal para você</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Comece grátis e evolua conforme seu negócio cresce
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-6xl mx-auto">
                <!-- Plano Gratuito -->
                <div class="pricing-card p-8 fade-in">
                    <div class="text-center mb-8">
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">Gratuito</h3>
                        <div class="text-4xl font-bold text-gray-800 mb-2">R$ 0</div>
                        <div class="text-gray-600">Para sempre</div>
                    </div>
                    
                    <ul class="space-y-4 mb-8">
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>1 cartão digital</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Até 3 serviços</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>10 agendamentos/mês</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Analytics básico</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-times text-gray-400 mr-3"></i>
                            <span class="text-gray-400">Domínio personalizado</span>
                        </li>
                    </ul>
                    
                    <a href="/registro" class="btn-secondary w-full py-3 rounded-lg font-semibold text-center block">
                        Começar Grátis
                    </a>
                </div>
                
                <!-- Plano Profissional -->
                <div class="pricing-card featured p-8 fade-in">
                    <div class="text-center mb-8 mt-8">
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">Profissional</h3>
                        <div class="text-4xl font-bold text-gray-800 mb-2">R$ 29,90</div>
                        <div class="text-gray-600">por mês</div>
                    </div>
                    
                    <ul class="space-y-4 mb-8">
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Cartões ilimitados</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Até 10 serviços</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>100 agendamentos/mês</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Analytics avançado</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Suporte prioritário</span>
                        </li>
                    </ul>
                    
                    <a href="/registro" class="btn-primary text-white w-full py-3 rounded-lg font-semibold text-center block">
                        Começar Teste Grátis
                    </a>
                </div>
                
                <!-- Plano Empresarial -->
                <div class="pricing-card p-8 fade-in">
                    <div class="text-center mb-8">
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">Empresarial</h3>
                        <div class="text-4xl font-bold text-gray-800 mb-2">R$ 59,90</div>
                        <div class="text-gray-600">por mês</div>
                    </div>
                    
                    <ul class="space-y-4 mb-8">
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Tudo do Profissional</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Serviços ilimitados</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Agendamentos ilimitados</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>Domínio personalizado</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-check text-green-500 mr-3"></i>
                            <span>API personalizada</span>
                        </li>
                    </ul>
                    
                    <a href="/registro" class="btn-secondary w-full py-3 rounded-lg font-semibold text-center block">
                        Começar Teste Grátis
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="py-20 bg-gradient-to-r from-blue-600 to-purple-600">
        <div class="container mx-auto px-6 text-center">
            <div class="max-w-4xl mx-auto text-white fade-in">
                <h2 class="text-4xl font-bold mb-6">Pronto para revolucionar seu networking?</h2>
                <p class="text-xl mb-8 text-blue-100">
                    Junte-se a milhares de profissionais que já modernizaram seus cartões de visita
                </p>
                <div class="flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-4">
                    <a href="/registro" class="bg-white text-blue-600 px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-100 transition-colors">
                        <i class="fas fa-rocket mr-2"></i>
                        Começar Agora - Grátis
                    </a>
                    <a href="#contato" class="border-2 border-white text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-white hover:text-blue-600 transition-colors">
                        <i class="fas fa-phone mr-2"></i>
                        Falar com Vendas
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer id="contato" class="bg-gray-900 text-white py-16">
        <div class="container mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-id-card text-white text-xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold">CardPro</h3>
                    </div>
                    <p class="text-gray-400 mb-6">
                        A plataforma mais completa para criar e gerenciar cartões de visita digitais profissionais.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-white transition-colors">
                            <i class="fab fa-facebook text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition-colors">
                            <i class="fab fa-instagram text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition-colors">
                            <i class="fab fa-linkedin text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white transition-colors">
                            <i class="fab fa-twitter text-xl"></i>
                        </a>
                    </div>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-6">Produto</h4>
                    <ul class="space-y-3">
                        <li><a href="#recursos" class="text-gray-400 hover:text-white transition-colors">Recursos</a></li>
                        <li><a href="#planos" class="text-gray-400 hover:text-white transition-colors">Planos</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Integrações</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">API</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-6">Suporte</h4>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Central de Ajuda</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Tutoriais</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Contato</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Status</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-6">Empresa</h4>
                    <ul class="space-y-3">
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Sobre</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Blog</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Carreiras</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition-colors">Privacidade</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-800 mt-12 pt-8 text-center">
                <p class="text-gray-400">
                    © 2025 CardPro. Todos os direitos reservados.
                </p>
            </div>
        </div>
    </footer>
    
    <script>
        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Fade in animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, observerOptions);
        
        document.querySelectorAll('.fade-in').forEach(el => {
            observer.observe(el);
        });
        
        // Mobile menu toggle (if needed)
        const mobileMenuButton = document.querySelector('[data-mobile-menu]');
        const mobileMenu = document.querySelector('[data-mobile-menu-content]');
        
        if (mobileMenuButton && mobileMenu) {
            mobileMenuButton.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }
    </script>
</body>
</html>

