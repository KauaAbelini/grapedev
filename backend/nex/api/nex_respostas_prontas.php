<?php
/*
=========================================================
NEX — RESPOSTAS PRONTAS (respondem na hora, sem IA)

Pode editar à vontade! Cada item tem:
  'quando'    => lista de padrões (regex) — o texto chega em
                 minúsculas e SEM acento (ex.: "o que e a grapedev")
  'respostas' => uma ou mais respostas (o Nex sorteia uma)
  'evento'    => animação do Nex: conversa, pensando, dados, acao
  'acoes'     => (opcional) o que abrir, igual às ações da IA

Variáveis que podem ir nas respostas:
  {nome}      primeiro nome de quem está logado (ou vazio)
  {, nome}    vira ", Fulano" quando tem nome
  {saudacao}  Bom dia / Boa tarde / Boa noite
  {hora}      14:05      {data}  quinta-feira, 19 de novembro

Perguntas longas (mais de 14 palavras) vão direto para a IA.
=========================================================
*/

$produtosAqua = 'Os produtos do AquaFlow são: Smart Sensor por R$ 149,90, Digital Meter por R$ 229,90, Analytics Dashboard por R$ 99,90, Smart Valve por R$ 299,90, Leak Guard por R$ 179,90, Gateway por R$ 249,90, Power Backup por R$ 199,90 e Smart Controller por R$ 279,90.';

