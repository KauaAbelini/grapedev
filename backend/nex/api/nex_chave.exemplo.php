<?php
/*
=========================================================
NEX — CHAVES DAS INTELIGÊNCIAS ARTIFICIAIS (EXEMPLO)
=========================================================
Copie este arquivo com o nome  nex_chave.php  (na mesma pasta)
e coloque as suas chaves lá. O nex_chave.php NÃO vai para o
GitHub (está no .gitignore), então as chaves ficam só no seu PC.

COMO O NEX USA AS IAs
Ele manda a pergunta para várias IAs AO MESMO TEMPO e usa a
primeira que responder ("corrida"). Quanto mais chaves, mais
rápido e mais difícil ele ficar sem resposta. Deixe vazio ('')
o que você não tiver.

ONDE PEGAR AS CHAVES (todas têm plano grátis, menos OpenAI e DeepSeek)
  Groq        (a MAIS RÁPIDA)  https://console.groq.com/keys
  Cerebras    (muito rápida)   https://cloud.cerebras.ai  -> API Keys
  Gemini      (Google)         https://aistudio.google.com/apikey
  Mistral                      https://console.mistral.ai/api-keys
  OpenRouter  (modelos :free)  https://openrouter.ai/keys
  DeepSeek    (pago, barato)   https://platform.deepseek.com/api_keys
  OpenAI      (pago)           https://platform.openai.com/api-keys

Se um modelo sair do ar, o Nex procura sozinho outro modelo da
mesma IA e passa a usar ele.

Para conferir quais IAs estão ligadas, abra no navegador:
  http://localhost/grapedev/backend/nex/api/nex_chat.php?status=1
*/

return [
    // IA que entra primeiro na corrida (groq, cerebras, gemini, mistral, openrouter, deepseek, openai)
    'provedor' => 'groq',

    // quantas IAs disputam cada pergunta ao mesmo tempo (3 é um bom número)
    'ias_ao_mesmo_tempo' => 3,

    // cidade usada no clima quando a pessoa não fala qual ("Nex, vai chover?")
    'cidade_padrao' => 'Mococa',

    'groq_chave'  => '',
    'groq_modelo' => 'openai/gpt-oss-20b',

    'cerebras_chave'  => '',
    'cerebras_modelo' => 'gpt-oss-120b',

    'gemini_chave'  => '',
    // Se este modelo não existir mais, o Nex tenta outros modelos "flash" sozinho.
    'gemini_modelo' => 'gemini-3.1-flash-lite',

    'mistral_chave'  => '',
    'mistral_modelo' => 'mistral-small-latest',

    'openrouter_chave'  => '',
    'openrouter_modelo' => 'openai/gpt-oss-20b:free',

    'deepseek_chave'  => '',
    'deepseek_modelo' => 'deepseek-chat',

    'openai_chave'  => '',
    'openai_modelo' => 'gpt-4o-mini',
];
