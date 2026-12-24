<?php
declare(strict_types=1);

/**
 * Add-ons screen: list registered add-ons and render their settings.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Addon\Addon_Settings;
use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Addons_Admin.
 */
class Addons_Admin {

	/**
	 * Plugin instance.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Settings renderer.
	 *
	 * @var Addon_Settings
	 */
	private $renderer;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin instance.
	 */
	public function __construct( $plugin ) {
		$this->plugin   = $plugin;
		$this->renderer = new Addon_Settings();
	}

	/**
	 * Display localized add-on copy where a reviewed translation is available.
	 *
	 * Add-on metadata remains plain strings for compatibility with WordPress
	 * plugin headers and independently installed packages. This screen applies
	 * the copy translations at render time, without changing the add-on API.
	 *
	 * @param string $slug Add-on slug.
	 * @param string $part Copy part: name, description or intro.
	 * @param string $fallback Original metadata.
	 * @return string
	 */
	public function localized_copy( $slug, $part, $fallback ) {
		$locale      = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		static $copy = array(
			'fa_IR' => array(
				'edd'          => array( 'name' => 'یوزرکرفت — ایزی دیجیتال دانلودز', 'description' => 'یکپارچه‌سازی کامل با Easy Digital Downloads: زبانه‌های سفارش‌ها، دانلودها، اشتراک‌ها و تخفیف‌ها را به بخش حساب کاربری یوزرکرفت اضافه می‌کند.', 'intro' => 'تاریخچهٔ خرید، دانلود فایل‌های دیجیتال، اشتراک‌های دوره‌ای فعال و کدهای تخفیف اعضا را از Easy Digital Downloads مستقیماً در پرتال حساب یوزرکرفت نمایش می‌دهد.' ),
				'support'       => array( 'name' => 'یوزرکرفت — پشتیبانی و تیکت', 'description' => 'سیستم تیکت اختصاصی: اعضا از حساب خود تیکت می‌فرستند، کارکنان از پیشخوان پاسخ می‌دهند، با دسته‌بندی، اولویت، یادداشت داخلی و پیوست امن.', 'intro' => 'سیستم تیکت اختصاصی برای پشتیبانی سایت: اعضا از حساب خود تیکت می‌فرستند و تیم شما از پیشخوان پاسخ می‌دهد. زبانهٔ «پشتیبانی» در حساب عضو: فهرست تیکت‌های خودش، فرم تیکت تازه با موضوع، دسته‌بندی، اولویت، محصول مرتبط، متن و پیوست، و ادامهٔ گفت‌وگو تا بسته‌شدن.' ),
				'woocommerce'   => array( 'name' => 'یوزرکرفت — ووکامرس', 'description' => 'سفارش‌ها، دانلودها، نشانی‌ها، روش‌های پرداخت و اشتراک‌های ووکامرس در بخش حساب — فقط خواندنی.', 'intro' => 'سوابق ووکامرس هر عضو را داخل پنل حساب UserCraft و در همان صفحهٔ بقیهٔ پروفایل نشان می‌دهد. سفارش‌ها با وضعیت، مبلغ کل و پیوندی که همان سفارش را در ووکامرس باز می‌کند.' ),
				'sms'           => array( 'name' => 'یوزرکرفت — پیامک', 'description' => 'تأیید شماره موبایل با کد یک‌بارمصرف در ثبت‌نام و پروفایل، و پیامک‌های اطلاع‌رسانی حساب.', 'intro' => 'شماره موبایل عضو را با یک کد یک‌بارمصرف تأیید می‌کند و پیامک‌های اطلاع‌رسانی حساب را از طریق یک پنل پیامک ایرانی می‌فرستد. فیلد شماره موبایل و ردیف «ارسال کد» در فرم‌های ثبت‌نام، پروفایل و حساب.' ),
				'core'         => array( 'name' => 'یوزرکرفت', 'description' => 'عضویت، پروفایل، فهرست اعضا و ارسال مطلب از فرانت‌اند در وردپرس.', 'intro' => 'هستهٔ یوزرکرفت ابزارهای عضویت و پروفایل را فراهم می‌کند و قابلیت‌های تکمیلی را می‌توان جداگانه با ادان‌ها افزود.' ),
				'bookmarks'    => array( 'name' => 'یوزرکرفت — نشان‌شده‌ها', 'description' => 'به اعضا اجازه می‌دهد نوشته‌ها و دستورهای پخت را برای بعد ذخیره کنند؛ همراه با دکمهٔ ذخیره، فهرست شخصی و زبانهٔ اختیاری پروفایل.', 'intro' => 'اعضا می‌توانند نوشته‌ها و دستورهای پخت را ذخیره کنند، فهرستشان را در حساب ببینند و در صورت تمایل زبانهٔ آن را به پروفایل اضافه کنند.' ),
				'captcha'      => array( 'name' => 'یوزرکرفت — کپچا', 'description' => 'reCAPTCHA نسخهٔ ۲ و ۳، Turnstile یا hCaptcha را به فرم‌های ثبت‌نام، ورود، بازیابی گذرواژه و ارسال مطلب اضافه می‌کند.', 'intro' => 'یک سرویس ضدربات را انتخاب کنید و فرم‌هایی را که باید محافظت شوند جداگانه مشخص کنید؛ اگر سرویس از دسترس خارج شود، کاربران پشت در نمی‌مانند.' ),
				'presence'     => array( 'name' => 'یوزرکرفت — وضعیت آنلاین', 'description' => 'وضعیت آنلاین اعضای واردشده را در پروفایل و کارت‌های اعضا نشان می‌دهد و امکان انصراف از نمایش را به هر عضو می‌دهد.', 'intro' => 'اعضا می‌بینند چه کسی آنلاین است؛ نشان وضعیت در پروفایل و کارت‌ها دیده می‌شود و هر عضو می‌تواند نمایش وضعیت خودش را خاموش کند.' ),
				'ratings'      => array( 'name' => 'یوزرکرفت — امتیاز و تروفی', 'description' => 'امتیاز یک تا پنج ستاره برای نوشته‌ها و کاربران، میانگین امتیازها و تروفی‌های خودکار یا اعطاشده توسط مدیر را فراهم می‌کند.', 'intro' => 'اعضا به نوشته‌ها و یکدیگر امتیاز می‌دهند؛ میانگین و شمار رأی‌ها نمایش داده می‌شود و تروفی‌ها برای دستاوردها یا به انتخاب مدیر اعطا می‌شوند.' ),
				'verification' => array( 'name' => 'یوزرکرفت — تأیید هویت', 'description' => 'اعضا درخواست نشان تأیید می‌دهند و مدیر آن را بررسی می‌کند؛ همچنین می‌توان تغییرات پروفایل اعضای تأییدشده را برای بازبینی نگه داشت.', 'intro' => 'درخواست‌های نشان تأیید را از یک صف بررسی کنید و در صورت نیاز تغییرات پروفایل اعضای تأییدشده را پیش از انتشار تأیید کنید.' ),
				'social-login' => array( 'name' => 'یوزرکرفت — ورود اجتماعی', 'description' => 'ورود و ثبت‌نام با Google، Facebook، GitHub یا Telegram را با اطلاعات برنامهٔ خودتان و امکان کنترل ساخت حساب فراهم می‌کند.', 'intro' => 'اعضا با حساب Google، Facebook، GitHub یا Telegram وارد می‌شوند؛ ساخت حساب تازه فقط در صورت اجازهٔ مدیر انجام می‌شود.' ),
				'social-links' => array( 'name' => 'یوزرکرفت — پیوندهای اجتماعی', 'description' => 'اجازه می‌دهد اعضا پیوند شبکه‌های اجتماعی‌شان را به پروفایل اضافه کنند و مدیر شبکه‌های قابل‌استفاده را انتخاب کند.', 'intro' => 'اعضا نام کاربری شبکه‌های اجتماعی‌شان را وارد می‌کنند و پیوندهای انتخاب‌شده زیر نامشان در پروفایل نمایش داده می‌شود.' ),
				'submission'   => array( 'name' => 'یوزرکرفت — ارسال مطلب از فرانت‌اند', 'description' => 'اعضا از بخش عمومی سایت مطلب می‌فرستند، نوشته‌های خود را مدیریت می‌کنند و تغییر یا حذف را برای تأیید مدیر درخواست می‌دهند.', 'intro' => 'اعضا بدون ورود به پیشخوان مطلب می‌فرستند؛ شما پیش از انتشار نوشته‌ها و درخواست‌های ویرایش یا حذف را بررسی می‌کنید.' ),
				'recipes'      => array( 'name' => 'یوزرکرفت — دستورهای پخت', 'description' => 'فرم ارسال دستور پخت را به WP Recipe Maker متصل می‌کند تا مواد اولیه، مراحل، زمان و دسته‌بندی‌ها به‌صورت دستور واقعی ذخیره شوند.', 'intro' => 'اعضا دستور پخت کامل را از فرانت‌اند می‌فرستند و در صورت نصب WP Recipe Maker، نتیجه مستقیماً به دستور قابل‌ویرایش تبدیل می‌شود.' ),
			),
			'ar'    => array(
				'edd'          => array( 'name' => 'يوزركرافت — إيزي ديجيتال داونلودز', 'description' => 'تكامل كامل مع Easy Digital Downloads: يضيف تبويبات الطلبات والتنزيلات والاشتراكات والخصومات إلى منطقة حساب العضو في يوزركرافت.', 'intro' => 'يعرض سجل مشتريات العضو وتنزيلات الملفات الرقمية والاشتراكات المتجددة النشطة وقسائم الخصم من Easy Digital Downloads مباشرة داخل بوابة حساب يوزركرافت.' ),
				'support'       => array( 'name' => 'يوزركرافت — الدعم والتذاكر', 'description' => 'نظام تذاكر مخصص: يفتح الأعضاء التذاكر من حساباتهم ويرد الموظفون من لوحة التحكم، مع التصنيفات والأولويات والملاحظات الداخلية والمرفقات الآمنة.', 'intro' => 'نظام تذاكر دعم مخصص لموقعك: يفتح الأعضاء التذاكر من حساباتهم ويجيب فريقك من لوحة التحكم. علامة تبويب «الدعم» في حساب العضو: قائمة تذاكره، ونموذج تذكرة جديدة بالموضوع والتصنيف والأولوية والمنتج المرتبط والنص والمرفقات، ومحادثة للرد حتى إغلاق التذكرة.' ),
				'woocommerce'   => array( 'name' => 'يوزركرافت — ووكامرس', 'description' => 'طلبات WooCommerce وتنزيلاته وعناوينه وطرق الدفع والاشتراكات في لوحة الحساب — للقراءة فقط.', 'intro' => 'يعرض سجلات WooCommerce الخاصة بالعضو داخل لوحة حساب UserCraft، في الشاشة نفسها مع بقية ملفه الشخصي. الطلبات مع حالتها ومجموعها ورابط يفتح الطلب نفسه في WooCommerce.' ),
				'sms'           => array( 'name' => 'يوزركرافت — الرسائل القصيرة', 'description' => 'التحقق من رقم الجوال برمز لمرة واحدة عند التسجيل وفي الملف الشخصي، وإشعارات الحساب برسائل قصيرة.', 'intro' => 'يوثّق رقم جوال العضو برمز لمرة واحدة ويرسل إشعارات الحساب عبر لوحة رسائل قصيرة إيرانية. حقل لرقم الجوال وصف «إرسال الرمز» في نماذج التسجيل والملف الشخصي والحساب.' ),
				'core'         => array( 'name' => 'يوزركرافت', 'description' => 'العضويات والملفات الشخصية وأدلة الأعضاء والنشر من الواجهة الأمامية في ووردبريس.', 'intro' => 'يوفر يوزركرافت أساس العضويات والملفات الشخصية، ويمكن إضافة الميزات الأخرى كإضافات مستقلة.' ),
				'bookmarks'    => array( 'name' => 'يوزركرافت — المحفوظات', 'description' => 'يتيح للأعضاء حفظ المقالات والوصفات للرجوع إليها، مع زر للحفظ وقائمة في الحساب وعلامة تبويب اختيارية في الملف الشخصي.', 'intro' => 'يمكن للأعضاء حفظ المقالات والوصفات، وعرض قائمتهم في الحساب، وإضافة علامة تبويب لها إلى الملف الشخصي عند الحاجة.' ),
				'captcha'      => array( 'name' => 'يوزركرافت — التحقق من الروبوتات', 'description' => 'يضيف reCAPTCHA الإصدارين 2 و3 أو Turnstile أو hCaptcha إلى نماذج التسجيل وتسجيل الدخول واستعادة كلمة المرور وإرسال المحتوى.', 'intro' => 'اختر خدمة واحدة لمكافحة الروبوتات وحدد النماذج التي تريد حمايتها؛ تعطل الخدمة لا يمنع الأعضاء من استخدام الموقع.' ),
				'presence'     => array( 'name' => 'يوزركرافت — حالة الاتصال', 'description' => 'يعرض حالة اتصال الأعضاء المسجلين في الملفات الشخصية وبطاقات الأعضاء، مع إمكانية إخفاء الحالة لكل عضو.', 'intro' => 'تُظهر الملفات والبطاقات من هو متصل الآن، ويمكن لكل عضو إيقاف عرض حالة اتصاله.' ),
				'ratings'      => array( 'name' => 'يوزركرافت — التقييمات والجوائز', 'description' => 'يوفر تقييمات من نجمة إلى خمس للمقالات والأعضاء، ومتوسطاتها، وجوائز تلقائية أو يمنحها مدير الموقع.', 'intro' => 'يقيّم الأعضاء المقالات بعضهم بعضاً؛ يظهر المتوسط وعدد الأصوات، وتُمنح الجوائز للإنجازات أو بقرار المدير.' ),
				'verification' => array( 'name' => 'يوزركرافت — توثيق الحساب', 'description' => 'يتيح للأعضاء طلب شارة التوثيق ولمدير الموقع مراجعتها، مع إمكانية مراجعة تغييرات ملفات الأعضاء الموثقين قبل نشرها.', 'intro' => 'راجع طلبات شارة التوثيق من قائمة واحدة، ويمكنك أيضاً اعتماد تغييرات الملف الشخصي للأعضاء الموثقين قبل نشرها.' ),
				'social-login' => array( 'name' => 'يوزركرافت — تسجيل الدخول الاجتماعي', 'description' => 'يتيح تسجيل الدخول والتسجيل عبر Google أو Facebook أو GitHub أو Telegram باستخدام بيانات التطبيق الخاصة بالموقع.', 'intro' => 'يسجل الأعضاء الدخول بحساباتهم على Google أو Facebook أو GitHub أو Telegram؛ وإنشاء حساب جديد يخضع لإعداداتك.' ),
				'social-links' => array( 'name' => 'يوزركرافت — روابط التواصل الاجتماعي', 'description' => 'يتيح للأعضاء إضافة روابط شبكاتهم الاجتماعية إلى ملفاتهم، ويختار المدير الشبكات المتاحة.', 'intro' => 'يضيف الأعضاء أسماء حساباتهم الاجتماعية، وتظهر الروابط المختارة أسفل أسمائهم في الملف الشخصي.' ),
				'submission'   => array( 'name' => 'يوزركرافت — النشر من الواجهة الأمامية', 'description' => 'يتيح للأعضاء إرسال المقالات وإدارة منشوراتهم وطلب تعديلها أو حذفها، مع مراجعة المدير قبل النشر.', 'intro' => 'ينشر الأعضاء من واجهة الموقع دون دخول لوحة التحكم؛ وتراجع أنت المقالات وتعديلاتهم وطلبات الحذف.' ),
				'recipes'      => array( 'name' => 'يوزركرافت — وصفات الطعام', 'description' => 'يربط نموذج إرسال الوصفات بـ WP Recipe Maker لحفظ المكونات والخطوات والأوقات والتصنيفات كوصفة فعلية.', 'intro' => 'يرسل الأعضاء وصفات كاملة من الواجهة؛ وعند تثبيت WP Recipe Maker تُحفظ كوصفات قابلة للتحرير.' ),
			),
			'de_DE' => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => 'Vollständige Integration von Easy Digital Downloads: ergänzt die Bereiche Bestellungen, Downloads, Abonnements und Rabatte im Mitgliedskonto von UserCraft.', 'intro' => 'Zeigt Bestellverlauf, digitale Dateidownloads, aktive Abonnements und Rabattgutscheine aus Easy Digital Downloads direkt im UserCraft-Kundenbereich.' ),
				'support'       => array( 'name' => 'UserCraft — Support & Tickets', 'description' => 'Ein eigenes Ticketsystem: Mitglieder eröffnen Tickets aus ihrem Konto, das Team antwortet aus dem Dashboard — mit Kategorien, Prioritäten, internen Notizen und sicheren Anhängen.', 'intro' => 'Ein eigenes Support-Ticketsystem für Ihre Website: Mitglieder eröffnen Tickets aus ihrem Konto, Ihr Team antwortet im Dashboard. Ein Support-Bereich im Mitgliedskonto: die eigene Ticketliste, ein Formular für ein neues Ticket mit Betreff, Kategorie, Priorität, zugehörigem Produkt, Nachricht und Anhängen sowie ein Verlauf zum Antworten bis zum Schließen.' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => 'WooCommerce-Bestellungen, Downloads, Adressen, Zahlungsarten und Abos im Kontobereich — schreibgeschützt.', 'intro' => 'Zeigt die eigenen WooCommerce-Datensätze eines Mitglieds im UserCraft-Kontobereich, auf demselben Bildschirm wie der Rest seines Profils. Bestellungen mit Status, Summe und einem Link, der dieselbe Bestellung in WooCommerce öffnet.' ),
				'sms'           => array( 'name' => 'UserCraft — SMS', 'description' => 'Mobilnummernbestätigung mit Einmalcode bei Registrierung und Profil sowie Kontobenachrichtigungen per SMS.', 'intro' => 'Bestätigt die Mobilnummer eines Mitglieds mit einem Einmalcode und sendet Kontobenachrichtigungen über ein iranisches SMS-Panel. Ein Mobilnummernfeld und eine Zeile „Code senden“ in Registrierungs-, Profil- und Kontoformularen.' ),
				'bookmarks'    => array( 'name' => 'UserCraft — Lesezeichen', 'description' => 'Mitglieder können Beiträge und Rezepte speichern, um sie später wiederzufinden.', 'intro' => 'Mitglieder speichern Beiträge und Rezepte, sehen ihre Liste im Konto und können sie optional im Profil anzeigen.' ),
				'captcha'      => array( 'name' => 'UserCraft — Captcha', 'description' => 'Schützt Registrierungs-, Anmelde-, Passwort-zurücksetzen- und Beitragsformulare mit reCAPTCHA, Turnstile oder hCaptcha.', 'intro' => 'Wählen Sie einen Captcha-Dienst und die Formulare, die geschützt werden sollen; ein Ausfall sperrt Mitglieder nicht aus.' ),
				'presence'     => array( 'name' => 'UserCraft — Online-Status', 'description' => 'Zeigt den Online-Status angemeldeter Mitglieder in Profilen und Mitgliedskarten an.', 'intro' => 'Mitglieder sehen, wer gerade online ist; jeder kann die Anzeige des eigenen Status deaktivieren.' ),
				'ratings'      => array( 'name' => 'UserCraft — Bewertungen und Trophäen', 'description' => 'Sternebewertungen für Beiträge und Mitglieder, Durchschnittswerte und automatische oder manuell vergebene Trophäen.', 'intro' => 'Mitglieder bewerten Beiträge und andere Mitglieder; Erfolge bringen Trophäen, die auch die Website-Verwaltung vergeben kann.' ),
				'verification' => array( 'name' => 'UserCraft — Verifizierung', 'description' => 'Mitglieder beantragen ein Verifizierungsabzeichen, das die Website-Verwaltung prüft.', 'intro' => 'Prüfen Sie Anträge auf das Verifizierungsabzeichen und Änderungen an Profilen verifizierter Mitglieder.' ),
				'social-login' => array( 'name' => 'UserCraft — Social Login', 'description' => 'Anmeldung und Registrierung über Google, Facebook, GitHub oder Telegram mit Ihren eigenen Zugangsdaten.', 'intro' => 'Mitglieder melden sich mit ihrem sozialen Konto an; neue Konten werden nur nach Ihrer Freigabe erstellt.' ),
				'social-links' => array( 'name' => 'UserCraft — Soziale Netzwerke', 'description' => 'Mitglieder fügen Links zu ihren sozialen Profilen hinzu; Sie wählen die verfügbaren Netzwerke aus.', 'intro' => 'Mitglieder geben ihre Kontonamen ein, und ausgewählte soziale Links erscheinen im Profil.' ),
				'submission'   => array( 'name' => 'UserCraft — Beiträge im Frontend', 'description' => 'Mitglieder reichen Beiträge ein und verwalten Bearbeitungs- und Löschanfragen, die von der Website-Verwaltung geprüft werden.', 'intro' => 'Mitglieder veröffentlichen Beiträge ohne Dashboard-Zugang; Sie prüfen Einreichungen sowie Änderungs- und Löschanfragen.' ),
				'recipes'      => array( 'name' => 'UserCraft — Rezepte', 'description' => 'Verbindet das Rezeptformular mit WP Recipe Maker und speichert Zutaten, Schritte und Zeiten als Rezept.', 'intro' => 'Mitglieder senden vollständige Rezepte im Frontend; mit WP Recipe Maker lassen sie sich dort weiterbearbeiten.' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => 'Mitgliedschaften, Profile, Mitgliederverzeichnisse und Beitragsveröffentlichung im WordPress-Frontend.', 'intro' => 'UserCraft stellt die Grundlage für Mitgliedschaften und Profile bereit; zusätzliche Funktionen lassen sich einzeln als Add-ons installieren.' ),
			),
			'es_ES' => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => 'Integración completa con Easy Digital Downloads: añade las pestañas de pedidos, descargas, suscripciones y descuentos al área de cuenta de UserCraft.', 'intro' => 'Muestra el historial de compras, las descargas de archivos digitales, las suscripciones activas y los cupones de descuento de Easy Digital Downloads directamente en la cuenta de UserCraft.' ),
				'support'       => array( 'name' => 'UserCraft — Soporte y tickets', 'description' => 'Un sistema de tickets propio: los miembros abren tickets desde su cuenta, el equipo responde desde el panel, con categorías, prioridades, notas internas y archivos adjuntos seguros.', 'intro' => 'Un sistema de tickets de soporte propio para tu sitio: los miembros abren tickets desde su cuenta y tu equipo responde desde el panel. Una pestaña Soporte en la cuenta del miembro: su lista de tickets, un formulario de ticket nuevo con asunto, categoría, prioridad, producto relacionado, mensaje y adjuntos, y un hilo para responder hasta que se cierre.' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => 'Pedidos, descargas, direcciones, métodos de pago y suscripciones de WooCommerce en el área de cuenta, solo lectura.', 'intro' => 'Muestra los registros de WooCommerce de cada miembro dentro del panel de cuenta de Usercraft, en la misma pantalla que el resto de su perfil. Pedidos con estado, total y un enlace que abre el mismo pedido en WooCommerce.' ),
				'sms'           => array( 'name' => 'UserCraft — SMS', 'description' => 'Verificación del número de móvil con un código de un solo uso en el registro y el perfil, y avisos de cuenta por SMS.', 'intro' => 'Verifica el número de móvil de un miembro con un código de un solo uso y envía los avisos de cuenta mediante un panel de SMS iraní. Un campo de número de móvil y una fila «Enviar código» en los formularios de registro, perfil y cuenta.' ),
				'bookmarks'    => array( 'name' => 'UserCraft — Guardados', 'description' => 'Permite guardar entradas y recetas para consultarlas más tarde.', 'intro' => 'Los miembros guardan entradas y recetas, consultan su lista en la cuenta y pueden mostrarla en el perfil.' ),
				'captcha'      => array( 'name' => 'UserCraft — Captcha', 'description' => 'Protege los formularios de registro, acceso, recuperación de contraseña y publicación con reCAPTCHA, Turnstile o hCaptcha.', 'intro' => 'Elige un servicio y los formularios que quieres proteger; una interrupción no bloqueará a los miembros.' ),
				'presence'     => array( 'name' => 'UserCraft — Estado en línea', 'description' => 'Muestra el estado en línea de los miembros en sus perfiles y tarjetas.', 'intro' => 'Los miembros pueden ver quién está conectado y ocultar su propio estado cuando quieran.' ),
				'ratings'      => array( 'name' => 'UserCraft — Valoraciones y trofeos', 'description' => 'Añade valoraciones con estrellas, medias y trofeos automáticos o concedidos por la administración.', 'intro' => 'Valora publicaciones y miembros, consulta la media y reconoce logros con trofeos.' ),
				'verification' => array( 'name' => 'UserCraft — Verificación', 'description' => 'Permite solicitar la insignia de verificación y revisar las solicitudes desde el panel.', 'intro' => 'Revisa las solicitudes de verificación y, si lo deseas, los cambios de perfiles verificados.' ),
				'social-login' => array( 'name' => 'UserCraft — Acceso social', 'description' => 'Permite acceder o registrarse con Google, Facebook, GitHub o Telegram usando tus propias credenciales.', 'intro' => 'Los miembros usan sus cuentas sociales para acceder; tú decides si pueden crear cuentas nuevas.' ),
				'social-links' => array( 'name' => 'UserCraft — Redes sociales', 'description' => 'Permite añadir enlaces sociales al perfil y elegir qué redes están disponibles.', 'intro' => 'Los miembros añaden sus nombres de usuario y los enlaces elegidos aparecen en su perfil.' ),
				'submission'   => array( 'name' => 'UserCraft — Publicación desde el sitio', 'description' => 'Permite enviar y gestionar publicaciones desde el sitio, con revisión de cambios y eliminaciones.', 'intro' => 'Los miembros escriben sin entrar al panel; tú revisas las publicaciones y las solicitudes de edición o eliminación.' ),
				'recipes'      => array( 'name' => 'UserCraft — Recetas', 'description' => 'Conecta el formulario de recetas con WP Recipe Maker y guarda ingredientes, pasos y tiempos.', 'intro' => 'Los miembros envían recetas completas desde el sitio; WP Recipe Maker permite editarlas como recetas nativas.' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => 'Membresías, perfiles, directorios de miembros y publicación desde el sitio para WordPress.', 'intro' => 'UserCraft ofrece la base para membresías y perfiles; las funciones adicionales se instalan por separado como complementos.' ),
			),
			'fr_FR' => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => 'Intégration complète d’Easy Digital Downloads : ajoute les onglets commandes, téléchargements, abonnements et remises à l’espace compte de UserCraft.', 'intro' => 'Affiche l’historique des achats, les téléchargements de fichiers numériques, les abonnements actifs et les codes de réduction d’Easy Digital Downloads directement dans l’espace compte de UserCraft.' ),
				'support'       => array( 'name' => 'UserCraft — Support et tickets', 'description' => 'Un système de tickets dédié : les membres ouvrent un ticket depuis leur compte, l’équipe répond depuis l’administration, avec catégories, priorités, notes internes et pièces jointes sécurisées.', 'intro' => 'Un système de tickets de support dédié à votre site : les membres ouvrent un ticket depuis leur compte et votre équipe répond depuis l’administration. Un onglet Support dans le compte du membre : sa liste de tickets, un formulaire de nouveau ticket avec objet, catégorie, priorité, produit lié, message et pièces jointes, puis une discussion pour répondre jusqu’à la clôture.' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => 'Commandes, téléchargements, adresses, moyens de paiement et abonnements WooCommerce dans l’espace compte — en lecture seule.', 'intro' => 'Affiche les données WooCommerce du membre dans le panneau de compte Usercraft, sur le même écran que le reste de son profil. Commandes avec statut, total et un lien qui ouvre la même commande dans WooCommerce.' ),
				'sms'           => array( 'name' => 'UserCraft — SMS', 'description' => 'Vérification du numéro de mobile par code à usage unique à l’inscription et dans le profil, et notifications de compte par SMS.', 'intro' => 'Vérifie le numéro de mobile d’un membre avec un code à usage unique et envoie les notifications de compte via un panneau SMS iranien. Un champ numéro de mobile et une ligne « Envoyer le code » dans les formulaires d’inscription, de profil et de compte.' ),
				'bookmarks'    => array( 'name' => 'UserCraft — Favoris', 'description' => 'Permet aux membres d’enregistrer des articles et des recettes pour les retrouver plus tard.', 'intro' => 'Les membres enregistrent des contenus, retrouvent leur liste dans leur compte et peuvent l’afficher sur leur profil.' ),
				'captcha'      => array( 'name' => 'UserCraft — Captcha', 'description' => 'Protège les formulaires d’inscription, de connexion, de récupération du mot de passe et de publication.', 'intro' => 'Choisissez reCAPTCHA, Turnstile ou hCaptcha et les formulaires à protéger; une panne ne bloque pas les membres.' ),
				'presence'     => array( 'name' => 'UserCraft — Statut en ligne', 'description' => 'Affiche le statut en ligne des membres sur les profils et les cartes.', 'intro' => 'Les membres voient qui est en ligne et peuvent masquer leur propre statut.' ),
				'ratings'      => array( 'name' => 'UserCraft — Notes et trophées', 'description' => 'Notes par étoiles pour les articles et les membres, moyennes et trophées automatiques ou attribués par l’administration.', 'intro' => 'Évaluez les articles et les membres, consultez leurs moyennes et récompensez leurs réussites.' ),
				'verification' => array( 'name' => 'UserCraft — Vérification', 'description' => 'Permet de demander le badge de vérification et de traiter les demandes dans l’administration.', 'intro' => 'Examinez les demandes de badge et, si nécessaire, les changements de profil des membres vérifiés.' ),
				'social-login' => array( 'name' => 'UserCraft — Connexion sociale', 'description' => 'Connexion et inscription avec Google, Facebook, GitHub ou Telegram et vos propres identifiants.', 'intro' => 'Les membres se connectent avec leur compte social; vous décidez si de nouveaux comptes peuvent être créés.' ),
				'social-links' => array( 'name' => 'UserCraft — Liens sociaux', 'description' => 'Permet aux membres d’ajouter des liens sociaux à leur profil; vous choisissez les réseaux proposés.', 'intro' => 'Les membres indiquent leurs comptes et les liens sélectionnés apparaissent sur leur profil.' ),
				'submission'   => array( 'name' => 'UserCraft — Publications en façade', 'description' => 'Permet aux membres de publier et de gérer leurs demandes de modification ou de suppression, soumises à révision.', 'intro' => 'Les membres écrivent sans accéder à l’administration; vous examinez les publications et leurs demandes.' ),
				'recipes'      => array( 'name' => 'UserCraft — Recettes', 'description' => 'Relie le formulaire de recettes à WP Recipe Maker pour enregistrer ingrédients, étapes et durées.', 'intro' => 'Les membres envoient des recettes complètes; WP Recipe Maker les rend modifiables comme des recettes natives.' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => 'Adhésions, profils, annuaires de membres et publication en façade pour WordPress.', 'intro' => 'UserCraft fournit la base des adhésions et des profils; les fonctions supplémentaires s’ajoutent séparément sous forme d’extensions.' ),
			),
			'it_IT' => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => 'Integrazione completa con Easy Digital Downloads: aggiunge le schede ordini, download, abbonamenti e sconti all’area account di UserCraft.', 'intro' => 'Mostra lo storico degli acquisti, i download dei file digitali, gli abbonamenti attivi e i codici sconto di Easy Digital Downloads direttamente nell’area account di UserCraft.' ),
				'support'       => array( 'name' => 'UserCraft — Supporto e ticket', 'description' => 'Un sistema di ticket dedicato: i membri aprono ticket dal proprio account, lo staff risponde dalla bacheca, con categorie, priorità, note interne e allegati sicuri.', 'intro' => 'Un sistema di ticket di supporto dedicato al tuo sito: i membri aprono ticket dal proprio account e il tuo team risponde dalla bacheca. Una scheda Supporto nell’account del membro: la sua lista di ticket, un modulo per un nuovo ticket con oggetto, categoria, priorità, prodotto collegato, messaggio e allegati, e una conversazione per rispondere fino alla chiusura.' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => 'Ordini, download, indirizzi, metodi di pagamento e abbonamenti WooCommerce nell’area account — in sola lettura.', 'intro' => 'Mostra i dati WooCommerce del membro nel pannello account di Usercraft, nella stessa schermata del resto del profilo. Ordini con stato, totale e un link che apre lo stesso ordine in WooCommerce.' ),
				'sms'           => array( 'name' => 'UserCraft — SMS', 'description' => 'Verifica del numero di cellulare con codice monouso in registrazione e profilo, e notifiche account via SMS.', 'intro' => 'Verifica il numero di cellulare di un membro con un codice monouso e invia le notifiche account tramite un pannello SMS iraniano. Un campo numero di cellulare e una riga «Invia codice» nei moduli di registrazione, profilo e account.' ),
				'bookmarks'    => array( 'name' => 'UserCraft — Salvati', 'description' => 'Permette ai membri di salvare articoli e ricette da consultare in seguito.', 'intro' => 'I membri salvano articoli e ricette, consultano l’elenco nell’account e possono mostrarlo nel profilo.' ),
				'captcha'      => array( 'name' => 'UserCraft — Captcha', 'description' => 'Protegge i moduli di registrazione, accesso, recupero password e invio contenuti con reCAPTCHA, Turnstile o hCaptcha.', 'intro' => 'Scegli il servizio e i moduli da proteggere; un’interruzione non impedirà ai membri di usare il sito.' ),
				'presence'     => array( 'name' => 'UserCraft — Stato online', 'description' => 'Mostra lo stato online dei membri nei profili e nelle schede.', 'intro' => 'I membri vedono chi è online e possono nascondere il proprio stato.' ),
				'ratings'      => array( 'name' => 'UserCraft — Valutazioni e trofei', 'description' => 'Valutazioni a stelle per articoli e membri, medie e trofei automatici o assegnati dall’amministratore.', 'intro' => 'Valuta articoli e membri, consulta le medie e premia i risultati con trofei.' ),
				'verification' => array( 'name' => 'UserCraft — Verifica', 'description' => 'Permette di richiedere il badge di verifica e gestire le richieste dalla bacheca.', 'intro' => 'Esamina le richieste di verifica e, se necessario, le modifiche ai profili verificati.' ),
				'social-login' => array( 'name' => 'UserCraft — Accesso social', 'description' => 'Accesso e registrazione con Google, Facebook, GitHub o Telegram usando le proprie credenziali.', 'intro' => 'I membri accedono con i propri account social; decidi tu se consentire la creazione di nuovi account.' ),
				'social-links' => array( 'name' => 'UserCraft — Link social', 'description' => 'Permette ai membri di aggiungere link social al profilo e scegliere le reti disponibili.', 'intro' => 'I membri inseriscono i propri account e i link selezionati appaiono nel profilo.' ),
				'submission'   => array( 'name' => 'UserCraft — Invio articoli dal sito', 'description' => 'Consente di inviare e gestire articoli dal sito, con revisione delle modifiche e delle eliminazioni.', 'intro' => 'I membri scrivono senza accedere alla bacheca; tu controlli articoli e richieste di modifica o eliminazione.' ),
				'recipes'      => array( 'name' => 'UserCraft — Ricette', 'description' => 'Collega il modulo ricette a WP Recipe Maker e salva ingredienti, passaggi e tempi come ricette.', 'intro' => 'I membri inviano ricette complete dal sito; WP Recipe Maker le rende modificabili come ricette native.' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => 'Iscrizioni, profili, elenchi di membri e pubblicazione dal sito per WordPress.', 'intro' => 'UserCraft offre le funzioni di base per iscrizioni e profili; le funzionalità aggiuntive si installano separatamente come componenti aggiuntivi.' ),
			),
			'pt_BR' => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => 'Integração completa com o Easy Digital Downloads: adiciona as abas de pedidos, downloads, assinaturas e descontos à área de conta do UserCraft.', 'intro' => 'Mostra o histórico de compras, os downloads de arquivos digitais, as assinaturas ativas e os cupons de desconto do Easy Digital Downloads diretamente na conta do UserCraft.' ),
				'support'       => array( 'name' => 'UserCraft — Suporte e tickets', 'description' => 'Um sistema de tickets dedicado: os membros abrem tickets na sua conta, a equipa responde no painel, com categorias, prioridades, notas internas e anexos seguros.', 'intro' => 'Um sistema de tickets de suporte dedicado ao seu site: os membros abrem tickets na sua conta e a sua equipa responde no painel. Um separador Suporte na conta do membro: a sua lista de tickets, um formulário de novo ticket com assunto, categoria, prioridade, produto relacionado, mensagem e anexos, e uma conversa para responder até fechar.' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => 'Encomendas, descargas, endereços, métodos de pagamento e subscrições do WooCommerce na área de conta — só de leitura.', 'intro' => 'Mostra os registos WooCommerce do membro dentro do painel de conta do Usercraft, no mesmo ecrã que o resto do perfil. Encomendas com estado, total e uma ligação que abre a mesma encomenda no WooCommerce.' ),
				'sms'           => array( 'name' => 'UserCraft — SMS', 'description' => 'Verificação do número de telemóvel com código de uso único no registo e no perfil, e notificações de conta por SMS.', 'intro' => 'Verifica o número de telemóvel de um membro com um código de uso único e envia notificações de conta através de um painel SMS iraniano. Um campo de número de telemóvel e uma linha «Enviar código» nos formulários de registo, perfil e conta.' ),
				'bookmarks'    => array( 'name' => 'UserCraft — Salvos', 'description' => 'Permite que os membros salvem posts e receitas para consultar depois.', 'intro' => 'Os membros salvam conteúdo, consultam a lista na conta e podem exibi-la no perfil.' ),
				'captcha'      => array( 'name' => 'UserCraft — Captcha', 'description' => 'Protege os formulários de cadastro, login, recuperação de senha e envio de conteúdo.', 'intro' => 'Escolha reCAPTCHA, Turnstile ou hCaptcha e quais formulários proteger; uma falha não bloqueia os membros.' ),
				'presence'     => array( 'name' => 'UserCraft — Status online', 'description' => 'Exibe o status online dos membros nos perfis e cartões.', 'intro' => 'Os membros veem quem está online e podem ocultar o próprio status.' ),
				'ratings'      => array( 'name' => 'UserCraft — Avaliações e troféus', 'description' => 'Avaliações por estrelas para posts e membros, médias e troféus automáticos ou concedidos pela administração.', 'intro' => 'Avalie posts e membros, consulte as médias e reconheça conquistas com troféus.' ),
				'verification' => array( 'name' => 'UserCraft — Verificação', 'description' => 'Permite solicitar o selo de verificação e revisar os pedidos no painel.', 'intro' => 'Analise pedidos de verificação e, se quiser, alterações nos perfis verificados.' ),
				'social-login' => array( 'name' => 'UserCraft — Login social', 'description' => 'Login e cadastro com Google, Facebook, GitHub ou Telegram usando suas próprias credenciais.', 'intro' => 'Os membros entram com suas contas sociais; você decide se novas contas podem ser criadas.' ),
				'social-links' => array( 'name' => 'UserCraft — Links sociais', 'description' => 'Permite que os membros adicionem links sociais ao perfil e escolham as redes disponíveis.', 'intro' => 'Os membros informam seus perfis e os links escolhidos aparecem na página pessoal.' ),
				'submission'   => array( 'name' => 'UserCraft — Publicação pelo site', 'description' => 'Permite enviar e gerenciar posts pelo site, com revisão de alterações e exclusões.', 'intro' => 'Os membros escrevem sem acessar o painel; você revisa posts e pedidos de alteração ou exclusão.' ),
				'recipes'      => array( 'name' => 'UserCraft — Receitas', 'description' => 'Conecta o formulário de receitas ao WP Recipe Maker para salvar ingredientes, etapas e tempos.', 'intro' => 'Os membros enviam receitas completas pelo site, prontas para edição no WP Recipe Maker.' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => 'Associações, perfis, diretórios de membros e publicação pelo site para WordPress.', 'intro' => 'O UserCraft oferece a base para associações e perfis; os recursos adicionais podem ser instalados separadamente como complementos.' ),
			),
			'ru_RU' => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => 'Полная интеграция с Easy Digital Downloads: добавляет вкладки заказов, загрузок, подписок и скидок в личный кабинет UserCraft.', 'intro' => 'Показывает историю покупок, загрузки цифровых файлов, активные подписки и купоны на скидку из Easy Digital Downloads прямо в личном кабинете UserCraft.' ),
				'support'       => array( 'name' => 'UserCraft — Поддержка и заявки', 'description' => 'Собственная система обращений: участники создают заявки из аккаунта, сотрудники отвечают из панели управления — с категориями, приоритетами, внутренними заметками и безопасными вложениями.', 'intro' => 'Собственная система обращений в поддержку для вашего сайта: участники создают заявки из аккаунта, а команда отвечает из панели управления. Вкладка «Поддержка» в аккаунте участника: список своих обращений, форма новой заявки с темой, категорией, приоритетом, связанным продуктом, сообщением и вложениями, и переписка до закрытия.' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => 'Заказы, загрузки, адреса, способы оплаты и подписки WooCommerce в личном кабинете — только чтение.', 'intro' => 'Показывает данные WooCommerce участника в панели аккаунта Usercraft, на том же экране, что и остальной профиль. Заказы со статусом, суммой и ссылкой, открывающей тот же заказ в WooCommerce.' ),
				'sms'           => array( 'name' => 'UserCraft — SMS', 'description' => 'Подтверждение номера телефона одноразовым кодом при регистрации и в профиле, и SMS-уведомления аккаунта.', 'intro' => 'Подтверждает номер телефона участника одноразовым кодом и отправляет уведомления аккаунта через иранскую SMS-панель. Поле номера телефона и строка «Отправить код» в формах регистрации, профиля и аккаунта.' ),
				'bookmarks'    => array( 'name' => 'UserCraft — Закладки', 'description' => 'Позволяет сохранять записи и рецепты, чтобы вернуться к ним позже.', 'intro' => 'Участники сохраняют материалы, находят список в аккаунте и при желании показывают его в профиле.' ),
				'captcha'      => array( 'name' => 'UserCraft — Капча', 'description' => 'Защищает формы регистрации, входа, сброса пароля и публикации с помощью reCAPTCHA, Turnstile или hCaptcha.', 'intro' => 'Выберите сервис и формы для защиты; сбой сервиса не заблокирует участникам доступ.' ),
				'presence'     => array( 'name' => 'UserCraft — Статус онлайн', 'description' => 'Показывает статус участников в сети в профилях и карточках.', 'intro' => 'Участники видят, кто сейчас в сети, и могут скрыть собственный статус.' ),
				'ratings'      => array( 'name' => 'UserCraft — Оценки и награды', 'description' => 'Звёздные оценки записей и участников, средние значения и автоматические награды или награды от администратора.', 'intro' => 'Оценивайте записи и участников, смотрите средние оценки и отмечайте достижения наградами.' ),
				'verification' => array( 'name' => 'UserCraft — Подтверждение', 'description' => 'Позволяет запросить значок подтверждения и рассматривать заявки в панели управления.', 'intro' => 'Рассматривайте заявки на подтверждение и при необходимости изменения профилей подтверждённых участников.' ),
				'social-login' => array( 'name' => 'UserCraft — Вход через соцсети', 'description' => 'Вход и регистрация через Google, Facebook, GitHub или Telegram с вашими данными приложений.', 'intro' => 'Участники входят через социальные аккаунты; создание новых аккаунтов зависит от ваших настроек.' ),
				'social-links' => array( 'name' => 'UserCraft — Социальные ссылки', 'description' => 'Позволяет добавлять ссылки на соцсети в профиль и выбирать доступные сети.', 'intro' => 'Участники указывают свои аккаунты, а выбранные ссылки отображаются в профиле.' ),
				'submission'   => array( 'name' => 'UserCraft — Публикация с сайта', 'description' => 'Позволяет отправлять записи с сайта и управлять запросами на изменение и удаление с проверкой администратора.', 'intro' => 'Участники пишут без доступа к панели; вы проверяете публикации и запросы на изменения или удаление.' ),
				'recipes'      => array( 'name' => 'UserCraft — Рецепты', 'description' => 'Подключает форму рецептов к WP Recipe Maker и сохраняет ингредиенты, шаги и время как рецепт.', 'intro' => 'Участники отправляют рецепты с сайта, а WP Recipe Maker позволяет редактировать их как обычные рецепты.' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => 'Участники, профили, каталоги участников и публикация с сайта для WordPress.', 'intro' => 'UserCraft предоставляет основу для членства и профилей; дополнительные функции устанавливаются отдельно как расширения.' ),
			),
			'tr_TR' => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => 'Easy Digital Downloads ile tam entegrasyon: siparişler, indirmeler, abonelikler ve indirimler sekmelerini UserCraft hesap alanına ekler.', 'intro' => 'Üyenin Easy Digital Downloads satın alma geçmişini, dijital dosya indirmelerini, etkin aboneliklerini ve indirim kuponlarını doğrudan UserCraft hesap portalında gösterir.' ),
				'support'       => array( 'name' => 'UserCraft — Destek ve biletler', 'description' => 'Kendine ait bir bilet sistemi: üyeler hesaplarından bilet açar, ekip yönetim panelinden yanıtlar; kategoriler, öncelikler, iç notlar ve güvenli eklerle.', 'intro' => 'Siteniz için kendine ait bir destek bileti sistemi: üyeler hesaplarından bilet açar, ekibiniz yönetim panelinden yanıtlar. Üye hesabında «Destek» sekmesi: kendi bilet listesi, konu, kategori, öncelik, ilgili ürün, mesaj ve eklerle yeni bilet formu ve bilet kapanana kadar yanıtlanan görüşme.' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => 'WooCommerce siparişleri, indirmeleri, adresleri, ödeme yöntemleri ve abonelikleri hesap alanında — salt okunur.', 'intro' => 'Üyenin WooCommerce kayıtlarını Usercraft hesap panelinde, profilinin geri kalanıyla aynı ekranda gösterir. Durum, toplam ve aynı siparişi WooCommerce’te açan bir bağlantıyla siparişler.' ),
				'sms'           => array( 'name' => 'UserCraft — SMS', 'description' => 'Kayıt ve profilde tek kullanımlık kodla cep telefonu doğrulaması ve SMS ile hesap bildirimleri.', 'intro' => 'Bir üyenin cep telefonu numarasını tek kullanımlık kodla doğrular ve hesap bildirimlerini İranlı bir SMS paneli üzerinden gönderir. Kayıt, profil ve hesap formlarında cep telefonu alanı ve «Kod gönder» satırı.' ),
				'bookmarks'    => array( 'name' => 'UserCraft — Yer İşaretleri', 'description' => 'Üyelerin yazı ve tarifleri daha sonra okumak üzere kaydetmesini sağlar.', 'intro' => 'Üyeler içerik kaydeder, listesini hesaplarında görür ve isterlerse profillerinde paylaşır.' ),
				'captcha'      => array( 'name' => 'UserCraft — Captcha', 'description' => 'Kayıt, giriş, parola sıfırlama ve içerik gönderme formlarını reCAPTCHA, Turnstile veya hCaptcha ile korur.', 'intro' => 'Bir servis ve korunacak formları seçin; servis kesintisi üyelerin erişimini engellemez.' ),
				'presence'     => array( 'name' => 'UserCraft — Çevrimiçi durumu', 'description' => 'Üyelerin çevrimiçi durumunu profillerde ve üye kartlarında gösterir.', 'intro' => 'Üyeler kimin çevrimiçi olduğunu görür ve kendi durumlarını gizleyebilir.' ),
				'ratings'      => array( 'name' => 'UserCraft — Puanlar ve kupalar', 'description' => 'Yazı ve üyelere yıldız puanı, ortalama puan ve otomatik ya da yönetici tarafından verilen kupalar ekler.', 'intro' => 'Yazıları ve üyeleri puanlayın, ortalamaları görüntüleyin ve başarıları kupalarla ödüllendirin.' ),
				'verification' => array( 'name' => 'UserCraft — Doğrulama', 'description' => 'Üyelerin doğrulama rozeti istemesini ve yöneticinin başvuruları incelemesini sağlar.', 'intro' => 'Rozet başvurularını ve gerekirse doğrulanmış üyelerin profil değişikliklerini inceleyin.' ),
				'social-login' => array( 'name' => 'UserCraft — Sosyal giriş', 'description' => 'Kendi uygulama bilgilerinizle Google, Facebook, GitHub veya Telegram üzerinden giriş ve kayıt sağlar.', 'intro' => 'Üyeler sosyal hesaplarıyla giriş yapar; yeni hesap oluşturma iznini siz belirlersiniz.' ),
				'social-links' => array( 'name' => 'UserCraft — Sosyal bağlantılar', 'description' => 'Üyelerin profillerine sosyal bağlantılar eklemesini ve kullanılabilir ağları seçmenizi sağlar.', 'intro' => 'Üyeler hesap adlarını ekler, seçilen ağ bağlantıları profillerinde görünür.' ),
				'submission'   => array( 'name' => 'UserCraft — Önyüzden yazı gönderimi', 'description' => 'Üyelerin siteden yazı göndermesini ve değişiklik veya silme isteklerini yönetici incelemesine sunmasını sağlar.', 'intro' => 'Üyeler yönetim paneline girmeden yazar; gönderileri ve değişiklik isteklerini siz incelersiniz.' ),
				'recipes'      => array( 'name' => 'UserCraft — Tarifler', 'description' => 'Tarif formunu WP Recipe Maker ile bağlayarak malzemeleri, adımları ve süreleri tarif olarak kaydeder.', 'intro' => 'Üyeler tarifleri siteden gönderir; WP Recipe Maker ile tarifler düzenlenebilir.' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => 'WordPress için üyelik, profiller, üye dizinleri ve önyüzden yayınlama.', 'intro' => 'UserCraft üyelik ve profil altyapısını sunar; ek özellikler bağımsız eklentiler olarak yüklenebilir.' ),
			),
			'ja'    => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => 'Easy Digital Downloads との完全な連携: 注文、ダウンロード、サブスクリプション、クーポンのタブを UserCraft のアカウント画面に追加します。', 'intro' => 'Easy Digital Downloads の購入履歴、デジタルファイルのダウンロード、有効な定期購読、クーポンコードを UserCraft のアカウント画面に直接表示します。' ),
				'support'       => array( 'name' => 'UserCraft — サポートとチケット', 'description' => '専用のチケットシステム。会員はアカウントからチケットを作成し、スタッフは管理画面から返信します。カテゴリ・優先度・内部メモ・安全な添付ファイルに対応。', 'intro' => 'サイト専用のサポートチケットシステム。会員はアカウントからチケットを作成し、チームは管理画面から返信します。 会員アカウントの「サポート」タブ：自分のチケット一覧、件名・カテゴリ・優先度・関連製品・本文・添付ファイルを入力する新規チケットフォーム、閉じるまで返信できるスレッド。' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => 'WooCommerce の注文・ダウンロード・住所・支払い方法・サブスクリプションをアカウント領域に表示（読み取り専用）。', 'intro' => '会員の WooCommerce の記録を Usercraft のアカウントパネル内、プロフィールのほかの項目と同じ画面に表示します。 注文の状態・合計・同じ注文を WooCommerce で開くリンク。' ),
				'sms'           => array( 'name' => 'UserCraft — SMS', 'description' => '登録・プロフィールでのワンタイムコードによる携帯電話番号認証と、SMS によるアカウント通知。', 'intro' => '会員の携帯電話番号をワンタイムコードで認証し、イランの SMS パネルからアカウント通知を送信します。 登録・プロフィール・アカウントの各フォームに携帯電話番号欄と「コードを送信」行を追加。' ),
				'bookmarks'    => array( 'name' => 'UserCraft — ブックマーク', 'description' => '投稿やレシピを保存し、後から確認できます。', 'intro' => '保存した項目はアカウントで確認でき、必要に応じてプロフィールにも表示できます。' ),
				'captcha'      => array( 'name' => 'UserCraft — CAPTCHA', 'description' => '登録、ログイン、パスワード再設定、投稿フォームを各種CAPTCHAで保護します。', 'intro' => 'reCAPTCHA、Turnstile、hCaptchaから選択できます。サービス停止時も利用者を締め出しません。' ),
				'presence'     => array( 'name' => 'UserCraft — オンライン状態', 'description' => 'プロフィールや会員カードにメンバーのオンライン状態を表示します。', 'intro' => '誰がオンラインかを確認でき、自分の状態はいつでも非表示にできます。' ),
				'ratings'      => array( 'name' => 'UserCraft — 評価とトロフィー', 'description' => '投稿やメンバーへの星評価、平均値、自動または管理者が付与するトロフィーを提供します。', 'intro' => '投稿やメンバーを評価し、平均を表示して、実績にトロフィーを授与できます。' ),
				'verification' => array( 'name' => 'UserCraft — 認証', 'description' => '認証バッジの申請と管理者による審査を可能にします。', 'intro' => '認証申請や認証済みメンバーのプロフィール変更を確認できます。' ),
				'social-login' => array( 'name' => 'UserCraft — ソーシャルログイン', 'description' => 'Google、Facebook、GitHub、Telegramのアカウントでログイン・登録できます。', 'intro' => 'ソーシャルアカウントでログインでき、新規アカウント作成の可否も設定できます。' ),
				'social-links' => array( 'name' => 'UserCraft — SNSリンク', 'description' => 'プロフィールに表示するSNSとリンクをメンバーが設定できます。', 'intro' => 'メンバーがアカウント名を入力すると、選択したリンクがプロフィールに表示されます。' ),
				'submission'   => array( 'name' => 'UserCraft — フロント投稿', 'description' => 'サイト上から投稿を受け付け、編集・削除依頼を管理者が審査できます。', 'intro' => 'メンバーは管理画面を使わず投稿でき、管理者が投稿と変更依頼を確認します。' ),
				'recipes'      => array( 'name' => 'UserCraft — レシピ', 'description' => 'WP Recipe Makerと連携し、材料、手順、時間をレシピとして保存します。', 'intro' => 'メンバーがサイトからレシピを送信し、WP Recipe Makerで編集できます。' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => 'WordPress向けの会員管理、プロフィール、会員ディレクトリ、フロント投稿。', 'intro' => 'UserCraftは会員管理とプロフィールの基盤を提供し、追加機能は個別のアドオンとして導入できます。' ),
			),
			'zh_CN' => array(
				'edd'          => array( 'name' => 'UserCraft — Easy Digital Downloads', 'description' => '与 Easy Digital Downloads 深度集成：在 UserCraft 账户区域中添加订单、下载、订阅和优惠标签页。', 'intro' => '将会员在 Easy Digital Downloads 中的购买记录、数字文件下载、有效订阅和优惠券直接展示在 UserCraft 账户中心。' ),
				'support'       => array( 'name' => 'UserCraft — 支持与工单', 'description' => '专用的工单系统：会员在账户中提交工单，工作人员在后台回复，支持分类、优先级、内部备注和安全附件。', 'intro' => '为您的站点提供专用的支持工单系统：会员在账户中提交工单，团队在后台回复。 会员账户中的“支持”标签页：自己的工单列表，包含主题、分类、优先级、相关产品、正文和附件的新工单表单，以及关闭前可持续回复的对话。' ),
				'woocommerce'   => array( 'name' => 'UserCraft — WooCommerce', 'description' => '在账户区域查看 WooCommerce 订单、下载、地址、支付方式和订阅——只读。', 'intro' => '在 Usercraft 账户面板中展示会员自己的 WooCommerce 记录，与个人资料其他内容在同一页面。 订单及状态、总额，以及可打开 WooCommerce 中同一订单的链接。' ),
				'sms'           => array( 'name' => 'UserCraft — 短信', 'description' => '在注册和资料表单用一次性验证码验证手机号码，并通过短信发送账户通知。', 'intro' => '使用一次性验证码验证会员的手机号码，并通过伊朗短信面板发送账户通知。 在注册、资料和账户表单中添加手机号码字段和“发送验证码”一行。' ),
				'bookmarks'    => array( 'name' => 'UserCraft — 收藏', 'description' => '允许会员收藏文章和食谱，以便日后查看。', 'intro' => '会员可保存内容、在账户中查看列表，并选择在个人资料中展示。' ),
				'captcha'      => array( 'name' => 'UserCraft — 验证码', 'description' => '使用 reCAPTCHA、Turnstile 或 hCaptcha 保护注册、登录、密码重置和内容提交表单。', 'intro' => '选择服务和需要保护的表单；服务中断也不会阻止会员访问。' ),
				'presence'     => array( 'name' => 'UserCraft — 在线状态', 'description' => '在个人资料和会员卡片中显示会员的在线状态。', 'intro' => '会员可以查看谁在线，也可以隐藏自己的状态。' ),
				'ratings'      => array( 'name' => 'UserCraft — 评分与奖杯', 'description' => '为文章和会员提供星级评分、平均分，以及自动或管理员颁发的奖杯。', 'intro' => '为内容和会员评分、查看平均分，并用奖杯表彰成就。' ),
				'verification' => array( 'name' => 'UserCraft — 身份认证', 'description' => '允许会员申请认证徽章，并由管理员审核申请。', 'intro' => '审核认证申请，也可在发布前审核已认证会员的资料更改。' ),
				'social-login' => array( 'name' => 'UserCraft — 社交登录', 'description' => '使用您自己的应用凭据，通过 Google、Facebook、GitHub 或 Telegram 登录和注册。', 'intro' => '会员使用社交账户登录；是否允许创建新账户由您决定。' ),
				'social-links' => array( 'name' => 'UserCraft — 社交链接', 'description' => '允许会员在个人资料中添加社交链接，并由您选择可用平台。', 'intro' => '会员填写账号名称，所选社交链接会显示在个人资料中。' ),
				'submission'   => array( 'name' => 'UserCraft — 前端投稿', 'description' => '允许会员从网站前端提交文章，并由管理员审核编辑和删除请求。', 'intro' => '会员无需进入后台即可投稿；您可以审核文章以及修改或删除请求。' ),
				'recipes'      => array( 'name' => 'UserCraft — 食谱', 'description' => '连接 WP Recipe Maker 食谱表单，将食材、步骤和时间保存为正式食谱。', 'intro' => '会员从前端提交完整食谱，并可在 WP Recipe Maker 中继续编辑。' ),
				'core'         => array( 'name' => 'UserCraft', 'description' => '适用于 WordPress 的会员管理、个人资料、会员目录和前端发布功能。', 'intro' => 'UserCraft 提供会员和个人资料的基础功能；其他功能可作为独立扩展单独安装。' ),
			),
		);

		return isset( $copy[ $locale ][ $slug ][ $part ] ) ? $copy[ $locale ][ $slug ][ $part ] : $fallback;
	}

	/**
	 * Mark of one package, installed or not.
	 *
	 * An installed package ships its own file and answers with its own URL. A
	 * package the site has not installed yet has no folder to read, so the core
	 * carries a copy of every published mark under `assets/img/addons/`. A shop
	 * that adds packages of its own through the catalog filter may point at a
	 * file of its own with the `icon` key. Only when none of those exists does
	 * the card fall back to the plugins dashicon.
	 *
	 * @param string                      $slug  Package slug.
	 * @param \Usercraft\Addon\Addon|null $addon Installed add-on, or null.
	 * @return string Image URL, or an empty string.
	 */
	private function addon_icon( $slug, $addon ) {
		// A package outside wp-content has no URL of its own, and a relative one
		// would resolve against the screen instead of the file; the copy the core
		// carries is the honest answer for it.
		if ( $addon && $addon->dir && '' !== (string) $addon->url ) {
			foreach ( array( 'icon.svg', 'logo.svg' ) as $candidate ) {
				if ( file_exists( $addon->dir . '/assets/' . $candidate ) ) {
					return $addon->url . 'assets/' . $candidate;
				}
			}
		}

		if ( ! $addon ) {
			$catalog = Usercraft()->addons()->catalog();
			$custom  = isset( $catalog[ $slug ]['icon'] ) ? (string) $catalog[ $slug ]['icon'] : '';

			if ( '' !== $custom && wp_http_validate_url( $custom ) ) {
				return esc_url_raw( $custom );
			}
		}

		$relative = 'assets/img/addons/' . sanitize_file_name( $slug ) . '.svg';

		if ( file_exists( USERCRAFT_DIR . $relative ) ) {
			return USERCRAFT_URL . $relative;
		}

		$bundled_addon_icon = USERCRAFT_DIR . 'addons/usercraft-' . sanitize_file_name( $slug ) . '/assets/icon.svg';
		if ( file_exists( $bundled_addon_icon ) ) {
			return USERCRAFT_URL . 'addons/usercraft-' . sanitize_file_name( $slug ) . '/assets/icon.svg';
		}

		return '';
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_usercraft_save_addon_settings', array( $this, 'save_settings' ) );
	}

	/**
	 * Add-ons screen.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$installed = Usercraft()->addons()->all();
		$catalog   = Usercraft()->addons()->catalog();
		$errors    = Usercraft()->addons()->errors();
		$dir       = Usercraft()->addons()->directory();

		// A package that sells keys answers here with the verdict it holds: is
		// the key good, and — when it is not — the one sentence that says why.
		// The core keeps no key and makes no call of its own.
		//
		// It does not ask about releases either. An add-on is a normal plugin,
		// so its newer version is offered and installed on Dashboard → Updates
		// by WordPress itself, with the backup, the maintenance mode and the
		// rollback that come with it. A second updater on this screen is what
		// WordPress.org's guideline 8 rules out for a plugin in the directory.
		$licences = array();

		foreach ( $installed as $slug => $addon ) {
			$licences[ $slug ] = (array) apply_filters( 'usercraft_licence_status', array(), $addon, $addon );
		}

		// One card per package: first what this site installed, then the
		// packages the core knows about but the site has not installed yet. An
		// installed package always wins, because the site may run a newer copy
		// than the one the core was written against.
		$cards = array();

		foreach ( $installed as $slug => $addon ) {
			$cards[ $slug ] = array(
				'addon'       => $addon,
				'name'        => $addon->name ? $addon->name : $slug,
				'version'     => $addon->version,
				'description' => $addon->description,
				'intro'       => $addon->intro,
				'purchase'    => $addon->purchase_url(),
			);
		}

		foreach ( $catalog as $slug => $entry ) {
			if ( isset( $cards[ $slug ] ) ) {
				continue;
			}

			$cards[ $slug ] = array(
				'addon'       => null,
				'name'        => ! empty( $entry['name'] ) ? (string) $entry['name'] : $slug,
				'version'     => '',
				'description' => isset( $entry['description'] ) ? (string) $entry['description'] : '',
				'intro'       => isset( $entry['intro'] ) ? (string) $entry['intro'] : '',
				'purchase'    => isset( $entry['purchase'] ) ? esc_url_raw( (string) $entry['purchase'] ) : '',
			);
		}
		?>
		<div class="wrap uc-admin">
			<h1><?php esc_html_e( 'UserCraft add-ons', 'usercraft-membership' ); ?></h1>

			<?php if ( isset( $_GET['usercraft_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links. ?>
				<?php Settings::admin_notice( __( 'Add-on settings saved.', 'usercraft-membership' ) ); ?>
			<?php endif; ?>

			<?php if ( $errors ) : ?>
				<?php
				foreach ( $errors as $slug => $message ) {
					Settings::admin_notice( sprintf( '%s: %s', $slug, $message ), 'error' );
				}
				?>
			<?php endif; ?>

			<?php if ( ! $cards ) : ?>
				<div class="uc-admin-empty">
					<p><?php esc_html_e( 'No add-ons are installed yet.', 'usercraft-membership' ); ?></p>
					<p>
						<?php
						printf(
							/* translators: %s: directory path. */
							esc_html__( 'Drop an add-on folder into %s (create it if needed) or ship a plugin that calls usercraft_register_addon().', 'usercraft-membership' ),
							'<code class="uc-code">' . esc_html( $dir ) . '</code>'
						);
						?>
					</p>
					<p><a class="button button-secondary" href="https://usercraft.org" target="_blank" rel="noopener"><?php esc_html_e( 'Read the add-on guide', 'usercraft-membership' ); ?></a></p>
				</div>
			<?php else : ?>
				<div class="uc-admin-addons">
					<?php foreach ( $cards as $slug => $card ) : ?>
						<?php
						// An add-on the site has installed, or null for a package the
						// core knows about that has not been installed here yet. The
						// second kind keeps the card, the copy and the way to buy it,
						// and drops only the facts that belong to an installed copy.
						$addon = $card['addon'];

						$icon = $this->addon_icon( $slug, $addon );

						$licence = $addon && isset( $licences[ $slug ] ) ? $licences[ $slug ] : array();

						// The badge above the card already says “Licensed”. Repeating
						// “the licence is confirmed” underneath it is noise; a sentence
						// that explains *why* there is no update is not.
						$licence_note = ! empty( $licence['message'] ) && ( empty( $licence['status'] ) || 'valid' !== (string) $licence['status'] )
							? (string) $licence['message']
							: '';

						// A package brings its own gradient icon, so its plate is clear;
						// the dashicon fallback keeps the light chip it reads on.
						$mark_class = $icon ? 'uc-admin-addon-mark uc-admin-addon-mark-image' : 'uc-admin-addon-mark';
						?>
						<?php
						// A card can be linked to. The licence box above the cards lists
						// the add-ons a key covers, and each name there has to land on the
						// card it is about — including the cards of packages this site has
						// not installed, which the box has no card anchor for otherwise.
						?>
						<div class="uc-admin-addon<?php echo $addon ? '' : ' uc-admin-addon-uninstalled'; ?>" id="uc-addon-card-<?php echo esc_attr( $slug ); ?>">
							<header class="uc-admin-addon-header">
								<span class="<?php echo esc_attr( $mark_class ); ?>" aria-hidden="true">
									<?php if ( $icon ) : ?>
										<img src="<?php echo esc_url( $icon ); ?>" alt="" width="40" height="40" />
									<?php else : ?>
										<span class="dashicons dashicons-admin-plugins"></span>
									<?php endif; ?>
								</span>
								<div class="uc-admin-addon-heading">
									<h2>
										<?php echo esc_html( $this->localized_copy( $slug, 'name', $card['name'] ) ); ?>
										<?php if ( $card['version'] ) : ?>
											<span class="uc-badge uc-badge-version"><?php echo esc_html( $card['version'] ); ?></span>
										<?php endif; ?>
										<?php if ( $addon ) : ?>
											<?php if ( Usercraft()->addons()->is_active( $slug ) ) : ?>
												<span class="uc-badge uc-badge-active"><?php esc_html_e( 'Active', 'usercraft-membership' ); ?></span>
											<?php else : ?>
												<span class="uc-badge uc-badge-inactive"><?php esc_html_e( 'Inactive', 'usercraft-membership' ); ?></span>
											<?php endif; ?>
											<?php if ( ! empty( $licence['status'] ) && 'valid' === (string) $licence['status'] ) : ?>
												<span class="uc-badge uc-badge-licensed"><?php esc_html_e( 'Licensed', 'usercraft-membership' ); ?></span>
											<?php elseif ( ! empty( $licence ) ) : ?>
												<span class="uc-badge uc-badge-unlicensed"><?php esc_html_e( 'No licence', 'usercraft-membership' ); ?></span>
											<?php endif; ?>
										<?php endif; ?>
									</h2>
									<?php if ( $addon ) : ?>
										<p class="uc-admin-addon-meta">
											<?php if ( $addon->author ) : ?>
												<span><?php echo esc_html( sprintf( /* translators: %s: name of the add-on author. */ __( 'By %s', 'usercraft-membership' ), $addon->author ) ); ?></span>
											<?php endif; ?>
											<?php if ( $addon->requires ) : ?>
												<span><?php echo esc_html( sprintf( /* translators: %s: the UserCraft version the add-on requires. */ __( 'Needs UserCraft %s or newer', 'usercraft-membership' ), $addon->requires ) ); ?></span>
											<?php endif; ?>
											<?php if ( $addon->tested_to ) : ?>
												<span><?php echo esc_html( sprintf( /* translators: %s: the newest UserCraft version the add-on was tested against. */ __( 'Tested up to %s', 'usercraft-membership' ), $addon->tested_to ) ); ?></span>
											<?php endif; ?>
										</p>
									<?php endif; ?>
								</div>
							</header>

							<div class="uc-admin-addon-intro">
								<p class="uc-admin-addon-what"><?php echo esc_html( $this->localized_copy( $slug, 'intro', $card['intro'] ? $card['intro'] : $card['description'] ) ); ?></p>
								<?php if ( $card['intro'] && $card['description'] ) : ?>
									<p class="uc-admin-addon-description"><?php echo esc_html( $this->localized_copy( $slug, 'description', $card['description'] ) ); ?></p>
								<?php endif; ?>
							</div>

							<?php if ( '' !== $licence_note ) : ?>
								<p class="uc-admin-addon-licence"><?php echo esc_html( $licence_note ); ?></p>
							<?php endif; ?>

							<?php
							/**
							 * Fires inside one add-on's card, after its copy and its settings link.
							 *
							 * A package that sells keys draws its own field here: the core never
							 * keeps a key, so it has nothing of its own to draw.
							 *
							 * @param string $slug Add-on slug.
							 * @param array  $card Card data.
							 */
							do_action( 'usercraft_addon_card', $slug, $card );
							?>

							<?php if ( $addon ) : ?>
								<details class="uc-admin-addon-settings" id="uc-addon-<?php echo esc_attr( $slug ); ?>">
									<summary class="button button-secondary"><?php esc_html_e( 'Settings and details', 'usercraft-membership' ); ?></summary>
									<div class="uc-admin-addon-body">
										<?php
										$settings = $this->renderer->render( $addon );
										$tabs     = (array) $addon->settings_tabs();

										if ( $settings ) {
											echo wp_kses( $settings, usercraft_allowed_html() );
										} elseif ( ! empty( $tabs ) ) {
											echo '<p class="uc-admin-addon-links">';
											$tab_keys          = array_keys( $tabs );
											$primary_tab_slug  = $tab_keys[0];
											$primary_tab_label = $tabs[ $primary_tab_slug ];
											printf(
												'<a class="button button-primary" href="%s">%s</a>',
												esc_url( add_query_arg( array( 'page' => 'usercraft-settings', 'tab' => $primary_tab_slug ), admin_url( 'admin.php' ) ) ),
												esc_html( sprintf( /* translators: %s: name of the settings tab the package brought. */ __( 'Configure in Settings: %s', 'usercraft-membership' ), $primary_tab_label ) )
											);
											echo '</p>';
										} else {
											echo '<p class="description">' . esc_html__( 'This add-on is active and running. It has no extra configuration fields.', 'usercraft-membership' ) . '</p>';
										}
										?>
									</div>
								</details>
							<?php else : ?>
								<footer class="uc-admin-addon-buy">
									<?php
									$buy = (string) $card['purchase'];

									if ( '' === $buy ) {
										// No shop address of its own: the tile still has somewhere to
										// send the site, the page that introduces the package.
										$buy = 'https://usercraft.org/';
									}
									?>
									<a class="button button-secondary uc-admin-addon-buy-link" href="<?php echo esc_url( $buy ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get add-on', 'usercraft-membership' ); ?></a>
								</footer>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Building an add-on', 'usercraft-membership' ); ?></h2>
			<ol class="uc-admin-steps">
				<li><?php esc_html_e( 'Extend Usercraft\\Addon\\Addon and set the slug, name and version.', 'usercraft-membership' ); ?></li>
				<li><?php esc_html_e( 'Register it with usercraft_register_addon( new My_Addon() ) from your plugin file.', 'usercraft-membership' ); ?></li>
				<li><?php esc_html_e( 'Use add_profile_tab(), add_account_tab(), add_field(), add_shortcode() or plain WordPress hooks inside init().', 'usercraft-membership' ); ?></li>
			</ol>
		</div>
		<?php
	}

	/**
	 * Save add-on settings.
	 *
	 * @return void
	 */
	public function save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$slug  = isset( $_POST['addon'] ) ? sanitize_key( wp_unslash( $_POST['addon'] ) ) : '';
		$addon = $slug ? Usercraft()->addons()->get( $slug ) : null;

		if ( ! $addon || ! isset( $_POST['_ucnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ucnonce'] ) ), 'usercraft_addon_settings_' . $slug ) ) {
			wp_die( esc_html__( 'Invalid add-on settings request.', 'usercraft-membership' ) );
		}

		$values = isset( $_POST['usercraft_addon'] ) ? map_deep( (array) wp_unslash( $_POST['usercraft_addon'] ), 'wp_kses_post' ) : array();
		$this->renderer->save( $addon, $values );

		/**
		 * Fires after add-on settings were saved.
		 *
		 * @param string $slug   Add-on slug.
		 * @param array  $values Saved values.
		 */
		do_action( 'usercraft_addon_settings_saved', $slug, $values );

		wp_safe_redirect( add_query_arg( array( 'page' => 'usercraft-addons', 'usercraft_saved' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
