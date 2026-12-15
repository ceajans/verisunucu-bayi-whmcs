<?php
/*
 * Verisunucu Bayi Entegrasyon Kiti · https://verisunucu.net · https://verisunucu.net/bayi-programi
 * Copyright (c) 2026 CEAjans — Çetin Kurt · https://cea.net.tr · https://ceajans.com · +90 541 139 32 97
 * Kaynak kodu: https://github.com/ceajans
 * MIT Lisansı ile açık kaynak (LICENSE dosyası ya da https://opensource.org/licenses/MIT).
 */
/**
 * Verisunucu Bayi — WHMCS kancaları (1.4.0, 15.12.2026). verisunucubayi.php ile aynı klasörde durur; WHMCS kendiliğinden yükler.
 * - Cron: Verisunucu'da kurulumu bitmemiş hizmetler (onay, elle kurulum) eşitlenir; tek çalışmada en çok 5 hizmet, hizmet başına 10 dakikada bir.
 * - Kurulumu bitmemiş hizmetin hoş geldin e-postası bekletilir; IP gelince modül gönderir (müşteri boş bilgili e-posta almaz).
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

add_hook('AfterCronJob', 20, function ($vars) {
    try {
        if (!Capsule::schema()->hasTable('mod_verisunucubayi_bekleyen')) {
            return;
        }
        $simdi = time();
        $n = 0;
        foreach (Capsule::table('mod_verisunucubayi_bekleyen')->orderBy('son_deneme')->limit(50)->get() as $b) {
            if ($n >= 5) {
                break;
            }
            if ($b->son_deneme && strtotime((string) $b->son_deneme) > $simdi - 600) {
                continue;
            }
            $sid = (int) $b->hizmet_id;
            $durum = (string) Capsule::table('tblhosting')->where('id', $sid)->value('domainstatus');
            if (!in_array($durum, ['Pending', 'Active', 'Suspended'], true) || strtotime((string) $b->olusturma) < $simdi - 30 * 86400) {
                Capsule::table('mod_verisunucubayi_bekleyen')->where('hizmet_id', $sid)->delete();
                continue;
            }
            Capsule::table('mod_verisunucubayi_bekleyen')->where('hizmet_id', $sid)->update(['son_deneme' => date('Y-m-d H:i:s', $simdi)]);
            localAPI('ModuleCustom', ['serviceid' => $sid, 'func_name' => 'esitle']);
            $n++;
        }
    } catch (\Throwable $e) {
        logActivity('Verisunucu Bayi: eşitleme hatası: ' . $e->getMessage());
    }
});

add_hook('EmailPreSend', 20, function ($vars) {
    try {
        $sid = (int) ($vars['relid'] ?? 0);
        if ($sid <= 0 || !Capsule::schema()->hasTable('mod_verisunucubayi_bekleyen') || !Capsule::table('mod_verisunucubayi_bekleyen')->where('hizmet_id', $sid)->exists()) {
            return [];
        }
        // relid başka türde bir kaydın numarası da olabilir: yalnız bu ürünün kendi hoş geldin şablonu durdurulur
        $sablon = Capsule::table('tblhosting as h')->join('tblproducts as p', 'p.id', '=', 'h.packageid')->join('tblemailtemplates as e', 'e.id', '=', 'p.welcomeemail')
            ->where('h.id', $sid)->where('p.servertype', 'verisunucubayi')->value('e.name');
        if ($sablon && (string) $sablon === (string) ($vars['messagename'] ?? '')) {
            return ['abortsend' => true];
        }
    } catch (\Throwable $e) {
    }
    return [];
});
