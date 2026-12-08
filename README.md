# GRID 20 — Formula 1 Pilot Arşivi

GRID 20, oturum açmış kullanıcının Formula 1 pilot kayıtlarını ekleyip listeleyebildiği, düzenleyebildiği, arayabildiği ve silebildiği yerel bir PHP uygulamasıdır. Pilot verileri PHP tarafından JSON dosyasına yazılır. Açık veya koyu tema tercihi tarayıcının `localStorage` alanında saklanır.

## Özellikler

- PHP oturumu ile giriş ve çıkış
- `password_hash` ile saklanan parola ve `password_verify` ile doğrulama
- JSON dosyasında kalıcı pilot verileri
- Pilot ekleme, listeleme, güncelleme ve silme
- Pilot adı, takım veya ülkeye göre arama
- Açık ve koyu tema tercihini `localStorage` ile hatırlama
- PHP tarafında zorunlu alan, uzunluk ve araç numarası doğrulaması
- Başarı, hata, boş liste ve arama sonucu bulunamaması mesajları
- CSRF token kontrolü ve oturumda erişim denetimi
- `storage` klasörüne Apache üzerinden doğrudan erişimin engellenmesi

## Gereksinimler

- XAMPP (Apache ve PHP)
- Güncel bir web tarayıcısı

MySQL kullanılmaz.

## XAMPP ile çalıştırma

1. Proje klasörünü XAMPP kurulumundaki `htdocs` klasörüne kopyalayın. Örnek konum `C:\xampp\htdocs\grid20` olur.
2. XAMPP Control Panel'de Apache'yi başlatın.
3. Tarayıcıda `http://localhost/grid20/` adresini açın.
4. İlk açılışta uygulama `storage` klasörünü, JSON dosyalarını ve Apache erişim kuralını oluşturur.

## Deneme hesabı

- Kullanıcı adı: `demo`
- Parola: `grid20pit`

Bu hesap yalnızca yerel ders projesi içindir. İlk açılışta parola `password_hash` ile hashlenerek `storage/users.json` içinde saklanır.

## Veri dosyaları

- `storage/pilots.json` pilot kayıtlarını içerir.
- `storage/users.json` deneme hesabının parola hashini içerir.
- `storage/.htaccess` JSON dosyalarının web üzerinden doğrudan okunmasını engeller.

Veri klasörü yoksa uygulama ilk çalıştırmada oluşturur. JSON bozuksa veya okunamıyorsa uygulama kayıtları boş listeyle ezmez ve işlemi durduran anlaşılır bir hata gösterir.

## Tema tercihi

Kullanıcının seçtiği açık veya koyu tema `grid20-theme` anahtarıyla tarayıcı `localStorage` alanında saklanır. Sayfa yeniden açıldığında kayıtlı tercih uygulanır. Parola veya giriş yetkisi `localStorage` alanına yazılmaz.

## GitHub için

Kaynak dosyalarını, README'yi ve gerekiyorsa sentetik örnek verileri depoya ekleyin. Gerçek kişisel verileri veya gizli bilgileri eklemeyin. `storage` içindeki yerel kullanıcı ve pilot verileri proje klasöründe yerel kalmalıdır. Herkese açık depoda deneme hesabı bilgisi bulunması bu ders projesinin README gereksinimine uygundur.
