<?php
/*
 * Verisunucu Bayi Entegrasyon Kiti · https://verisunucu.net · https://verisunucu.net/bayi-programi
 * Copyright (c) 2026 CEAjans — Çetin Kurt · https://cea.net.tr · https://ceajans.com · +90 541 139 32 97
 * Kaynak kodu: https://github.com/ceajans
 * MIT Lisansı ile açık kaynak (LICENSE dosyası ya da https://opensource.org/licenses/MIT).
 */
/**
 * Verisunucu Bayi — WHMCS sunucu modülü (bayinin kendi WHMCS'i için), sürüm 1.4.0
 * 1.2 (11.12.2026): API adresi sabit (anahtar başka adrese gitmez), siparişte istek_no ile çift sipariş koruması, yönlendirme izlenmez.
 * 1.3 (12.12.2026): müşteri alanında DiyoVM sunucu durumu (güç, uptime, CPU/RAM/disk), oyun/lifetime paneli bağlantısı,
 *      fiziksel sunucuda "elle kurulum" bilgisi, yönetim hizmet sekmesinde Verisunucu durumu, yapılandırma seçeneği eşlemesi.
 * 1.4.0 (15.12.2026): onay bekleyen/kurulan sipariş durumu; kurulum bitince IP ve kullanıcı adı kendiliğinden yazılır, hoş geldin e-postası o an gider
 *      (hooks.php, WHMCS cron'u); reddedilen sipariş yeniden oluşturulabilir; yeni sürüm çıkınca yönetimde "Güncelleme geldi" uyarısı.
 *
 * Kurulum:
 *  1. Paketi WHMCS'inizin ana klasörüne açın: modules/servers/verisunucubayi/ içine verisunucubayi.php ve hooks.php gelir.
 *     1.3'ten yükseltiyorsanız bir ürünün Modül Ayarları'nı bir kez Kaydedin (WHMCS hooks.php'yi o zaman tanır).
 *  2. Kurulum > Ürünler/Hizmetler > Sunucular > Yeni Sunucu: Modül "Verisunucu Bayi", Ana makine adı musteri.verisunucu.net,
 *     Şifre alanına Verisunucu Bayi Paneli'ndeki API anahtarınız (vsb_...). "Bağlantıyı Test Et" bakiyenizi gösterir.
 *     Bayi Paneli'nde IP izin listesine WHMCS sunucunuzun IP'sini eklemeniz önerilir.
 *  3. Ürün > Modül Ayarları: Verisunucu ürün numarası (pid, Bayi Paneli / API "urunler" listesinde) ve ödeme dönemi.
 *  4. (İsteğe bağlı) Yapılandırma seçenekleri (işletim sistemi, ek IP vb.):
 *     - Sabit: Modül Ayarları > "Sabit seçenekler" alanına JSON, ör. {"30":301}  (id'ler API "secenekler" eyleminde)
 *     - Müşteri seçsin: kendi yapılandırma seçeneğinizin adını "vs30|İşletim Sistemi", alt seçeneklerini "vs301|Ubuntu 24.04" biçiminde yazın.
 *       Adet ve evet/hayır seçeneklerinde yalnız seçenek adı "vs31|Ek IP" olur; adet ya da 0/1 olduğu gibi gönderilir.
 *
 * Müşteriniz ödeyince hizmet Verisunucu'da bayi bakiyenizden açılır. Bakiyeniz yoksa oluşturma hata verir; WHMCS'iniz bunu "Modül komutu hatası" olarak gösterir.
 * Verisunucu hizmet numarası ürünün "Verisunucu Hizmet No" özel alanında saklanır (alan yoksa modül oluşturur).
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

const VERISUNUCUBAYI_ALAN = 'Verisunucu Hizmet No';
const VERISUNUCUBAYI_SURUM = '1.4.0';
const VERISUNUCUBAYI_BEKLEYEN = 'mod_verisunucubayi_bekleyen'; // Verisunucu'da kurulumu bitmemiş hizmetler
const VERISUNUCUBAYI_ADRES = 'https://musteri.verisunucu.net/modules/addons/vs_bayilik/api.php';

function verisunucubayi_MetaData()
{
    return ['DisplayName' => 'Verisunucu Bayi', 'APIVersion' => '1.1', 'RequiresServer' => true, 'DefaultSSLPort' => '443', 'ServiceSingleSignOnLabel' => 'Kontrol Paneline Giriş'];
}

function verisunucubayi_ConfigOptions()
{
    $g = verisunucubayi_guncelleme_metni();
    return [
        'pid' => ['FriendlyName' => 'Verisunucu ürün no (pid)', 'Type' => 'text', 'Size' => '8', 'Description' => 'Bayi Paneli > API "urunler" listesindeki pid' . ($g !== '' ? '<br>' . $g : '')],
        'dongu' => ['FriendlyName' => 'Verisunucu ödeme dönemi', 'Type' => 'dropdown',
            'Options' => ['musteri' => 'Müşterinin dönemi ile aynı', 'monthly' => 'Aylık', 'quarterly' => '3 Aylık', 'semiannually' => '6 Aylık', 'annually' => 'Yıllık',
                'biennially' => '2 Yıllık', 'triennially' => '3 Yıllık', 'onetime' => 'Tek seferlik'], 'Default' => 'musteri'],
        'secenekler' => ['FriendlyName' => 'Sabit seçenekler (JSON)', 'Type' => 'text', 'Size' => '40',
            'Description' => 'İsteğe bağlı, ör. {"30":301}. Müşterinin seçtiği "vs<id>" adlı yapılandırma seçenekleri bunun üzerine yazılır.'],
    ];
}

/**
 * Verisunucu yapılandırma seçenekleri: Modül Ayarları'ndaki sabit JSON + müşterinin seçtiği "vs<id>|Ad" seçenekleri.
 * Dönüş: [seçenek id => değer]; değer alt seçenek id'si, adet ya da 0/1. Geçersiz JSON ya da değer hata metni döner.
 */
