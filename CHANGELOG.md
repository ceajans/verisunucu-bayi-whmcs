# Sürüm notları — WHMCS Modülü

## 1.4.0 — 2026-12-15
- Onay bekleyen ya da kurulan siparişin durumu yönetimde ve müşteri alanında görünür.
- Kurulum bitince IP, ek IP'ler ve kullanıcı adı WHMCS cron'uyla kendiliğinden yazılır (`hooks.php`); hoş geldin e-postası müşteriye o an, dolu bilgilerle gider.
- Verisunucu'da onaylanmayan siparişte yönetici bilgilendirilir ve hizmet yeniden oluşturulabilir.
- Yeni sürüm çıkınca hizmet sekmesinde ve Modül Ayarları'nda "Güncelleme geldi" uyarısı.
- API boş IP dönerse elle girilmiş IP silinmez.

## 1.3 — 2026-12-12
- Müşteri alanında DiyoVM sunucu durumu: güç, uptime, CPU, RAM ve disk kullanımı.
- Oyun ve lifetime hizmetlerinde yönetim paneli bağlantısı.
- Fiziksel sunucularda "ekibimizce hazırlanıyor" kurulum bilgisi.
- Yönetim > Hizmet sekmesinde Verisunucu hizmet numarası, ürün hattı ve canlı durum.
- Yapılandırma seçenekleri: Modül Ayarları'nda sabit JSON ya da `vs<id>|Ad` adlı seçeneklerle müşteri seçimi.

## 1.2 — 2026-12-11
- API adresi sabitlendi (anahtar başka adrese gitmez), çift sipariş koruması (`istek_no`), yönlendirme izlenmez.

## 1.1 — 2026-12-10
- İlk sürüm.