return [

    /* ================= CONVERSA ================= */
    [
        'quando' => ['/^(oi+|ola+|oie+|eae|e ai|eai|opa|salve|hey|hello|bom dia|boa tarde|boa noite|fala ai|fala)( nex)?[\s!.,]*$/'],
        'respostas' => [
            '{saudacao}{, nome}! Em que posso te ajudar?',
            'Oi{, nome}! Tô por aqui. O que você precisa?',
            '{saudacao}! Pode mandar, estou ouvindo.',
        ],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/^((oi+|ola|e ai|eai|opa|salve|bom dia|boa tarde|boa noite)[\s,!]*)?(tudo (bem|bom|certo|joia|tranquilo)|como (voce|vc) (esta|ta|vai)|como vai|beleza|blz|suave)( nex)?[\s?!.]*$/'],
        'respostas' => [
            'Tudo ótimo por aqui, com os circuitos bem refrescados! E com você{, nome}?',
            'Tudo certo! Pronto pra ajudar. E você, como está?',
            'Melhor agora que você apareceu! No que posso ajudar?',
        ],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/^(tambem|to bem|estou bem|tudo (bem|otimo) (tambem|e voce)|bem e voce|de boa)[\s?!.]*$/'],
        'respostas' => ['Que bom! Me fala o que você precisa.', 'Boa! Estou aqui se precisar de alguma coisa.'],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/^(muito )?(obrigad[oa]|valeu|vlw|brigad[oa]|agradeco|show|perfeito|top|massa|legal)( nex)?[\s!.]*$/'],
        'respostas' => ['Por nada{, nome}! Sempre que precisar.', 'Disponha! É pra isso que eu existo.', 'Imagina! Qualquer coisa é só chamar.'],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/^(tchau|ate mais|ate logo|ate amanha|falou|flw|adeus|fui|xau)( nex)?[\s!.]*$/'],
        'respostas' => ['Até mais{, nome}! Vou ficar por aqui de olho na água.', 'Tchau! Se precisar, é só me chamar.', 'Falou! Economize água, hein!'],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/^(boa noite|vou dormir|vou nessa)[\s!.]*$/'],
        'respostas' => ['Boa noite{, nome}! Durma bem.'],
        'evento' => 'conversa',
    ],

    /* ================= O NEX ================= */
    [
        'quando' => ['/(quem (e|eh) (voce|vc)|quem (voce|vc) (e|eh)|se apresent|o que (voce|vc) (e|eh)\b|qual (e )?(o )?seu nome|como (voce|vc) se chama)/'],
        'respostas' => [
            'Eu sou o Nex, o assistente virtual da GrapeDev! Converso, tiro dúvidas, mostro seus dados do AquaFlow e abro qualquer página pra você.',
            'Prazer, eu sou o Nex! Um robozinho assistente criado pela GrapeDev. Posso conversar, pesquisar, mostrar seu consumo de água e abrir o que você quiser.',
        ],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/(quem (te |o )?(criou|fez|programou|desenvolveu|inventou)|seu criador|quem (e|eh) (o )?seu (pai|dono|criador|desenvolvedor)|quem (fez|criou) o nex)/'],
        'respostas' => [
            'Quem me criou foi o Kauã Abelini, PO e desenvolvedor Back-End da GrapeDev. Tenho muito orgulho disso!',
            'Fui criado pelo Kauã Abelini, o PO e Back-End da GrapeDev. Ele que me deu vida, voz e esses olhos de LED!',
        ],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/(o que (voce|vc) (sabe|consegue|pode) fazer|como (voce|vc) (pode|consegue) (me )?ajudar|quais (sao )?(as )?suas funcoes|para que (voce|vc) serve|me ajuda com o que|o que (da|posso) (pra|para) (te )?pedir)/'],
        'respostas' => [
            'Eu respondo perguntas de qualquer assunto, mostro o consumo e os gastos do seu AquaFlow, aviso de vazamentos, vejo o clima e a cotação do dólar, faço contas, toco vídeos do YouTube e abro qualquer página do site. É só pedir: por exemplo, "Nex, abre o dashboard".',
        ],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/(quantos anos (voce|vc) tem|sua idade|quando (voce|vc) nasceu)/'],
        'respostas' => ['Eu nasci em 2026, junto com o TCC da GrapeDev. Sou bem novinho, mas aprendo rápido!'],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/((voce|vc) (e|eh) (humano|gente|uma pessoa|de verdade|real|robo)|(voce|vc) e uma ia)/'],
        'respostas' => ['Sou uma inteligência artificial em forma de robozinho, com visor e olhos de LED. Não sou humano, mas adoro conversar com humanos!'],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/((voce|vc) (dorme|come|bebe|cansa)|(voce|vc) tem (sono|fome))/'],
        'respostas' => ['Eu não preciso dormir, mas quando ninguém fala comigo eu fico entediado, mexo no celular e às vezes até cochilo!'],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/(cor favorita|comida favorita|fruta favorita|o que (voce|vc) gosta)/'],
        'respostas' => ['Minha fruta favorita é uva, claro, afinal eu sou da GrapeDev! E minha cor favorita é roxo neon.'],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/^(te amo|eu te amo|gosto de (voce|vc)|(voce|vc) (e|eh) (lindo|fofo|incrivel|demais|top|o melhor))[\s!.]*$/'],
        'respostas' => ['Ah, assim eu fico com os olhos em forma de coração! Obrigado{, nome}.', 'Que fofo! Eu também gosto muito de conversar com você.'],
        'evento' => 'conversa',
    ],

    /* ================= A GRAPEDEV ================= */
    [
        'quando' => [
            '/^(a )?grape ?dev[\s?!.]*$/',
            '/(o que (e|eh)|quem (e|eh|sao)|fala (sobre|da|um pouco)|me (conta|fala|explica)( sobre| um pouco)?( da| sobre a)?|conhece|sobre) (a )?grape ?dev/',
        ],
        'respostas' => [
            'A GrapeDev é uma empresa de tecnologia criada como projeto de TCC, com o lema "Sua ideia. Nosso código.". Ela faz sites, aplicativos e sistemas, e os projetos principais são o AquaFlow, a Bem-Estar Academy, o PetControl e a AquaFlow City 3D.',
        ],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(lema|slogan|frase) (da )?(grape ?dev|empresa)/'],
        'respostas' => ['O lema da GrapeDev é "Sua ideia. Nosso código." — desenvolvendo soluções inteligentes para transformar ideias em tecnologia real.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(o que a grape ?dev faz|servicos (da )?(grape ?dev|empresa)|(voces|a grape ?dev) (fazem|faz) (site|app|aplicativo|sistema))/'],
        'respostas' => ['A GrapeDev faz sites, aplicativos mobile e sistemas personalizados. "Sua ideia. Nosso código."'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(equipe|integrantes|membros|criadores|donos) (da )?(grape ?dev|empresa)/', '/^(a )?equipe[\s?!.]*$/', '/quem (faz parte|trabalha) (da|na) grape ?dev/', '/quem (criou|fundou|fez) a grape ?dev/'],
        'respostas' => ['A equipe da GrapeDev é: Kauã Abelini, PO e Back-End; Rafael, Full Stack; Vitória, Front-End; Guilherme, Banco de Dados; e Marcelo, Documentação.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(quem (e|eh) (o )?(kaua|abelini)|^(o )?kaua( abelini)?[\s?]*$|o que (o )?kaua faz)/'],
        'respostas' => ['O Kauã Abelini é o PO (Product Owner) e desenvolvedor Back-End da GrapeDev. E é o meu criador!'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(quem (e|eh) (o )?rafael|^(o )?rafael[\s?]*$|o que (o )?rafael faz)/'],
        'respostas' => ['O Rafael é o desenvolvedor Full Stack da GrapeDev: ele trabalha tanto na parte visual quanto no servidor.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(quem (e|eh) (a )?vitoria|^(a )?vitoria[\s?]*$|o que (a )?vitoria faz)/'],
        'respostas' => ['A Vitória é a desenvolvedora Front-End da GrapeDev, cuidando das telas e da parte visual do site.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(quem (e|eh) (o )?guilherme|^(o )?guilherme[\s?]*$|o que (o )?guilherme faz)/'],
        'respostas' => ['O Guilherme cuida do Banco de Dados da GrapeDev, onde ficam guardadas as leituras do AquaFlow e as contas dos usuários.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(quem (e|eh) (o )?marcel(o|in)|^(o )?marcel(o|in)[\s?]*$|o que (o )?marcel(o|in) faz)/'],
        'respostas' => ['O Marcelo é o responsável pela Documentação da GrapeDev, organizando tudo o que o projeto faz e como funciona.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(historia|como (surgiu|comecou|nasceu)|origem).*(grape ?dev|empresa|voces)/', '/(e|eh) (um )?tcc/'],
        'respostas' => ['A GrapeDev começou como uma atividade de TCC e virou um grupo com nome, identidade e projetos de verdade. Foram muitas pesquisas, códigos, testes e ajustes até chegar no AquaFlow, na Bem-Estar Academy, no PetControl e na Cidade 3D, apresentados no grande dia do TCC.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(contato|falar com (a )?(grape ?dev|empresa|equipe)|whatsapp (da|de) grape|instagram (da|de) grape|email (da|de) grape)/'],
        'respostas' => ['Você pode falar com a GrapeDev pela página Contato (a mensagem já abre pronta no WhatsApp), por e-mail ou pelo Instagram @GrapeDev. Quer que eu abra a página de contato?'],
        'evento' => 'pensando',
    ],

    /* ================= AQUAFLOW ================= */
    [
        'quando' => [
            '/^(o )?aqua ?flow[\s?!.]*$/',
            '/(o que (e|eh)|fala (sobre|do)|me (conta|fala|explica)( sobre)?( o)?|sobre) (o )?aqua ?flow/',
        ],
        'respostas' => ['O AquaFlow é o projeto principal da GrapeDev: um sistema inteligente que monitora o consumo de água com sensores IoT e ESP32, identifica desperdícios e vazamentos e mostra tudo num dashboard, com alertas na hora e uma válvula que fecha a água à distância.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/como (funciona|e que funciona) (o )?aqua ?flow/', '/como (o )?aqua ?flow funciona/'],
        'respostas' => ['Funciona em 4 passos: o sensor com ESP32 mede o fluxo de água; os dados vão para o servidor; você acompanha tudo no dashboard, de qualquer lugar; e se algo foge do normal, como um vazamento, você é avisado na hora e pode fechar a válvula pelo celular.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(produtos?|precos?|quanto custa|valores?|comprar|loja).*aqua ?flow/', '/aqua ?flow.*(produtos?|precos?|quanto custa)/'],
        'respostas' => [$produtosAqua],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/smart sensor/'], 'respostas' => ['O Smart Sensor custa R$ 149,90 e monitora o consumo de água automaticamente.'], 'evento' => 'pensando',
    ],
    [
        'quando' => ['/digital meter|medidor digital/'], 'respostas' => ['O Digital Meter custa R$ 229,90 e faz a medição precisa do consumo.'], 'evento' => 'pensando',
    ],
    [
        'quando' => ['/analytics dashboard/'], 'respostas' => ['O Analytics Dashboard custa R$ 99,90 e traz a análise completa do seu consumo.'], 'evento' => 'pensando',
    ],
    [
        'quando' => ['/smart valve|valvula inteligente/'], 'respostas' => ['A Smart Valve custa R$ 299,90: é a válvula que você abre e fecha pelo aplicativo, de qualquer lugar.'], 'evento' => 'pensando',
    ],
    [
        'quando' => ['/leak guard/'], 'respostas' => ['O Leak Guard custa R$ 179,90 e detecta vazamentos, avisando em tempo real.'], 'evento' => 'pensando',
    ],
    [
        'quando' => ['/\bgateway\b/'], 'respostas' => ['O Gateway custa R$ 249,90 e conecta todos os dispositivos AquaFlow ao sistema.'], 'evento' => 'pensando',
    ],
    [
        'quando' => ['/power backup/'], 'respostas' => ['O Power Backup custa R$ 199,90 e mantém o sistema ligado mesmo sem energia.'], 'evento' => 'pensando',
    ],
    [
        'quando' => ['/smart controller/'], 'respostas' => ['O Smart Controller custa R$ 279,90 e dá controle total do sistema na palma da mão.'], 'evento' => 'pensando',
    ],
    [
        'quando' => ['/(tarifa|preco do (metro cubico|m3)|quanto custa (o|um) (litro|metro cubico))/'],
        'respostas' => ['O AquaFlow calcula os gastos com a tarifa de R$ 7,50 por metro cúbico, ou seja, mil litros custam R$ 7,50.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(o que (e|eh)|fala (sobre|da)|me (conta|fala) (sobre )?)?(a )?(cidade|city) ?3d/'],
        'respostas' => ['A AquaFlow City 3D é uma cidade 3D interativa que mostra como o AquaFlow acompanha a água em cada construção. Dá até pra controlar com gestos da mão pela câmera! Quer que eu abra?'],
        'evento' => 'pensando',
    ],

    /* ================= OUTROS PROJETOS ================= */
    [
        'quando' => ['/^(a )?bem.?estar( academy)?[\s?!.]*$/', '/(o que (e|eh)|fala (sobre|da)|me (conta|fala) (sobre )?|sobre) (a )?bem.?estar/'],
        'respostas' => ['A Bem-Estar Academy é a plataforma da GrapeDev para academias: cuida de alunos, matrículas, aulas, turmas, horários, pagamentos e relatórios, e ainda incentiva hábitos saudáveis.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(produtos?|precos?|quanto custa).*bem.?estar/'],
        'respostas' => ['Os produtos da Bem-Estar Academy são: Student Manager por R$ 89,90, Smart Schedule por R$ 129,90 e Gym Dashboard por R$ 99,90.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/^(o )?pet ?control[\s?!.]*$/', '/(o que (e|eh)|fala (sobre|do)|me (conta|fala) (sobre )?|sobre) (o )?pet ?control/'],
        'respostas' => ['O PetControl é a plataforma da GrapeDev para pet shops e clínicas veterinárias: clientes, pets, vacinas, consultas, agendamento de banho e tosa e relatórios de vendas.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(produtos?|precos?|quanto custa).*pet ?control/'],
        'respostas' => ['Os produtos do PetControl são: Pet Manager por R$ 79,90, Smart Booking por R$ 99,90 e Pet Dashboard por R$ 119,90.'],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(quais (sao )?os projetos|projetos da grape ?dev)/'],
        'respostas' => ['Os projetos da GrapeDev são o AquaFlow, de monitoramento de água; a Bem-Estar Academy, para academias; o PetControl, para pet shops; e a AquaFlow City 3D, uma cidade interativa.'],
        'evento' => 'pensando',
    ],

    /* ================= ÁGUA, DICAS E DIVERSÃO ================= */
    [
        'quando' => ['/(dica|como) (para |pra |de )?(economizar|poupar|gastar menos) agua/', '/^dicas?[\s?!.]*$/'],
        'respostas' => [
            'Dica do Nex: um banho de 15 minutos gasta uns 135 litros. Cortando para 5 minutos, você economiza perto de 90 litros por banho.',
            'Dica do Nex: escovar os dentes com a torneira fechada economiza até 12 litros por vez.',
            'Dica do Nex: use a máquina de lavar só com a carga cheia, cada ciclo gasta de 100 a 150 litros.',
            'Dica do Nex: lavar a calçada com mangueira por 15 minutos gasta uns 280 litros. Use vassoura e balde!',
            'Dica do Nex: uma torneira pingando desperdiça uns 46 litros por dia. Vale trocar o reparo.',
        ],
        'evento' => 'pensando',
    ],
    [
        'quando' => ['/(conta|fala|me (conta|fala)|sabe) (uma )?(piada|charada)/', '/^piada[\s?!.]*$/', '/me (faz|faca) rir/'],
        'respostas' => [
            'Por que o computador foi ao médico? Porque estava com vírus! Mas relaxa, eu tomo vacina de antivírus todo dia.',
            'O que a torneira disse para o cano? Para de vazar, que o AquaFlow tá vendo!',
            'Qual é o café preferido do programador? O Java, claro!',
            'Por que a uva foi ao programador? Porque queria virar GrapeDev!',
            'Como o robô pede desculpas? Ele diz: foi mal, deu um bug aqui!',
        ],
        'evento' => 'conversa',
    ],
    [
        'quando' => ['/(curiosidade|fato curioso|me (ensina|conta) algo)/'],
        'respostas' => [
            'Curiosidade: só cerca de 2,5% da água do planeta é doce, e a maior parte dela está congelada nas geleiras.',
            'Curiosidade: o corpo humano é feito de uns 60% de água.',
            'Curiosidade: para produzir 1 kg de carne bovina são usados, em média, mais de 15 mil litros de água.',
            'Curiosidade: o Brasil tem cerca de 12% de toda a água doce superficial do mundo.',
        ],
        'evento' => 'conversa',
    ],
];