function verisunucubayi_secenekler(array $params)
{
    $o = [];
    $sabit = trim((string) ($params['configoption3'] ?? ''));
    if ($sabit !== '') {
        $j = json_decode($sabit, true, 4);
        if (!is_array($j)) {
            return 'Modül Ayarları > Sabit seçenekler geçerli bir JSON değil (ör. {"30":301}).';
        }
        foreach ($j as $k => $v) {
            if (!ctype_digit((string) $k) || !is_scalar($v) || !ctype_digit((string) $v)) {
                return 'Sabit seçeneklerde anahtar ve değer sayı olmalı (ör. {"30":301}).';
            }
            $o[(int) $k] = (int) $v;
        }
    }
    foreach ((array) ($params['configoptions'] ?? []) as $ad => $deger) {
        if (!preg_match('/^vs(\d{1,9})$/i', trim((string) $ad), $m)) {
            continue;
        }
        $deger = trim((string) $deger);
        if (preg_match('/^vs(\d{1,9})$/i', $deger, $d)) {
            $o[(int) $m[1]] = (int) $d[1];
        } elseif (ctype_digit($deger)) {
            $o[(int) $m[1]] = (int) $deger;
        } elseif ($deger !== '') {
            return 'Yapılandırma seçeneği "' . $ad . '" için alt seçenek adı "vs<id>|Ad" biçiminde olmalı.';
        }
    }
    return $o;
}

