<?php
/**
 * WordPress için başlangıç ayar dosyası.
 *
 * Bu dosya kurulum sırasında wp-config.php dosyasının oluşturulabilmesi için
 * kullanılır. İsterseniz bu dosyayı kopyalayıp, ismini "wp-config.php" olarak değiştirip,
 * değerleri girerek de kullanabilirsiniz.
 *
 * Bu dosya şu ayarları içerir:
 * 
 * * Veritabanı ayarları
 * * Gizli anahtarlar
 * * Veritabanı tablo ön eki
 * * ABSPATH
 * 
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Veritabanı ayarları - Bu bilgileri servis sağlayıcınızdan alabilirsiniz ** //
/** WordPress için kullanılacak veritabanının adı */
define( 'DB_NAME', 'umutgym' );

/** Veritabanı kullanıcısı */
define( 'DB_USER', 'root' );

/** Veritabanı parolası */
define( 'DB_PASSWORD', '' );

/** Veritabanı sunucusu */
define( 'DB_HOST', 'localhost' );

/** Yaratılacak tablolar için veritabanı karakter seti. */
define( 'DB_CHARSET', 'utf8mb4' );

/** Veritabanı karşılaştırma tipi. Herhangi bir şüpheniz varsa bu değeri değiştirmeyin. */
define( 'DB_COLLATE', '' );

/**#@+
 * Eşsiz doğrulama anahtarları ve tuzlar.
 *
 * Her anahtar farklı bir karakter kümesi olmalı!
 * {@link http://api.wordpress.org/secret-key/1.1/salt WordPress.org secret-key service} servisini kullanarak yaratabilirsiniz.
 * 
 * Çerezleri geçersiz kılmak için istediğiniz zaman bu değerleri değiştirebilirsiniz.
 * Bu tüm kullanıcıların tekrar giriş yapmasını gerektirecektir.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         '8nxI7R)k}VvtDA1#0b69W+-A-XKP8`$_b>3?Q{Av@Yz3xPVWox_hs_R*MMZ7G:O#' );
define( 'SECURE_AUTH_KEY',  'F.Lyq^kUFf_nLCYE+_?0`tBhFsL?W#,+YMX8@*_}9h6LQgmI]qe6oBKpPLnDOD4^' );
define( 'LOGGED_IN_KEY',    '}<pEcOMCx0^5?cZP@Fa<VEXj8<c:QX6.Y17+-54b=ZC<}*96@uT/-kUhn^#La-3]' );
define( 'NONCE_KEY',        'd6[b[cyrO(}Vh25+<}6OcZmK+ec0@9IOw.,u4FAT;fv^5EG{*o/{*K){*fmJ?yz4' );
define( 'AUTH_SALT',        'wp]Ko{u^Hi>o#C+:YXs|Y?afy_d/ghLh(a@7eA|J6H<)JLK-+`>?8 ]P<:w#%Bl.' );
define( 'SECURE_AUTH_SALT', '+vwjR9kd/o2%(Mq,LL+Az<k/=</##7mM[hQa<RejoA|GnYB1PKu+$@fCvHL2L<m9' );
define( 'LOGGED_IN_SALT',   ',,*RdH|Fl$F^m$(ps$jB)xa]O}GT`qI/XMO<O8 r@g8[gw_s(l#&MmM9krvrvo52' );
define( 'NONCE_SALT',       'rXH(Oe)WL[&Onk@YZSh&WswucHT+sVnp|N=v=w3}%$C1o%qPjS-a7+vX:/2=TYd5' );

/**#@-*/

/**
 * WordPress veritabanı tablo ön eki.
 *
 * Tüm kurulumlara ayrı bir önek vererek bir veritabanına birden fazla kurulum yapabilirsiniz.
 * Sadece rakamlar, harfler ve alt çizgi lütfen.
 *
 * Kurulum sırasında veritabanı tabloları belirtilen önek ile oluşturulur. 
 * WordPress kurulduktan sonra bu değeri değiştirmek, sitenin kurulmamış
 * olduğunu düşünmesine neden olur.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * Geliştiriciler için: WordPress hata ayıklama modu.
 *
 * Bu değeri true olarak ayarlayıp geliştirme sırasında hataların ekrana
 * basılmasını sağlayabilirsiniz. Tema ve eklenti geliştiricilerinin geliştirme
 * aşamasında WP_DEBUG kullanmalarını önemle tavsiye ederiz.
 * 
 * Hata ayıklama için kullanabilecek diğer sabitler ile ilgili daha fazla bilgiyi
 * belgelerden edinebilirsiniz.
 * 
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Her türlü özel değeri bu satı ile "Hepsi bu kadar" yazan satır arasına ekleyebilirsiniz. */



/* Hepsi bu kadar. Mutlu bloglamalar! */

/** WordPress dizini için mutlak yol. */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

/** WordPress değişkenlerini ve yollarını kurar. */
require_once ABSPATH . 'wp-settings.php';