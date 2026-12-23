#pragma once
#include <Preferences.h>
#include <WebServer.h>
#include <esp_system.h>
#ifndef SETUP_BUTTON_PIN
#define SETUP_BUTTON_PIN 0
#endif
#ifndef SETUP_PORTAL_TIMEOUT_MS
#define SETUP_PORTAL_TIMEOUT_MS 600000UL
#endif
struct DeviceSettings {
  String ssid, password, serial, key, baseUrl, ca;
  bool complete() const {return ssid.length() && ssid!="YOUR_WIFI_SSID" && serial.length() && serial!="YOUR_REGISTERED_SERIAL" && key.length()>=32 && key!="YOUR_DEVICE_KEY" && baseUrl.startsWith("https://") && ca.indexOf("-----BEGIN CERTIFICATE-----")>=0;}
} deviceSettings;
WebServer setupServer(80);
bool setupPortalActive=false;
uint32_t setupStarted=0, setupRestartAt=0;
String setupNonce;
String htmlEscape(String s){s.replace("&","&amp;");s.replace("<","&lt;");s.replace(">","&gt;");s.replace("\"","&quot;");s.replace("'","&#39;");return s;}
void loadDeviceSettings(){
  deviceSettings={WIFI_SSID,WIFI_PASSWORD,DEVICE_SERIAL,DEVICE_API_KEY,SERVER_BASE_URL,SERVER_ROOT_CA};
  Preferences prefs;if(!prefs.begin("soilscan",true))return;String saved=prefs.getString("settings","");prefs.end();
  if(!saved.length())return;JsonDocument doc;if(deserializeJson(doc,saved))return;
  if(!doc["ssid"].is<String>()||!doc["password"].is<String>()||!doc["serial"].is<String>()||!doc["key"].is<String>()||!doc["url"].is<String>()||!doc["ca"].is<String>())return;
  deviceSettings={doc["ssid"].as<String>(),doc["password"].as<String>(),doc["serial"].as<String>(),doc["key"].as<String>(),doc["url"].as<String>(),doc["ca"].as<String>()};
}
void sendSetupPage(){
  setupServer.sendHeader("Cache-Control","no-store");setupServer.sendHeader("X-Frame-Options","DENY");setupServer.sendHeader("Content-Security-Policy","default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");
  String page=R"HTML(<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>SoilScan setup</title><style>body{font:15px system-ui;background:#f1f5f9;color:#0f172a;margin:0;padding:20px}main{max-width:470px;margin:auto;padding:24px;background:white;border-radius:18px}h1{font-size:25px}p,small{color:#64748b;line-height:1.6}label{display:block;margin-top:16px;font-size:13px;font-weight:600}input,textarea{box-sizing:border-box;width:100%;padding:12px;font:16px system-ui;margin-top:6px;border:1px solid #cbd5e1;border-radius:8px}button{width:100%;padding:14px;margin-top:24px;border:0;border-radius:8px;background:#2563eb;color:white;font-weight:600}summary{margin-top:20px;cursor:pointer}</style></head><body><main><h1>SoilScan device setup</h1><p>Configure your router and cloud device credentials. Saving restarts the device. Cloud transfer stays paused during setup.</p><form method="post" action="/save"><input type="hidden" name="csrf" value=")HTML";
  page+=setupNonce+"\"><label>Wi-Fi name<input name=\"ssid\" maxlength=\"32\" required value=\""+htmlEscape(deviceSettings.ssid)+"\"></label>";
  page+=R"HTML(<label>Wi-Fi password<input name="password" type="password" maxlength="63" autocomplete="new-password" placeholder="Leave blank to keep saved password"></label><label><input type="checkbox" name="open_network" value="1" style="width:auto"> Router has no password (open network)</label><label>Server URL<input name="url" type="url" maxlength="240" required value=")HTML";
  page+=htmlEscape(deviceSettings.baseUrl)+"\"></label><label>Device serial<input name=\"serial\" maxlength=\"120\" required value=\""+htmlEscape(deviceSettings.serial)+"\"></label>";
  page+=R"HTML(<label>Device API key<input name="key" type="password" maxlength="64" autocomplete="new-password" placeholder="Leave blank to keep saved key"></label><details><summary>HTTPS root certificate</summary><p>Keep the current certificate when using the same server. For another certificate issuer, paste the trusted root CA PEM.</p><textarea name="ca" rows="5" maxlength="8192" placeholder="Leave blank to retain the existing root CA"></textarea></details><button>Save &amp; restart</button></form><p>Use the API key from Device setup in your dashboard, never your database password.</p></main></body></html>)HTML";
  setupServer.send(200,"text/html; charset=utf-8",page);
}
void saveSetup(){
  if(!setupServer.hasArg("csrf")||setupServer.arg("csrf")!=setupNonce){setupServer.send(403,"text/plain","Invalid setup session. Reload the setup page.");return;}
  DeviceSettings next=deviceSettings;next.ssid=setupServer.arg("ssid");next.serial=setupServer.arg("serial");next.serial.trim();next.baseUrl=setupServer.arg("url");next.baseUrl.trim();while(next.baseUrl.endsWith("/"))next.baseUrl.remove(next.baseUrl.length()-1);
  if(setupServer.arg("open_network")=="1")next.password="";else if(setupServer.arg("password").length())next.password=setupServer.arg("password");
  if(setupServer.arg("key").length())next.key=setupServer.arg("key");if(setupServer.arg("ca").length())next.ca=setupServer.arg("ca");
  bool serialOK=next.serial.length()&&next.serial.length()<=120;for(size_t i=0;i<next.serial.length();i++)if(!isalnum((unsigned char)next.serial[i])&&next.serial[i]!='-'&&next.serial[i]!='_')serialOK=false;
  bool keyOK=next.key.length()==64;for(size_t i=0;i<next.key.length();i++)if(!isxdigit((unsigned char)next.key[i]))keyOK=false;
  String host=next.baseUrl.substring(8);bool urlOK=next.baseUrl.startsWith("https://")&&host.length()&&host.indexOf('/')<0&&host.indexOf('@')<0&&host.indexOf('?')<0&&host.indexOf('#')<0&&host.indexOf(' ')<0&&next.baseUrl.length()<=240;
  if(next.ssid.length()<1||next.ssid.length()>32||(next.password.length()>0&&(next.password.length()<8||next.password.length()>63))||!serialOK||!keyOK||!urlOK||next.ca.length()>8192||next.ca.indexOf("-----BEGIN CERTIFICATE-----")<0||next.ca.indexOf("-----END CERTIFICATE-----")<0){setupServer.send(422,"text/plain","Check SSID, Wi-Fi password (8-63 characters or explicit open network), HTTPS base URL, serial, 64-character device key, and root certificate. Go back and correct the form.");return;}
  JsonDocument doc;doc["ssid"]=next.ssid;doc["password"]=next.password;doc["serial"]=next.serial;doc["key"]=next.key;doc["url"]=next.baseUrl;doc["ca"]=next.ca;String saved;serializeJson(doc,saved);
  Preferences prefs;if(!prefs.begin("soilscan",false)){setupServer.send(500,"text/plain","Cannot open device settings.");return;}size_t bytes=prefs.putString("settings",saved);prefs.end();if(bytes!=saved.length()){setupServer.send(500,"text/plain","Settings were not saved. Retry.");return;}
  setupServer.sendHeader("Cache-Control","no-store");setupServer.send(200,"text/html","<h2>Settings saved</h2><p>Device is restarting. Reconnect your phone to your usual Wi-Fi and check Serial Monitor for connection status.</p>");setupRestartAt=millis()+1500;
}
void startSetupPortal(){
  WiFi.mode(WIFI_AP);char apName[40],apPassword[24],token[40];uint32_t a=esp_random(),b=esp_random(),c=esp_random(),d=esp_random();
  snprintf(apName,sizeof(apName),"SoilScan-Setup-%04X",unsigned(ESP.getEfuseMac()&0xFFFF));snprintf(apPassword,sizeof(apPassword),"SS%08lx%08lx",(unsigned long)a,(unsigned long)b);snprintf(token,sizeof(token),"%08lx%08lx%08lx%08lx",(unsigned long)a,(unsigned long)b,(unsigned long)c,(unsigned long)d);setupNonce=token;
  if(!WiFi.softAP(apName,apPassword,1,false,1)){Serial.println("[SETUP] AP could not start.");return;}
  setupPortalActive=true;setupStarted=millis();setupServer.on("/",HTTP_GET,sendSetupPage);setupServer.on("/save",HTTP_POST,saveSetup);setupServer.onNotFound([](){setupServer.send(404,"text/plain","Open http://192.168.4.1/");});setupServer.begin();
  Serial.printf("[SETUP] Wi-Fi: %s\n[SETUP] Temporary AP password: %s\n[SETUP] Open http://192.168.4.1/ (10-minute window)\n",apName,apPassword);
}
void handleSetupPortal(){setupServer.handleClient();if((setupRestartAt&&int32_t(millis()-setupRestartAt)>=0)||millis()-setupStarted>SETUP_PORTAL_TIMEOUT_MS){setupServer.stop();WiFi.softAPdisconnect(true);ESP.restart();}delay(2);}
