/*
  =====================================================
  AQUAFLOW — ESP32
  Sensor de fluxo (YF-S201) + válvula solenoide (relé)

  - Conta o fluxo de água e envia vazão (L/min) e consumo (L)
    para o site a cada 5 s -> aparece no Dashboard e no app.
  - Pergunta ao site a cada 1 s se alguém apertou o botão
    "Abrir/Fechar válvula" no site ou no app, aciona o relé
    na hora e confirma o novo estado (o botão mostra "confirmado").
  - Guarda o estado da válvula e o total de litros na memória:
    se faltar energia, volta do jeito que estava.

  Servidor: https://grapedev.com.br (o mesmo do site e do app)

  Bibliotecas: WiFi, WiFiClientSecure, HTTPClient, Preferences
               (já vêm com a placa ESP32) e ArduinoJson (v7)
               -> Ferramentas > Gerenciar bibliotecas > "ArduinoJson"
  Placa: "ESP32 Dev Module" (ou a sua)

  LIGAÇÕES
   Sensor YF-S201: vermelho 5V | preto GND | amarelo -> D4 (GPIO 4), com resistor de 10k
   Relé:           VCC | GND | IN -> D5 (GPIO 5)
   Solenoide:      no contato COM/NA do relé, com a fonte dela (12 V)
  =====================================================
*/
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <Preferences.h>
#include <ArduinoJson.h>

// ---------- AJUSTE AQUI ----------
const char* WIFI_NOME  = "SUA_REDE";
const char* WIFI_SENHA = "SUA_SENHA";

const char* SERVIDOR = "https://grapedev.com.br/backend/api/receber_leitura.php";
const char* TOKEN    = "AquaFlow-ESP32-Grape-2026-8f72";   // o mesmo do receber_leitura.php
const char* FIRMWARE = "2.0.0";

const int  PINO_SENSOR = 4;    // D4
const int  PINO_RELE   = 5;    // D5
const bool RELE_ATIVO_EM_LOW = false;             // o seu relé liga com HIGH (troque para true se ficar invertido)
const bool SOLENOIDE_NORMALMENTE_FECHADA = true;  // NF: só deixa a água passar energizada

// YF-S201: frequência (Hz) = 7.5 x vazão (L/min)  ->  ~450 pulsos por litro
const float PULSOS_POR_LITRO = 450.0;

const unsigned long INTERVALO_LEITURA_MS = 5000;  // envia vazão/consumo
const unsigned long INTERVALO_VALVULA_MS = 1000;  // pergunta se tem comando
// ----------------------------------

volatile unsigned long pulsos = 0;
float litrosTotais = 0;
float vazaoAtual = 0;
bool valvulaAberta = true;
bool confirmarAgora = false;

unsigned long ultimaLeitura = 0;
unsigned long ultimaConsultaValvula = 0;
unsigned long ultimoSalvamento = 0;
float litrosSalvos = 0;

WiFiClientSecure clienteSeguro;
HTTPClient http;
Preferences memoria;

void IRAM_ATTR contarPulso() { pulsos++; }

// ---------- válvula ----------
void aplicarValvula(bool abrir) {
  bool energizar = SOLENOIDE_NORMALMENTE_FECHADA ? abrir : !abrir;
  bool nivel = RELE_ATIVO_EM_LOW ? !energizar : energizar;
  digitalWrite(PINO_RELE, nivel ? HIGH : LOW);
  if (valvulaAberta != abrir) {
    valvulaAberta = abrir;
    memoria.putBool("valvula", abrir);
  }
  Serial.printf(">> Valvula %s\n", abrir ? "ABERTA" : "FECHADA");
}

// ---------- Wi-Fi ----------
void conectarWiFi() {
  if (WiFi.status() == WL_CONNECTED) return;
  Serial.print("Conectando ao Wi-Fi");
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_NOME, WIFI_SENHA);
  unsigned long inicio = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - inicio < 15000) {
    delay(400);
    Serial.print(".");
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.printf("\nWi-Fi ok: %s (sinal %d dBm)\n", WiFi.localIP().toString().c_str(), WiFi.RSSI());
  } else {
    Serial.println("\nSem Wi-Fi. A valvula continua no ultimo estado; tento de novo.");
  }
}