function verisunucubayi_istek(array $params, $eylem, array $veri = [])
{
    // 1.2: adres sabit. Sunucu kaydındaki ana makine adı yanlış girilse bile anahtar başka bir adrese gönderilmez.
    $anahtar = trim((string) ($params['serverpassword'] ?? ''));
    if (!preg_match('/^vsb_[a-f0-9]{40}$/', $anahtar)) {
        return ['ok' => false, 'hata' => 'anahtar', 'mesaj' => 'Sunucu kaydının Şifre alanında geçerli bir Verisunucu API anahtarı (vsb_...) yok.'];
    }
    $veri['eylem'] = $eylem;
    $c = curl_init(VERISUNUCUBAYI_ADRES);
    $s = [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($veri), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['X-Bayi-Anahtar: ' . $anahtar, 'Accept: application/json'], CURLOPT_USERAGENT => 'VerisunucuBayi-WHMCS/' . VERISUNUCUBAYI_SURUM,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_FOLLOWLOCATION => false, CURLOPT_MAXFILESIZE => 10485760,
    ];
    if (defined('CURLOPT_PROTOCOLS')) {
        $s[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
    }
    curl_setopt_array($c, $s);
    $govde = curl_exec($c);
    $hata = curl_error($c);
    $kod = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
    curl_close($c);
    $r = is_string($govde) ? json_decode($govde, true) : null;
    if (!is_array($r)) {
        $r = ['ok' => false, 'hata' => 'baglanti', 'mesaj' => $hata !== '' ? 'Bağlantı hatası: ' . $hata : 'Beklenmeyen yanıt (HTTP ' . $kod . ').'];
    }
    if (!empty($r['ok'])) {
        verisunucubayi_guncelleme_yaz($r['guncelleme'] ?? null);
    }
    if (function_exists('logModuleCall')) {
        logModuleCall('verisunucubayi', $eylem, array_diff_key($veri, ['anahtar' => 1]), $govde, $r, [$anahtar]);
    }
    return $r;
}

/** API yanıtındaki "guncelleme" (yeni modül sürümü) saklanır; sürüm güncellenince API göndermez ve uyarı kalkar */
function verisunucubayi_guncelleme_yaz($g)
{
    try {
        $yeni = is_array($g) && preg_match('/^\d+\.\d+\.\d+$/', (string) ($g['surum'] ?? '')) ? (string) $g['surum'] : '';
        if ((string) \WHMCS\Config\Setting::getValue('VerisunucuBayiGuncelleme') !== $yeni) {
            \WHMCS\Config\Setting::setValue('VerisunucuBayiGuncelleme', $yeni);
        }
    } catch (\Throwable $e) {
    }
}

/** Yönetimde "Güncelleme geldi" satırı (yeni sürüm yoksa boş) */
function verisunucubayi_guncelleme_metni()
{
    try {
        $s = (string) \WHMCS\Config\Setting::getValue('VerisunucuBayiGuncelleme');
    } catch (\Throwable $e) {
        $s = '';
    }
    if (!preg_match('/^\d+\.\d+\.\d+$/', $s) || version_compare($s, VERISUNUCUBAYI_SURUM, '<=')) {
        return '';
    }
    return '<strong style="color:#b45309">Güncelleme geldi: Verisunucu Bayi modülü ' . $s . '</strong> (kurulu ' . VERISUNUCUBAYI_SURUM . ') '
        . '<a href="https://github.com/ceajans/verisunucu-bayi-whmcs/releases" target="_blank" rel="noopener">İndir ve sürüm notları</a>';
}

/** Kurulumu bitmemiş hizmet listesi: $ekle true ekler, false siler, null yalnız sorar. Tablo ilk kayıtta oluşur. */
function verisunucubayi_bekleyen($sid, $ekle = null)
{
    $sid = (int) $sid;
    try {
        if ($ekle === true && !Capsule::schema()->hasTable(VERISUNUCUBAYI_BEKLEYEN)) {
            Capsule::schema()->create(VERISUNUCUBAYI_BEKLEYEN, function ($t) {
                $t->integer('hizmet_id')->primary();
                $t->dateTime('olusturma')->nullable();
                $t->dateTime('son_deneme')->nullable();
            });
        }
        $q = Capsule::table(VERISUNUCUBAYI_BEKLEYEN)->where('hizmet_id', $sid);
        $var = $q->exists();
        if ($ekle === true && !$var) {
            Capsule::table(VERISUNUCUBAYI_BEKLEYEN)->insert(['hizmet_id' => $sid, 'olusturma' => date('Y-m-d H:i:s'), 'son_deneme' => null]);
        } elseif ($ekle === false && $var) {
            Capsule::table(VERISUNUCUBAYI_BEKLEYEN)->where('hizmet_id', $sid)->delete();
        }
        return $var;
    } catch (\Throwable $e) {
        return false; // tablo henüz yok
    }
}

/** Ürünün hoş geldin e-postası şablonunun adı ('' = yok) */
function verisunucubayi_hosgeldin_sablonu($sid)
{
    $id = (int) Capsule::table('tblhosting as h')->join('tblproducts as p', 'p.id', '=', 'h.packageid')->where('h.id', (int) $sid)->value('p.welcomeemail');
    return $id > 0 ? (string) Capsule::table('tblemailtemplates')->where('id', $id)->value('name') : '';
}

function verisunucubayi_hizmet_no(array $params)
{
    $no = '';
    if (isset($params['model']) && is_object($params['model']) && isset($params['model']->serviceProperties)) {
        $no = (string) $params['model']->serviceProperties->get(VERISUNUCUBAYI_ALAN);
    }
    if ($no === '' && isset($params['customfields'][VERISUNUCUBAYI_ALAN])) {
        $no = (string) $params['customfields'][VERISUNUCUBAYI_ALAN];
    }
    return (int) $no;
}

function verisunucubayi_hata(array $r)
{
    return (string) ($r['mesaj'] ?? 'Bilinmeyen hata');
}

function verisunucubayi_islem(array $params, $eylem, array $ek = [])
{
    $no = verisunucubayi_hizmet_no($params);
    if ($no <= 0) {
        return 'Verisunucu hizmet numarası yok (hizmet henüz oluşturulmamış).';
    }
    $r = verisunucubayi_istek($params, $eylem, array_merge(['hizmet_id' => $no], $ek));
    return !empty($r['ok']) ? 'success' : verisunucubayi_hata($r);
}

function verisunucubayi_CreateAccount(array $params)
{
    try {
        if (verisunucubayi_hizmet_no($params) > 0) {
            return 'Bu hizmet Verisunucu\'da zaten oluşturulmuş (no ' . verisunucubayi_hizmet_no($params) . ').';
        }
        $pid = (int) ($params['configoption1'] ?? 0);
        if ($pid <= 0) {
            return 'Ürünün Modül Ayarları\'nda Verisunucu ürün numarası (pid) yok.';
        }
        $dongu = (string) ($params['configoption2'] ?? 'musteri');
        if ($dongu === '' || $dongu === 'musteri') {
            // WHMCS dönemleri: Monthly, Quarterly, Semi-Annually, Annually, Biennially, Triennially, One Time, Free Account
            $dongu = strtolower(str_replace(['-', ' '], '', (string) ($params['model']->billingcycle ?? 'monthly')));
            if ($dongu === 'freeaccount' || $dongu === '') {
                $dongu = 'monthly';
            }
        }
        $secenek = verisunucubayi_secenekler($params);
        if (is_string($secenek)) {
            return $secenek;
        }
        // istek_no: WHMCS hizmet numarası. Yanıt gelmeden zaman aşımı olur da WHMCS yeniden denerse Verisunucu ikinci sipariş açmaz, ilkini döner.
        $veri = ['pid' => $pid, 'dongu' => $dongu, 'alan_adi' => (string) ($params['domain'] ?? ''), 'istek_no' => 'whmcs-' . (int) ($params['serviceid'] ?? 0)];
        if ($secenek) {
            $veri['secenekler'] = json_encode($secenek);
        }
        $r = verisunucubayi_istek($params, 'siparis', $veri);
        if (empty($r['ok'])) {
            return verisunucubayi_hata($r);
        }
        if (isset($params['model']->serviceProperties)) {
            $params['model']->serviceProperties->save([VERISUNUCUBAYI_ALAN => (string) (int) ($r['hizmet_id'] ?? 0)]);
        }
        // Kurulum bitmediyse (onay ya da elle kurulum) cron bitince eşitler ve hoş geldin e-postasını o zaman gönderir; bittiyse IP hemen yazılır
        $sid = (int) ($params['serviceid'] ?? 0);
        $h = verisunucubayi_istek($params, 'hizmet', ['hizmet_id' => (int) ($r['hizmet_id'] ?? 0)]);
        if (!empty($h['ok']) && (string) ($h['hizmet']['durum'] ?? '') === 'Active') {
            verisunucubayi_hizmet_yaz($sid, $h['hizmet']);
        } else {
            verisunucubayi_bekleyen($sid, true);
        }
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function verisunucubayi_SuspendAccount(array $params)
{
    return verisunucubayi_islem($params, 'askiya_al', ['neden' => (string) ($params['suspendreason'] ?? '')]);
}

function verisunucubayi_UnsuspendAccount(array $params)
{
    return verisunucubayi_islem($params, 'askidan_cikar');
}

function verisunucubayi_TerminateAccount(array $params)
{
    return verisunucubayi_islem($params, 'iptal', ['neden' => 'Bayi WHMCS sonlandırma']);
}

function verisunucubayi_TestConnection(array $params)
{
    $r = verisunucubayi_istek($params, 'bakiye');
    if (empty($r['ok'])) {
        return ['success' => false, 'error' => verisunucubayi_hata($r)];
    }
    if (empty($r['araclar_acik'])) {
        return ['success' => false, 'error' => 'Bağlantı tamam ama bayi bakiyeniz yok (' . ($r['bakiye'] ?? 0) . ' ' . ($r['para_birimi'] ?? '') . '); sipariş açılamaz.'];
    }
    return ['success' => true, 'error' => ''];
}

/** Verisunucu'daki IP / kullanıcı adını bu hizmete yazar */
function verisunucubayi_esitle(array $params)
{
    $no = verisunucubayi_hizmet_no($params);
    if ($no <= 0) {
        return 'Verisunucu hizmet numarası yok.';
    }
    $r = verisunucubayi_istek($params, 'hizmet', ['hizmet_id' => $no]);
    if (empty($r['ok'])) {
        return verisunucubayi_hata($r);
    }
    $h = $r['hizmet'];
    $sid = (int) $params['serviceid'];
    $durum = (string) ($h['durum'] ?? '');
    verisunucubayi_hizmet_yaz($sid, $h);
    if (!verisunucubayi_bekleyen($sid)) {
        return 'success';
    }
    if (in_array($durum, ['Active', 'Suspended'], true)) {
        // Önce listeden çıkar: hooks.php bekleyen hizmetin hoş geldin e-postasını durdurur
        verisunucubayi_bekleyen($sid, false);
        $sablon = $durum === 'Active' ? verisunucubayi_hosgeldin_sablonu($sid) : '';
        if ($sablon !== '') {
            localAPI('SendEmail', ['messagename' => $sablon, 'id' => $sid]);
        }
        logActivity('Verisunucu Bayi: hizmet #' . $sid . ' kuruldu, bilgiler yazıldı.');
    } elseif (in_array((string) ($h['kurulum_durumu'] ?? ''), ['reddedildi', 'iptal'], true) || in_array($durum, ['Cancelled', 'Terminated', 'Fraud'], true)) {
        // Sipariş reddedildi (tutar bayi bakiyesine iade edilir): hizmet no silinir ki "Oluştur" yeniden denenebilsin
        verisunucubayi_bekleyen($sid, false);
        if (isset($params['model']->serviceProperties)) {
            $params['model']->serviceProperties->save([VERISUNUCUBAYI_ALAN => '']);
        }
        $mesaj = 'Verisunucu Bayi: hizmet #' . $sid . ' için Verisunucu siparişi onaylanmadı ya da iptal edildi; tutar bayi bakiyenize iade edilir. Hizmeti yeniden oluşturabilir ya da iptal edebilirsiniz.';
        logActivity($mesaj);
        localAPI('SendAdminEmail', ['type' => 'system', 'customsubject' => 'Verisunucu siparişi onaylanmadı: hizmet #' . $sid, 'custommessage' => '<p>' . $mesaj . '</p>']);
    }
    return 'success';
}

/** Verisunucu'dan gelen IP ve kullanıcı adını yazar (boş değer elle girilmiş bilgiyi silmez) */
function verisunucubayi_hizmet_yaz($sid, array $h)
{
    $veri = array_filter(['dedicatedip' => (string) ($h['ip'] ?? ''), 'assignedips' => implode("\n", (array) ($h['ek_ipler'] ?? [])), 'username' => (string) ($h['kullanici'] ?? '')], 'strlen');
    if ($veri) {
        Capsule::table('tblhosting')->where('id', (int) $sid)->update($veri);
    }
}

function verisunucubayi_vm_baslat(array $params)
{
    return verisunucubayi_islem($params, 'vm', ['islem' => 'baslat']);
}

function verisunucubayi_vm_durdur(array $params)
{
    return verisunucubayi_islem($params, 'vm', ['islem' => 'durdur']);
}

function verisunucubayi_vm_yeniden(array $params)
{
    return verisunucubayi_islem($params, 'vm', ['islem' => 'yeniden']);
}

function verisunucubayi_AdminCustomButtonArray()
{
    return ['Bilgileri Eşitle' => 'esitle', 'Sunucuyu Başlat' => 'vm_baslat', 'Sunucuyu Durdur' => 'vm_durdur', 'Yeniden Başlat' => 'vm_yeniden'];
}

function verisunucubayi_ClientAreaCustomButtonArray()
{
    return ['Sunucuyu Başlat' => 'vm_baslat', 'Sunucuyu Durdur' => 'vm_durdur', 'Yeniden Başlat' => 'vm_yeniden'];
}

function verisunucubayi_ServiceSingleSignOn(array $params)
{
    $no = verisunucubayi_hizmet_no($params);
    $r = $no > 0 ? verisunucubayi_istek($params, 'cpanel_giris', ['hizmet_id' => $no]) : ['ok' => false, 'mesaj' => 'Hizmet numarası yok.'];
    return !empty($r['ok']) && !empty($r['url']) ? ['success' => true, 'redirectTo' => (string) $r['url']] : ['success' => false, 'errorMsg' => verisunucubayi_hata($r)];
}

function verisunucubayi_ClientArea(array $params)
{
    $no = verisunucubayi_hizmet_no($params);
    if ($no <= 0) {
        return '';
    }
    $r = verisunucubayi_istek($params, 'hizmet', ['hizmet_id' => $no]);
    if (empty($r['ok'])) {
        return '<div class="alert alert-warning">Hizmet bilgisi şu an alınamadı.</div>';
    }
    return verisunucubayi_ozet($params, $r['hizmet'], false);
}

/**
 * Hizmet özeti (müşteri alanı ve yönetim sekmesi): durum, IP, kullanıcı, oyun/lifetime paneli, elle kurulum bilgisi
 * ve DiyoVM sunucularında güç, uptime, CPU/RAM/disk (tek ek istek, yalnız aktif DiyoVM hizmetinde).
 */
function verisunucubayi_ozet(array $params, array $h, $yonetim)
{
    $durumlar = ['Active' => 'Aktif', 'Pending' => 'Kuruluyor', 'Suspended' => 'Askıda', 'Terminated' => 'Sonlandırıldı', 'Cancelled' => 'İptal'];
    $e = function ($s) {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    };
    $satir = function ($ad, $deger) {
        return '<tr><th style="width:38%">' . $ad . '</th><td>' . $deger . '</td></tr>';
    };
    $durum = (string) ($h['durum'] ?? '');
    $o = $satir('Durum', $e($durumlar[$durum] ?? $durum));
    if ($durum === 'Pending') {
        $kd = (string) ($h['kurulum_durumu'] ?? '');
        $yonetimMetni = ['onay_bekliyor' => 'Verisunucu onayı bekleniyor; onaylanınca otomatik kurulur.', 'gecikti' => 'Kurulum gecikti; Verisunucu ekibi ilgileniyor.', 'elle_kurulum' => 'Verisunucu ekibi elle kuruyor.'];
        $o .= $satir('Kurulum', $yonetim && isset($yonetimMetni[$kd]) ? $yonetimMetni[$kd] : 'Hizmetiniz hazırlanıyor; tamamlanınca IP ve erişim bilgileri burada görünür.');
    }
    $o .= (string) ($h['ip'] ?? '') !== '' ? $satir('IP adresi', $e($h['ip'])) : '';
    $o .= !empty($h['ek_ipler']) ? $satir('Ek IP\'ler', $e(implode(', ', (array) $h['ek_ipler']))) : '';
    $o .= (string) ($h['kullanici'] ?? '') !== '' ? $satir('Kullanıcı adı', $e($h['kullanici'])) : '';
    $panel = (string) ($h['panel_adresi'] ?? '');
    if ($panel !== '' && preg_match('#^https://#i', $panel) && in_array($durum, ['Active', 'Suspended'], true)) {
        $ad = in_array('lifetime', (array) ($h['hat'] ?? []), true) ? 'Lifetime Panel' : 'Oyun Paneli';
        $o .= $satir('Yönetim', '<a href="' . $e($panel) . '" target="_blank" rel="noopener">' . $e($ad) . ' &rarr;</a>');
    }
    if (($h['modul'] ?? '') === 'diyovm' && $durum === 'Active') {
        $no = verisunucubayi_hizmet_no($params);
        $v = $no > 0 ? verisunucubayi_istek($params, 'vm', ['hizmet_id' => $no, 'islem' => 'durum']) : ['ok' => false];
        if (!empty($v['ok'])) {
            $guc = ['acik' => '<span style="color:#0f7a4f;font-weight:700">● Çalışıyor</span>', 'kapali' => '<span style="color:#b42318;font-weight:700">● Kapalı</span>'];
            $yuzde = function ($y) {
                $y = max(0, min(100, (float) $y));
                $renk = $y >= 90 ? '#e5484d' : ($y >= 75 ? '#f59e0b' : '#1d4ed8');
                return '<div style="height:6px;background:#eef2f6;border-radius:9px;overflow:hidden;margin-top:4px"><div style="height:6px;width:' . $y . '%;background:' . $renk . '"></div></div>';
            };
            $sayi = function ($n, $b = 1) {
                return number_format((float) $n, $b, ',', '.');
            };
            $o .= $satir('Sunucu', $guc[$v['guc'] ?? ''] ?? 'Bilinmiyor')
                . $satir('Uptime', $e($v['uptime'] ?? '-'))
                . $satir('CPU', '%' . $sayi($v['cpu_yuzde'] ?? 0) . (!empty($v['cekirdek']) ? ' · ' . (int) $v['cekirdek'] . ' çekirdek' : '') . $yuzde($v['cpu_yuzde'] ?? 0))
                . $satir('RAM', $sayi(($v['ram_mb'] ?? 0) / 1024) . ' / ' . $sayi(($v['ram_toplam_mb'] ?? 0) / 1024) . ' GB' . $yuzde($v['ram_yuzde'] ?? 0))
                . $satir('Disk', $sayi($v['disk_gb'] ?? 0) . ' / ' . $sayi($v['disk_toplam_gb'] ?? 0, 0) . ' GB' . $yuzde($v['disk_yuzde'] ?? 0));
        } elseif ($yonetim) {
            $o .= $satir('Sunucu', $e('Durum okunamadı: ' . verisunucubayi_hata($v)));
        }
    }
    if ($yonetim) {
        $o .= $satir('Verisunucu hizmet no', (int) ($h['id'] ?? 0)) . $satir('Ürün', $e(($h['urun'] ?? '') . ' · ' . implode(', ', (array) ($h['hat'] ?? []))));
    }
    return '<div class="table-responsive"><table class="table table-sm"><tbody>' . $o . '</tbody></table></div>';
}

/** Yönetim > Müşteri > Hizmet sekmesinde Verisunucu durumu */
function verisunucubayi_AdminServicesTabFields(array $params)
{
    try {
        $no = verisunucubayi_hizmet_no($params);
        if ($no <= 0) {
            return ['Verisunucu' => 'Henüz oluşturulmadı (Modül Komutları > Oluştur).'];
        }
        $r = verisunucubayi_istek($params, 'hizmet', ['hizmet_id' => $no]);
        $o = ['Verisunucu' => !empty($r['ok']) ? verisunucubayi_ozet($params, $r['hizmet'], true)
            : htmlspecialchars('Bilgi alınamadı: ' . verisunucubayi_hata($r), ENT_QUOTES, 'UTF-8')];
        $g = verisunucubayi_guncelleme_metni();
        return $g !== '' ? $o + ['Verisunucu modülü' => $g] : $o;
    } catch (\Throwable $e) {
        return ['Verisunucu' => htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')];
    }
}
