<?php
// pages/planos.php - Página de planos públicos
require_once __DIR__ . '/../config/database.php';

// Busca os planos ativos
$stmt = $conn->prepare("SELECT * FROM planos WHERE ativo = 1 ORDER BY ordem ASC");
$stmt->execute();
$planos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planos - CardPro</title>
    <meta name="description" content="Escolha o plano ideal para seu cartão de visita digital. Comece grátis e evolua conforme seu negócio cresce.">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
        
        body {
            font-family: 'Poppins', sans-serif;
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
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-id-card text-white text-xl"></i>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-800">CardPro</h1>
                </div>
                
                <nav class="hidden md:flex space-x-8">
                    <a href="/" class="text-gray-600 hover:text-blue-600 transition-colors">Início</a>
                    <a href="/#recursos" class="text-gray-600 hover:text-blue-600 transition-colors">Recursos</a>
                    <a href="/planos" class="text-blue-600 font-medium">Planos</a>
                    <a href="/#contato" class="text-gray-600 hover:text-blue-600 transition-colors">Contato</a>
                </nav>
                
                <div class="flex space-x-4">
                    <a href="/login" class="btn-secondary px-6 py-2 rounded-lg font-medium">Entrar</a>
                    <a href="/registro" class="btn-primary text-white px-6 py-2 rounded-lg font-medium">Começar Grátis</a>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Hero Section -->
    <section class="py-20 bg-gradient-to-r from-blue-600 to-purple-600">
        <div class="container mx-auto px-6 text-center">
            <div class="max-w-4xl mx-auto text-white">
                <h1 class="text-5xl font-bold mb-6">Escolha o plano ideal para você</h1>
                <p class="text-xl text-blue-100 mb-8">
                    Comece grátis e evolua conforme seu negócio cresce. Todos os planos incluem 7 dias de teste grátis.
                </p>
                <div class="flex justify-center items-center space-x-6 text-blue-100">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2 text-green-300"></i>
                        <span>Sem compromisso</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2 text-green-300"></i>
                        <span>Cancele quando quiser</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2 text-green-300"></i>
                        <span>Suporte incluído</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Pricing Section -->
    <section class="py-20 bg-white">
        <div class="container mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-<?= count($planos); ?> gap-8 max-w-6xl mx-auto">
                <?php foreach ($planos as $index => $plano): ?>
                    <div class="pricing-card p-8 <?= $index === 1 ? 'featured' : ''; ?>">
                        <?php if ($index === 1): ?>
                            <div class="mt-8"></div>
                        <?php endif; ?>
                        
                        <div class="text-center mb-8">
                            <h3 class="text-2xl font-bold text-gray-800 mb-2"><?= htmlspecialchars($plano['nome']); ?></h3>
                            <div class="text-4xl font-bold text-gray-800 mb-2">
                                R$ <?= number_format($plano['preco_mensal'], 2, ',', '.'); ?>
                            </div>
                            <div class="text-gray-600">
                                <?= $plano['preco_mensal'] > 0 ? 'por mês' : 'para sempre'; ?>
                            </div>
                            <?php if ($plano['preco_anual'] > 0): ?>
                                <div class="mt-2 text-sm text-green-600">
                                    Ou R$ <?= number_format($plano['preco_anual'], 2, ',', '.'); ?>/ano (economize <?= round((1 - ($plano['preco_anual'] / 12) / $plano['preco_mensal']) * 100); ?>%)
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($plano['descricao']): ?>
                            <p class="text-gray-600 text-center mb-6"><?= htmlspecialchars($plano['descricao']); ?></p>
                        <?php endif; ?>
                        
                        <ul class="space-y-4 mb-8">
                            <?php if ($plano['max_servicos']): ?>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span>Até <?= $plano['max_servicos']; ?> serviços</span>
                                </li>
                            <?php else: ?>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span>Serviços ilimitados</span>
                                </li>
                            <?php endif; ?>
                            
                            <?php if ($plano['max_agendamentos_mes']): ?>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span><?= $plano['max_agendamentos_mes']; ?> agendamentos/mês</span>
                                </li>
                            <?php else: ?>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span>Agendamentos ilimitados</span>
                                </li>
                            <?php endif; ?>
                            
                            <li class="flex items-center">
                                <i class="fas fa-check text-green-500 mr-3"></i>
                                <span>Analytics <?= $plano['analytics_avancado'] ? 'avançado' : 'básico'; ?></span>
                            </li>
                            
                            <?php if ($plano['suporte_personalizado']): ?>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span>Suporte prioritário</span>
                                </li>
                            <?php endif; ?>
                            
                            <?php if ($plano['dominio_personalizado']): ?>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-3"></i>
                                    <span>Domínio personalizado</span>
                                </li>
                            <?php else: ?>
                                <li class="flex items-center">
                                    <i class="fas fa-times text-gray-400 mr-3"></i>
                                    <span class="text-gray-400">Domínio personalizado</span>
                                </li>
                            <?php endif; ?>
                        </ul>
                        
                        <a href="/registro?plano=<?= $plano['id']; ?>" 
                           class="<?= $index === 1 ? 'btn-primary text-white' : 'btn-secondary'; ?> w-full py-3 rounded-lg font-semibold text-center block">
                            <?= $plano['preco_mensal'] > 0 ? 'Começar Teste Grátis' : 'Começar Grátis'; ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- FAQ Section -->
            <div class="mt-20 max-w-4xl mx-auto">
                <h2 class="text-3xl font-bold text-center text-gray-800 mb-12">Perguntas Frequentes</h2>
                
                <div class="space-y-6">
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Posso cancelar a qualquer momento?</h3>
                        <p class="text-gray-600">Sim, você pode cancelar sua assinatura a qualquer momento. Não há taxas de cancelamento ou multas.</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">O que acontece após o período de teste?</h3>
                        <p class="text-gray-600">Após os 7 dias de teste grátis, sua assinatura será automaticamente renovada. Você pode cancelar antes do fim do período de teste sem cobrança.</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Posso mudar de plano depois?</h3>
                        <p class="text-gray-600">Claro! Você pode fazer upgrade ou downgrade do seu plano a qualquer momento através do seu painel de controle.</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Quais formas de pagamento vocês aceitam?</h3>
                        <p class="text-gray-600">Aceitamos cartões de crédito (Visa, Mastercard, Elo), PIX e boleto bancário.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="py-20 bg-gradient-to-r from-blue-600 to-purple-600">
        <div class="container mx-auto px-6 text-center">
            <div class="max-w-4xl mx-auto text-white">
                <h2 class="text-4xl font-bold mb-6">Ainda tem dúvidas?</h2>
                <p class="text-xl mb-8 text-blue-100">
                    Nossa equipe está pronta para ajudar você a escolher o melhor plano
                </p>
                <div class="flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-4">
                    <a href="/registro" class="bg-white text-blue-600 px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-100 transition-colors">
                        <i class="fas fa-rocket mr-2"></i>
                        Começar Teste Grátis
                    </a>
                    <a href="mailto:suporte@cardpro.com" class="border-2 border-white text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-white hover:text-blue-600 transition-colors">
                        <i class="fas fa-envelope mr-2"></i>
                        Falar com Suporte
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-16">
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
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-6">Produto</h4>
                    <ul class="space-y-3">
                        <li><a href="/#recursos" class="text-gray-400 hover:text-white transition-colors">Recursos</a></li>
                        <li><a href="/planos" class="text-gray-400 hover:text-white transition-colors">Planos</a></li>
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
</body>
</html>