// ---------- conversa com o site ----------
// Envia o JSON e trata o comando da válvula que vier na resposta.
bool enviar(JsonDocument& envio) {
  if (WiFi.status() != WL_CONNECTED) return false;

  envio["valvula"] = valvulaAberta ? "aberta" : "fechada";
  String corpo;
  serializeJson(envio, corpo);

  bool https = String(SERVIDOR).startsWith("https");
  bool ok = https ? http.begin(clienteSeguro, SERVIDOR) : http.begin(SERVIDOR);
  if (!ok) { Serial.println("Endereco do servidor invalido."); return false; }

  http.setReuse(true);          // mantém a conexão aberta: respostas mais rápidas
  http.setTimeout(10000);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-Device-Token", TOKEN);
  int codigo = http.POST(corpo);

  bool sucesso = false;
  if (codigo == 200) {
    JsonDocument resp;
    if (!deserializeJson(resp, http.getString())) {
      sucesso = true;
      const char* cmd = resp["valvula"]["comando"] | "";
      if (strcmp(cmd, "fechar") == 0 && valvulaAberta) {
        Serial.println("Comando do site/app: FECHAR");
        aplicarValvula(false);
        confirmarAgora = true;
      } else if (strcmp(cmd, "abrir") == 0 && !valvulaAberta) {
        Serial.println("Comando do site/app: ABRIR");
        aplicarValvula(true);
        confirmarAgora = true;
      }
    }
  } else if (codigo == 401) {
    Serial.println("Servidor recusou o TOKEN do sensor (confira receber_leitura.php).");
  } else if (codigo == 301 || codigo == 302) {
    Serial.println("Redirecionado: use o endereco https:// do site.");
  } else {
    Serial.printf("Erro HTTP %d (%s)\n", codigo, http.errorToString(codigo).c_str());
  }
  http.end();
  return sucesso;
}

void enviarLeitura() {
  float segundos = (millis() - ultimaLeitura) / 1000.0;
  ultimaLeitura = millis();

  noInterrupts();
  unsigned long p = pulsos;
  pulsos = 0;
  interrupts();

  vazaoAtual = segundos > 0 ? (p / PULSOS_POR_LITRO) * (60.0 / segundos) : 0;  // L/min
  litrosTotais += p / PULSOS_POR_LITRO;                                       // L

  JsonDocument envio;
  envio["vazao"] = vazaoAtual;
  envio["consumo"] = litrosTotais;
  envio["rssi"] = WiFi.RSSI();
  envio["firmware"] = FIRMWARE;
  envio["sensor"] = "YF-S201";
  if (enviar(envio)) {
    Serial.printf("Leitura: %.2f L/min | total %.2f L | valvula %s\n",
                  vazaoAtual, litrosTotais, valvulaAberta ? "aberta" : "fechada");
  }

  // salva o total de litros na memória de vez em quando (não gasta a flash)
  if (litrosTotais - litrosSalvos >= 1.0 || (millis() - ultimoSalvamento > 60000 && litrosTotais != litrosSalvos)) {
    memoria.putFloat("litros", litrosTotais);
    litrosSalvos = litrosTotais;
    ultimoSalvamento = millis();
  }
}

void consultarValvula() {
  JsonDocument envio;
  envio["apenas_valvula"] = true;   // não grava leitura, só pega o comando
  enviar(envio);
}

// ---------- programa ----------
void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.println("\n=== AquaFlow ESP32 ===");

  memoria.begin("aquaflow", false);
  litrosTotais = memoria.getFloat("litros", 0);
  litrosSalvos = litrosTotais;
  valvulaAberta = memoria.getBool("valvula", true);

  pinMode(PINO_RELE, OUTPUT);
  aplicarValvula(valvulaAberta);   // volta como estava antes de desligar

  pinMode(PINO_SENSOR, INPUT);   // resistor externo de 10k
  attachInterrupt(digitalPinToInterrupt(PINO_SENSOR), contarPulso, FALLING);

  clienteSeguro.setInsecure();     // HTTPS sem conferir certificado (o TOKEN protege o envio)
  clienteSeguro.setTimeout(10);

  conectarWiFi();
  ultimaLeitura = millis();
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    conectarWiFi();
    delay(1000);
    return;
  }

  unsigned long agora = millis();

  if (agora - ultimaLeitura >= INTERVALO_LEITURA_MS) {
    enviarLeitura();
    ultimaConsultaValvula = millis();
  } else if (confirmarAgora || agora - ultimaConsultaValvula >= INTERVALO_VALVULA_MS) {
    confirmarAgora = false;        // manda o novo estado na hora: o site/app confirmam
    consultarValvula();
    ultimaConsultaValvula = millis();
  }

  delay(10);
}
