/*
  =====================================================
  AQUAFLOW — ESP32: sensor de fluxo + válvula solenoide
  Versão ONLINE: envia para o site no ar (grapedev.com.br)

  Assim o ESP32, o Dashboard do site e o app do celular
  usam o MESMO banco: as leituras e a válvula aparecem
  iguais nos dois, de qualquer lugar com internet.

  Como funciona:
   1. A cada 5 s o ESP32 envia vazão, consumo e o estado
      real da válvula para receber_leitura.php (HTTPS).
   2. A resposta traz "valvula": {"comando": "fechar" | "abrir" | null, "id": N}
   3. Se vier comando, o ESP32 aciona o relé e, no próximo
      envio, informa o novo estado -> site e app mostram "confirmado".

  Bibliotecas: WiFi, WiFiClientSecure, HTTPClient (já vêm no ESP32)
               e ArduinoJson (v7).
  Ajuste: WIFI, PINOS e o tipo de relé.
  =====================================================
*/
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

const char* WIFI_NOME  = "SUA_REDE";
const char* WIFI_SENHA = "SUA_SENHA";

// Site no ar (o mesmo que o app usa). Precisa ser HTTPS:
// com http:// a hospedagem redireciona e os dados se perdem.
const char* SERVIDOR = "https://grapedev.com.br/backend/api/receber_leitura.php";
// Para testar só no XAMPP da rede local, troque por:
// const char* SERVIDOR = "http://192.168.0.10/grapedev/backend/api/receber_leitura.php";

const char* TOKEN    = "AquaFlow-ESP32-Grape-2026-8f72";   // o mesmo do receber_leitura.php
const char* FIRMWARE = "1.4.0";

const int PINO_SENSOR = 27;   // fio amarelo do YF-S201
const int PINO_RELE   = 26;   // entrada do módulo relé que liga a solenoide
const bool RELE_ATIVO_EM_LOW = true;              // a maioria dos módulos relé liga com LOW
const bool SOLENOIDE_NORMALMENTE_FECHADA = true;  // NF: energizada = aberta

const unsigned long INTERVALO_MS = 5000;

volatile unsigned long pulsos = 0;
float litrosTotais = 0;
bool valvulaAberta = true;
unsigned long ultimoEnvio = 0;

WiFiClientSecure clienteSeguro;

void IRAM_ATTR contarPulso() { pulsos++; }

void aplicarValvula(bool abrir) {
  // energiza a solenoide quando precisa abrir (se for NF) ou fechar (se for NA)
  bool energizar = SOLENOIDE_NORMALMENTE_FECHADA ? abrir : !abrir;
  bool nivel = RELE_ATIVO_EM_LOW ? !energizar : energizar;
  digitalWrite(PINO_RELE, nivel ? HIGH : LOW);
  valvulaAberta = abrir;
  Serial.printf("Valvula %s\n", abrir ? "ABERTA" : "FECHADA");
}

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
    Serial.printf("\nWi-Fi ok: %s\n", WiFi.localIP().toString().c_str());
  } else {
    Serial.println("\nSem Wi-Fi, tento de novo no próximo ciclo.");
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(PINO_SENSOR, INPUT_PULLUP);
  pinMode(PINO_RELE, OUTPUT);
  attachInterrupt(digitalPinToInterrupt(PINO_SENSOR), contarPulso, FALLING);
  aplicarValvula(true);  // começa aberta

  // HTTPS sem conferir o certificado (suficiente para o projeto;
  // o servidor continua exigindo o TOKEN do sensor)
  clienteSeguro.setInsecure();
  clienteSeguro.setTimeout(12);

  conectarWiFi();
  ultimoEnvio = millis();
}

void loop() {
  if (millis() - ultimoEnvio < INTERVALO_MS) return;
  float segundos = (millis() - ultimoEnvio) / 1000.0;
  ultimoEnvio = millis();

  noInterrupts();
  unsigned long p = pulsos;
  pulsos = 0;
  interrupts();

  // YF-S201: ~7.5 pulsos por segundo = 1 L/min  (≈ 450 pulsos por litro)
  float vazao = (p / segundos) / 7.5;      // L/min
  litrosTotais += p / 450.0;               // L

  if (WiFi.status() != WL_CONNECTED) { conectarWiFi(); return; }

  JsonDocument envio;
  envio["vazao"] = vazao;
  envio["consumo"] = litrosTotais;
  envio["valvula"] = valvulaAberta ? "aberta" : "fechada";
  envio["rssi"] = WiFi.RSSI();
  envio["firmware"] = FIRMWARE;
  envio["sensor"] = "YF-S201";
  String corpo;
  serializeJson(envio, corpo);

  HTTPClient http;
  bool ok = String(SERVIDOR).startsWith("https")
              ? http.begin(clienteSeguro, SERVIDOR)
              : http.begin(SERVIDOR);
  if (!ok) { Serial.println("Endereço do servidor inválido."); return; }

  http.setTimeout(12000);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-Device-Token", TOKEN);
  int codigo = http.POST(corpo);

  if (codigo == 200) {
    JsonDocument resp;
    if (!deserializeJson(resp, http.getString())) {
      const char* cmd = resp["valvula"]["comando"] | "";
      if (strcmp(cmd, "fechar") == 0 && valvulaAberta)  aplicarValvula(false);
      if (strcmp(cmd, "abrir") == 0  && !valvulaAberta) aplicarValvula(true);
      // o novo estado vai no próximo envio (5 s) e o site/app confirmam
    }
    Serial.printf("Enviado: %.2f L/min | %.2f L\n", vazao, litrosTotais);
  } else if (codigo == 401) {
    Serial.println("Servidor recusou o TOKEN do sensor (confira receber_leitura.php).");
  } else if (codigo == 301 || codigo == 302) {
    Serial.println("Redirecionado: use o endereço https:// do site.");
  } else {
    Serial.printf("Erro HTTP %d (%s)\n", codigo, http.errorToString(codigo).c_str());
  }
  http.end();
}
